<?php

declare(strict_types=1);

namespace Mangati\Bs2;

use Mangati\Bs2\Dto\Pix\Cobranca;
use Mangati\Bs2\Dto\Pix\NovaCobranca;
use Mangati\Bs2\Types\Pix\StatusCobranca;
use Mangati\Financial\Exception\ApiException;
use Mangati\Financial\Util\Data;

/**
 * API do Pix do BS2: cobrança com vencimento. Use por Bs2Client::$pix.
 *
 * @see https://devs.bs2.com/docs/cobranca-pix
 */
final class Bs2Pix
{
    private const PIX_PATH = '/pix/direto/forintegration/v1';
    private const QR_CODES_PATH = self::PIX_PATH . '/qrcodes';

    /** @internal */
    public function __construct(private readonly Conexao $conexao)
    {
    }

    /**
     * Pela rota de QR Code, que o BS2 recomenda: a de cobrança não devolve o
     * Pix Copia e Cola.
     *
     * Se a exceção tiver isUncertain, a cobrança pode ter sido criada: veja com
     * consultarCobranca() e consultarQrCode(), pelo mesmo txId.
     *
     * @throws ApiException
     */
    public function criarCobranca(NovaCobranca $cobranca): Cobranca
    {
        $body = $this->conexao->json(
            'POST',
            self::QR_CODES_PATH . '/dinamico-vencimento/' . $cobranca->txId,
            ['json' => ['txId' => $cobranca->txId] + $cobranca->toArray()],
        );
        if (null === Data::string($body, 'qrCode')) {
            throw $this->conexao->invalid('a resposta não tem o QR Code');
        }

        return Cobranca::fromArray($cobranca->txId, $body);
    }

    /**
     * A cobrança, com os pagamentos recebidos.
     *
     * @return Cobranca|null null quando não existe uma com $txId
     * @throws ApiException
     */
    public function consultarCobranca(string $txId): ?Cobranca
    {
        $body = $this->conexao->json('GET', self::PIX_PATH . '/cob/' . rawurlencode($txId));

        return [] === $body ? null : Cobranca::fromArray($txId, $body);
    }

    /**
     * @return string|null o Pix Copia e Cola da cobrança; null quando não existe uma com $txId
     * @throws ApiException
     */
    public function consultarQrCode(string $txId): ?string
    {
        $body = $this->conexao->json('GET', self::QR_CODES_PATH, ['query' => ['TxId' => $txId]]);
        foreach (Data::object($body, 'items') as $item) {
            if (is_array($item) && $txId === Data::string($item, 'txId')) {
                return Data::string($item, 'qrCode');
            }
        }

        return null;
    }

    /**
     * Troca os dados da cobrança com o mesmo txId, enquanto não foi paga.
     *
     * @throws ApiException
     */
    public function alterarCobranca(NovaCobranca $cobranca): Cobranca
    {
        return $this->revisar(
            $cobranca->txId,
            ['status' => StatusCobranca::ATIVA->value] + $cobranca->toArray(),
        );
    }

    /** @throws ApiException */
    public function cancelarCobranca(string $txId): Cobranca
    {
        return $this->revisar($txId, ['status' => StatusCobranca::REMOVIDA_PELO_USUARIO_RECEBEDOR->value]);
    }

    /** @param array<string, mixed> $dados */
    private function revisar(string $txId, array $dados): Cobranca
    {
        return Cobranca::fromArray($txId, $this->conexao->json(
            'PATCH',
            self::PIX_PATH . '/cobv/' . rawurlencode($txId),
            ['json' => $dados],
        ));
    }
}

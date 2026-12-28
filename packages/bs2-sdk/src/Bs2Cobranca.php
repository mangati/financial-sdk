<?php

declare(strict_types=1);

namespace Mangati\Bs2;

use DateTimeInterface;
use Mangati\Bs2\Dto\Cobranca\Boleto;
use Mangati\Bs2\Dto\Cobranca\NovoBoleto;
use Mangati\Bs2\Dto\Cobranca\Solicitacao;
use Mangati\Financial\Exception\ApiException;
use Mangati\Financial\Util\Data;

/**
 * API de Cobrança do BS2: boleto simples, sem Pix. Use por Bs2Client::$cobranca.
 *
 * @see https://devs.bs2.com/docs/cobranca
 */
final class Bs2Cobranca
{
    private const EMISSAO_PATH = '/pj/forintegration/cobranca/v2/boletos/simplificado';
    private const BOLETOS_PATH = '/pj/forintegration/cobranca/v1/boletos';
    private const CANCELAMENTOS = '/solicitacoes/cancelamentos';
    private const NOVOS_VENCIMENTOS = '/solicitacoes/novosvencimentos';
    private const DATE_FORMAT = 'Y-m-d\T00:00:00';
    private const END_OF_DAY = 'Y-m-d\T23:59:59';
    /** O máximo que a API devolve de uma vez. */
    private const LIMITE = 100;

    /** @internal */
    public function __construct(private readonly Conexao $conexao)
    {
    }

    /**
     * Se a exceção tiver isUncertain, o boleto pode ter sido emitido: procure
     * por ele com encontrarBoletos() antes de emitir de novo.
     *
     * @throws ApiException
     */
    public function emitirBoleto(NovoBoleto $boleto): Boleto
    {
        return $this->boleto($this->conexao->json('POST', self::EMISSAO_PATH, ['json' => $boleto->toArray()]));
    }

    /** @throws ApiException */
    public function consultarBoleto(string $id): Boleto
    {
        return $this->boleto(Data::object($this->conexao->json('GET', self::pathOf($id)), 'item'));
    }

    /**
     * Os boletos com $seuNumero emitidos entre os dois dias, inclusive os cancelados.
     *
     * @return list<Boleto>
     * @throws ApiException
     */
    public function encontrarBoletos(string $seuNumero, DateTimeInterface $inicio, DateTimeInterface $fim): array
    {
        $body = $this->conexao->json('GET', self::BOLETOS_PATH, ['query' => [
            'seuNumero' => $seuNumero,
            'emissaoInicial' => $inicio->format(self::DATE_FORMAT),
            'emissaoFinal' => $fim->format(self::END_OF_DAY),
            'limite' => self::LIMITE,
        ]]);
        if (!is_array($body['itens'] ?? null)) {
            // não é o mesmo que não encontrar: quem procura pode emitir outro
            throw $this->conexao->invalid('a resposta não tem a lista de boletos');
        }
        $boletos = [];
        foreach ($body['itens'] as $entry) {
            $item = is_array($entry) ? Data::object($entry, 'item') : [];
            if ($seuNumero === Data::string($item, 'seuNumero')) {
                $boletos[] = $this->boleto($item);
            }
        }

        return $boletos;
    }

    /**
     * @return string o conteúdo do PDF
     * @throws ApiException
     */
    public function baixarPdf(string $id): string
    {
        return $this->conexao->pdf(self::pathOf($id) . '/imprimivel');
    }

    /**
     * Pede a mudança do vencimento: vale quando a solicitação for aprovada.
     *
     * @throws ApiException
     */
    public function alterarVencimento(string $id, DateTimeInterface $vencimento): Solicitacao
    {
        return Solicitacao::fromArray($this->conexao->json('POST', self::pathOf($id) . self::NOVOS_VENCIMENTOS, [
            'json' => ['vencimento' => $vencimento->format(self::DATE_FORMAT)],
        ]));
    }

    /** @throws ApiException */
    public function consultarNovoVencimento(string $id, string $solicitacaoId): Solicitacao
    {
        return $this->solicitacao($id, self::NOVOS_VENCIMENTOS, $solicitacaoId);
    }

    /**
     * Pede o cancelamento: vale quando a solicitação for aprovada.
     *
     * @param string $justificativa até 500 caracteres
     * @throws ApiException
     */
    public function cancelarBoleto(string $id, string $justificativa): Solicitacao
    {
        return Solicitacao::fromArray($this->conexao->json('POST', self::pathOf($id) . self::CANCELAMENTOS, [
            'json' => ['justificativa' => $justificativa],
        ]));
    }

    /** @throws ApiException */
    public function consultarCancelamento(string $id, string $solicitacaoId): Solicitacao
    {
        return $this->solicitacao($id, self::CANCELAMENTOS, $solicitacaoId);
    }

    private function solicitacao(string $id, string $tipo, string $solicitacaoId): Solicitacao
    {
        return Solicitacao::fromArray(
            $this->conexao->json('GET', self::pathOf($id) . $tipo . '/' . rawurlencode($solicitacaoId)),
        );
    }

    /** @param array<mixed> $dados */
    private function boleto(array $dados): Boleto
    {
        $id = Data::string($dados, 'id') ?? throw $this->conexao->invalid('a resposta não tem o id do boleto');

        return Boleto::fromArray($id, $dados);
    }

    private static function pathOf(string $id): string
    {
        return self::BOLETOS_PATH . '/' . rawurlencode($id);
    }
}

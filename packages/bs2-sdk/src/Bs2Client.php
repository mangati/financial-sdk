<?php

declare(strict_types=1);

namespace Mangati\Bs2;

use DateTimeInterface;
use Mangati\Bs2\Dto\Boleto;
use Mangati\Bs2\Dto\Credenciais;
use Mangati\Bs2\Dto\NovoBoleto;
use Mangati\Bs2\Types\Ambiente;
use Mangati\Financial\Clock\SystemClock;
use Mangati\Financial\Exception\ApiException;
use Mangati\Financial\Token\TokenStoreInterface;
use Mangati\Financial\Util\Data;
use Psr\Clock\ClockInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * As APIs de cobrança do BS2, com uma aplicação.
 *
 * Os métodos daqui são os do Boleto Híbrido (boleto com Pix); o boleto simples
 * fica em $cobranca e o Pix sem boleto, em $pix. A aplicação precisa ter
 * acesso à API usada.
 *
 * Um token novo invalida o anterior: com mais de um processo, use um
 * TokenStoreInterface compartilhado. Um token recusado é trocado uma vez.
 *
 * @see https://devs.bs2.com/docs/boleto_hibrido
 */
final class Bs2Client
{
    private const BOLETOS_PATH = '/pj/apibanking/forintegration/v1/boletos-hibridos';
    private const DATE_FORMAT = 'Y-m-d';

    /** A API de Cobrança: boleto simples, sem Pix. */
    public readonly Bs2Cobranca $cobranca;
    /** A API do Pix: cobrança com vencimento, sem boleto. */
    public readonly Bs2Pix $pix;
    private readonly Conexao $conexao;

    public function __construct(
        HttpClientInterface $httpClient,
        Credenciais $credenciais,
        Ambiente $ambiente = Ambiente::PRODUCAO,
        ?TokenStoreInterface $tokens = null,
        ClockInterface $clock = new SystemClock(),
    ) {
        $this->conexao = new Conexao($httpClient, $credenciais, $ambiente, $tokens, $clock);
        $this->cobranca = new Bs2Cobranca($this->conexao);
        $this->pix = new Bs2Pix($this->conexao);
    }

    /**
     * Se a exceção tiver isUncertain, o boleto pode ter sido emitido: procure
     * por ele com encontrarBoleto() antes de emitir de novo.
     *
     * @return string o id do boleto
     * @throws ApiException
     */
    public function emitirBoleto(NovoBoleto $boleto): string
    {
        $body = $this->conexao->json('POST', self::BOLETOS_PATH, ['json' => $boleto->toArray()]);

        return Data::string($body, 'boletoHibridoId')
            ?? throw $this->conexao->invalid('a resposta não tem o id do boleto');
    }

    /** @throws ApiException */
    public function consultarBoleto(string $id): Boleto
    {
        return Boleto::fromArray($id, $this->conexao->json('GET', self::pathOf($id)));
    }

    /**
     * Procura o boleto com $seuNumero criado entre os dois dias.
     *
     * @return string|null o id do boleto
     * @throws ApiException
     */
    public function encontrarBoleto(string $seuNumero, DateTimeInterface $inicio, DateTimeInterface $fim): ?string
    {
        $boletos = $this->conexao->json('GET', self::BOLETOS_PATH, ['query' => [
            'SeuNumero' => $seuNumero,
            'DataInicio' => $inicio->format(self::DATE_FORMAT),
            'DataFim' => $fim->format(self::DATE_FORMAT),
        ]]);
        foreach ($boletos as $boleto) {
            if (!is_array($boleto) || $seuNumero !== Data::string($boleto, 'seuNumero')) {
                continue;
            }
            $id = Data::string($boleto, 'id');
            if (null !== $id) {
                return $id;
            }
        }

        return null;
    }

    /**
     * O PDF só existe depois que o boleto é registrado.
     *
     * @return string o conteúdo do PDF
     * @throws ApiException
     */
    public function baixarPdf(string $id): string
    {
        return $this->conexao->pdf(self::pathOf($id) . '/pdf');
    }

    /**
     * Só pede o cancelamento: o BS2 cancela o boleto depois.
     *
     * @throws ApiException
     */
    public function cancelarBoleto(string $id): void
    {
        $this->conexao->request('POST', self::pathOf($id));
    }

    private static function pathOf(string $id): string
    {
        return self::BOLETOS_PATH . '/' . rawurlencode($id);
    }
}

<?php

declare(strict_types=1);

namespace Mangati\Inter\Dto;

use DateTimeImmutable;
use Mangati\Financial\Util\Data;
use Mangati\Inter\Types\FormaRecebimento;
use Mangati\Inter\Types\Situacao;

/** Uma cobrança consultada, ou informada pelo webhook. */
final class Cobranca
{
    /**
     * @param Situacao|null $situacao null quando não é uma das conhecidas: veja em $dados
     * @param DateTimeImmutable|null $dataSituacao quando entrou na situação atual
     * @param string|null $valorTotalRecebido em reais, com multa e juros
     * @param array<mixed> $dados a resposta completa da API
     */
    public function __construct(
        public readonly string $codigoSolicitacao,
        public readonly ?Situacao $situacao,
        public readonly ?DateTimeImmutable $dataSituacao,
        public readonly ?string $seuNumero,
        public readonly ?string $valorNominal,
        public readonly ?string $valorTotalRecebido,
        public readonly ?FormaRecebimento $origemRecebimento,
        public readonly ?string $nossoNumero,
        public readonly ?string $codigoBarras,
        public readonly ?string $linhaDigitavel,
        public readonly ?string $txid,
        public readonly ?string $pixCopiaECola,
        public readonly array $dados,
    ) {
    }

    /** @param array<mixed> $dados a resposta da consulta: {cobranca, boleto, pix} */
    public static function fromArray(string $codigoSolicitacao, array $dados): self
    {
        return self::of(
            $codigoSolicitacao,
            Data::object($dados, 'cobranca') + Data::object($dados, 'boleto') + Data::object($dados, 'pix'),
            'dataSituacao',
            $dados,
        );
    }

    /**
     * As cobranças do corpo de um webhook. O Inter não assina os webhooks:
     * use-os só como aviso e confirme com InterClient::consultarCobranca().
     *
     * @return list<self>
     */
    public static function fromWebhook(string $body): array
    {
        $payload = json_decode($body, true);
        if (!is_array($payload)) {
            return [];
        }
        $cobrancas = [];
        foreach (array_is_list($payload) ? $payload : [$payload] as $dados) {
            $codigo = is_array($dados) ? Data::string($dados, 'codigoSolicitacao') : null;
            if (null !== $codigo) {
                $cobrancas[] = self::of($codigo, $dados, 'dataHoraSituacao', $dados);
            }
        }

        return $cobrancas;
    }

    /**
     * @param array<mixed> $campos
     * @param array<mixed> $dados
     */
    private static function of(string $codigoSolicitacao, array $campos, string $dataSituacao, array $dados): self
    {
        return new self(
            $codigoSolicitacao,
            Situacao::tryFrom(Data::string($campos, 'situacao') ?? ''),
            Data::date($campos, $dataSituacao),
            Data::string($campos, 'seuNumero'),
            Data::decimal($campos, 'valorNominal'),
            Data::decimal($campos, 'valorTotalRecebido'),
            FormaRecebimento::tryFrom(Data::string($campos, 'origemRecebimento') ?? ''),
            Data::string($campos, 'nossoNumero'),
            Data::string($campos, 'codigoBarras'),
            Data::string($campos, 'linhaDigitavel'),
            Data::string($campos, 'txid'),
            Data::string($campos, 'pixCopiaECola'),
            $dados,
        );
    }
}

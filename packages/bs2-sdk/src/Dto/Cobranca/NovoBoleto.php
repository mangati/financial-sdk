<?php

declare(strict_types=1);

namespace Mangati\Bs2\Dto\Cobranca;

use DateTimeInterface;
use InvalidArgumentException;
use Mangati\Bs2\Dto\Pagador;
use Mangati\Bs2\Types\Cobranca\Especie;
use Mangati\Bs2\Types\TipoDocumento;
use Mangati\Financial\Util\Data;

/** Um boleto simples (sem Pix) a emitir. */
final class NovoBoleto
{
    private const DATE_FORMAT = 'Y-m-d\T00:00:00';
    private const SEU_NUMERO = '/^[a-zA-Z0-9]+$/D';
    private const MAX_LINHAS = 4;
    private const PESSOA_FISICA = 1;
    private const PESSOA_JURIDICA = 2;

    /**
     * @param string $seuNumero só letras e números, e único: é por ele que o
     *     boleto é encontrado se a resposta não vier
     * @param string $valor em reais: "10.50"
     * @param DateTimeInterface|null $dataLimitePagamento sem ela, o boleto pode
     *     ser pago até 60 dias depois do vencimento
     * @param list<string> $mensagem até 4 linhas de 80 caracteres, impressas no boleto
     */
    public function __construct(
        public readonly string $seuNumero,
        public readonly string $valor,
        public readonly DateTimeInterface $vencimento,
        public readonly Pagador $pagador,
        public readonly ?DateTimeInterface $dataLimitePagamento = null,
        public readonly ?Multa $multa = null,
        public readonly array $mensagem = [],
        public readonly ?Especie $especie = null,
    ) {
        if (1 !== preg_match(self::SEU_NUMERO, $seuNumero)) {
            throw new InvalidArgumentException('O seu número só pode ter letras e números.');
        }
        if (count($mensagem) > self::MAX_LINHAS) {
            throw new InvalidArgumentException(sprintf('A mensagem tem no máximo %d linhas.', self::MAX_LINHAS));
        }
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $mensagem = [];
        foreach ($this->mensagem as $index => $linha) {
            $mensagem['linha' . ($index + 1)] = $linha;
        }

        return [
            'seuNumero' => $this->seuNumero,
            'cliente' => $this->cliente(),
            'vencimento' => $this->vencimento->format(self::DATE_FORMAT),
            'valor' => Data::number($this->valor),
        ] + Data::filled([
            'multa' => $this->multa?->toArray(),
            'mensagem' => $mensagem,
            'especie' => $this->especie?->value,
            'dataLimitePagamento' => $this->dataLimitePagamento?->format(self::DATE_FORMAT),
        ]);
    }

    /** @return array<string, mixed> */
    private function cliente(): array
    {
        $pagador = $this->pagador;

        return Data::filled([
            'tipo' => TipoDocumento::CPF === $pagador->tipoDocumento ? self::PESSOA_FISICA : self::PESSOA_JURIDICA,
            'documento' => $pagador->documento,
            'nome' => $pagador->nome,
            'email' => $pagador->email,
            'endereco' => Data::filled([
                'cep' => $pagador->cep,
                'estado' => $pagador->estado,
                'cidade' => $pagador->cidade,
                'bairro' => $pagador->bairro,
                'logradouro' => $pagador->logradouro,
                'numero' => $pagador->numero,
                'complemento' => $pagador->complemento,
            ]),
        ]);
    }
}

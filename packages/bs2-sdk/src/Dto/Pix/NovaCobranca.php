<?php

declare(strict_types=1);

namespace Mangati\Bs2\Dto\Pix;

use DateTimeInterface;
use InvalidArgumentException;
use Mangati\Bs2\Dto\Pagador;
use Mangati\Bs2\Types\TipoDocumento;
use Mangati\Financial\Util\Data;

/** Uma cobrança Pix com vencimento. */
final class NovaCobranca
{
    private const TXID = '/^[a-zA-Z0-9]{26,35}$/D';

    /**
     * @param string $txId escolhido por quem cobra: de 26 a 35 letras e números, único
     * @param string $chave a chave Pix da conta que recebe
     * @param string $valor em reais: "10.50"
     * @param int $validadeAposVencimento por quantos dias ainda pode ser paga depois do vencimento
     * @param string|null $solicitacaoPagador um texto para o pagador, de até 140 caracteres
     */
    public function __construct(
        public readonly string $txId,
        public readonly string $chave,
        public readonly string $valor,
        public readonly DateTimeInterface $vencimento,
        public readonly int $validadeAposVencimento = 30,
        public readonly ?Pagador $devedor = null,
        public readonly ?Multa $multa = null,
        public readonly ?Juros $juros = null,
        public readonly ?string $solicitacaoPagador = null,
    ) {
        if (1 !== preg_match(self::TXID, $txId)) {
            throw new InvalidArgumentException('O txId deve ter de 26 a 35 letras e números.');
        }
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'calendario' => [
                'dataDeVencimento' => $this->vencimento->format('Y-m-d\T00:00:00'),
                'validadeAposVencimento' => $this->validadeAposVencimento,
            ],
            'valor' => ['original' => Data::number($this->valor)] + Data::filled([
                'multa' => $this->multa?->toArray(),
                'juros' => $this->juros?->toArray(),
            ]),
            'chave' => $this->chave,
        ] + Data::filled([
            'devedor' => $this->devedor(),
            'solicitacaoPagador' => $this->solicitacaoPagador,
        ]);
    }

    /** @return array<string, mixed>|null */
    private function devedor(): ?array
    {
        $devedor = $this->devedor;
        if (null === $devedor) {
            return null;
        }

        return Data::filled([
            TipoDocumento::CPF === $devedor->tipoDocumento ? 'cpf' : 'cnpj' => $devedor->documento,
            'nome' => $devedor->nome,
            'email' => $devedor->email,
            // a API não tem um campo para o número
            'logradouro' => implode(', ', array_filter([$devedor->logradouro, $devedor->numero])),
            'uf' => $devedor->estado,
            'cidade' => $devedor->cidade,
            'cep' => $devedor->cep,
        ]);
    }
}

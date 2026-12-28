# Inter SDK

> Este repositório é só para publicação. O código fica em [mangati/financial-sdk](https://github.com/mangati/financial-sdk): abra issues e pull requests lá.

SDK PHP da API [Cobrança v3](https://developers.inter.co/references/cobranca-bolepix) (boleto com Pix) do Banco Inter.

```bash
composer require mangati/inter-sdk
```

## Uso

```php
use Mangati\Inter\Dto\{Credenciais, Mora, Multa, NovaCobranca, Pagador};
use Mangati\Inter\InterClient;
use Mangati\Inter\Types\{Ambiente, Situacao, TipoPessoa};
use Symfony\Component\HttpClient\HttpClient;

$inter = new InterClient(
    HttpClient::create(),
    new Credenciais($clientId, $clientSecret, '/caminho/app.crt', '/caminho/app.key'),
    Ambiente::SANDBOX,
);

$codigo = $inter->emitirCobranca(new NovaCobranca(
    seuNumero: '1001',
    valorNominal: '150.00',
    dataVencimento: new DateTimeImmutable('+7 days'),
    numDiasAgenda: 30,
    pagador: new Pagador('12345678909', TipoPessoa::FISICA, 'Nome', 'Rua A', 'São Paulo', 'SP', '01000000'),
    multa: Multa::percentual('2.00'),
    mora: Mora::taxaMensal('1.00'),
));

$cobranca = $inter->consultarCobranca($codigo);
$pago = Situacao::RECEBIDO === $cobranca->situacao;
$cobranca->valorTotalRecebido;   // "153.00", com multa e juros
$cobranca->pixCopiaECola;

$pdf = $inter->baixarPdf($codigo);
$inter->cancelarCobranca($codigo, 'Pedido do cliente');
```

## Webhook

```php
$inter->cadastrarWebhook('https://exemplo.com.br/webhooks/inter');

foreach (Cobranca::fromWebhook($corpo) as $aviso) {
    $cobranca = $inter->consultarCobranca($aviso->codigoSolicitacao);
}
```

O corpo do webhook não prova quem o enviou: confirme sempre com `consultarCobranca()`.

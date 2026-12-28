# BS2 SDK

> Este repositório é só para publicação. O código fica em [mangati/financial-sdk](https://github.com/mangati/financial-sdk): abra issues e pull requests lá.

SDK PHP da API de [Boleto Híbrido](https://devs.bs2.com/docs/boleto_hibrido) do Banco BS2.

```bash
composer require mangati/bs2-sdk
```

## Uso

```php
use Mangati\Bs2\Bs2Client;
use Mangati\Bs2\Dto\{Credenciais, NovoBoleto, Pagador};
use Mangati\Bs2\Types\{Ambiente, Situacao, TipoDocumento};
use Symfony\Component\HttpClient\HttpClient;

$bs2 = new Bs2Client(
    HttpClient::create(),
    new Credenciais($clientId, $clientSecret, $scope, $userAgent),
    Ambiente::HOMOLOGACAO,
);

$id = $bs2->emitirBoleto(new NovoBoleto(
    seuNumero: '1001',
    valor: '150.00',
    dataVencimento: new DateTimeImmutable('+7 days'),
    dataLimitePosVencimento: new DateTimeImmutable('+37 days'),
    pagador: new Pagador('12345678909', TipoDocumento::CPF, 'Nome do cliente'),
));

$boleto = $bs2->consultarBoleto($id);
$pago = Situacao::LIQUIDADO === $boleto->situacao;

$pdf = $bs2->baixarPdf($id);   // depois que o boleto é registrado
$bs2->cancelarBoleto($id);     // o BS2 cancela um pouco depois
```

- **Emissão sem resposta:** se a `ApiException` tiver `isUncertain`, o boleto pode existir. Procure com `encontrarBoleto($seuNumero, $inicio, $fim)` antes de emitir de novo.
- **Token:** cada token novo invalida o anterior. Com mais de um processo, passe um `TokenStoreInterface` compartilhado (veja o [financial-core](https://github.com/mangati/financial-core)).
- **User-Agent:** em produção, o BS2 exige o código que ele envia à empresa.

# BS2 SDK

> Este repositório é só para publicação. O código fica em [mangati/financial-sdk](https://github.com/mangati/financial-sdk): abra issues e pull requests lá.

SDK PHP das APIs de cobrança do Banco BS2, com um cliente só:

| API | O que cobra | Onde |
|---|---|---|
| [Boleto Híbrido](https://devs.bs2.com/docs/boleto_hibrido) | boleto com Pix | `$bs2` |
| [Cobrança](https://devs.bs2.com/docs/cobranca) | boleto simples | `$bs2->cobranca` |
| [Pix](https://devs.bs2.com/docs/cobranca-pix) | Pix com vencimento, sem boleto | `$bs2->pix` |

```bash
composer require mangati/bs2-sdk
```

## Boleto Híbrido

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

## Boleto simples

```php
use Mangati\Bs2\Dto\Cobranca\{Multa, NovoBoleto};
use Mangati\Bs2\Types\Cobranca\StatusBoleto;

$boleto = $bs2->cobranca->emitirBoleto(new NovoBoleto(
    seuNumero: '1001',              // só letras e números
    valor: '150.00',
    vencimento: new DateTimeImmutable('+7 days'),
    pagador: $pagador,
    multa: new Multa(valor: '2.00', juros: '0.03'), // juros ao dia
));

$boleto = $bs2->cobranca->consultarBoleto($boleto->id);
$pago = StatusBoleto::PAGO === $boleto->status; // quanto: $boleto->valorPago

$pdf = $bs2->cobranca->baixarPdf($boleto->id);
$bs2->cobranca->alterarVencimento($boleto->id, new DateTimeImmutable('+15 days'));
$bs2->cobranca->cancelarBoleto($boleto->id, 'Pago em dinheiro');
```

O cancelamento e o novo vencimento são pedidos: só valem quando o BS2 aprova a `Solicitacao`. Acompanhe com `consultarCancelamento()` e `consultarNovoVencimento()`.

Esta API não aceita só o client id e o secret. Informe também, nas `Credenciais`, um dos dois:

- **`refreshTokens`**, o modo da documentação do BS2: um `RefreshTokenStoreInterface` com o refresh token gerado no BS2 Empresas. Ele muda a cada uso e vence em 48 horas: guarde-o em um lugar permanente.
- **`usuario`**: o usuário e a senha. A documentação atual do BS2 não fala deste modo: confirme com o banco se a sua aplicação pode usá-lo.

## Pix

```php
use Mangati\Bs2\Dto\Pix\NovaCobranca;
use Mangati\Bs2\Types\Pix\StatusCobranca;

$cobranca = $bs2->pix->criarCobranca(new NovaCobranca(
    txId: bin2hex(random_bytes(16)), // de 26 a 35 letras e números
    chave: $chavePix,
    valor: '150.00',
    vencimento: new DateTimeImmutable('+7 days'),
    devedor: $pagador,
));
$copiaECola = $cobranca->qrCode;

$cobranca = $bs2->pix->consultarCobranca($cobranca->txId);
$pago = StatusCobranca::CONCLUIDA === $cobranca?->status; // os pagamentos: $cobranca->pix

$bs2->pix->cancelarCobranca($txId);
```

## Bom saber

- **Emissão sem resposta:** se a `ApiException` tiver `isUncertain`, o boleto pode existir. Procure com `encontrarBoleto()`, `cobranca->encontrarBoletos()` ou, no Pix, `pix->consultarCobranca()` antes de emitir de novo.
- **Token:** cada token novo invalida o anterior. Com mais de um processo, passe um `TokenStoreInterface` compartilhado (veja o [financial-core](https://github.com/mangati/financial-core)).
- **Aplicação:** ela precisa ter acesso à API usada. Se cada API tiver a sua, crie um `Bs2Client` para cada uma.
- **User-Agent:** em produção, o BS2 exige o código que ele envia à empresa.

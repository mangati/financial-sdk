# AbacatePay SDK

> Este repositório é só para publicação. O código fica em [mangati/financial-sdk](https://github.com/mangati/financial-sdk): abra issues e pull requests lá.

SDK PHP da [API v2](https://docs.abacatepay.com) da AbacatePay: cobranças Pix e webhooks.

```bash
composer require mangati/abacatepay-sdk
```

## Uso

```php
use Mangati\AbacatePay\AbacatePayClient;
use Mangati\AbacatePay\Dto\PixChargeRequest;
use Mangati\AbacatePay\Types\ChargeStatus;
use Symfony\Component\HttpClient\HttpClient;

$abacatePay = new AbacatePayClient(HttpClient::create(), $apiKey);

$charge = $abacatePay->createPixCharge(new PixChargeRequest(
    amount: 15000,   // em centavos
    description: 'Serviços',
    expiresIn: 86400,
    externalId: '1001',
));
$charge->brCode;   // o Pix copia e cola

$paid = ChargeStatus::PAID === $abacatePay->checkPixCharge($charge->id)->status;
```

O ambiente é o da chave: as de testes começam com `abc_dev_`.

## Webhooks

```php
use Mangati\AbacatePay\AbacatePayWebhook;

$secret = bin2hex(random_bytes(32));   // guarde: ele confere a origem
$id = $abacatePay->createWebhook('Minha aplicação', 'https://exemplo.com.br/webhooks/abacatepay', $secret);

if (AbacatePayWebhook::isAuthentic($secret, $headers[AbacatePayWebhook::SECRET_HEADER] ?? null)) {
    $webhook = AbacatePayWebhook::fromJson($body);
    $charge = $abacatePay->checkPixCharge($webhook->chargeId);
}
```

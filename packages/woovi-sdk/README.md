# Woovi SDK

> Este repositório é só para publicação. O código fica em [mangati/financial-sdk](https://github.com/mangati/financial-sdk): abra issues e pull requests lá.

SDK PHP da [API](https://developers.woovi.com/api) da Woovi (antiga OpenPix): cobranças Pix e webhooks.

```bash
composer require mangati/woovi-sdk
```

## Uso

```php
use Mangati\Woovi\Dto\ChargeRequest;
use Mangati\Woovi\Types\{ChargeStatus, Environment};
use Mangati\Woovi\WooviClient;
use Symfony\Component\HttpClient\HttpClient;

$woovi = new WooviClient(HttpClient::create(), $appId, Environment::SANDBOX);

$charge = $woovi->createCharge(new ChargeRequest(
    correlationID: '1001',   // única: é por ela que a cobrança é consultada
    value: 15000,            // em centavos
    expiresIn: 86400,
));
$charge->brCode;   // o Pix copia e cola

$paid = ChargeStatus::COMPLETED === $woovi->getCharge('1001')->status;
$woovi->deleteCharge('1001');
```

## Webhooks

A Woovi assina o corpo de cada webhook. As chaves públicas ficam no cache (PSR-6) e são lidas de novo a cada hora.

```php
use Mangati\Woovi\{WooviWebhook, WooviWebhookVerifier};

$woovi->createWebhook('Minha aplicação', 'https://exemplo.com.br/webhooks/woovi');

$verifier = new WooviWebhookVerifier(HttpClient::create(), $cache, Environment::SANDBOX);
if ($verifier->isAuthentic($body, $headers[WooviWebhookVerifier::SIGNATURE_HEADER] ?? null)) {
    $webhook = WooviWebhook::fromJson($body);   // o corpo exato, sem alterações
    $charge = $woovi->getCharge($webhook->correlationID);
}
```

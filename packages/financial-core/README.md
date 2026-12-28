# Financial Core

> Este repositório é só para publicação. O código fica em [mangati/financial-sdk](https://github.com/mangati/financial-sdk): abra issues e pull requests lá.

A base comum dos SDKs financeiros da Mangati. Ela é instalada com cada um deles; não é preciso pedi-la.

## Erros

Todo erro de um provedor é uma `Mangati\Financial\Exception\ApiException`:

```php
try {
    $id = $bs2->emitirBoleto($boleto);
} catch (ApiException $e) {
    $e->getMessage();   // "BS2: CEP inválido"
    $e->statusCode;     // 400, ou null quando não houve resposta
    $e->isUncertain;    // o provedor pode ter feito o que foi pedido: consulte antes de tentar de novo
    $e->body;           // o corpo da resposta; pode ter dados pessoais, cuidado com os logs
}
```

## Tokens

Os SDKs com OAuth2 guardam o token em memória. Com mais de um processo, implemente `Mangati\Financial\Token\TokenStoreInterface` com um cache compartilhado, de preferência criptografado, e passe-o ao cliente.

# Financial SDK

SDKs PHP para bancos e gateways de pagamento brasileiros. Cada integração é um pacote: instale só a que for usar.

| Pacote | Integração | Operações |
|---|---|---|
| [`mangati/sicoob-sdk`](packages/sicoob-sdk) | Sicoob | Pix, boleto, conta corrente e webhooks |
| [`mangati/bs2-sdk`](packages/bs2-sdk) | Banco BS2 | boleto híbrido (boleto com Pix) |
| [`mangati/inter-sdk`](packages/inter-sdk) | Banco Inter | boleto com Pix e webhook |
| [`mangati/abacatepay-sdk`](packages/abacatepay-sdk) | AbacatePay | Pix e webhooks |
| [`mangati/woovi-sdk`](packages/woovi-sdk) | Woovi (OpenPix) | Pix e webhooks |

```bash
composer require mangati/inter-sdk
```

Todos precisam do PHP 8.1 ou mais novo e usam o HttpClient do Symfony. O [`mangati/financial-core`](packages/financial-core) tem o que é comum aos SDKs e é instalado com eles; o do Sicoob não depende dele.

## Desenvolvimento

O código fica todo aqui. Os repositórios de cada pacote são só para publicação: abra issues e pull requests neste.

```bash
composer install
composer check                  # phpcs, phpstan e phpunit
bin/test-package.sh bs2-sdk     # um pacote sozinho, como quem o instala
```

Para lançar uma versão de um pacote, crie a tag `<pacote>/vX.Y.Z`, por exemplo `bs2-sdk/v0.1.0`. Cada pacote tem sua própria versão.

## Licença

[MIT](LICENSE)

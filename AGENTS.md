# AGENTS.md

Monorepo dos SDKs PHP financeiros da Mangati. Este repositório e os pacotes são **públicos**.

## Regras

- Cada pasta de `packages/` é um pacote do Composer, publicado em `mangati/<pasta>`. Um SDK não depende de outro: o comum fica em `financial-core`.
- Um cliente por provedor, com os nomes e o idioma da API dele. Não há interface única de cobrança.
- Só a API do provedor. Regra de negócio (juros da empresa, reemissão, parcelas) fica no projeto que usa o SDK.
- Inclua só campos confirmados na documentação do provedor. O resto da resposta fica no array `$dados` ou `$data`.
- Erros viram `ApiException`. Marque `isUncertain` quando o provedor pode ter feito o que foi pedido.
- Dinheiro é inteiro em centavos ou texto decimal (`"10.50"`), como a API pede, nunca `float` na interface pública.
- Segredos levam `#[SensitiveParameter]`. Nenhum segredo ou dado real em código, testes ou exemplos.
- PHP 8.1: nada de `readonly class` ou funções mais novas.
- Testes com `MockHttpClient`: sucesso, recusa, sem resposta, resposta inválida e webhook. Nenhum chama um serviço real.

## Antes do push

`composer check`, e `bin/test-package.sh <pacote>` para cada pacote alterado.

## Publicação

- `split.yml` envia cada pacote ao repositório dele, com `bin/split.sh`. **Nunca force push nesses repositórios**: há projetos em produção presos a commits do `sicoob-sdk`.
- Versão: tag `<pacote>/vX.Y.Z`. Se o `financial-core` mudou, publique-o primeiro.
- Pacote novo: crie a pasta com `composer.json`, `LICENSE`, `README.md`, `.gitattributes`, `src/` e `tests/`; inclua-o no `composer.json` da raiz, nas matrizes dos workflows e no `README.md`; crie o repositório e cadastre-o no Packagist.

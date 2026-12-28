#!/usr/bin/env bash
# Instala um pacote sozinho, como quem o usa, e roda os testes dele: uma
# dependência não declarada no composer.json falha aqui.
#   bin/test-package.sh bs2-sdk
set -euo pipefail

package="${1:?uso: bin/test-package.sh <pacote>}"
root="$(cd "$(dirname "$0")/.." && pwd)"
dir="$(mktemp -d)"
trap 'rm -rf "$dir"' EXIT

cp -R "$root/packages/$package/." "$dir"
rm -rf "$dir/vendor" "$dir/composer.lock"
cd "$dir"
if [ "$package" != sicoob-sdk ] && [ "$package" != financial-core ]; then
    composer config repositories.core "{\"type\": \"path\", \"url\": \"$root/packages/financial-core\", \"options\": {\"symlink\": false, \"versions\": {\"mangati/financial-core\": \"0.1.x-dev\"}}}"
    composer config minimum-stability dev
    composer config prefer-stable true
fi
composer update --quiet --no-interaction --no-progress
vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php tests

#!/usr/bin/env bash
# Publica um pacote no repositório dele, com o histórico. Nunca força: outros
# projetos dependem dos commits que já estão lá.
#   bin/split.sh bs2-sdk main      a branch main
#   bin/split.sh bs2-sdk v0.1.0    a tag v0.1.0, a partir de bs2-sdk/v0.1.0
# SPLIT_REMOTE é o endereço dos repositórios, antes de "/<pacote>.git".
set -euo pipefail

package="${1:?uso: bin/split.sh <pacote> <main|versão>}"
target="${2:?uso: bin/split.sh <pacote> <main|versão>}"
remote="${SPLIT_REMOTE:?informe SPLIT_REMOTE}/$package.git"
cd "$(dirname "$0")/.."

if [ "$target" = main ]; then
    source=HEAD
    ref=refs/heads/main
else
    source="refs/tags/$package/$target"
    ref="refs/tags/$target"
fi
commit="$(git subtree split --quiet --prefix="packages/$package" "$source")"
git push "$remote" "$commit:$ref"

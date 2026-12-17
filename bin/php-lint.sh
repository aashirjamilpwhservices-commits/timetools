#!/usr/bin/env bash
# Runs `php -l` on every PHP file in the repository (excluding dependencies).
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

fail=0
count=0
while IFS= read -r -d '' f; do
	count=$((count + 1))
	if ! out="$(php -l "$f" 2>&1)"; then
		echo "$out"
		fail=1
	fi
done < <(find . -name '*.php' -not -path './node_modules/*' -not -path './vendor/*' -print0)

echo "php -l: checked $count file(s)"
exit "$fail"

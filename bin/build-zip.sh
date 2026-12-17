#!/usr/bin/env bash
# Usage: bin/build-zip.sh <theme|plugin> [output-dir]
# Builds dist/<slug>.zip whose top folder is the permanent slug, leaving out every path
# listed in the package's .distignore.
set -euo pipefail
cd "$(dirname "$0")/.."
pkg="${1:?usage: build-zip.sh <theme|plugin> [output-dir]}"
out="$(realpath -m "${2:-dist}")"
case "$pkg" in
	theme)  slug=timetools-theme; src=wp-content/themes/timetools-theme ;;
	plugin) slug=timetools-core;  src=wp-content/plugins/timetools-core ;;
	*) echo "package must be theme or plugin" >&2; exit 1 ;;
esac
stage="$(mktemp -d)"
trap 'rm -rf "$stage"' EXIT
# .distignore lines are patterns matched anywhere in the path (a trailing / is dropped).
excludes="$stage/excludes"
grep -v '^\s*#' "$src/.distignore" | sed -e 's#/*\s*$##' -e '/^$/d' > "$excludes"
mkdir "$stage/$slug"
tar -C "$src" --exclude-from="$excludes" -cf - . | tar -C "$stage/$slug" -xf -
mkdir -p "$out"
rm -f "$out/$slug.zip"
(cd "$stage" && zip -qrX "$out/$slug.zip" "$slug")
echo "$out/$slug.zip"

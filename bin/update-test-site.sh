#!/usr/bin/env bash
# Starts a WordPress Playground for the update tests (tests/update): the theme and plugin
# are INSTALLED from release ZIPs built from this checkout (not mounted, so an update can
# never touch the repository), and dev/mu-github-mock.php stands in for GitHub with a
# newer release of each package built the same way.
#
# Usage: bin/update-test-site.sh [port]      (default port 9410). Dev-only.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PORT="${1:-9410}"
WORK="$ROOT/.playground/update-test"
export NODE_USE_ENV_PROXY=1

rm -rf "$WORK"
mkdir -p "$WORK/installed" "$WORK/next" "$WORK/invalid" "$WORK/renamed"

# 1. The installed version: release ZIPs of the current checkout.
bash "$ROOT/bin/build-zip.sh" theme "$WORK/installed" >/dev/null
bash "$ROOT/bin/build-zip.sh" plugin "$WORK/installed" >/dev/null

# 2. The "next" release: a copy with both versions bumped by the real bump script.
NEXT="$(mktemp -d)"
trap 'rm -rf "$NEXT"' EXIT
mkdir -p "$NEXT/bin" "$NEXT/wp-content/themes" "$NEXT/wp-content/plugins"
cp "$ROOT/bin/build-zip.sh" "$NEXT/bin/"
cp -r "$ROOT/wp-content/themes/timetools-theme" "$NEXT/wp-content/themes/"
cp -r "$ROOT/wp-content/plugins/timetools-core" "$NEXT/wp-content/plugins/"
declare -A VER
for pkg in theme plugin; do
	cur="$(TIMETOOLS_ROOT="$NEXT" node "$ROOT/bin/release.mjs" info "$pkg" | node -pe 'JSON.parse(require("fs").readFileSync(0)).version')"
	next="$(node -pe "const [a,b]='$cur'.split('.').map(Number); a+'.'+(b+1)+'.0'")"
	dir="$NEXT/$(TIMETOOLS_ROOT="$NEXT" node "$ROOT/bin/release.mjs" info "$pkg" | node -pe 'JSON.parse(require("fs").readFileSync(0)).dir')"
	# Make sure there is something to release, then bump exactly as a real release does.
	sed -i '0,/^## \[Unreleased\]$/s//## [Unreleased]\n\n### Changed\n- Update test build./' "$dir/CHANGELOG.md"
	TIMETOOLS_ROOT="$NEXT" node "$ROOT/bin/release.mjs" bump "$pkg" "$next" >/dev/null
	TIMETOOLS_ROOT="$NEXT" node "$ROOT/bin/release.mjs" info "$pkg" | node -pe 'JSON.parse(require("fs").readFileSync(0)).notes' > "$WORK/next/$(basename "$dir")-notes.md"
	bash "$NEXT/bin/build-zip.sh" "$pkg" "$WORK/next" >/dev/null
	VER[$pkg]="$next"
done
printf '{"theme":"%s","plugin":"%s"}\n' "${VER[theme]}" "${VER[plugin]}" > "$WORK/next/versions.json"

# 3. Broken packages: no main file; and a top folder with another name.
mkdir -p "$NEXT/bad/timetools-core" && echo "not a plugin" > "$NEXT/bad/timetools-core/readme.txt"
(cd "$NEXT/bad" && zip -qr "$WORK/invalid/timetools-core.zip" timetools-core)
mkdir -p "$NEXT/ren" && (cd "$NEXT/ren" && unzip -q "$WORK/next/timetools-core.zip" && mv timetools-core "timetools-core-${VER[plugin]}" && zip -qr "$WORK/renamed/timetools-core.zip" "timetools-core-${VER[plugin]}")

exec npx --no-install wp-playground-cli server \
	--port="$PORT" \
	--php=8.3 \
	--wp=latest \
	--define-bool WP_DEBUG true \
	--define-bool WP_DEBUG_LOG true \
	--define-bool WP_DEBUG_DISPLAY false \
	--mount "$ROOT/dev:/wordpress/wp-content/timetools-dev" \
	--mount "$ROOT/dev/mu-github-mock.php:/wordpress/wp-content/mu-plugins/timetools-github-mock.php" \
	--mount "$WORK:/wordpress/wp-content/timetools-update-test" \
	--blueprint="$ROOT/dev/blueprint-update-test.json"

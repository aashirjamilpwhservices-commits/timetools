#!/usr/bin/env bash
# Starts the development WordPress (WordPress Playground: PHP-WASM + SQLite) with the
# repository's theme and plugin mounted, then applies dev/blueprint.json.
#
# Usage: bin/playground.sh [port]      (default port 9400)
# Dev-only. Needs network access to wordpress.org hosts (see CLAUDE.md).
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PORT="${1:-${PLAYGROUND_PORT:-9400}}"

# Node's built-in fetch ignores HTTPS_PROXY unless this is set (Node >= 22.21).
export NODE_USE_ENV_PROXY=1

MOUNTS=(--mount "$ROOT/dev:/wordpress/wp-content/timetools-dev" --mount "$ROOT/dev/mu-dev.php:/wordpress/wp-content/mu-plugins/timetools-dev.php" --mount "$ROOT/content:/wordpress/wp-content/timetools-content")
[ -d "$ROOT/wp-content/themes/timetools-theme" ] &&
	MOUNTS+=(--mount "$ROOT/wp-content/themes/timetools-theme:/wordpress/wp-content/themes/timetools-theme")
[ -d "$ROOT/wp-content/plugins/timetools-core" ] &&
	MOUNTS+=(--mount "$ROOT/wp-content/plugins/timetools-core:/wordpress/wp-content/plugins/timetools-core")

exec npx --no-install wp-playground-cli server \
	--port="$PORT" \
	--php=8.3 \
	--wp=latest \
	--define-bool WP_DEBUG true \
	--define-bool WP_DEBUG_LOG true \
	--define-bool WP_DEBUG_DISPLAY false \
	"${MOUNTS[@]}" \
	--blueprint="$ROOT/dev/blueprint.json"

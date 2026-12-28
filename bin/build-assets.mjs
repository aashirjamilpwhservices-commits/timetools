#!/usr/bin/env node
// Builds the theme's front-end assets. Dev-only; the built files are committed so the theme
// works straight from the repository and from release ZIPs.
//
// 1. CSS: concatenates assets/src/css/*.css (sorted by file name) → assets/css/main.min.css
// 2. JS:  minifies each assets/src/js/*.js → assets/js/<name>.min.js
// 3. Tools: bundles each tool's engine.js + ui.js → tools/<tool>/calculator.min.js
// 4. Icons: writes inc/icons.php with the SVG path data of ONLY the Material Symbols
//    (Outlined, weight 400) listed in ICONS below — never the full icon set.
//
// Usage: node bin/build-assets.mjs
import { readFileSync, writeFileSync, readdirSync, existsSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { createRequire } from 'node:module';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const theme = join(root, 'wp-content/themes/timetools-theme');
const require = createRequire(import.meta.url);

export const ICONS = [
	'menu', 'close', 'schedule', 'calculate', 'print', 'download', 'delete', 'add', 'remove',
	'keyboard_arrow_down', 'check_circle', 'error', 'info', 'arrow_forward', 'chevron_right', 'search',
	'lunch_dining', 'bedtime', 'event', 'payments', 'table_view', 'mail', 'article',
	'help', 'description', 'history', 'lock', 'content_copy', 'link',
	'dark_mode', 'light_mode',
	// Tool icons (the choices in the plugin's Tool listing box: timetools_core_tool_icon_choices()).
	'punch_clock', 'timer', 'avg_time', 'more_time', 'update', 'alarm', 'hourglass_top', 'timelapse',
	'pace', 'avg_pace', 'calendar_month', 'calendar_clock', 'date_range', 'today', 'edit_calendar',
	'pending_actions', 'work', 'work_history', 'functions', 'percent', 'receipt_long', 'swap_horiz',
	'sync_alt', 'apps', 'search_off',
];

// Light/dark: colour tokens are written once as `--tt-x: light-dark(LIGHT, DARK);`. Browsers
// without light-dark() would drop those values, so this adds a light-only copy for them
// (the inline head script also hides the toggle there).
export function lightDarkFallback(css) {
	const decls = [];
	const re = /(--tt-[\w-]+)\s*:\s*light-dark\(/g;
	let m;
	while ((m = re.exec(css))) {
		let depth = 1;
		let i = re.lastIndex;
		let comma = -1;
		for (; i < css.length && depth > 0; i++) {
			const c = css[i];
			if (c === '(') depth++;
			else if (c === ')') depth--;
			else if (c === ',' && depth === 1 && comma < 0) comma = i;
		}
		if (comma < 0) throw new Error(`lightDarkFallback: no light value for ${m[1]}`);
		decls.push(`${m[1]}: ${css.slice(re.lastIndex, comma).trim()};`);
	}
	if (!decls.length) return '';
	return `@supports not (color: light-dark(#000, #fff)) {\n:root {\n${decls.join('\n')}\n}\n}\n`;
}

// Conservative CSS minifier: drops comments and collapses whitespace. Spaces before ':'
// and around '+'/'-' are kept (descendant selectors like `.a :where(b)`, and calc()).
export function minifyCss(css) {
	return css
		.replace(/\/\*[\s\S]*?\*\//g, '')
		.replace(/\s+/g, ' ')
		.replace(/\s*([{};,>~])\s*/g, '$1')
		.replace(/:\s+/g, ':')
		.replace(/;}/g, '}')
		.trim();
}

// Conservative JS minifier: removes comments and indentation only (no renaming), so the
// output is always equivalent to the source.
export function minifyJs(js) {
	return js
		.replace(/^\s*\/\/.*$/gm, '')
		.replace(/\/\*[\s\S]*?\*\//g, '')
		.split('\n')
		.map((l) => l.trim())
		.filter(Boolean)
		.join('\n');
}

// Joins a tool's pure engine module and its UI module into one IIFE (no module loader,
// one request, nothing global). The engine stays importable as-is by the unit tests.
// Shared helpers in tools/shared/ are inlined too: `import { x } from '../shared/name.js';`.
export function bundleTool(engine, ui, readShared = (name) => readFileSync(join(root, 'wp-content/plugins/timetools-core/tools/shared', name), 'utf8')) {
	const strip = (src) => src.replace(/^export (const|function|let) /gm, '$1 ');
	const eng = strip(engine);
	const shared = [];
	const view = ui
		.replace(/^import\s*\{[\s\S]*?\}\s*from\s*'\.\/engine\.js';\s*$/m, '')
		.replace(/^import\s*\{[\s\S]*?\}\s*from\s*'\.\.\/shared\/([a-z0-9-]+\.js)';\s*$/gm, (m, name) => {
			shared.push(strip(readShared(name)));
			return '';
		});
	if (/^\s*(import|export)\s/m.test(eng + view + shared.join('\n'))) throw new Error('bundleTool: unexpected import/export left');
	return minifyJs(`(() => {\n'use strict';\n${shared.join('\n')}\n${eng}\n${view}\n})();`);
}

function build() {
	const cssDir = join(theme, 'assets/src/css');
	const css = readdirSync(cssDir)
		.filter((f) => f.endsWith('.css'))
		.sort()
		.map((f) => readFileSync(join(cssDir, f), 'utf8'))
		.join('\n');
	writeFileSync(join(theme, 'assets/css/main.min.css'), minifyCss(css + '\n' + lightDarkFallback(css)) + '\n');

	const jsDir = join(theme, 'assets/src/js');
	for (const f of readdirSync(jsDir).filter((n) => n.endsWith('.js'))) {
		writeFileSync(join(theme, 'assets/js', f.replace(/\.js$/, '.min.js')), minifyJs(readFileSync(join(jsDir, f), 'utf8')) + '\n');
	}

	// Tools: bundle each tool's engine.js + ui.js into one classic deferred script.
	const toolsDir = join(root, 'wp-content/plugins/timetools-core/tools');
	for (const tool of readdirSync(toolsDir)) {
		const dir = join(toolsDir, tool);
		const engineFile = join(dir, 'engine.js');
		const uiFile = join(dir, 'ui.js');
		if (!existsSync(engineFile) || !existsSync(uiFile)) continue;
		writeFileSync(join(dir, 'calculator.min.js'), bundleTool(readFileSync(engineFile, 'utf8'), readFileSync(uiFile, 'utf8')) + '\n');
	}

	const symbolsDir = dirname(require.resolve('@material-symbols/svg-400/package.json'));
	const entries = ICONS.map((name) => {
		const svg = readFileSync(join(symbolsDir, 'outlined', `${name}.svg`), 'utf8');
		const d = svg.match(/ d="([^"]+)"/)[1];
		return `\t'${name}' => '${d}',`;
	});
	writeFileSync(
		join(theme, 'inc/icons.php'),
		`<?php
/**
 * Generated by bin/build-assets.mjs — do not edit by hand.
 * Google Material Symbols (Outlined, weight 400), Apache License 2.0.
 * Only the icons the site uses; viewBox "0 -960 960 960".
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
${entries.join('\n')}
);
`,
	);
	console.log(`built: main.min.css, ${readdirSync(jsDir).length} js file(s), ${ICONS.length} icons`);
}

if (process.argv[1] === fileURLToPath(import.meta.url)) build();

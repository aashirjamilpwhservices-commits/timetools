// Tooling sanity tests. Calculation-engine tests (brief Part 4.9) are added in Phase 3
// next to the engine module, in this same folder, run by `npm run test:unit`.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const read = (p) => readFileSync(new URL(`../../${p}`, import.meta.url), 'utf8');

test('dev blueprint is valid JSON and installs Rank Math (free)', () => {
	const bp = JSON.parse(read('dev/blueprint.json'));
	assert.ok(Array.isArray(bp.steps));
	const install = bp.steps.find((s) => s.step === 'installPlugin');
	assert.equal(install.pluginData.slug, 'seo-by-rank-math');
});

test('CLAUDE.md carries the release rule word for word', () => {
	const md = read('CLAUDE.md');
	assert.match(md, /Never bump a version, open a release pull request, merge a release, or publish a release on your own initiative\./);
	assert.match(md, /A "yes" covers that one release only, never future ones\./);
});

test('light/dark: every colour token has a light fallback, and no component hard-codes colours', async () => {
	const { lightDarkFallback } = await import('../../bin/build-assets.mjs');
	const out = lightDarkFallback(':root{--tt-a: light-dark(#fff, #000); --tt-b: light-dark(rgb(1 2 3 / 0.5), rgb(0 0 0 / 0.2));}');
	assert.match(out, /@supports not \(color: light-dark\(#000, #fff\)\)/);
	assert.match(out, /--tt-a: #fff;/);
	assert.match(out, /--tt-b: rgb\(1 2 3 \/ 0\.5\);/);
	const tokens = read('wp-content/themes/timetools-theme/assets/src/css/01-tokens.css');
	const colourTokens = [...tokens.matchAll(/(--tt-(?:ink|text|surface|border|inverse|on-|accent-\d|success|warning|danger|info|overlay|shadow-tint)[\w-]*)\s*:\s*([^;]+);/g)];
	for (const [, name, value] of colourTokens) assert.match(value, /^light-dark\(/, `${name} needs a light and a dark value`);
	const built = read('wp-content/themes/timetools-theme/assets/css/main.min.css');
	assert.match(built, /@supports not \(color:light-dark\(#000,#fff\)\)/);
	for (const f of ['02-base.css', '03-layout.css', '04-components.css', '05-content.css', '09-print.css']) {
		const css = read(`wp-content/themes/timetools-theme/assets/src/css/${f}`).replace(/\/\*[\s\S]*?\*\//g, '');
		assert.doesNotMatch(css, /#[0-9a-f]{3,8}\b|rgba?\(|hsla?\(/i, `${f}: use colour tokens`);
	}
	for (const tool of ['time-card-calculator', 'military-time-converter', 'timesheet-template', 'hours-from-now', 'hours-calculator']) {
		const css = read(`wp-content/plugins/timetools-core/tools/${tool}/tool.css`).replace(/\/\*[\s\S]*?\*\//g, '');
		assert.doesNotMatch(css, /#[0-9a-f]{3,8}\b|rgba?\(|hsla?\(/i, `${tool}/tool.css: use colour tokens`);
	}
});

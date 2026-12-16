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

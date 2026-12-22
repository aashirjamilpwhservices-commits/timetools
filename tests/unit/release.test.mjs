// Release tooling (brief Part 9.2): version consistency, bump-version, release notes, and the
// updater copies in theme and plugin staying identical.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { cpSync, mkdtempSync, readFileSync, writeFileSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { execFileSync, spawnSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const SCRIPT = path.join(ROOT, 'bin/release.mjs');

function copy() {
	const dir = mkdtempSync(path.join(tmpdir(), 'tt-release-'));
	for (const d of ['wp-content/themes/timetools-theme', 'wp-content/plugins/timetools-core']) {
		cpSync(path.join(ROOT, d), path.join(dir, d), {
			recursive: true,
			filter: (s) => !['launch-content', 'assets', 'tools'].includes(path.relative(path.join(ROOT, d), s).split(path.sep)[0]),
		});
	}
	// A fixed starting point, whatever the real versions are: both packages at 0.1.0 with one
	// unreleased changelog entry (as before a release).
	const fix = (rel, re, to) => {
		const f = path.join(dir, rel);
		writeFileSync(f, readFileSync(f, 'utf8').replace(re, to));
	};
	const theme = 'wp-content/themes/timetools-theme/';
	const plugin = 'wp-content/plugins/timetools-core/';
	fix(theme + 'style.css', /^(Version:\s*)\S+$/m, '$10.1.0');
	fix(theme + 'functions.php', /(define\( 'TIMETOOLS_THEME_VERSION', ')[^']+/, '$10.1.0');
	fix(plugin + 'timetools-core.php', /^( \* Version:\s*)\S+$/m, '$10.1.0');
	fix(plugin + 'timetools-core.php', /(define\( 'TIMETOOLS_CORE_VERSION', ')[^']+/, '$10.1.0');
	fix(plugin + 'readme.txt', /^(Stable tag:\s*)\S+$/m, '$10.1.0');
	for (const log of [theme + 'CHANGELOG.md', plugin + 'CHANGELOG.md']) {
		fix(log, /^## \[Unreleased\]\s*$/m, '## [Unreleased]\n\n### Added\n- Fixture entry.\n');
	}
	return dir;
}
const run = (dir, ...args) => spawnSync('node', [SCRIPT, ...args], { env: { ...process.env, TIMETOOLS_ROOT: dir }, encoding: 'utf8' });
const read = (dir, p) => readFileSync(path.join(dir, p), 'utf8');

test('versions agree in every file of both packages', () => {
	const r = run(ROOT, 'check');
	assert.equal(r.status, 0, r.stderr);
});

test('bump sets every version spot and dates the changelog section', () => {
	const dir = copy();
	try {
		const r = run(dir, 'bump', 'plugin', '9.9.0'); // a version no real changelog has
		assert.equal(r.status, 0, r.stderr);
		const main = read(dir, 'wp-content/plugins/timetools-core/timetools-core.php');
		assert.match(main, /^ \* Version:\s+9\.9\.0$/m);
		assert.match(main, /define\( 'TIMETOOLS_CORE_VERSION', '9\.9\.0' \);/);
		assert.match(read(dir, 'wp-content/plugins/timetools-core/readme.txt'), /^Stable tag: 9\.9\.0$/m);
		const log = read(dir, 'wp-content/plugins/timetools-core/CHANGELOG.md');
		assert.match(log, /## \[Unreleased\]\n\n## \[9\.9\.0\] - \d{4}-\d{2}-\d{2}\n/);
		// The theme is untouched: packages are versioned independently.
		assert.match(read(dir, 'wp-content/themes/timetools-theme/style.css'), /^Version:\s+0\.1\.0$/m);

		const info = JSON.parse(run(dir, 'info', 'plugin').stdout);
		assert.equal(info.tag, 'plugin-v9.9.0');
		assert.equal(info.released, true);
		assert.match(info.notes, /^### Added/m);
		assert.match(info.notes, /<!-- timetools: requires=6\.5 tested=7\.2 requires_php=8\.0 -->/);

		// Nothing left to release now.
		assert.notEqual(run(dir, 'bump', 'plugin', '9.10.0').status, 0);
	} finally {
		rmSync(dir, { recursive: true, force: true });
	}
});

test('bump refuses bad input and lower versions', () => {
	const dir = copy();
	try {
		assert.notEqual(run(dir, 'bump', 'theme', '1.2').status, 0);
		assert.notEqual(run(dir, 'bump', 'theme', '0.0.9').status, 0);
		assert.notEqual(run(dir, 'bump', 'other', '1.0.0').status, 0);
	} finally {
		rmSync(dir, { recursive: true, force: true });
	}
});

test('check fails when a version spot disagrees', () => {
	const dir = copy();
	try {
		const f = path.join(dir, 'wp-content/themes/timetools-theme/functions.php');
		writeFileSync(f, readFileSync(f, 'utf8').replace("'TIMETOOLS_THEME_VERSION', '0.1.0'", "'TIMETOOLS_THEME_VERSION', '0.1.1'"));
		const r = run(dir, 'check');
		assert.notEqual(r.status, 0);
		assert.match(r.stderr, /versions differ/);
	} finally {
		rmSync(dir, { recursive: true, force: true });
	}
});

test('an unbumped version is not treated as released', () => {
	const dir = copy();
	try {
		const info = JSON.parse(run(dir, 'info', 'theme').stdout);
		assert.equal(info.tag, `theme-v${info.version}`);
		assert.equal(info.released, false);
	} finally {
		rmSync(dir, { recursive: true, force: true });
	}
});

test('release ZIP has the slug as its top folder and no dev files', () => {
	const out = mkdtempSync(path.join(tmpdir(), 'tt-zip-'));
	try {
		for (const [pkg, slug] of [['theme', 'timetools-theme'], ['plugin', 'timetools-core']]) {
			execFileSync('bash', [path.join(ROOT, 'bin/build-zip.sh'), pkg, out]);
			const names = execFileSync('unzip', ['-Z1', path.join(out, `${slug}.zip`)], { encoding: 'utf8' }).trim().split('\n');
			assert.ok(names.every((n) => n.startsWith(`${slug}/`)), `${slug}: every file under ${slug}/`);
			assert.ok(!names.some((n) => /\.distignore|\.map$|\/assets\/src\/|\/tests\/|node_modules/.test(n)), `${slug}: no dev files`);
			assert.ok(names.includes(pkg === 'theme' ? `${slug}/style.css` : `${slug}/timetools-core.php`));
		}
	} finally {
		rmSync(out, { recursive: true, force: true });
	}
});

test('theme and plugin ship the same updater (only names differ)', () => {
	const plugin = read(ROOT, 'wp-content/plugins/timetools-core/includes/class-timetools-core-updater.php');
	const theme = read(ROOT, 'wp-content/themes/timetools-theme/inc/class-timetools-theme-updater.php');
	const norm = (s) => s.replace(/Timetools_(Core|Theme)_Updater/g, 'X').replace(/timetools-(core|theme)/g, 'x');
	assert.equal(norm(theme), norm(plugin));
	assert.match(read(ROOT, 'wp-content/themes/timetools-theme/style.css'), /^Update URI:\s+https:\/\/github\.com\/[^/\s]+\/[^/\s]+$/m);
	assert.match(read(ROOT, 'wp-content/plugins/timetools-core/timetools-core.php'), /^ \* Update URI:\s+https:\/\/github\.com\/[^/\s]+\/[^/\s]+$/m);
});

#!/usr/bin/env node
// Release helper for the two packages. Dev-only; never shipped.
//
//   node bin/release.mjs check                 versions agree everywhere in both packages
//   node bin/release.mjs bump <theme|plugin> X.Y.Z
//                                              set the version everywhere and move the
//                                              changelog's "Unreleased" entries under it
//   node bin/release.mjs info <theme|plugin>   JSON: slug, version, tag, changelog section,
//                                              release notes (used by release.yml)
//
// Versions live in: theme style.css header + TIMETOOLS_THEME_VERSION + CHANGELOG.md;
// plugin main-file header + TIMETOOLS_CORE_VERSION + readme.txt "Stable tag" + CHANGELOG.md.
// TIMETOOLS_ROOT points the script at another checkout (tests use a temporary copy).
import { readFileSync, writeFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = process.env.TIMETOOLS_ROOT || path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const SEMVER = /^\d+\.\d+\.\d+$/;

export const PACKAGES = {
	theme: {
		slug: 'timetools-theme',
		dir: 'wp-content/themes/timetools-theme',
		prefix: 'theme-v',
		spots: [
			{ file: 'style.css', re: /^(Version:\s*)(\S+)$/m },
			{ file: 'functions.php', re: /(define\( 'TIMETOOLS_THEME_VERSION', ')([^']+)(' \);)/ },
		],
		meta: { file: 'style.css', requires: /^Requires at least:\s*(\S+)/m, tested: /^Tested up to:\s*(\S+)/m, requires_php: /^Requires PHP:\s*(\S+)/m },
	},
	plugin: {
		slug: 'timetools-core',
		dir: 'wp-content/plugins/timetools-core',
		prefix: 'plugin-v',
		spots: [
			{ file: 'timetools-core.php', re: /^( \* Version:\s*)(\S+)$/m },
			{ file: 'timetools-core.php', re: /(define\( 'TIMETOOLS_CORE_VERSION', ')([^']+)(' \);)/ },
			{ file: 'readme.txt', re: /^(Stable tag:\s*)(\S+)$/m },
		],
		meta: { file: 'readme.txt', requires: /^Requires at least:\s*(\S+)/m, tested: /^Tested up to:\s*(\S+)/m, requires_php: /^Requires PHP:\s*(\S+)/m },
	},
};

const file = (pkg, f) => path.join(ROOT, PACKAGES[pkg].dir, f);
const read = (pkg, f) => readFileSync(file(pkg, f), 'utf8');

function fail(msg) {
	console.error(`ERROR: ${msg}`);
	process.exit(1);
}

/** Every place the version appears, with its value. */
export function versions(pkg) {
	return PACKAGES[pkg].spots.map((s) => {
		const m = read(pkg, s.file).match(s.re);
		return { file: s.file, version: m ? m[2] : null };
	});
}

/** Changelog section for a version ("## [X.Y.Z] - YYYY-MM-DD"), or null. */
export function section(pkg, version) {
	const log = read(pkg, 'CHANGELOG.md');
	const esc = version.replace(/[.[\]]/g, '\\$&');
	const m = log.match(new RegExp(`^## \\[${esc}\\](?: - (\\d{4}-\\d{2}-\\d{2}))?\\s*$([\\s\\S]*?)(?=^## \\[|(?![\\s\\S]))`, 'm'));
	return m ? { date: m[1] || null, body: m[2].trim() } : null;
}

export function check(pkg) {
	const errors = [];
	const found = versions(pkg);
	for (const f of found) if (!f.version) errors.push(`${pkg}: no version found in ${f.file}`);
	const set = [...new Set(found.map((f) => f.version))];
	if (set.length > 1) errors.push(`${pkg}: versions differ: ${found.map((f) => `${f.file}=${f.version}`).join(', ')}`);
	if (set[0] && !SEMVER.test(set[0])) errors.push(`${pkg}: version "${set[0]}" is not X.Y.Z`);
	if (!section(pkg, 'Unreleased')) errors.push(`${pkg}: CHANGELOG.md has no "## [Unreleased]" section`);
	const s = set[0] && section(pkg, set[0]);
	if (s && !s.date) errors.push(`${pkg}: changelog section for ${set[0]} has no date`);
	return errors;
}

const cmp = (a, b) => {
	const x = a.split('.').map(Number), y = b.split('.').map(Number);
	for (let i = 0; i < 3; i++) if (x[i] !== y[i]) return x[i] - y[i];
	return 0;
};

export function bump(pkg, version, date = new Date().toISOString().slice(0, 10)) {
	if (!PACKAGES[pkg]) fail('package must be "theme" or "plugin"');
	if (!SEMVER.test(version || '')) fail('version must be X.Y.Z, e.g. 1.2.0');
	const errors = check(pkg);
	if (errors.length) fail(errors.join('\n'));
	const current = versions(pkg)[0].version;
	if (cmp(version, current) <= 0) fail(`${version} is not higher than the current ${current}`);
	if (section(pkg, version)) fail(`CHANGELOG.md already has a section for ${version}`);
	const unreleased = section(pkg, 'Unreleased');
	if (!/^\s*[-*] /m.test(unreleased.body)) fail('the "Unreleased" changelog section is empty: nothing to release');

	for (const s of PACKAGES[pkg].spots) {
		const text = read(pkg, s.file);
		writeFileSync(file(pkg, s.file), text.replace(s.re, (m, a, v) => a + version + m.slice(a.length + v.length)));
	}
	const log = read(pkg, 'CHANGELOG.md');
	writeFileSync(file(pkg, 'CHANGELOG.md'), log.replace(/^## \[Unreleased\]\s*$/m, `## [Unreleased]\n\n## [${version}] - ${date}`));
	const after = check(pkg);
	if (after.length) fail(after.join('\n'));
	return version;
}

export function info(pkg) {
	const p = PACKAGES[pkg];
	const version = versions(pkg)[0].version;
	const s = section(pkg, version);
	const metaText = read(pkg, p.meta.file);
	const meta = Object.fromEntries(['requires', 'tested', 'requires_php'].map((k) => [k, (metaText.match(p.meta[k]) || [])[1] || '']));
	const notes = s
		? `${s.body}\n\n<!-- timetools: requires=${meta.requires} tested=${meta.tested} requires_php=${meta.requires_php} -->\n`
		: '';
	return { package: pkg, slug: p.slug, dir: p.dir, version, tag: `${p.prefix}${version}`, released: Boolean(s && s.date), notes };
}

if (process.argv[1] && path.resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
	const [cmd, pkg, version] = process.argv.slice(2);
	if (cmd === 'check') {
		const errors = [...check('theme'), ...check('plugin')];
		if (errors.length) fail(errors.join('\n'));
		for (const k of Object.keys(PACKAGES)) console.log(`${k}: ${versions(k)[0].version} (consistent)`);
	} else if (cmd === 'bump') {
		bump(pkg, version);
		console.log(`${pkg} set to ${version}; changelog updated. Review, then commit "Release ${PACKAGES[pkg].slug} v${version}".`);
	} else if (cmd === 'info') {
		if (!PACKAGES[pkg]) fail('package must be "theme" or "plugin"');
		process.stdout.write(JSON.stringify(info(pkg)));
	} else {
		fail('usage: release.mjs check | bump <theme|plugin> X.Y.Z | info <theme|plugin>');
	}
}

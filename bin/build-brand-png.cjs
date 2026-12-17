#!/usr/bin/env node
// Renders the brand PNGs from the SVGs written by bin/build-brand.py (dev-only; outputs are
// committed). Chromium draws each SVG at the exact pixel size.
// Usage: node bin/build-brand-png.cjs [--preview <file.png>]
// Output (theme assets/images/brand/):
//   favicon-32.png         32×32 tab icon (rounded tile, transparent corners)
//   apple-touch-icon.png   180×180, full-bleed tile (iOS rounds the corners itself)
//   site-icon-512.png      512×512 WordPress site icon (also the Organization logo)
//   logo.png / logo-dark.png  horizontal logo, 960 px wide, transparent
//   social-default.png     1200×630 default share image (logo and tagline on white)
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const root = path.join(__dirname, '..');
const dir = path.join(root, 'wp-content/themes/timetools-theme/assets/images/brand');
const fonts = path.join(root, 'wp-content/themes/timetools-theme/assets/fonts');
const svg = (name) => fs.readFileSync(path.join(dir, name), 'utf8');
const font = (w) => `@font-face{font-family:P;font-weight:${w};src:url(data:font/woff2;base64,${fs.readFileSync(path.join(fonts, `poppins-latin-${w}-normal.woff2`)).toString('base64')})}`;
const TAGLINE = 'Count your hours. Know your pay.';

// Full-bleed mark for iOS: same drawing, square tile.
const fullBleed = svg('mark.svg').replace(/rx="[\d.]+"/, 'rx="0"');

const jobs = [
	{ file: 'favicon-32.png', w: 32, h: 32, html: svg('favicon.svg') },
	{ file: 'apple-touch-icon.png', w: 180, h: 180, html: fullBleed },
	{ file: 'site-icon-512.png', w: 512, h: 512, html: svg('mark.svg') },
	{ file: 'logo.png', w: 960, h: Math.round(960 * 48 / 214), html: svg('logo.svg') },
	{ file: 'logo-dark.png', w: 960, h: Math.round(960 * 48 / 214), html: svg('logo-dark.svg') },
	{
		file: 'social-default.png', w: 1200, h: 630, opaque: true,
		html: `<div style="width:1200px;height:630px;background:#fff;display:grid;place-content:center;justify-items:center;gap:36px;font-family:P">
			<div style="width:720px">${svg('logo.svg').replace(/width="\d+" height="\d+"/, 'width="720" height="161"')}</div>
			<p style="margin:0;font-size:40px;font-weight:500;color:#475569;letter-spacing:-0.01em">${TAGLINE}</p></div>`,
	},
];

(async () => {
	const browser = await chromium.launch();
	const page = await browser.newPage({ deviceScaleFactor: 1 });
	for (const job of jobs) {
		await page.setViewportSize({ width: job.w, height: job.h });
		const inner = job.html.replace(/<svg([^>]*?) width="\d+" height="\d+"/, '<svg$1 width="100%" height="100%"');
		await page.setContent(`<!doctype html><style>${font(500)}*{margin:0}html,body{width:${job.w}px;height:${job.h}px;background:transparent;overflow:hidden}svg{display:block}</style>${job.opaque ? job.html : inner}`);
		await page.evaluate(() => document.fonts.ready);
		await page.screenshot({ path: path.join(dir, job.file), omitBackground: !job.opaque });
		console.log('Wrote', job.file, `${job.w}x${job.h}`);
	}

	const i = process.argv.indexOf('--preview');
	if (i > 0) {
		// Review sheet: logos on the light and dark header colours, icons at real sizes.
		await page.setViewportSize({ width: 1100, height: 760 });
		const b64 = (f) => `data:image/png;base64,${fs.readFileSync(path.join(dir, f)).toString('base64')}`;
		await page.setContent(`<!doctype html><style>${font(500)}body{margin:0;font-family:P}
			.row{display:flex;align-items:center;gap:40px;padding:36px 48px}
			.l{background:#fff}.d{background:#0f1722}.f{background:#f8fafc}.fd{background:#172130}</style>
			<div class="row l"><div style="height:48px">${svg('logo.svg').replace(/width="\d+" height="\d+"/, 'height="48"')}</div><div style="height:32px">${svg('logo.svg').replace(/width="\d+" height="\d+"/, 'height="32"')}</div>
			<img src="${b64('favicon-32.png')}" width="16"><img src="${b64('favicon-32.png')}" width="32"><img src="${b64('apple-touch-icon.png')}" width="90" style="border-radius:20px"></div>
			<div class="row d"><div style="height:48px">${svg('logo-dark.svg').replace(/width="\d+" height="\d+"/, 'height="48"')}</div><div style="height:32px">${svg('logo-dark.svg').replace(/width="\d+" height="\d+"/, 'height="32"')}</div>
			<img src="${b64('favicon-32.png')}" width="16"><img src="${b64('favicon-32.png')}" width="32"></div>
			<div class="row f"><img src="${b64('social-default.png')}" width="480" style="border:1px solid #e2e8f0"><div style="height:160px">${svg('mark.svg').replace(/width="\d+" height="\d+"/, 'height="160"')}</div><div style="height:160px">${svg('mark-dark.svg').replace(/width="\d+" height="\d+"/, 'height="160"')}</div></div>`);
		await page.screenshot({ path: process.argv[i + 1], fullPage: true });
	}
	await browser.close();
})();

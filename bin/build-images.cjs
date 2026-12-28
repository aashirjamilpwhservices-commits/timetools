#!/usr/bin/env node
// Builds the original featured graphics for the guides (no stock photos, no AI images):
// simple teal diagrams drawn in HTML, screenshotted with Playwright at 1200×675, then
// saved as WebP by bin/to-webp.py. Dev-only. Output: launch-content/images/<name>.webp
// Usage: node bin/build-images.cjs [name ...]   (no names: build all)
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const fs = require('fs');

const root = path.join(__dirname, '..');
const fonts = path.join(root, 'wp-content/themes/timetools-theme/assets/fonts');
const out = path.join(root, 'wp-content/plugins/timetools-core/launch-content/images');
const fontFiles = fs.readdirSync(fonts).filter((f) => f.endsWith('.woff2'));
const face = fontFiles.map((f) => {
	const w = (f.match(/(400|500|600)/) || ['400'])[0];
	return `@font-face{font-family:P;font-weight:${w};src:url(data:font/woff2;base64,${fs.readFileSync(path.join(fonts, f)).toString('base64')})}`;
}).join('');

const css = `${face}
*{box-sizing:border-box;margin:0}
body{width:1200px;height:675px;font-family:P,sans-serif;color:#0f172a;background:linear-gradient(135deg,#f0fdfa 0%,#ccfbf1 100%);display:grid;place-items:center;overflow:hidden}
.card{background:#fff;border-radius:28px;box-shadow:0 20px 50px rgb(15 118 110/.18);padding:48px 56px}
.eyebrow{font-weight:600;color:#0f766e;font-size:26px;letter-spacing:.02em;margin-bottom:18px}
.big{font-weight:600;font-size:64px;line-height:1.1}
.muted{color:#475569}
.row{display:flex;justify-content:space-between;gap:48px;font-size:32px;padding:16px 0;border-bottom:2px dashed #e2e8f0}
.row:last-child{border:0}
.total{background:#f0fdfa;margin:12px -56px -48px;padding:24px 56px;border-radius:0 0 28px 28px;display:flex;justify-content:space-between;font-size:40px;font-weight:600;color:#115e59}
`;

const graphics = {
	'military-time-clock': (() => {
		const pos = (i, r) => { const a = (i / 12) * 2 * Math.PI - Math.PI / 2; return [300 + r * Math.cos(a), 300 + r * Math.sin(a)]; };
		let marks = '';
		for (let i = 1; i <= 12; i++) {
			const [x1, y1] = pos(i, 150); const [x2, y2] = pos(i, 235);
			marks += `<text x="${x1}" y="${y1}" font-size="34" font-weight="600" fill="#0f172a" text-anchor="middle" dominant-baseline="central">${i}</text>`;
			marks += `<text x="${x2}" y="${y2}" font-size="30" font-weight="600" fill="#0f766e" text-anchor="middle" dominant-baseline="central">${i === 12 ? '00' : String(i + 12)}</text>`;
		}
		return `<div class="card" style="width:1140px;display:flex;align-items:center;gap:48px;padding:20px 40px">
		<svg width="600" height="600" viewBox="0 0 600 600" style="flex:none">
			<circle cx="300" cy="300" r="280" fill="#f0fdfa" stroke="#0f766e" stroke-width="6"/>
			<circle cx="300" cy="300" r="192" fill="#fff" stroke="#99f6e4" stroke-width="4"/>
			${marks}<circle cx="300" cy="300" r="8" fill="#0f766e"/></svg>
		<div style="font-size:44px;line-height:1.35;font-weight:600">
			<p style="margin:0">Inner: 12-hour</p>
			<p style="margin:16px 0 0;color:#0f766e">Outer: military</p>
			<p style="margin:40px 0 0">3 PM → <span style="color:#0f766e">1500</span></p></div></div>`;
	})(),
	'overtime-pay': `<div class="card" style="width:860px">
		<p class="eyebrow">Overtime pay = 1.5 × rate after 40 hours</p>
		<div class="row"><span class="muted">Regular 40.00 h × $20.00</span><b>$800.00</b></div>
		<div class="row"><span class="muted">Overtime 10.00 h × $30.00</span><b>$300.00</b></div>
		<div class="total"><span>Gross pay</span><span>$1,100.00</span></div></div>`,
	'no-tax-on-overtime': `<div class="card" style="width:960px">
		<p class="eyebrow">No tax on overtime: only the premium half counts</p>
		<div class="row"><span class="muted">1 overtime hour at 1.5 × $25.00</span><b>$37.50</b></div>
		<div class="row"><span class="muted">Regular part (taxed as usual)</span><b>$25.00</b></div>
		<div class="row"><span>Premium half (deductible)</span><b style="color:#0f766e">$12.50</b></div>
		<div class="total"><span>Limit 2025–2028</span><span>$12,500 · $25,000 joint</span></div></div>`,
	'pay-stub': `<div class="card" style="width:900px">
		<p class="eyebrow">Reading a pay stub: $25/hour, 40 hours, every two weeks</p>
		<div class="row"><span class="muted">Earnings: 80.00 h × $25.00</span><b>$2,000.00</b></div>
		<div class="row"><span class="muted">Federal income tax</span><b>−$156.15</b></div>
		<div class="row"><span class="muted">Social Security 6.2%</span><b>−$124.00</b></div>
		<div class="row"><span class="muted">Medicare 1.45%</span><b>−$29.00</b></div>
		<div class="total"><span>Net pay</span><span>$1,690.85</span></div></div>`,
	'no-tax-explained': `<div class="card" style="width:960px">
		<p class="eyebrow">No tax on overtime: 10 hours at 1.5 × $20.00</p>
		<div class="row"><span class="muted">Overtime pay</span><b>$300.00</b></div>
		<div class="row"><span class="muted">Straight-time part (ordinary wages)</span><b>$200.00</b></div>
		<div class="row"><span>Premium part (deductible)</span><b style="color:#0f766e">$100.00</b></div>
		<div class="total"><span>From 2026</span><span>W-2 box 12, code TT</span></div></div>`,
	'paycheck-texas': `<div class="card" style="width:900px">
		<p class="eyebrow">Texas paycheck: $25/hour, 40 hours, every two weeks</p>
		<div class="row"><span class="muted">Gross pay</span><b>$2,000.00</b></div>
		<div class="row"><span class="muted">Federal income tax</span><b>−$156.15</b></div>
		<div class="row"><span class="muted">Social Security + Medicare</span><b>−$153.00</b></div>
		<div class="row"><span class="muted">Texas income tax</span><b>$0.00</b></div>
		<div class="total"><span>Take-home</span><span>$1,690.85</span></div></div>`,
	'paycheck-florida': `<div class="card" style="width:900px">
		<p class="eyebrow">Florida paycheck: $60,000 salary, twice a month, married</p>
		<div class="row"><span class="muted">Gross pay</span><b>$2,500.00</b></div>
		<div class="row"><span class="muted">Federal income tax</span><b>−$118.33</b></div>
		<div class="row"><span class="muted">Social Security + Medicare</span><b>−$191.25</b></div>
		<div class="row"><span class="muted">Florida income tax</span><b>$0.00</b></div>
		<div class="total"><span>Take-home</span><span>$2,190.42</span></div></div>`,
	'paycheck-washington': `<div class="card" style="width:900px;padding-top:36px">
		<p class="eyebrow">Washington paycheck: $25/hour, 40 hours, every two weeks</p>
		<div class="row" style="padding:10px 0"><span class="muted">Gross pay</span><b>$2,000.00</b></div>
		<div class="row" style="padding:10px 0"><span class="muted">Federal taxes (income, SS, Medicare)</span><b>−$309.15</b></div>
		<div class="row" style="padding:10px 0"><span class="muted">WA Cares 0.58%</span><b>−$11.60</b></div>
		<div class="row" style="padding:10px 0"><span class="muted">WA Paid Leave (employee share)</span><b>−$16.14</b></div>
		<div class="total"><span>Take-home</span><span>$1,663.11</span></div></div>`,
	'lunch-break': `<div class="card" style="width:1000px">
		<p class="eyebrow">A workday with breaks</p>
		<div style="position:relative;height:120px;margin:30px 0 12px">
			<div style="position:absolute;inset:30px 0;background:#0f766e;border-radius:14px"></div>
			<div style="position:absolute;top:30px;bottom:30px;left:47%;width:6%;background:repeating-linear-gradient(45deg,#fff 0 8px,#ccfbf1 8px 16px);border:3px solid #0f766e"></div>
			<div style="position:absolute;top:30px;bottom:30px;left:22%;width:2%;background:#5eead4"></div>
			<div style="position:absolute;top:30px;bottom:30px;left:75%;width:2%;background:#5eead4"></div>
		</div>
		<div style="display:flex;justify-content:space-between;font-size:28px" class="muted"><span>8:00 AM</span><span>12:00–12:30</span><span>4:30 PM</span></div>
		<div style="display:flex;gap:40px;margin-top:34px;font-size:30px">
			<span><b style="color:#0f766e">■</b> Work</span><span><b style="color:#5eead4">■</b> Short break: paid</span><span><b style="color:#99f6e4">▨</b> Meal: unpaid</span></div></div>`,
	'decimal-hours': `<div class="card" style="width:900px;text-align:center">
		<p class="eyebrow">Minutes ÷ 60 = decimal hours</p>
		<p class="big">7:45 <span class="muted" style="font-weight:400">=</span> <span style="color:#0f766e">7.75 h</span></p>
		<div style="display:flex;justify-content:center;gap:28px;margin-top:40px;font-size:30px">
			<span style="background:#f0fdfa;border-radius:14px;padding:14px 22px">15 min = 0.25</span>
			<span style="background:#f0fdfa;border-radius:14px;padding:14px 22px">30 min = 0.50</span>
			<span style="background:#f0fdfa;border-radius:14px;padding:14px 22px">45 min = 0.75</span></div></div>`,
	'what-is-a-timesheet': `<div class="card" style="width:960px;padding:40px 48px">
		<p class="eyebrow">Timesheet</p>
		<table style="width:100%;border-collapse:collapse;font-size:24px">
			<tr style="background:#f0fdfa;color:#115e59"><th style="text-align:left;padding:10px">Day</th><th>In</th><th>Lunch</th><th>Out</th><th style="text-align:right;padding:10px">Hours</th></tr>
			${['Mon', 'Tue', 'Wed', 'Thu', 'Fri'].map((d) => `<tr style="border-bottom:2px solid #e2e8f0"><td style="padding:10px">${d}</td><td style="text-align:center">8:00</td><td style="text-align:center">0:30</td><td style="text-align:center">4:30</td><td style="text-align:right;padding:10px">8.00</td></tr>`).join('')}
			<tr><td style="padding:12px 10px;font-weight:600">Week total</td><td></td><td></td><td></td><td style="text-align:right;padding:10px;font-weight:600;color:#115e59">40.00</td></tr></table></div>`,
};

(async () => {
	const browser = await chromium.launch();
	const page = await browser.newPage({ viewport: { width: 1200, height: 675 }, deviceScaleFactor: 1 });
	const only = process.argv.slice(2);
	for (const [name, html] of Object.entries(graphics).filter(([n]) => !only.length || only.includes(n))) {
		await page.setContent(`<!doctype html><style>${css}</style><body>${html}</body>`);
		await page.evaluate(() => document.fonts.ready);
		const png = path.join(out, `${name}.png`);
		await page.screenshot({ path: png });
		execFileSync('python3', [path.join(__dirname, 'to-webp.py'), png, path.join(out, `${name}.webp`)]);
		fs.unlinkSync(png);
		console.log(`built launch-content/images/${name}.webp`);
	}
	await browser.close();
})();

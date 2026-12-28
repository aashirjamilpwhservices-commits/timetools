// State paycheck calculator: one engine on the Texas, Florida and Washington pages.
// The build brief's tests 1–9 and the fixes brief's acceptance list (2026-12-27), in light
// and dark mode (the project runs every spec in both).
const { test, expect } = require('@playwright/test');
const AxeBuilder = require('@axe-core/playwright').default;
const { shot, benignConsoleError } = require('./helpers');

const PAGES = { TX: '/texas-paycheck-calculator/', FL: '/florida-paycheck-calculator/', WA: '/washington-paycheck-calculator/' };
const net = (page) => page.locator('[data-out="net"]');
const line = (page, label) => page.locator('[data-rows] tr', { hasText: label });
const money = (s) => Number(String(s).replace(/[^0-9.-]/g, ''));

async function open(page, path) {
	await page.goto(path);
	await page.evaluate(() => localStorage.clear());
	await page.reload();
}
// The worked example every intro uses: $25 an hour, 40 hours, biweekly, single.
async function example(page) {
	await page.fill('#tt-pc-rate', '25');
	await page.fill('#tt-pc-hours', '40');
}

test('A1/A2. no state menu, empty fields with examples, empty result, defaults selected', async ({ page }) => {
	const errors = [];
	page.on('pageerror', (e) => errors.push(e.message));
	page.on('console', (m) => m.type() === 'error' && !benignConsoleError(m.text()) && errors.push(m.text()));
	for (const path of Object.values(PAGES)) {
		await open(page, path);
		await expect(page.locator('#tt-pc-state, select[name="state"]')).toHaveCount(0);
		for (const id of ['rate', 'hours', 'othours']) {
			await expect(page.locator(`#tt-pc-${id}`)).toHaveValue('');
			await expect(page.locator(`#tt-pc-${id}`)).toHaveAttribute('placeholder', /^e\.g\. /);
		}
		await expect(page.locator('#tt-pc-hourly')).toBeChecked();
		await expect(page.locator('#tt-pc-freq')).toHaveValue('biweekly');
		await expect(page.locator('#tt-pc-status')).toHaveValue('single');
		await expect(page.locator('[data-result] h3')).toHaveText('Your take-home pay');
		await expect(page.locator('[data-status]')).toHaveText('Enter your pay to see your take-home pay.');
		await expect(net(page)).toHaveText('—');
		await expect(page.locator('[data-tt-paycheck]')).not.toContainText('$0.00');
		await expect(page.locator('[data-required]')).toHaveText('Only your pay and hours are required. Everything else is optional.');
		await expect(page.locator('#tt-pc-rate')).toHaveAttribute('aria-required', 'true');
		await expect(page.locator('#tt-pc-rate')).toHaveAttribute('inputmode', 'decimal');
		await expect(page.locator('[data-action="copy"]')).toBeDisabled();
	}
	expect(errors).toEqual([]);
	await page.screenshot({ path: shot('paycheck-empty.png') });
});

test('1. Texas: $25/h, 40 h, biweekly, single (the intro example)', async ({ page }) => {
	await open(page, PAGES.TX);
	await example(page);
	await expect(net(page)).toHaveText('$1,690.85');
	await expect(line(page, 'Federal income tax')).toContainText('$156.15');
	await expect(line(page, 'Social Security')).toContainText('$124.00');
	await expect(line(page, 'Medicare (1.45%)')).toContainText('$29.00');
	await expect(line(page, 'Texas state income tax')).toContainText('$0.00');
	await expect(line(page, 'Total deductions')).toContainText('$309.15');
	await expect(page.locator('[data-out="netYear"]')).toContainText('$43,962.10');
	await expect(line(page, 'Paid Leave')).toHaveCount(0);
	await expect(page.locator('[data-tt-paycheck]')).not.toContainText('Paid Leave');
	await page.screenshot({ path: shot('paycheck-texas-result.png') });
});

test('C1/C2. total deductions reconcile and the shares add up to 100%', async ({ page }) => {
	for (const path of [PAGES.FL, PAGES.WA]) {
		await open(page, path);
		await example(page);
		await page.click('[data-more] summary');
		await page.fill('#tt-pc-k401', '100');
		await page.fill('#tt-pc-extra', '20');
		await expect(net(page)).not.toHaveText('—');
		const gross = money(await line(page, 'Gross pay').locator('td').first().textContent());
		const total = money(await line(page, 'Total deductions').locator('td').first().textContent());
		const take = money(await net(page).textContent());
		expect(Math.round((gross - total) * 100)).toBe(Math.round(take * 100));
		const shares = await page.locator('[data-share]').allTextContents();
		const sum = shares.reduce((a, s) => a + Number(s.replace('%', '')), 0);
		expect(sum.toFixed(1), path).toBe('100.0');
	}
});

test('2/C3. Florida: $60,000 salary, semimonthly, married filing jointly', async ({ page }) => {
	await open(page, PAGES.FL);
	await page.click('label[for="tt-pc-salary-type"]');
	await expect(page.locator('[data-required]')).toHaveText('Only your salary is required. Everything else is optional.');
	await page.fill('#tt-pc-salary', '$60,000');
	await page.selectOption('#tt-pc-freq', 'semimonthly');
	await page.selectOption('#tt-pc-status', 'mfj');
	await expect(net(page)).toHaveText('$2,190.42');
	await expect(line(page, 'Gross pay')).toContainText('$2,500.00');
	await expect(line(page, 'Gross pay')).toContainText('$60,000.00');
	await expect(line(page, 'Federal income tax')).toContainText('$118.33');
	await expect(line(page, 'Florida state income tax')).toContainText('$0.00');
	// Biweekly $60,000 still shows $60,000 a year.
	await page.selectOption('#tt-pc-freq', 'biweekly');
	await expect(line(page, 'Gross pay')).toContainText('$60,000.00');
});

test('3. Washington: $20/h, 40 + 5 OT, weekly, HOH, both checkboxes', async ({ page }) => {
	await open(page, PAGES.WA);
	await page.fill('#tt-pc-rate', '20');
	await page.fill('#tt-pc-hours', '40');
	await page.fill('#tt-pc-othours', '5');
	await page.selectOption('#tt-pc-freq', 'weekly');
	await page.selectOption('#tt-pc-status', 'hoh');
	await expect(line(page, 'Gross pay')).toContainText('$950.00');
	await expect(line(page, 'Federal income tax')).toContainText('$51.46');
	await expect(line(page, 'WA Cares')).toContainText('$5.51');
	await expect(line(page, 'WA Paid Leave')).toContainText('$7.67');
	await expect(net(page)).toHaveText('$812.68');
	await page.check('#tt-pc-pfml');
	await expect(net(page)).toHaveText('$820.35');
	await page.check('#tt-pc-wacares');
	await expect(net(page)).toHaveText('$825.86');
	await page.uncheck('#tt-pc-pfml');
	await expect(net(page)).toHaveText('$818.19');
	await expect(page.locator('#tt-pc-pfml-help')).toHaveText('Check only if your pay stub shows no Paid Leave deduction.');
	await page.screenshot({ path: shot('paycheck-washington-toggles.png') });
});

test('4/A5. Washington: salary above $184,500, with and without year-to-date pay', async ({ page }) => {
	await open(page, PAGES.WA);
	await page.click('label[for="tt-pc-salary-type"]');
	await page.fill('#tt-pc-salary', '250000');
	await expect(page.locator('[data-warn-cap]')).toBeVisible();
	await expect(page.locator('[data-warn-cap]')).toHaveText('Enter year-to-date pay for an accurate single paycheck; without it the yearly Social Security cap is spread evenly across the year.');
	await page.click('[data-more] summary');
	await page.fill('#tt-pc-ytd', '180000');
	await expect(page.locator('[data-warn-cap]')).toBeHidden();
	await expect(line(page, 'Social Security')).toContainText('$279.00');
	await expect(line(page, 'WA Paid Leave')).toContainText('$36.32');
	await expect(line(page, 'WA Cares')).toContainText('$55.77');
	await page.fill('#tt-pc-ytd', '190000');
	await expect(line(page, 'Social Security')).toContainText('$0.00');
	await expect(line(page, 'WA Cares')).toContainText('$55.77');
});

test('A3/A5. regular hours over 40 move into overtime', async ({ page }) => {
	await open(page, PAGES.FL);
	await expect(page.locator('label[for="tt-pc-hours"]')).toContainText('Regular hours per week (up to 40)');
	await page.fill('#tt-pc-rate', '25');
	await page.fill('#tt-pc-hours', '45');
	const warn = page.locator('#tt-pc-hours-warn');
	await expect(warn).toBeVisible();
	await expect(warn).toHaveText('Hours over 40 are calculated as overtime below.');
	await expect(warn).toHaveAttribute('aria-live', 'polite');
	// The result already treats the 5 extra hours as overtime: same as 40 + 5.
	await expect(line(page, 'Gross pay')).toContainText('$2,375.00');
	await expect(net(page)).toHaveText('$1,992.16');
	// On leaving the field the form shows the split it used.
	await page.locator('#tt-pc-hours').blur();
	await expect(page.locator('#tt-pc-hours')).toHaveValue('40');
	await expect(page.locator('#tt-pc-othours')).toHaveValue('5');
	await expect(warn).toHaveText('Moved 5 hours over 40 to Overtime hours.');
	await expect(net(page)).toHaveText('$1,992.16');
	await page.fill('#tt-pc-hours', '38');
	await expect(warn).toBeHidden();
});

test('6/A4. deductions, and extra withholding on its own row', async ({ page }) => {
	await open(page, PAGES.TX);
	await example(page);
	await page.click('[data-more] summary');
	await expect(page.locator('[data-more]')).toContainText('From your W-4 (yearly amounts)');
	await expect(page.locator('[data-more]')).toContainText('Per paycheck deductions');
	await page.fill('#tt-pc-k401', '100');
	await expect(line(page, 'Federal income tax')).toContainText('$144.15');
	await expect(net(page)).toHaveText('$1,602.85');
	await page.fill('#tt-pc-k401', '');
	await page.fill('#tt-pc-cafeteria', '100');
	await expect(line(page, 'Social Security')).toContainText('$117.80');
	await page.fill('#tt-pc-cafeteria', '');
	await page.fill('#tt-pc-extra', '25');
	await expect(line(page, 'Federal income tax')).toContainText('$156.15');
	await expect(line(page, 'Extra withholding (W-4 Step 4c)')).toContainText('$25.00');
	await expect(net(page)).toHaveText('$1,665.85');
	await page.fill('#tt-pc-extra', '');
	await page.fill('#tt-pc-posttax', '3000');
	await expect(page.locator('[data-error="deductionsTotal"]')).toBeVisible();
	await expect(net(page)).toHaveText('—');
});

test('7/B6/B9. W-4: Step 2, dependents, deductions; married filing separately', async ({ page }) => {
	await open(page, PAGES.TX);
	await example(page);
	await page.click('[data-more] summary');
	await expect(page.locator('label[for="tt-pc-step2"]')).toHaveText('Two jobs, or spouse works too (W-4 Step 2c)');
	await page.fill('#tt-pc-dependents', '2200');
	await expect(line(page, 'Federal income tax')).toContainText('$71.54');
	await page.fill('#tt-pc-dependents', '');
	await page.check('#tt-pc-step2');
	await expect(line(page, 'Federal income tax')).toContainText('$270.19');
	await page.uncheck('#tt-pc-step2');
	await page.fill('#tt-pc-deductions', '5200');
	await expect(line(page, 'Federal income tax')).toContainText('$132.15');
	await page.fill('#tt-pc-deductions', '');
	await page.selectOption('#tt-pc-status', 'mfs');
	await expect(net(page)).toHaveText('$1,690.85');
});

test('B8/B10. bonus at 22% and a custom overtime multiplier', async ({ page }) => {
	await open(page, PAGES.FL);
	await example(page);
	await page.fill('#tt-pc-othours', '5');
	await page.click('label[for="tt-pc-mult-other"]');
	await expect(page.locator('#tt-pc-otmultcustom')).toBeVisible();
	await page.fill('#tt-pc-otmultcustom', '1.25');
	await expect(line(page, 'Gross pay')).toContainText('$2,312.50');
	await page.click('label[for="tt-pc-mult-15"]');
	await expect(page.locator('#tt-pc-otmultcustom')).toBeHidden();
	await page.fill('#tt-pc-othours', '');
	await page.click('[data-more] summary');
	await page.fill('#tt-pc-bonus', '1000');
	await expect(line(page, 'counts the bonus once')).toContainText('$1,000.00');
	await expect(line(page, 'Federal withholding on bonus (22%)')).toContainText('$220.00');
	await expect(line(page, 'Gross pay')).toContainText('$3,000.00');
});

test('A6. the live summary follows the visible result after fast changes', async ({ page }) => {
	await open(page, PAGES.TX);
	// Several changes in quick succession, faster than the announcement delay.
	await page.fill('#tt-pc-rate', '2');
	await page.fill('#tt-pc-hours', '40');
	await page.fill('#tt-pc-rate', '30');
	await page.fill('#tt-pc-rate', '25');
	await expect(net(page)).toHaveText('$1,690.85');
	await expect(page.locator('[data-live]')).toContainText('$1,690.85', { timeout: 5000 });
	await page.fill('#tt-pc-rate', '');
	await expect(page.locator('[data-live]')).not.toContainText('$1,690.85', { timeout: 5000 });
});

test('8/C4/C5. Enter, invalid input, Copy, Print, restored entries and Clear', async ({ page, context }) => {
	let navigations = 0;
	page.on('framenavigated', (f) => f === page.mainFrame() && navigations++);
	await open(page, PAGES.FL);
	navigations = 0;
	await page.press('#tt-pc-rate', 'Enter');
	expect(navigations).toBe(0);
	await page.fill('#tt-pc-hours', '40');
	await page.fill('#tt-pc-rate', 'abc');
	await expect(page.locator('#tt-pc-rate-err')).toBeVisible();
	await expect(page.locator('#tt-pc-rate')).toHaveAttribute('aria-invalid', 'true');
	await expect(net(page)).toHaveText('—');
	await expect(page.locator('[data-tt-paycheck]')).not.toContainText('NaN');
	await page.fill('#tt-pc-rate', '20');
	await expect(page.locator('#tt-pc-rate-err')).toBeHidden();
	await expect(net(page)).toHaveText('$1,369.45');

	await context.grantPermissions(['clipboard-read', 'clipboard-write']).catch(() => {});
	await page.click('[data-action="copy"]');
	const copied = await page.evaluate(() => navigator.clipboard.readText().catch(() => ''));
	if (copied) expect(copied).toContain('$1,369.45');
	await page.evaluate(() => {
		window.print = () => {
			window.__printed = document.documentElement.classList.contains('tt-pc-printing');
		};
	});
	await page.click('[data-action="print"]');
	expect(await page.evaluate(() => window.__printed)).toBe(true);

	// Saved entries come back with a notice; Clear empties everything and forgets them.
	await page.selectOption('#tt-pc-freq', 'weekly');
	await page.reload();
	await expect(page.locator('[data-restored]')).toBeVisible();
	await expect(page.locator('[data-restored]')).toContainText('Showing your last entries');
	await expect(page.locator('#tt-pc-rate')).toHaveValue('20');
	await expect(net(page)).not.toHaveText('—');
	await page.locator('[data-restored] [data-action="clear"]').click();
	await expect(page.locator('#tt-pc-rate')).toHaveValue('');
	await expect(page.locator('#tt-pc-hours')).toHaveValue('');
	await expect(page.locator('#tt-pc-freq')).toHaveValue('biweekly');
	await expect(page.locator('#tt-pc-hourly')).toBeChecked();
	await expect(page.locator('[data-restored]')).toBeHidden();
	await expect(net(page)).toHaveText('—');
	expect(await page.evaluate(() => Object.keys(localStorage).filter((k) => k.startsWith('timetools-paycheck')))).toEqual([]);
	await page.reload();
	await expect(page.locator('[data-restored]')).toBeHidden();
	await expect(page.locator('#tt-pc-rate')).toHaveValue('');
});

for (const [w, h] of [[360, 740], [390, 844], [430, 932], [856, 473]]) {
	test(`D1/D3. ${w}px: first fields on screen, nothing cut off, 44px targets`, async ({ page }) => {
		await page.setViewportSize({ width: w, height: h });
		await open(page, PAGES.WA);
		expect((await page.locator('label[for="tt-pc-hourly"]').boundingBox()).y).toBeLessThan(h);
		if (w === 856) {
			await page.evaluate(() => document.fonts.ready);
			// The first two rows of fields (pay type and schedule, then rate and hours).
			const hours = await page.locator('#tt-pc-hours').boundingBox();
			expect(hours.y + hours.height).toBeLessThanOrEqual(h);
			await expect(page.locator('h1')).toHaveText('Washington Paycheck Calculator 2026');
			expect(await page.locator('h1').evaluate((el) => Math.round(el.offsetHeight / parseFloat(getComputedStyle(el).lineHeight)))).toBe(1);
		}
		await page.click('[data-more] summary');
		const bad = await page.evaluate(() => {
			const out = [];
			if (document.documentElement.scrollWidth > document.documentElement.clientWidth) out.push('page scrolls sideways');
			const root = document.querySelector('[data-tt-paycheck]');
			for (const el of root.querySelectorAll('input:not([type=checkbox]):not([type=radio]), select, button, .tt-pc__segment label, .tt-pc__check label')) {
				if (!el.offsetParent) continue;
				const r = el.getBoundingClientRect();
				if (r.height < 44) out.push(`${el.tagName} ${el.id || el.htmlFor || el.textContent.trim()} is ${Math.round(r.height)}px tall`);
				if (el.tagName === 'INPUT' && parseFloat(getComputedStyle(el).fontSize) < 16) out.push(`${el.id} font under 16px`);
			}
			for (const el of root.querySelectorAll('.tt-field__label, select, .tt-pc__segment label')) {
				if (el.offsetParent && el.scrollWidth > el.clientWidth + 1) out.push(`${el.id || el.htmlFor || el.textContent.trim()} is cut off`);
			}
			return out;
		});
		expect(bad).toEqual([]);
		await page.screenshot({ path: shot(`paycheck-washington-${w}.png`) });
	});
}

test('D2. phones: the result bar shows the take-home pay while the result is off screen', async ({ page }) => {
	await page.setViewportSize({ width: 390, height: 844 });
	await open(page, PAGES.TX);
	const bar = page.locator('[data-bar]');
	await expect(bar).not.toHaveClass(/is-shown/);
	await example(page);
	// Never over the first four fields or the field being typed in: with the first fields
	// scrolled away, the optional details open and the result below the screen, it shows.
	await page.evaluate(() => document.activeElement.blur());
	await page.evaluate(() => window.scrollTo(0, 0));
	await expect(bar).not.toHaveClass(/is-shown/);
	await page.click('[data-more] summary');
	await page.evaluate(() => window.scrollTo(0, document.querySelector('[data-more]').getBoundingClientRect().top + scrollY - 80));
	await expect(bar).toHaveClass(/is-shown/);
	await expect(page.locator('[data-bar-net]')).toHaveText('$1,690.85');
	await page.locator('[data-result]').scrollIntoViewIfNeeded();
	await expect(bar).not.toHaveClass(/is-shown/);
	// A focused field is never left under the bar.
	await page.evaluate(() => window.scrollTo(0, 0));
	await page.focus('#tt-pc-status');
	await expect.poll(async () => {
		const field = await page.locator('#tt-pc-status').boundingBox();
		const barBox = await bar.boundingBox();
		return !(await bar.evaluate((el) => el.classList.contains('is-shown'))) || field.y + field.height <= barBox.y + 1;
	}).toBe(true);
	// Moving to a field near the bottom of the screen shows the bar and scrolls the field clear.
	await page.evaluate(() => window.scrollTo(0, document.querySelector('[data-more]').getBoundingClientRect().top + scrollY - 80));
	const low = await page.evaluate(() => {
		const bar = document.querySelector('[data-bar]').getBoundingClientRect();
		const f = [...document.querySelectorAll('[data-more] input')].find((i) => { const r = i.getBoundingClientRect(); return r.bottom > bar.top && r.top < innerHeight; });
		return f ? f.id : '';
	});
	expect(low).not.toBe('');
	await page.focus(`#${low}`);
	await expect.poll(async () => {
		const field = await page.locator(`#${low}`).boundingBox();
		const barBox = await bar.boundingBox();
		return (await bar.evaluate((el) => el.classList.contains('is-shown'))) && field.y + field.height <= barBox.y + 1;
	}).toBe(true);
	await page.setViewportSize({ width: 1280, height: 800 });
	await expect(bar).toBeHidden();
});

test('9/E1/E5/E6. titles, unique meta, FAQ accordion, links, schema, axe', async ({ page, request }) => {
	const descriptions = new Set();
	for (const [code, path] of Object.entries(PAGES)) {
		await open(page, path);
		const state = { TX: 'Texas', FL: 'Florida', WA: 'Washington' }[code];
		await expect(page).toHaveTitle(new RegExp(`^${state} Paycheck Calculator 2026: Take-Home Pay - `));
		await expect(page.locator('h1')).toHaveCount(1);
		await expect(page.locator('h1')).toContainText('2026');
		const html = await (await request.get(path)).text();
		const desc = (html.match(/<meta name="description" content="([^"]*)"/) || [, ''])[1];
		descriptions.add(desc);
		if (code === 'WA') expect(desc).toMatch(/WA Cares.*Paid Leave/);
		else expect(desc).toMatch(/no (state|Florida) income tax/i);
		const types = [...html.matchAll(/"@type":\s*"([A-Za-z]+)"/g)].map((m) => m[1]);
		expect(types, `${code} schema`).toEqual(expect.arrayContaining(['WebApplication', 'BreadcrumbList', 'Question']));
		expect(html, `${code} FAQPage`).toMatch(/"FAQPage"/);
		expect(types.filter((t) => t === 'Question').length, `${code} FAQ count`).toBeGreaterThanOrEqual(12);
		const item = page.locator('details.tt-faq__item').nth(1);
		await expect(item).not.toHaveAttribute('open', /.*/);
		await item.locator('summary').click();
		await expect(item).toHaveAttribute('open', '');
		for (const href of ['/no-tax-on-overtime-calculator/', '/hours-calculator/', '/how-to-calculate-overtime-pay/']) await expect(page.locator(`.tt-prose a[href$="${href}"]`).first()).toBeAttached();
		for (const other of Object.values(PAGES).filter((p) => p !== path)) await expect(page.locator(`.tt-prose a[href$="${other}"]`).first()).toBeAttached();
		if (code !== 'WA') expect((await page.locator('.tt-prose .tt-callout').allTextContents()).join(' ')).not.toContain('Paid Leave');
		await example(page);
		// Let the buttons finish fading from disabled to enabled before checking contrast.
		await page.evaluate(() => Promise.all(document.getAnimations().map((a) => a.finished)));
		const results = await new AxeBuilder({ page }).include('[data-tt-paycheck]').analyze();
		expect(results.violations.map((v) => v.id), code).toEqual([]);
	}
	expect(descriptions.size).toBe(3);
});

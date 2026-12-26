// State paycheck calculator: one engine on the Texas, Florida and Washington pages.
// The brief's tests 1–9, in light and dark mode (the project runs every spec in both).
const { test, expect } = require('@playwright/test');
const AxeBuilder = require('@axe-core/playwright').default;
const { shot, benignConsoleError } = require('./helpers');

const PAGES = { TX: '/texas-paycheck-calculator/', FL: '/florida-paycheck-calculator/', WA: '/washington-paycheck-calculator/' };
const net = (page) => page.locator('[data-out="net"]');
const line = (page, label) => page.locator('[data-rows] tr', { hasText: label });

async function open(page, path) {
	await page.goto(path);
	await page.evaluate(() => localStorage.clear());
	await page.reload();
}

test('1. Texas: $25/h, 40 h, biweekly, single', async ({ page }) => {
	const errors = [];
	page.on('pageerror', (e) => errors.push(e.message));
	page.on('console', (m) => m.type() === 'error' && !benignConsoleError(m.text()) && errors.push(m.text()));
	await open(page, PAGES.TX);
	await expect(page.locator('#tt-pc-state')).toHaveValue('TX');
	await expect(page.locator('[data-wa]')).toBeHidden();
	await expect(net(page)).toHaveText('$1,690.85');
	await expect(line(page, 'Federal income tax')).toContainText('$156.15');
	await expect(line(page, 'Social Security')).toContainText('$124.00');
	await expect(line(page, 'Medicare')).toContainText('$29.00');
	await expect(line(page, 'Texas state income tax')).toContainText('$0.00');
	await expect(page.locator('[data-out="netYear"]')).toContainText('$43,962.10');
	await expect(page.locator('[data-out="effective"]')).toHaveText('15.5%');
	expect(errors).toEqual([]);
	await page.screenshot({ path: shot('paycheck-texas-result.png') });
});

test('2. Florida: $60,000 salary, semimonthly, married filing jointly', async ({ page }) => {
	await open(page, PAGES.FL);
	await expect(page.locator('#tt-pc-state')).toHaveValue('FL');
	await page.click('label[for="tt-pc-salary-type"]');
	await page.fill('#tt-pc-salary', '60000');
	await page.selectOption('#tt-pc-freq', 'semimonthly');
	await page.selectOption('#tt-pc-status', 'mfj');
	await expect(net(page)).toHaveText('$2,190.42');
	await expect(line(page, 'Gross pay')).toContainText('$2,500.00');
	await expect(line(page, 'Federal income tax')).toContainText('$118.33');
	await expect(line(page, 'Social Security')).toContainText('$155.00');
	await expect(line(page, 'Medicare')).toContainText('$36.25');
	await expect(line(page, 'Florida state income tax')).toContainText('$0.00');
});

test('3. Washington: $20/h, 40 + 5 OT, weekly, HOH, both toggles', async ({ page }) => {
	await open(page, PAGES.WA);
	await expect(page.locator('#tt-pc-state')).toHaveValue('WA');
	await page.fill('#tt-pc-rate', '20');
	await page.fill('#tt-pc-ot', '5');
	await page.selectOption('#tt-pc-freq', 'weekly');
	await page.selectOption('#tt-pc-status', 'hoh');
	await expect(line(page, 'Gross pay')).toContainText('$950.00');
	await expect(line(page, 'Federal income tax')).toContainText('$51.46');
	await expect(line(page, 'WA Cares')).toContainText('$5.51');
	await expect(line(page, 'WA Paid Leave')).toContainText('$7.67');
	await expect(net(page)).toHaveText('$812.68');
	await page.check('#tt-pc-pfml');
	await expect(net(page)).toHaveText('$820.35');
	await expect(line(page, 'WA Paid Leave')).toContainText('$0.00');
	await page.check('#tt-pc-wacares');
	await expect(net(page)).toHaveText('$825.86');
	await page.uncheck('#tt-pc-pfml');
	await expect(net(page)).toHaveText('$818.19');
	await page.screenshot({ path: shot('paycheck-washington-toggles.png') });
});

test('4. Washington: salary above $184,500 with year-to-date pay', async ({ page }) => {
	await open(page, PAGES.WA);
	await page.click('label[for="tt-pc-salary-type"]');
	await page.fill('#tt-pc-salary', '250000');
	await page.click('[data-more] summary');
	await page.fill('#tt-pc-ytd', '180000');
	await expect(line(page, 'Social Security')).toContainText('$279.00');
	await expect(line(page, 'WA Paid Leave')).toContainText('$36.32');
	await expect(line(page, 'WA Cares')).toContainText('$55.77');
	await page.fill('#tt-pc-ytd', '190000');
	await expect(line(page, 'Social Security')).toContainText('$0.00');
	await expect(line(page, 'WA Paid Leave')).toContainText('$0.00');
	await expect(line(page, 'WA Cares')).toContainText('$55.77');
});

test('5. switching state recalculates and shows or hides the Washington lines', async ({ page }) => {
	await open(page, PAGES.TX);
	await page.selectOption('#tt-pc-state', 'WA');
	await expect(page.locator('[data-wa]')).toBeVisible();
	await expect(line(page, 'WA Cares')).toBeVisible();
	await expect(net(page)).toHaveText('$1,663.11');
	await page.selectOption('#tt-pc-state', 'FL');
	await expect(page.locator('[data-wa]')).toBeHidden();
	await expect(line(page, 'WA Cares')).toHaveCount(0);
	await expect(line(page, 'Florida state income tax')).toBeVisible();
	await expect(net(page)).toHaveText('$1,690.85');
	// Each page opens on its own state, whatever was chosen elsewhere.
	await page.goto(PAGES.WA);
	await expect(page.locator('#tt-pc-state')).toHaveValue('WA');
});

test('6. deductions: 401(k), pre-tax health and after-tax lines', async ({ page }) => {
	await open(page, PAGES.TX);
	await page.click('[data-more] summary');
	await page.fill('#tt-pc-k401', '100');
	await expect(line(page, 'Federal income tax')).toContainText('$144.15');
	await expect(line(page, 'Social Security')).toContainText('$124.00');
	await expect(net(page)).toHaveText('$1,602.85');
	await page.fill('#tt-pc-k401', '');
	await page.fill('#tt-pc-cafeteria', '100');
	await expect(line(page, 'Social Security')).toContainText('$117.80');
	await page.fill('#tt-pc-cafeteria', '');
	await page.fill('#tt-pc-posttax', '100');
	await expect(net(page)).toHaveText('$1,590.85');
	await page.fill('#tt-pc-posttax', '3000');
	await expect(page.locator('[data-error="deductionsTotal"]')).toBeVisible();
	await expect(net(page)).toHaveText('—');
});

test('7. W-4: Step 2 and extra withholding raise it, dependents lower it', async ({ page }) => {
	await open(page, PAGES.TX);
	await page.click('[data-more] summary');
	await page.fill('#tt-pc-dependents', '2200');
	await expect(line(page, 'Federal income tax')).toContainText('$71.54');
	await page.fill('#tt-pc-dependents', '');
	await page.fill('#tt-pc-extra', '25');
	await expect(line(page, 'Federal income tax')).toContainText('$181.15');
	await page.fill('#tt-pc-extra', '');
	await page.check('#tt-pc-step2');
	await expect(line(page, 'Federal income tax')).toContainText('$270.19');
	await page.uncheck('#tt-pc-step2');
	await page.fill('#tt-pc-deductions', '5200');
	await expect(line(page, 'Federal income tax')).toContainText('$132.15');
});

test('8. Enter, invalid and empty input, Copy, Print and Reset', async ({ page, context }) => {
	let navigations = 0;
	page.on('framenavigated', (f) => f === page.mainFrame() && navigations++);
	await open(page, PAGES.FL);
	navigations = 0;
	await page.press('#tt-pc-rate', 'Enter');
	expect(navigations).toBe(0);
	await page.fill('#tt-pc-rate', 'abc');
	await expect(page.locator('#tt-pc-rate-err')).toBeVisible();
	await expect(net(page)).toHaveText('—');
	await expect(page.locator('[data-tt-paycheck]')).not.toContainText('NaN');
	await page.fill('#tt-pc-rate', '');
	await expect(page.locator('#tt-pc-rate-err')).toBeVisible();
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
	await expect(page.locator('[data-print]')).toContainText('$1,369.45');

	await page.click('[data-action="reset"]');
	await expect(page.locator('#tt-pc-rate')).toHaveValue('25');
	await expect(page.locator('#tt-pc-state')).toHaveValue('FL');
	await expect(net(page)).toHaveText('$1,690.85');
});

test('8b. mobile: first inputs right below the header, nothing overflows', async ({ page }) => {
	await page.setViewportSize({ width: 360, height: 760 });
	await open(page, PAGES.WA);
	const box = await page.locator('#tt-pc-state').boundingBox();
	expect(box.y).toBeLessThan(760);
	const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
	expect(overflow).toBeLessThanOrEqual(0);
	await page.screenshot({ path: shot('paycheck-washington-360.png'), fullPage: true });
});

test('9. one H1, unique meta, FAQ accordion, links, schema, axe', async ({ page, request }) => {
	const titles = new Set();
	for (const [code, path] of Object.entries(PAGES)) {
		await open(page, path);
		await expect(page.locator('h1')).toHaveCount(1);
		await expect(page.locator('h1')).toContainText('2026');
		titles.add(await page.title());
		const html = await (await request.get(path)).text();
		const types = [...html.matchAll(/"@type":\s*"([A-Za-z]+)"/g)].map((m) => m[1]);
		expect(types, `${code} schema`).toEqual(expect.arrayContaining(['WebApplication', 'BreadcrumbList', 'Question']));
		expect(html, `${code} FAQPage`).toMatch(/"FAQPage"/);
		expect(types.filter((t) => t === 'Question').length, `${code} FAQ count`).toBeGreaterThanOrEqual(12);
		const faq = page.locator('.tt-faq').first();
		await expect(faq).toBeVisible();
		const item = page.locator('details.tt-faq__item').nth(1);
		await expect(item).not.toHaveAttribute('open', /.*/);
		await item.locator('summary').click();
		await expect(item).toHaveAttribute('open', '');
		for (const href of ['/no-tax-on-overtime-calculator/', '/hours-calculator/']) await expect(page.locator(`.tt-prose a[href$="${href}"]`).first()).toBeAttached();
		for (const other of Object.values(PAGES).filter((p) => p !== path)) await expect(page.locator(`.tt-prose a[href$="${other}"]`).first()).toBeAttached();
		const results = await new AxeBuilder({ page }).include('[data-tt-paycheck]').analyze();
		expect(results.violations.map((v) => v.id), code).toEqual([]);
	}
	expect(titles.size).toBe(3);
});

// No Tax on Overtime calculator: a visitor's real use, in light and dark mode.
const { test, expect } = require('@playwright/test');
const AxeBuilder = require('@axe-core/playwright').default;
const { shot, benignConsoleError } = require('./helpers');

const URL_PATH = '/no-tax-on-overtime-calculator/';
const out = (page, key) => page.locator(`[data-out="${key}"]`);

test.beforeEach(async ({ page }) => {
	await page.goto(URL_PATH);
	await page.evaluate(() => localStorage.clear());
	await page.reload();
});

test('visitor: real values, Enter does not reload, results match the IRS method', async ({ page }) => {
	const errors = [];
	page.on('pageerror', (e) => errors.push(e.message));
	page.on('console', (m) => m.type() === 'error' && !benignConsoleError(m.text()) && errors.push(m.text()));
	let navigations = 0;
	page.on('framenavigated', (f) => f === page.mainFrame() && navigations++);
	// Married filing jointly, $30/h, 8 overtime hours a week for 48 weeks, other income $95,000.
	await page.fill('#tt-nt-hours', '8');
	await page.fill('#tt-nt-count', '48');
	await page.fill('#tt-nt-rate', '30');
	await page.selectOption('#tt-nt-status', 'mfj');
	await page.selectOption('#tt-nt-year', '2026');
	await page.fill('#tt-nt-income', '95000');
	await page.press('#tt-nt-income', 'Enter');
	await expect(out(page, 'otPay')).toHaveText('$17,280.00');
	await expect(out(page, 'qualified')).toHaveText('$5,760.00');
	await expect(out(page, 'deduction')).toHaveText('$5,760.00');
	await expect(out(page, 'saving')).toHaveText('$691.20'); // 12% bracket
	await expect(out(page, 'marginal')).toHaveText('12% federal bracket');
	expect(navigations).toBe(0);
	expect(errors).toEqual([]);
	await page.screenshot({ path: shot('no-tax-overtime-result.png'), fullPage: false });
});

test('errors: shown on Calculate, focus moves to the first field, cleared by fixing', async ({ page }) => {
	await page.fill('#tt-nt-hours', 'abc');
	await page.click('.tt-nt button[type="submit"]');
	await expect(page.locator('#tt-nt-hours-err')).toBeVisible();
	await expect(page.locator('#tt-nt-hours')).toHaveAttribute('aria-invalid', 'true');
	await expect(page.locator('#tt-nt-hours')).toBeFocused();
	await expect(page.locator('#tt-nt-rate-err')).toBeVisible();
	await page.fill('#tt-nt-hours', '10');
	await expect(page.locator('#tt-nt-hours-err')).toBeHidden();
});

test('example, cap note, double time, married filing separately', async ({ page }) => {
	await page.click('[data-action="example"]');
	await expect(out(page, 'saving')).toHaveText('$1,175.00');
	await expect(out(page, 'keep')).toHaveText('$15,815.62');
	await page.selectOption('#tt-nt-mode', '2');
	await expect(out(page, 'qualified')).toHaveText('$6,250.00'); // only the FLSA half counts
	await page.selectOption('#tt-nt-status', 'mfs');
	await expect(out(page, 'deduction')).toHaveText('$0.00');
	await expect(page.locator('[data-notes]')).toContainText(/separate returns/i);
});

test('saved in this browser, share link reopens the numbers, Clear empties everything', async ({ page, context }) => {
	await context.grantPermissions(['clipboard-read', 'clipboard-write']);
	await page.click('[data-action="example"]');
	await page.reload();
	await expect(page.locator('#tt-nt-hours')).toHaveValue('10');
	await page.click('[data-action="link"]');
	const link = await page.evaluate(() => navigator.clipboard.readText());
	expect(link).toContain('#nt=');
	const other = await context.newPage();
	await other.goto(link);
	await expect(other.locator('[data-out="saving"]')).toHaveText('$1,175.00');
	await page.click('[data-action="copy"]');
	expect(await page.evaluate(() => navigator.clipboard.readText())).toContain('No Tax on Overtime estimate');
	await page.click('[data-action="clear"]');
	await expect(page.locator('#tt-nt-hours')).toHaveValue('');
	await expect(page.locator('#tt-nt-hours')).toBeFocused();
	expect(await page.evaluate(() => localStorage.getItem('timetools-no-tax-overtime-v1'))).toBeNull();
});

test('print prepares a summary; labels and accessibility', async ({ page }) => {
	await page.click('[data-action="example"]');
	await page.evaluate(() => { window.print = () => { window.__printed = document.documentElement.className + '|' + document.querySelector('.tt-nt__print').textContent; }; });
	await page.click('[data-action="print"]');
	expect(await page.evaluate(() => window.__printed)).toContain('$1,175.00');
	for (const id of await page.locator('.tt-nt input, .tt-nt select, .tt-nt__side textarea').evaluateAll((els) => els.map((e) => e.id))) {
		await expect(page.locator(`label[for="${id}"]`), id).toHaveCount(1);
	}
	const axe = await new AxeBuilder({ page }).include('#calculator').analyze();
	expect(axe.violations.map((v) => v.id)).toEqual([]);
});

test('page content: one dofollow outbound link, sources and disclaimer', async ({ page }) => {
	const outbound = await page.locator('.tt-prose a[href^="http"]').evaluateAll((as) => as.filter((a) => new URL(a.href).host !== location.host).map((a) => [a.href, a.rel, a.target]));
	const follow = outbound.filter(([, rel]) => !rel.includes('nofollow'));
	expect(follow).toHaveLength(1);
	expect(follow[0][0]).toContain('irs.gov/newsroom/what-to-know-about-the-no-tax-on-overtime-deduction');
	expect(follow[0][2]).toBe('_blank');
	for (const [, rel] of outbound) expect(rel).toContain('noopener');
	await expect(page.locator('h1')).toHaveText('No Tax on Overtime Calculator');
	await expect(page.locator('.tt-callout--warning')).toContainText('Disclaimer');
	for (const p of ['/hours-calculator/', '/timesheet-template/']) await expect(page.locator(`.tt-prose a[href$="${p}"]`).first()).toBeAttached();
});

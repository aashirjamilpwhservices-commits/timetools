// Time card calculator in a real browser: entry, totals, errors, saving, clearing, export,
// print, time format and keyboard focus. The calculation rules themselves are covered by
// tests/unit/time-card-engine.test.mjs.
const { test, expect } = require('@playwright/test');
const { shot } = require('./helpers');
const AxeBuilder = require('@axe-core/playwright').default;
const fs = require('fs');

async function fillWeek(page, days = 5) {
	for (let d = 0; d < days; d++) {
		await page.fill(`#tt-tc-d${d}-s0-in`, '8');
		await page.fill(`#tt-tc-d${d}-s0-out`, '6');
		await page.fill(`#tt-tc-d${d}-break`, '30');
	}
}

test.beforeEach(async ({ page }) => {
	await page.goto('/');
	await page.evaluate(() => localStorage.clear());
	await page.reload();
});

test('calculates hours, overtime and pay as you type', async ({ page }) => {
	const errors = [];
	page.on('pageerror', (e) => errors.push(String(e)));
	await fillWeek(page);
	await page.fill('#tt-tc-rate', '20');
	await expect(page.locator('[data-out="total-hm"]')).toHaveText('47:30');
	await expect(page.locator('[data-out="total-dec"]')).toHaveText('47.50');
	await expect(page.locator('[data-out="overtime-dec"]')).toHaveText('7.50');
	await expect(page.locator('[data-out="pay-total"]')).toHaveText('$1,025.00');
	await expect(page.locator('[data-day="0"] [data-day-total]')).toHaveText('9:30 (9.50)');
	expect(errors).toEqual([]);
});

test('tidies typed times and keeps AM/PM in step', async ({ page }) => {
	await page.fill('#tt-tc-d0-s0-in', '930p');
	await page.press('#tt-tc-d0-s0-in', 'Tab');
	await expect(page.locator('#tt-tc-d0-s0-in')).toHaveValue('9:30');
	await expect(page.locator('[data-day="0"] [data-field="inMer"]')).toHaveValue('pm');
});

test('shows a clear error for a missing clock-out and links to the field', async ({ page }) => {
	await page.fill('#tt-tc-d0-s0-in', '9');
	await expect(page.locator('#tt-tc-d0-s0-out')).toHaveAttribute('aria-invalid', 'true');
	await expect(page.locator('[data-day="0"] [data-day-msg]')).toContainText('Clock-out time is missing');
	await page.locator('[data-issues-list] a').first().click();
	await expect(page.locator('#tt-tc-d0-s0-out')).toBeFocused();
});

test('overnight shift counts on the start day', async ({ page }) => {
	await page.fill('#tt-tc-d0-s0-in', '10 pm');
	await page.fill('#tt-tc-d0-s0-out', '6 am');
	await expect(page.locator('[data-out="total-dec"]')).toHaveText('8.00');
	await expect(page.locator('[data-day="0"] [data-day-msg]')).toContainText('ends next day');
});

test('split shifts: add moves focus, remove works, max four', async ({ page }) => {
	const day = page.locator('[data-day="0"]');
	await expect(day.locator('[data-action="remove-shift"]')).toBeHidden();
	for (let i = 0; i < 3; i++) await day.locator('[data-action="add-shift"]').click();
	await expect(day.locator('[data-shift]')).toHaveCount(4);
	await expect(page.locator('#tt-tc-d0-s3-in')).toBeFocused();
	await expect(day.locator('[data-action="add-shift"]')).toBeHidden();
	await day.locator('[data-shift="3"] [data-action="remove-shift"]').click();
	await expect(day.locator('[data-shift]')).toHaveCount(3);
});

test('saves in this browser only, restores, and clears all', async ({ page }) => {
	const external = [];
	page.on('request', (r) => {
		if (r.method() !== 'GET' || !r.url().startsWith(new URL(page.url()).origin)) external.push(r.url());
	});
	await fillWeek(page, 2);
	await page.selectOption('#tt-tc-weeks', '2');
	await page.selectOption('#tt-tc-ot', 'california');
	await page.waitForTimeout(500);
	await page.reload();
	await expect(page.locator('[data-days] > [data-day]')).toHaveCount(14);
	await expect(page.locator('#tt-tc-ot')).toHaveValue('california');
	await expect(page.locator('[data-out="total-dec"]')).toHaveText('19.00');
	expect(external).toEqual([]); // nothing posted or sent anywhere

	page.once('dialog', (d) => d.accept());
	await page.click('[data-action="clear"]');
	await expect(page.locator('[data-out="total-dec"]')).toHaveText('0.00');
	await expect(page.locator('[data-days] > [data-day]')).toHaveCount(7);
	await expect(page.locator('#tt-tc-d0-s0-in')).toHaveValue('');
});

test('CSV download and printable timesheet', async ({ page }) => {
	await fillWeek(page);
	await page.locator('.tt-tc-more__summary').click();
	await page.fill('#tt-tc-employee', 'Test Person');
	const [download] = await Promise.all([page.waitForEvent('download'), page.click('[data-action="csv"]')]);
	expect(download.suggestedFilename()).toMatch(/^timesheet-\d{4}-\d{2}-\d{2}\.csv$/);
	const csv = fs.readFileSync(await download.path(), 'utf8');
	expect(csv).toContain('"Employee","Test Person"');
	expect(csv).toContain('"Pay period total","","","150 min","47:30","47.50","40.00","7.50","0.00"');

	await page.emulateMedia({ media: 'print' });
	await expect(page.locator('.tt-tc')).toBeHidden();
	const sheet = page.locator('[data-timesheet]');
	await expect(sheet).toBeVisible();
	await expect(sheet).toContainText('Employee signature');
	await expect(sheet).toContainText('Test Person');
	await page.screenshot({ path: shot('time-card-print.png'), fullPage: true });
});

test('copy for Excel or Sheets puts tab-separated rows on the clipboard', async ({ page, context }) => {
	await context.grantPermissions(['clipboard-read', 'clipboard-write']);
	await fillWeek(page);
	await page.click('[data-action="copy"]');
	await expect(page.locator('[data-copy-label]')).toHaveText('Copied');
	const text = await page.evaluate(() => navigator.clipboard.readText());
	expect(text).toContain('Pay period total\t\t\t150 min\t47:30\t47.50\t40.00\t7.50\t0.00');
	await expect(page.locator('[data-copy-label]')).toHaveText('Copy for Excel or Sheets', { timeout: 4000 });
});

test('custom overtime rule can pay overtime at 2x', async ({ page }) => {
	await fillWeek(page);
	await page.fill('#tt-tc-rate', '20');
	await page.selectOption('#tt-tc-ot', 'custom'); // opens More options by itself
	await page.selectOption('#tt-tc-custom-rate', '2');
	await expect(page.locator('[data-out="ot-mult"]')).toHaveText('2');
	await expect(page.locator('[data-out="pay-overtime"]')).toHaveText('$300.00');
	await page.selectOption('#tt-tc-ot', 'federal');
	await expect(page.locator('[data-out="ot-mult"]')).toHaveText('1.5');
	await expect(page.locator('[data-out="pay-overtime"]')).toHaveText('$225.00');
});

test('24-hour format converts entered times', async ({ page }) => {
	await page.fill('#tt-tc-d0-s0-in', '9:30');
	await page.fill('#tt-tc-d0-s0-out', '5:15');
	await page.locator('.tt-tc-more__summary').click();
	await page.selectOption('#tt-tc-format', '24h');
	await expect(page.locator('#tt-tc-d0-s0-in')).toHaveValue('09:30');
	await expect(page.locator('#tt-tc-d0-s0-out')).toHaveValue('17:15');
	await expect(page.locator('[data-day="0"] [data-field="inMer"]')).toBeHidden();
	await expect(page.locator('[data-out="total-hm"]')).toHaveText('7:45');
});

test('filled calculator has no serious accessibility issues', async ({ page }) => {
	await fillWeek(page);
	await page.fill('#tt-tc-d5-s0-in', '9');
	await page.selectOption('#tt-tc-weeks', '2');
	await page.fill('#tt-tc-rate', '20');
	await page.locator('.tt-tc-more__summary').click();
	const results = await new AxeBuilder({ page }).include('#calculator').analyze();
	const serious = results.violations.filter((v) => ['serious', 'critical'].includes(v.impact));
	expect(serious.map((v) => `${v.id}: ${v.nodes.length}`)).toEqual([]);
	for (const w of [360, 768, 1280]) {
		await page.setViewportSize({ width: w, height: 900 });
		expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
		await page.locator('#calculator').screenshot({ path: shot(`time-card-filled-${w}.png`) });
	}
});

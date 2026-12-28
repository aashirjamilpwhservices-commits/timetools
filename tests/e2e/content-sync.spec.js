// @ts-check
// Content sync on plugin update: the live site had old About, privacy and terms text, the
// Florida page's old long intro, an old SEO title and no new guides after an update. The
// first admin page an administrator opens brings everything up to date once, keeps URLs, and
// says what changed. Also: the "Reviewed by" placeholder and byline.
const { test, expect } = require('@playwright/test');

test.describe.configure({ mode: 'serial' });

async function login(page) {
	await page.goto('/wp-login.php');
	if (await page.locator('#user_login').isVisible()) {
		await page.fill('#user_login', 'admin');
		await page.fill('#user_pass', 'password');
		await page.click('#wp-submit');
		await page.waitForURL(/wp-admin/);
	}
}

test('a stale site is brought up to date once, on the first admin page after an update', async ({ page, request, browser }) => {
	await login(page);
	expect((await (await request.get('/?tt_dev_content=stale')).json()).content).toBe('stale');
	expect((await request.get('/how-to-read-a-pay-stub/')).status()).toBe(404);

	await page.goto('/wp-admin/');
	const notice = page.locator('.notice', { hasText: 'Site content updated to the latest version.' });
	await expect(notice).toBeVisible();
	for (const line of ['Updated /about-us/', 'Updated /privacy-policy/', 'Updated /terms/', 'Updated /florida-paycheck-calculator/', 'Updated /no-tax-on-overtime-calculator/', 'Published /how-to-read-a-pay-stub/', 'Published /no-tax-on-overtime-explained/']) {
		await expect(notice).toContainText(line);
	}
	await expect(notice).toContainText('saved as a revision');
	// Once only.
	await page.goto('/wp-admin/');
	await expect(page.locator('.notice', { hasText: 'Site content updated' })).toHaveCount(0);

	// What visitors see (a fresh context: not logged in).
	const ctx = await browser.newContext();
	const v = await ctx.newPage();
	await v.goto('/florida-paycheck-calculator/');
	await expect(v.locator('.tt-page-header__lead')).toHaveText("Florida's constitution rules out a state income tax on wages, so only federal income tax, Social Security and Medicare are withheld.");
	await v.goto('/about-us/');
	await expect(v.locator('main')).toContainText('No tax on overtime follows the IRS rules');
	await expect(v.locator('main')).not.toContainText('5 tools');
	await expect(v.locator('[data-placeholder="reviewer"]')).toHaveCount(0);
	await v.goto('/terms/');
	await expect(v.locator('main')).not.toContainText('do not include taxes');
	await v.goto('/privacy-policy/');
	await expect(v).toHaveTitle(/^Privacy Policy - /);
	await expect(v.locator('main')).toContainText('anyone you give the link to can see them');
	await expect(v.locator('main')).not.toContainText('0 trackers');
	await v.goto('/no-tax-on-overtime-calculator/');
	await expect(v).toHaveTitle(/^No Tax on Overtime Calculator 2026/);
	for (const slug of ['how-to-read-a-pay-stub', 'no-tax-on-overtime-explained']) {
		const res = await v.goto(`/${slug}/`);
		expect(res.status()).toBe(200);
	}
	await v.goto('/blog/');
	await expect(v.locator('main a[href$="/how-to-read-a-pay-stub/"]').first()).toBeVisible();
	await expect(v.locator('main a[href$="/no-tax-on-overtime-explained/"]').first()).toBeVisible();
	await ctx.close();
});

test('reviewer: placeholder for editors only, real name in About and bylines once saved', async ({ page, request, browser }) => {
	await request.get('/?tt_dev_reviewer=');
	await login(page);
	await page.goto('/about-us/');
	await expect(page.locator('[data-placeholder="reviewer"]')).toContainText('PLACEHOLDER');
	await expect(page.locator('.tt-byline')).not.toContainText('Reviewed by');

	await request.get('/?tt_dev_reviewer=Test%20Reviewer');
	const ctx = await browser.newContext();
	const v = await ctx.newPage();
	await v.goto('/about-us/');
	await expect(v.locator('main')).toContainText('Reviewed by Test Reviewer — Payroll specialist');
	await v.goto('/how-to-read-a-pay-stub/');
	await expect(v.locator('.tt-byline')).toContainText('Reviewed by Test Reviewer');
	await ctx.close();
	await request.get('/?tt_dev_reviewer=');
});

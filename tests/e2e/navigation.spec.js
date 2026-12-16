// Mobile navigation: opens/closes by click and keyboard, Escape closes and restores focus,
// desktop shows the menu without a toggle. Also checks the homepage-tool routing.
const { test, expect } = require('@playwright/test');

test('mobile menu works with touch and keyboard', async ({ page }) => {
	await page.setViewportSize({ width: 390, height: 844 });
	await page.goto('/');
	const toggle = page.locator('.tt-nav-toggle');
	const nav = page.locator('#tt-primary-nav');

	await expect(toggle).toBeVisible();
	await expect(nav).toBeHidden();
	await expect(toggle).toHaveAttribute('aria-expanded', 'false');

	await toggle.click();
	await expect(nav).toBeVisible();
	await expect(toggle).toHaveAttribute('aria-expanded', 'true');
	await expect(toggle).toHaveText(/Close/);

	await page.keyboard.press('Escape');
	await expect(nav).toBeHidden();
	await expect(toggle).toBeFocused();

	await page.keyboard.press('Enter');
	await expect(nav).toBeVisible();
	await page.keyboard.press('Tab');
	await expect(nav.locator('a').first()).toBeFocused();

	await page.mouse.click(200, 700); // outside the header
	await expect(nav).toBeHidden();
});

test('desktop shows the menu without a toggle', async ({ page }) => {
	await page.setViewportSize({ width: 1280, height: 900 });
	await page.goto('/');
	await expect(page.locator('.tt-nav-toggle')).toBeHidden();
	await expect(page.locator('#tt-primary-nav')).toBeVisible();
});

test('skip link moves focus to the main content', async ({ page }) => {
	await page.goto('/');
	await page.keyboard.press('Tab');
	const skip = page.locator('.tt-skip-link');
	await expect(skip).toBeFocused();
	await expect(skip).toBeInViewport();
});

test('homepage serves the tool entry; its tool URL redirects to /', async ({ page, request }) => {
	const res = await request.get('/tools/time-card-calculator/', { maxRedirects: 0 });
	expect(res.status()).toBe(301);
	expect(new URL(res.headers().location).pathname).toBe('/');

	await page.goto('/');
	await expect(page.locator('h1')).toHaveCount(1);
	await expect(page.locator('#calculator')).toBeVisible();
	await expect(page.locator('link[rel=canonical]')).toHaveAttribute('href', /\/$/);
	await expect(page.locator('.tt-breadcrumb')).toHaveCount(0);
	const types = await page.$$eval('script[type="application/ld+json"]', (s) => s.map((x) => x.textContent).join(' '));
	expect(types).not.toContain('BreadcrumbList');
});

test('tool CSS loads only on the tool page', async ({ page }) => {
	await page.goto('/');
	await expect(page.locator('#timetools-time-card-css')).toHaveCount(1);
	await page.goto('/blog/');
	await expect(page.locator('#timetools-time-card-css')).toHaveCount(0);
});

test('zero third-party requests on a normal page view', async ({ page }) => {
	const external = [];
	page.on('request', (r) => {
		const u = new URL(r.url());
		if (!['127.0.0.1', 'localhost'].includes(u.hostname) && !u.protocol.startsWith('data')) external.push(r.url());
	});
	for (const path of ['/', '/blog/', '/how-to-calculate-overtime-pay/', '/military-time-chart/']) {
		await page.goto(path, { waitUntil: 'networkidle' });
	}
	expect(external).toEqual([]);
});

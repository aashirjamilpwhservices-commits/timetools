// AdSense preparation (Settings → Ads in the tools plugin). Ads are off by default: no
// request to Google, no ad boxes, no Cookie settings button. A saved publisher ID serves
// /ads.txt and the verification tag only. "Ads are live" loads AdSense, fills the slots
// below the tool, between sections and above the footer, and adds Cookie settings.
// Dev-only switch: dev/mu-dev.php ?tt_dev_ads=id|live|off.
const { test, expect } = require('@playwright/test');

test.describe.configure({ mode: 'serial' });

test.afterAll(async ({ request }) => {
	await request.get('/?tt_dev_ads=off');
});

test('ads off (default): no ads.txt, no tag, no slots, no requests to Google', async ({ page, request }) => {
	await request.get('/?tt_dev_ads=off');
	expect((await request.get('/ads.txt')).status()).toBe(404);
	const external = [];
	page.on('request', (r) => {
		if (!r.url().startsWith(new URL(page.url() || 'http://127.0.0.1').origin) && !r.url().startsWith('data:')) external.push(r.url());
	});
	await page.goto('/');
	await page.goto('/how-to-calculate-overtime-pay/');
	expect(external.filter((u) => !u.startsWith('http://127.0.0.1'))).toEqual([]);
	await expect(page.locator('meta[name="google-adsense-account"]')).toHaveCount(0);
	await expect(page.locator('[data-ad-slot], [data-cookie-settings], ins.adsbygoogle')).toHaveCount(0);
});

test('publisher ID only: ads.txt and verification tag, still nothing loaded from Google', async ({ page, request }) => {
	await request.get('/?tt_dev_ads=id');
	const res = await request.get('/ads.txt');
	expect(res.status()).toBe(200);
	expect(res.headers()['content-type']).toContain('text/plain');
	expect((await res.text()).trim()).toBe('google.com, pub-1234567890123456, DIRECT, f08c47fec0942fa0');
	await page.goto('/');
	await expect(page.locator('meta[name="google-adsense-account"]')).toHaveAttribute('content', 'ca-pub-1234567890123456');
	await expect(page.locator('script[src*="googlesyndication"], #timetools-consent-defaults')).toHaveCount(0);
	await expect(page.locator('[data-ad-slot], [data-cookie-settings]')).toHaveCount(0);
});

test('ads live: script, three slots in safe places, Cookie settings, relaxed CSP', async ({ page, request }) => {
	await request.get('/?tt_dev_ads=live');
	// Block Google in the test: only the page's own markup is checked.
	await page.route(/google|doubleclick/, (route) => route.abort());
	const res = await page.goto('/');
	await expect(page.locator('script[src^="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-1234567890123456"]')).toHaveCount(1);
	// Consent Mode v2 defaults come before any Google tag: denied in the EEA, UK and Switzerland.
	const order = await page.evaluate(() => {
		const all = [...document.querySelectorAll('script')];
		return { consent: all.findIndex((s) => s.id === 'timetools-consent-defaults'), ads: all.findIndex((s) => /googlesyndication/.test(s.src)) };
	});
	expect(order.consent).toBeGreaterThanOrEqual(0);
	expect(order.consent).toBeLessThan(order.ads);
	const consent = await page.evaluate(() => JSON.parse(JSON.stringify(window.dataLayer.filter((d) => d[0] === 'consent'))));
	expect(consent[0][2]).toMatchObject({ ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', analytics_storage: 'denied' });
	expect(consent[0][2].region).toEqual(expect.arrayContaining(['DE', 'FR', 'GB', 'CH', 'NO', 'IS', 'LI']));
	const csp = res.headers()['content-security-policy'] || '';
	expect(csp).not.toContain('script-src');
	expect(csp).toContain("frame-ancestors 'self'");
	// Below the tool (after it, never inside its form), between sections, above the footer.
	const below = page.locator('[data-ad-slot="below-tool"]');
	await expect(below).toHaveCount(1);
	expect(await below.evaluate((el) => !el.closest('form') && !!el.previousElementSibling)).toBe(true);
	const toolBottom = await page.locator('#calculator').evaluate((el) => el.getBoundingClientRect().bottom + scrollY);
	const belowTop = await below.evaluate((el) => el.getBoundingClientRect().top + scrollY);
	expect(belowTop).toBeGreaterThan(toolBottom);
	await expect(page.locator('[data-ad-slot="in-content"]')).toHaveCount(1);
	await expect(page.locator('[data-ad-slot="footer"]')).toHaveCount(1);
	await expect(page.locator('[data-ad-slot] ins.adsbygoogle')).toHaveCount(3);
	await expect(page.locator('[data-ad-slot="below-tool"]')).toHaveCSS('min-height', '280px');
	await expect(page.locator('[data-cookie-settings]')).toHaveText('Cookie settings');
	await expect(page.locator('#calculator [data-ad-slot]')).toHaveCount(0);
});

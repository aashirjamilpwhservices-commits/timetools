// Brand: the built-in logo in the header and footer at the six widths, in light and dark
// mode (the suite runs once per mode); an uploaded logo, with and without a dark-mode logo
// (dev/test-logo*.png via ?tt_dev_logo, removed afterwards); the default favicons; the
// "Dark mode logo" control in Customize → Site Identity; and the launch brand step (Site
// Icon, Rank Math Organization logo and share image, via ?tt_dev_brand, undone afterwards).
const { test, expect } = require('@playwright/test');
const AxeBuilder = require('@axe-core/playwright').default;
const { shot } = require('./helpers');

test.describe.configure({ mode: 'serial' });

const WIDTHS = [360, 390, 768, 1024, 1280, 1440];

async function logo(request, mode) {
	const res = await request.get(`/?tt_dev_logo=${mode}`);
	expect(res.ok()).toBeTruthy();
	return res.json();
}

// The brand never touches the header actions or the navigation, and stays on screen.
async function checkHeaderFit(page, width) {
	const brand = await page.locator('.tt-header .tt-brand').boundingBox();
	const actions = await page.locator('.tt-header__actions').boundingBox();
	expect(brand.x, `brand starts on screen at ${width}`).toBeGreaterThanOrEqual(0);
	expect(brand.x + brand.width, `brand clears the buttons at ${width}`).toBeLessThanOrEqual(actions.x - 8);
	if (width >= 1024) {
		const nav = await page.locator('.tt-nav').boundingBox();
		expect(brand.x + brand.width, `brand clears the navigation at ${width}`).toBeLessThanOrEqual(nav.x);
	}
	const header = await page.locator('.tt-header').boundingBox();
	expect(header.height, `header height at ${width}`).toBeLessThanOrEqual(65);
	expect(brand.height).toBeLessThanOrEqual(48);
}

test.afterAll(async ({ request }) => {
	await logo(request, 'clear');
	await request.get('/?tt_dev_brand=reset');
});

test('built-in logo: header and footer at six widths, accessible name, colours, contrast', async ({ page }) => {
	for (const width of WIDTHS) {
		await page.setViewportSize({ width, height: 800 });
		await page.goto('/');
		const brand = page.locator('.tt-header .tt-brand');
		await expect(brand).toBeVisible();
		await expect(brand).toHaveAttribute('href', /\/$/);
		await expect(brand).toHaveAccessibleName('ClockMyPay');
		await checkHeaderFit(page, width);
		await page.locator('.tt-header').screenshot({ path: shot(`brand-header-${width}.png`) });
		const footerBrand = page.locator('.tt-footer .tt-brand');
		await footerBrand.scrollIntoViewIfNeeded();
		await expect(footerBrand).toHaveAccessibleName('ClockMyPay');
		await page.locator('.tt-footer__grid > :first-child').screenshot({ path: shot(`brand-footer-${width}.png`) });
	}

	// Two-tone wordmark and the mark follow the colour tokens of the current mode.
	const colours = await page.evaluate(() => {
		const css = (sel, prop) => getComputedStyle(document.querySelector(sel))[prop];
		const probe = document.createElement('span');
		document.body.append(probe);
		probe.style.color = 'var(--tt-accent)';
		const accent = getComputedStyle(probe).color;
		probe.style.color = 'var(--tt-ink)';
		const ink = getComputedStyle(probe).color;
		probe.style.color = 'var(--tt-on-accent)';
		const onAccent = getComputedStyle(probe).color;
		probe.remove();
		return {
			accent, ink, onAccent,
			word: css('.tt-header .tt-brand__name', 'color'),
			accentWord: css('.tt-header .tt-brand__name-accent', 'color'),
			tile: css('.tt-header .tt-logo-mark__tile', 'fill'),
			line: css('.tt-header .tt-logo-mark__line', 'stroke'),
		};
	});
	expect(colours.word).toBe(colours.ink);
	expect(colours.accentWord).toBe(colours.accent);
	expect(colours.tile).toBe(colours.accent);
	expect(colours.line).toBe(colours.onAccent);

	await expect(page.locator('.tt-footer__tagline')).toHaveText('Count your hours. Know your pay.');
	const axe = await new AxeBuilder({ page }).include('.tt-header').include('.tt-footer').analyze();
	expect(axe.violations.map((v) => `${v.id}: ${v.help}`)).toEqual([]);
});

test('default favicons are served', async ({ page, request }) => {
	// Without a Site Icon (the launch content sets one, e.g. after upgrade.spec restores it).
	await request.get('/?tt_dev_brand=reset');
	await page.goto('/');
	const hrefs = await page.locator('link[rel="icon"], link[rel="apple-touch-icon"]').evaluateAll((ls) => ls.map((l) => l.href));
	expect(hrefs.some((h) => h.endsWith('/brand/favicon.svg'))).toBeTruthy();
	expect(hrefs.some((h) => h.endsWith('/brand/favicon-32.png'))).toBeTruthy();
	expect(hrefs.some((h) => h.endsWith('/brand/apple-touch-icon.png'))).toBeTruthy();
	for (const href of hrefs) {
		expect((await request.get(href)).status(), href).toBe(200);
	}
});

test('uploaded logo replaces the built-in one; dark logo swaps in dark mode; removal restores', async ({ page, request }, info) => {
	const dark = info.project.name === 'dark';

	// Light logo only: used in both modes.
	await logo(request, 'light');
	for (const width of WIDTHS) {
		await page.setViewportSize({ width, height: 800 });
		await page.goto('/');
		const img = page.locator('.tt-header .tt-brand__img--light');
		await expect(img).toBeVisible();
		await expect(img).toHaveAttribute('alt', 'ClockMyPay');
		await expect(img).toHaveAttribute('width', /\d+/);
		await expect(img).toHaveAttribute('height', /\d+/);
		await expect(page.locator('.tt-header .tt-logo-mark')).toHaveCount(0);
		expect((await img.boundingBox()).height).toBeLessThanOrEqual(36.5);
		await checkHeaderFit(page, width);
		if (width === 360 || width === 1280) {
			await page.locator('.tt-header').screenshot({ path: shot(`brand-upload-header-${width}.png`) });
		}
	}
	await expect(page.locator('.tt-footer .tt-brand__img--light')).toHaveAttribute('loading', 'lazy');

	// Light + dark logos: the one for the current mode shows.
	await logo(request, 'both');
	await page.setViewportSize({ width: 1280, height: 800 });
	await page.goto('/');
	await expect(page.locator('.tt-header .tt-brand__img--dark')).toBeVisible({ visible: dark });
	await expect(page.locator('.tt-header .tt-brand__img--light')).toBeVisible({ visible: !dark });
	await page.locator('.tt-header').screenshot({ path: shot('brand-upload-both-header-1280.png') });
	await page.locator('.tt-footer__grid > :first-child').screenshot({ path: shot('brand-upload-both-footer-1280.png') });

	// The header toggle switches the logo too.
	await page.locator('.tt-header [data-theme-toggle]').click();
	await expect(page.locator('.tt-header .tt-brand__img--dark')).toBeVisible({ visible: !dark });
	await page.locator('.tt-header [data-theme-toggle]').click();

	// Removing the uploads brings back the built-in logo.
	await logo(request, 'clear');
	await page.goto('/');
	await expect(page.locator('.tt-header .tt-logo-mark')).toBeVisible();
	await expect(page.locator('.tt-brand__img')).toHaveCount(0);
});

test('Customize → Site Identity offers the logo, dark mode logo and site icon', async ({ page }, info) => {
	test.skip(info.project.name === 'dark', 'Admin screen: checked once.');
	await page.goto('/wp-login.php');
	if (await page.locator('#user_login').isVisible()) {
		await page.fill('#user_login', 'admin');
		await page.fill('#user_pass', 'password');
		await page.click('#wp-submit');
		await page.waitForURL(/wp-admin/);
	}
	await page.goto('/wp-admin/customize.php?autofocus[section]=title_tagline');
	const section = page.locator('#sub-accordion-section-title_tagline');
	await expect(section.locator('#customize-control-custom_logo')).toBeVisible({ timeout: 30000 });
	await expect(section.locator('#customize-control-timetools_logo_dark')).toContainText('Dark mode logo');
	await expect(section.locator('#customize-control-site_icon')).toBeVisible();
});

test('launch brand step sets the Site Icon, Organization logo and share image once', async ({ page, request }) => {
	const res = await (await request.get('/?tt_dev_brand=run')).json();
	expect(res.site_icon).toBeGreaterThan(0);
	expect(res.logo).toMatch(/site-icon\.png$/);
	expect(res.og).toMatch(/social-share-default\.png$/);
	expect(res.again).toEqual([]); // a second run changes nothing

	await page.goto('/');
	await expect(page.locator('meta[property="og:image"]').first()).toHaveAttribute('content', /social-share-default\.png$/);
	const icons = await page.locator('link[rel="icon"]').evaluateAll((ls) => ls.map((l) => l.href));
	expect(icons.length).toBeGreaterThan(0);
	expect(icons.every((h) => /\/uploads\/.*site-icon/.test(h))).toBeTruthy(); // WordPress prints the Site Icon; theme defaults step aside
	const schema = await page.locator('script[type="application/ld+json"]').allTextContents();
	expect(schema.join('')).toMatch(/"logo":\{[^}]*site-icon\.png/);

	await request.get('/?tt_dev_brand=reset');
});

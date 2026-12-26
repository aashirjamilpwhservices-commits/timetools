// Header navigation with the real tools (6 tools → "Tools" menu button): mobile drawer,
// desktop dropdown, keyboard, focus, scroll lock, JavaScript off, accessibility. Stage
// changes by number of tools are in nav-stages.spec.js. Also: skip link, homepage-tool
// routing, conditional tool assets, zero third-party requests.
const { test, expect } = require('@playwright/test');
const AxeBuilder = require('@axe-core/playwright').default;
const { shot, benignConsoleError } = require('./helpers');

async function axeClean(page, include) {
	const results = await new AxeBuilder({ page }).include(include).analyze();
	return results.violations.map((v) => `${v.id}: ${v.help} (${v.nodes.length})`);
}

function watchErrors(page) {
	const errors = [];
	page.on('pageerror', (e) => { if (!benignConsoleError(e.message)) errors.push(e.message); });
	page.on('console', (m) => m.type() === 'error' && !benignConsoleError(m.text()) && errors.push(m.text()));
	return errors;
}

// The "Tools" dropdown exists while there are 2–7 tools. The site has 10, so the dropdown,
// drawer accordion and no-JavaScript list are tested on the 7-tool stage (dev/mu-dev.php keeps
// the seven oldest real tools and drafts the rest), then the real tools are restored.
async function seedTools(request, n) {
	const res = await request.get(`/?tt_dev_seed=${n}`, { maxRedirects: 0 });
	expect(res.status()).toBe(302);
}
test.describe('Tools dropdown stage (7 tools)', () => {
test.describe.configure({ mode: 'serial' });
test.beforeAll(async ({ request }) => seedTools(request, 7));
test.afterAll(async ({ request }) => seedTools(request, 'clear'));

test.describe('mobile drawer', () => {
	test.beforeEach(async ({ page }) => {
		await page.setViewportSize({ width: 390, height: 844 });
	});

	test('opens from the right; close button, Escape and backdrop close it; focus moves in and back', async ({ page }) => {
		const errors = watchErrors(page);
		await page.goto('/hours-calculator/');
		const toggle = page.locator('.tt-nav-toggle');
		const nav = page.locator('#tt-primary-nav');
		const close = page.locator('[data-nav-close]');

		await expect(toggle).toBeVisible();
		await expect(nav).toBeHidden();
		await expect(toggle).toHaveAttribute('aria-expanded', 'false');
		const t = await toggle.boundingBox();
		expect(t.width).toBeGreaterThanOrEqual(48);
		expect(t.height).toBeGreaterThanOrEqual(48);

		await toggle.click();
		await page.waitForTimeout(60);
		await page.screenshot({ path: shot('nav-drawer-mid-390.png') });
		await expect(nav).toBeVisible();
		await expect(toggle).toHaveAttribute('aria-expanded', 'true');
		await expect(close).toBeFocused();
		await page.waitForTimeout(300);
		const box = await nav.boundingBox();
		expect(box.x + box.width).toBeCloseTo(390, 0); // flush right
		expect(box.width).toBeLessThanOrEqual(380);
		expect(box.width).toBeGreaterThanOrEqual(390 * 0.8);
		expect(box.height).toBeCloseTo(844, 0);
		await page.screenshot({ path: shot('nav-drawer-open-390.png') });
		expect(await axeClean(page, '.tt-header')).toEqual([]);

		await close.click();
		await expect(nav).toBeHidden();
		await expect(toggle).toBeFocused();
		await expect(toggle).toHaveAttribute('aria-expanded', 'false');

		await page.keyboard.press('Enter');
		await expect(nav).toBeVisible();
		await page.keyboard.press('Escape');
		await expect(nav).toBeHidden();
		await expect(toggle).toBeFocused();

		await toggle.click();
		await page.waitForTimeout(300);
		await page.mouse.click(20, 400); // the dimmed backdrop, left of the drawer
		await expect(nav).toBeHidden();
		expect(errors).toEqual([]);
	});

	test('focus is trapped inside the open drawer, and the page behind is inert', async ({ page }) => {
		await page.goto('/hours-calculator/');
		await page.locator('.tt-nav-toggle').click();
		const inside = () => page.evaluate(() => !!document.activeElement.closest('#tt-primary-nav'));
		for (let i = 0; i < 8; i++) {
			await page.keyboard.press('Tab');
			expect(await inside(), `Tab ${i + 1}`).toBe(true);
		}
		for (let i = 0; i < 8; i++) {
			await page.keyboard.press('Shift+Tab');
			expect(await inside(), `Shift+Tab ${i + 1}`).toBe(true);
		}
		expect(await page.locator('.tt-main').evaluate((el) => el.inert)).toBe(true);
		await page.keyboard.press('Escape');
		expect(await page.locator('.tt-main').evaluate((el) => el.inert)).toBe(false);
	});

	test('page scroll is locked while open and restored exactly after', async ({ page }) => {
		await page.goto('/military-time-chart/');
		await page.evaluate(() => window.scrollTo({ top: 900, behavior: 'instant' }));
		const before = await page.evaluate(() => window.scrollY);
		expect(before).toBe(900);
		// Click without Playwright scrolling the button into view first.
		await page.locator('.tt-nav-toggle').evaluate((el) => el.click());
		await expect(page.locator('body')).toHaveClass(/tt-scroll-locked/);
		await page.mouse.wheel(0, 600);
		await page.waitForTimeout(100);
		await page.keyboard.press('Escape');
		await expect(page.locator('body')).not.toHaveClass(/tt-scroll-locked/);
		expect(await page.evaluate(() => window.scrollY)).toBe(before);
	});

	test('"Tools" row is an accordion; a tool link navigates in one tap', async ({ page }) => {
		await page.goto('/blog/');
		await page.locator('.tt-nav-toggle').click();
		const btn = page.locator('.tt-nav__menu-btn');
		const links = page.locator('#tt-tools-menu a');
		await expect(links.first()).toBeHidden();
		const rowHeights = await page.$$eval('#tt-primary-nav .tt-nav__list > li > a, #tt-primary-nav .tt-nav__menu-btn', (els) => els.map((e) => e.offsetHeight));
		for (const h of rowHeights) expect(h).toBeGreaterThanOrEqual(48);
		await btn.click();
		await expect(btn).toHaveAttribute('aria-expanded', 'true');
		await expect(links).toHaveCount(7);
		await expect(links.first()).toBeVisible();
		await expect(page).toHaveURL(/\/blog\/$/); // the button never navigates
		await page.locator('#tt-tools-menu a[href$="/time-to-decimal/"]').click();
		await expect(page).toHaveURL(/\/time-to-decimal\/$/);
		await expect(page.locator('h1')).toContainText(/decimal/i);
	});

	test('current page is highlighted in the drawer', async ({ page }) => {
		await page.goto('/about-us/');
		await page.locator('.tt-nav-toggle').click();
		await expect(page.locator('#tt-primary-nav a[aria-current="page"]')).toHaveText('About');
	});

	test('landscape phone: the drawer scrolls inside, header stays put', async ({ page }) => {
		await page.setViewportSize({ width: 844, height: 390 });
		await page.goto('/hours-calculator/');
		const headerBefore = await page.locator('.tt-header').boundingBox();
		await page.locator('.tt-nav-toggle').click();
		await page.locator('.tt-nav__menu-btn').click();
		const list = page.locator('#tt-primary-nav .tt-nav__list');
		const scrollable = await list.evaluate((el) => el.scrollHeight > el.clientHeight && getComputedStyle(el).overflowY === 'auto');
		expect(scrollable).toBe(true);
		await list.evaluate((el) => (el.scrollTop = el.scrollHeight));
		await expect(page.locator('#tt-primary-nav a', { hasText: 'About' })).toBeInViewport();
		await page.screenshot({ path: shot('nav-drawer-landscape-844.png') });
		await page.keyboard.press('Escape');
		expect(await page.locator('.tt-header').boundingBox()).toEqual(headerBefore);
	});

	test('reduced motion: the drawer appears without sliding', async ({ browser, baseURL }) => {
		const context = await browser.newContext({ baseURL, viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
		const page = await context.newPage();
		await page.goto('/');
		await page.locator('.tt-nav-toggle').click();
		const duration = await page.locator('#tt-primary-nav').evaluate((el) => getComputedStyle(el).transitionDuration);
		expect(duration.split(',').every((d) => parseFloat(d) === 0)).toBe(true);
		await context.close();
	});
});

test.describe('desktop "Tools" menu', () => {
	test.beforeEach(async ({ page }) => {
		await page.setViewportSize({ width: 1280, height: 900 });
	});

	test('click opens it, it never navigates, outside click closes it', async ({ page }) => {
		const errors = watchErrors(page);
		await page.goto('/military-time-chart/');
		await expect(page.locator('.tt-nav-toggle')).toBeHidden();
		const btn = page.locator('.tt-nav__menu-btn');
		const panel = page.locator('#tt-tools-menu');
		await expect(panel).toBeHidden();
		await btn.click();
		await expect(btn).toHaveAttribute('aria-expanded', 'true');
		await expect(panel).toBeVisible();
		await expect(page).toHaveURL(/\/military-time-chart\/$/);
		await expect(panel.locator('.tt-tools-menu__heading')).toHaveCount(3); // grouped: 3 groups
		await expect(panel.locator('a')).toHaveCount(7);
		await page.waitForTimeout(200);
		await page.screenshot({ path: shot('nav-dropdown-1280.png'), clip: { x: 0, y: 0, width: 1280, height: 360 } });
		expect(await axeClean(page, '.tt-header')).toEqual([]);
		await page.mouse.click(200, 700);
		await expect(panel).toBeHidden();
		await expect(btn).toHaveAttribute('aria-expanded', 'false');
		expect(errors).toEqual([]);
	});

	test('hover opens it after a short delay; leaving closes it; no gap on the way down', async ({ page }) => {
		await page.goto('/military-time-chart/');
		const btn = page.locator('.tt-nav__menu-btn');
		const panel = page.locator('#tt-tools-menu');
		const b = await btn.boundingBox();
		await page.mouse.move(b.x + b.width / 2, b.y + b.height / 2);
		await expect(panel).toBeVisible();
		// Move down slowly through the gap into the panel: it stays open.
		const p = await panel.locator('a').first().boundingBox();
		await page.mouse.move(b.x + b.width / 2, p.y + p.height / 2, { steps: 12 });
		await page.waitForTimeout(400);
		await expect(panel).toBeVisible();
		// A click on the button while hover-opened keeps it open (no flicker shut).
		await page.mouse.move(b.x + b.width / 2, b.y + b.height / 2);
		await page.mouse.down();
		await page.mouse.up();
		await expect(panel).toBeVisible();
		await page.mouse.move(640, 700);
		await expect(panel).toBeHidden({ timeout: 2000 });
	});

	test('keyboard: Enter/Space open, arrows move, Escape closes and returns focus', async ({ page }) => {
		await page.goto('/blog/');
		const btn = page.locator('.tt-nav__menu-btn');
		const links = page.locator('#tt-tools-menu a');
		await btn.focus();
		await page.keyboard.press('Enter');
		await expect(btn).toHaveAttribute('aria-expanded', 'true');
		await page.keyboard.press('Space');
		await expect(btn).toHaveAttribute('aria-expanded', 'false');
		await page.keyboard.press('ArrowDown');
		await expect(links.first()).toBeFocused();
		await page.keyboard.press('ArrowDown');
		await expect(links.nth(1)).toBeFocused();
		await page.keyboard.press('End');
		await expect(links.last()).toBeFocused();
		await page.keyboard.press('ArrowDown');
		await expect(links.first()).toBeFocused(); // wraps
		await page.keyboard.press('ArrowUp');
		await expect(links.last()).toBeFocused();
		await page.keyboard.press('Escape');
		await expect(btn).toBeFocused();
		await expect(btn).toHaveAttribute('aria-expanded', 'false');
		await expect(page).toHaveURL(/\/blog\/$/);
	});

	test('the open panel stays inside the viewport at every desktop width', async ({ page }) => {
		for (const width of [1024, 1100, 1280, 1440, 1920]) {
			await page.setViewportSize({ width, height: 900 });
			await page.goto('/blog/');
			await page.locator('.tt-nav__menu-btn').click();
			await page.waitForTimeout(200);
			const r = await page.locator('#tt-tools-menu').boundingBox();
			expect(r.x, `${width}px left`).toBeGreaterThanOrEqual(0);
			expect(r.x + r.width, `${width}px right`).toBeLessThanOrEqual(width);
			const h = await page.locator('.tt-header').evaluate((el) => el.offsetHeight);
			expect(h, `${width}px header on one row`).toBeLessThanOrEqual(66);
		}
	});

	test('the toggle and the tool menu make no layout shift', async ({ page }) => {
		await page.goto('/hours-calculator/');
		await page.locator('.tt-nav__menu-btn').click();
		await page.waitForTimeout(300);
		const cls = await page.evaluate(
			() =>
				new Promise((resolve) => {
					let v = 0;
					new PerformanceObserver((l) => l.getEntries().forEach((e) => (v += e.value))).observe({ type: 'layout-shift', buffered: true });
					setTimeout(() => resolve(v), 500);
				}),
		);
		expect(cls).toBeLessThan(0.01);
	});
});

test.describe('JavaScript off: every tool is reachable', () => {
	test.use({ javaScriptEnabled: false });

	test('phone: the menu is a plain list with every tool link visible', async ({ page }) => {
		await page.setViewportSize({ width: 390, height: 844 });
		await page.goto('/blog/');
		await expect(page.locator('.tt-nav-toggle')).toBeHidden();
		const links = page.locator('#tt-tools-menu a');
		await expect(links).toHaveCount(7);
		for (const l of await links.all()) await expect(l).toBeVisible();
		await page.screenshot({ path: shot('nav-nojs-390.png') });
	});

	test('desktop: hover or keyboard focus shows the tool links', async ({ page }) => {
		await page.setViewportSize({ width: 1280, height: 900 });
		await page.goto('/blog/');
		const first = page.locator('#tt-tools-menu a').first();
		await expect(first).toBeHidden();
		await page.locator('.tt-nav__menu-btn').hover();
		await expect(first).toBeVisible();
		await page.mouse.move(640, 700);
		await page.locator('.tt-nav__menu-btn').focus();
		await page.keyboard.press('Tab');
		await expect(first).toBeFocused();
		await expect(first).toBeVisible();
	});
});

}); // Tools dropdown stage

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

test('tool URLs are flat; old /tools/slug/ and ?timetools_tool= addresses redirect', async ({ request }) => {
	for (const path of ['/military-time-chart/', '/hours-calculator/', '/time-to-decimal/', '/hours-from-now/', '/timesheet-template/']) {
		expect((await request.get(path)).status(), path).toBe(200);
	}
	const old = await request.get('/tools/military-time-chart/', { maxRedirects: 0 });
	expect(old.status()).toBe(301);
	expect(new URL(old.headers().location).pathname).toBe('/military-time-chart/');
	const q = await request.get('/?timetools_tool=hours-calculator', { maxRedirects: 0 });
	expect(q.status()).toBe(301);
	expect(new URL(q.headers().location).pathname).toBe('/hours-calculator/');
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

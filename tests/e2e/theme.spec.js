// Light/dark mode: the first visit follows the system setting, the header toggle works by
// mouse, keyboard and touch, the choice persists across pages and reloads, the right theme
// is set before first paint (no flash), the page follows system changes until the visitor
// chooses, print is always light, and the toggle never changes size. Runs in both projects:
// the project's colour scheme is the "system" setting.
const { test, expect } = require('@playwright/test');
const { benignConsoleError } = require('./helpers');

const other = (m) => (m === 'dark' ? 'light' : 'dark');
const bg = (page) => page.evaluate(() => getComputedStyle(document.body).backgroundColor);
const BG = { light: 'rgb(255, 255, 255)', dark: 'rgb(15, 23, 34)' };

test('first visit follows the system setting, with matching label, icon and chrome colour', async ({ page }) => {
	const system = test.info().project.use.colorScheme;
	await page.goto('/');
	await expect(page.locator('html')).toHaveAttribute('data-theme', system);
	expect(await bg(page)).toBe(BG[system]);
	const toggle = page.locator('[data-theme-toggle]');
	const label = system === 'dark' ? 'Switch to light mode' : 'Switch to dark mode';
	await expect(toggle).toHaveAttribute('aria-label', label);
	await expect(toggle).toHaveAttribute('title', label);
	await expect(toggle.locator(system === 'dark' ? '.tt-icon--to-light' : '.tt-icon--to-dark')).toBeVisible();
	await expect(toggle.locator(system === 'dark' ? '.tt-icon--to-dark' : '.tt-icon--to-light')).toBeHidden();
	expect(await page.evaluate(() => getComputedStyle(document.documentElement).colorScheme)).toBe(system);
});

test('toggle by mouse; the choice persists across pages and reloads', async ({ page }) => {
	const system = test.info().project.use.colorScheme;
	const chosen = other(system);
	await page.goto('/');
	await page.click('[data-theme-toggle]');
	await expect(page.locator('html')).toHaveAttribute('data-theme', chosen);
	expect(await bg(page)).toBe(BG[chosen]);
	expect(await page.evaluate(() => localStorage.getItem('timetools-theme'))).toBe(chosen);
	await expect(page.locator('meta[name="theme-color"]').first()).toHaveAttribute('content', chosen === 'dark' ? '#0f1722' : '#ffffff');
	for (const path of ['/military-time-chart/', '/blog/', '/how-to-calculate-overtime-pay/']) {
		await page.goto(path);
		await expect(page.locator('html'), path).toHaveAttribute('data-theme', chosen);
	}
	await page.reload();
	await expect(page.locator('html')).toHaveAttribute('data-theme', chosen);
	await expect(page.locator('[data-theme-toggle]')).toHaveAttribute('aria-label', chosen === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
});

test('toggle by keyboard (Enter and Space) with a visible focus ring', async ({ page }) => {
	const system = test.info().project.use.colorScheme;
	await page.goto('/');
	const toggle = page.locator('[data-theme-toggle]');
	await toggle.focus();
	await expect(toggle).toBeFocused();
	const ring = await toggle.evaluate((el) => getComputedStyle(el).boxShadow + ' ' + getComputedStyle(el).outlineStyle);
	expect(ring).not.toBe('none none');
	await page.keyboard.press('Enter');
	await expect(page.locator('html')).toHaveAttribute('data-theme', other(system));
	await page.keyboard.press('Space');
	await expect(page.locator('html')).toHaveAttribute('data-theme', system);
});

test('toggle by touch on a phone, visible next to the menu button', async ({ browser, baseURL }) => {
	const system = test.info().project.use.colorScheme;
	const context = await browser.newContext({ baseURL, viewport: { width: 360, height: 740 }, hasTouch: true, isMobile: true, colorScheme: system });
	const page = await context.newPage();
	await page.goto('/');
	const toggle = page.locator('[data-theme-toggle]');
	const menu = page.locator('.tt-nav-toggle');
	await expect(toggle).toBeVisible();
	await expect(menu).toBeVisible();
	const t = await toggle.boundingBox();
	const m = await menu.boundingBox();
	expect(t.width).toBeGreaterThanOrEqual(44);
	expect(t.height).toBeGreaterThanOrEqual(44);
	expect(Math.abs(t.y - m.y)).toBeLessThanOrEqual(2); // same row as the menu button
	expect(t.x).toBeLessThan(m.x);
	await toggle.tap();
	await expect(page.locator('html')).toHaveAttribute('data-theme', other(system));
	await context.close();
});

test('desktop: the toggle sits right of the navigation', async ({ page }) => {
	await page.setViewportSize({ width: 1280, height: 800 });
	await page.goto('/');
	const t = await page.locator('[data-theme-toggle]').boundingBox();
	const n = await page.locator('#tt-primary-nav').boundingBox();
	expect(t.x).toBeGreaterThanOrEqual(n.x + n.width - 1);
	expect(t.y + t.height / 2).toBeGreaterThan(n.y);
	expect(t.y + t.height / 2).toBeLessThan(n.y + n.height + 8);
});

test('no flash: the saved theme is set before the first paint', async ({ page }) => {
	const system = test.info().project.use.colorScheme;
	const saved = other(system);
	await page.addInitScript((mode) => {
		localStorage.setItem('timetools-theme', mode);
		requestAnimationFrame(() => {
			window.__ttFirstFrame = {
				theme: document.documentElement.getAttribute('data-theme'),
				bg: document.body ? getComputedStyle(document.body).backgroundColor : null,
			};
		});
	}, saved);
	await page.goto('/');
	const first = await page.evaluate(() => window.__ttFirstFrame);
	expect(first.theme).toBe(saved);
	expect(first.bg).toBe(BG[saved]);
	// The inline script runs in <head> before the stylesheet link.
	const html = await (await page.request.get('/')).text();
	expect(html.indexOf("localStorage.getItem('timetools-theme')")).toBeGreaterThan(0);
	expect(html.indexOf("localStorage.getItem('timetools-theme')")).toBeLessThan(html.indexOf('main.min.css'));
});

test('follows a system change until the visitor chooses', async ({ page }) => {
	const system = test.info().project.use.colorScheme;
	await page.goto('/');
	await page.emulateMedia({ colorScheme: other(system) });
	await expect(page.locator('html')).toHaveAttribute('data-theme', other(system));
	await page.emulateMedia({ colorScheme: system });
	await expect(page.locator('html')).toHaveAttribute('data-theme', system);
	await page.click('[data-theme-toggle]'); // manual choice: now fixed
	await page.emulateMedia({ colorScheme: other(system) });
	await page.emulateMedia({ colorScheme: system });
	await expect(page.locator('html')).toHaveAttribute('data-theme', other(system));
});

test('print is always light', async ({ page }) => {
	await page.goto('/how-to-calculate-overtime-pay/');
	await page.evaluate(() => document.documentElement.setAttribute('data-theme', 'dark'));
	await page.emulateMedia({ media: 'print' });
	expect(await bg(page)).toBe('rgb(255, 255, 255)');
	const h1 = await page.evaluate(() => getComputedStyle(document.querySelector('h1')).color);
	expect(['rgb(0, 0, 0)', 'rgb(15, 23, 42)']).toContain(h1); // print ink, never light text
	await page.goto('/timesheet-template/');
	await page.evaluate(() => document.documentElement.setAttribute('data-theme', 'dark'));
	expect(['rgb(0, 0, 0)', 'rgb(15, 23, 42)']).toContain(await page.evaluate(() => getComputedStyle(document.querySelector('.tt-ts-sheet__title')).color));
});

test('switching never moves the layout: same toggle size, header height and page height', async ({ page }) => {
	for (const width of [360, 1280]) {
		await page.setViewportSize({ width, height: 900 });
		await page.goto('/');
		const measure = () => page.evaluate(() => {
			const t = document.querySelector('[data-theme-toggle]').getBoundingClientRect();
			return { tw: t.width, th: t.height, tx: t.x, header: document.querySelector('.tt-header').getBoundingClientRect().height, page: document.documentElement.scrollHeight };
		});
		const before = await measure();
		await page.click('[data-theme-toggle]');
		const after = await measure();
		expect(after, `width ${width}`).toEqual(before);
	}
});

test('the on-screen timesheet "paper" stays light in dark mode', async ({ page }) => {
	await page.goto('/timesheet-template/');
	await page.evaluate(() => document.documentElement.setAttribute('data-theme', 'dark'));
	const sheet = await page.evaluate(() => {
		const s = document.querySelector('.tt-ts-sheet');
		return [getComputedStyle(s).backgroundColor, getComputedStyle(s.querySelector('.tt-ts-sheet__title')).color];
	});
	expect(sheet).toEqual(['rgb(255, 255, 255)', 'rgb(15, 23, 42)']);
});

// Smoothness: one cross-fade for the whole page when switching mode and between pages,
// hover fades paused during the switch, and no motion at all under reduced motion.
test.describe('smooth transitions', () => {
	test('mode switch runs one view transition and pauses element fades', async ({ page }) => {
		await page.goto('/military-time-chart/');
		const result = await page.evaluate(async () => {
			const root = document.documentElement;
			let used = false;
			let pausedDuring = false;
			const orig = document.startViewTransition.bind(document);
			document.startViewTransition = (cb) => {
				used = true;
				pausedDuring = root.classList.contains('tt-theme-switching');
				return orig(cb);
			};
			const before = root.dataset.theme;
			document.querySelector('[data-theme-toggle]').click();
			await new Promise((r) => setTimeout(r, 600));
			return { used, pausedDuring, before, after: root.dataset.theme, stillPaused: root.classList.contains('tt-theme-switching') };
		});
		expect(result.used).toBe(true);
		expect(result.pausedDuring).toBe(true);
		expect(result.after).not.toBe(result.before);
		expect(result.stillPaused).toBe(false);
	});

	test('pages cross-fade and anchors scroll smoothly; reduced motion turns both off', async ({ page }) => {
		await page.goto('/military-time-chart/');
		const css = () => page.evaluate(() => ({
			scroll: getComputedStyle(document.documentElement).scrollBehavior,
			rule: [...document.styleSheets].some((sh) => { try { return [...sh.cssRules].some((r) => r.cssText.includes('@view-transition') || (r.cssRules && [...r.cssRules].some((c) => c.cssText.includes('@view-transition')))); } catch (e) { return false; } }),
			mq: matchMedia('(prefers-reduced-motion: no-preference)').matches,
		}));
		const normal = await css();
		expect(normal.rule).toBe(true);
		expect(normal.scroll).toBe('smooth');
		await page.emulateMedia({ reducedMotion: 'reduce' });
		const reduced = await css();
		expect(reduced.mq).toBe(false);
		expect(reduced.scroll).toBe('auto');
	});

	test('reduced motion: mode switch is instant, with no view transition', async ({ page }) => {
		await page.emulateMedia({ reducedMotion: 'reduce' });
		await page.goto('/');
		const used = await page.evaluate(() => {
			let u = false;
			document.startViewTransition = () => { u = true; };
			document.querySelector('[data-theme-toggle]').click();
			return u;
		});
		expect(used).toBe(false);
	});

	test('switching mode and navigating cause no layout shift or console errors', async ({ page }) => {
		const errors = [];
		page.on('console', (m) => m.type() === 'error' && !benignConsoleError(m.text()) && errors.push(m.text()));
		page.on('pageerror', (e) => { if (!benignConsoleError(String(e))) errors.push(String(e)); });
		await page.goto('/');
		await page.evaluate(() => {
			window.__cls = 0;
			new PerformanceObserver((l) => { for (const e of l.getEntries()) if (!e.hadRecentInput) window.__cls += e.value; }).observe({ type: 'layout-shift', buffered: true });
		});
		await page.locator('[data-theme-toggle]').click();
		await page.waitForTimeout(500);
		await page.locator('[data-theme-toggle]').click();
		await page.waitForTimeout(500);
		expect(await page.evaluate(() => window.__cls)).toBeLessThan(0.01);
		// 10 tools: "Tools" in the header links to /tools/ (docs/navigation.md).
		await page.locator('#tt-primary-nav > .tt-nav__list > li > a', { hasText: 'Tools' }).click();
		await expect(page).toHaveURL(/\/tools\/$/);
		await page.locator('main a[href*="military-time-chart"]').first().click();
		await expect(page).toHaveURL(/military-time-chart/);
		await page.waitForTimeout(400);
		expect(errors).toEqual([]);
	});
});

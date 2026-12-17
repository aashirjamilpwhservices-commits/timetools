// Layout and quality checks for every key page at the six widths from the brief (Part 11).
// Each page/width: screenshot, horizontal overflow, console errors, missing alt text,
// unlabeled form fields, layout shift after load, broken internal links (once per page),
// and an axe-core accessibility scan (once per page, mobile width).
const { test, expect } = require('@playwright/test');
const { shot, benignConsoleError } = require('./helpers');
const AxeBuilder = require('@axe-core/playwright').default;

const WIDTHS = [360, 390, 768, 1024, 1280, 1440];

// Key pages: every Phase 1 page and post, plus the archive, search and 404 templates.
const PAGES = [
	{ name: 'home', path: '/' },
	{ name: 'military-time-chart', path: '/military-time-chart/' },
	{ name: 'what-is-a-timesheet', path: '/what-is-a-timesheet/' },
	{ name: 'timesheet-template', path: '/timesheet-template/' },
	{ name: 'time-to-decimal', path: '/time-to-decimal/' },
	{ name: 'hours-from-now', path: '/hours-from-now/' },
	{ name: 'hours-calculator', path: '/hours-calculator/' },
	{ name: 'blog-archive', path: '/blog/' },
	{ name: 'post-overtime', path: '/how-to-calculate-overtime-pay/' },
	{ name: 'post-lunch', path: '/lunch-break-rules/' },
	{ name: 'post-decimal', path: '/decimal-hours-explained/' },
	{ name: 'about-us', path: '/about-us/' },
	{ name: 'contact', path: '/contact/' },
	{ name: 'privacy-policy', path: '/privacy-policy/' },
	{ name: 'terms', path: '/terms/' },
	{ name: 'category-archive', path: '/category/overtime-pay-rules/' },
	{ name: 'tag-archive', path: '/tag/overtime/' },
	{ name: 'search', path: '/?s=overtime' },
	{ name: '404', path: '/this-page-does-not-exist/', status: 404 },
];

// Accumulated layout shift, measured in the page (PerformanceObserver, buffered).
async function measureCLS(page) {
	return page.evaluate(
		() =>
			new Promise((resolve) => {
				let cls = 0;
				new PerformanceObserver((list) => {
					for (const e of list.getEntries()) if (!e.hadRecentInput) cls += e.value;
				}).observe({ type: 'layout-shift', buffered: true });
				setTimeout(() => resolve(cls), 1000);
			}),
	);
}

for (const p of PAGES) {
	test.describe(p.name, () => {
		for (const width of WIDTHS) {
			test(`${width}px`, async ({ page }, testInfo) => {
				const errors = [];
				page.on('pageerror', (e) => { if (!benignConsoleError(e.message)) errors.push(e.message); });
				page.on('console', (m) => {
					if (m.type() !== 'error') return;
					// The 404 template's own document status is expected, not a page error.
					if (p.status === 404 && m.text().includes('status of 404') && m.location().url === page.url()) return;
					errors.push(`${m.text()} ${m.location().url || ''}`.trim());
				});

				await page.setViewportSize({ width, height: width < 768 ? 800 : 900 });
				const res = await page.goto(p.path, { waitUntil: 'networkidle' });
				expect(res.status(), 'HTTP status').toBe(p.status || 200);

				// A full-page screenshot does not scroll, so load lazy images first.
				await page.evaluate(() =>
					Promise.all(
						[...document.querySelectorAll('img[loading="lazy"]')].map((img) => {
							img.loading = 'eager';
							return img.complete ? null : new Promise((r) => { img.onload = img.onerror = r; });
						})
					)
				);

				await page.screenshot({
					path: shot(`${p.name}-${width}.png`),
					fullPage: true,
				});

				const overflow = await page.evaluate(
					() => document.documentElement.scrollWidth - document.documentElement.clientWidth,
				);
				expect(overflow, 'horizontal overflow (px)').toBeLessThanOrEqual(0);

				const noAlt = await page.$$eval('img:not([alt])', (els) => els.map((e) => e.src));
				expect(noAlt, 'images without alt attribute').toEqual([]);

				const unlabeled = await page.$$eval(
					'input:not([type=hidden]):not([type=submit]):not([type=button]), select, textarea',
					(els) =>
						els
							.filter((el) => {
								if (el.getAttribute('aria-label') || el.getAttribute('aria-labelledby')) return false;
								if (el.id && document.querySelector(`label[for="${CSS.escape(el.id)}"]`)) return false;
								return !el.closest('label');
							})
							.map((el) => el.outerHTML.slice(0, 120)),
				);
				expect(unlabeled, 'form fields without a label').toEqual([]);

				const cls = await measureCLS(page);
				testInfo.annotations.push({ type: 'CLS', description: cls.toFixed(4) });
				expect(cls, 'cumulative layout shift').toBeLessThan(0.1);

				expect(errors, 'console errors').toEqual([]);

				if (width === 360) {
					const axe = await new AxeBuilder({ page }).analyze();
					const serious = axe.violations
						.filter((v) => ['serious', 'critical'].includes(v.impact))
						.map((v) => `${v.id}: ${v.help} (${v.nodes.length})`);
					expect(serious, 'serious/critical accessibility violations').toEqual([]);
				}

				if (width === 1280) {
					const origin = new URL(page.url()).origin;
					const links = await page.$$eval('a[href]', (as) => as.map((a) => a.href));
					const internal = [...new Set(links)].filter(
						(h) => h.startsWith(origin) && !h.includes('/wp-admin') && !h.includes('#'),
					);
					const broken = [];
					for (const href of internal) {
						const r = await page.request.get(href, { maxRedirects: 5 });
						if (r.status() >= 400) broken.push(`${r.status()} ${href}`);
					}
					expect(broken, 'broken internal links').toEqual([]);
				}
			});
		}
	});
}

// Wide screens: pages with a table of contents use a sticky sidebar; others are centred.
test.describe('article layout on wide screens', () => {
	test('header stays on one row from 1024 to 1440', async ({ page }) => {
		for (const width of [1024, 1100, 1200, 1280, 1440]) {
			await page.setViewportSize({ width, height: 800 });
			await page.goto('/military-time-chart/');
			const h = await page.locator('.tt-header').evaluate((el) => el.offsetHeight);
			await expect(page.locator('.tt-header .tt-brand'), `${width}px`).toHaveCSS('white-space', 'nowrap');
			expect(h, `${width}px`).toBeLessThanOrEqual(80);
		}
	});

	test('sidebar TOC from 1024px, inline TOC below', async ({ page }) => {
		for (const url of ['/', '/military-time-chart/', '/what-is-a-timesheet/', '/how-to-calculate-overtime-pay/']) {
			await page.setViewportSize({ width: 1440, height: 900 });
			await page.goto(url);
			const aside = page.locator('.tt-toc-aside');
			await expect(aside, url).toBeVisible();
			await expect(page.locator('.tt-prose .tt-toc'), url).toBeHidden();
			// Content and sidebar together fill the page container.
			const [main, side, cont] = await Promise.all([
				page.locator('.tt-layout__main').boundingBox(),
				aside.boundingBox(),
				page.locator('.tt-layout').boundingBox(),
			]);
			expect(side.x, url).toBeGreaterThan(main.x + main.width);
			expect(cont.x + cont.width - (side.x + side.width), url).toBeLessThan(40);
			// Sticky while reading.
			await page.mouse.wheel(0, 2500);
			await expect.poll(async () => (await aside.boundingBox()).y, url).toBeLessThan(40);
			await page.setViewportSize({ width: 1024, height: 900 });
			await expect(aside, url).toBeVisible();
			await page.setViewportSize({ width: 1000, height: 900 });
			await expect(aside, url).toBeHidden();
			await expect(page.locator('.tt-prose .tt-toc'), url).toBeVisible();
		}
	});

	test('pages without a TOC are centred', async ({ page }) => {
		await page.setViewportSize({ width: 1440, height: 900 });
		await page.goto('/contact/');
		const box = await page.locator('.tt-layout__main').boundingBox();
		const left = box.x;
		const right = 1440 - (box.x + box.width);
		expect(Math.abs(left - right)).toBeLessThan(20);
	});
});

test('time card: clock-in and clock-out stay on one row beside the sidebar', async ({ page }) => {
	for (const width of [1024, 1100, 1280, 1440]) {
		await page.setViewportSize({ width, height: 900 });
		await page.goto('/');
		const tops = await page.locator('.tt-tc-day').first().locator('.tt-tc-cell').evaluateAll((els) => els.slice(0, 2).map((e) => Math.round(e.getBoundingClientRect().top)));
		expect(tops[0], `${width}px`).toBe(tops[1]);
	}
});

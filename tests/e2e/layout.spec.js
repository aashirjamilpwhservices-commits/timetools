// Layout and quality checks for every key page at the six widths from the brief (Part 11).
// Each page/width: screenshot, horizontal overflow, console errors, missing alt text,
// unlabeled form fields, layout shift after load, broken internal links (once per page),
// and an axe-core accessibility scan (once per page, mobile width).
const { test, expect } = require('@playwright/test');
const { shot } = require('./helpers');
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
				page.on('pageerror', (e) => errors.push(e.message));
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

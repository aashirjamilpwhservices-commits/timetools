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

// One centred column on every page: no table of contents, no sidebar. Text keeps a
// comfortable reading width; on tool pages the tool may be wider (from 1024px).
const TOOL_PAGES = ['/', '/military-time-chart/', '/timesheet-template/', '/time-to-decimal/', '/hours-from-now/', '/hours-calculator/', '/no-tax-on-overtime-calculator/', '/texas-paycheck-calculator/', '/florida-paycheck-calculator/', '/washington-paycheck-calculator/'];
const READING_PAGES = ['/what-is-a-timesheet/', '/how-to-calculate-overtime-pay/', '/about-us/', '/contact/'];

test.describe('article layout', () => {
	test('header stays on one row from 1024 to 1440', async ({ page }) => {
		for (const width of [1024, 1100, 1200, 1280, 1440]) {
			await page.setViewportSize({ width, height: 800 });
			await page.goto('/military-time-chart/');
			const h = await page.locator('.tt-header').evaluate((el) => el.offsetHeight);
			await expect(page.locator('.tt-header .tt-brand'), `${width}px`).toHaveCSS('white-space', 'nowrap');
			expect(h, `${width}px`).toBeLessThanOrEqual(80);
		}
	});

	test('no table of contents or sidebar; centred column at a reading width', async ({ page }) => {
		for (const url of [...TOOL_PAGES, ...READING_PAGES]) {
			await page.goto(url);
			for (const width of WIDTHS) {
				await page.setViewportSize({ width, height: 900 });
				await expect(page.locator('.tt-toc, .tt-toc-aside, .tt-layout__aside, .tt-layout--toc'), url).toHaveCount(0);
				const main = await page.locator('.tt-layout__main').boundingBox();
				// Centred: equal space left and right (no empty sidebar column).
				expect(Math.abs(main.x - (width - main.x - main.width)), `${url} ${width}px centred`).toBeLessThan(20);
				if (READING_PAGES.includes(url)) {
					// Reading pages: paragraphs never wider than 44rem (704px).
					const widest = await page.locator('.tt-prose > p').evaluateAll((ps) => Math.max(0, ...ps.map((p) => p.getBoundingClientRect().width)));
					expect(widest, `${url} ${width}px paragraph width`).toBeLessThanOrEqual(705);
				} else {
					// Tool pages (owner, 2026-12-22): edge to edge. The header, tool, More tools row,
					// text, tables, FAQ, author line and related tools share the same left and right
					// edges, and the column is never wider than 72rem.
					const edges = await page.locator('.tt-breadcrumbs, .tt-page-header, .tt-tool, .tt-more-tools, .tt-prose > p, .tt-prose > h2, .tt-prose > .wp-block-table, .tt-prose > .tt-faq, .tt-article-footer, .tt-tool-section').evaluateAll((els) => els.filter((e) => e.offsetParent).map((e) => { const r = e.getBoundingClientRect(); return [Math.round(r.left), Math.round(r.right), e.className]; }));
					for (const [l, r, c] of edges) {
						expect(Math.abs(l - edges[0][0]), `${url} ${width}px left edge of ${c}`).toBeLessThanOrEqual(1);
						expect(Math.abs(r - edges[0][1]), `${url} ${width}px right edge of ${c}`).toBeLessThanOrEqual(1);
					}
					expect(main.width, `${url} ${width}px column width`).toBeLessThanOrEqual(1153);
				}
			}
		}
	});

	test('tool pages: the tool comes right after the title and byline', async ({ page }) => {
		for (const url of TOOL_PAGES) {
			for (const [width, height] of [[360, 800], [390, 844], [1280, 800], [1440, 900]]) {
				await page.setViewportSize({ width, height });
				await page.goto(url);
				await expect(page.locator('h1'), url).toHaveCount(1);
				// Nothing between the page header (H1 + byline) and the tool.
				const between = await page.evaluate(() => {
					const header = document.querySelector('.tt-page-header');
					const tool = document.querySelector('.tt-prose .tt-tool');
					if (!header || !tool) return 'missing';
					const range = document.createRange();
					range.setStartAfter(header);
					range.setEndBefore(tool);
					return range.toString().trim();
				});
				expect(between, `${url} ${width}px text before the tool`).toBe('');
				const head = await page.locator('.tt-page-header').boundingBox();
				const tool = await page.locator('.tt-prose .tt-tool').first().boundingBox();
				expect(tool.y - (head.y + head.height), `${url} ${width}px gap`).toBeLessThan(64);
				// Above the fold: the tool's first input is on the first screen.
				const field = await page.locator('.tt-prose .tt-tool').first().locator('input:visible, select:visible, textarea:visible').first().boundingBox();
				expect(field.y + field.height, `${url} ${width}px first input`).toBeLessThanOrEqual(height);
			}
		}
	});
});

test('time card: clock-in and clock-out stay on one row on wide screens', async ({ page }) => {
	for (const width of [1024, 1100, 1280, 1440]) {
		await page.setViewportSize({ width, height: 900 });
		await page.goto('/');
		const tops = await page.locator('.tt-tc-day').first().locator('.tt-tc-cell').evaluateAll((els) => els.slice(0, 2).map((e) => Math.round(e.getBoundingClientRect().top)));
		expect(tops[0], `${width}px`).toBe(tops[1]);
	}
});

// Every internal link with a #fragment points at an ID that exists on the target page.
test('no broken internal anchor links', async ({ page, request }) => {
	const cache = new Map();
	const broken = [];
	for (const p of PAGES.filter((x) => !x.status)) {
		await page.goto(p.path);
		const hrefs = await page.$$eval('a[href*="#"]', (as) => [...new Set(as.map((a) => a.href))]);
		for (const href of hrefs) {
			const u = new URL(href);
			if (u.origin !== new URL(page.url()).origin || !u.hash || u.hash === '#') continue;
			const id = decodeURIComponent(u.hash.slice(1));
			const target = u.origin + u.pathname + u.search;
			if (!cache.has(target)) cache.set(target, await (await request.get(target)).text());
			if (!cache.get(target).includes(`id="${id}"`)) broken.push(`${p.path} → ${href}`);
		}
	}
	expect(broken).toEqual([]);
});

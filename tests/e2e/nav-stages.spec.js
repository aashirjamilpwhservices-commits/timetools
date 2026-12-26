// Navigation stages by number of published tools. Dev-only seeding (dev/mu-dev.php,
// ?tt_dev_seed=N) makes exactly N tools; afterwards the real tools are restored and the
// suite checks that nothing was left behind. Per stage: header, mobile menu, footer,
// /tools/ and group pages (status, robots, sitemap, llms.txt), breadcrumbs, ItemList,
// screenshots at 390 and 1280. Plus the /tools/ page (chips, hash, search, no JavaScript)
// and the tool search overlay at 25 tools.
const { test, expect } = require('@playwright/test');
const AxeBuilder = require('@axe-core/playwright').default;
const { shot, benignConsoleError } = require('./helpers');

test.describe.configure({ mode: 'serial' });

async function seed(request, n) {
	const res = await request.get(`/?tt_dev_seed=${n}`, { maxRedirects: 0 });
	expect(res.status()).toBe(302);
}

function watchErrors(page) {
	const errors = [];
	page.on('pageerror', (e) => { if (!benignConsoleError(e.message)) errors.push(e.message); });
	page.on('console', (m) => {
		if (m.type() !== 'error') return;
		if (m.text().includes('status of 404') || benignConsoleError(m.text())) return; // expected 404 documents
		errors.push(m.text());
	});
	return errors;
}

async function axeViolations(page, include) {
	const r = await new AxeBuilder({ page }).include(include).analyze();
	return r.violations.map((v) => `${v.id}: ${v.help} (${v.nodes.length})`);
}

async function crumbs(page, path) {
	await page.goto(path);
	return (await page.locator('.tt-breadcrumb a, .tt-breadcrumb span.last, .tt-breadcrumb .last').allTextContents()).map((t) => t.trim()).filter(Boolean);
}

test.afterAll(async ({ request }) => {
	await seed(request, 'clear');
});

const STAGES = [
	{ n: 1, mode: 'single' },
	{ n: 3, mode: 'menu' },
	{ n: 7, mode: 'menu' },
	{ n: 8, mode: 'link' },
	{ n: 13, mode: 'link', hub: true },
	{ n: 25, mode: 'link', hub: true, search: true },
];

for (const s of STAGES) {
	test(`${s.n} tool${s.n > 1 ? 's' : ''}: header, menu, footer, listings and SEO`, async ({ page, request }) => {
		await seed(request, s.n);
		const errors = watchErrors(page);

		// Desktop header.
		await page.setViewportSize({ width: 1280, height: 900 });
		await page.goto('/blog/');
		const items = page.locator('#tt-primary-nav > .tt-nav__list > li');
		const visibleTop = await items.evaluateAll((lis) => lis.filter((li) => li.offsetParent !== null).length);
		const searchIcon = page.locator('.tt-header__search');
		expect(visibleTop + (await searchIcon.isVisible() ? 1 : 0) + 1, 'max 5 top-level items').toBeLessThanOrEqual(5);
		if (s.mode === 'single') {
			await expect(page.locator('.tt-nav__menu-btn')).toHaveCount(0);
			await expect(items.first().locator('a')).toHaveAttribute('href', /\/$/);
			await expect(items.first()).toHaveText('Time Card Calculator');
		} else if (s.mode === 'menu') {
			await expect(page.locator('.tt-nav__menu-btn')).toHaveText('Tools');
			await expect(page.locator('#tt-tools-menu a')).toHaveCount(s.n);
		} else {
			await expect(page.locator('.tt-nav__menu-btn')).toHaveCount(0);
			const tools = page.locator('#tt-primary-nav > .tt-nav__list > li > a', { hasText: 'Tools' });
			await expect(tools).toHaveAttribute('href', /\/tools\/$/);
		}
		await expect(searchIcon).toHaveCount(s.search ? 1 : 0);
		if (s.mode === 'menu') await page.locator('.tt-nav__menu-btn').click();
		await page.waitForTimeout(250);
		await page.screenshot({ path: shot(`nav-stage-${s.n}-header-1280.png`), clip: { x: 0, y: 0, width: 1280, height: s.mode === 'menu' ? 420 : 120 } });

		// Mobile menu mirrors the header.
		await page.setViewportSize({ width: 390, height: 844 });
		await page.goto('/blog/');
		await page.locator('.tt-nav-toggle').click();
		await page.waitForTimeout(300);
		const rows = page.locator('#tt-primary-nav > .tt-nav__list > li');
		if (s.search) await expect(rows.first()).toHaveText('Search tools');
		else await expect(page.locator('.tt-nav__search')).toHaveCount(0);
		await page.screenshot({ path: shot(`nav-stage-${s.n}-drawer-390.png`) });
		await page.keyboard.press('Escape');

		// Footer: every tool while there are 1–7; from 8, Popular (max 8) + "All tools".
		const footerTools = page.locator('.tt-footer nav[aria-label="Tools"] a');
		if (s.n < 8) {
			await expect(footerTools).toHaveCount(s.n);
		} else {
			const count = await footerTools.count();
			expect(count).toBeLessThanOrEqual(9);
			await expect(footerTools.last()).toHaveText('All tools');
			await expect(footerTools.last()).toHaveAttribute('href', /\/tools\/$/);
		}

		// /tools/ and group pages.
		const archive = await request.get('/tools/');
		expect(archive.status(), '/tools/ status').toBe(s.n >= 8 ? 200 : 404);
		const hub = await request.get('/tools/work-hours/');
		expect(hub.status(), 'hub status').toBe(s.hub ? 200 : 404);
		const notLiveHub = await request.get('/tools/templates/');
		expect(notLiveHub.status()).toBe(404);
		if (s.n < 8) expect(await archive.text()).toContain('noindex');

		const toolSitemap = await (await request.get('/timetools_tool-sitemap.xml')).text();
		expect(toolSitemap.includes('/tools/</loc>'), 'tools page in sitemap').toBe(s.n >= 8);
		const index = await (await request.get('/sitemap_index.xml')).text();
		expect(index.includes('timetools_tool_group-sitemap.xml'), 'group sitemap').toBe(!!s.hub);
		const llms = await (await request.get('/llms.txt')).text();
		expect(llms.includes('/tools/)'), 'tools page in llms.txt').toBe(s.n >= 8);
		expect(llms.includes('/tools/work-hours/)'), 'hub in llms.txt').toBe(!!s.hub);

		// Breadcrumbs on a tool page (Hours Calculator is in Work Hours; 1 tool → none exists).
		if (s.n >= 2) {
			const path = s.n >= 3 ? '/military-time-chart/' : '/hours-calculator/';
			const trail = await crumbs(page, path);
			expect(trail[0]).toBe('Home');
			if (s.n >= 8) expect(trail).toContain('Tools');
			else expect(trail).not.toContain('Tools');
			// Military Time Chart is in Time Conversion: once that group reaches 9 tools (depends on
			// how many sample tools the seed adds), its hub joins the trail.
			const tcHub = s.n >= 8 && (await request.get('/tools/time-conversion/')).status() === 200;
			expect(trail.length).toBe(tcHub ? 4 : s.n >= 8 ? 3 : 2);
		}
		if (s.hub) {
			const trail = await crumbs(page, '/hours-calculator/');
			expect(trail.slice(0, 3)).toEqual(['Home', 'Tools', 'Work Hours']);
			const hubTrail = await crumbs(page, '/tools/work-hours/');
			expect(hubTrail).toEqual(['Home', 'Tools', 'Work Hours']);
		}

		// Listings: exactly one ItemList; the homepage shows "View all tools" once /tools/ is live.
		if (s.n >= 8) {
			await page.goto('/tools/');
			const json = await page.$$eval('script[type="application/ld+json"]', (els) => els.map((e) => e.textContent).join(' '));
			expect((json.match(/"@type":"ItemList"/g) || []).length).toBe(1);
			await page.goto('/');
			await expect(page.locator('.tt-tool-section a.tt-tool-section__more')).toHaveAttribute('href', /\/tools\/$/);
		}
		expect(errors).toEqual([]);
	});
}

test('/tools/ page: chips filter in place, hash only, search with live count, empty state', async ({ page, request }) => {
	await seed(request, 13);
	const errors = watchErrors(page);
	for (const width of [390, 768, 1280]) {
		await page.setViewportSize({ width, height: 900 });
		await page.goto('/tools/');
		await page.screenshot({ path: shot(`tools-page-${width}.png`), fullPage: true });
	}
	await expect(page.locator('h1')).toHaveCount(1);
	await expect(page.locator('[data-tool-card]')).toHaveCount(13);
	const chips = page.locator('[data-chip]');
	await expect(chips).toHaveCount(4);
	await expect(chips.first()).toHaveAttribute('aria-current', 'true');

	// Chip: filters with no reload and no jump; state only in the hash.
	await page.evaluate(() => (window.__noReload = true));
	const y = await page.evaluate(() => window.scrollY);
	await page.locator('[data-chip="time-conversion"]').click();
	expect(await page.evaluate(() => window.__noReload)).toBe(true);
	expect(await page.evaluate(() => window.scrollY)).toBe(y);
	await expect(page).toHaveURL(/\/tools\/#time-conversion$/);
	expect(new URL(page.url()).search).toBe('');
	await expect(page.locator('[data-tool-card]:visible')).toHaveCount(3);
	await expect(page.locator('[data-tools-group="work-hours"]')).toBeHidden();
	await expect(page.locator('[data-chip="time-conversion"]')).toHaveAttribute('aria-current', 'true');
	await expect(page.locator('[data-tools-count]')).toHaveText('3 tools');

	// A shared link with the hash opens filtered.
	await page.goto('/tools/#work-hours');
	await expect(page.locator('[data-tool-card]:visible')).toHaveCount(9);
	await page.locator('[data-chip="all"]').click();
	await expect(page.locator('[data-tool-card]:visible')).toHaveCount(13);
	expect(new URL(page.url()).hash).toBe('');

	// Search (12+ tools): instant, accessible live count, empty state.
	const search = page.locator('[data-tools-search]');
	await expect(page.locator('[data-tools-count]')).toHaveAttribute('role', 'status');
	await search.fill('decimal');
	await expect(page.locator('[data-tool-card]:visible')).toHaveCount(1);
	await expect(page.locator('[data-tools-count]')).toHaveText('1 tool');
	await search.fill('zzzz');
	await expect(page.locator('[data-tools-empty]')).toBeVisible();
	await page.screenshot({ path: shot('tools-page-empty-1280.png') });
	await page.locator('[data-tools-reset]').click();
	await expect(page.locator('[data-tool-card]:visible')).toHaveCount(13);
	expect(await axeViolations(page, '.tt-main')).toEqual([]);

	// Cards: whole card is one link, equal heights in a row.
	const card = page.locator('[data-tool-card]').first();
	await expect(card.locator('a')).toHaveCount(1);
	const heights = await page.locator('[data-tools-group="work-hours"] [data-tool-card]').evaluateAll((els) => els.slice(0, 4).map((e) => e.offsetHeight));
	expect(new Set(heights).size).toBe(1);
	await card.click({ position: { x: 20, y: 60 } });
	await expect(page).not.toHaveURL(/\/tools\/$/);
	expect(errors).toEqual([]);
});

test('/tools/ page grid: 1 / 2 / 3 / 4 columns', async ({ page, request }) => {
	await seed(request, 13);
	for (const [width, cols] of [[390, 1], [768, 2], [1024, 3], [1440, 4]]) {
		await page.setViewportSize({ width, height: 900 });
		await page.goto('/tools/');
		const n = await page.locator('[data-tools-group="work-hours"] .tt-tool-grid').evaluate((g) => getComputedStyle(g).gridTemplateColumns.split(' ').length);
		expect(n, `${width}px`).toBe(cols);
	}
});

test('/tools/ without JavaScript: chips are links to group sections; every card is there', async ({ browser, baseURL, request }) => {
	await seed(request, 13);
	const context = await browser.newContext({ baseURL, javaScriptEnabled: false, viewport: { width: 1280, height: 900 } });
	const page = await context.newPage();
	await page.goto('/tools/');
	await expect(page.locator('[data-tool-card]')).toHaveCount(13);
	await page.locator('[data-chip="templates"]').click();
	await expect(page).toHaveURL(/#templates$/);
	await expect(page.locator('#templates h2')).toBeInViewport();
	await context.close();
});

test('group page: intro, cards, breadcrumbs; editable SEO title', async ({ page, request }) => {
	await seed(request, 13);
	await page.setViewportSize({ width: 1280, height: 900 });
	await page.goto('/tools/work-hours/');
	await expect(page.locator('h1')).toHaveText('Work Hours');
	await expect(page.locator('.tt-page-header__lead')).not.toBeEmpty();
	await expect(page.locator('[data-tool-card]')).toHaveCount(9);
	await expect(page).toHaveTitle(/^Work Hours/);
	await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', /^index/);
	await page.screenshot({ path: shot('tools-hub-1280.png'), fullPage: true });
});

test('25 tools: search overlay opens, filters, navigates by keyboard and closes cleanly', async ({ page, request }) => {
	await seed(request, 25);
	const errors = watchErrors(page);
	await page.setViewportSize({ width: 1280, height: 900 });
	await page.goto('/blog/');
	await page.evaluate(() => window.scrollTo({ top: 400, behavior: 'instant' }));
	const opener = page.locator('.tt-header__search');
	await opener.evaluate((el) => el.click());
	const dialog = page.locator('#tt-tool-search');
	await expect(dialog).toBeVisible();
	await expect(page.locator('[data-search-input]')).toBeFocused();
	await expect(page.locator('body')).toHaveClass(/tt-scroll-locked/);
	await expect(dialog.locator('li:visible')).toHaveCount(25);
	await page.keyboard.type('military');
	await expect(dialog.locator('li:visible')).toHaveCount(1);
	await expect(page.locator('[data-search-count]')).toHaveText('1 tool found');
	await page.screenshot({ path: shot('nav-search-1280.png') });
	expect(await axeViolations(page, '#tt-tool-search')).toEqual([]);
	await page.keyboard.press('ArrowDown');
	await expect(dialog.locator('li:visible a')).toBeFocused();
	await page.keyboard.press('ArrowUp');
	await expect(page.locator('[data-search-input]')).toBeFocused();

	// Empty state links to /tools/.
	await page.locator('[data-search-input]').fill('qqqq');
	await expect(page.locator('[data-search-empty]')).toBeVisible();
	await expect(page.locator('[data-search-empty] a')).toHaveAttribute('href', /\/tools\/$/);

	// Escape closes; focus returns; scroll restored.
	await page.keyboard.press('Escape');
	await expect(dialog).toBeHidden();
	await expect(opener).toBeFocused();
	await expect(page.locator('body')).not.toHaveClass(/tt-scroll-locked/);
	expect(await page.evaluate(() => window.scrollY)).toBe(400);

	// Close button and backdrop close it too; Enter goes to the first result.
	await opener.click();
	await page.locator('[data-search-close]').click();
	await expect(dialog).toBeHidden();
	await opener.click();
	await page.mouse.click(10, 880);
	await expect(dialog).toBeHidden();
	await opener.click();
	await page.keyboard.type('decimal');
	await page.keyboard.press('Enter');
	await expect(page).toHaveURL(/\/time-to-decimal\/$/);

	// Phone: from the drawer's first row.
	await page.setViewportSize({ width: 390, height: 844 });
	await page.goto('/blog/');
	await page.locator('.tt-nav-toggle').click();
	await page.locator('.tt-nav__search').click();
	await expect(dialog).toBeVisible();
	await expect(page.locator('#tt-primary-nav')).toBeHidden();
	await page.screenshot({ path: shot('nav-search-390.png') });
	await page.keyboard.press('Escape');
	await expect(page.locator('.tt-nav-toggle')).toBeFocused();
	expect(errors).toEqual([]);
});

test('after the stage tests the real tools are back exactly', async ({ page, request }) => {
	await seed(request, 'clear');
	await page.setViewportSize({ width: 1280, height: 900 });
	await page.goto('/blog/');
	// The real site has 10 tools: "Tools" links to /tools/, which lists every real tool.
	await expect(page.locator('#tt-primary-nav > .tt-nav__list > li > a', { hasText: 'Tools' })).toHaveAttribute('href', /\/tools\/$/);
	const archive = await (await request.get('/tools/')).text();
	expect(archive).not.toContain('Sample Tool');
	for (const slug of ['texas-paycheck-calculator', 'florida-paycheck-calculator', 'washington-paycheck-calculator', 'no-tax-on-overtime-calculator']) expect(archive, slug).toContain(`/${slug}/"`);
	expect((await request.get('/sample-tool-01/')).status()).toBe(404);
	for (const path of ['/military-time-chart/', '/hours-calculator/', '/time-to-decimal/', '/hours-from-now/', '/timesheet-template/']) {
		expect((await request.get(path)).status(), path).toBe(200);
	}
});

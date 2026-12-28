// Shared tool-page template and site-wide links (owner fixes, December 2026): H1 → one intro
// sentence → trust badges → tool → "More tools" row; author and full last-updated date
// after the content; every tool on the homepage; every guide in the footer; no tool H2
// that repeats the H1; thin category/tag archives noindex and out of the sitemap.
const { test, expect } = require('@playwright/test');

const PAYCHECK = ['/texas-paycheck-calculator/', '/florida-paycheck-calculator/', '/washington-paycheck-calculator/'];
const TOOL_PAGES = ['/', '/military-time-chart/', '/timesheet-template/', '/time-to-decimal/', '/hours-from-now/', '/hours-calculator/', '/no-tax-on-overtime-calculator/', '/texas-paycheck-calculator/', '/florida-paycheck-calculator/', '/washington-paycheck-calculator/'];

test('tool pages: intro sentence, badges, tool, More tools row, full date at the end', async ({ page }) => {
	for (const url of TOOL_PAGES) {
		await page.goto(url);
		const header = page.locator('.tt-page-header');
		await expect(header.locator('.tt-page-header__lead'), url).toHaveCount(1);
		const lead = (await header.locator('.tt-page-header__lead').textContent()).trim();
		// One sentence everywhere (the paycheck pages' worked example sits below the tool, 2026-12-28).
		// The paycheck pages' badges sit in one line under the tool heading instead.
		const paycheck = PAYCHECK.includes(url);
		// Owner brief (Dec 28): the No Tax intro is two sentences (the deduction, then the W-2 box 12 rule).
		const sentences = url.includes('no-tax-on-overtime') ? 2 : 1;
		expect(lead.split(/[.!?](\s|$)/).filter((x) => x && x.trim()).length, `${url} sentences`).toBe(sentences);
		if (paycheck) {
			await expect(header.locator('.tt-badges'), url).toHaveCount(0);
			await expect(page.locator('.tt-pc__trust'), url).toHaveText('Free · No sign-up · Entries stay in your browser');
		} else {
			await expect(header.locator('.tt-badges li'), url).toHaveText(['Free', 'No sign-up', 'Entries stay in your browser']);
		}
		await expect(header.locator('.tt-byline'), url).toHaveCount(0);
		// The tool's H2 never repeats the H1.
		const h1 = (await page.locator('h1').textContent()).trim().toLowerCase();
		const h2 = (await page.locator('.tt-tool__title').first().textContent()).trim().toLowerCase();
		expect(h2, url).not.toBe(h1);
		// Links to the other tools right below the tool.
		const row = page.locator('.tt-tool + .tt-more-tools');
		await expect(row, url).toHaveCount(1);
		expect(await row.locator('a').count(), url).toBeGreaterThanOrEqual(5);
		// Author and full last-updated date after the content.
		const byline = page.locator('.tt-article-footer .tt-byline');
		await expect(byline, url).toContainText(/Last updated [A-Z][a-z]+ \d{1,2}, \d{4}/);
	}
});

test('homepage lists the popular tools and all tools; guides keep the byline at the top', async ({ page }) => {
	await page.goto('/');
	await expect(page.locator('#tt-popular-title')).toHaveText('Popular tools');
	await expect(page.locator('.tt-tool-section .tt-tool-card, .tt-tool-section [class*="tool-card"]').first()).toBeVisible();
	const links = await page.locator('.tt-tool-section a[href]').evaluateAll((as) => [...new Set(as.map((a) => new URL(a.href).pathname))]);
	// 10 tools: the homepage lists the Popular ones (max 8) and links to all tools (docs/navigation.md).
	expect(links).toContain('/tools/');
	for (const p of ['/military-time-chart/', '/timesheet-template/', '/time-to-decimal/', '/no-tax-on-overtime-calculator/', '/texas-paycheck-calculator/', '/florida-paycheck-calculator/', '/washington-paycheck-calculator/']) expect(links, p).toContain(p);
	await page.goto('/how-to-calculate-overtime-pay/');
	await expect(page.locator('.tt-page-header .tt-byline')).toContainText(/Last updated [A-Z][a-z]+ \d{1,2}, \d{4}/);
});

test('footer lists every guide, every tool and All tools on every page', async ({ page }) => {
	for (const url of ['/', '/about-us/']) {
		await page.goto(url);
		const guides = await page.locator('.tt-footer nav[aria-label="Guides"] a').evaluateAll((as) => as.map((a) => new URL(a.href).pathname));
		for (const p of ['/what-is-a-timesheet/', '/how-to-calculate-overtime-pay/', '/lunch-break-rules/', '/decimal-hours-explained/', '/blog/']) expect(guides, `${url} ${p}`).toContain(p);
		for (const p of ['/how-to-read-a-pay-stub/', '/no-tax-on-overtime-explained/']) expect(guides, `${url} ${p}`).toContain(p);
		// Every published tool (10) + "All tools" (docs/navigation.md).
		const tools = page.locator('.tt-footer nav[aria-label="Tools"] a');
		await expect(tools.last(), url).toHaveText('All tools');
		expect(await tools.count(), url).toBe(11);
		for (const p of ['/about-us/', '/contact/', '/privacy-policy/', '/terms/']) {
			await expect(page.locator(`.tt-footer a[href$="${p}"]`).first(), `${url} ${p}`).toBeAttached();
		}
	}
});

test('About lists all ten tools', async ({ page }) => {
	await page.goto('/about-us/');
	for (const p of TOOL_PAGES) await expect(page.locator(`.tt-prose a[href$="${p === '/' ? new URL(page.url()).origin + '/' : p}"]`).first(), p).toBeAttached();
	await expect(page.locator('.tt-prose')).not.toContainText(/\b3 (free )?tools\b/i);
	await expect(page.locator('h2', { hasText: 'Corrections policy' })).toBeVisible();
});

test('thin category and tag archives: noindex, follow and not in the sitemap', async ({ request }) => {
	for (const p of ['/category/overtime-pay-rules/', '/tag/overtime/']) {
		const html = await (await request.get(p)).text();
		const robots = html.match(/<meta name="robots" content="([^"]*)"/)[1];
		expect(robots, p).toContain('noindex');
		expect(robots, p).toContain('follow');
	}
	const index = await (await request.get('/sitemap_index.xml')).text();
	expect(index).not.toContain('category-sitemap');
	expect(index).not.toContain('post_tag-sitemap');
});

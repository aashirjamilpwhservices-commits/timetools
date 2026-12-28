// Activation, deactivation and theme switching are safe: no fatal errors, no raw shortcodes,
// and every setting and piece of content is still there afterwards. Runs on the update test
// site (packages installed from release ZIPs), before the update tests.
const { test, expect } = require('@playwright/test');

test.describe.configure({ mode: 'serial' });

let page;
let before;
const PAGES = ['/', '/what-is-a-timesheet/', '/blog/', '/about-us/', '/contact/'];
// Tool entries belong to the plugin: with it off they are gone (404, no errors); back on, back.
const TOOLS = ['/military-time-chart/', '/timesheet-template/'];
const state = async () => (await page.request.get('/wp-admin/?tt_state=1')).json();

async function pagesRender({ tool }) {
	for (const path of [...PAGES, ...TOOLS]) {
		const res = await page.request.get(path);
		expect(res.status(), path).toBe(!tool && TOOLS.includes(path) ? 404 : 200);
		const html = await res.text();
		expect(html, `${path}: no raw shortcode`).not.toMatch(/\[timetools[_a-z-]*/);
		expect(html, `${path}: no PHP error`).not.toMatch(/Fatal error|critical error|Warning:/);
	}
	const home = await (await page.request.get('/')).text();
	if (tool) expect(home).toContain('timetools-time-card');
	{ const st = await state(); expect(st.fatal_errors, st.fatal_log).toBe(0); }
}

test.beforeAll(async ({ browser }) => {
	page = await browser.newPage();
	await page.goto('/wp-login.php');
	await page.fill('#user_login', 'admin');
	await page.fill('#user_pass', 'password');
	await page.click('#wp-submit');
	await page.waitForURL(/wp-admin/, { waitUntil: 'domcontentloaded' });
	before = await state();
});

test.afterAll(() => page.close());

test('deactivating the plugin leaves a working site without tool markup', async () => {
	await page.goto('/wp-admin/plugins.php');
	await page.goto(new URL(await page.locator('a[href*="action=deactivate&plugin=timetools-core"]').getAttribute('href'), page.url()).href);
	await expect(page.locator('#message, .notice-success').first()).toContainText('Plugin deactivated');
	await pagesRender({ tool: false });
	expect((await state()).plugin_active).toBe(false);
});

test('reactivating the plugin restores the tools with every setting kept', async () => {
	await page.goto('/wp-admin/plugins.php');
	await page.goto(new URL(await page.locator('a[href*="action=activate&plugin=timetools-core"]').getAttribute('href'), page.url()).href);
	await expect(page.locator('#message, .notice-success').first()).toContainText('Plugin activated');
	await pagesRender({ tool: true });
	const s = await state();
	expect(s.plugin_active).toBe(true);
	expect(s.settings).toEqual(before.settings);
	// The tool keeps its own URL redirecting to the homepage (front tool).
	const res = await page.request.get('/tools/time-card-calculator/', { maxRedirects: 0 });
	expect([301, 302]).toContain(res.status());
});

test('switching to a default theme keeps the tools working; switching back restores the site', async () => {
	await page.goto('/wp-admin/themes.php');
	const other = page.locator('.theme:not(.active)').first();
	const slug = await other.getAttribute('data-slug');
	expect(slug).toBeTruthy();
	await page.goto('/wp-admin/themes.php');
	await page.goto(await page.locator(`.theme[data-slug="${slug}"] a.activate`).getAttribute('href'));
	await page.goto('/wp-admin/themes.php');
	await expect(page.locator('.theme.active')).toHaveAttribute('data-slug', slug);
	for (const path of ['/', '/military-time-chart/', '/timesheet-template/']) {
		const res = await page.request.get(path);
		expect(res.status(), `${slug} ${path}`).toBe(200);
		expect(await res.text()).not.toMatch(/Fatal error|critical error/);
	}
	expect(await (await page.request.get('/')).text()).toContain('timetools-time-card');

	await page.goto('/wp-admin/themes.php');
	await page.goto(await page.locator('.theme[data-slug="timetools-theme"] a.activate').getAttribute('href'));
	await page.goto('/wp-admin/themes.php');
	await expect(page.locator('.theme.active')).toHaveAttribute('data-slug', 'timetools-theme');
	await pagesRender({ tool: true });
	expect((await state()).settings).toEqual(before.settings);
});

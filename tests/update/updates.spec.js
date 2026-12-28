// GitHub release detection and WordPress Dashboard updates, end to end with the real
// WordPress upgrader. GitHub is mocked by dev/mu-github-mock.php; packages are real release
// ZIPs built from this checkout (bin/update-test-site.sh). Runs in order on one site.
const { test, expect } = require('@playwright/test');

test.describe.configure({ mode: 'serial' });

/** @type {import('@playwright/test').Page} */
let page;
let before;
let next;

const state = async () => {
	const res = await page.request.get('/wp-admin/?tt_state=1');
	return res.json();
};
const scenario = (name) => page.goto(`/wp-admin/?tt_github_scenario=${name}`);
const updatesScreen = async () => {
	await page.goto('/wp-admin/update-core.php?force-check=1');
	return page.locator('.wrap');
};
const frontWorks = async () => {
	for (const path of ['/', '/military-time-chart/', '/blog/', '/what-is-a-timesheet/']) {
		const res = await page.request.get(path);
		expect(res.status(), path).toBe(200);
	}
	const home = await (await page.request.get('/')).text();
	expect(home).toContain('timetools-time-card');
};

test.beforeAll(async ({ browser }) => {
	page = await browser.newPage();
	page.on('dialog', (d) => d.accept());
	await page.goto('/wp-login.php');
	await page.fill('#user_login', 'admin');
	await page.fill('#user_pass', 'password');
	await page.click('#wp-submit');
	await page.waitForURL(/wp-admin/, { waitUntil: 'domcontentloaded' });
	before = await state();
	next = JSON.parse(await (await page.request.get('/wp-content/timetools-update-test/next/versions.json')).text());
	expect(before.plugin_version).not.toBe(next.plugin);
});

test.afterAll(() => page.close());

for (const [name, message] of [
	['network', 'Could not reach GitHub'],
	['ratelimit', 'hourly limit'],
	['notfound', 'repository was not found'],
	['badjson', 'unreadable response'],
]) {
	test(`GitHub problem "${name}": no update offered, plain notice, site keeps working`, async () => {
		await scenario(name);
		const wrap = await updatesScreen();
		await expect(wrap).toContainText(message);
		await expect(wrap).not.toContainText('Update to');
		await page.goto('/wp-admin/plugins.php');
		await expect(page.locator('.notice-warning').filter({ hasText: 'ClockMyPay Core' })).toContainText(message);
		await page.goto('/wp-admin/themes.php');
		await expect(page.locator('.notice-warning').filter({ hasText: 'ClockMyPay Theme' })).toContainText(message);
		await frontWorks();
		// The notice never shows GitHub internals or credentials.
		await expect(page.locator('body')).not.toContainText(/token\s*[:=]|Bearer|cURL error/i);
	});
}

test('no releases yet: nothing offered, no notice', async () => {
	await scenario('none');
	const wrap = await updatesScreen();
	await expect(wrap).not.toContainText('ClockMyPay');
});

test('new releases are detected for each package, ignoring drafts, prereleases and other tags', async () => {
	await scenario('ok');
	const wrap = await updatesScreen();
	const pluginRow = page.locator('#update-plugins-table tr').filter({ hasText: 'ClockMyPay Core' });
	const themeRow = page.locator('#update-themes-table tr').filter({ hasText: 'ClockMyPay Theme' });
	await expect(pluginRow).toContainText(`You have version ${before.plugin_version} installed. Update to ${next.plugin}.`);
	await expect(themeRow).toContainText(`You have version ${before.theme_version} installed. Update to ${next.theme}.`);
	await expect(wrap).not.toContainText(/9\.0\.0|8\.0\.0|7\.0\.0/);

	// Beside the plugin, with the changelog in the native details window.
	await page.goto('/wp-admin/plugins.php');
	const notice = page.locator('tr.plugin-update-tr').filter({ hasText: 'ClockMyPay Core' });
	await expect(notice).toContainText(`There is a new version of ClockMyPay Core available.`);
	await expect(notice.locator('a.open-plugin-details-modal')).toHaveText(`View version ${next.plugin} details`);
	await notice.locator('a.open-plugin-details-modal').click();
	const details = page.frameLocator('#TB_iframeContent');
	await expect(details.locator('#section-changelog')).toContainText('Update test build.');

	// Beside the theme.
	const notes = await page.request.get('/wp-admin/admin-ajax.php?action=timetools_release_notes_timetools-theme');
	expect(notes.status()).toBe(200);
	const html = await notes.text();
	expect(html).toContain(`ClockMyPay Theme ${next.theme}`);
	expect(html).toContain('Update test build.');
	expect(html).not.toContain('timetools: requires');
});

async function runUpdate(kind, label) {
	await page.goto('/wp-admin/update-core.php');
	const table = page.locator(`#update-${kind}s-table`);
	await table.locator('tr').filter({ hasText: label }).locator('input[type="checkbox"]').check();
	await page.locator(`form[name="upgrade-${kind}s"]`).first().locator(`input[type="submit"], button[type="submit"]`).first().click();
	const frame = page.frameLocator('iframe[title="Update progress"]');
	await expect(frame.locator('body')).toContainText(/All updates have been completed|failed|not valid/i, { timeout: 120_000 });
	return (await frame.locator('body').textContent()).replace(/\s+/g, ' ');
}

test('an invalid package is refused before anything is replaced', async () => {
	await scenario('invalid');
	await updatesScreen();
	const out = await runUpdate('plugin', 'ClockMyPay Core');
	expect(out).toContain('The update package for ClockMyPay Core is not valid, so nothing was changed.');
	const s = await state();
	expect(s.plugin_version).toBe(before.plugin_version);
	expect(s.plugin_active).toBe(true);
	expect(s.plugin_dirs).toEqual(['timetools-core']);
	await frontWorks();
});

test('plugin updates on its own; a wrongly named package folder is corrected', async () => {
	await scenario('renamed');
	await updatesScreen();
	const out = await runUpdate('plugin', 'ClockMyPay Core');
	expect(out).toContain('All updates have been completed');
	const s = await state();
	expect(s.plugin_version).toBe(next.plugin);
	expect(s.plugin_active).toBe(true);
	expect(s.plugin_dirs).toEqual(['timetools-core']);
	expect(s.theme_version).toBe(before.theme_version); // Theme untouched.
	expect(s.settings).toEqual(before.settings);
	await frontWorks();
});

test('theme updates on its own; settings and content are kept', async () => {
	await scenario('ok');
	await updatesScreen();
	const out = await runUpdate('theme', 'ClockMyPay Theme');
	expect(out).toContain('All updates have been completed');
	const s = await state();
	expect(s.theme_version).toBe(next.theme);
	expect(s.theme_active).toBe('timetools-theme');
	expect(s.theme_dirs).toEqual(['timetools-theme']);
	expect(s.plugin_version).toBe(next.plugin);
	expect(s.settings).toEqual(before.settings);
	expect(s.fatal_errors, s.fatal_log).toBe(0);
	await frontWorks();
});

test('after updating, nothing more is offered and the versions are shown', async () => {
	const wrap = await updatesScreen();
	await expect(wrap).not.toContainText('ClockMyPay');
	await page.goto('/wp-admin/plugins.php');
	await expect(page.locator('tr[data-slug="timetools-core"]')).toContainText(`Version ${next.plugin}`);
	await page.goto('/wp-admin/themes.php');
	await expect(page.locator('.theme.active')).toContainText('ClockMyPay Theme');
});

// Part 2: when a plugin update ships a tool the site does not have yet, its entry is created
// automatically as a DRAFT (never published, never overwriting anything), and the admin
// sees a notice with an edit link. Tool pages the owner never edited get the new content;
// edited ones are left alone and listed in a one-time notice. Dev-only simulation: dev/mu-dev.php ?tt_dev_upgrade=…
const { test, expect } = require('@playwright/test');

test.describe.configure({ mode: 'serial' });

test.afterAll(async ({ request }) => {
	const r = await request.get('/?tt_dev_upgrade=restore');
	expect((await r.json()).restored).toBe(true);
	expect((await request.get('/hours-from-now/')).status()).toBe(200);
});

test('an update creates the missing tool as a draft and keeps owner edits', async ({ page, request }) => {
	const res = await (await request.get('/?tt_dev_upgrade=run')).json();
	expect(res.new_status).toBe('draft');
	expect(res.new_tool_key).toBe('hours-from-now');
	expect(res.new_group).toEqual(['time-conversion']);
	expect(res.drafts).toContain(res.new_id);
	expect(res.military).toBe('Military Time Chart (owner edit)'); // not overwritten
	expect(res.ntot_status).toBe('publish'); // publishOnUpdate: the owner asked for it to go live
	expect(res.tool_count).toBe(6); // the draft is not published

	// Visitors never see the draft, and navigation leaves it out.
	expect((await request.get('/hours-from-now/')).status()).toBe(404);
	await page.setViewportSize({ width: 1280, height: 900 });
	await page.goto('/blog/');
	await expect(page.locator('#tt-tools-menu a')).toHaveCount(6);
	await expect(page.locator('#tt-tools-menu a[href$="/hours-from-now/"]')).toHaveCount(0);

	// Running the upgrade again creates nothing new.
	const again = await (await request.get('/?tt_dev_upgrade=rerun')).json();
	expect(again.copies).toBe(1);

	// The admin sees a notice linking to the draft.
	await page.goto('/wp-login.php');
	if (await page.locator('#user_login').isVisible()) {
		await page.fill('#user_login', 'admin');
		await page.fill('#user_pass', 'password');
		await page.click('#wp-submit');
		await page.waitForURL(/wp-admin/);
	}
	await page.goto('/wp-admin/');
	const notice = page.locator('.notice', { hasText: 'New tools are ready for review' });
	await expect(notice).toBeVisible();
	await expect(notice.locator('a')).toHaveAttribute('href', new RegExp(`post=${res.new_id}&action=edit`));
});

test('an update refreshes tool pages nobody edited and keeps edited ones, with a notice', async ({ page, request }) => {
	// Log in first: the login redirect opens the dashboard, which would show the one-time notice.
	await page.goto('/wp-login.php');
	if (await page.locator('#user_login').isVisible()) {
		await page.fill('#user_login', 'admin');
		await page.fill('#user_pass', 'password');
		await page.click('#wp-submit');
		await page.waitForURL(/wp-admin/);
	}
	const res = await (await request.get('/?tt_dev_upgrade=refresh')).json();
	expect(res.refreshed, 'unedited v1.0.0 tool page refreshed').toBe(true);
	expect(res.kept, 'owner-edited tool page kept').toBe(true);
	expect(res.edited).toEqual([res.owner_id]);
	await page.goto('/wp-admin/');
	const notice = page.locator('.notice', { hasText: 'Some pages were not updated' });
	await expect(notice).toBeVisible();
	await expect(notice.locator('a').first()).toHaveAttribute('href', new RegExp(`post=${res.owner_id}&action=edit`));
	await expect(notice.locator('a', { hasText: 'Launch content' })).toHaveAttribute('href', /tools\.php\?page=timetools-launch-content/);
	// Shown once.
	await page.goto('/wp-admin/');
	await expect(page.locator('.notice', { hasText: 'Some pages were not updated' })).toHaveCount(0);

	// The owner can choose to update the edited page under Tools → Launch content.
	await page.goto('/wp-admin/tools.php?page=timetools-launch-content');
	const row = page.locator('tr', { has: page.locator('code', { hasText: '/hours-calculator/' }) });
	await expect(row).toContainText('Newer version available');
	await expect(page.locator('tr', { has: page.locator('code', { hasText: '/privacy-policy/' }) }).locator('input[type="checkbox"]')).toHaveCount(0);
	await row.locator('input[type="checkbox"]').check();
	await page.getByRole('button', { name: 'Update selected pages' }).click();
	await expect(page.locator('.notice-success')).toContainText('Updated /hours-calculator/ to the latest version');
	await expect(page.locator('tr', { has: page.locator('code', { hasText: '/hours-calculator/' }) })).toContainText('Up to date');
	expect(await (await request.get('/hours-calculator/')).text()).not.toContain('Owner note.');
});

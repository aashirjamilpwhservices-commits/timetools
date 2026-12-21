// Phase 1 pages: contact form spam protection (real message arrives, junk is blocked),
// military time converter, printable timesheet template, content structure.
const { test, expect } = require('@playwright/test');
const { shot } = require('./helpers');
const fs = require('fs');
const path = require('path');

const MAIL_LOG = path.join(__dirname, '../../dev/mail-log.jsonl');
const mails = () => (fs.existsSync(MAIL_LOG) ? fs.readFileSync(MAIL_LOG, 'utf8').trim().split('\n').filter(Boolean).map(JSON.parse) : []);
const fakeIp = () => `10.${Math.floor(Math.random() * 250)}.${Math.floor(Math.random() * 250)}.${Math.floor(Math.random() * 250) + 1}`;

async function fillContact(page, message) {
	await page.fill('#tt-contact-name', 'Test Visitor');
	await page.fill('#tt-contact-email', 'visitor@example.com');
	await page.fill('#tt-contact-message', message);
}

test.describe('contact form', () => {
	test.use({ extraHTTPHeaders: { 'X-TT-Test-IP': fakeIp() } });

	test('a real message arrives', async ({ page }) => {
		const marker = `real-${Date.now()}`;
		await page.goto('/contact/');
		await fillContact(page, `Hello, this is a genuine test message ${marker}.`);
		await page.waitForTimeout(3500); // humans take longer than the 3-second time trap
		await page.click('.tt-contact__form button[type="submit"]');
		await expect(page).toHaveURL(/contact=sent/);
		await expect(page.locator('[data-contact-status]')).toContainText('has been sent');
		expect(mails().some((m) => m.message.includes(marker))).toBe(true);
	});

	test('honeypot and too-fast submissions are blocked', async ({ page }) => {
		const hp = `honeypot-${Date.now()}`;
		await page.goto('/contact/');
		await fillContact(page, `Spam via honeypot ${hp}`);
		await page.evaluate(() => (document.getElementById('tt-contact-website').value = 'http://spam.example'));
		await page.waitForTimeout(3500);
		await page.click('.tt-contact__form button[type="submit"]');
		await expect(page).toHaveURL(/contact=sent/); // bots see "sent" and learn nothing
		expect(mails().some((m) => m.message.includes(hp))).toBe(false);

		const fast = `fast-${Date.now()}`;
		await page.goto('/contact/');
		await fillContact(page, `Spam sent instantly ${fast}`);
		await page.click('.tt-contact__form button[type="submit"]');
		expect(mails().some((m) => m.message.includes(fast))).toBe(false);
	});

	test('rate limit stops a fourth message within the hour', async ({ browser, baseURL }) => {
		const context = await browser.newContext({ baseURL, colorScheme: test.info().project.use.colorScheme, extraHTTPHeaders: { 'X-TT-Test-IP': fakeIp() } });
		const page = await context.newPage();
		for (let i = 0; i < 4; i++) {
			await page.goto('/contact/');
			await fillContact(page, `Rate limit test message number ${i + 1}.`);
			await page.waitForTimeout(3200);
			await page.click('.tt-contact__form button[type="submit"]');
			await expect(page).toHaveURL(i < 3 ? /contact=sent/ : /contact=limit/);
		}
		await context.close();
	});

	test('invalid input is rejected with a message', async ({ page }) => {
		await page.goto('/contact/');
		await page.fill('#tt-contact-name', 'Test Visitor');
		await page.fill('#tt-contact-email', 'visitor@example.com');
		await page.evaluate(() => {
			const m = document.getElementById('tt-contact-message');
			m.removeAttribute('minlength');
			m.value = 'short';
		});
		await page.waitForTimeout(3200);
		await page.click('.tt-contact__form button[type="submit"]');
		await expect(page).toHaveURL(/contact=invalid/);
		await expect(page.locator('[data-contact-status]')).toContainText('valid email');
	});
});

test('military time converter works both ways', async ({ page }) => {
	await page.goto('/military-time-chart/');
	await page.fill('#tt-mt-std', '7:30');
	await page.selectOption('#tt-mt-std-mer', 'pm');
	await expect(page.locator('#tt-mt-std-out [data-value]')).toHaveText('1930');
	await expect(page.locator('#tt-mt-std-out [data-said]')).toContainText('nineteen thirty');
	await page.fill('#tt-mt-mil', '0005');
	await expect(page.locator('#tt-mt-mil-out [data-value]')).toHaveText('12:05 AM');
	await page.fill('#tt-mt-mil', '2575');
	await expect(page.locator('#tt-mt-mil')).toHaveAttribute('aria-invalid', 'true');
	await expect(page.locator('.tt-mt-chart tbody tr')).toHaveCount(24);
});

test('timesheet template switches weekly/biweekly, fills dates, prints only the sheet', async ({ page }) => {
	await page.goto('/timesheet-template/');
	const sheet = page.locator('[data-sheet]');
	await expect(sheet.locator('tbody tr[data-row]:visible')).toHaveCount(7);
	await page.selectOption('#tt-ts-weeks', '2');
	await expect(sheet.locator('tbody tr[data-row]:visible')).toHaveCount(14);
	await page.fill('#tt-ts-start', '2026-12-14');
	await expect(sheet.locator('tr[data-row="0"] [data-weekday]')).toHaveText('Monday');
	await expect(sheet.locator('[data-period]')).toHaveText('12/14/2026 – 12/27/2026');
	await page.emulateMedia({ media: 'print' });
	await expect(page.locator('.tt-ts-controls')).toBeHidden();
	await expect(page.locator('.tt-header')).toBeHidden();
	await page.screenshot({ path: shot('timesheet-template-print.png'), fullPage: true });
});

test('every content page has one H1, no TOC, one FAQ section matching the FAQ schema', async ({ page }) => {
	for (const url of ['/', '/military-time-chart/', '/what-is-a-timesheet/', '/timesheet-template/', '/how-to-calculate-overtime-pay/', '/lunch-break-rules/', '/decimal-hours-explained/', '/time-to-decimal/', '/hours-from-now/', '/hours-calculator/']) {
		await page.goto(url);
		await expect(page.locator('h1'), url).toHaveCount(1);
		await expect(page.locator('.tt-toc'), url).toHaveCount(0);
		const visible = await page.locator('.tt-faq__item .tt-faq__question').allTextContents();
		expect(visible.length, url).toBeGreaterThanOrEqual(5);
		const schema = await page.evaluate(() => {
			const all = [...document.querySelectorAll('script[type="application/ld+json"]')].flatMap((s) => {
				const j = JSON.parse(s.textContent);
				return j['@graph'] || [j];
			});
			const faqs = all.filter((n) => [].concat(n['@type']).includes('FAQPage'));
			return { count: faqs.length, questions: faqs.flatMap((f) => f.mainEntity.map((q) => q.name)) };
		});
		expect(schema.count, url).toBe(1);
		expect(schema.questions.map((q) => q.trim()), url).toEqual(visible.map((q) => q.trim()));
	}
});

test('time to decimal converts both ways', async ({ page }) => {
	await page.goto('/time-to-decimal/');
	await page.fill('#tt-td-hm', '7:45');
	await expect(page.locator('#tt-td-hm-out [data-value]')).toHaveText('7.75');
	await page.selectOption('#tt-td-places', '3');
	await page.fill('#tt-td-hm', '0:20');
	await expect(page.locator('#tt-td-hm-out [data-value]')).toHaveText('0.333');
	await page.fill('#tt-td-hm', '7:75');
	await expect(page.locator('#tt-td-hm-out')).toHaveClass(/is-error/);
	await expect(page.locator('#tt-td-hm')).toHaveAttribute('aria-invalid', 'true');
	await page.fill('#tt-td-dec', '8.4');
	await expect(page.locator('#tt-td-dec-out [data-value]')).toHaveText('8:24');
	await expect(page.locator('.wp-block-table').first().locator('tbody tr')).toHaveCount(20);
});

test('hours from now shows a time and date, and fills the quick table', async ({ page }) => {
	await page.clock.setFixedTime(new Date(2026, 11, 17, 21, 15));
	await page.goto('/hours-from-now/');
	await page.fill('#tt-hfn-hours', '8');
	await expect(page.locator('#tt-hfn-out [data-value]')).toHaveText(/5:15\sAM, tomorrow/);
	await expect(page.locator('#tt-hfn-out [data-sub]')).toHaveText(/Friday, December 18, 2026/);
	await page.selectOption('#tt-hfn-dir', '-1');
	await expect(page.locator('#tt-hfn-out [data-value]')).toHaveText(/1:15\sPM, today/);
	await page.fill('#tt-hfn-start', '6:45 pm');
	await page.selectOption('#tt-hfn-dir', '1');
	await page.fill('#tt-hfn-hours', '12');
	await expect(page.locator('#tt-hfn-out [data-value]')).toHaveText(/6:45\sAM, tomorrow/);
	await page.fill('#tt-hfn-hours', 'abc');
	await expect(page.locator('#tt-hfn-out')).toHaveClass(/is-error/);
	await expect(page.locator('[data-quick] tr[data-hours="24"] td').first()).toHaveText(/6:45\sPM · Dec 18/);
});

test('hours calculator adds, subtracts, adds and removes rows', async ({ page }) => {
	await page.goto('/hours-calculator/');
	await page.fill('#tt-hc-r0-h', '7');
	await page.fill('#tt-hc-r0-m', '45');
	await page.fill('#tt-hc-r1-h', '8');
	await page.fill('#tt-hc-r1-m', '30');
	await expect(page.locator('[data-out="hm"]')).toHaveText('16:15');
	await expect(page.locator('[data-out="dec"]')).toHaveText('16.25');
	await page.click('[data-action="add"]');
	await expect(page.locator('[data-row]')).toHaveCount(3);
	await expect(page.locator('[data-row]').nth(2).locator('[data-field="hours"]')).toBeFocused();
	await page.locator('[data-row]').nth(2).locator('[data-field="sign"]').selectOption('-1');
	await page.locator('[data-row]').nth(2).locator('[data-field="minutes"]').fill('20');
	await expect(page.locator('[data-out="hm"]')).toHaveText('15:55');
	await page.locator('[data-row]').nth(1).locator('[data-field="minutes"]').fill('x');
	await expect(page.locator('[data-error]')).toBeVisible();
	await page.locator('[data-row]').nth(1).locator('[data-action="remove"]').click();
	await expect(page.locator('[data-row]')).toHaveCount(2);
	await expect(page.locator('[data-error]')).toBeHidden();
	await expect(page.locator('[data-out="hm"]')).toHaveText('7:25');
	await page.click('[data-action="clear"]');
	await expect(page.locator('[data-out="hm"]')).toHaveText('0:00');
});

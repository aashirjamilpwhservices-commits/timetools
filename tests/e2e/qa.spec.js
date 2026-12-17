// Phase 5 QA checks (brief Part 5.7): visible keyboard focus everywhere, keyboard-only use of
// the calculator and FAQ, results that update without moving the page, emulated phones and
// tablets (touch), landscape layouts, long unbroken text, reduced motion, anchor targets,
// clipped text, and print output of an article.
const { test, expect, devices } = require('@playwright/test');
const { shot } = require('./helpers');

const PAGES = ['/', '/military-time-chart/', '/timesheet-template/', '/what-is-a-timesheet/', '/how-to-calculate-overtime-pay/', '/blog/', '/contact/', '/?s=overtime', '/no-such-page/'];

const overflow = (page) => page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);

test('every focusable element shows a visible focus indicator', async ({ page }) => {
	test.setTimeout(240_000);
	const failures = [];
	await page.emulateMedia({ reducedMotion: 'reduce' }); // Final styles, no mid-transition reads.
	for (const path of PAGES) {
		await page.setViewportSize({ width: 1280, height: 900 });
		await page.goto(path);
		const seen = new Set();
		for (let i = 0; i < 80; i++) {
			await page.keyboard.press('Tab');
			const info = await page.evaluate(() => {
				const el = document.activeElement;
				if (!el || el === document.body) return null;
				const cs = getComputedStyle(el);
				const r = el.getBoundingClientRect();
				// A card's single stretched link shows its ring on the whole card (:focus-within).
				const host = el.closest('.tt-card, .tt-tool-card') || el;
				const hs = getComputedStyle(host);
				const shadow = (v) => v !== 'none' && /rgb\((?!0, 0, 0\))|rgba\([^)]*,\s*(?:0?\.[1-9]|1)\d*\)/.test(v);
				const ring = (cs.outlineStyle !== 'none' && parseFloat(cs.outlineWidth) >= 2) || shadow(cs.boxShadow) || shadow(hs.boxShadow);
				const id = el.id || `${el.tagName}:${(el.textContent || el.getAttribute('aria-label') || el.name || '').trim().slice(0, 40)}:${Math.round(r.top + scrollY)}`;
				return { id, ring, onScreen: r.width > 0 && r.height > 0 && r.bottom > 0 && r.top < innerHeight };
			});
			if (!info) continue;
			if (seen.has(info.id)) break; // Wrapped around.
			seen.add(info.id);
			if (!info.ring || !info.onScreen) failures.push(`${path} ${info.id} ring=${info.ring} onScreen=${info.onScreen}`);
		}
		expect(seen.size, `${path}: something is focusable`).toBeGreaterThan(3);
	}
	expect(failures).toEqual([]);
});

test('calculator and FAQ work with the keyboard alone', async ({ page }) => {
	await page.goto('/');
	await page.evaluate(() => localStorage.clear());
	await page.reload();
	await page.locator('#tt-tc-d0-s0-in').focus();
	await page.keyboard.type('9');
	await page.keyboard.press('Tab'); // AM/PM
	await page.keyboard.press('Tab'); // clock-out
	await expect(page.locator('#tt-tc-d0-s0-out')).toBeFocused();
	await page.keyboard.type('5:30p');
	await page.keyboard.press('Tab');
	await expect(page.locator('[data-out="total-hm"]')).toHaveText('8:30');

	const add = page.locator('[data-day="0"] [data-action="add-shift"]');
	await add.focus();
	await page.keyboard.press('Enter');
	await expect(page.locator('#tt-tc-d0-s1-in')).toBeFocused();

	const summary = page.locator('.tt-faq summary').first();
	await summary.focus();
	await page.keyboard.press('Enter');
	await expect(page.locator('.tt-faq details').first()).toHaveAttribute('open', '');
	await page.keyboard.press('Enter');
	await expect(page.locator('.tt-faq details').first()).not.toHaveAttribute('open', '');
});

test('results update in place: the page does not jump while typing', async ({ page }) => {
	await page.setViewportSize({ width: 390, height: 844 });
	await page.goto('/');
	await page.evaluate(() => localStorage.clear());
	await page.reload();
	const field = page.locator('#tt-tc-d2-s0-in');
	await field.scrollIntoViewIfNeeded();
	const before = await page.evaluate(() => scrollY);
	const top = (await field.boundingBox()).y;
	for (const [id, v] of [['#tt-tc-d2-s0-in', '8'], ['#tt-tc-d2-s0-out', '4:45p'], ['#tt-tc-d2-break', '30'], ['#tt-tc-d2-s0-out', '']]) {
		await page.fill(id, v);
		await page.waitForTimeout(50);
		expect(await page.evaluate(() => scrollY)).toBe(before);
		expect(Math.abs((await field.boundingBox()).y - top)).toBeLessThan(1);
	}
});

for (const name of ['Pixel 7', 'iPhone 13', 'iPad Mini']) {
	test.describe(`${name} (emulated, touch)`, () => {
		const { defaultBrowserType, ...device } = devices[name];
		test.use(device);
		test('tap the menu, fill a day, read the result', async ({ page }) => {
			await page.goto('/');
			await page.evaluate(() => localStorage.clear());
			await page.reload();
			expect(await overflow(page)).toBeLessThanOrEqual(0);
			const toggle = page.locator('.tt-nav-toggle');
			if (await toggle.isVisible()) {
				await toggle.tap();
				await expect(page.locator('#tt-primary-nav')).toBeVisible();
				await page.locator('[data-nav-close]').tap();
				await expect(page.locator('#tt-primary-nav')).toBeHidden();
			}
			await page.locator('#tt-tc-d0-s0-in').tap();
			await page.fill('#tt-tc-d0-s0-in', '7');
			await page.fill('#tt-tc-d0-s0-out', '3:30p');
			await page.fill('#tt-tc-d0-break', '30');
			await expect(page.locator('[data-out="total-dec"]')).toHaveText('8.00');
			// Touch targets: the main controls are at least 44px tall.
			for (const sel of ['#tt-tc-d0-s0-in', '#tt-tc-d0-break', '[data-day="0"] [data-action="add-shift"]']) {
				expect((await page.locator(sel).boundingBox()).height, sel).toBeGreaterThanOrEqual(44);
			}
			await page.screenshot({ path: shot(`device-${name.replace(/\s+/g, '-').toLowerCase()}.png`) });
		});
	});
}

test('phone and tablet landscape: no overflow', async ({ page }) => {
	for (const [w, h] of [[844, 390], [1024, 768]]) {
		await page.setViewportSize({ width: w, height: h });
		for (const path of ['/', '/military-time-chart/', '/timesheet-template/', '/how-to-calculate-overtime-pay/']) {
			await page.goto(path);
			expect(await overflow(page), `${path} at ${w}x${h}`).toBeLessThanOrEqual(0);
		}
		await page.goto('/');
		await page.screenshot({ path: shot(`home-landscape-${w}x${h}.png`), fullPage: true });
	}
});

test('long unbroken text does not break the layout', async ({ page }) => {
	await page.setViewportSize({ width: 360, height: 800 });
	const long = 'Overtimecalculationforbiweeklypayperiodswithsplitshifts'.repeat(3);
	await page.goto(`/?s=${long}`);
	expect(await overflow(page)).toBeLessThanOrEqual(0);
	await page.goto('/contact/');
	await page.fill('textarea', long.repeat(4));
	expect(await overflow(page)).toBeLessThanOrEqual(0);
});

test('no visible text is cut off', async ({ page }) => {
	const clipped = [];
	for (const width of [360, 768, 1280]) {
		await page.setViewportSize({ width, height: 900 });
		for (const path of PAGES) {
			await page.goto(path);
			const found = await page.evaluate(() =>
				[...document.querySelectorAll('body *')]
					.filter((el) => {
						if (!el.childNodes.length || ![...el.childNodes].some((n) => n.nodeType === 3 && n.textContent.trim())) return false;
						const cs = getComputedStyle(el);
						if (cs.display === 'none' || cs.visibility === 'hidden' || el.closest('.screen-reader-text, .tt-sr-only, [hidden]')) return false;
						if (el.closest('.tt-table-wrap, .wp-block-table')) return false; // Scrollable on purpose.
						const hides = /hidden|clip/.test(cs.overflowX + cs.overflowY) || cs.textOverflow === 'ellipsis';
						return hides && (el.scrollWidth > el.clientWidth + 1 || el.scrollHeight > el.clientHeight + 2);
					})
					.map((el) => `${el.tagName}.${el.className}: ${el.textContent.trim().slice(0, 40)}`)
			);
			for (const f of found) clipped.push(`${path} @${width}: ${f}`);
		}
	}
	expect(clipped).toEqual([]);
});

test('reduced motion turns transitions off', async ({ page }) => {
	await page.emulateMedia({ reducedMotion: 'reduce' });
	await page.goto('/');
	const durations = await page.evaluate(() =>
		[...document.querySelectorAll('a, button, summary, .tt-btn, input')].map((el) => parseFloat(getComputedStyle(el).transitionDuration) || 0)
	);
	expect(Math.max(...durations)).toBeLessThanOrEqual(0.01);
});

test('table of contents links land on their headings', async ({ page }) => {
	await page.setViewportSize({ width: 390, height: 844 });
	await page.goto('/how-to-calculate-overtime-pay/');
	const links = page.locator('.tt-toc a');
	const n = await links.count();
	expect(n).toBeGreaterThan(2);
	for (const i of [0, n - 1]) {
		const href = await links.nth(i).getAttribute('href');
		await links.nth(i).click();
		// In-page links scroll smoothly: wait for the heading to settle near the top.
		await expect.poll(async () => (await page.locator(href).boundingBox()).y, { message: href }).toBeLessThan(200);
		const box = await page.locator(href).boundingBox();
		expect(box.y, href).toBeGreaterThanOrEqual(0);
		await page.evaluate(() => scrollTo({ top: 0, behavior: 'instant' }));
		await page.locator('.tt-toc summary, .tt-toc__toggle').first().isVisible().catch(() => false);
	}
});

test('an article prints cleanly: content only, no navigation or footer', async ({ page }) => {
	await page.goto('/how-to-calculate-overtime-pay/');
	await page.emulateMedia({ media: 'print' });
	for (const sel of ['.tt-nav-toggle', '#tt-primary-nav', '.site-footer, footer']) {
		const visible = await page.locator(sel).first().isVisible().catch(() => false);
		expect(visible, sel).toBe(false);
	}
	await expect(page.locator('h1')).toBeVisible();
	await page.screenshot({ path: shot('article-print.png'), fullPage: true });
});

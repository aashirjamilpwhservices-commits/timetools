// Rendered-site SEO and publishing checks (brief Part 6 and Part 8), on every URL in the
// XML sitemap: title/description lengths, canonical, robots, one H1, the schema set with no
// duplicates, images, internal links that resolve; plus robots.txt, llms.txt, noindex pages
// and security headers.
const { test, expect } = require('@playwright/test');

const TOOL_PAGES = ['/', '/military-time-chart/', '/timesheet-template/', '/time-to-decimal/', '/hours-from-now/', '/hours-calculator/', '/no-tax-on-overtime-calculator/', '/texas-paycheck-calculator/', '/florida-paycheck-calculator/', '/washington-paycheck-calculator/'];
const ARTICLES = ['/what-is-a-timesheet/', '/how-to-calculate-overtime-pay/', '/lunch-break-rules/', '/decimal-hours-explained/', '/how-to-read-a-pay-stub/', '/no-tax-on-overtime-explained/'];

const decode = (s) => s.replace(/&amp;/g, '&').replace(/&#0?39;|&#8217;/g, "'").replace(/&quot;/g, '"');
const pathOf = (url) => new URL(url).pathname;

async function sitemapUrls(request) {
	const index = await (await request.get('/sitemap_index.xml')).text();
	const maps = [...index.matchAll(/<loc>([^<]+)<\/loc>/g)].map((m) => m[1]);
	const urls = [];
	for (const map of maps) {
		const xml = await (await request.get(pathOf(map))).text();
		urls.push(...[...xml.matchAll(/<url>\s*<loc>([^<]+)<\/loc>/g)].map((m) => m[1]));
	}
	return urls;
}

function schemaTypes(html) {
	const types = [];
	for (const m of html.matchAll(/<script[^>]*application\/ld\+json[^>]*>(.*?)<\/script>/gs)) {
		const data = JSON.parse(m[1]);
		for (const node of data['@graph'] || [data]) types.push(...[].concat(node['@type']));
	}
	return types;
}

test('sitemap lists each live page once, and only those', async ({ request }) => {
	const urls = (await sitemapUrls(request)).map(pathOf);
	expect(new Set(urls).size).toBe(urls.length);
	for (const p of [...TOOL_PAGES, ...ARTICLES, '/blog/', '/about-us/', '/contact/', '/privacy-policy/', '/terms/']) {
		expect(urls, p).toContain(p);
	}
	// With 8+ tools /tools/ is live and listed; group hubs only from 9 tools in a group.
	expect(urls.filter((p) => /\/(tag|author)\/|\/tools\/.+/.test(p))).toEqual([]);
	expect(urls).toContain('/tools/');
});

test('every sitemap URL: meta, canonical, robots, H1, schema, images, links', async ({ request }) => {
	test.setTimeout(240000);
	const urls = await sitemapUrls(request);
	const checked = new Map();
	for (const url of urls) {
		const p = pathOf(url);
		const res = await request.get(p);
		expect(res.status(), p).toBe(200);
		const html = await res.text();

		const title = decode(html.match(/<title>([^<]*)<\/title>/)[1]);
		// Owner brief (Dec 28): the legal pages use the plain "Privacy Policy - ClockMyPay" pattern.
		const titleMin = { '/privacy-policy/': 20, '/terms/': 20 }[p] || 50;
		expect(title.length, `${p} title "${title}"`).toBeGreaterThanOrEqual(titleMin);
		// The owner set these titles word for word (61 and 63 characters with the site name).
		const titleMax = { '/no-tax-on-overtime-calculator/': 61, '/washington-paycheck-calculator/': 63 }[p] || 60;
		expect(title.length, `${p} title "${title}"`).toBeLessThanOrEqual(titleMax);
		const desc = decode((html.match(/<meta name="description" content="([^"]*)"/) || [, ''])[1]);
		expect(desc.length, `${p} description`).toBeGreaterThanOrEqual(140);
		expect(desc.length, `${p} description`).toBeLessThanOrEqual(160);
		expect(html.match(/<link rel="canonical" href="([^"]*)"/g), `${p} one canonical`).toHaveLength(1);
		expect(html.match(/<link rel="canonical" href="([^"]*)"/)[1], `${p} canonical`).toBe(url);
		expect(html.match(/<meta name="robots" content="([^"]*)"/)[1], `${p} robots`).toMatch(/^index, follow/);
		expect(html.match(/<h1\b/g), `${p} one H1`).toHaveLength(1);
		expect(html, `${p} og:site_name`).toContain('og:site_name');

		const types = schemaTypes(html);
		const n = (t) => types.filter((x) => x === t).length;
		expect(n('Organization'), `${p} Organization`).toBe(1);
		expect(n('WebSite'), `${p} WebSite`).toBe(1);
		expect(n('BreadcrumbList'), `${p} BreadcrumbList`).toBe(p === '/' ? 0 : 1);
		expect(n('FAQPage'), `${p} FAQPage`).toBeLessThanOrEqual(1);
		expect(n('WebApplication'), `${p} WebApplication`).toBe(TOOL_PAGES.includes(p) ? 1 : 0);
		expect(n('SoftwareApplication'), `${p} no SoftwareApplication`).toBe(0);
		expect(n('Article') + n('BlogPosting'), `${p} Article`).toBe(ARTICLES.includes(p) ? 1 : 0);
		expect(n('Person'), `${p} Person only as an article author`).toBe(ARTICLES.includes(p) ? 1 : 0);

		const main = html.split('<main')[1] || '';
		const imgs = [...main.matchAll(/<img\b[^>]*>/g)].map((m) => m[0]);
		imgs.forEach((img, i) => {
			expect(img, `${p} img width`).toMatch(/\swidth="\d+"/);
			expect(img, `${p} img height`).toMatch(/\sheight="\d+"/);
			expect(img, `${p} img alt`).toMatch(/\salt="[^"]+"/);
			if (i === 0 && ARTICLES.includes(p)) {
				expect(img, `${p} featured image is the LCP`).toMatch(/fetchpriority="high"/);
				expect(img, `${p} featured image not lazy`).not.toMatch(/loading="lazy"/);
			}
		});

		const origin = new URL(url).origin;
		for (const m of html.matchAll(/<a\b[^>]*href="([^"]+)"/g)) {
			const href = decode(m[1]);
			if (!href.startsWith(origin) || /\/(wp-admin|wp-login|feed)\b|#/.test(href)) continue;
			const target = href.replace(origin, '') || '/';
			if (!checked.has(target)) checked.set(target, (await request.get(target, { maxRedirects: 0 })).status());
			expect(checked.get(target), `${p} → ${target}`).toBe(200);
		}
	}
});

test('noindex on search and 404, not on content', async ({ request }) => {
	for (const p of ['/?s=overtime', '/no-such-page/']) {
		const html = await (await request.get(p)).text();
		expect(html.match(/<meta name="robots" content="([^"]*)"/)[1], p).toContain('noindex');
	}
});

test('robots.txt allows crawling and points to the sitemap', async ({ request }) => {
	const txt = await (await request.get('/robots.txt')).text();
	expect(txt).toMatch(/^User-agent: \*/m);
	expect(txt).not.toMatch(/^Disallow: \/\s*$/m);
	expect(txt).toMatch(/^Sitemap: .*\/sitemap_index\.xml$/m);
});

test('llms.txt: exact format, Markdown links only, every live page', async ({ request }) => {
	const res = await request.get('/llms.txt');
	expect(res.status()).toBe(200);
	expect(res.headers()['content-type']).toContain('text/plain');
	const lines = (await res.text()).split('\n');
	expect(lines[0]).toMatch(/^# \S/);
	expect(lines).toContain('## Pages');
	expect(lines.some((l) => /^> \S/.test(l))).toBe(true);
	for (const line of lines.filter((l) => l.trim() !== '')) {
		expect(line, 'heading, summary or Markdown link').toMatch(/^(# |## |> |- \[[^\]]+\]\(https?:\/\/[^)\s]+\)(: .+)?$)/);
	}
	const linked = lines.map((l) => (l.match(/\]\((https?:[^)]+)\)/) || [])[1]).filter(Boolean).map(pathOf);
	const pages = (await sitemapUrls(request)).map(pathOf).filter((p) => !p.startsWith('/category/'));
	for (const p of pages) expect(linked, p).toContain(p);
	expect(new Set(linked).size).toBe(linked.length);
});

test('security headers on pages', async ({ request }) => {
	for (const p of ['/', '/contact/', '/how-to-calculate-overtime-pay/']) {
		const h = (await request.get(p)).headers();
		expect(h['x-content-type-options'], p).toBe('nosniff');
		expect(h['referrer-policy'], p).toBe('strict-origin-when-cross-origin');
		expect(h['x-frame-options'], p).toBe('SAMEORIGIN');
		expect(h['content-security-policy'], p).toMatch(/default-src 'self'.*script-src 'self'/);
		expect(h['content-security-policy'], p).not.toMatch(/'unsafe-inline'[^;]*;.*script|script-src[^;]*'unsafe-inline'/);
	}
});

test('the CSP blocks nothing the pages need', async ({ page }) => {
	const violations = [];
	page.on('console', (m) => /Content Security Policy|Refused to/i.test(m.text()) && violations.push(m.text()));
	for (const p of [...TOOL_PAGES, '/contact/', '/how-to-calculate-overtime-pay/']) {
		await page.goto(p);
		await page.waitForLoadState('networkidle');
	}
	expect(violations).toEqual([]);
});

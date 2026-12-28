// Content SEO rules from the brief (Part 8), checked on the launch content files:
// meta lengths, focus keyword placement and density, one FAQ section with 5–6 questions,
// internal links (homepage + 2 other Phase 1 pages), no links to pages that do not exist.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const DIR = new URL('../../wp-content/plugins/timetools-core/launch-content/', import.meta.url);
const manifest = JSON.parse(readFileSync(new URL('manifest.json', DIR), 'utf8'));
const entries = manifest.entries.filter((e) => e.file);
// The site name follows the SEO title after " - ". Titles leave room for a name of up to
// 10 characters inside the 50–60 limit; the rendered title is checked again in e2e.
const BRAND_ROOM = 3 + 10;

const decode = (s) => s.replace(/&amp;/g, '&').replace(/&nbsp;/g, ' ').replace(/&#8217;|&rsquo;/g, '’').replace(/&[a-z#0-9]+;/g, ' ');
const text = (html) => decode(html.replace(/<[^>]+>/g, ' ')).replace(/\s+/g, ' ').trim();
const words = (s) => s.split(/\s+/).filter((w) => /[a-z0-9]/i.test(w));
const count = (hay, needle) => (hay.toLowerCase().match(new RegExp(`\\b${needle.toLowerCase().replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}\\b`, 'g')) || []).length;
const liveUrls = new Set(['/', ...manifest.entries.map((e) => `/${e.slug}/`)]);
const phase1 = new Set(['/', '/military-time-chart/', '/what-is-a-timesheet/', '/timesheet-template/', '/how-to-calculate-overtime-pay/', '/lunch-break-rules/', '/decimal-hours-explained/', '/time-to-decimal/', '/hours-from-now/', '/hours-calculator/']);

// Values the owner set word for word in a brief (2026-12-22): the exact SEO title and the ten
// FAQ questions of the No Tax on Overtime page.
// The state paycheck briefs (2026-12-26) ask for 12–15 FAQs per page; the fixes brief
// (2026-12-27) sets their titles word for word ("<State> Paycheck Calculator 2026: Take-Home Pay").
const OWNER_SET = {
	'no-tax-on-overtime-calculator': { titleMax: 61, faqMax: 12 },
	'texas-paycheck-calculator': { faqMin: 12, faqMax: 15 },
	'florida-paycheck-calculator': { faqMin: 12, faqMax: 15 },
	'washington-paycheck-calculator': { titleMax: 63, faqMin: 12, faqMax: 15 },
	// Owner brief (Dec 28): legal pages use the plain "Privacy Policy - ClockMyPay" pattern.
	'privacy-policy': { titleMin: 20 },
	terms: { titleMin: 20 },
};
// Official state sources the state paycheck pages cite (government domains only).
const STATE_GOV = /(^|\.)texas\.gov$|(^|\.)capitol\.texas\.gov$|(^|\.)flsenate\.gov$|(^|\.)floridajobs\.org$|(^|\.)floridarevenue\.com$|(^|\.)wa\.gov$|(^|\.)seattle\.gov$/;

const PRIVACY_HOSTS = /(^|\.)google\.com$|(^|\.)microsoft\.com$|^optout\.aboutads\.info$/;

for (const e of entries) {
	const own = OWNER_SET[e.slug] || {};
	const html = readFileSync(new URL(e.file, DIR), 'utf8');
	const body = text(html);
	const focus = e.seo.focus;

	test(`${e.slug}: meta title and description lengths`, () => {
		const t = e.seo.title.length;
		assert.ok(t + BRAND_ROOM >= (own.titleMin || 50) && t + BRAND_ROOM <= (own.titleMax || 60), `title ${t} chars (+${BRAND_ROOM} for " - " and site name)`);
		const d = e.seo.description.length;
		assert.ok(d >= 140 && d <= 160, `description ${d} chars`);
	});

	test(`${e.slug}: focus keyword "${focus}" placement`, () => {
		assert.ok(count(e.seo.title, focus) > 0, 'in SEO title');
		assert.ok(e.seo.title.toLowerCase().indexOf(focus.toLowerCase()) <= 15, 'near the front of the SEO title');
		assert.ok(count(e.seo.description, focus) > 0, 'in meta description');
		assert.ok(count(words(body).slice(0, 100).join(' '), focus) > 0, 'in the first 100 words');
		const h2 = [...html.matchAll(/<h2[^>]*>(.*?)<\/h2>/gs)].map((m) => text(m[1]));
		assert.ok(h2.some((h) => count(h, focus) > 0), 'in at least one H2');
		if (e.type !== 'timetools_tool') assert.ok(e.slug.includes(focus.toLowerCase().replace(/\s+/g, '-')), 'in the slug');
		if (e.image) assert.ok(count(manifest.images[e.image].alt, focus) > 0, 'in the featured image alt');
	});

	test(`${e.slug}: keyword density at or below 1%`, () => {
		const n = count(body, focus);
		const density = (n / words(body).length) * 100;
		assert.ok(density <= 1, `${density.toFixed(2)}% (${n} uses in ${words(body).length} words)`);
	});

	test(`${e.slug}: one H1 (the title only), FAQs and links`, () => {
		assert.equal((html.match(/<h1\b/g) || []).length, 0, 'no H1 in the body; the page title is the H1');
		const isContent = e.type !== 'page' || phase1.has(`/${e.slug}/`);
		const faqs = (html.match(/<section class="faq">/g) || []).length;
		if (isContent) {
			assert.equal(faqs, 1, 'one FAQ section');
			const q = (html.split('<section class="faq">')[1].match(/<h3\b/g) || []).length;
			assert.ok(q >= (own.faqMin || 5) && q <= (own.faqMax || 6), `${q} FAQs`);
		}
		const internal = [...html.matchAll(/href="(\/[^"#?]*)/g)].map((m) => m[1]);
		for (const href of internal) assert.ok(liveUrls.has(href), `links only to live pages: ${href}`);
		const self = e.type === 'timetools_tool' ? '/' : `/${e.slug}/`;
		const targets = new Set(internal.filter((h) => h !== self));
		if (self !== '/') assert.ok(targets.has('/'), 'links to the homepage tool');
		const others = [...targets].filter((h) => h !== '/' && phase1.has(h));
		assert.ok(others.length >= 2, `links to 2+ other Phase 1 pages (has ${others.join(', ')})`);
		for (const m of html.matchAll(/href="(https?:\/\/[^"]+)"/g)) {
			const host = new URL(m[1]).hostname;
			if (STATE_GOV.test(host)) continue;
			// The privacy policy must link to the analytics and ad services' own privacy and opt-out pages.
			if (e.slug === 'privacy-policy' && PRIVACY_HOSTS.test(host)) continue;
			assert.match(host, /(^|\.)dol\.gov$|(^|\.)irs\.gov$|(^|\.)ssa\.gov$|(^|\.)ca\.gov$|(^|\.)ecfr\.gov$|(^|\.)govinfo\.gov$|(^|\.)uscode\.house\.gov$/, `official sources only: ${m[1]}`);
		}
	});
}

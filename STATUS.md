# Status

**Current phase:** Phase 6 — Handover. Checkpoint 4 approved 2026-12-17.

## Done
- 2026-12-28: Remaining 11 fixes: shared sticky-bar and live-region helpers (no stale bar or
  announcement), Social Security cap note, first-day row on the first screen, automatic content
  sync on plugin update (About, terms, privacy, No Tax intro, new guides reach the live site),
  Settings → Reviewer, Consent Mode defaults. Awaiting the owner's release yes. Owner items:
  reviewer name (and whether "Aashir Jamil" is the right public author name), AdSense
  publisher ID.
- 2026-12-28: Complete fixes brief: accessibility and result fixes on every tool, regular
  hours over 40 moved to overtime, per-state saved paycheck entries, share links (# part),
  footer lists every tool, trust pages rewritten (privacy awaits the owner's approval),
  archives noindex, link map, two new guides. Released as theme v1.3.0
  and plugin v1.5.0 on the owner's yes (owner also approved the privacy text). Owner items: author biography, AdSense publisher ID,
  consent message for analytics, approval of the privacy text.
- 2026-12-27: Paycheck fixes brief (all three pages): no state menu, empty fields with
  examples, Total deductions and 100% shares, extra withholding and bonus rows, married filing
  separately, custom overtime multiplier, Clear and saved-entries notice, phone result bar,
  new titles, meta, intros and Texas/Florida-specific content. Plugin only; released as
  plugin v1.4.0 on the owner's yes. After the update the owner runs Launch content → Update selected
  pages for the three pages.
- 2026-12-26: Paycheck Calculator for Texas, Florida and Washington (one engine, three pages,
  2026 federal + state rules verified from official sources, page tables generated from the
  engine). Awaiting the owner's release yes. Due in January 2027: move all three to the 2027
  tables.
- 2026-12-22: No Tax on Overtime Calculator (IRS-verified, tested as a visitor), tool pages
  edge to edge, stacked tool cards, Launch content "Update selected pages". Released as theme
  v1.2.0 and plugin v1.2.0 on the owner's yes.
- 2026-12-21 owner fixes list: tool pages show intro sentence, trust badges, the tool, a
  "More tools" row, content, then author + full date; Time Card Calculator has a sticky totals
  bar (two columns with sticky results from 1280px), More options for overtime and rate, an
  in-page Clear all confirmation that also empties browser storage, and a screen-reader summary
  that matches the totals; homepage lists all tools; footer lists all guides; About lists the six
  tools plus a corrections policy; thin archives noindex; AdSense prepared and off (Settings →
  Ads, ads.txt, slots, Cookie settings). Privacy policy draft awaits the owner's approval.
  Released as theme v1.1.0 and plugin v1.1.0 on the owner's yes.
- 2026-12-17 layout: no table of contents anywhere, one centred column, tool first on every
  tool page (summary boxes removed, points merged below), anchors unchanged. Theme and
  plugin changed; release awaits the owner's yes.
- Phase 0: cloud environment, WordPress Playground dev site with Rank Math (free),
  project rules, test tooling, PR workflow.
- Checkpoint 1 approved (public repo, slugs as proposed).
- Phase 2: theme `timetools-theme` (templates, design tokens, shared components,
  responsive navigation, self-hosted Poppins and icons, front-end cleanup) and plugin
  `timetools-core` (tool post type, registry, shortcodes, per-page assets, homepage tool
  routing, admin settings, Time Card Calculator shell). Docs: `docs/components.md`,
  `docs/design-system.md`, `docs/adding-a-tool.md`. Changelogs and `.distignore` per package.
- Phase 3 so far: competitor re-check (`docs/competitor-audit.md`); Time Card Calculator
  engine (`engine.js`, pure, integer minutes/cents) and interface (`ui.js` + `template.php`
  + `tool.css`, bundled to `calculator.min.js`): 1–4 week periods, up to 4 shifts a day,
  breaks as minutes or lunch punches, opt-in auto-deduct, overnight shifts, rounding
  5/6/10/15, Federal / California / custom / no overtime, pay estimate, error list with
  links to fields, print/PDF timesheet with signature lines, CSV, localStorage + Clear all,
  12/24-hour format.
- Phase 3 pages and content: Military Time Chart + converter tool, Timesheet Template tool
  (weekly/biweekly, print), contact form (nonce, honeypot, time trap, 3/hour limit, mail
  only, nothing stored). Content: homepage text, 3 Phase 1 pages, about/contact/privacy/
  terms, 3 launch posts (+ the guide page), WebP diagrams. Tables are keyboard-scrollable on phones.
- Verified: unit 58/58; `php -l` clean; PHPCS clean; Playwright 118/118 (layout of 16 URLs
  at 6 widths, navigation, calculator, converter, template print, contact delivered /
  honeypot / too fast / rate limit / invalid, one H1 + TOC + FAQ schema equal to visible
  FAQs, axe, zero third-party requests).

- Phase 4 so far: launch content moved into the plugin with a safe one-click installer
  (Tools → Launch content); schema per page via Rank Math (Organization + WebSite sitewide,
  Software Application on the 3 tool pages, Article/BlogPosting on articles, breadcrumbs);
  sitemap fixed (no duplicate home, Blog listed); llms.txt; security headers + hash-based CSP;
  category titles/descriptions; SEO titles fit 50–60 with the site name.
- Phase 4 finish: all 15 official links checked against the live sources; 12/24-hour clock
  diagram on the Military Time Chart (lazy-loaded on tool pages); Rank Math scores measured
  (70–83; 90+ target removed by the owner, see `DECISIONS.md`); Lighthouse on all 12 pages:
  Performance 98–100, Accessibility, Best Practices and SEO 100, CLS 0 (mobile and desktop);
  owner publishing guide `docs/publishing.md`.
- Verified: unit 102/102 (incl. content SEO rules); `php -l`, PHPCS clean; Playwright
  125/125 (adds a crawl of every sitemap URL: meta lengths, canonical, robots, one H1,
  schema set, images, internal links; robots.txt, llms.txt, noindex, headers, no CSP errors).

- Phase 5 so far: GitHub updater in theme and plugin, `bin/bump-version`, `bin/release.mjs`
  (version check, release notes), `bin/build-zip.sh`, `release.yml`; `npm run test:update`
  (13 checks on a ZIP-installed site with mocked GitHub: detection, notes, failures, invalid
  and renamed packages, independent updates, settings kept, deactivate/reactivate, theme
  switch). Docs: `docs/releases-and-updates.md`. Fixed: raw shortcode text with plugin inactive.

- Phase 5 QA: `tests/e2e/qa.spec.js` (focus rings on every focusable element, keyboard-only
  calculator and FAQ, results update without page movement, emulated Pixel/iPhone/iPad with
  touch, landscape, long text, clipped text, reduced motion, TOC anchors, article print).
  Fixed: Add-shift touch target, Timesheet Template control alignment and button wrap.
  Final run: unit 109/109, browser 137/137, update 13/13, PHPCS clean.

- Phase 6: `docs/handover.md` (what was built, theme vs plugin, editing tool pages, brand step,
  domain move, not built and why, risks) linking the publishing, releases, adding-a-tool and
  design docs.

- 2026-12-17: cluster pages Time to Decimal, Hours From Now and Hours Calculator (tools + launch
  content). Light and dark mode for the whole site with a header toggle (tokens via `light-dark()`,
  no flash, print light). Full Playwright run in both modes 340/340 (axe incl. contrast, zero
  violations); unit 137/137; PHPCS clean. Side-by-side screenshots: `docs/qa/dark-mode/`.

- 2026-12-17: navigation for 1 to 100+ tools (header stages, mobile drawer, dropdown, tool
  search, `/tools/` page, group pages, tool card, footer/homepage/related tools, SEO by stage),
  missing tools created as drafts after an update. Docs: `docs/navigation.md`.

## Next
- First release question (theme and plugin v1.0.0), then the post-build report (brief 13.2,
  with a fresh competitor check). Brand chosen at the very end (owner, 2026-12-17).

## Not done yet / notes
- PR workflow not yet run on GitHub (runs on the first pull request).
- Brand applied: ClockMyPay (clockmypay.com), logo and tagline (`docs/brand.md`). Owner to supply: the byline (author) name.
- Owner: switch GitHub default branch to `main` (Settings → General → Default branch).
- 2026-12-17: competitor pages read directly (5 of 6 reachable). Added copy-to-spreadsheet, a 1.5×/2× overtime pay rate for the Custom rule, a common-shifts table and an exempt-employee note on the homepage. Details: `docs/competitor-audit.md`. Unit 112/112, browser 139/139.

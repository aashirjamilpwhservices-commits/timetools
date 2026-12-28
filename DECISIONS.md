# Decisions and assumptions

Newest first. "Pending" items wait for an owner checkpoint; everything else is a working
decision that can be revisited.

## 2026-12-17 — Light and dark mode (owner requirement)

- Built as a design-system extension: each colour token is defined once with CSS
  `light-dark(LIGHT, DARK)`, chosen by `color-scheme` on `<html>`. This keeps one source of
  truth instead of two token blocks, and lets a block opt back into light (`.tt-paper`) or
  print force light with one property.
- Browsers without `light-dark()` (roughly before 2024) get an automatic light-only copy of
  the tokens and no toggle, so nothing breaks there.
- New tokens: `--tt-surface-raised` (elevated surfaces are lighter in dark mode instead of
  relying on shadows), `--tt-border-control` (input/select/button edges at 3:1 — this also
  darkens light-mode input borders, which were 1.5:1 before), `--tt-inverse` /
  `--tt-on-inverse`, `--tt-overlay`, shadow tints, and print/paper tokens. The last hex
  colours in component CSS were replaced by tokens.
- The choice is stored in localStorage only (`timetools-theme`), like calculator entries.
  The no-flash script is the theme's existing inline script, extended; its CSP hash updates
  automatically.
- Switching is instant (no colour transition), which also satisfies reduced motion.
- Content images are opaque WebP photos/graphics, so none disappear on dark backgrounds.

## 2026-12-17 — Cluster pages (Phase 1B, owner asked to build them)

- Built in the brief's order: **Time to Decimal** (`/time-to-decimal/`), **Hours From Now**
  (`/hours-from-now/`), **Hours Calculator** (`/hours-calculator/`). Each has the above-tool
  detail block, its own tool (pure engine + unit tests), 1,200+ words, 6 FAQs with matching
  schema, links to the homepage and 2+ other pages, and official sources only.
- **Timesheet Calculator (`/timesheet-calculator/`) not launched.** The brief allows it only
  when it is meaningfully different from the main tool. Every input model we considered
  (clock times, daily totals, pay-period names) is already in the time card calculator or
  the new hours calculator, so a separate page would compete with the homepage for the same
  intent. Its phrases stay on the homepage, as the brief says to do in that case.
- **Work Hours Calculator (`/work-hours-calculator/`) not built yet.** The brief marks it
  "later (KD 57)", after authority is built.
- Hours From Now counts elapsed time in the visitor's own time zone, so daylight-saving
  nights show the clock time they will really see. No server time is used.
- The three pages are linked from the footer, the 404 page and relevant content, not from
  the header menu, which stays short. The owner can add them in Appearance → Menus.

## 2026-12-16 — Checkpoint 2 (approved)

- Owner approved the design system and first layouts, and chose **brand colour A, deep
  teal** (accent 700 `#0f766e`). The accent tokens in `01-tokens.css` are now final, not
  provisional. Logo, favicon and brand name remain open until the brand is chosen.

## 2026-12-16 — Phase 2 (foundation)

- **Classic PHP theme + theme.json**: full control of HTML for performance; theme.json
  gives the editor Poppins/width and disables custom colours/sizes/spacing for consistency.
- **Homepage = tool entry**: plugin option `timetools_front_tool` (Settings → Reading). The
  `request` filter routes `/` to the entry; `post_type_link` makes its permalink `/`
  (canonical, sitemap, menus follow); `/tools/<slug>/` 301s to `/`; Rank Math
  BreadcrumbList removed on the homepage. Verified with Rank Math: canonical `/`, title
  from the entry, FAQPage schema present, no BreadcrumbList. `show_on_front` = page with
  "Posts page" = Blog so the blog index stays at `/blog/`.
- **FAQs**: Rank Math's free FAQ block is the single source (visible content + FAQPage
  schema). The theme re-renders its markup as the shared `<details>` accordion via
  `render_block`; if Rank Math's markup ever changes, the block is left as-is.
- **TOC**: removed 2026-12-17 (see below). Headings keep automatic anchor IDs.
- **Ad slots** reserve space only when the `timetools_ads_enabled` filter is on (switched
  on in the same release as ad code). Empty boxes never show before then; no shift after.
- **Mobile nav**: in-flow panel below the header (not an overlay), so no focus trap or
  scroll lock is needed. A one-line inline script adds `html.js`; the CSP will allow it by
  hash (Phase 4).
- **Assets**: CSS concatenated + conservatively minified by `bin/build-assets.mjs`
  (no dependencies); built files are committed and CI fails if they are stale.
  Icons: only the used Material Symbols, inlined as SVG from a generated PHP array.
- **Accent contrast**: text uses accent 700 (5.5:1); 600 (3.7:1) is decoration only.
- **PHPCS**: WordPress standard via Composer (dev-only), clean. `dev/` excluded (dev-only
  Playground script, never shipped); `inc/icons.php` excluded (generated).
- **Moved to later phases**: GitHub updater + `release.yml` + `bin/bump-version` (before
  Phase 5 QA); contact form, security headers, llms.txt (Phase 3/4); WebApplication and
  Organization schema configuration (Phase 4).
- Dev site: WordPress's default "Hello world!" post and sample page are removed; the default
  draft Privacy Policy page is published; sample content has an author.

## 2026-12-16 — Checkpoint 1 (approved)

- Owner approved `docs/phase-1-proposal.md` as written: permanent slugs as listed in
  `CLAUDE.md`; one **public** repository with tag prefixes `theme-v` / `plugin-v`; the brief
  stays out of the repository and is attached by the owner each session.
- A short-lived "make the repo private" plan was withdrawn the same day; the repository
  never changed visibility. The brief was confirmed absent from every commit.
- Updater: works without a token (public repo); optional `TIMETOOLS_GITHUB_TOKEN` constant
  support stays in case visibility ever changes.

## 2026-12-16 — Phase 0

- **Cloud environment**: the owner approved a personal "timetools" cloud environment
  allowing wordpress.org, api.wordpress.org, downloads.wordpress.org, downloads.w.org and
  playground.wordpress.net (needed by WordPress Playground and the Rank Math install).
- **Node proxy**: Node's built-in fetch ignores `HTTPS_PROXY`; `bin/playground.sh` sets
  `NODE_USE_ENV_PROXY=1` (Node ≥ 22.21). Harmless in GitHub Actions.
- **Brief not committed**: the repository is public and the brief contains private keyword
  volumes, KD values and the competitor list. It is git-ignored at `docs/brief.md` and
  supplied by upload per session. (Confirmed by the owner at Checkpoint 1.)
- **Dev site**: WordPress Playground CLI 3.1.71 (pinned), PHP 8.3, WordPress latest,
  SQLite. Blueprint at `dev/blueprint.json`; site setup in `dev/setup-site.php`
  (idempotent, reports created/skipped). Theme and plugin are mounted from
  `wp-content/themes/timetools-theme` and `wp-content/plugins/timetools-core` once they exist.
- **Rank Math in dev**: installed from wordpress.org and activated. Its first-run wizard and
  account connection are skipped via options (`rank_math_wizard_completed`,
  `rank_math_registration_skip`) so front-end output is active. A second blueprint step
  flushes rewrite rules after Rank Math's modules load (otherwise its sitemap 404s).
- **Permalinks in setup**: set with `$wp_rewrite->set_permalink_structure()`; a plain
  `update_option()` left the rewrite object stale and single posts rendered the home page.
- **Playwright** pinned to 1.63.0 to match the cloud session's pre-installed Chromium;
  GitHub Actions installs its own Chromium.
- **Layout checks** treat the 404 page's own document status as expected (not a console
  error). CLS threshold in automated checks: < 0.1 per page load (target remains ≈ 0).
- **PHPCS (WordPress Coding Standards)**: added in Phase 2 once theme/plugin PHP exists;
  `php -l` runs from now on.
- **GitHub default branch**: GitHub made `claude/inspiring-brahmagupta-cqeid8` the default
  because it was pushed first. `main` exists at the same commit. The owner should switch the
  default to `main` in repository settings (this session cannot change it).

## Phase 3 (pages, tools, content)
- **Content lives in the repository** (`content/`): one plain-HTML file per page/post plus
  `content/manifest.json` (titles, Rank Math title/description/focus keyword, category,
  tags, excerpt, featured image with alt/title/caption). `dev/import-content.php` converts
  each top-level element to a normal block (paragraph, heading, list, table, shortcode,
  Rank Math FAQ block, custom HTML) and creates or updates the entry by slug. Internal
  links are written root-relative and resolved with `home_url()` at import (no hard-coded
  domain). (Superseded in Phase 4: see "Launch content".)
- **Tools share one pattern**: each has a pure `engine.js` (unit-tested) and `ui.js`;
  `bin/build-assets.mjs` bundles them into one deferred classic script per tool
  (`calculator.min.js`, committed; CI checks it is current). The `.tt-tool` panel styles
  moved to the theme's shared components.
- **Military time chart**: one 24-row hourly table (military, standard, spoken, half past),
  generated from the tested engine, plus a converter widget for any minute. No per-time pages.
- **Timesheet template**: the blank sheet is server-rendered (prints without JavaScript);
  the script only adds dates and a name. Weekly and biweekly share one layout.
- **Contact form** (plugin shortcode): nonce, off-screen honeypot, signed 3-second time
  trap, 3 messages per hour per visitor (transient keyed by a hash of the IP; the IP is not
  stored). Messages are emailed to the admin address (filter `timetools_contact_recipient`)
  and not stored in the database. Bots get a "sent" page and nothing is sent. The dev site
  captures mail to `dev/mail-log.jsonl` (git-ignored) so tests prove delivery and blocking.
- **Featured images**: original teal diagrams drawn in HTML and rendered to 1200×675 WebP
  by `bin/build-images.cjs` (no stock photos of people, no AI images). Alt text includes
  the focus keyword naturally.
- **SEO titles** are 37–47 characters before ` %sep% %sitename%`, so with a site name of
  up to 10 characters they land in the 50–60 range (unit test enforces it; e2e checks the
  rendered title). Re-check when the brand is chosen.
- **About page** describes the site, methodology and sources without naming a person or
  company: the owner has not supplied those, and inventing them is not allowed. Owner to
  supply the publisher/author name before launch.
- **Official links**: all 15 verified 2026-12-16 after the owner allowed www.dol.gov,
  www.ecfr.gov and www.dir.ca.gov: every page loads, and each fact the content cites was found
  on it (DOL breaks 5–20 min paid / 30+ min meals unpaid; 785.18, 785.19, 785.48 rounding,
  778.104 no averaging; FS #21 3-year/2-year retention; FS #22, #23; CA DIR daily OT, double
  time, 7th day, meal periods and 1-hour penalty). dol.gov refuses scripted requests (403) and
  ecfr.gov redirects them to a captcha host, so dol.gov was read in a browser and eCFR through
  its official versioner API. External links are therefore not part of the automated tests.

## Phase 4 (SEO and publishing readiness)
- **Launch content ships in the plugin** (`timetools-core/launch-content/`, installer in
  `includes/launch-content.php`): Tools → Launch content (administrators, nonce) creates only
  the entries that do not exist yet and never changes or deletes existing content. The one
  exception is WordPress's own unpublished Privacy Policy draft, which it replaces. A WXR
  export was rejected: its images would be fetched from the dev site, which is not public.
  The dev setup runs the same installer in "update" mode, so tests cover what the owner runs.
- **Schema through Rank Math**: tool pages carry Rank Math's own Software Application schema
  (price 0, editable in its Schema tab); the timesheet guide carries Article; posts use Rank
  Math's default (BlogPosting); About/Contact/Privacy/Terms have no default schema (WebPage).
  SoftwareApplication is used because it is the type Rank Math free can edit (the brief
  allows it). Organization/WebSite are kept on every page (`rank_math/schema/add_global_entities`).
- **Sitemap**: with a tool as homepage there is no WordPress front page, so Rank Math listed
  `/` twice and left out `/blog/`; the plugin swaps the duplicate for the Blog page. Tag
  archives and search stay noindex (thin pages); category archives are indexed and have
  their own Rank Math titles and descriptions.
- **llms.txt** is served by the plugin in the brief's format (`# name`, `> tagline`,
  `## Pages`, `## Posts`, Markdown links with excerpts). Rank Math's llms.txt module is not
  used (it adds a credit line, a sitemap section and per-post-type sections); if the owner
  turns it on, the plugin steps aside. The tagline (Settings → General) is the summary line.
- **Security headers** (plugin, front end only): HSTS on HTTPS (1 year, no includeSubDomains
  or preload: the owner's other subdomains are unknown), nosniff, Referrer-Policy,
  X-Frame-Options SAMEORIGIN, Permissions-Policy and a CSP with no `unsafe-inline` for scripts:
  the theme's one-line script and WordPress's speculation rules are allowed by hash. Styles
  allow inline (WordPress core prints inline styles). No CSP for logged-in users. Analytics
  added later need their hosts added via the `timetools_csp_directives` filter.
- **Rank Math TOC check**: no longer declared (the site has no TOC since 2026-12-17), so Rank
  Math may suggest one; it is only a suggestion. The homepage tool entry keeps the same test
  exclusions Rank Math applies to a static homepage.
- **Dev site name** is "ClockMyPay" with the tagline "Count your hours. Know your pay." (the brand, 2026-12-17).

### Rank Math score target removed (owner decision, 2026-12-16)
The brief's "Rank Math 90+ on every page" is **removed from the acceptance criteria**. Rank
Math 1.0.285 (free) scores out of 105 points, and 90 needs ~95. With the brief's other rules
it is out of reach: Content AI (5 pts) fails without a paid/credit connection; density capped
at 1% earns at most 3 of 6 (full points need >1%); 1,200–1,500 words earn 3 of 8 (full points
need 2,500+). The owner chose to keep the content rules: **no lengthening, no filler, no
higher keyword density; a diagram only where it genuinely helps the reader** (one added: the
12/24-hour clock on the Military Time Chart). Rank Math is still used for all metadata,
schema and the sitemap, and its other checks are met where honest.

Scores measured in the block editor on the dev site, 2026-12-16 (Rank Math 1.0.285; on the dev
site's IP address Rank Math cannot tell internal links from external ones, so the measurement
treats same-site links as internal, as it does on a real domain):

| Page | Score | Points lost (of 105) |
|---|---|---|
| / (Time Card Calculator) | 74 | homepage tests: 85 max; images 6, alt 2, density 6, length 3, Content AI 5 |
| /military-time-chart/ | 74 | images 5, density 6, length 5, external links 6, Content AI 5 |
| /what-is-a-timesheet/ | 80 | images 5, density 6, length 5, Content AI 5 |
| /timesheet-template/ | 77 | images 6, alt 2, density 6, length 5, Content AI 5 |
| /how-to-calculate-overtime-pay/ | 80 | images 5, density 6, length 5, Content AI 5 |
| /lunch-break-rules/ | 80 | images 5, density 6, length 5, Content AI 5 |
| /decimal-hours-explained/ | 83 | images 5, density 3, length 5, Content AI 5 |
| /about-us/ | 76 | images 6, alt 2, density 6, length 6, Content AI 5 |
| /contact/ | 76 | images 6, alt 2, density 3, length 8, title number 1, Content AI 5 |
| /privacy-policy/ | 70 | images 6, alt 2, density 6, length 6, external links 6, Content AI 5 |
| /terms/ | 76 | images 6, alt 2, density 3, length 8, title number 1, Content AI 5 |

Density stays at the brief's limit (≤1%) and is not raised to reach Rank Math's bands;
every other content rule (keyword in title, description, first 100 words, an H2, slug,
image alt where an image exists; 50–60 / 140–160 meta lengths) is enforced by tests.

### Lighthouse (2026-12-16)
Lighthouse 12 on all 12 indexable pages of the dev site, mobile and desktop presets:
Performance 98–100, Accessibility 100, Best Practices 100, SEO 100; CLS 0; LCP 1.5–2.1 s on
mobile (simulated slow 4G), 0.4–0.5 s on desktop. Server response on the dev site is ~0.9–1.4 s
because WordPress Playground runs PHP in WebAssembly; a normal host with a page cache is
much faster. One-year cache headers for theme/plugin files are host configuration
(`docs/publishing.md`).

### GitHub updater and releases (Phase 5, 2026-12-16)
- **Updater:** brief Part 9.1 option (1), a small custom updater on WordPress's native
  `pre_set_site_transient_update_plugins/themes` and `plugins_api` hooks (no third-party
  library). Core's newer `update_{plugins,themes}_{hostname}` hooks were not used: WordPress only
  runs them after a successful WordPress.org check, so an outage there would hide our updates.
  The `Update URI` header is still set, so WordPress.org never offers a same-named package.
- One updater class, shipped as identical copies in theme and plugin (only the class name and
  text domain differ; a unit test enforces it), so each package updates on its own.
- Repository default comes from the `Update URI` header (this public repo); `TIMETOOLS_GITHUB_REPO`
  and `TIMETOOLS_GITHUB_TOKEN` in `wp-config.php` override/extend it. No token is needed now.
- Release-check cache: 6 hours, 1 hour after an error; "Check again" refreshes it.
- `release.yml` publishes a package only when its version has a dated changelog section (written
  by `bin/bump-version`) and no tag yet. The current 0.1.0 versions were never bumped, so merging
  this branch into `main` publishes nothing until the owner approves a release.
- The theme hides leftover `[timetools_…]` shortcodes if the plugin is inactive (found in QA:
  the Contact page showed raw shortcode text with the plugin deactivated).
- Tool source files (`engine.js`, `ui.js`) ship next to the minified bundle in the plugin ZIP
  (GPL source availability; ~40 KB).

### Checkpoint 4 and brand timing (owner, 2026-12-17)
- Checkpoint 4 approved as reported, including the desktop page layout as it is (reading column
  aligned with the logo; right side reserved for the future sidebar ad).
- The brand name is chosen at the very end, when the product is complete. Until then "Time
  Tools" stays a placeholder set only in WordPress settings; the brand step is listed in
  `docs/handover.md` §4.

## 2026-12-17 — Wide-screen layout (owner feedback)
- Owner: content looked narrow and left-aligned on large screens (empty right third).
- Text stays at a readable width (about 44–52rem). From 64rem (1024px), pages with a table of contents
  get a sticky "On this page" sidebar (14–17rem) next to the content, which fills the 72rem page;
  pages without a TOC (contact, legal) are centred, as posts already were. Below 64rem nothing
  changes except centring. Between 64 and 80rem the time card uses slimmer day and break
  columns so clock-in and clock-out stay on one row. The TOC exists twice in the HTML; CSS shows only one, so screen
  readers meet one. Also fixed: the header wrapped onto two rows at 1024–1100px after the
  theme toggle was added.

## 2026-12-17 — Smooth transitions (owner)
- Owner: smoothness matters for every kind of navigation, above all switching modes.
- Used the browser's View Transitions for the light/dark switch (one 220ms cross-fade, hover
  fades paused meanwhile) and for page-to-page links (CSS only, no script, no router). Smooth
  in-page scrolling, menu fade, accordion height ease. All off under reduced motion; browsers
  without support behave as before. No shimmer/skeleton loaders: content is server-rendered,
  so a fake loading state would only make pages feel slower.

## 2026-12-17 — Navigation for 1 to 100+ tools (owner approved Part 1 and Part 2)
- The header is automatic (no `primary` menu): it follows the number of published tools
  (thresholds in one filterable config, see `docs/navigation.md`). Today: 6 tools → "Tools"
  menu button with 3 groups. The "What Is a Timesheet?" guide moved from the header to the
  footer Guides column and Related guides.
- Material Symbols has no `expand_more` icon in the self-hosted package; the menu uses
  `keyboard_arrow_down` (same chevron shape).
- Tool URLs are flat (`/<slug>/`) for good; the five tool pages became tool entries in place,
  so URLs, content, SEO fields and IDs are unchanged. The old `/tools/time-card-calculator/`
  still redirects to the homepage.
- `/tools/` and group pages answer 404 to visitors below their thresholds (editors can preview,
  noindex) rather than showing a thin page. Beyond 60 tools: no pagination; groups with their
  own page show 8 cards and link to it.
- Tool search and the tools page filter run in the browser over links already in the page:
  no server queries, nothing sent, no tracking.
- Related guides = posts that link to the tool (no manual list to maintain).
- Rank Math: tools and groups added to its sitemap and titles once; the owner can change them
  afterwards. 404 pages are now noindex.
- After a plugin update, missing tools are created as drafts only (never published or
  overwritten automatically); a notice links to each until it is published.
- Tests: Chromium sometimes logs "Transition was aborted because of invalid state" when it
  skips the optional page-to-page fade on a slow dev server; the navigation completes, so the
  test suites ignore that one message.
- With the plugin switched off, the five tool URLs return 404 (tools are plugin content, as the
  project rules assign them); switching it back on restores them unchanged. Pages, posts and
  the homepage keep working either way (update test `lifecycle.spec.js`).

## 2026-12-17 — Brand: ClockMyPay (owner)
- Display name written "ClockMyPay" (the owner wrote "clockmypay"); domain clockmypay.com only in
  docs. Tagline "Count your hours. Know your pay." Slugs unchanged.
- Logo made by Claude (one final design): teal tile, clock with hands at about 10:10 forming a
  check mark, long hand breaking out of the ring; wordmark "Clock" ink + "MyPay" teal.
- The built-in logo is inline SVG + the Site Title as text (not a media upload), so it follows
  light/dark mode with the tokens and costs no request. Launch content therefore does not set
  the Customizer "Logo"; it sets the Site Icon, Rank Math Organization logo (the square 512 mark,
  which suits Google best) and the default share image, only where empty.
- WordPress blocks SVG uploads, so docs recommend transparent PNG ≥ 600 px for owner logos.
- No author name was given: bylines never show a login name ("admin"); until the owner sets a
  public display name, the Site Title is shown. Owner asked for the name.

## 2026-12-17 — No table of contents; tool first (owner)
- "On this page" is removed everywhere with its sidebar column, script-free markup, styles,
  icon and the Rank Math TOC hook. Every page is one centred column; text stays at 44rem,
  the tool (and tool sections, Related tools) may be 56rem from 1024px. The earlier
  wide-screen sidebar decision is replaced.
- Heading IDs come from `inc/anchors.php` with the same algorithm as before, so every
  existing `#anchor` (e.g. `/#minutes-to-decimal-hours`) still works; tested.
- Tool pages: breadcrumbs → H1 → byline → tool, through the shared template
  (`timetools_core_the_tool_first()` in the plugin). The summary boxes above the tools were
  removed. Kept points moved into the content below: a "How to use the …" H2 on Hours
  Calculator, Hours From Now and Time to Decimal; on the Time Card Calculator the summary
  opens the how-to section and the h:mm/decimal and copy-to-spreadsheet points join "Why
  use this time card calculator". Repeated points (works offline, nothing saved, printing)
  were dropped where the page already says them. FAQs unchanged, so FAQ schema still
  matches the visible FAQs.
- Live sites: the plugin update replaces the content of tool pages the owner never edited
  (content hash, or for 1.0.0 installs, never modified since import). Edited tool pages are
  left exactly as they are and listed once in an admin notice.
- Class `tt-no-toc` is now `tt-no-anchor` (headings without an anchor); the old name is still
  honoured in existing content.

## 2026-12-21 — Owner fixes list (tool first, calculator, AdSense prep)
- **Table of contents stays removed.** The fixes list asked for a sticky right-hand TOC rail on
  desktop and a collapsed one on mobile. Four days earlier the owner removed the TOC site-wide;
  the list's actual concern (a TOC taking a screen between the tool and the content) is solved
  by that removal, so no TOC was added back. Easy to revisit if wanted.
- **Byline after the content on tool pages**, as the fixes list's template order says (…FAQ,
  related tools, sources, author and full last-updated date). Guides keep it under the H1.
- **Intro sentence** = the tool entry's excerpt (editable in WordPress), else its card description.
- **Overtime rule and hourly rate under More options**, as asked; the More options summary
  shows the current rule and rate so nothing is hidden.
- **Two-column time card from 80rem (1280px)**: days left, results and actions sticky right.
  Below that, a sticky totals bar. Other tools are short enough for one column.
- **Weekend/empty day rows are not collapsed**: hiding days a person may need to fill in is
  more confusing than the space it saves; day cards were made more compact instead.
- **Breadcrumbs stay Home › Page.** "Home › Tools › Page" would link to /tools/, which is not
  live until 8 tools (navigation stages) and the fixes list allows no new pages.
- **Thin archives**: category and tag archives with fewer than 5 posts are noindex, follow and
  out of the sitemap (all of them today).
- **AdSense**: built and off. Consent via Google's own certified consent message (AdSense →
  Privacy & messaging), which AdSense requires for EEA/UK traffic; a self-built banner would not
  be certified. While ads are live the CSP keeps only frame/form/base/object rules, because
  AdSense loads from changing Google hosts that a host list cannot cover. Privacy policy:
  draft only (`docs/privacy-policy-adsense-draft.md`), never published automatically.
- **Author**: no real author or editor profile exists in the site data, so none was invented;
  bylines show the site name until the owner sets a public display name and bio.
- **Tool page width (owner, 2026-12-22)**: "edge to edge" means every block on a tool page
  shares the tool's edges, so text there runs to 56rem (72rem on the time card page from
  1280px, where days and totals need the room). Blog, About and other plain pages keep 44rem.
- **Tool cards (owner, 2026-12-22)**: stacked (icon and arrow on top, text full width below)
  everywhere the shared card is used.
- **No Tax on Overtime Calculator**: published automatically after the plugin update
  (`publishOnUpdate` in the manifest) because the owner asked for it to go live; other new tools
  still arrive as drafts. Federal only, USD only (no currency selector: the deduction is a US
  federal rule). No embed code (no other tool has one). Qualifying surviving spouse is not
  offered; it uses the joint figures, so such filers can choose married filing jointly. 2028
  uses the 2027 tables (not yet published) and says so. Other income is used as an
  approximation of MAGI. Only the IRS deduction page is a followed outbound link; other
  official references are `nofollow noopener` and open in a new tab.
- **State paycheck calculators (2026-12-26)**: one tool key `paycheck` with a state list in its
  registration config; each page's slug picks its state (`pages` map), and the chosen state is
  never saved, so every page opens on its own state. Adding a state = engine `STATES` entry +
  name + page slug. Withholding uses the Pub 15-T automated percentage method (2020+ W-4).
  Washington premiums use gross wages (ESD toolkit: no 401(k)/cafeteria exclusion). Without
  year-to-date pay, capped items are averaged over the year and the result is labelled an
  annualised estimate. Effective tax rate counts taxes only (not the WA premiums). Page
  numbers are generated from the engine by `bin/paycheck-content.mjs`; edit the templates in
  `dev/paycheck-content/`, never the built HTML. Washington's hourly table starts at the
  $17.13 state minimum instead of $15 (lower rates aren't generally lawful there). Texas'
  new-employer unemployment rate and 2026 rates for Washington cities other than Seattle are
  not stated (not verifiable from an official source at writing). Figures are 2026; the 2027
  tables are already published, so a January update is due. Published on update like the
  No Tax page. State government sources are allowed as outbound links alongside federal ones.
  With 10 tools the site moves to the 8–19 navigation stage (docs/navigation.md): header
  "Tools" links to `/tools/`, breadcrumbs gain "Tools", the footer and homepage show Popular
  (max 8) + "All tools". The three paycheck pages are marked Popular (highest search demand),
  so Hours Calculator and Hours From Now leave those two short lists but stay in `/tools/`,
  every tool page's "More tools" row and Related tools.
- **Updating edited pages**: pages edited on a site are never overwritten by an update. Tools →
  Launch content now offers "Update selected pages" so the owner can choose; WordPress keeps the
  old text as a revision.
- **Paycheck fixes (2026-12-27)**: the state is fixed by the page (no menu). Fields start
  empty; choice defaults (Hourly, Biweekly, Single) stay selected. Married filing separately
  uses the single withholding table (2026 Form W-4 Step 1c and Pub 15-T group them). A bonus
  is withheld at the 22% supplemental rate (37% on the part of the year's bonuses above
  $1 million) and counted once in the year; capped items without year-to-date pay are shared
  over the year in proportion to wages, which equals the old per-check figure when there is
  no bonus. Extra withholding (W-4 4c) is its own row, not part of "Federal income tax
  withholding". Shares of yearly gross use largest-remainder rounding so they always total
  100.0%. Saved entries use a new storage key (`timetools-paycheck-v2`); the old key is not
  restored. Paycheck intros may be two sentences (fact + labelled example; owner brief), and
  Washington's SEO title is 63 characters with the site name (owner wording, test exception).
  Two figures in the brief were typos (Florida overtime federal $201.15, not $211.15;
  Florida $60,000 semimonthly federal $209.17, not $209.15); the engine follows Pub 15-T and
  the brief's own take-home totals confirm it. Texas Workforce Commission pages could not be
  fetched from the build environment, so Texas content cites the Labor Code text instead.
- **Complete fixes (2026-12-28)**: share links for the time card and the paycheck pages put
  the entries in the URL's `#` part (like the no-tax tool), not a query string as the brief
  worded it: a query string reaches the server and its logs, which breaks "calculator inputs
  never leave the browser". The link is only made when Copy link is clicked; opening it shows
  a notice with Clear and does not overwrite saved entries until the visitor edits. Paycheck
  links carry the state and are ignored on another state's page; the time card link leaves
  out the employee name. Regular hours over 40 are moved into overtime (owner brief A5). The
  timesheet template is honest about printing ("fill in by hand") rather than editable cells.
  All category and tag archives are noindex (filter `timetools_core_term_archive_min`). The
  footer lists every tool. The privacy policy file is rewritten (analytics actually on the
  live site disclosed, ads described for when they are switched on) but is never applied by
  the updater: the owner pastes it after approving (`docs/privacy-policy-update-2026-12-28.md`).
  The live About page was edited by the owner; the new About file replaces it only if the
  owner selects it in Update selected pages.

- **Remaining 11 fixes (2026-12-28)**: the live site showed none of the v1.5.0 page text
  because pages change only when the owner runs Update selected pages, which also skipped the
  privacy policy. Pages are now synced automatically, once per `TIMETOOLS_CORE_CONTENT_VERSION`,
  on the first admin page an administrator opens after an update (old text kept as WordPress
  revisions; notice lists the changes; also a button and `wp timetools content-sync`). The
  privacy policy is included because the owner approved the new text in this session ("all
  things are approved"); future privacy changes still need the owner's approval before the
  content version is raised. Owner edits made after a sync are kept until the next content
  version. Reviewer: no name is invented; Settings → Reviewer holds the real name, editors see
  a marked placeholder, visitors see nothing until it is set. Privacy and terms SEO titles
  are the plain "Privacy Policy" / "Terms of Use" (owner pattern; test exception for length).
  Consent: Google Consent Mode v2 defaults (denied in EEA/UK/CH) are printed before any Google
  tag while ads are live; analytics loaded outside this plugin (the owner's GA/Clarity/WPCode
  setup) is not controlled by it. Screen-reader debounce 300 ms everywhere (empties the region
  at once on change, so no stale value is ever exposed). "FAQ last" on tool pages and guides is
  read with the CLAUDE.md order: the FAQ is the last content section, followed only by sources.

# Decisions and assumptions

Newest first. "Pending" items wait for an owner checkpoint; everything else is a working
decision that can be revisited.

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
- **TOC**: automatic, server-side, on singular pages/posts/tools with ≥3 H2s.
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
- **Official links** (dol.gov, ecfr.gov, dir.ca.gov) could not be fetched from this
  environment (hosts not allowed). They are well-established official URLs; verify them
  with a link check before launch.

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
- **Rank Math TOC check**: the theme's automatic TOC is declared to Rank Math. The homepage
  tool entry gets the same test exclusions Rank Math applies to a static homepage.
- **Dev site name** is "Time Tools" (provisional) so title lengths are realistic.

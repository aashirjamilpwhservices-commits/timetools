# CLAUDE.md — project rules for every session

This repository holds a brand-neutral **Time & Hours calculator website** for WordPress
(US audience): one custom theme + one custom Tools plugin, with Rank Math SEO (free).
The full approved brief is supplied by the owner as an upload (it holds private keyword and
competitor strategy, so it is **never committed** to this public repository; `docs/brief.md`
is git-ignored if you keep a working copy there). Read it before any feature work; if it is
not in the session, ask the owner to attach it.
Assumptions go in `DECISIONS.md`; progress goes in `STATUS.md` (keep both short and current).

## Working model (cloud-only)
- All work happens in Claude Code cloud sessions. **GitHub is the single source of truth.**
- The owner keeps no local project files and runs no local tools. **Never ask the owner to
  create local folders or run local commands.**
- WordPress testing runs in the cloud session or GitHub Actions with WordPress Playground
  (`bin/playground.sh`). No Docker, no local install.
- Cloud environment: use the approved **"timetools"** environment (allows wordpress.org,
  api.wordpress.org, downloads.wordpress.org, downloads.w.org, playground.wordpress.net).
  Node's built-in fetch needs `NODE_USE_ENV_PROXY=1` behind this environment's proxy
  (`bin/playground.sh` sets it).

## Permanent slugs (never change after first release)
<!-- Approved by the owner at Checkpoint 1 (2026-12-16). -->
| Item | Value |
|---|---|
| Theme folder / text domain | `timetools-theme` |
| Plugin folder / text domain | `timetools-core` |
| PHP prefix (functions, options, hooks, constants) | `timetools_` / `TIMETOOLS_` |
| CSS/JS handle prefix | `timetools-` |
| Tool post type key | `timetools_tool` |
| Git tag prefixes | `theme-vX.Y.Z`, `plugin-vX.Y.Z` |
| Release ZIPs | `timetools-theme.zip`, `timetools-core.zip` (top folder = slug) |

Source paths: `wp-content/themes/timetools-theme/`, `wp-content/plugins/timetools-core/`.

## Responsibilities
- **Theme**: appearance, layout, navigation, templates, design tokens, shared components.
  The theme **never** contains calculator logic.
- **Tools plugin**: tool post type, tool registration, tool rendering, calculator logic,
  conditional asset loading (a tool's JS/CSS loads only on that tool's page).
- **Rank Math (free)**: titles, meta, canonicals, sitemap, schema, breadcrumbs. Never build
  a parallel sitemap or metadata system. No Rank Math Pro dependency.

## Non-negotiables
- Zero third-party requests on a normal page view. Poppins is self-hosted WOFF2 in the
  theme; icons are Google Material Symbols as self-hosted inline SVG/sprite. No Google
  Fonts, no CDNs, no hard-coded analytics.
- Shared components are built once and reused everywhere (FAQ accordion, card,
  button, form field, callout, table, breadcrumb, result panel). New variant → add it to
  the design system and `docs/components.md`.
- Calculations: pure JS module, no DOM, **integer minutes internally**. Calculator inputs
  **never leave the browser** (localStorage only; never sent to a server or the database).
- No hard-coded domain or brand name. Use WordPress URL APIs. No trademarked names
  (ADP, QuickBooks, Clockify, Homebase, etc.) in brand, titles, headings or URLs.
- Build only Phase 1 scope (see brief Part 3). No Phase 2 pages, stubs, or links to them.
- **Owner override (2026-12-16):** the brief's "Rank Math 90+" target is removed. Never
  lengthen content, add filler or raise keyword density to chase the score; report actual
  scores. Details and per-page scores: `DECISIONS.md`.
- **Light and dark mode (owner, 2026-12-17):** every component and page supports both, using
  the colour tokens only (no hard-coded colours). New tokens get a light and a dark value
  (`light-dark()` in `01-tokens.css`) that pass WCAG AA. Check both screenshot sets
  (`test-results/screenshots/light/` and `/dark/`). Details: `docs/design-system.md`.
- **Niche (owner, 2026-12-17):** strictly Time & Hours. Calculators, converters and templates
  only when the topic is time, hours, shifts, timesheets or pay-time. Never add an unrelated
  tool; if the owner asks for one, warn first.
- **No table of contents (owner, 2026-12-17):** the site has no TOC component and no
  "On this page" sidebar. Every page is one centred column. Blog and plain pages keep the
  reading width (`--tt-width-prose`). **Tool pages are edge to edge (owner, 2026-12-22):**
  breadcrumb, header, tool, More tools row, text, author line and related tools all share one
  column (`--tt-width-tool`; the time card page `--tt-width-tool-wide`). Headings keep their anchor IDs
  (`inc/anchors.php`, same algorithm as before) so existing `#section` links keep working.
- **Tool first (owner, 2026-12-17, updated 2026-12-21):** every tool page, through the shared
  template, shows breadcrumbs (if any) → H1 → one intro sentence (the entry's excerpt) →
  trust badges → the tool → a "More tools" link row → how to use, method, examples, FAQ,
  sources → author and full last-updated date → related tools. No summary boxes ("What this
  tool does", "How to use it", "What's included") above or around the tool. The tool's H2
  never repeats the H1. The tool's first inputs must be on the first screen at 1280 and
  1440 and right below the header on phones (tested in `layout.spec.js`, `tool-page.spec.js`).
- **Ads (owner, 2026-12-21):** AdSense is prepared but off (Settings → Ads in the plugin). While
  off, the zero-third-party rule holds. Ad slots only below a tool, between content sections
  and above the footer; never above or inside a tool's form. The privacy policy is never
  changed automatically: a new policy needs the owner's approval (`docs/privacy-policy-adsense-draft.md`).
- **One control, one job:** a link only navigates; a menu button only opens/closes its list.
- **Crawlable navigation:** every navigation, dropdown, footer, card and related link is a real
  `<a href>` in the server-rendered HTML (dropdown links in the markup, hidden until opened), so
  crawlers and AI bots reach every tool without JavaScript or hover. Descriptive anchor text.
  No orphan tools.
- New components use design tokens, Material Symbols (Outlined, self-hosted SVG) and support
  light and dark mode.
- Vanilla JS only (no jQuery, no front-end frameworks). WordPress coding standards,
  prefixed everything, sanitize input, escape output, nonces + capability checks.

## Tests and checks
```bash
npm ci                       # dev dependencies only (never shipped in release ZIPs)
npm run test:unit            # node --test on tests/unit (calculation engine)
npm run lint:php             # php -l on every PHP file
bin/playground.sh            # WordPress Playground on http://127.0.0.1:9400
npm run test:e2e             # Playwright, in light AND dark mode: screenshots at
                             # 360/390/768/1024/1280/1440, overflow, console errors, alt
                             # text, labels, CLS, axe (incl. contrast), theme toggle
```
`test:e2e` starts Playground itself (see `playwright.config.js`). Review the screenshots in
`test-results/screenshots/` yourself, fix, re-run. The PR workflow
(`.github/workflows/pr-checks.yml`) runs the same checks and uploads screenshots.

## Git rules
- Never commit secrets, tokens or credentials (GitHub tokens live only in `wp-config.php`
  constants on the server, never in the repo).
- Never force-push, delete branches/tags/releases, or rewrite published history.

## Release rule (word for word from the brief)

> Never bump a version, open a release pull request, merge a release, or publish a release on your own initiative.
> When changes are complete, tested, and ready, ask the owner one plain question naming the package and version, e.g. "Release now? Theme v1.2.0 — 3 changes. Plugin unchanged."
> Only after the owner answers yes in this session: run tests, bump the version, update the changelog, commit, open the release PR, and merge it if this environment allows (otherwise give the owner the PR link to merge). Then confirm the GitHub Actions release succeeded and report the release link.
> A "yes" covers that one release only, never future ones. If the owner says no or asks for changes, do not release.
> Never force-push, delete tags, branches, or releases, or rewrite published history. If a release is wrong, publish a new patch version.

# Status

**Current phase:** Phase 3 — Phase 1 pages and tools. Checkpoint 2 approved 2026-12-16
(design system, layouts, deep-teal brand colour).

## Done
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
  only, nothing stored). Content lives in `content/` (HTML + `manifest.json` with Rank Math
  title/description/focus keyword) and is imported by `dev/import-content.php`: homepage
  text, 3 Phase 1 pages, about/contact/privacy/terms, 3 launch posts (+ the guide page),
  4 WebP diagrams. Tables are keyboard-scrollable on phones.
- Verified: unit 58/58; `php -l` clean; PHPCS clean; Playwright 118/118 (layout of 16 URLs
  at 6 widths, navigation, calculator, converter, template print, contact delivered /
  honeypot / too fast / rate limit / invalid, one H1 + TOC + FAQ schema equal to visible
  FAQs, axe, zero third-party requests).

## Next
- Checkpoint 3: owner reviews the working calculator and pages.
- Phase 4: Rank Math score check per page, WebApplication/Organization/WebSite schema,
  llms.txt, security headers, content export for the live site, check official links.
- Before Phase 5: GitHub updater, `release.yml`, `bin/bump-version`.

## Not done yet / notes
- PR workflow not yet run on GitHub (runs on the first pull request).
- Owner to supply: site brand name and the publisher/author name for About and bylines.
- Owner: switch GitHub default branch to `main` (Settings → General → Default branch).

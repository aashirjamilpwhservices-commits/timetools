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
- Verified: unit 50/50; `php -l` clean; PHPCS clean; Playwright 75/75 (layout at 6 widths,
  navigation, calculator behaviour, saving/clearing, CSV, print, axe on the filled
  calculator, zero third-party requests, no requests sending calculator data).

## Next
- Phase 3 remaining: homepage content, Military Time Chart + converter, guide, template
  page, supporting pages, contact form, 4 blog posts, and a way to deliver page content to
  the live site. Then Checkpoint 3 (owner reviews the working calculator).
- Before Phase 5: GitHub updater, `release.yml`, `bin/bump-version`.

## Not done yet / notes
- PR workflow not yet run on GitHub (runs on the first pull request).
- WebApplication/Organization schema, security headers, llms.txt: Phase 4.
- Owner: switch GitHub default branch to `main` (Settings → General → Default branch).

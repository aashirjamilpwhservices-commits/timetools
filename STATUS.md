# Status

**Current phase:** Phase 2 complete — waiting for **Checkpoint 2** (owner approves the
design system, first layouts and a brand colour). See `docs/checkpoint-2.md`.

## Done
- Phase 0: cloud environment, WordPress Playground dev site with Rank Math (free),
  project rules, test tooling, PR workflow.
- Checkpoint 1 approved (public repo, slugs as proposed).
- Phase 2: theme `timetools-theme` (templates, design tokens, shared components,
  responsive navigation, self-hosted Poppins and icons, front-end cleanup) and plugin
  `timetools-core` (tool post type, registry, shortcodes, per-page assets, homepage tool
  routing, admin settings, Time Card Calculator shell). Docs: `docs/components.md`,
  `docs/design-system.md`, `docs/adding-a-tool.md`. Changelogs and `.distignore` per package.
- Verified: unit 2/2; `php -l` clean; PHPCS (WordPress) clean; Playwright 66/66 (10 pages ×
  6 widths + navigation, keyboard, routing, per-page assets, zero third-party requests).

## Next
- After Checkpoint 2: Phase 3 — competitor re-check, Time Card Calculator (engine + UI +
  unit tests), Military Time Chart + converter, guide, template page, supporting pages,
  contact form, 4 blog posts, and a way to deliver page content to the live site.
- Before Phase 5: GitHub updater, `release.yml`, `bin/bump-version`.

## Not done yet / notes
- PR workflow not yet run on GitHub (runs on the first pull request).
- WebApplication/Organization schema, security headers, llms.txt: Phase 4.
- Owner: switch GitHub default branch to `main` (Settings → General → Default branch).

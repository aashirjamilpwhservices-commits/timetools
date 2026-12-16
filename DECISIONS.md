# Decisions and assumptions

Newest first. "Pending" items wait for an owner checkpoint; everything else is a working
decision that can be revisited.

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

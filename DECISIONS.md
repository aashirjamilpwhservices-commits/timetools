# Decisions and assumptions

Newest first. "Pending" items wait for an owner checkpoint; everything else is a working
decision that can be revisited.

## 2026-12-16 — Checkpoint 1

- **Approved** (owner chose "Make repo private", accepting the rest of
  `docs/phase-1-proposal.md`): permanent slugs as listed in `CLAUDE.md`; one repository with
  tag prefixes `theme-v` / `plugin-v`.
- **Repository goes private.** The owner switches visibility in GitHub settings (this
  session's proxy refuses repository-settings writes). Consequences:
  - The WordPress updater needs a read-only fine-grained GitHub token (Contents: read, this
    repo only), stored only as a constant in the server's `wp-config.php`
    (`TIMETOOLS_GITHUB_TOKEN`), never in the repo, HTML, JS, REST responses or logs. It is
    used for both the release list and the ZIP download.
  - Once the repo is confirmed private, the owner's brief is committed at `docs/brief.md`
    so every session can read it. Until then it stays git-ignored.
  - A playground.wordpress.net preview link cannot download ZIPs from a private repo; owner
    previews go through staging, or a ZIP the owner uploads to Playground in the browser.
  - GitHub Actions on a private repo uses the account's included minutes (2,000/month on the
    free plan); the PR checks take a few minutes per run.

## 2026-12-16 — Phase 0

- **Cloud environment**: the owner approved a personal "timetools" cloud environment
  allowing wordpress.org, api.wordpress.org, downloads.wordpress.org, downloads.w.org and
  playground.wordpress.net (needed by WordPress Playground and the Rank Math install).
- **Node proxy**: Node's built-in fetch ignores `HTTPS_PROXY`; `bin/playground.sh` sets
  `NODE_USE_ENV_PROXY=1` (Node ≥ 22.21). Harmless in GitHub Actions.
- **Brief not committed**: the repository is public and the brief contains private keyword
  volumes, KD values and the competitor list. It is git-ignored at `docs/brief.md` and
  supplied by upload per session. (Pending owner confirmation at Checkpoint 1.)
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

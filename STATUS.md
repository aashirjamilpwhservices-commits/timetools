# Status

**Current phase:** Checkpoint 1 approved (private repo). Waiting for the owner to switch the
repository to private; then commit the brief and start Phase 2.

## Done
- Phase 0: repository connected (push to working branch; `main` created); cloud
  environment "timetools" approved; WordPress Playground dev site with Rank Math (free) and
  sample content (`bin/playground.sh`); `CLAUDE.md`, `DECISIONS.md`, `STATUS.md`;
  unit-test runner, PHP lint, Playwright layout checks (10 pages × 6 widths: screenshots,
  overflow, console errors, alt text, labels, CLS, axe, broken links); PR workflow
  `.github/workflows/pr-checks.yml`.
- Verified in this session: unit tests 2/2 pass; `php -l` clean; Playwright 60/60 pass
  against the default WordPress theme (baseline before our theme exists); Rank Math
  canonical, JSON-LD and sitemap (post/page/category) render.

## Next
- After Checkpoint 1: Phase 2 foundation (theme, Tools plugin, post type, templates,
  design tokens, navigation), then Checkpoint 2.

## Not done yet / notes
- PR workflow not yet exercised on GitHub (runs on the first pull request).
- Release workflow (`release.yml`), version-bump script and updater: Phase 2+ (brief Part 9).
- PHPCS: Phase 2. Featured images on sample posts are flat placeholder WebP graphics.
- Owner: in GitHub Settings → General, switch the default branch to `main` and change
  visibility to private (Danger Zone → Change repository visibility).

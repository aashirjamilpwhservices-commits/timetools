# Releases and Dashboard updates

The theme (`timetools-theme`) and the plugin (`timetools-core`) are versioned and released
separately from this one repository. WordPress shows new releases in **Dashboard → Updates**,
like any other theme or plugin.

## How a release happens

1. When changes are ready, Claude asks the owner one question, for example
   "Release now? Theme v1.1.0 — 3 changes. Plugin unchanged."
2. Only after a "yes": tests run, `bin/bump-version theme 1.1.0` sets the version everywhere
   and moves the changelog's "Unreleased" entries under it, and a pull request
   "Release timetools-theme v1.1.0" is opened against `main` (merged by Claude if allowed,
   otherwise the owner clicks Merge).
3. On the push to `main`, `.github/workflows/release.yml` publishes every package whose version
   is new: it creates the tag (`theme-v1.1.0` / `plugin-v1.1.0`), builds the ZIP (top folder =
   slug, dev files left out by `.distignore`) and creates the GitHub Release with the
   changelog section as its notes. Nothing is published when no version changed. Mismatched
   versions, or a version lower than the last release, stop the workflow with an error.

Version locations, kept in step by `bin/bump-version` and checked by `node bin/release.mjs check`
on every pull request:

| Package | Where the version is |
|---|---|
| Theme | `style.css` header, `TIMETOOLS_THEME_VERSION` in `functions.php`, `CHANGELOG.md`, tag |
| Plugin | main-file header, `TIMETOOLS_CORE_VERSION`, `readme.txt` "Stable tag", `CHANGELOG.md`, tag |

## How WordPress finds updates

- Each package's `Update URI` header names the repository. WordPress.org never offers a
  different package with the same name.
- Twice a day, and whenever someone clicks **Check again**, WordPress asks GitHub for the release
  list. The theme looks only at `theme-v*` releases and the plugin only at `plugin-v*`. Drafts,
  prereleases and releases without the ZIP are ignored. The answer is cached for 6 hours, or
  1 hour after an error, so visitors' page views never contact GitHub.
- **Update now** uses the normal WordPress updater. Before anything is replaced, the downloaded
  package is checked: the main file must be there, and a wrongly named top folder is renamed to
  the slug. A bad package is refused and the installed version keeps working.
- Settings, pages, posts, tool entries and Rank Math data live in the database and are not
  touched by an update. Neither package changes the database during an update.
- If GitHub is unreachable or its hourly limit is reached, no update is offered and a short
  notice appears on the Updates, Plugins or Themes screen. The site itself is unaffected.

## Connecting the repository

Nothing is needed for this public repository: the `Update URI` header already points to it, and
GitHub needs no token for public releases (60 checks an hour per server; caching uses a few a
day).

Optional settings, added to `wp-config.php` on the server only (never to the repository):

```php
// Use a different repository ("owner/name"), e.g. after moving or renaming it.
define( 'TIMETOOLS_GITHUB_REPO', 'owner/name' );

// Only if the repository becomes private: a fine-grained, read-only token
// (Contents: Read-only) for this one repository.
define( 'TIMETOOLS_GITHUB_TOKEN', '…' );
```

The token is sent only to GitHub. It is never stored in the database or shown on any screen.
The private-repository download path has not been tried against a real private repository.
Test it on staging before relying on it.

## Backup and recovery

- Before updating a live site, make a backup with your host's backup tool or a backup plugin
  (files and database).
- WordPress keeps a temporary copy of the old version during an update and puts it back if the
  update fails part-way (WordPress 6.3 and later).
- If a release turns out to be wrong, publish a new patch version with the fix. Tags and releases
  are never deleted or replaced. To go back by hand: Plugins → Add New → Upload Plugin (or
  Appearance → Themes → Add New → Upload Theme), choose the earlier release's ZIP from GitHub,
  and confirm "Replace current with uploaded". Content and settings are kept.

## How this is tested

`npm run test:update` starts a separate WordPress Playground, installs both packages from
release ZIPs built from the checkout, and stands in for GitHub with `dev/mu-github-mock.php`.
It checks:

- detection, with decoy releases ignored;
- the release-notes windows;
- network, rate-limit, not-found and bad-response handling;
- an invalid package being refused;
- a wrongly named folder being corrected;
- plugin-only and theme-only updates through Dashboard → Updates, with all settings compared
  before and after;
- plugin deactivation and reactivation, and switching to a default theme and back.

The real GitHub path (release workflow, then an update on a live site) is checked on staging
after the first approved release.

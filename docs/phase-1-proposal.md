# Phase 1 proposal — scope, architecture, slugs, repository (Checkpoint 1)

## 1. Scope confirmation (no changes from the brief)

Built in this release, and nothing more:

| # | Page | URL | Focus keyword |
|---|---|---|---|
| 1 | Time Card Calculator (main tool) | `/` | time card calculator |
| 2 | Military Time Chart (+ small converter) | `/military-time-chart/` | military time chart |
| 3 | What Is a Timesheet (guide; also listed in the blog) | `/what-is-a-timesheet/` | what is a timesheet |
| 4 | Timesheet Template (printable weekly + biweekly) | `/timesheet-template/` | timesheet template |
| – | About Us, Contact, Privacy Policy, Terms | `/about-us/` `/contact/` `/privacy-policy/` `/terms/` | – |
| – | Blog index | `/blog/` | – |
| – | Post: How to Calculate Overtime Pay | `/how-to-calculate-overtime-pay/` | how to calculate overtime pay* |
| – | Post: Lunch Break Rules at Work | `/lunch-break-rules/` | lunch break rules* |
| – | Post: Decimal Hours Explained | `/decimal-hours-explained/` | decimal hours* |

\* Volume/KD to be confirmed by the owner in SEMrush before publishing (brief Part 3).
Phase 2 high-competition pages are **not** built, stubbed or linked.

## 2. Architecture

```
WordPress
├── timetools-theme   (custom theme: look, layout, templates, design system)
├── timetools-core    (Tools plugin: tool post type, calculators, asset loading, updater)
└── Rank Math (free)  (titles, meta, canonicals, sitemap, schema, breadcrumbs)
```

**Theme: classic PHP templates + `theme.json`.** PHP templates give full control of the
HTML (one H1, semantic markup, no unused block CSS) which matters for the PageSpeed 100
target; `theme.json` gives the block editor the same fonts, colours and spacing so editing
looks like the site. Unused WordPress front-end extras (emoji, global styles, unused block
CSS) are removed with standard hooks.

**Tools plugin**
- Post type `timetools_tool` (`show_in_rest`, editable title/intro/how-to/FAQs, Rank Math
  compatible). A code registry maps each tool entry to its calculator module.
- **The homepage is the Time Card Calculator tool entry.** A plugin setting "Tool shown on
  the homepage" serves that entry at `/`; its own tool URL 301-redirects to `/` so there is
  exactly one URL. Rank Math compatibility of this is verified in Phase 2; if Rank Math
  mishandles it, the fallback is a normal static front page that embeds the tool with a
  block, with no separate tool entry (still one URL, one intent).
- Future tools get URLs under `/tools/<slug>/`. The `/tools/` directory page is built but
  stays **off (no archive, not in the sitemap)** until a second tool exists, because a
  directory listing a single tool would be a thin page.
- Military time converter: a small shortcode/block widget used inside the chart page. It is
  not a separate tool page.
- Calculator engine: pure JavaScript module, integer minutes, no DOM, no network, unit-tested
  with Node's built-in test runner. UI code is separate from the engine. Assets are
  enqueued only where the tool or shortcode is present.
- Shortcode `[time_card_calculator]` provided too (assets still load only where used).

**Blog**: standard WordPress posts. The "What Is a Timesheet?" guide stays one page at
`/what-is-a-timesheet/`; the blog index shows it as a pinned card linking there, never as a
duplicate post.

**FAQs**: Rank Math's free FAQ block, styled by the theme as the shared accordion, so the
visible FAQ section and the FAQPage schema come from one source.

**GitHub updates**: small custom updater inside each package (hooks WordPress's own update
transients), listing GitHub releases filtered by tag prefix (`theme-v*` / `plugin-v*`),
ignoring drafts/prereleases, cached for several hours, optional token constant for a
private repo. No third-party library.

## 3. File and folder structure

```
timetools/                         (one repository)
├── CLAUDE.md  DECISIONS.md  STATUS.md  README.md
├── wp-content/
│   ├── themes/timetools-theme/
│   │   ├── style.css  functions.php  theme.json  CHANGELOG.md  .distignore
│   │   ├── inc/            (setup, assets, design-tokens, components, seo-helpers, updater)
│   │   ├── templates/      (front-page, single-timetools_tool, archive, single, page,
│   │   │                    search, 404, partials/components)
│   │   ├── assets/css/     (tokens.css, base, components, print.css)
│   │   ├── assets/fonts/   (Poppins 400/500/600 WOFF2 Latin + OFL.txt)
│   │   └── assets/icons/   (Material Symbols Outlined SVG sprite: only icons used)
│   └── plugins/timetools-core/
│       ├── timetools-core.php  CHANGELOG.md  readme.txt  .distignore
│       ├── includes/       (post-type, tool-registry, rendering, assets, shortcodes,
│       │                    contact-form, headers, llms-txt, updater)
│       └── tools/
│           ├── time-card-calculator/  (engine.js, ui.js, tool.css, template.php)
│           └── military-time-converter/
├── dev/        (Playground blueprint + setup; never shipped)
├── tests/      (unit/ engine tests; e2e/ Playwright checks)
├── bin/        (playground.sh, php-lint.sh, bump-version)
├── docs/       (developer docs, components.md, deployment.md)
└── .github/workflows/  (pr-checks.yml now; release.yml in Phase 2)
```

## 4. Permanent slugs (never change after the first release)

| Item | Proposed value |
|---|---|
| Theme folder and text domain | `timetools-theme` |
| Plugin folder and text domain | `timetools-core` |
| PHP prefix (functions, options, hooks) / constants | `timetools_` / `TIMETOOLS_` |
| CSS/JS handle prefix | `timetools-` |
| Tool post type key | `timetools_tool` |
| Future tool URL base | `/tools/` |
| Git tag prefixes | `theme-vX.Y.Z`, `plugin-vX.Y.Z` |
| Release ZIPs | `timetools-theme.zip`, `timetools-core.zip` |

The display names ("Time Tools Theme", "Time Tools Core") can change once the brand is
chosen; the slugs above never do.

## 5. Repository recommendations

- **One repository with tag prefixes** (recommended, matches the brief's default). The repo
  already exists: `timetools`.
- **Private repository — owner's decision at Checkpoint 1** (was public when proposed).
  The updater uses a read-only token in `wp-config.php`; the brief can live in the repo.
  Original recommendation, kept for the record: public repository. The WordPress updater works with
  no token. Consequence: the owner's brief must not be committed, because it reveals the
  keyword volumes, KD values and competitor list. It stays git-ignored and is attached per
  session. (Alternative: make the repo private, store a read-only token in `wp-config.php`
  on the server, and the brief can then live in the repo.)
- **Default branch**: switch to `main` in GitHub settings (GitHub picked the working branch
  because it was pushed first).
- Optional: protect `main` so changes arrive only through pull requests.

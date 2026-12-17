# Handover guide

Everything about the site in one place. Most tasks happen in the WordPress dashboard and need no
code; the few that need a developer say so.

| Topic | Where |
|---|---|
| What was built, who does what, editing tool pages | This page |
| Installing, publishing posts, FAQs, caching | [`publishing.md`](publishing.md) |
| Releases, Dashboard updates, GitHub connection and token | [`releases-and-updates.md`](releases-and-updates.md) |
| Adding a calculator; currency for money tools | [`adding-a-tool.md`](adding-a-tool.md) |
| Design tokens and shared components | [`design-system.md`](design-system.md), [`components.md`](components.md) |
| Decisions and reasons | [`../DECISIONS.md`](../DECISIONS.md) |
| Latest test results | [`qa-report.md`](qa-report.md) |

## 1. What was built

- **Time Card Calculator** (the homepage). It covers:
  - weekly and biweekly cards, up to four weeks;
  - up to 4 shifts a day, with breaks entered as minutes or as lunch punches;
  - overnight shifts and rounding to 5, 6, 10 or 15 minutes;
  - federal, California, custom or no overtime, plus an optional gross-pay estimate;
  - totals in decimal and h:mm, a printable PDF timesheet with signature lines, and CSV export;
  - 12- or 24-hour time, saved in the visitor's browser only.
- **Military Time Chart** with a two-way converter.
- **Timesheet Template**: weekly or biweekly, printable.
- **What Is a Timesheet?** guide.
- **Blog** with three launch posts (overtime pay, lunch break rules, decimal hours). The
  timesheet guide is the fourth launch article.
- **About, Contact (form), Privacy Policy and Terms.**
- **Theme `timetools-theme`:** layout, navigation, templates, design system, self-hosted
  Poppins and icons, print styles.
- **Plugin `timetools-core`:**
  - the tools, the contact form and the launch-content installer;
  - schema and sitemap additions for Rank Math, `/llms.txt`, security headers;
  - updates from GitHub.
- **Rank Math SEO (free)** handles titles, descriptions, canonicals, the sitemap, breadcrumbs
  and schema.

## 2. Theme vs plugin

| Theme (`timetools-theme`) | Plugin (`timetools-core`) |
|---|---|
| How the site looks: header, menu, footer, page and post layouts, colours, fonts, icons, table of contents, FAQ look, breadcrumbs, print styles | What the tools do: the Tools post type, the calculators and their logic, loading tool files only on their pages, contact form, launch content, schema and sitemap additions, `/llms.txt`, security headers |
| Never contains calculator logic | Works with any theme. Switching themes keeps the tools working |

Each package updates on its own. Updating one never needs the other reinstalled.

## 3. Editing tool-page text

All page text, apart from the calculators themselves, is ordinary WordPress content.

| Page | Where to edit |
|---|---|
| Homepage: Time Card Calculator | **Tools → All tools → Time Card Calculator** |
| Military Time Chart | **Pages → Military Time Chart** |
| Timesheet Template | **Pages → Timesheet Template** |
| Everything else | **Pages** or **Posts** |

In the editor you'll see a few kinds of content:
- **Normal blocks:** intro text, the "What this tool does / What's included" block, guides,
  tables and images. Edit them freely.
- **One shortcode line** shows the tool where it appears on the page:
  - `[time_card_calculator]`
  - `[military_time_converter]`
  - `[timesheet_template]`
  - `[timetools_contact_form]`

  Move the line to move the tool. Deleting it removes the tool from the page.
- **One "FAQ by Rank Math" block** at the end. It produces the visible FAQ and the FAQ schema.
  See `publishing.md` §3.
- **The calculator's own labels**, such as field names and buttons, are in code. Changing them
  is a developer task: `tools/<tool>/template.php` in the plugin, then a release.

Which tool is the homepage is set in **Settings → Reading → Tool shown on the homepage**.
**Rank Math** (in the editor sidebar) holds each page's SEO title, description and focus
keyword.

## 4. Brand step (at the end, as agreed)

The brand name, logo, favicon and final colours are chosen when the product is finished.
Nothing in the code hard-codes the current placeholder ("Time Tools"). When the brand is
chosen:

1. **Settings → General:** set the Site Title. It appears in the header, page titles, schema,
   `llms.txt` and the footer.
2. **Rank Math → Titles & Meta → Local SEO / Knowledge Graph:** set the organization name
   and logo.
3. **Appearance → Customize → Site Identity:** set the site icon (favicon).
4. **Developer task, one release:** a logo upload in the header (the clock icon is a
   placeholder), and the final colours. Colours change in one place,
   `assets/src/css/01-tokens.css` (`--tt-accent-*`).
5. **Users → Profile:** set the display name used in bylines (now "admin" on the dev site).

## 5. Moving to the final domain

Nothing contains a hard-coded domain: every link is built by WordPress, and the release ZIPs
work on any domain.

1. Install on the new domain (`publishing.md` §1), or move the existing site with your host's
   migration tool. If you move an existing site, make a full backup first, then have the host,
   or a search-and-replace plugin, change the old address to the new one in the database.
2. **Settings → General:** both addresses use the new `https://` domain.
3. **Settings → Permalinks:** press Save once (refreshes the URLs).
4. **Rank Math → Sitemap Settings:** open the sitemap and check it lists the new domain. Then add
   the site to Google Search Console and submit `https://<domain>/sitemap_index.xml`.
5. If the old domain was ever public, redirect every old URL to the same path on the new domain
   (301), using host settings or Rank Math → Redirections.
6. Make sure HTTPS works. The site then sends Strict-Transport-Security automatically.

Updates keep working: the GitHub connection doesn't depend on the site's domain.

## 6. Not built, and why

- **Phase 2 pages** (higher-competition tools and keywords). Kept out by the brief: no pages,
  stubs or links exist for them.
- **Ads and affiliate links.** The slots exist but stay empty and hidden until programs are
  approved (brief Part 7). Switching ads on needs their code, plus their addresses added to the
  Content-Security-Policy (`publishing.md` §5).
- **Analytics and Search Console.** You add these after launch. Nothing is hard-coded.
- **A Tools directory page (`/tools/`).** Off while there is one tool. A single setting switches
  it on once there are two (`adding-a-tool.md` step 6).
- **Rank Math Content AI and Rank Math Pro.** Not used, because the brief requires the free
  version only.
- **The brand.** Chosen at the end (section 4).

## 7. Remaining risks and decisions

- **Rank Math editor scores are 70–83, not 90+.** This is your Option 3 decision: no filler or
  extra keywords. Per-page scores are in `DECISIONS.md`.
- **The real GitHub update path is still untested.** Everything was tested with a stand-in for
  GitHub. The first approved release confirms the real workflow, and a staging site confirms
  the live update.
- **Things that depend on the host:**
  - server speed and page caching;
  - one-year cache headers for theme and plugin files;
  - email delivery from the Contact form (an SMTP plugin is recommended if mail is unreliable);
  - backups.
- **Laws change.** Overtime and break rules link to official sources. Review them about once a
  year, and when federal or California rules change. Update "last updated" only when content
  really changes.
- **Private repository.** If the repository ever becomes private, the token option is built but
  has not been tried on a real private repository.
- **Owner items:**
  - the brand (at the end);
  - the byline name;
  - the GitHub default branch set to `main`;
  - a staging site on real hosting for the final checks.

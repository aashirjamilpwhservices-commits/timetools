# Changelog — ClockMyPay Core

All notable changes to this package are documented here.
Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/). Versioning: [Semantic Versioning](https://semver.org/).

## [Unreleased]
### Changed
- Tool first: the linked tool is always printed first on tool pages (`timetools_core_the_tool_first()`), for the theme's shared template.
- Launch content: the summary boxes above the six tools ("What this tool does", "How to use it", "What's included") are gone. Useful points moved into the sections below (new "How to use" sections on Hours Calculator, Hours From Now and Time to Decimal); repeats removed. FAQs unchanged.
- Updating the plugin refreshes tool pages that were never edited on the site. Edited tool pages are kept exactly as they are and listed once in an admin notice.
- Time Card Calculator: the narrow-layout rule for the old sidebar (1024–1280px) is removed; clock-in and clock-out still stay on one row.
### Removed
- The Rank Math table-of-contents declaration (the theme no longer has a TOC).

## [1.0.0] - 2026-12-17
### Added
- Brand: plugin display name ClockMyPay Core.
- Launch content sets, only where empty: the tagline, the Site Icon, and Rank Math's Organization name, logo and default share image.
- Tool groups (Tools → Tool groups, with order) and a Tool listing box per tool: group, one-line card description, icon, sort order, Popular.
- Navigation stages from one config (`timetools_core_nav_config`): data for the header, footer, homepage and Related tools by number of published tools.
- `/tools/` (from 8 tools) and group pages `/tools/<group>/` (from 8 tools in the group) switch on by themselves: 404 + noindex, out of the sitemap and llms.txt until then; breadcrumbs by stage; one ItemList; editable heading and intro (Settings → Reading).
- Flat tool URLs; old `/tools/<slug>/` and `?timetools_tool=` addresses redirect permanently.
- The five tool pages become tool entries (existing sites: converted in place on update, content and settings kept).
- After a plugin update, a tool the site does not have yet is created as a draft (only if missing, never overwriting) and an admin notice links to it.
- Rank Math defaults set once: tools and groups in the sitemap, tools page and group titles and descriptions. 404 pages are noindex.
- Tools post type (`timetools_tool`, flat URLs `/<slug>/`), tool registry, shortcodes and per-page asset loading.
- "Tool shown on the homepage" setting (Settings → Reading): serves a tool entry at the site root; its own URL redirects there.
- Time Card Calculator: 1–4 week periods, up to 4 shifts a day, breaks or lunch punches, overnight shifts, rounding, federal/California/custom overtime, pay estimate, print/PDF timesheet, CSV export, saved in the browser only.
- Military Time converter and Timesheet Template (weekly/biweekly, printable), with aligned controls at every width.
- Time to Decimal converter (both ways, 2–4 places), Hours From Now calculator (from now or ago, custom start time, quick 1–72 hour table) and Hours Calculator (add and subtract up to 20 rows), each with its own launch page.
- Time Card Calculator: copy the time card into Excel or Google Sheets; overtime pay rate of 1.5× or 2× for the Custom rule.
- Time Card Calculator: clock-in and clock-out stay on one row next to the page's "On this page" sidebar on 1024–1280px screens.
- Tool screens follow the site's light and dark mode; printed timesheets and the timesheet preview stay light.
- Contact form: mail only, nothing stored; nonce, honeypot, time trap and rate limit.
- Launch content installer (Tools → Launch content): pages, posts, categories, images and SEO fields; never overwrites existing content.
- Rank Math integration: SoftwareApplication schema on tool pages, sitewide Organization/WebSite, sitemap fixes, table of contents recognised.
- `/llms.txt`, security headers and a Content-Security-Policy that blocks third-party scripts.
- Updates from GitHub Releases (`plugin-v*` tags) in Dashboard → Updates, with release notes, safe failure handling and package checks.

# Changelog — Time Tools Core

All notable changes to this package are documented here.
Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/). Versioning: [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added
- Tools post type (`timetools_tool`, URL base `/tools/`), tool registry, shortcodes and per-page asset loading.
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

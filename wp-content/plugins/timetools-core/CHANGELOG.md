# Changelog — ClockMyPay Core

All notable changes to this package are documented here.
Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/). Versioning: [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.6.0] - 2026-12-28
### Added
- Content sync on plugin update: the first admin page an administrator opens after an update
  brings every page, tool page and guide up to the shipped version (text, intro under the H1,
  SEO title and description), publishes missing guides, keeps URLs and statuses, saves the
  old text as a revision and shows one notice listing the changes. Also Tools → Launch
  content → "Sync all content now" and `wp timetools content-sync`.
- Settings → Reviewer: a real reviewer name and role; About and every byline show
  "Reviewed by" once saved. Until then visitors see nothing and editors see a marked
  placeholder on About.
- Google Consent Mode v2 defaults while ads are live: every Google storage type starts
  "denied" in the EEA, UK and Switzerland, printed before any Google tag.
### Changed
- Sticky bars (paycheck, time card, hours calculator) share one helper: shown only with a
  real result, never over the first field rows, the focused field or the Clear/Copy/Print
  buttons; no fade (fully opaque or hidden); a focused field is scrolled clear of the bar.
- Screen-reader summaries share one helper (all tools): the old text is removed at once when a
  result changes and the current result is written after a 300 ms pause (was 600–700 ms), so
  it never names a value that is no longer on screen; Clear, errors and messages are at once.
- Social Security line: "On 2026 wages up to $184,500." always; with averaging, "Spread evenly
  across the year up to the $184,500 cap. Enter year-to-date pay for an accurate single paycheck."
- Time card: Clock in and Clock out side by side from 768px wide; on phones Pay period and
  First day side by side, a one-line tool title and hint, so the first day row is on the first
  screen at 768x473, 856x473, 360x740, 390x844 and 430x932.
- Content: About adds the No Tax on Overtime method (IRS FS-2026-13), a disclaimer and the
  reviewer line; the No Tax intro says that for 2026 only the W-2 box 12 code TT amount counts;
  privacy and terms SEO titles are "Privacy Policy" and "Terms of Use"; shorter homepage intro.
### Fixed
- Pages WordPress saved again without changes are no longer counted as owner-edited: content
  comparisons and fingerprints use WordPress's block serialization and post filter.

## [1.5.0] - 2026-12-28
### Changed — paycheck calculators
- Regular hours over 40 are counted as overtime ("Hours over 40 are calculated as overtime
  below."); on leaving the field the form shows the split (for example 40 + 5).
- Saved entries are kept per state; a first visit to another state's page starts empty.
  "Showing your last entries" appears only when something was restored.
- "Other" overtime multiplier is marked required and shows an inline error when empty.
- Social Security cap note: "Spread evenly across the year. Enter year-to-date pay for an
  accurate single paycheck." Rounding note only when the yearly total differs.
- Sticky result bar is fully opaque, keeps focused fields visible, hides while the
  Clear/Copy/Print buttons are on screen and respects the phone's safe area.
- Optional details hint names bonus too. Disabled Print/Copy look disabled.
- New "Copy link": the entries travel in the link's # part (never sent to the server);
  a link for another state is ignored.
### Changed — other tools
- Time card: "Showing your last entries" banner with Clear; a note when the week has not
  started yet; a break longer than the shift says so; Copy link; export buttons look
  disabled until there are hours; the screen-reader summary mentions entries to fix.
- Hours calculator: errors at the row and at the total (no row is dropped silently);
  90 minutes become 1:30; a total bar on narrow screens; guidance when empty.
- Military time converter: converting either way fills both boxes; one spoken summary.
- Time to decimal: "e.g. 8:20" / "e.g. 8.33" placeholders and an instruction when empty.
- Timesheet template: "Print a timesheet to fill in by hand" with a link to the time card
  calculator for typed hours.
### Added
- `[timetools_tool_list]` (every published tool, built from the tool entries) and
  `[timetools_authors]` (names and WordPress profile bios of the people who publish).
- Shared notice component for restored entries (theme `.tt-tool-notice`).
- Two guides: "How to Read a Pay Stub" and "No Tax on Overtime Explained".
### Changed — SEO and content
- Every category and tag archive is noindex, follow and left out of the sitemap.
- Launch content (applied only with Tools → Launch content → Update selected pages):
  homepage, Texas, Florida, Washington, no tax on overtime, overtime guide, military time
  chart (title "Military Time Chart & Converter 0000–2359", two new FAQs), About, Terms;
  new posts how-to-read-a-pay-stub and no-tax-on-overtime-explained. The privacy policy file
  is updated but never offered by the updater: it needs the owner's approval.

## [1.4.0] - 2026-12-27
### Changed — paycheck calculator (Texas, Florida, Washington)
- No state menu: each page always calculates for its own state.
- Fields start empty with grey "e.g." examples. Hourly, Biweekly and Single stay selected.
  The result says "Enter your pay to see your take-home pay." until your pay is in; rows
  show "—", never $0.00. The result updates as you type and never shows an old figure.
- Labels name their units (for example "Hourly rate ($ per hour)", "Yearly salary ($ per
  year, before taxes)"). "Regular hours per week (up to 40)" with a visible, announced
  warning above 40 hours; hours are never capped.
- A line under the heading says which fields are required. Errors are linked to their
  fields and listed above the result.
- Optional details: "From your W-4 (yearly amounts)" and "Per paycheck deductions", each
  field with help text. W-4 Step 2 reads "Two jobs, or spouse works too (W-4 Step 2c)".
- Result: extra withholding (W-4 Step 4c) on its own row, a Total deductions row, and shares
  of yearly gross pay that always add up to 100%. A $60,000 salary shows $60,000 a year.
  US spelling ("annualized").
- Social Security cap note when year-to-date pay is empty and the cap is reached.
- Reset is now Clear: it empties every field, restores the defaults and forgets saved
  entries. Saved entries show "Showing your last entries" with a Clear button.
- The screen-reader summary waits for typing to pause and always matches the result.
- Phones: a result bar at the bottom shows take-home pay while the result is off screen;
  44px tap targets; 16px inputs; dollar signs and commas accepted.
- The disclaimer names Paid Leave only on the Washington page.
- Trust line moved under the tool heading (no badge row above the tool); smaller page title
  and two-line intro so the form starts higher.

### Added — paycheck calculator
- Married filing separately (withheld like single, as the 2026 Form W-4 and Publication 15-T
  group them).
- Overtime multiplier "Other" (for example 1.25).
- Optional bonus in this paycheck, withheld at the 22% federal supplemental rate (37% above
  $1 million), shown on its own row.

### Content — needs Tools → Launch content → "Update selected pages" for the three pages
- SEO titles: "Texas Paycheck Calculator 2026: Take-Home Pay", "Florida Paycheck Calculator
  2026: Take-Home Pay", "Washington Paycheck Calculator 2026: Take-Home Pay" (the site name
  follows).
- Meta descriptions rewritten and unique; Washington's names WA Cares and Paid Leave, Texas
  and Florida say there is no state income tax.
- Intros (under the title): two sentences, a state tax fact and a labelled example with the
  same inputs on all three pages ($25 an hour, 40 hours, biweekly, single).
- Page text: the first paragraph states the tax fact and walks through the same example;
  "how to read the result" covers the new rows and shares; links to the other two states
  near the top.
- Texas: no state withholding form; paydays (Labor Code §61.011, §61.012); allowed
  deductions (§61.018); 180-day wage claims (§61.051).
- Florida: Article VII, Section 5 of the Florida Constitution explained; $15.00 minimum wage
  in effect from September 30, 2026 through December 31, 2027 (FloridaCommerce); the former
  $60,000 example is kept as a second example.
- "Last checked" date: December 27, 2026.

## [1.3.0] - 2026-12-26
### Added
- Paycheck Calculator: one engine (`tools/paycheck/`) used on three new pages,
  `/texas-paycheck-calculator/`, `/florida-paycheck-calculator/` and
  `/washington-paycheck-calculator/`, each opening on its own state. Hourly (with overtime at
  1.5× or 2×) or salary; weekly, biweekly, semimonthly or monthly; single, married filing
  jointly or head of household. 2026 federal withholding (IRS Publication 15-T percentage
  method, Form W-4 Steps 2–4), Social Security with the $184,500 cap, Medicare, Additional
  Medicare over $200,000, $0 state income tax with a note, and in Washington the WA Cares
  (0.58%) and Paid Leave (employee share of 1.13%) premiums with "employer pays" and
  "approved exemption" options. 401(k)/403(b), pre-tax health/HSA/FSA and after-tax
  deductions, optional year-to-date pay for exact cap handling. Per paycheck and per year,
  effective tax rate, print or save as PDF, copy summary. Inputs stay in the browser.
  Published automatically on update. Page tables and examples are generated from the same
  engine (`bin/paycheck-content.mjs`, checked by a unit test).

### Changed
- About page lists ten tools, including the three paycheck calculators.
- The `/tools/` page (live from 8 tools) gets its own SEO title and a description within
  160 characters; an unedited old default is replaced once on update.

### Fixed
- "Check again" on Dashboard → Updates now offers a new release on the first click (the
  GitHub release list is refreshed before WordPress's own check, not after it).

## [1.2.0] - 2026-12-22
### Added
- No Tax on Overtime Calculator (`/no-tax-on-overtime-calculator/`): federal overtime
  deduction for 2025–2028 under the IRS rules (premium half only, $12,500 / $25,000 cap,
  $100 per $1,000 phase-out over $150,000 / $300,000 MAGI), the income tax it saves, Social
  Security and Medicare, and what you keep. Load example, Clear, print or save as PDF, copy
  summary, copy link, notes. Inputs stay in the browser. Published automatically on update.
- Tools → Launch content: "Newer version available" per page, and "Update selected pages" to
  replace chosen pages with the latest version (old text kept as a revision; privacy policy
  never offered). The "Some pages were not updated" notice links to it.

### Changed
- About page lists seven tools.

## [1.1.0] - 2026-12-21
### Added
- Time Card Calculator: a sticky totals bar (total, regular, overtime and gross pay) stays in view while you fill in the days on phones and tablets; on wide screens (1280px+) the results panel stays beside the days instead.
- Time Card Calculator: Clear all asks on the page (Yes, clear all / Cancel / Escape) instead of a browser pop-up, and clears every entry, setting and the copy saved in the browser.
- Settings → Ads (prepared, off): AdSense publisher ID serves `/ads.txt` and the AdSense verification tag; an "Ads are live" switch (only after approval) loads AdSense, fills fixed-height ad slots below the tool, between content sections and above the footer, and adds a Cookie settings button for Google's consent message. A warning shows while the privacy policy does not mention AdSense.
- Thin category and tag archives (fewer than 5 posts) are noindex and left out of the sitemap (filter `timetools_core_term_archive_min`).
- One-sentence intros (excerpts) for the six tool pages; filled in on existing sites where the excerpt is empty.
### Fixed
- Time Card Calculator: the screen-reader summary now always matches the visible totals (also when totals drop to zero or after Clear all), and includes the gross pay estimate.
- Time Card Calculator: a cleared, untouched time card is no longer saved in the browser.
### Changed
- Time Card Calculator: only Pay period and First day of the workweek are shown up front; Overtime rule and Hourly rate moved under More options, whose summary shows the current rule and rate. "Same as previous day" comes first and stands out; day cards are more compact; example times are shown in grey italics with a hint, and the break example reads "e.g. 30".
- Tool headings no longer repeat the page title: "Weekly or biweekly time card", "Find the time and date", "Convert hours and minutes", "Fill in and print your timesheet".
- Homepage content: the full 60-minute decimal table, overtime and lunch sections are shortened and link to the Time to Decimal page and the guides instead of repeating them. How-to steps match the new calculator layout.
- About page lists all six tools and the guides, with a separate corrections policy; its SEO title no longer says "3 tools".
- Guides link to their tools (Decimal Hours Explained → Time to Decimal Converter and Hours Calculator; Hours Calculator → Decimal Hours Explained).
- Plugin updates now also refresh unedited pages and posts (not only tool pages), with their Rank Math title and description. The privacy policy is never refreshed automatically.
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

# QA report — Checkpoint 4 (Phase 5)

Date: 2026-12-16. Site under test: the development WordPress (WordPress Playground, WordPress
7.2, PHP 8.3, Rank Math 1.0.285 free) with the theme and plugin from this branch. Brand name
"Time Tools" and the byline "admin" are development placeholders until the owner supplies the
real names.

**Screenshots:** `docs/qa/screenshots/`: every page at phone (390 px) and desktop (1280 px)
width, emulated phones and tablet, landscape, the filled calculator and the three print outputs.
Every run also produces the full set (16 pages × 6 widths: 360, 390, 768, 1024, 1280, 1440)
in `test-results/screenshots/`, and the pull-request workflow uploads it.

## Results

| Brief Phase 5 item | How it was checked | Result |
|---|---|---|
| Homepage, all Phase 1 pages, blog archive, single posts, category and tag archives, search, 404 | 16 URLs × 6 widths: screenshot, horizontal overflow, console errors, image alt text, form labels, layout shift (CLS), axe accessibility scan | Pass |
| Header, mobile navigation, footer | Mobile menu by tap, click and keyboard; Escape closes and returns focus; click outside closes; desktop menu without toggle; skip link | Pass |
| Desktop, tablet and mobile layouts | The widths above, plus landscape 844×390 and 1024×768, plus emulated Pixel 7, iPhone 13 and iPad Mini with touch | Pass |
| Keyboard interaction and visible focus | Tabbing through 9 page types: every focusable element shows a focus ring and is on screen; calculator and FAQ used with the keyboard alone | Pass (2 fixes, below) |
| Every calculator edge case (brief 4.9) | 109 unit tests cover each listed case: empty days, missing/invalid times, intended and accidental overnight, overnight with a break, break ≥ shift, split shifts, weekly totals over 24 h, biweekly per-week overtime, California daily/double time/7th day, rounding 5/6/10/15, 7h20m = 7.33, 12:00 AM/PM and 11:59 PM, 7-day week, clear, print rows, time-format toggle. 10 more browser tests for the calculator page | Pass |
| Print output | Calculator printable timesheet, timesheet template (weekly and biweekly), and an article: only the content prints, with no navigation or footer | Pass |
| Rank Math output and rendered HTML | A crawl of every sitemap URL checks: title 50–60 characters, description 140–160, one canonical equal to the URL, robots, one H1, og:site_name, schema counts per page type, image sizes and alt text, featured image priority, and that every internal link works. Also checked: noindex on search and 404, robots.txt, llms.txt format | Pass |
| Performance and accessibility basics | Lighthouse, all 12 indexable pages, mobile and desktop: Performance 98–100, Accessibility 100, Best Practices 100, SEO 100, CLS 0. Zero third-party requests. Security headers and CSP with no violations | Pass (see note on server speed) |
| Theme/plugin activation, deactivation, update safety | Plugin deactivated: every page still works, with no errors and no raw shortcodes. Reactivated: tools and every setting are back. Switched to a default WordPress theme and back: the tools still work and settings are kept | Pass (1 fix, below) |
| GitHub release detection and Dashboard notifications | Packages installed from release ZIPs, with GitHub stood in for by a test double. New theme and plugin releases show in Dashboard → Updates and beside the plugin. Drafts, prereleases, the other package's tags and releases without a ZIP are ignored | Pass |
| Independent theme/plugin updates | Plugin updated alone (theme unchanged), then theme updated alone, both through Dashboard → Updates with the real WordPress updater | Pass |
| Update success/failure, version and changelog display, settings and content kept | Release notes appear in the "View version details" windows. GitHub down, rate-limited, not found or sending a bad response: no update offered, a plain notice shown, the site unaffected. An invalid package is refused and nothing changes. A wrongly named folder is corrected. Front-page, blog, menu, permalink, tool, Rank Math and content settings were compared before and after updating and are identical | Pass |
| UI/UX sign-off gate (5.7) | Screenshots reviewed by eye at phone, tablet and desktop for every page, plus the automated checks above (overflow, clipped text, long unbroken text, results updating without the page moving, reduced motion, table-of-contents links landing on their headings, touch-target size) | Pass (3 fixes, below) |

Test totals on the final run: unit 109/109, browser 137/137, update and lifecycle 13/13,
`php -l` and WordPress Coding Standards clean.

## Issues found in Phase 5 and fixed

1. **Raw shortcode text with the plugin inactive.** The Contact page showed `[timetools_…]` to
   visitors when the tools plugin was deactivated. The theme now hides leftover tool shortcodes.
2. **"Add shift" button too small to tap.** It was 36 px tall on phones. Small buttons are now
   44 px tall on touch screens and keep their compact size with a mouse. This is a design-system
   rule, recorded in `docs/components.md`.
3. **Timesheet Template controls, tablet and desktop.** The "Print or save as PDF" text wrapped
   onto two lines inside a narrow button, and the date field sat higher than the other two
   fields. The fields now line up, and the button has its own row at its natural width.
4. **Military Time Chart clock diagram.** Its side text was about 7 px on phones. The diagram
   was redrawn with a larger clock and three short labels, readable at 360 px.
5. **Focus-test accuracy (test only).** The focus check now reads final styles, not mid-transition
   ones. The card focus ring itself was confirmed visible: the whole card is outlined in teal.

## Not testable in the cloud: needs staging or the live site

- The real GitHub path: the release workflow publishing a release, then a live site updating from
  it. This runs on the first approved release.
- HTTPS-only behaviour (the HSTS header and upgrading insecure requests) and real email delivery
  from the Contact form. Both depend on the host.
- Server speed. The dev server answers in about 1 s because WordPress Playground runs PHP in
  WebAssembly. A normal host with page caching is much faster. Lighthouse still scores 98–100.
- One-year cache headers for theme and plugin files. These are host configuration, and the steps
  are in `docs/publishing.md`.
- Rank Math on a real domain. On the dev site's IP address, Rank Math can't tell internal links
  from external ones in its editor score.

## For the owner

- **Sign-off:** please review this report and the screenshots, then approve Checkpoint 4 or list
  changes.
- **Design choice:** on desktop, pages (tools, About, Contact, legal) keep a reading column aligned
  with the logo, and the right side is reserved for the desktop sidebar ad (hidden until ads are
  switched on). Blog posts use a centered column. You approved both layouts at Checkpoints 2 and
  3. My recommendation: keep pages as they are now, and add the sidebar when ads go live.
  Alternatively, I can center pages like posts until then.
- **Still needed from you:**
  - the brand name;
  - the publisher/author name shown in bylines;
  - switching the GitHub default branch to `main`.
- **Rank Math editor scores** stay at 70–83 under your Option 3 decision; see `DECISIONS.md`.

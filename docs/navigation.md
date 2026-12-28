# Navigation that grows with the tools (1 to 100+)

"Tools" are **published** `timetools_tool` entries. Navigation, the tools page, group pages,
the footer, the sitemap and `llms.txt` all follow the count. Nothing needs switching by hand.

## Thresholds (one config)

`timetools_core_nav_config()` in `wp-content/plugins/timetools-core/includes/tool-listing.php`,
filterable with `timetools_core_nav_config`:

| Key | Default | Meaning |
|---|---|---|
| `dropdown_min` | 2 | From this many tools the header shows a "Tools" menu button |
| `archive_min` | 8 | `/tools/` goes live; the header "Tools" becomes a plain link to it |
| `archive_search_min` | 12 | Search box on `/tools/` |
| `header_search_min` | 20 | Search icon in the header (first row of the mobile menu) |
| `hub_min` | 8 | A group's own page `/tools/<group>/` goes live at this many tools in it |
| `footer_popular_max` | 8 | Not used by the footer since 2026-12-28: the footer lists every tool (plus "All tools" from `archive_min`) |
| `home_popular_max` | 8 | Popular tools on the homepage |
| `related_max` | 6 | Related tools under a tool (same group first) |
| `archive_no_pagination_max` | 60 | Beyond this, groups with their own page show 8 cards + a link |

```php
add_filter( 'timetools_core_nav_config', function ( $c ) { $c['archive_min'] = 10; return $c; } );
```

## Stages

| Tools | Header (desktop) | Mobile menu | Footer "Tools" |
|---|---|---|---|
| 1 | Direct link to the tool | Same link | The tool |
| 2–7 | "Tools" menu button (all tools, grouped when 2+ groups) | "Tools" accordion row | Every tool |
| 8–19 | "Tools" link to `/tools/` | "Tools" link row | Every tool + "All tools" |
| 20+ | + search icon (quick tool search) | + "Search tools" first row | Same |

Then Blog and About, the colour-mode toggle; at most 5 top-level items. The `primary` menu
location is gone: the header is automatic. The footer "Site" menu is still edited in
Appearance → Menus.

Behaviour: a menu button only opens/closes its list (click, tap, Enter, Space, or mouse hover
with a short delay); it never navigates. Arrow keys, Home/End move through the links; Escape,
a click outside or the pointer leaving close it; focus returns to the button. Every link is a
real `<a href>` in the server-rendered HTML (hidden until opened), so crawlers and visitors
without JavaScript reach every tool. Code: `inc/navigation.php` (markup),
`assets/src/js/navigation.js` (behaviour), `assets/src/css/03-layout.css` (styles).

## `/tools/` and group pages switch on and off by themselves

- **Below the threshold** they answer **404** to visitors (editors can preview them, marked
  `noindex`), are left out of the sitemap and `llms.txt`, and nothing links to them.
- **At the threshold** they answer 200, become `index`, appear in the Rank Math sitemap
  (tools page in the tool sitemap; group pages in their own sitemap, live groups only) and in
  `llms.txt`, and the header, footer, breadcrumbs and homepage link to them.
- Breadcrumbs: Home › Tool (1–7 tools); Home › Tools › Tool (8+); Home › Tools › Group › Tool
  once the tool's group page is live.
- Schema: tool pages keep WebApplication; `/tools/` and group pages get one ItemList (added
  only if Rank Math has none).

Editing: the `/tools/` heading and intro are in **Settings → Reading**; group intros are the
group's description (**Tools → Tool groups**); SEO titles and descriptions in Rank Math
(Titles & Meta → Tools → archive; Tools → Tool groups). The plugin sets sensible Rank Math
defaults once; it never changes them again.

## Testing the stages

Dev only (`dev/mu-dev.php`, never shipped): `/?tt_dev_seed=N` makes exactly N published
tools (dummy "Sample Tool" entries, or real tools set to draft temporarily);
`/?tt_dev_seed=clear` restores the real tools. `tests/e2e/nav-stages.spec.js` runs 1, 3, 7,
8, 13 and 25 tools (13 and 25 include a live group page) and checks the real state is back.

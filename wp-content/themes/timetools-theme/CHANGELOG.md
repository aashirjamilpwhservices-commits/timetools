# Changelog — Time Tools Theme

All notable changes to this package are documented here.
Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/). Versioning: [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added
- Theme foundation: header with mobile/desktop navigation, footer, homepage tool layout, single post, blog index with pinned guides, category/tag archives, search, 404, standard pages.
- Design tokens and shared components (button, form field, card, callout, table, breadcrumb, table of contents, FAQ accordion, result panel, tool intro, byline, pagination, ad and affiliate placeholders).
- Self-hosted Poppins (400/500/600) with a metric-adjusted fallback; self-hosted Material Symbols icons.
- Removal of unused front-end extras (emoji script, core block CSS, global styles).
- Updates from GitHub Releases (`theme-v*` tags) in Dashboard → Updates, with release notes and safe failure handling.
- If the tools plugin is inactive, its shortcodes are hidden instead of shown as raw text.
- Small buttons keep a 44px touch target on touch screens.
- Light and dark mode for the whole site: header toggle (remembered per browser; follows the system setting until used), no flash on load, native controls switch too, print always light. Dark colour tokens for every surface, text, border, accent and status colour, all WCAG AA; input borders darkened to 3:1 in light mode as well.
- Wide screens: pages, posts and tool pages with a table of contents show it as a sticky sidebar beside the content, so the full page width is used; other pages are centred. The header stays on one row from 1024px.
- Smooth motion: light/dark switch and page-to-page navigation cross-fade, in-page links scroll smoothly, the mobile menu and FAQ/contents boxes ease open; all off under reduced motion.
- Converter panel component (`.tt-convert`) for input → result tools; the new tool pages are listed in the footer and on the 404 page.

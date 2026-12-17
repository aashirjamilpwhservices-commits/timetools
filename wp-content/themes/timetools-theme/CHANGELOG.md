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
- Converter panel component (`.tt-convert`) for input → result tools; the new tool pages are listed in the footer and on the 404 page.

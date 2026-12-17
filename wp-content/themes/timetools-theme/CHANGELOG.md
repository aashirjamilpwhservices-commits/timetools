# Changelog — ClockMyPay Theme

All notable changes to this package are documented here.
Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/). Versioning: [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.0.0] - 2026-12-17
### Added
- Brand: ClockMyPay. Built-in logo (teal clock-and-check mark + two-tone wordmark) as inline SVG that follows light and dark mode, in the header and footer at a fixed height (no layout shift); the footer shows the tagline.
- Replace the logo without code: Customize → Site Identity → Logo, a new optional Dark mode logo (falls back to the normal logo), and Site Icon. Default favicons (SVG, 32px, Apple touch icon) until a Site Icon is set.
- Bylines never show a login name such as "admin": until an author sets a public name, the site name is shown.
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
- Header navigation grows with the tools: 1 tool → direct link; 2–7 → "Tools" menu button (dropdown, grouped, hover intent, full keyboard support); 8+ → "Tools" link to the tools page; 20+ → quick tool search. Every link is in the HTML; without JavaScript the menu is a plain list.
- Mobile menu is a drawer from the right with a dimmed backdrop, 48px rows, close button, scroll lock, focus trap and safe areas; no slide under reduced motion.
- Tools page (group chips that filter in place, search from 12 tools, live count) and group pages, with one shared tool card component.
- Footer Tools column by stage plus a Guides column; Popular tools on the homepage; Related tools and Related guides under each tool.

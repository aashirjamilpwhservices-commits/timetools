# Shared components

Every recurring element is built once and reused. New sections reuse these; a genuinely new
variant is added to the CSS in `assets/src/css/04-components.css` **and** documented here.
Run `npm run build` after any CSS/JS change (the PR check fails if built files are stale).

| Component | Markup / how to produce it | Where used |
|---|---|---|
| **Button** | `<a class="tt-button">` / `<button class="tt-button">`; variants `--secondary`, `--ghost`, `--danger`, size `--small` (36px tall with a mouse; 44px on touch screens so it stays an easy touch target). Core button blocks get the same style. | Search, tool actions, 404, CTAs |
| **Form field** | `<div class="tt-field"><label class="tt-field__label" for=…>…</label><input class="tt-input"> <p class="tt-field__help">…</p><p class="tt-field__error">…</p></div>`; also `.tt-select`, `.tt-textarea`; invalid: `aria-invalid="true"`. 16px text (no iOS zoom), 44px min height. | Calculator, contact form, search |
| **Card** | `timetools_card( $post, $modifier, $heading )` → `.tt-card` with 16:9 media (image or placeholder icon), eyebrow (category), title link covering the card, excerpt, updated date. `--featured` for pinned guides. Grid: `.tt-grid`. | Blog index, archives, search, related posts |
| **Callout** | `<div class="tt-callout tt-callout--note|--warning">` + icon + `<div>` content. Default variant = info. | Assumptions beside the tool, legal notes |
| **Table** | Core table block (`.wp-block-table`) or `<div class="tt-table-wrap"><table class="tt-table">`. Scrolls inside its own box; the page never scrolls sideways. Tabular numbers, zebra rows. | Conversion tables, military time chart, examples |
| **Breadcrumb** | `timetools_breadcrumbs()` — Rank Math breadcrumbs (which also output BreadcrumbList schema) inside `<nav class="tt-breadcrumb">`. Never on the homepage. | All inner pages |
| **Table of contents** | Automatic (`inc/toc.php`): pages/posts/tools with ≥3 H2s get `<details class="tt-toc" open>` before the first H2, linking H2s and nested H3s. Skip a heading with class `tt-no-toc`; hide per page with custom field `timetools_hide_toc` = 1. In the HTML on load. | Pages 1–4, blog posts |
| **TOC sidebar** | `nav.tt-toc-aside` in `.tt-layout__aside`, from `timetools_toc_aside()`: the same list, sticky beside the content from 64rem (1024px). CSS shows either it or the inline `.tt-toc`, never both. | Pages, posts and tools with a TOC |
| **Article layout** | `.tt-layout` > `.tt-layout__main` (+ optional aside). One centred column; `.tt-layout--toc` adds the sidebar column from 64rem. Templates render content first with `timetools_get_rendered_content()` so they know whether a TOC exists. | `page.php`, `single.php`, `single-timetools_tool.php` |
| **FAQ accordion** | Add FAQs with **Rank Math's FAQ block** (it outputs the FAQPage schema from the same questions). The theme renders it as `<div class="tt-faq"><details class="tt-faq__item"><summary class="tt-faq__question"><h3>…</h3></summary><div class="tt-faq__answer">…</div></details></div>`. Core "Details" blocks get the same look. Answers are in the HTML on load. One FAQ block per page. | Every content page and post |
| **Result panel** | `.tt-result` › `.tt-result__header` (+`__title`), `<dl class="tt-result__rows">` of `.tt-result__row` (`dt` label, `dd` value), `.tt-result__total` (+`__total-value`), `.tt-result__note`. Payslip-like summary. | Calculator results |
| **Tool panel** | `<section class="tt-tool tt-tool--<key>">` + `h2.tt-tool__title.tt-no-toc`: the card every calculator, converter and template renders inside (plugin markup, theme styles). | Time card calculator, military time converter, timesheet template, time to decimal, hours from now, hours calculator |
| **Converter panel** | `.tt-convert` (add `--2` for two side-by-side panels) › `.tt-convert__panel` › `.tt-convert__fields` (`--row` puts fields side by side from 30rem) of `.tt-field`s, then `p.tt-convert__label` and `<output class="tt-convert__out" aria-live="polite">` with `.tt-convert__value` and `.tt-convert__sub`. `.is-error` on the output shows the message in the error colour. Results reserve their height. `.tt-convert__note` for the privacy line under a tool. | Time to decimal, hours from now |
| **Contact form** | `[timetools_contact_form]` (plugin) → `.tt-contact` with `.tt-field`s, an off-screen honeypot `.tt-contact__hp`, and a status `.tt-callout` after submitting. | Contact page |
| **Tool intro** | `.tt-tool-intro` with two `.tt-tool-intro__panel`s: "What this tool does" + "How to use it" (`ol`), "What's included" (`ul.tt-checklist`). Headings use `.tt-tool-intro__heading` (paragraphs, not H2, so the TOC starts after the tool). Compact on phones. | Above every tool |
| **Byline** | `timetools_byline( $show_published )` → "By {author} · Published {date} · Last updated {Month Year}" from the real post dates. | Pages, posts, tools |
| **Pagination** | `the_posts_pagination()` with class `tt-pagination` (in `template-parts/post-grid.php`). Crawlable links. | Archives |
| **Category nav** | `template-parts/category-nav.php` — pill links, `aria-current` on the active one. | Blog index, category archives |
| **Icon** | `timetools_icon( 'name', 'extra-class', 'Accessible label' )` → inline Material Symbols Outlined SVG. Decorative unless a label is given. Add an icon: append its name to `ICONS` in `bin/build-assets.mjs`, run `npm run build`. | Everywhere |
| **Ad slot** | `timetools_ad_slot( 'below-tool'|'in-content'|'sidebar' )` → empty `div[data-ad-slot]`. Reserves fixed space only when the `timetools_ads_enabled` filter is true (turn on with the ad code, so nothing shifts). No ad code. | Below tool (via `timetools_after_tool` hook) |
| **Affiliate slot** | `timetools_affiliate_slot()` → empty `div[data-affiliate-slot]`, hidden while empty. No links/products/disclosure yet. | Below tool |
| **Search form** | `get_search_form()` → `searchform.php` (field + button components). | Search page, 404 |
| **Theme toggle** | `<button class="tt-theme-toggle" data-theme-toggle>` in `header.php` with the `dark_mode` and `light_mode` icons; behaviour in `assets/src/js/navigation.js`, no-flash script in `inc/assets.php`. Label/title switch with the state. 44×44px. See `design-system.md` → Light and dark mode. | Header, every page |
| **Paper block** | Add class `tt-paper` to keep a block in light colours in dark mode (it sets `color-scheme: light`). | Timesheet template preview |
| **Skip link** | `.tt-skip-link` to `#main` in `header.php`. | Every page |

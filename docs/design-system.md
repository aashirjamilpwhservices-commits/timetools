# Design system

All visual values are CSS custom properties in
`wp-content/themes/timetools-theme/assets/src/css/01-tokens.css`. Change a token and the
whole site follows; never hard-code a colour, size or spacing in a component.

Source CSS (`assets/src/css/`, concatenated in file-name order by `npm run build` into
`assets/css/main.min.css`):

| File | Contents |
|---|---|
| `00-fonts.css` | Self-hosted Poppins 400/500/600 (WOFF2, Latin, `font-display: swap`) + metric-adjusted "Poppins Fallback" so the font swap causes no layout shift |
| `01-tokens.css` | Design tokens (below) |
| `02-base.css` | Reset, typography, links, focus ring, skip link, icon size |
| `03-layout.css` | Container, header, navigation, page header, centred article column, footer |
| `04-components.css` | Shared components (see `components.md`) |
| `05-content.css` | Prose, tool page widths, single post, archives, 404 |
| `09-print.css` | Print: site chrome and ads never print |

## Tokens

| Group | Tokens | Notes |
|---|---|---|
| Neutrals | `--tt-ink`, `--tt-text`, `--tt-text-muted`, `--tt-text-subtle`, `--tt-surface` (page), `--tt-surface-raised` (cards, tool and result panels), `--tt-surface-soft`, `--tt-surface-sunken`, `--tt-border`, `--tt-border-strong`, `--tt-border-control` (input/select/button edges), `--tt-inverse` / `--tt-on-inverse`, `--tt-overlay` | Slate scale, light and dark (see "Light and dark mode") |
| Accent (provisional) | `--tt-accent-50 … 800`, `--tt-accent`, `--tt-accent-hover`, `--tt-on-accent` | Only these change for the final brand colour. Text uses 700+ (5.5:1) |
| Status | `--tt-success`, `--tt-warning`, `--tt-danger`, `--tt-info` (+ `-soft` backgrounds) | Validation and callouts |
| Type | `--tt-font`, `--tt-fw-regular/medium/semibold`, `--tt-fs-xs … 2xl`, `--tt-lh-tight/snug/body` | H1–H3 sizes are fluid (`clamp`) |
| Spacing | `--tt-space-1 … 8` | 4px base: 4, 8, 12, 16, 24, 32, 48, 64 |
| Widths | `--tt-width-prose` (44rem), `--tt-width-tool` (56rem), `--tt-width-tool-wide` (72rem), `--tt-width-content` (72rem), `--tt-gutter` | One centred column (no sidebar, no table of contents). Blog and plain pages: ~70-character reading width. Tool pages, from 64rem: everything edge to edge at `--tt-width-tool`; the time card page `--tt-width-tool-wide` from 80rem |
| Radii | `--tt-radius-sm/md/lg/pill` | 6 / 10 / 16 px |
| Shadows | `--tt-shadow-sm/md/lg` (built from `--tt-shadow-tint-1…3`) | Subtle; softer role in dark mode; removed in print |
| Print / paper | `--tt-print-ink`, `--tt-print-paper`, `--tt-print-line(-strong)`, `--tt-print-fill(-soft)`, `--tt-print-muted` | Fixed light values for print-outs and the on-screen timesheet "paper" |
| Focus | `--tt-focus` | Two-ring focus, visible on every surface |
| Controls | `--tt-control-height` (44px), `--tt-header-height` | 44px minimum touch target |
| Motion | `--tt-ease`, `--tt-duration` | Set to 0 under `prefers-reduced-motion` |

Breakpoints (mobile first): 40rem (640px), 48rem (768px), 64rem (1024px), 80rem (1280px).
The desktop navigation and the wider tool start at 64rem.

## Form placeholders
Placeholders are examples, never values: `--tt-color-text-subtle`, italic, written as
"e.g. 30" where a bare number could look typed in (`.tt-input::placeholder`).

## Trust badges
`ul.tt-badges` under a tool page's intro sentence (`timetools_trust_badges()`): short facts with
a check or lock icon, text colour tokens only. Filter `timetools_trust_badges` to change them.

## Light and dark mode

Every colour token is written once as `light-dark(LIGHT, DARK)`. The browser picks the value
from the element's `color-scheme`, which is set on `<html>`:

| State | How |
|---|---|
| First visit | Follows the system setting (`prefers-color-scheme`). |
| After the toggle | The choice is saved in `localStorage` (`timetools-theme`) and used on every page. |
| System changes | Followed live until the visitor chooses. |
| No JavaScript | `color-scheme: light dark` follows the system; the toggle keeps its space but is hidden. |
| Old browser without `light-dark()` | `npm run build` appends a light-only copy of the tokens inside `@supports not (color: light-dark(#000, #fff))`; the head script keeps such browsers light and hides the toggle. |
| Print | Always light (`09-print.css` forces `color-scheme: light`). |
| Paper preview | Add class `tt-paper` to keep a block light in dark mode (the timesheet template sheet). |

**No flash:** one inline script in `<head>` (in `inc/assets.php`, allowed by its CSP hash)
sets `data-theme` before the first paint and points `<meta name="theme-color">` at the chosen
mode (`#ffffff` light, `#0f1722` dark). Switching is instant; nothing animates.

**Toggle:** `<button class="tt-theme-toggle" data-theme-toggle>` in the header, right of the
navigation from 64rem and beside the menu button on phones. Material Symbols `dark_mode`
(shown in light mode) and `light_mode` (shown in dark mode), inline SVG with `currentColor`.
`aria-label` and `title` change with the state ("Switch to dark mode" / "Switch to light
mode"). 44×44px in both states; focus ring from the base styles.

**Dark palette** (values; light values are unchanged from Checkpoint 2):

| Token | Light | Dark |
|---|---|---|
| `--tt-surface` (page) | `#ffffff` | `#0f1722` |
| `--tt-surface-raised` | `#ffffff` | `#172130` |
| `--tt-surface-soft` | `#f8fafc` | `#1d2838` |
| `--tt-surface-sunken` | `#f1f5f9` | `#0b1119` |
| `--tt-ink` / `--tt-text` | `#0f172a` / `#1e293b` | `#f1f5f9` / `#dbe3ec` |
| `--tt-text-muted` / `--tt-text-subtle` | `#475569` / `#5b6b80` | `#a9b5c4` / `#97a5b7` |
| `--tt-border` / `--tt-border-strong` | `#e2e8f0` / `#cbd5e1` | `#2a3748` / `#3d4d63` |
| `--tt-border-control` | `#7c8799` | `#6b7a90` |
| `--tt-accent` (700) / hover (800) | `#0f766e` / `#115e59` | `#5eead4` / `#99f6e4` |
| `--tt-accent-50` (tint) / `--tt-accent-600` (focus) | `#f0fdfa` / `#0d9488` | `#10302e` / `#2dd4bf` |
| `--tt-on-accent` | `#ffffff` | `#042f2e` |
| Danger / warning / success / info | `#b91c1c` / `#a16207` / `#15803d` / `#1d4ed8` | `#fca5a5` / `#fcd34d` / `#86efac` / `#93c5fd` |

Contrast (WCAG AA), checked for every text token on every surface it is used on: body text
≥12:1, muted ≥6.8:1, subtle ≥4.5:1, links ≥5:1 (light) and ≥9.5:1 (dark), status text ≥4.5:1
on its soft background; control borders and the focus ring ≥3:1 in both modes. axe runs on
every page in both modes in `npm run test:e2e` with zero contrast violations.

**Rule for new work:** use tokens only — no hex, `rgb()` or named colours in components.
Every new component and page must look right in both modes; check both screenshot sets.

## Editor

`theme.json` gives the block editor Poppins and the content width, and turns off custom
colours, font sizes and spacing so content stays consistent with the design system.
`main.min.css` is loaded as the editor stylesheet.

## Front-end weight (Phase 2)

| Asset | Size |
|---|---|
| `main.min.css` (all pages) | ~26 KB (≈6 KB gzipped) |
| `navigation.min.js` (all pages, deferred) | ~1 KB |
| Poppins 400 + 600 (preloaded) | 8 KB each; 500 loads only when used |
| Core block CSS, global styles, emoji script | removed |

## Motion and smooth navigation

Every movement is a short fade or ease and **none runs under `prefers-reduced-motion: reduce`**
(both duration tokens become `0ms`, and the page and scroll effects are switched off).

| Token | Value | Used for |
|---|---|---|
| `--tt-duration` | 160ms | Hover, focus, small state changes (buttons, fields, links, chevrons) |
| `--tt-duration-page` | 220ms | Page-to-page cross-fade, light/dark switch, mobile menu, accordions |

- **Light/dark switch:** one cross-fade of the whole page (`document.startViewTransition` in
  `navigation.js`). While it runs, `html.tt-theme-switching` pauses element transitions so no
  button or field lags behind the page. Without the API, or with reduced motion: instant.
- **Between pages:** cross-document View Transitions (`@view-transition { navigation: auto; }`,
  same-origin links only). The header has its own layer (`view-transition-name: tt-header`), so
  it stays steady while the content fades. Browsers without support load normally.
- **In-page links** (anchor links, FAQ links, error links): `scroll-behavior: smooth`.
- **Mobile menu:** fades and drops 6px into place (`tt-menu-in`).
- **Disclosure boxes** (FAQ, "More options"): height eases open and closed where
  `interpolate-size` is supported; elsewhere they open instantly.
- **No skeleton or shimmer loaders:** all content is in the HTML on arrival, so there is no
  loading state to cover. Card images keep their 16:9 space on a soft background while loading.

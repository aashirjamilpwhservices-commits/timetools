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
| `03-layout.css` | Container, header, navigation, page header, sidebar grid, footer |
| `04-components.css` | Shared components (see `components.md`) |
| `05-content.css` | Prose, tool page widths, single post, archives, 404 |
| `09-print.css` | Print: site chrome, ads, TOC never print |

## Tokens

| Group | Tokens | Notes |
|---|---|---|
| Neutrals | `--tt-ink`, `--tt-text`, `--tt-text-muted`, `--tt-text-subtle`, `--tt-surface`, `--tt-surface-soft`, `--tt-surface-sunken`, `--tt-border`, `--tt-border-strong` | Slate scale. Muted 7.6:1, subtle 4.8:1 on white |
| Accent (provisional) | `--tt-accent-50 … 800`, `--tt-accent`, `--tt-accent-hover`, `--tt-on-accent` | Only these change for the final brand colour. Text uses 700+ (5.5:1) |
| Status | `--tt-success`, `--tt-warning`, `--tt-danger`, `--tt-info` (+ `-soft` backgrounds) | Validation and callouts |
| Type | `--tt-font`, `--tt-fw-regular/medium/semibold`, `--tt-fs-xs … 2xl`, `--tt-lh-tight/snug/body` | H1–H3 sizes are fluid (`clamp`) |
| Spacing | `--tt-space-1 … 8` | 4px base: 4, 8, 12, 16, 24, 32, 48, 64 |
| Widths | `--tt-width-prose` (44rem), `--tt-width-content` (72rem), `--tt-gutter` | ~70-character reading width |
| Radii | `--tt-radius-sm/md/lg/pill` | 6 / 10 / 16 px |
| Shadows | `--tt-shadow-sm/md/lg` | Subtle; removed in print |
| Focus | `--tt-focus` | Two-ring focus, visible on every surface |
| Controls | `--tt-control-height` (44px), `--tt-header-height` | 44px minimum touch target |
| Motion | `--tt-ease`, `--tt-duration` | Set to 0 under `prefers-reduced-motion` |

Breakpoints (mobile first): 40rem (640px), 48rem (768px), 64rem (1024px), 80rem (1280px).
The desktop navigation and sidebar start at 64rem.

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

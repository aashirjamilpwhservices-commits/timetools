# Brand

| Item | Value |
|---|---|
| Name (display) | **ClockMyPay** |
| Domain | clockmypay.com (used only in docs and content, never in code) |
| Tagline | **Count your hours. Know your pay.** |
| Colours | The design tokens: teal `--tt-accent` (#0f766e light, #5eead4 dark) and ink `--tt-ink` |
| Type | Poppins SemiBold (wordmark), self-hosted |

The name and tagline live in WordPress (**Settings → General → Site Title / Tagline**). The
code reads them from there, so the header, footer, page titles, schema, `llms.txt` and share
cards follow automatically. The permanent slugs (`timetools-theme`, `timetools-core`,
`timetools_`, tag prefixes) never change with the brand.

## The logo

**The mark** is a rounded teal tile with a clock. Its hands stand at about 10:10 and form a
check mark, and the long hand breaks out through a gap in the ring: hours counted, pay
checked. **The wordmark** is "Clock" in ink and "MyPay" in teal.

Built-in logo (the default until you upload your own): the theme draws the mark as inline
SVG coloured by the tokens, next to the Site Title as text. It is sharp at any size, adds no
request, and switches colours with light and dark mode by itself. Header and footer use the
same component at 36 px tall (`--tt-logo-height`).

Files in `wp-content/themes/timetools-theme/assets/images/brand/`:

| File | Use |
|---|---|
| `logo.svg`, `logo.png` | Horizontal logo for light backgrounds (print, partners, social profiles) |
| `logo-dark.svg`, `logo-dark.png` | Horizontal logo for dark backgrounds |
| `mark.svg`, `mark-dark.svg` | The mark alone |
| `favicon.svg`, `favicon-32.png` | Browser tab icon (used when no Site Icon is set) |
| `apple-touch-icon.png` | 180×180 iPhone/iPad home-screen icon (used when no Site Icon is set) |
| `site-icon-512.png` | 512×512 WordPress Site Icon and Rank Math Organization logo |
| `social-default.png` | 1200×630 default share image (logo and tagline) |

**Tools → Launch content** sets, only where nothing is set yet: the tagline, the Site Icon
(`site-icon-512.png`), and Rank Math's Organization name, logo and default share image. It
never replaces something you chose.

## Replacing the logo later (no code)

**Appearance → Customize → Site Identity:**

1. **Logo:** upload your logo as a **transparent PNG at least 600 px wide** (WebP also works).
   SVG is sharpest, but WordPress refuses SVG uploads unless you add an SVG-upload plugin.
   The logo is shown 36 px tall; wide logos are scaled down to fit, so nothing crowds the menu.
2. **Dark mode logo (optional):** a version with light-coloured artwork for dark mode. Without
   it, the logo from step 1 is used in both modes, so if your logo has dark text, add this one.
3. **Site Icon:** a **square image at least 512×512 px**. WordPress makes the tab and
   home-screen icons from it.
4. Press **Publish**. To go back to the built-in logo, press **Remove** under Logo.

Also update **Rank Math → Titles & Meta → Local SEO** (Logo) and **→ Global Meta** (OpenGraph
Thumbnail) if you want your new artwork in search results and share cards.

## Bylines

Bylines show each author's public name. Set it in **Users → Profile**: fill in First and Last
name (or Nickname), then choose it under **Display name publicly as**, and add a short
**Biographical Info** (shown in the author box under posts). Until an author sets a public
name, the site shows the Site Title instead of a login name such as "admin".

## Regenerating the files (developers)

`bin/build-brand.py` (geometry, colours, wordmark outlines) writes the SVGs, then
`node bin/build-brand-png.cjs --preview <file>` renders the PNGs and a review sheet. If the
mark geometry changes, copy the new path data into `timetools_brand_mark()` in
`inc/brand.php`.

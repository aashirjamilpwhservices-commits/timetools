# Adding a calculator (developer workflow)

A new calculator always needs a developer to write and register its code. After that, the
owner edits everything else (title, instructions, FAQs, SEO) in WordPress.

1. **Create the tool folder** in the plugin:
   `wp-content/plugins/timetools-core/tools/<tool-key>/`
   - `engine.js` — pure calculation module: no DOM, no network, integer units internally.
     Unit-test it in `tests/unit/<tool-key>.test.mjs`.
   - `ui.js` — reads inputs, calls the engine, renders results (vanilla JS). It starts with
     `import { … } from './engine.js';`. `npm run build` bundles both files into one
     classic deferred script, `calculator.min.js` (commit it; CI checks it is up to date).
   - `tool.css` — tool-only styles built from the design tokens and shared components.
   - `template.php` — the tool's HTML (labels, fields, result panel). Escape all output.
     End with `do_action( 'timetools_after_tool', '<tool-key>' );` (ad/affiliate slots).
   - `register.php` — registration (below).
2. **Register it** (`register.php`, loaded from `timetools-core.php`):
   ```php
   add_action( 'init', static function () {
       timetools_core_register_tool( 'overtime-calculator', array(
           'label'      => __( 'Overtime Calculator', 'timetools-core' ),
           'template'   => __DIR__ . '/template.php',
           'shortcodes' => array( 'overtime_calculator' ),
           'styles'     => array( 'timetools-overtime' => 'tools/overtime-calculator/tool.css' ),
           'scripts'    => array( 'timetools-overtime' => array( 'src' => 'tools/overtime-calculator/calculator.min.js' ) ),
           'config'     => array( 'currency' => 'USD', 'locale' => 'en-US' ),
       ) );
   }, 5 );
   ```
   Assets load only on pages that show the tool (linked entry or shortcode in content).
3. **Create the WordPress entry**: Tools → Add new tool. Choose the calculator in the
   "Calculator" box. The shared template shows H1 → one intro sentence → trust badges →
   the tool → a "More tools" row; author and full last-updated date come after the content.
   Write the intro sentence in the **Excerpt** box (one sentence; falls back to the card
   description). Put **no** summary or intro box above the tool, and give the tool's H2 a
   descriptive name that does not repeat the H1. Start the content with the tool's
   shortcode, then an H2 "How to use the …" section, the guide, worked examples and a Rank
   Math FAQ block. (Without the shortcode the template still prints the linked tool first.) The entry's URL is flat: `/<slug>/`
   (the slug must not clash with a page or post; WordPress adds `-2` if it does).
4. **Tool listing box** (same screen): pick its **group** (Tools → Tool groups), write the
   one-line **card description** (max 140 characters), choose an **icon**, set the **sort
   order** within the group and tick **Popular** if it should appear on the homepage and,
   from 8 tools, in the footer. These drive the header menu, `/tools/`, group pages,
   Related tools and the footer automatically. See `docs/navigation.md`.
5. **SEO**: fill Rank Math's title, description and focus keyword for the entry.
6. **Ship it in the launch manifest** (`launch-content/manifest.json`, `type:
   timetools_tool`, with `tool`, `group`, `icon`, `card`, `sort`, `popular`) so sites that
   update the plugin get it automatically **as a draft** (created only if missing, never
   overwriting anything; the admin sees a notice with an edit link until it is published).
7. **Tests**: add the page to `tests/e2e/layout.spec.js` and run the full checks.

No theme change is needed for a new tool: the shared `single-timetools_tool.php` template
presents it.

## Currency (money-related tools)

Hours never need a currency. A tool that shows money declares its own `currency` (ISO
4217 code) and `locale` in `config`, and formats with `Intl.NumberFormat(locale,
{ style: 'currency', currency })`. Each tool has its own list; there is no site-wide
currency and no conversion or exchange rates.

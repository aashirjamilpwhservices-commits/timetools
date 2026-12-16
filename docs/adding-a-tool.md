# Adding a calculator (developer workflow)

A new calculator always needs a developer to write and register its code. After that, the
owner edits everything else (title, intro, instructions, FAQs, SEO) in WordPress.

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
   "Calculator" box. In the content, write the short what/how/included block (use the
   `tt-tool-intro` pattern), add the tool's shortcode where the calculator goes, then the
   guide, worked examples and a Rank Math FAQ block. The entry gets `/tools/<slug>/`.
4. **SEO**: fill Rank Math's title, description and focus keyword for the entry.
5. **Tests**: add the page to `tests/e2e/layout.spec.js` and run the full checks.
6. **Tools directory**: the `/tools/` archive is off while there is one tool. With two or
   more, enable it: `add_filter( 'timetools_core_tools_archive', '__return_true' );`
   then re-save permalinks once.

No theme change is needed for a new tool: the shared `single-timetools_tool.php` template
presents it.

## Currency (money-related tools)

Hours never need a currency. A tool that shows money declares its own `currency` (ISO
4217 code) and `locale` in `config`, and formats with `Intl.NumberFormat(locale,
{ style: 'currency', currency })`. Each tool has its own list; there is no site-wide
currency and no conversion or exchange rates.

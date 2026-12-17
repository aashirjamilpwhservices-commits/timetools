<?php
/**
 * Front-end assets: one minified stylesheet, one small deferred script, two font preloads.
 * Everything is served from the site itself (zero third-party requests).
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cache-busting version for a theme file.
 *
 * @param string $path Path relative to the theme dir.
 * @return string
 */
function timetools_theme_asset_version( $path ) {
	$file = TIMETOOLS_THEME_DIR . '/' . $path;
	return file_exists( $file ) ? TIMETOOLS_THEME_VERSION . '.' . filemtime( $file ) : TIMETOOLS_THEME_VERSION;
}

/**
 * Enqueues the theme stylesheet and navigation script.
 */
function timetools_theme_enqueue_assets() {
	wp_enqueue_style( 'timetools-theme', TIMETOOLS_THEME_URI . '/assets/css/main.min.css', array(), timetools_theme_asset_version( 'assets/css/main.min.css' ) );
	wp_enqueue_script(
		'timetools-navigation',
		TIMETOOLS_THEME_URI . '/assets/js/navigation.min.js',
		array(),
		timetools_theme_asset_version( 'assets/js/navigation.min.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'timetools_theme_enqueue_assets', 5 );

/**
 * The tools page script (group chips and search), only on /tools/.
 */
function timetools_theme_enqueue_tools_page() {
	if ( ! is_post_type_archive( 'timetools_tool' ) ) {
		return;
	}
	wp_enqueue_script(
		'timetools-tools-page',
		TIMETOOLS_THEME_URI . '/assets/js/tools-page.min.js',
		array(),
		timetools_theme_asset_version( 'assets/js/tools-page.min.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'timetools_theme_enqueue_tools_page' );

/*
 * The theme's only inline script, run in <head> before first paint:
 * 1. marks the document as JS-capable (avoids a menu flash on mobile);
 * 2. sets data-theme on <html> — the visitor's saved choice (localStorage
 *    "timetools-theme"), otherwise the system setting — so the right colours paint first
 *    with no flash; browsers without CSS light-dark() stay light and hide the toggle;
 * 3. points the theme-color meta tags at the chosen mode.
 * Keep it one line: its sha256 hash is sent in the Content-Security-Policy.
 */
const TIMETOOLS_THEME_INLINE_JS = "(function(d){d.classList.add('js');var t=null,c={light:'#ffffff',dark:'#0f1722'};try{t=localStorage.getItem('timetools-theme')}catch(e){}if(!(window.CSS&&CSS.supports('color','light-dark(#000,#fff)'))){t='light';d.classList.add('tt-theme-fixed')}else if(t!=='light'&&t!=='dark'){t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';d.setAttribute('data-theme-source','system')}d.setAttribute('data-theme',t);if(d.getAttribute('data-theme-source')!=='system'){var m=document.querySelectorAll('meta[name=\"theme-color\"]');for(var i=0;i<m.length;i++){m[i].setAttribute('content',c[t])}}})(document.documentElement)";

/**
 * Lets a Content-Security-Policy allow the inline script above by its hash
 * (the Tools plugin's security headers read this filter).
 *
 * @param string[] $hashes CSP hash sources.
 * @return string[]
 */
function timetools_theme_csp_script_hashes( $hashes ) {
	$hashes[] = "'sha256-" . base64_encode( hash( 'sha256', TIMETOOLS_THEME_INLINE_JS, true ) ) . "'"; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- CSP hash format.
	return $hashes;
}
add_filter( 'timetools_csp_script_hashes', 'timetools_theme_csp_script_hashes' );

/**
 * Prints the theme-color meta tags and the inline script above (colour mode, JS flag), then
 * preloads the two Poppins weights used above the fold (400 body, 600 headings).
 */
function timetools_theme_head_early() {
	// Browser chrome colour per mode (mirrors --tt-chrome-light / --tt-chrome-dark).
	echo '<meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">' . "\n";
	echo '<meta name="theme-color" content="#0f1722" media="(prefers-color-scheme: dark)">' . "\n";
	echo '<script>' . TIMETOOLS_THEME_INLINE_JS . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Constant script.
	foreach ( array( 400, 600 ) as $weight ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( TIMETOOLS_THEME_URI . "/assets/fonts/poppins-latin-{$weight}-normal.woff2" )
		);
	}
}
add_action( 'wp_head', 'timetools_theme_head_early', 1 );

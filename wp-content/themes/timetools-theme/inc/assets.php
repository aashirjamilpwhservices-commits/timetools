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
 * Preloads the two Poppins weights used above the fold (400 body, 600 headings), and marks
 * the document as JS-capable before CSS applies (avoids a menu flash on mobile).
 */
function timetools_theme_head_early() {
	// The CSP allows this exact inline script by its hash (see the plugin's security headers).
	echo "<script>document.documentElement.classList.add('js')</script>\n";
	foreach ( array( 400, 600 ) as $weight ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( TIMETOOLS_THEME_URI . "/assets/fonts/poppins-latin-{$weight}-normal.woff2" )
		);
	}
}
add_action( 'wp_head', 'timetools_theme_head_early', 1 );

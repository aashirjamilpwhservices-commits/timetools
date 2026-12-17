<?php
/**
 * Theme supports, menus and image sizes.
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers theme features.
 */
function timetools_theme_setup() {
	load_theme_textdomain( 'timetools-theme', TIMETOOLS_THEME_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	// Owner logo in Customize → Site Identity (any width; shown at the header logo height).
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 96,
			'width'       => 430,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' )
	);
	add_editor_style( 'assets/css/main.min.css' );

	register_nav_menus(
		array(
			'footer' => __( 'Footer menu', 'timetools-theme' ),
		)
	);

	// Consistent featured-image crops: 16:9 everywhere.
	set_post_thumbnail_size( 1200, 675, true );
	add_image_size( 'timetools-card', 640, 360, true );
}
add_action( 'after_setup_theme', 'timetools_theme_setup' );

/**
 * Content width for embeds and images.
 */
function timetools_theme_content_width() {
	$GLOBALS['content_width'] = 704; // 44rem reading width.
}
add_action( 'after_setup_theme', 'timetools_theme_content_width', 0 );

/**
 * Body classes: `tt-ads-on` reserves ad space (off until ads are approved and live).
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function timetools_theme_body_class( $classes ) {
	/**
	 * Whether ad slots reserve space. Turn on in the same release that adds ad code.
	 *
	 * @param bool $enabled Default false.
	 */
	if ( apply_filters( 'timetools_ads_enabled', false ) ) {
		$classes[] = 'tt-ads-on';
	}
	return $classes;
}
add_filter( 'body_class', 'timetools_theme_body_class' );

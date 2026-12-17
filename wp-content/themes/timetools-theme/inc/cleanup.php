<?php
/**
 * Removes unused WordPress front-end extras with standard hooks. The block editor is not
 * affected: everything here is front-end only.
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Emoji detection script and styles (the site uses no emoji images).
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );

// Head clutter.
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );
remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
remove_action( 'wp_head', 'feed_links_extra', 3 );

/**
 * Drops the emoji CDN dns-prefetch hint (a third-party host).
 *
 * @param array  $urls          URLs.
 * @param string $relation_type Relation type.
 * @return array
 */
function timetools_theme_resource_hints( $urls, $relation_type ) {
	if ( 'dns-prefetch' === $relation_type ) {
		$urls = array_filter(
			$urls,
			static function ( $url ) {
				$href = is_array( $url ) ? ( $url['href'] ?? '' ) : $url;
				return false === strpos( (string) $href, 's.w.org' );
			}
		);
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'timetools_theme_resource_hints', 10, 2 );

/**
 * Dequeues core block CSS and global styles on the front end. The theme stylesheet styles
 * every block the site uses (paragraph, heading, list, table, image, quote, details,
 * buttons, separator), so these files would only add unused bytes.
 */
function timetools_theme_dequeue_block_css() {
	wp_dequeue_style( 'wp-block-library' );
	wp_dequeue_style( 'wp-block-library-theme' );
	wp_dequeue_style( 'classic-theme-styles' );
	wp_dequeue_style( 'global-styles' );
}
add_action( 'wp_enqueue_scripts', 'timetools_theme_dequeue_block_css', 100 );

// Do not print per-block core CSS inline either.
add_filter( 'should_load_separate_core_block_assets', '__return_false' );
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
remove_action( 'wp_body_open', 'wp_global_styles_render_svg_filters' );

/**
 * If the ClockMyPay Core plugin is ever inactive, its shortcodes stay unregistered and
 * WordPress would print them as raw text. Remove any that are left after shortcodes ran,
 * so visitors never see "[timetools_…]". Presentation only: no tool logic lives here.
 *
 * @param string $content Post content after shortcodes.
 * @return string
 */
function timetools_theme_strip_inactive_tool_shortcodes( $content ) {
	if ( false === strpos( (string) $content, '[timetools_' ) && false === strpos( (string) $content, '[/timetools_' ) ) {
		return $content;
	}
	return preg_replace( '/(<p>\s*)?\[\/?timetools_[a-z0-9_-]*(?:\s[^\]]*)?\](\s*<\/p>)?/i', '', (string) $content );
}
add_filter( 'the_content', 'timetools_theme_strip_inactive_tool_shortcodes', 12 );

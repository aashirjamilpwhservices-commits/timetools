<?php
/**
 * Tool rendering: shortcodes and the helper the theme's single-tool template calls.
 *
 * Tool first: on a tool entry the theme prints the tool straight after the H1 and byline,
 * before the content (the guide, examples and FAQs). The tool's shortcode may still be in the
 * content (launch content starts with it); it then prints nothing, because a tool renders once
 * per page. The shortcodes also work in ordinary posts and pages.
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns the HTML of a registered tool.
 *
 * @param string $key Tool key.
 * @return string
 */
function timetools_core_render_tool( $key ) {
	$tool = timetools_core_get_tool( $key );
	if ( ! $tool || ! $tool['template'] || ! is_readable( $tool['template'] ) ) {
		return '';
	}
	static $rendered = array();
	if ( isset( $rendered[ $key ] ) ) {
		return ''; // One instance per page: element IDs and saved state assume a single tool.
	}
	$rendered[ $key ] = true;

	timetools_core_enqueue_tool_assets( $key );

	$config = $tool['config'];
	ob_start();
	include $tool['template'];
	return (string) ob_get_clean();
}

/**
 * Whether the given content already contains a shortcode for the given tool.
 *
 * @param string $content Post content.
 * @param string $key     Tool key.
 * @return bool
 */
function timetools_core_content_has_tool( $content, $key ) {
	$tool = timetools_core_get_tool( $key );
	if ( ! $tool ) {
		return false;
	}
	foreach ( $tool['shortcodes'] as $tag ) {
		if ( has_shortcode( $content, $tag ) ) {
			return true;
		}
	}
	return has_shortcode( $content, 'timetools_tool' ) && false !== strpos( $content, $key );
}

/**
 * Registers [timetools_tool key="..."] and each tool's own shortcode tags.
 */
function timetools_core_register_shortcodes() {
	add_shortcode(
		'timetools_tool',
		static function ( $atts ) {
			$atts = shortcode_atts( array( 'key' => '' ), $atts, 'timetools_tool' );
			return timetools_core_render_tool( sanitize_key( $atts['key'] ) );
		}
	);
	foreach ( timetools_core_get_tools() as $key => $tool ) {
		foreach ( $tool['shortcodes'] as $tag ) {
			add_shortcode(
				$tag,
				static function () use ( $key ) {
					return timetools_core_render_tool( $key );
				}
			);
		}
	}
}
add_action( 'init', 'timetools_core_register_shortcodes', 20 );

/**
 * Prints the linked tool for a tool entry, first, before its content. Called by the theme's
 * single-tool template, so every tool follows the "tool first" rule whatever the content says.
 *
 * @param int|WP_Post|null $post Post.
 */
function timetools_core_the_tool_first( $post = null ) {
	$key = timetools_core_get_post_tool_key( get_post( $post ) );
	if ( $key ) {
		echo timetools_core_render_tool( $key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Template output is escaped inside the tool template.
	}
}

/**
 * Former name, kept for themes that still call it (1.0.0): now also prints the tool first.
 *
 * @param int|WP_Post|null $post Post.
 */
function timetools_core_the_tool_if_missing( $post = null ) {
	timetools_core_the_tool_first( $post );
}

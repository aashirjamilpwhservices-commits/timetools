<?php
/**
 * Tool registry: the code side of each calculator.
 *
 * A developer registers a tool once in code (key, label, template, assets). A tool entry
 * in WordPress is linked to a registered tool by its "Calculator" setting (meta
 * `_timetools_tool_key`). See docs/adding-a-tool.md.
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers a tool.
 *
 * @param string $key  Permanent tool key: lowercase with dashes, for example time-card-calculator.
 * @param array  $args {
 *     Tool settings.
 *
 *     @type string   $label     Human-readable name shown in the admin.
 *     @type string   $template  Absolute path of the PHP template that prints the tool UI.
 *     @type string[] $shortcodes Shortcode tags that render this tool (besides [timetools_tool]).
 *     @type array    $styles    Handle => path relative to the plugin dir (CSS).
 *     @type array    $scripts   Handle => array( 'src' => path, 'deps' => array(), 'module' => bool ).
 *     @type array    $config    Per-tool configuration passed to the template (e.g. currency).
 * }
 */
function timetools_core_register_tool( $key, array $args ) {
	$key                                     = sanitize_key( $key );
	$GLOBALS['timetools_core_tools'][ $key ] = wp_parse_args(
		$args,
		array(
			'label'      => $key,
			'template'   => '',
			'shortcodes' => array(),
			'styles'     => array(),
			'scripts'    => array(),
			'config'     => array(),
		)
	);
}

/**
 * Returns every registered tool, keyed by tool key.
 *
 * @return array
 */
function timetools_core_get_tools() {
	return isset( $GLOBALS['timetools_core_tools'] ) ? $GLOBALS['timetools_core_tools'] : array();
}

/**
 * Returns one registered tool, or null.
 *
 * @param string $key Tool key.
 * @return array|null
 */
function timetools_core_get_tool( $key ) {
	$tools = timetools_core_get_tools();
	return isset( $tools[ $key ] ) ? $tools[ $key ] : null;
}

/**
 * Returns the tool key linked to a tool entry, or an empty string.
 *
 * @param int|WP_Post|null $post Post.
 * @return string
 */
function timetools_core_get_post_tool_key( $post = null ) {
	$post = get_post( $post );
	if ( ! $post || 'timetools_tool' !== $post->post_type ) {
		return '';
	}
	$key = (string) get_post_meta( $post->ID, '_timetools_tool_key', true );
	return timetools_core_get_tool( $key ) ? $key : '';
}

/**
 * Permalink of the published tool entry that shows a tool, or '' when there is none.
 *
 * @param string $key Tool key.
 * @return string
 */
function timetools_core_tool_url( $key ) {
	$ids = get_posts(
		array(
			'post_type'        => 'timetools_tool',
			'post_status'      => 'publish',
			'posts_per_page'   => 1,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => false,
			'meta_key'         => '_timetools_tool_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one small, cached lookup.
			'meta_value'       => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);
	return $ids ? (string) get_permalink( $ids[0] ) : '';
}

<?php
/**
 * Per-page asset loading: a tool's CSS/JS is enqueued only on a page that shows that tool.
 *
 * Detection happens in `wp_enqueue_scripts` (so CSS is printed in <head> and nothing shifts),
 * with a fallback enqueue when a tool renders somewhere unexpected.
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueues the assets of one tool.
 *
 * @param string $key Tool key.
 */
function timetools_core_enqueue_tool_assets( $key ) {
	$tool = timetools_core_get_tool( $key );
	if ( ! $tool ) {
		return;
	}
	foreach ( $tool['styles'] as $handle => $path ) {
		wp_enqueue_style( $handle, TIMETOOLS_CORE_URL . $path, array(), timetools_core_asset_version( $path ) );
	}
	foreach ( $tool['scripts'] as $handle => $script ) {
		$args = array(
			'in_footer' => true,
			'strategy'  => 'defer',
		);
		if ( ! empty( $script['module'] ) && function_exists( 'wp_enqueue_script_module' ) ) {
			wp_enqueue_script_module( $handle, TIMETOOLS_CORE_URL . $script['src'], array(), timetools_core_asset_version( $script['src'] ) );
			continue;
		}
		wp_enqueue_script( $handle, TIMETOOLS_CORE_URL . $script['src'], isset( $script['deps'] ) ? $script['deps'] : array(), timetools_core_asset_version( $script['src'] ), $args );
	}
}

/**
 * Cache-busting version: the file's modification time, falling back to the plugin version.
 *
 * @param string $path Path relative to the plugin dir.
 * @return string
 */
function timetools_core_asset_version( $path ) {
	$file = TIMETOOLS_CORE_DIR . $path;
	return file_exists( $file ) ? TIMETOOLS_CORE_VERSION . '.' . filemtime( $file ) : TIMETOOLS_CORE_VERSION;
}

/**
 * Detects which tools the current singular page shows and enqueues only those.
 */
function timetools_core_enqueue_for_current_page() {
	if ( ! is_singular() ) {
		return;
	}
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) {
		return;
	}
	$linked = timetools_core_get_post_tool_key( $post );
	if ( $linked ) {
		timetools_core_enqueue_tool_assets( $linked );
	}
	foreach ( array_keys( timetools_core_get_tools() ) as $key ) {
		if ( $key !== $linked && timetools_core_content_has_tool( $post->post_content, $key ) ) {
			timetools_core_enqueue_tool_assets( $key );
		}
	}
}
add_action( 'wp_enqueue_scripts', 'timetools_core_enqueue_for_current_page', 20 );

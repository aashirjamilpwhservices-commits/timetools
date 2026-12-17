<?php
/**
 * "Tool shown on the homepage": serves one tool entry at the site root.
 *
 * The chosen entry's permalink becomes the home URL everywhere (canonical, sitemap, menus,
 * internal links), its /tools/<slug>/ address 301-redirects to /, and the homepage gets no
 * breadcrumb trail (brief: BreadcrumbList on every page except the homepage).
 * The blog index stays at its own page (Settings → Reading → Posts page).
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns the ID of the tool entry shown on the homepage, or 0.
 *
 * @return int
 */
function timetools_core_front_tool_id() {
	$id = (int) get_option( 'timetools_front_tool', 0 );
	if ( ! $id ) {
		return 0;
	}
	$post = get_post( $id );
	return ( $post && 'timetools_tool' === $post->post_type && 'publish' === $post->post_status ) ? $id : 0;
}

/**
 * Whether the current request is the homepage tool.
 *
 * @return bool
 */
function timetools_core_is_front_tool() {
	$id = timetools_core_front_tool_id();
	return $id && is_singular( 'timetools_tool' ) && get_queried_object_id() === $id;
}

/**
 * Routes the bare site root to the homepage tool entry.
 *
 * @param array $query_vars Parsed query vars.
 * @return array
 */
function timetools_core_route_front_tool( $query_vars ) {
	if ( is_admin() || ! empty( $query_vars ) ) {
		return $query_vars;
	}
	$id = timetools_core_front_tool_id();
	if ( ! $id ) {
		return $query_vars;
	}
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/', PHP_URL_PATH ), '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only compared, never output.
	$home = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $path !== $home ) {
		return $query_vars;
	}
	return array(
		'post_type' => 'timetools_tool',
		'p'         => $id,
	);
}
add_filter( 'request', 'timetools_core_route_front_tool' );

/**
 * The homepage tool's permalink is the home URL.
 *
 * @param string  $link Permalink.
 * @param WP_Post $post Post.
 * @return string
 */
function timetools_core_front_tool_permalink( $link, $post ) {
	if ( $post instanceof WP_Post && timetools_core_front_tool_id() === (int) $post->ID ) {
		return home_url( '/' );
	}
	return $link;
}
add_filter( 'post_type_link', 'timetools_core_front_tool_permalink', 10, 2 );

/**
 * 301-redirects the homepage tool's own /tools/<slug>/ address to the homepage.
 */
function timetools_core_redirect_front_tool() {
	if ( ! timetools_core_is_front_tool() || is_preview() ) {
		return;
	}
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/', PHP_URL_PATH ), '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only compared, never output.
	$home = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $path !== $home ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'timetools_core_redirect_front_tool', 1 );

/**
 * Body class so the theme can style the homepage tool like a front page.
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function timetools_core_front_tool_body_class( $classes ) {
	if ( timetools_core_is_front_tool() ) {
		$classes[] = 'home';
		$classes[] = 'tt-front-tool';
	}
	return $classes;
}
add_filter( 'body_class', 'timetools_core_front_tool_body_class' );

/**
 * Rank Math: no BreadcrumbList on the homepage.
 *
 * @param array $data JSON-LD entities keyed by id.
 * @return array
 */
function timetools_core_front_tool_schema( $data ) {
	if ( timetools_core_is_front_tool() && is_array( $data ) ) {
		foreach ( $data as $k => $entity ) {
			if ( is_array( $entity ) && isset( $entity['@type'] ) && 'BreadcrumbList' === $entity['@type'] ) {
				unset( $data[ $k ] );
			}
		}
	}
	return $data;
}
add_filter( 'rank_math/json_ld', 'timetools_core_front_tool_schema', 99 );

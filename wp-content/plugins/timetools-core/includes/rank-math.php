<?php
/**
 * Rank Math (free) integration. Rank Math owns titles, meta, canonicals, sitemap, breadcrumbs
 * and schema; this file only adjusts its output where the site's rules need it.
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Organization and WebSite are sitewide. Rank Math leaves them out of a page that has no
 * schema of its own (e.g. About, Contact, Privacy Policy, Terms, set to "no default schema");
 * keep them on every page.
 */
add_filter( 'rank_math/schema/add_global_entities', '__return_true' );

/**
 * Remembers which sitemap Rank Math is building.
 *
 * @param string|null $type Sitemap type (filter value) or null to read.
 * @return string
 */
function timetools_core_sitemap_type( $type = null ) {
	static $current = '';
	if ( null !== $type ) {
		$current = (string) $type;
	}
	return $current;
}
add_filter( 'rank_math/sitemap/build_type', 'timetools_core_sitemap_type' );

/**
 * With a tool as the homepage there is no WordPress "front page" page, so Rank Math lists the
 * home URL first in both the page and the post sitemap and leaves the Blog page out. In the post
 * sitemap, list the Blog page (the posts index) in its place.
 *
 * @param string $output Sitemap <url> element.
 * @param array  $url    Entry data.
 * @return string
 */
function timetools_core_sitemap_blog_url( $output, $url ) {
	$blog = (int) get_option( 'page_for_posts' );
	if ( 'post' !== timetools_core_sitemap_type() || ! $blog || ! get_option( 'timetools_front_tool' ) || empty( $url['loc'] ) ) {
		return $output;
	}
	if ( untrailingslashit( $url['loc'] ) !== untrailingslashit( home_url() ) ) {
		return $output;
	}
	return str_replace( '<loc>' . htmlspecialchars( $url['loc'] ) . '</loc>', '<loc>' . esc_url( get_permalink( $blog ) ) . '</loc>', $output );
}
add_filter( 'rank_math/sitemap/url', 'timetools_core_sitemap_blog_url', 10, 2 );

/**
 * Content pages get an automatic table of contents from the theme (shared TOC component), so
 * tell Rank Math's "Table of Contents" check that one is in use.
 *
 * @param array $plugins Plugin file => name.
 * @return array
 */
function timetools_core_rank_math_toc( $plugins ) {
	$plugins[ plugin_basename( TIMETOOLS_CORE_FILE ) ] = __( 'Time Tools (automatic table of contents)', 'timetools-core' );
	return $plugins;
}
add_filter( 'rank_math/researches/toc_plugins', 'timetools_core_rank_math_toc' );

/**
 * The homepage tool entry is the site's homepage, but it is a tool entry rather than a
 * WordPress "front page" page, so Rank Math does not know. Apply the same test exclusions Rank
 * Math uses for a static homepage (URL tests, external links, title extras).
 *
 * @param array  $tests Tests.
 * @param string $type  Object type.
 * @return array
 */
function timetools_core_rank_math_front_tool_tests( $tests, $type ) {
	$front = (int) get_option( 'timetools_front_tool', 0 );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only: which post the editor shows.
	$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
	if ( 'post' !== $type || ! $front || $post_id !== $front ) {
		return $tests;
	}
	return array_diff_key(
		$tests,
		array_flip( array( 'contentHasTOC', 'keywordInPermalink', 'lengthPermalink', 'linksHasExternals', 'linksNotAllExternals', 'titleSentiment', 'titleHasPowerWords', 'titleHasNumber' ) )
	);
}
add_filter( 'rank_math/researches/tests', 'timetools_core_rank_math_front_tool_tests', 20, 2 );

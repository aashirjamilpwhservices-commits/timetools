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

/**
 * Category and tag archives: an archive with fewer published posts than this is noindex
 * (links still followed) and left out of the sitemap. Since 2026-12-28 (owner) every category
 * and tag archive is noindex: the guides are reached from the blog, the footer and the tool
 * pages, and the archives only repeat them. The filter can set a real minimum again (for
 * example 5); 0 indexes every archive.
 *
 * @return int
 */
function timetools_core_term_archive_min() {
	/**
	 * Filters the number of posts a category or tag archive needs to be indexed.
	 *
	 * @param int $min Default PHP_INT_MAX (never indexed).
	 */
	return max( 0, (int) apply_filters( 'timetools_core_term_archive_min', PHP_INT_MAX ) );
}

/**
 * Whether a category or tag is a thin archive (see timetools_core_term_archive_min()).
 *
 * @param WP_Term|mixed $term Term.
 * @return bool
 */
function timetools_core_is_thin_term( $term ) {
	return $term instanceof WP_Term
		&& in_array( $term->taxonomy, array( 'category', 'post_tag' ), true )
		&& (int) $term->count < timetools_core_term_archive_min();
}

/**
 * Robots meta: thin category and tag archives are noindex, follow.
 *
 * @param array $robots Rank Math robots directives.
 * @return array
 */
function timetools_core_thin_term_robots( $robots ) {
	if ( ( is_category() || is_tag() ) && timetools_core_is_thin_term( get_queried_object() ) ) {
		$robots['index']  = 'noindex';
		$robots['follow'] = 'follow';
	}
	return $robots;
}
add_filter( 'rank_math/frontend/robots', 'timetools_core_thin_term_robots', 20 );

/**
 * Without Rank Math: the same noindex through WordPress's robots meta.
 *
 * @param array $robots Directives.
 * @return array
 */
function timetools_core_thin_term_wp_robots( $robots ) {
	if ( ! defined( 'RANK_MATH_VERSION' ) && ( is_category() || is_tag() ) && timetools_core_is_thin_term( get_queried_object() ) ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
}
add_filter( 'wp_robots', 'timetools_core_thin_term_wp_robots' );

/**
 * Sitemap: a category or tag sitemap is left out while every one of its terms is thin, and
 * thin terms are left out of a sitemap that remains.
 *
 * @param bool   $exclude  Whether to exclude.
 * @param string $taxonomy Taxonomy.
 * @return bool
 */
function timetools_core_sitemap_exclude_thin_taxonomy( $exclude, $taxonomy ) {
	if ( $exclude || ! in_array( $taxonomy, array( 'category', 'post_tag' ), true ) ) {
		return $exclude;
	}
	$terms = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => true,
		)
	);
	if ( is_wp_error( $terms ) ) {
		return $exclude;
	}
	foreach ( $terms as $term ) {
		if ( ! timetools_core_is_thin_term( $term ) ) {
			return false;
		}
	}
	return true;
}
add_filter( 'rank_math/sitemap/exclude_taxonomy', 'timetools_core_sitemap_exclude_thin_taxonomy', 20, 2 );

/**
 * Sitemap entry: thin category and tag archives are left out.
 *
 * @param array|false $url   Entry.
 * @param string      $type  Entry type.
 * @param object      $entry Term or post row.
 * @return array|false
 */
function timetools_core_sitemap_thin_term_entry( $url, $type, $entry ) {
	if ( 'term' === $type && timetools_core_is_thin_term( $entry ) ) {
		return false;
	}
	return $url;
}
add_filter( 'rank_math/sitemap/entry', 'timetools_core_sitemap_thin_term_entry', 20, 3 );

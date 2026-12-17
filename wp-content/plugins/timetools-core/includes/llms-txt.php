<?php
/**
 * /llms.txt in the format the site brief requires: the site name as "# ", the tagline
 * (Settings → General) as "> ", then "## Pages" and "## Posts" with one Markdown link per live,
 * indexable entry and its excerpt as the description. Never a plain-URL line. Tools come first
 * under Pages; the tools page and group hubs follow them, only once they are live.
 *
 * If Rank Math's own llms.txt module is switched on, it serves the file instead.
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether Rank Math's llms.txt module is active (then it owns /llms.txt).
 *
 * @return bool
 */
function timetools_core_llms_rank_math_active() {
	return class_exists( '\RankMath\Helper' ) && \RankMath\Helper::is_module_active( 'llms-txt' );
}

/**
 * One line of plain text: tags stripped, entities decoded, whitespace collapsed.
 *
 * @param string $text Text.
 * @return string
 */
function timetools_core_llms_clean( $text ) {
	$text = wp_strip_all_tags( html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' ) );
	return trim( preg_replace( '/\s+/', ' ', $text ) );
}

/**
 * Whether an entry belongs in llms.txt (published, no password, not set to noindex).
 *
 * @param WP_Post $post Post.
 * @return bool
 */
function timetools_core_llms_include( WP_Post $post ) {
	if ( 'publish' !== $post->post_status || '' !== $post->post_password ) {
		return false;
	}
	$robots = get_post_meta( $post->ID, 'rank_math_robots', true );
	return ! ( is_array( $robots ) && in_array( 'noindex', $robots, true ) );
}

/**
 * Markdown link line for an entry.
 *
 * @param WP_Post $post Post.
 * @param string  $url  URL.
 * @return string
 */
function timetools_core_llms_line( WP_Post $post, $url ) {
	$title = str_replace( array( '[', ']' ), array( '(', ')' ), timetools_core_llms_clean( get_the_title( $post ) ) );
	$desc  = timetools_core_llms_clean( has_excerpt( $post ) ? $post->post_excerpt : get_post_meta( $post->ID, 'rank_math_description', true ) );
	return '- [' . $title . '](' . esc_url_raw( $url ) . ')' . ( '' !== $desc ? ': ' . $desc : '' );
}

/**
 * Lines for the tools page and group hubs, only once they are live.
 *
 * @return string[]
 */
function timetools_core_llms_listing_lines() {
	$lines = array();
	if ( ! function_exists( 'timetools_core_archive_live' ) || ! timetools_core_archive_live() ) {
		return $lines;
	}
	$text    = timetools_core_archive_text();
	$lines[] = '- [' . timetools_core_llms_clean( $text['title'] ) . '](' . esc_url_raw( timetools_core_archive_url() ) . '): ' . timetools_core_llms_clean( $text['intro'] );
	foreach ( timetools_core_tool_groups() as $group ) {
		if ( $group['live'] ) {
			$desc    = timetools_core_llms_clean( $group['term']->description );
			$lines[] = '- [' . timetools_core_llms_clean( $group['name'] ) . '](' . esc_url_raw( get_term_link( $group['term'] ) ) . ')' . ( '' !== $desc ? ': ' . $desc : '' );
		}
	}
	return $lines;
}

/**
 * Builds the llms.txt text.
 *
 * @return string
 */
function timetools_core_llms_text() {
	$lines   = array( '# ' . timetools_core_llms_clean( get_bloginfo( 'name' ) ) );
	$tagline = timetools_core_llms_clean( get_bloginfo( 'description' ) );
	if ( '' !== $tagline ) {
		$lines[] = '';
		$lines[] = '> ' . $tagline;
	}

	$query_args = array(
		'post_status'    => 'publish',
		'posts_per_page' => 100,
		'orderby'        => 'ID',
		'order'          => 'ASC',
		'has_password'   => false,
		'no_found_rows'  => true,
	);

	// Pages: the homepage tool first, then other tool entries, then pages.
	$pages    = array();
	$front_id = (int) get_option( 'timetools_front_tool', 0 );
	$front    = $front_id ? get_post( $front_id ) : null;
	if ( $front && timetools_core_llms_include( $front ) ) {
		$pages[] = timetools_core_llms_line( $front, home_url( '/' ) );
	}
	$entries = get_posts( array_merge( $query_args, array( 'post_type' => array( 'timetools_tool', 'page' ) ) ) );
	usort(
		$entries,
		function ( $a, $b ) {
			return array( 'timetools_tool' !== $a->post_type, $a->menu_order, $a->ID ) <=> array( 'timetools_tool' !== $b->post_type, $b->menu_order, $b->ID );
		}
	);
	$listed = false;
	foreach ( $entries as $entry ) {
		if ( ! $listed && 'timetools_tool' !== $entry->post_type ) {
			$pages  = array_merge( $pages, timetools_core_llms_listing_lines() );
			$listed = true;
		}
		if ( (int) $entry->ID !== $front_id && timetools_core_llms_include( $entry ) ) {
			$pages[] = timetools_core_llms_line( $entry, get_permalink( $entry ) );
		}
	}
	if ( ! $listed ) {
		$pages = array_merge( $pages, timetools_core_llms_listing_lines() );
	}

	$posts = array();
	foreach ( get_posts( array_merge( $query_args, array( 'post_type' => 'post' ) ) ) as $entry ) {
		if ( timetools_core_llms_include( $entry ) ) {
			$posts[] = timetools_core_llms_line( $entry, get_permalink( $entry ) );
		}
	}

	foreach ( array(
		'Pages' => $pages,
		'Posts' => $posts,
	) as $heading => $items ) {
		if ( $items ) {
			$lines[] = '';
			$lines[] = '## ' . $heading;
			$lines   = array_merge( $lines, $items );
		}
	}

	/**
	 * Filters the llms.txt lines before output.
	 *
	 * @param string[] $lines Lines.
	 */
	$lines = (array) apply_filters( 'timetools_llms_txt_lines', $lines );
	return implode( "\n", $lines ) . "\n";
}

/**
 * Serves /llms.txt. Runs before WordPress's canonical redirect so no slash is added.
 */
function timetools_core_llms_serve() {
	$path = wp_parse_url( home_url( '/llms.txt' ), PHP_URL_PATH );
	$req  = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
	if ( $req !== $path || timetools_core_llms_rank_math_active() ) {
		return;
	}
	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'X-Robots-Tag: noindex' );
	header( 'Cache-Control: public, max-age=3600' );
	echo timetools_core_llms_text(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text; every part is cleaned above.
	exit;
}
add_action( 'template_redirect', 'timetools_core_llms_serve', 0 );

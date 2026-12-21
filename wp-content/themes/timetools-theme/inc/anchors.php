<?php
/**
 * Heading anchors. Gives H2 and H3 headings in posts, pages and tool entries a stable ID
 * (from the heading text, made unique on the page), so links such as /#minutes-to-decimal-hours
 * keep working. The IDs are the same ones the site has always used. Headings with the class
 * `tt-no-anchor` (FAQ questions, a tool's own title) and Rank Math FAQ questions are skipped;
 * headings that already have an ID keep it. The site has no table of contents.
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds IDs to the H2/H3 headings of the main content.
 *
 * @param string $content Rendered content.
 * @return string
 */
function timetools_heading_anchors( $content ) {
	if ( ! is_singular( array( 'post', 'page', 'timetools_tool' ) ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$used = array();
	return preg_replace_callback(
		'#<h([23])(\s[^>]*)?>(.*?)</h\1>#is',
		static function ( $m ) use ( &$used ) {
			$attrs = isset( $m[2] ) ? $m[2] : '';
			$text  = trim( wp_strip_all_tags( $m[3] ) );
			// `tt-no-toc` is the class's former name, still found in older saved content.
			if ( '' === $text || preg_match( '/tt-no-(anchor|toc)|rank-math-question/', $attrs ) ) {
				return $m[0];
			}
			if ( preg_match( '#\sid=["\']([^"\']+)["\']#', $attrs, $idm ) ) {
				$used[ $idm[1] ] = true;
				return $m[0];
			}
			$base = sanitize_title( $text );
			$base = '' === $base ? 'section' : $base;
			$id   = $base;
			$n    = 2;
			while ( isset( $used[ $id ] ) ) {
				$id = $base . '-' . $n;
				++$n;
			}
			$used[ $id ] = true;
			return '<h' . $m[1] . $attrs . ' id="' . esc_attr( $id ) . '">' . $m[3] . '</h' . $m[1] . '>';
		},
		$content
	);
}
add_filter( 'the_content', 'timetools_heading_anchors', 20 );

/**
 * Renders the post content into a string. Tool entries: the tool first, then the content.
 *
 * @return string Filtered content HTML.
 */
function timetools_get_rendered_content() {
	ob_start();
	if ( is_singular( 'timetools_tool' ) && function_exists( 'timetools_core_the_tool_first' ) ) {
		timetools_core_the_tool_first();
	} elseif ( is_singular( 'timetools_tool' ) && function_exists( 'timetools_core_the_tool_if_missing' ) ) {
		timetools_core_the_tool_if_missing(); // Plugin 1.0.0.
	}
	the_content();
	return (string) ob_get_clean();
}

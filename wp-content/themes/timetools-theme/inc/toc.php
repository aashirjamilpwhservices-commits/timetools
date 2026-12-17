<?php
/**
 * Shared table-of-contents component.
 *
 * On single posts, pages and tool pages with at least three H2 headings, adds stable IDs to
 * the H2/H3 headings and inserts the TOC box before the first H2. The TOC is part of the
 * HTML on page load (no JavaScript). Headings with the class `tt-no-toc` are skipped
 * (e.g. FAQ questions, the calculator's own title). Turn off per page with the custom
 * field `timetools_hide_toc` = 1.
 *
 * On wide screens (75rem and up) the same list is also shown as a sticky sidebar next to the
 * content (`timetools_toc_aside()`); CSS shows exactly one of the two, so only one is ever in
 * the accessibility tree.
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds heading IDs and the TOC box to the main content.
 *
 * @param string $content Rendered content.
 * @return string
 */
function timetools_toc_filter( $content ) {
	if ( ! is_singular( array( 'post', 'page', 'timetools_tool' ) ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	if ( get_post_meta( get_the_ID(), 'timetools_hide_toc', true ) ) {
		return $content;
	}

	$used     = array();
	$items    = array();
	$first_h2 = null;

	$content = preg_replace_callback(
		'#<h([23])(\s[^>]*)?>(.*?)</h\1>#is',
		static function ( $m ) use ( &$used, &$items ) {
			$level = (int) $m[1];
			$attrs = isset( $m[2] ) ? $m[2] : '';
			$text  = trim( wp_strip_all_tags( $m[3] ) );
			if ( '' === $text || false !== strpos( $attrs, 'tt-no-toc' ) || false !== strpos( $attrs, 'rank-math-question' ) ) {
				return $m[0];
			}
			if ( preg_match( '#\sid=["\']([^"\']+)["\']#', $attrs, $idm ) ) {
				$id = $idm[1];
			} else {
				$base = sanitize_title( $text );
				$base = '' === $base ? 'section' : $base;
				$id   = $base;
				$n    = 2;
				while ( isset( $used[ $id ] ) ) {
					$id = $base . '-' . $n;
					++$n;
				}
				$attrs .= ' id="' . esc_attr( $id ) . '"';
			}
			$used[ $id ] = true;
			$items[]     = array( $level, $id, $text );
			return '<h' . $level . $attrs . '>' . $m[3] . '</h' . $level . '>';
		},
		$content
	);

	$h2_count = count(
		array_filter(
			$items,
			static function ( $i ) {
				return 2 === $i[0];
			}
		)
	);
	if ( $h2_count < 3 ) {
		return $content;
	}

	$toc = timetools_toc_markup( $items );

	$GLOBALS['timetools_toc_items'] = $items;

	// Insert before the first H2 that is in the TOC.
	foreach ( $items as $item ) {
		if ( 2 === $item[0] ) {
			$first_h2 = $item[1];
			break;
		}
	}
	$pos = strpos( $content, 'id="' . $first_h2 . '"' );
	if ( false === $pos ) {
		return $toc . $content;
	}
	$start = strrpos( substr( $content, 0, $pos ), '<h2' );
	return substr( $content, 0, $start ) . $toc . substr( $content, $start );
}
add_filter( 'the_content', 'timetools_toc_filter', 20 );

/**
 * Builds the TOC box shown inside the content: a collapsible block with the list.
 *
 * @param array $items [level, id, text] in document order.
 * @return string
 */
function timetools_toc_markup( array $items ) {
	return '<details class="tt-toc" open><summary>' . timetools_icon( 'format_list_bulleted' ) . esc_html__( 'On this page', 'timetools-theme' ) . timetools_icon( 'keyboard_arrow_down', 'tt-icon--chevron' ) . '</summary><nav aria-label="' . esc_attr__( 'Table of contents', 'timetools-theme' ) . '">' . timetools_toc_list( $items ) . '</nav></details>';
}

/**
 * Builds the TOC list: H2 items with nested H3 items.
 *
 * @param array $items [level, id, text] in document order.
 * @return string
 */
function timetools_toc_list( array $items ) {
	$html    = '<ol>';
	$in_sub  = false;
	$open_li = false;
	foreach ( $items as $item ) {
		list( $level, $id, $text ) = $item;
		$link                      = '<a href="#' . esc_attr( $id ) . '">' . esc_html( $text ) . '</a>';
		if ( 2 === $level ) {
			if ( $in_sub ) {
				$html  .= '</ol>';
				$in_sub = false;
			}
			if ( $open_li ) {
				$html .= '</li>';
			}
			$html   .= '<li>' . $link;
			$open_li = true;
		} elseif ( $open_li ) {
			if ( ! $in_sub ) {
				$html  .= '<ol>';
				$in_sub = true;
			}
			$html .= '<li>' . $link . '</li>';
		}
	}
	if ( $in_sub ) {
		$html .= '</ol>';
	}
	if ( $open_li ) {
		$html .= '</li>';
	}
	return $html . '</ol>';
}

/**
 * Renders the post content into a string so the template knows whether it has a TOC.
 *
 * @return string Filtered content HTML.
 */
function timetools_get_rendered_content() {
	unset( $GLOBALS['timetools_toc_items'] );
	ob_start();
	if ( is_singular( 'timetools_tool' ) && function_exists( 'timetools_core_the_tool_if_missing' ) ) {
		timetools_core_the_tool_if_missing();
	}
	the_content();
	return (string) ob_get_clean();
}

/**
 * Sticky sidebar TOC for wide screens. Empty when the content has no TOC.
 *
 * @return string
 */
function timetools_toc_aside() {
	if ( empty( $GLOBALS['timetools_toc_items'] ) ) {
		return '';
	}
	return '<nav class="tt-layout__aside tt-toc-aside" aria-labelledby="tt-toc-aside-title"><p class="tt-toc-aside__title" id="tt-toc-aside-title">' . timetools_icon( 'format_list_bulleted' ) . esc_html__( 'On this page', 'timetools-theme' ) . '</p>' . timetools_toc_list( $GLOBALS['timetools_toc_items'] ) . '</nav>';
}

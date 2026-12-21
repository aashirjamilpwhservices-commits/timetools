<?php
/**
 * Shared FAQ accordion.
 *
 * FAQs are edited with Rank Math's free FAQ block, which also outputs the FAQPage schema
 * from the same questions — one source, so the visible FAQs and the schema always match.
 * This filter only changes how that block LOOKS: each question/answer becomes a native
 * <details>/<summary> accordion item (the theme's one FAQ component). The answers stay in
 * the HTML on page load. If Rank Math's markup ever changes, the block is left untouched.
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Converts the Rank Math FAQ block's markup into the shared accordion.
 *
 * @param string $html  Rendered block HTML.
 * @param array  $block Block.
 * @return string
 */
function timetools_faq_block_markup( $html, $block ) {
	if ( empty( $block['blockName'] ) || 'rank-math/faq-block' !== $block['blockName'] || '' === trim( $html ) ) {
		return $html;
	}
	if ( ! class_exists( 'DOMDocument' ) ) {
		return $html;
	}
	$doc  = new DOMDocument();
	$prev = libxml_use_internal_errors( true );
	$doc->loadHTML( '<?xml encoding="utf-8"?><div id="tt-faq-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
	libxml_clear_errors();
	libxml_use_internal_errors( $prev );

	$xpath = new DOMXPath( $doc );
	$items = $xpath->query( '//*[contains(concat(" ", normalize-space(@class), " "), " rank-math-list-item ")]' );
	if ( ! $items || 0 === $items->length ) {
		return $html;
	}

	$out = '';
	foreach ( $items as $item ) {
		$q = $xpath->query( './/*[contains(concat(" ", normalize-space(@class), " "), " rank-math-question ")]', $item )->item( 0 );
		$a = $xpath->query( './/*[contains(concat(" ", normalize-space(@class), " "), " rank-math-answer ")]', $item )->item( 0 );
		if ( ! $q || ! $a ) {
			return $html;
		}
		$question = '';
		foreach ( $q->childNodes as $child ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API property.
			$question .= $doc->saveHTML( $child );
		}
		$answer = '';
		foreach ( $a->childNodes as $child ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API property.
			$answer .= $doc->saveHTML( $child );
		}
		$id   = $item->getAttribute( 'id' );
		$out .= sprintf(
			'<details class="tt-faq__item"%1$s><summary class="tt-faq__question"><h3 class="tt-no-anchor">%2$s</h3></summary><div class="tt-faq__answer">%3$s</div></details>',
			$id ? ' id="' . esc_attr( $id ) . '"' : '',
			wp_kses_post( $question ),
			wp_kses_post( wpautop( $answer ) )
		);
	}
	return '<div class="tt-faq">' . $out . '</div>';
}
add_filter( 'render_block', 'timetools_faq_block_markup', 10, 2 );

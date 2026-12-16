<?php
/**
 * Shared table component: a wide table scrolls inside its own box on small screens (never
 * the page). That box is made a focusable, labelled region so keyboard users can scroll it
 * too (WCAG 2.1.1; axe "scrollable-region-focusable").
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds tabindex/role/label to the core table block's wrapper.
 *
 * @param string $html  Rendered block.
 * @param array  $block Block data.
 * @return string
 */
function timetools_table_block_markup( $html, $block ) {
	if ( 'core/table' !== $block['blockName'] || false !== strpos( $html, 'tabindex=' ) ) {
		return $html;
	}
	$label = esc_attr__( 'Table (scrolls sideways on small screens)', 'timetools-theme' );
	return preg_replace( '/<figure class="wp-block-table/', '<figure tabindex="0" role="region" aria-label="' . $label . '" class="wp-block-table', $html, 1 );
}
add_filter( 'render_block', 'timetools_table_block_markup', 10, 2 );

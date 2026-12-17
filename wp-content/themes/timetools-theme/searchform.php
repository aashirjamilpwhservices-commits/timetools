<?php
/**
 * Search form (shared form-field and button components).
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$timetools_search_id = wp_unique_id( 'tt-search-' );
?>
<form role="search" method="get" class="tt-search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="<?php echo esc_attr( $timetools_search_id ); ?>"><?php esc_html_e( 'Search the site', 'timetools-theme' ); ?></label>
	<input type="search" id="<?php echo esc_attr( $timetools_search_id ); ?>" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search…', 'timetools-theme' ); ?>">
	<button type="submit" class="tt-button"><?php echo timetools_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper. ?><?php esc_html_e( 'Search', 'timetools-theme' ); ?></button>
</form>

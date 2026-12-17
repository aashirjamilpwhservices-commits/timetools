<?php
/**
 * 404: plain explanation, search, and links to the main pages.
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<div class="tt-container">
	<div class="tt-404">
		<p class="tt-404__code"><?php esc_html_e( 'Error 404', 'timetools-theme' ); ?></p>
		<h1><?php esc_html_e( 'This page could not be found', 'timetools-theme' ); ?></h1>
		<p><?php esc_html_e( 'The link may be old or mistyped. Try a search, or go to one of these pages:', 'timetools-theme' ); ?></p>
		<?php get_search_form(); ?>
		<ul class="tt-link-list">
			<?php
			$timetools_nav   = timetools_nav_data();
			$timetools_items = array();
			$timetools_tools = function_exists( 'timetools_core_popular_tools' ) ? timetools_core_popular_tools( 6 ) : array();
			foreach ( $timetools_tools ? $timetools_tools : array_slice( $timetools_nav['tools'], 0, 6 ) as $timetools_tool ) {
				$timetools_items[] = array( $timetools_tool['url'], $timetools_tool['title'] );
			}
			if ( $timetools_nav['stage']['archive'] ) {
				$timetools_items[] = array( $timetools_nav['archive_url'], __( 'All tools', 'timetools-theme' ) );
			}
			foreach ( timetools_fallback_items( array( 'blog' => __( 'Blog', 'timetools-theme' ) ) ) as $timetools_item ) {
				$timetools_items[] = $timetools_item;
			}
			foreach ( $timetools_items as $timetools_item ) {
				printf( '<li><a href="%1$s">%2$s%3$s</a></li>', esc_url( $timetools_item[0] ), timetools_icon( 'arrow_forward' ), esc_html( $timetools_item[1] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon escaped in helper.
			}
			?>
		</ul>
	</div>
</div>
<?php
get_footer();

<?php
/**
 * Time Card Calculator interface (Phase 2 shell; the full calculator is built in Phase 3).
 *
 * Available: $config (array) from the tool registration.
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="tt-tool tt-tool--time-card" id="calculator" aria-labelledby="tt-tool-title">
	<h2 class="tt-tool__title tt-no-toc" id="tt-tool-title"><?php esc_html_e( 'Time card calculator', 'timetools-core' ); ?></h2>
	<div class="tt-tool__shell">
		<p class="tt-tool__placeholder"><?php esc_html_e( 'Calculator interface placeholder (development build).', 'timetools-core' ); ?></p>
	</div>
</section>
<?php
/**
 * Below-tool area. The theme hooks its ad slot and affiliate placeholder here.
 *
 * @param string $key Tool key.
 */
do_action( 'timetools_after_tool', 'time-card-calculator' );

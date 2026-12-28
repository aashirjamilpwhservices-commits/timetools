<?php
/**
 * Time to Decimal converter: hours and minutes ↔ decimal hours.
 *
 * Available: $config (array) from the tool registration.
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$timetools_td_i18n = array(
	'invalidHM'  => __( 'Enter a time like 7:45 or 7h 45m.', 'timetools-core' ),
	'invalidDec' => __( 'Enter decimal hours like 7.75.', 'timetools-core' ),
	/* translators: 1: hours, 2: minutes. */
	'hm'         => __( '%1$s h %2$s min', 'timetools-core' ),
	/* translators: %s: total minutes. */
	'mins'       => __( '%s minutes in total', 'timetools-core' ),
	'emptyHM'    => __( 'Type a time like 8:20 to see it in decimal hours.', 'timetools-core' ),
	'emptyDec'   => __( 'Type decimal hours like 8.33 to see hours and minutes.', 'timetools-core' ),
);
?>
<section class="tt-tool tt-tool--decimal" id="converter" aria-labelledby="tt-td-title" data-tt-decimal data-i18n="<?php echo esc_attr( wp_json_encode( $timetools_td_i18n ) ); ?>">
	<h2 class="tt-tool__title tt-no-anchor" id="tt-td-title"><?php esc_html_e( 'Convert hours and minutes', 'timetools-core' ); ?></h2>
	<div class="tt-convert tt-convert--2">
		<form class="tt-convert__panel" novalidate data-td="to-decimal">
			<div class="tt-convert__fields tt-convert__fields--row">
				<div class="tt-field">
					<label class="tt-field__label" for="tt-td-hm"><?php esc_html_e( 'Hours and minutes', 'timetools-core' ); ?></label>
					<input class="tt-input" type="text" id="tt-td-hm" inputmode="decimal" autocomplete="off" maxlength="20" placeholder="<?php esc_attr_e( 'e.g. 8:20', 'timetools-core' ); ?>" aria-describedby="tt-td-hm-out">
				</div>
				<div class="tt-field">
					<label class="tt-field__label" for="tt-td-places"><?php esc_html_e( 'Decimal places', 'timetools-core' ); ?></label>
					<select class="tt-select" id="tt-td-places">
						<option value="2" selected><?php esc_html_e( '2 (payroll)', 'timetools-core' ); ?></option>
						<option value="3">3</option>
						<option value="4">4</option>
					</select>
				</div>
			</div>
			<p class="tt-convert__label"><?php esc_html_e( 'Decimal hours', 'timetools-core' ); ?></p>
			<output class="tt-convert__out" id="tt-td-hm-out" for="tt-td-hm tt-td-places" aria-live="polite"><span class="tt-convert__value" data-value></span><span class="tt-convert__sub" data-sub><?php echo esc_html( $timetools_td_i18n['emptyHM'] ); ?></span></output>
		</form>
		<form class="tt-convert__panel" novalidate data-td="from-decimal">
			<div class="tt-convert__fields">
				<div class="tt-field">
					<label class="tt-field__label" for="tt-td-dec"><?php esc_html_e( 'Decimal hours', 'timetools-core' ); ?></label>
					<input class="tt-input" type="text" id="tt-td-dec" inputmode="decimal" autocomplete="off" maxlength="12" placeholder="<?php esc_attr_e( 'e.g. 8.33', 'timetools-core' ); ?>" aria-describedby="tt-td-dec-out">
				</div>
			</div>
			<p class="tt-convert__label"><?php esc_html_e( 'Hours and minutes', 'timetools-core' ); ?></p>
			<output class="tt-convert__out" id="tt-td-dec-out" for="tt-td-dec" aria-live="polite"><span class="tt-convert__value" data-value></span><span class="tt-convert__sub" data-sub><?php echo esc_html( $timetools_td_i18n['emptyDec'] ); ?></span></output>
		</form>
	</div>
	<p class="tt-convert__note"><?php esc_html_e( 'Everything is worked out in this browser. Nothing you type is saved or sent anywhere.', 'timetools-core' ); ?></p>
	<noscript><p class="tt-field__help"><?php esc_html_e( 'The converter needs JavaScript. The full chart below works without it.', 'timetools-core' ); ?></p></noscript>
</section>
<?php
/** This action is documented in tools/time-card-calculator/template.php */
do_action( 'timetools_after_tool', 'time-to-decimal' );

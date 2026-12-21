<?php
/**
 * Hours From Now calculator: a clock time and date a number of hours from now (or ago).
 *
 * Available: $config (array) from the tool registration.
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$timetools_hfn_i18n = array(
	'invalid'   => __( 'Enter hours like 8, 8.5 or 8:30.', 'timetools-core' ),
	'tooLarge'  => __( 'Enter 10,000 hours or fewer.', 'timetools-core' ),
	'badStart'  => __( 'Enter a start time like 9:00 AM or 14:30.', 'timetools-core' ),
	'today'     => __( 'today', 'timetools-core' ),
	'tomorrow'  => __( 'tomorrow', 'timetools-core' ),
	'yesterday' => __( 'yesterday', 'timetools-core' ),
	/* translators: %s: number of days. */
	'daysLater' => __( '%s days later', 'timetools-core' ),
	/* translators: %s: number of days. */
	'daysEarly' => __( '%s days earlier', 'timetools-core' ),
	/* translators: %s: start time, for example "9:15 PM today". */
	'fromStart' => __( 'Counted from %s.', 'timetools-core' ),
	'now'       => __( 'now', 'timetools-core' ),
	/* translators: 1: days, 2: hours, 3: minutes. */
	'span'      => __( 'That is %1$s d %2$s h %3$s min.', 'timetools-core' ),
);
?>
<section class="tt-tool tt-tool--hfn" id="calculator" aria-labelledby="tt-hfn-title" data-tt-hfn data-i18n="<?php echo esc_attr( wp_json_encode( $timetools_hfn_i18n ) ); ?>">
	<h2 class="tt-tool__title tt-no-anchor" id="tt-hfn-title"><?php esc_html_e( 'Hours from now calculator', 'timetools-core' ); ?></h2>
	<form class="tt-convert" novalidate>
		<div class="tt-convert__panel">
			<div class="tt-convert__fields tt-convert__fields--row">
				<div class="tt-field">
					<label class="tt-field__label" for="tt-hfn-hours"><?php esc_html_e( 'Number of hours', 'timetools-core' ); ?></label>
					<input class="tt-input" type="text" id="tt-hfn-hours" inputmode="decimal" autocomplete="off" maxlength="9" placeholder="8" aria-describedby="tt-hfn-out">
				</div>
				<div class="tt-field">
					<label class="tt-field__label" for="tt-hfn-dir"><?php esc_html_e( 'Direction', 'timetools-core' ); ?></label>
					<select class="tt-select" id="tt-hfn-dir">
						<option value="1" selected><?php esc_html_e( 'From now (later)', 'timetools-core' ); ?></option>
						<option value="-1"><?php esc_html_e( 'Ago (earlier)', 'timetools-core' ); ?></option>
					</select>
				</div>
				<div class="tt-field">
					<label class="tt-field__label" for="tt-hfn-start"><?php esc_html_e( 'Start time (optional)', 'timetools-core' ); ?></label>
					<input class="tt-input" type="text" id="tt-hfn-start" inputmode="text" autocomplete="off" maxlength="10" placeholder="<?php esc_attr_e( 'Now', 'timetools-core' ); ?>" aria-describedby="tt-hfn-start-help">
					<p class="tt-field__help" id="tt-hfn-start-help"><?php esc_html_e( 'Leave empty to count from the current time.', 'timetools-core' ); ?></p>
				</div>
			</div>
			<p class="tt-convert__label"><?php esc_html_e( 'Result', 'timetools-core' ); ?></p>
			<output class="tt-convert__out tt-hfn__out" id="tt-hfn-out" for="tt-hfn-hours tt-hfn-dir tt-hfn-start" aria-live="polite"><span class="tt-convert__value" data-value>—</span><span class="tt-convert__sub" data-sub></span><span class="tt-convert__sub" data-sub2></span></output>
		</div>
	</form>
	<div class="tt-hfn__quick">
		<div class="tt-table-wrap" tabindex="0" role="region" aria-labelledby="tt-hfn-quick-caption">
			<table data-quick>
				<caption id="tt-hfn-quick-caption"><?php esc_html_e( 'Common amounts (dates shown when not today)', 'timetools-core' ); ?></caption>
				<thead><tr><th scope="col"><?php esc_html_e( 'Hours', 'timetools-core' ); ?></th><th scope="col"><?php esc_html_e( 'From now', 'timetools-core' ); ?></th><th scope="col"><?php esc_html_e( 'Ago', 'timetools-core' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( array( 1, 2, 3, 4, 5, 6, 8, 10, 12, 16, 18, 24, 36, 48, 72 ) as $timetools_hfn_h ) : ?>
					<tr data-hours="<?php echo esc_attr( $timetools_hfn_h ); ?>"><th scope="row"><?php echo esc_html( $timetools_hfn_h ); ?></th><td>—</td><td>—</td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
	<p class="tt-convert__note"><?php esc_html_e( 'Uses the clock and time zone of this device. Nothing you type is saved or sent anywhere.', 'timetools-core' ); ?></p>
	<noscript><p class="tt-field__help"><?php esc_html_e( 'The calculator needs JavaScript to read the current time.', 'timetools-core' ); ?></p></noscript>
</section>
<?php
/** This action is documented in tools/time-card-calculator/template.php */
do_action( 'timetools_after_tool', 'hours-from-now' );

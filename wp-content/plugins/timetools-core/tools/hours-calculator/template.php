<?php
/**
 * Hours Calculator: add and subtract amounts of hours and minutes.
 *
 * Available: $config (array) from the tool registration.
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'timetools_core_hc_row' ) ) {
	/**
	 * Prints one row. $i is a number, or '__I__' for the template copy.
	 *
	 * @param int|string $i    Row index.
	 * @param int        $sign 1 to add, -1 to subtract.
	 */
	function timetools_core_hc_row( $i, $sign = 1 ) {
		$base = 'tt-hc-r' . $i;
		?>
		<li class="tt-hc-row" data-row>
			<div class="tt-hc-row__cell tt-hc-row__sign">
				<label class="tt-hc-row__label" for="<?php echo esc_attr( $base . '-sign' ); ?>"><?php esc_html_e( 'Add or subtract', 'timetools-core' ); ?><span class="screen-reader-text" data-rownum></span></label>
				<select class="tt-select" id="<?php echo esc_attr( $base . '-sign' ); ?>" data-field="sign">
					<option value="1"<?php selected( $sign, 1 ); ?>><?php esc_html_e( '+ Add', 'timetools-core' ); ?></option>
					<option value="-1"<?php selected( $sign, -1 ); ?>><?php esc_html_e( '− Subtract', 'timetools-core' ); ?></option>
				</select>
			</div>
			<div class="tt-hc-row__cell">
				<label class="tt-hc-row__label" for="<?php echo esc_attr( $base . '-h' ); ?>"><?php esc_html_e( 'Hours', 'timetools-core' ); ?><span class="screen-reader-text" data-rownum></span></label>
				<input class="tt-input" type="text" id="<?php echo esc_attr( $base . '-h' ); ?>" data-field="hours" inputmode="decimal" autocomplete="off" maxlength="10" placeholder="0">
			</div>
			<div class="tt-hc-row__cell">
				<label class="tt-hc-row__label" for="<?php echo esc_attr( $base . '-m' ); ?>"><?php esc_html_e( 'Minutes', 'timetools-core' ); ?><span class="screen-reader-text" data-rownum></span></label>
				<input class="tt-input" type="text" id="<?php echo esc_attr( $base . '-m' ); ?>" data-field="minutes" inputmode="numeric" autocomplete="off" maxlength="6" placeholder="0">
			</div>
			<button type="button" class="tt-button tt-button--ghost tt-button--small tt-hc-row__remove" data-action="remove"><?php timetools_core_hc_icon( 'remove' ); ?><span class="screen-reader-text" data-remove-label><?php esc_html_e( 'Remove this row', 'timetools-core' ); ?></span></button>
		</li>
		<?php
	}

	/**
	 * Prints a theme icon when the theme provides one.
	 *
	 * @param string $name Icon name.
	 */
	function timetools_core_hc_icon( $name ) {
		if ( function_exists( 'timetools_icon' ) ) {
			echo timetools_icon( $name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme returns trusted inline SVG.
		}
	}
}

$timetools_hc_i18n = array(
	'error'   => __( 'Use numbers only: hours like 7 or 7.5, whole minutes like 45.', 'timetools-core' ),
	/* translators: 1: days, 2: hours, 3: minutes. */
	'days'    => __( '%1$s d %2$s h %3$s min', 'timetools-core' ),
	'removed' => __( 'Row removed.', 'timetools-core' ),
	'cleared' => __( 'All rows cleared.', 'timetools-core' ),
	'max'     => __( 'You can add up to 20 rows.', 'timetools-core' ),
	/* translators: %s: row number. */
	'row'     => __( ', row %s', 'timetools-core' ),
	/* translators: %s: row number. */
	'remove'  => __( 'Remove row %s', 'timetools-core' ),
);
?>
<section class="tt-tool tt-tool--hc" id="calculator" aria-labelledby="tt-hc-title" data-tt-hc data-i18n="<?php echo esc_attr( wp_json_encode( $timetools_hc_i18n ) ); ?>">
	<h2 class="tt-tool__title tt-no-anchor" id="tt-hc-title"><?php esc_html_e( 'Add and subtract hours', 'timetools-core' ); ?></h2>
	<form class="tt-hc" novalidate>
		<ol class="tt-hc__rows" data-rows>
			<?php
			timetools_core_hc_row( 0, 1 );
			timetools_core_hc_row( 1, 1 );
			?>
		</ol>
		<template data-template="row"><?php timetools_core_hc_row( '__I__', 1 ); ?></template>
		<p class="tt-field__error tt-hc__error" data-error hidden></p>
		<div class="tt-hc__add">
			<button type="button" class="tt-button tt-button--secondary tt-button--small" data-action="add"><?php timetools_core_hc_icon( 'add' ); ?><?php esc_html_e( 'Add a row', 'timetools-core' ); ?></button>
			<button type="button" class="tt-button tt-button--ghost tt-button--small" data-action="clear"><?php timetools_core_hc_icon( 'delete' ); ?><?php esc_html_e( 'Clear all', 'timetools-core' ); ?></button>
		</div>
		<div class="tt-result" aria-live="polite">
			<div class="tt-result__total">
				<span><?php esc_html_e( 'Total', 'timetools-core' ); ?></span>
				<span class="tt-result__total-value" data-out="hm">0:00</span>
			</div>
			<dl class="tt-result__rows">
				<div class="tt-result__row"><dt><?php esc_html_e( 'Decimal hours', 'timetools-core' ); ?></dt><dd data-out="dec">0.00</dd></div>
				<div class="tt-result__row"><dt><?php esc_html_e( 'Total minutes', 'timetools-core' ); ?></dt><dd data-out="mins">0</dd></div>
				<div class="tt-result__row"><dt><?php esc_html_e( 'In days', 'timetools-core' ); ?></dt><dd data-out="days">0 d 0 h 0 min</dd></div>
			</dl>
		</div>
	</form>
	<p class="tt-convert__note"><?php esc_html_e( 'Everything is worked out in this browser. Nothing you type is saved or sent anywhere.', 'timetools-core' ); ?></p>
	<noscript><p class="tt-field__help"><?php esc_html_e( 'The calculator needs JavaScript turned on.', 'timetools-core' ); ?></p></noscript>
</section>
<?php
/** This action is documented in tools/time-card-calculator/template.php */
do_action( 'timetools_after_tool', 'hours-calculator' );

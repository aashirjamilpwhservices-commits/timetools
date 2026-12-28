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
				<input class="tt-input" type="text" id="<?php echo esc_attr( $base . '-h' ); ?>" data-field="hours" inputmode="decimal" autocomplete="off" maxlength="10" placeholder="<?php esc_attr_e( 'e.g. 7', 'timetools-core' ); ?>">
			</div>
			<div class="tt-hc-row__cell">
				<label class="tt-hc-row__label" for="<?php echo esc_attr( $base . '-m' ); ?>"><?php esc_html_e( 'Minutes', 'timetools-core' ); ?><span class="screen-reader-text" data-rownum></span></label>
				<input class="tt-input" type="text" id="<?php echo esc_attr( $base . '-m' ); ?>" data-field="minutes" inputmode="numeric" autocomplete="off" maxlength="6" placeholder="<?php esc_attr_e( 'e.g. 45', 'timetools-core' ); ?>">
			</div>
			<button type="button" class="tt-button tt-button--ghost tt-button--small tt-hc-row__remove" data-action="remove"><?php timetools_core_hc_icon( 'remove' ); ?><span class="screen-reader-text" data-remove-label><?php esc_html_e( 'Remove this row', 'timetools-core' ); ?></span></button>
			<p class="tt-field__error tt-hc-row__msg" data-row-error hidden></p>
			<p class="tt-field__help tt-hc-row__msg" data-row-note hidden></p>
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
	/* translators: %s: row number. */
	'error1'    => __( 'Row %s has an error, so the total is not shown. Fix it or remove the row.', 'timetools-core' ),
	/* translators: %s: row numbers, e.g. 1, 3. */
	'error'     => __( 'Rows %s have errors, so the total is not shown. Fix them or remove the rows.', 'timetools-core' ),
	'rowErrors' => array(
		'invalid'  => __( 'Use numbers only: hours like 7 or 7.5, whole minutes like 45.', 'timetools-core' ),
		'negative' => __( 'No minus sign: choose "− Subtract" for this row instead.', 'timetools-core' ),
	),
	'empty'     => __( 'Enter hours or minutes in a row to see the total.', 'timetools-core' ),
	/* translators: 1: total h:mm, 2: decimal hours. */
	'live'      => __( 'Total %1$s, %2$s decimal hours.', 'timetools-core' ),
	/* translators: 1: hours moved, 2: the same in minutes. */
	'moved'     => __( '%2$s minutes moved into hours (+%1$s h). The total is the same.', 'timetools-core' ),
	/* translators: 1: days, 2: hours, 3: minutes. */
	'days'      => __( '%1$s d %2$s h %3$s min', 'timetools-core' ),
	'removed'   => __( 'Row removed.', 'timetools-core' ),
	'cleared'   => __( 'All rows cleared.', 'timetools-core' ),
	'max'       => __( 'You can add up to 20 rows.', 'timetools-core' ),
	/* translators: %s: row number. */
	'row'       => __( ', row %s', 'timetools-core' ),
	/* translators: %s: row number. */
	'remove'    => __( 'Remove row %s', 'timetools-core' ),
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
		<div class="tt-hc__add">
			<button type="button" class="tt-button tt-button--secondary tt-button--small" data-action="add"><?php timetools_core_hc_icon( 'add' ); ?><?php esc_html_e( 'Add a row', 'timetools-core' ); ?></button>
			<button type="button" class="tt-button tt-button--ghost tt-button--small" data-action="clear"><?php timetools_core_hc_icon( 'delete' ); ?><?php esc_html_e( 'Clear all', 'timetools-core' ); ?></button>
		</div>
		<div class="tt-result">
			<p class="tt-field__error tt-hc__error" data-error hidden></p>
			<p class="tt-result__note tt-hc__status" data-status><?php esc_html_e( 'Enter hours or minutes in a row to see the total. Use whole minutes; 90 minutes counts as 1 hour 30 minutes.', 'timetools-core' ); ?></p>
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
		<p class="screen-reader-text" data-live aria-live="polite"></p>
		<div class="tt-hc-bar" data-bar aria-hidden="true">
			<span class="tt-hc-bar__label"><?php esc_html_e( 'Total', 'timetools-core' ); ?></span>
			<span class="tt-hc-bar__value" data-bar-out="hm">0:00</span>
			<span class="tt-hc-bar__dec">(<span data-bar-out="dec">0.00</span>)</span>
		</div>
	</form>
	<p class="tt-convert__note"><?php esc_html_e( 'Everything is worked out in this browser. Nothing you type is saved or sent anywhere.', 'timetools-core' ); ?></p>
	<noscript><p class="tt-field__help"><?php esc_html_e( 'The calculator needs JavaScript turned on.', 'timetools-core' ); ?></p></noscript>
</section>
<?php
/** This action is documented in tools/time-card-calculator/template.php */
do_action( 'timetools_after_tool', 'hours-calculator' );

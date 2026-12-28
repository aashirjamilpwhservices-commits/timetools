<?php
/**
 * Military Time Converter widget: standard ↔ military, with the spoken form.
 *
 * Available: $config (array) from the tool registration.
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$timetools_mt_i18n = array(
	'invalidStd' => __( 'Enter a time like 7:30 PM.', 'timetools-core' ),
	'invalidMil' => __( 'Enter 4 digits from 0000 to 2359, like 1930.', 'timetools-core' ),
	'ambiguous'  => __( 'Choose AM or PM.', 'timetools-core' ),
	'said'       => __( 'Said', 'timetools-core' ),
	/* translators: 1: standard time, 2: military time, 3: spoken form. */
	'live'       => __( '%1$s is %2$s in military time, said %3$s.', 'timetools-core' ),
);
?>
<section class="tt-tool tt-tool--military" id="converter" aria-labelledby="tt-mt-title" data-tt-military data-i18n="<?php echo esc_attr( wp_json_encode( $timetools_mt_i18n ) ); ?>">
	<h2 class="tt-tool__title tt-no-anchor" id="tt-mt-title"><?php esc_html_e( 'Military time converter', 'timetools-core' ); ?></h2>
	<div class="tt-mt">
		<form class="tt-mt__panel" novalidate data-mt="standard">
			<div class="tt-field">
				<label class="tt-field__label" for="tt-mt-std"><?php esc_html_e( 'Standard time', 'timetools-core' ); ?></label>
				<span class="tt-mt__time">
					<input class="tt-input" type="text" id="tt-mt-std" inputmode="decimal" autocomplete="off" maxlength="10" placeholder="<?php esc_attr_e( 'e.g. 7:30', 'timetools-core' ); ?>" aria-describedby="tt-mt-std-out">
					<select class="tt-select" id="tt-mt-std-mer" aria-label="<?php esc_attr_e( 'AM or PM', 'timetools-core' ); ?>">
						<option value="am"><?php esc_html_e( 'AM', 'timetools-core' ); ?></option>
						<option value="pm" selected><?php esc_html_e( 'PM', 'timetools-core' ); ?></option>
					</select>
				</span>
			</div>
			<p class="tt-mt__label"><?php esc_html_e( 'Military time', 'timetools-core' ); ?></p>
			<output class="tt-mt__out" id="tt-mt-std-out" for="tt-mt-std tt-mt-std-mer" aria-live="off"><span class="tt-mt__value" data-value>—</span><span class="tt-mt__said" data-said></span></output>
		</form>
		<form class="tt-mt__panel" novalidate data-mt="military">
			<div class="tt-field">
				<label class="tt-field__label" for="tt-mt-mil"><?php esc_html_e( 'Military time', 'timetools-core' ); ?></label>
				<input class="tt-input" type="text" id="tt-mt-mil" inputmode="numeric" autocomplete="off" maxlength="10" placeholder="<?php esc_attr_e( 'e.g. 1930', 'timetools-core' ); ?>" aria-describedby="tt-mt-mil-out">
			</div>
			<p class="tt-mt__label"><?php esc_html_e( 'Standard time', 'timetools-core' ); ?></p>
			<output class="tt-mt__out" id="tt-mt-mil-out" for="tt-mt-mil" aria-live="off"><span class="tt-mt__value" data-value>—</span><span class="tt-mt__said" data-said></span></output>
		</form>
	</div>
	<p class="screen-reader-text" data-live aria-live="polite"></p>
	<noscript><p class="tt-field__help"><?php esc_html_e( 'The converter needs JavaScript. The full chart below works without it.', 'timetools-core' ); ?></p></noscript>
</section>
<?php
/** This action is documented in tools/time-card-calculator/template.php */
do_action( 'timetools_after_tool', 'military-time-converter' );

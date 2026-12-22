<?php
/**
 * No Tax on Overtime Calculator: estimates the federal deduction for qualified overtime
 * compensation (2025–2028), the income tax it saves, and what you keep from overtime pay.
 * Everything is worked out in the browser; inputs are kept only in this browser.
 *
 * Available: $config (array) from the tool registration.
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'timetools_core_ntot_icon' ) ) {
	/**
	 * Prints a theme icon when the theme provides one.
	 *
	 * @param string $name Icon name.
	 */
	function timetools_core_ntot_icon( $name ) {
		if ( function_exists( 'timetools_icon' ) ) {
			echo timetools_icon( $name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme returns trusted inline SVG.
		}
	}
}

$timetools_ntot_i18n = array(
	'errors'        => array(
		'hours'  => array(
			'required' => __( 'Enter your overtime hours, for example 10.', 'timetools-core' ),
			'invalid'  => __( 'Use a number of hours, like 10 or 7.5.', 'timetools-core' ),
			'range'    => __( 'That is more overtime than fits in this period. Check the hours and the period.', 'timetools-core' ),
		),
		'count'  => array(
			'range' => __( 'Enter a whole number that fits in one year (up to 53 weeks, 27 pay periods or 12 months).', 'timetools-core' ),
		),
		'rate'   => array(
			'required' => __( 'Enter your regular hourly rate, for example 25.', 'timetools-core' ),
			'invalid'  => __( 'Use dollars and cents only, like 25 or 25.50.', 'timetools-core' ),
			'range'    => __( 'Enter an hourly rate up to $1,000.', 'timetools-core' ),
		),
		'otRate' => array(
			'required' => __( 'Enter your overtime hourly rate, for example 37.50.', 'timetools-core' ),
			'invalid'  => __( 'Use dollars and cents only, like 37.50.', 'timetools-core' ),
			'range'    => __( 'Enter an overtime rate up to $3,000.', 'timetools-core' ),
			'low'      => __( 'The overtime rate must be higher than your regular rate.', 'timetools-core' ),
		),
		'income' => array(
			'invalid' => __( 'Use dollars only, like 52000.', 'timetools-core' ),
			'range'   => __( 'Enter an amount up to $100,000,000.', 'timetools-core' ),
		),
	),
	'fixErrors'     => __( 'Please fix the highlighted fields.', 'timetools-core' ),
	'countLabel'    => array(
		'week'     => __( 'Weeks with this much overtime', 'timetools-core' ),
		'biweekly' => __( 'Pay periods with this much overtime', 'timetools-core' ),
		'month'    => __( 'Months with this much overtime', 'timetools-core' ),
	),
	'status'        => array(
		'single' => __( 'Single', 'timetools-core' ),
		'hoh'    => __( 'Head of household', 'timetools-core' ),
		'mfj'    => __( 'Married filing jointly', 'timetools-core' ),
		'mfs'    => __( 'Married filing separately', 'timetools-core' ),
	),
	/* translators: 1: overtime hours, 2: overtime rate. */
	'hoursLine'     => __( '%1$s overtime hours a year at %2$s an hour', 'timetools-core' ),
	/* translators: %s: amount. */
	'notCapped'     => __( 'Your qualified overtime is under the %s limit, so all of it counts.', 'timetools-core' ),
	/* translators: %s: amount. */
	'capped'        => __( 'Your qualified overtime is over the %s limit, so the deduction stops at the limit.', 'timetools-core' ),
	/* translators: 1: amount removed, 2: income limit. */
	'phased'        => __( 'Your income is over %2$s, so the deduction is reduced by %1$s ($100 for each full $1,000 over).', 'timetools-core' ),
	'mfs'           => __( 'Married people who file separate returns cannot take this deduction. To claim it, file a joint return.', 'timetools-core' ),
	'belowFlsa'     => __( 'Your overtime rate is below 1.5 times your regular rate. Federal law usually requires at least 1.5 times; check your pay with your employer.', 'timetools-core' ),
	'estimated2028' => __( 'The IRS has not published the 2028 tax tables yet, so 2027 brackets and standard deductions are used for 2028.', 'timetools-core' ),
	'withholding'   => __( 'Your employer still withholds tax from overtime as usual. The saving comes back as a bigger refund or a smaller tax bill when you file, unless you update your Form W-4.', 'timetools-core' ),
	/* translators: %s: percent. */
	'marginal'      => __( '%s%% federal bracket', 'timetools-core' ),
	'summaryTitle'  => __( 'No Tax on Overtime estimate', 'timetools-core' ),
	'notes'         => __( 'Notes', 'timetools-core' ),
	'copied'        => __( 'Summary copied.', 'timetools-core' ),
	'linkCopied'    => __( 'Link copied. It holds your numbers after the # sign, which never reaches our server.', 'timetools-core' ),
	'copyFailed'    => __( 'Copying did not work in this browser. Select the text and copy it by hand.', 'timetools-core' ),
	'cleared'       => __( 'All fields cleared.', 'timetools-core' ),
	'example'       => __( 'Example loaded: $25 an hour, 10 overtime hours a week for 50 weeks, single, 2026.', 'timetools-core' ),
	'disclaimer'    => __( 'Federal estimate only, not tax advice. State tax is not included.', 'timetools-core' ),
	/* translators: 1: deduction amount, 2: tax saving amount. */
	'live'          => __( 'Estimated deduction %1$s. Estimated federal income tax saving %2$s.', 'timetools-core' ),
);
$timetools_ntot_years = array( 2025, 2026, 2027, 2028 );
$timetools_ntot_now   = (int) wp_date( 'Y' );
$timetools_ntot_year  = in_array( $timetools_ntot_now, $timetools_ntot_years, true ) ? $timetools_ntot_now : 2026;
?>
<section class="tt-tool tt-tool--ntot" id="calculator" aria-labelledby="tt-nt-title" data-tt-ntot data-i18n="<?php echo esc_attr( wp_json_encode( $timetools_ntot_i18n ) ); ?>">
	<h2 class="tt-tool__title tt-no-anchor" id="tt-nt-title"><?php esc_html_e( 'Estimate your overtime deduction', 'timetools-core' ); ?></h2>
	<form class="tt-nt" novalidate>
		<div class="tt-nt__inputs">
			<fieldset class="tt-nt__group">
				<legend class="tt-nt__legend"><span class="tt-nt__step" aria-hidden="true">1</span><?php esc_html_e( 'Your overtime', 'timetools-core' ); ?></legend>
				<div class="tt-nt__grid">
					<div class="tt-field">
						<label class="tt-field__label" for="tt-nt-hours"><?php esc_html_e( 'Overtime hours', 'timetools-core' ); ?></label>
						<input class="tt-input" type="text" id="tt-nt-hours" name="hours" inputmode="decimal" autocomplete="off" maxlength="7" placeholder="e.g. 10" aria-describedby="tt-nt-hours-help tt-nt-hours-err">
						<p class="tt-field__help" id="tt-nt-hours-help"><?php esc_html_e( 'Hours over 40 in a workweek.', 'timetools-core' ); ?></p>
						<p class="tt-field__error" id="tt-nt-hours-err" data-error="hours" hidden></p>
					</div>
					<div class="tt-field">
						<label class="tt-field__label" for="tt-nt-period"><?php esc_html_e( 'Those hours are for', 'timetools-core' ); ?></label>
						<select class="tt-select" id="tt-nt-period" name="period">
							<option value="week"><?php esc_html_e( 'One week', 'timetools-core' ); ?></option>
							<option value="biweekly"><?php esc_html_e( 'One two-week pay period', 'timetools-core' ); ?></option>
							<option value="month"><?php esc_html_e( 'One month', 'timetools-core' ); ?></option>
							<option value="year"><?php esc_html_e( 'The whole year', 'timetools-core' ); ?></option>
						</select>
					</div>
					<div class="tt-field" data-count-field>
						<label class="tt-field__label" for="tt-nt-count" data-count-label><?php esc_html_e( 'Weeks with this much overtime', 'timetools-core' ); ?></label>
						<input class="tt-input" type="text" id="tt-nt-count" name="count" inputmode="numeric" autocomplete="off" maxlength="2" placeholder="e.g. 52" aria-describedby="tt-nt-count-err">
						<p class="tt-field__error" id="tt-nt-count-err" data-error="count" hidden></p>
					</div>
					<div class="tt-field">
						<label class="tt-field__label" for="tt-nt-rate"><?php esc_html_e( 'Regular hourly rate ($)', 'timetools-core' ); ?></label>
						<input class="tt-input" type="text" id="tt-nt-rate" name="rate" inputmode="decimal" autocomplete="off" maxlength="9" placeholder="e.g. 25" aria-describedby="tt-nt-rate-err">
						<p class="tt-field__error" id="tt-nt-rate-err" data-error="rate" hidden></p>
					</div>
					<div class="tt-field">
						<label class="tt-field__label" for="tt-nt-mode"><?php esc_html_e( 'Overtime pay rate', 'timetools-core' ); ?></label>
						<select class="tt-select" id="tt-nt-mode" name="otMode">
							<option value="1.5"><?php esc_html_e( 'Time and a half (1.5×)', 'timetools-core' ); ?></option>
							<option value="2"><?php esc_html_e( 'Double time (2×)', 'timetools-core' ); ?></option>
							<option value="custom"><?php esc_html_e( 'Another hourly rate', 'timetools-core' ); ?></option>
						</select>
					</div>
					<div class="tt-field" data-otrate-field hidden>
						<label class="tt-field__label" for="tt-nt-otrate"><?php esc_html_e( 'Overtime hourly rate ($)', 'timetools-core' ); ?></label>
						<input class="tt-input" type="text" id="tt-nt-otrate" name="otRate" inputmode="decimal" autocomplete="off" maxlength="9" placeholder="e.g. 37.50" aria-describedby="tt-nt-otrate-err">
						<p class="tt-field__error" id="tt-nt-otrate-err" data-error="otRate" hidden></p>
					</div>
				</div>
			</fieldset>
			<fieldset class="tt-nt__group">
				<legend class="tt-nt__legend"><span class="tt-nt__step" aria-hidden="true">2</span><?php esc_html_e( 'Your tax picture', 'timetools-core' ); ?></legend>
				<div class="tt-nt__grid">
					<div class="tt-field">
						<label class="tt-field__label" for="tt-nt-status"><?php esc_html_e( 'Filing status', 'timetools-core' ); ?></label>
						<select class="tt-select" id="tt-nt-status" name="status">
							<option value="single"><?php esc_html_e( 'Single', 'timetools-core' ); ?></option>
							<option value="hoh"><?php esc_html_e( 'Head of household', 'timetools-core' ); ?></option>
							<option value="mfj"><?php esc_html_e( 'Married filing jointly', 'timetools-core' ); ?></option>
							<option value="mfs"><?php esc_html_e( 'Married filing separately', 'timetools-core' ); ?></option>
						</select>
					</div>
					<div class="tt-field">
						<label class="tt-field__label" for="tt-nt-year"><?php esc_html_e( 'Tax year', 'timetools-core' ); ?></label>
						<select class="tt-select" id="tt-nt-year" name="year">
							<?php foreach ( $timetools_ntot_years as $timetools_ntot_y ) : ?>
								<option value="<?php echo esc_attr( $timetools_ntot_y ); ?>"<?php selected( $timetools_ntot_y, $timetools_ntot_year ); ?>><?php echo esc_html( $timetools_ntot_y ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="tt-field tt-nt__wide">
						<label class="tt-field__label" for="tt-nt-income"><?php esc_html_e( 'Other income for the year ($)', 'timetools-core' ); ?></label>
						<input class="tt-input" type="text" id="tt-nt-income" name="income" inputmode="decimal" autocomplete="off" maxlength="14" placeholder="e.g. 52000" aria-describedby="tt-nt-income-help tt-nt-income-err">
						<p class="tt-field__help" id="tt-nt-income-help"><?php esc_html_e( 'Regular pay and other taxable income before this overtime (both spouses if filing jointly). Used for your tax bracket and the income limit.', 'timetools-core' ); ?></p>
						<p class="tt-field__error" id="tt-nt-income-err" data-error="income" hidden></p>
					</div>
				</div>
			</fieldset>
			<div class="tt-nt__buttons">
				<button type="submit" class="tt-button tt-button--primary"><?php timetools_core_ntot_icon( 'calculate' ); ?><?php esc_html_e( 'Calculate', 'timetools-core' ); ?></button>
				<button type="button" class="tt-button tt-button--secondary" data-action="example"><?php esc_html_e( 'Load example', 'timetools-core' ); ?></button>
				<button type="button" class="tt-button tt-button--ghost" data-action="clear"><?php timetools_core_ntot_icon( 'delete' ); ?><?php esc_html_e( 'Clear', 'timetools-core' ); ?></button>
			</div>
			<p class="tt-field__error tt-nt__summary-error" data-error-summary role="alert" hidden></p>
		</div>
		<div class="tt-nt__side">
			<div class="tt-result tt-nt__result" data-result>
				<div class="tt-result__header">
					<h3 class="tt-result__title tt-no-anchor"><?php esc_html_e( 'Your estimate', 'timetools-core' ); ?></h3>
					<span class="tt-nt__badge" data-out="marginal" hidden></span>
				</div>
				<div class="tt-result__total">
					<span><?php esc_html_e( 'Estimated tax saving', 'timetools-core' ); ?></span>
					<span class="tt-result__total-value" data-out="saving">$0.00</span>
				</div>
				<dl class="tt-result__rows">
					<div class="tt-result__row"><dt><?php esc_html_e( 'Total overtime pay', 'timetools-core' ); ?></dt><dd data-out="otPay">$0.00</dd></div>
					<div class="tt-result__row"><dt><?php esc_html_e( 'Qualified overtime (the premium half)', 'timetools-core' ); ?></dt><dd data-out="qualified">$0.00</dd></div>
					<div class="tt-result__row"><dt><?php esc_html_e( 'Estimated deduction', 'timetools-core' ); ?></dt><dd data-out="deduction">$0.00</dd></div>
					<div class="tt-result__row"><dt><?php esc_html_e( 'Federal income tax on the overtime', 'timetools-core' ); ?></dt><dd data-out="incomeTaxOnOt">$0.00</dd></div>
					<div class="tt-result__row"><dt><?php esc_html_e( 'Social Security and Medicare on the overtime', 'timetools-core' ); ?></dt><dd data-out="fica">$0.00</dd></div>
					<div class="tt-result__row tt-nt__keep"><dt><?php esc_html_e( 'Overtime you keep (before state tax)', 'timetools-core' ); ?></dt><dd data-out="keep">$0.00</dd></div>
				</dl>
				<ul class="tt-nt__notes" data-notes hidden></ul>
				<p class="tt-result__note"><?php esc_html_e( 'Federal estimate only, not tax advice. State tax is not included.', 'timetools-core' ); ?></p>
			</div>
			<p class="screen-reader-text" data-live aria-live="polite"></p>
			<div class="tt-field tt-nt__notes-field">
				<label class="tt-field__label" for="tt-nt-notes"><?php esc_html_e( 'Notes for your printout (optional)', 'timetools-core' ); ?></label>
				<textarea class="tt-textarea" id="tt-nt-notes" name="notes" rows="2" maxlength="500" placeholder="e.g. Pay stubs January to June"></textarea>
			</div>
			<div class="tt-nt__actions">
				<button type="button" class="tt-button tt-button--primary" data-action="print"><?php timetools_core_ntot_icon( 'print' ); ?><?php esc_html_e( 'Print or save as PDF', 'timetools-core' ); ?></button>
				<button type="button" class="tt-button tt-button--secondary" data-action="copy"><?php timetools_core_ntot_icon( 'content_copy' ); ?><?php esc_html_e( 'Copy summary', 'timetools-core' ); ?></button>
				<button type="button" class="tt-button tt-button--secondary" data-action="link"><?php timetools_core_ntot_icon( 'content_copy' ); ?><?php esc_html_e( 'Copy link', 'timetools-core' ); ?></button>
			</div>
			<p class="tt-nt__privacy"><?php timetools_core_ntot_icon( 'lock' ); ?><span><?php esc_html_e( 'Worked out in your browser. Your numbers are kept only on this device and are never sent to a server.', 'timetools-core' ); ?></span></p>
		</div>
	</form>
	<noscript><p class="tt-field__help"><?php esc_html_e( 'The calculator needs JavaScript turned on. The rules and worked example below work without it.', 'timetools-core' ); ?></p></noscript>
</section>
<?php
/** This action is documented in tools/time-card-calculator/template.php */
do_action( 'timetools_after_tool', 'no-tax-on-overtime' );

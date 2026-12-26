<?php
/**
 * Paycheck Calculator: one tool for every state page. The page's own state is pre-selected
 * (config "pages": tool entry slug => state code); the dropdown switches state without a reload.
 * Everything is worked out in the browser; inputs are kept only in this browser.
 *
 * Available: $config (array) from the tool registration.
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'timetools_core_pc_icon' ) ) {
	/**
	 * Prints a theme icon when the theme provides one.
	 *
	 * @param string $name Icon name.
	 */
	function timetools_core_pc_icon( $name ) {
		if ( function_exists( 'timetools_icon' ) ) {
			echo timetools_icon( $name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme returns trusted inline SVG.
		}
	}
}

$timetools_pc_states = isset( $config['states'] ) ? (array) $config['states'] : array();
$timetools_pc_state  = isset( $config['default'] ) ? (string) $config['default'] : 'TX';
$timetools_pc_post   = get_queried_object();
if ( $timetools_pc_post instanceof WP_Post && isset( $config['pages'][ $timetools_pc_post->post_name ] ) ) {
	$timetools_pc_state = (string) $config['pages'][ $timetools_pc_post->post_name ];
}

$timetools_pc_i18n = array(
	'errors'       => array(
		'rate'            => array(
			'required' => __( 'Enter your hourly rate, for example 25.', 'timetools-core' ),
			'invalid'  => __( 'Use dollars and cents only, like 25 or 25.50.', 'timetools-core' ),
			'range'    => __( 'Enter an hourly rate up to $100,000.', 'timetools-core' ),
			'zero'     => __( 'Your hourly rate needs to be more than $0.', 'timetools-core' ),
		),
		'hours'           => array(
			'required' => __( 'Enter the hours you work in a week, for example 40.', 'timetools-core' ),
			'invalid'  => __( 'Use a number of hours, like 40 or 37.5.', 'timetools-core' ),
			'range'    => __( 'A week has 168 hours. Enter 168 or fewer.', 'timetools-core' ),
		),
		'otHours'         => array(
			'invalid' => __( 'Use a number of hours, like 5 or 2.5. Leave it empty for none.', 'timetools-core' ),
			'range'   => __( 'Enter 128 overtime hours or fewer.', 'timetools-core' ),
			'week'    => __( 'Regular and overtime hours together can\'t be more than 168 in a week.', 'timetools-core' ),
		),
		'salary'          => array(
			'required' => __( 'Enter your yearly salary, for example 60000.', 'timetools-core' ),
			'invalid'  => __( 'Use dollars only, like 60000 or 60,000.', 'timetools-core' ),
			'range'    => __( 'Enter a salary up to $100,000,000.', 'timetools-core' ),
			'zero'     => __( 'Your salary needs to be more than $0.', 'timetools-core' ),
		),
		'money'           => array(
			'invalid' => __( 'Use dollars and cents only, like 100 or 100.50. Leave it empty for none.', 'timetools-core' ),
			'range'   => __( 'That amount is too large. Check it and try again.', 'timetools-core' ),
		),
		'deductionsTotal' => __( 'Your deductions add up to more than this paycheck. Lower one of them.', 'timetools-core' ),
	),
	'fixErrors'    => __( 'Fix the highlighted field to see your paycheck.', 'timetools-core' ),
	'lines'        => array(
		'gross'          => __( 'Gross pay', 'timetools-core' ),
		'federal'        => __( 'Federal income tax withholding', 'timetools-core' ),
		'socialSecurity' => __( 'Social Security (6.2%)', 'timetools-core' ),
		'medicare'       => __( 'Medicare (1.45%)', 'timetools-core' ),
		'addlMedicare'   => __( 'Additional Medicare (0.9%)', 'timetools-core' ),
		/* translators: %s: state name. */
		'stateIncomeTax' => __( '%s state income tax', 'timetools-core' ),
		'waCares'        => __( 'WA Cares premium (0.58%)', 'timetools-core' ),
		'waPaidLeave'    => __( 'WA Paid Leave premium (employee share, about 0.807%)', 'timetools-core' ),
		'k401'           => __( '401(k) / 403(b)', 'timetools-core' ),
		'cafeteria'      => __( 'Health, HSA, FSA (pre-tax)', 'timetools-core' ),
		'postTax'        => __( 'After-tax deductions', 'timetools-core' ),
		'net'            => __( 'Take-home pay', 'timetools-core' ),
	),
	/* translators: %s: state name. */
	'noStateTax'   => __( '%s has no state income tax on wages.', 'timetools-core' ),
	'exemptNote'   => __( 'Approved exemption: no WA Cares premium.', 'timetools-core' ),
	'employerPay'  => __( 'Your employer pays this premium for you.', 'timetools-core' ),
	'capNote'      => __( 'Stops once your wages for the year reach $184,500.', 'timetools-core' ),
	'annualised'   => __( 'Annualised estimate: every paycheck this year is assumed to match this one. Add your year-to-date pay under Optional details for an exact Social Security, Medicare and Paid Leave figure on a high paycheck.', 'timetools-core' ),
	'ytdNote'      => __( 'This paycheck uses your year-to-date pay for the Social Security, Additional Medicare and Paid Leave caps. The yearly column assumes every paycheck matches this one.', 'timetools-core' ),
	'freq'         => array(
		'weekly'      => __( 'weekly', 'timetools-core' ),
		'biweekly'    => __( 'biweekly', 'timetools-core' ),
		'semimonthly' => __( 'semimonthly', 'timetools-core' ),
		'monthly'     => __( 'monthly', 'timetools-core' ),
	),
	'status'       => array(
		'single' => __( 'Single', 'timetools-core' ),
		'mfj'    => __( 'Married filing jointly', 'timetools-core' ),
		'hoh'    => __( 'Head of household', 'timetools-core' ),
	),
	'summaryTitle' => __( 'Paycheck estimate (2026)', 'timetools-core' ),
	'perCheck'     => __( 'Per paycheck', 'timetools-core' ),
	'perYear'      => __( 'Per year', 'timetools-core' ),
	'effective'    => __( 'Effective tax rate', 'timetools-core' ),
	'keepShare'    => __( 'Take-home share of gross', 'timetools-core' ),
	/* translators: 1: hourly rate, 2: hours, 3: overtime hours, 4: multiplier. */
	'hourlyLine'   => __( '%1$s an hour, %2$s hours a week, %3$s overtime hours at %4$s×', 'timetools-core' ),
	/* translators: %s: salary. */
	'salaryLine'   => __( '%s a year', 'timetools-core' ),
	'copied'       => __( 'Summary copied.', 'timetools-core' ),
	'copyFailed'   => __( 'Copying did not work in this browser. Select the text and copy it by hand.', 'timetools-core' ),
	'reset'        => __( 'Back to the example: $25 an hour, 40 hours a week, biweekly, single.', 'timetools-core' ),
	/* translators: 1: take-home per paycheck, 2: gross per paycheck. */
	'live'         => __( 'Take-home pay %1$s per paycheck from %2$s gross.', 'timetools-core' ),
	'disclaimer'   => __( 'Estimate for education only, not tax or legal advice. Your actual withholding depends on your employer\'s payroll, your year-to-date pay, your W-4 and elections, and current federal and state law.', 'timetools-core' ),
);
?>
<section class="tt-tool tt-tool--paycheck" id="calculator" aria-labelledby="tt-pc-title" data-tt-paycheck data-state="<?php echo esc_attr( $timetools_pc_state ); ?>" data-i18n="<?php echo esc_attr( wp_json_encode( $timetools_pc_i18n ) ); ?>">
	<h2 class="tt-tool__title tt-no-anchor" id="tt-pc-title"><?php esc_html_e( 'Work out your take-home pay', 'timetools-core' ); ?></h2>
	<form class="tt-pc" novalidate>
		<div class="tt-pc__inputs">
			<div class="tt-pc__grid">
				<div class="tt-field">
					<label class="tt-field__label" for="tt-pc-state"><?php esc_html_e( 'State you work in', 'timetools-core' ); ?></label>
					<select class="tt-select" id="tt-pc-state" name="state">
						<?php foreach ( $timetools_pc_states as $timetools_pc_code => $timetools_pc_name ) : ?>
							<option value="<?php echo esc_attr( $timetools_pc_code ); ?>"<?php selected( $timetools_pc_code, $timetools_pc_state ); ?>><?php echo esc_html( $timetools_pc_name ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<fieldset class="tt-field tt-pc__paytype">
					<legend class="tt-field__label"><?php esc_html_e( 'How you are paid', 'timetools-core' ); ?></legend>
					<div class="tt-pc__segment">
						<input type="radio" id="tt-pc-hourly" name="payType" value="hourly" checked>
						<label for="tt-pc-hourly"><?php esc_html_e( 'Hourly', 'timetools-core' ); ?></label>
						<input type="radio" id="tt-pc-salary-type" name="payType" value="salary">
						<label for="tt-pc-salary-type"><?php esc_html_e( 'Salary', 'timetools-core' ); ?></label>
					</div>
				</fieldset>
			</div>

			<div class="tt-pc__grid" data-mode="hourly">
				<div class="tt-field">
					<label class="tt-field__label" for="tt-pc-rate"><?php esc_html_e( 'Hourly rate ($)', 'timetools-core' ); ?></label>
					<input class="tt-input" type="text" id="tt-pc-rate" name="rate" value="25" inputmode="decimal" autocomplete="off" maxlength="10" aria-describedby="tt-pc-rate-err">
					<p class="tt-field__error" id="tt-pc-rate-err" data-error="rate" hidden></p>
				</div>
				<div class="tt-field">
					<label class="tt-field__label" for="tt-pc-hours"><?php esc_html_e( 'Hours per week', 'timetools-core' ); ?></label>
					<input class="tt-input" type="text" id="tt-pc-hours" name="hours" value="40" inputmode="decimal" autocomplete="off" maxlength="6" aria-describedby="tt-pc-hours-err">
					<p class="tt-field__error" id="tt-pc-hours-err" data-error="hours" hidden></p>
				</div>
				<div class="tt-field">
					<label class="tt-field__label" for="tt-pc-ot"><?php esc_html_e( 'Overtime hours per week', 'timetools-core' ); ?></label>
					<input class="tt-input" type="text" id="tt-pc-ot" name="otHours" inputmode="decimal" autocomplete="off" maxlength="6" placeholder="0" aria-describedby="tt-pc-ot-help tt-pc-ot-err">
					<p class="tt-field__help" id="tt-pc-ot-help"><?php esc_html_e( 'Hours over 40. Leave empty for none.', 'timetools-core' ); ?></p>
					<p class="tt-field__error" id="tt-pc-ot-err" data-error="otHours" hidden></p>
				</div>
				<div class="tt-field">
					<label class="tt-field__label" for="tt-pc-mult"><?php esc_html_e( 'Overtime pay rate', 'timetools-core' ); ?></label>
					<select class="tt-select" id="tt-pc-mult" name="otMult">
						<option value="1.5"><?php esc_html_e( '1.5× (time and a half)', 'timetools-core' ); ?></option>
						<option value="2"><?php esc_html_e( '2× (double time)', 'timetools-core' ); ?></option>
					</select>
				</div>
			</div>

			<div class="tt-pc__grid" data-mode="salary" hidden>
				<div class="tt-field tt-pc__wide">
					<label class="tt-field__label" for="tt-pc-salary"><?php esc_html_e( 'Yearly salary ($)', 'timetools-core' ); ?></label>
					<input class="tt-input" type="text" id="tt-pc-salary" name="salary" value="60000" inputmode="decimal" autocomplete="off" maxlength="14" aria-describedby="tt-pc-salary-err">
					<p class="tt-field__error" id="tt-pc-salary-err" data-error="salary" hidden></p>
				</div>
			</div>

			<div class="tt-pc__grid">
				<div class="tt-field">
					<label class="tt-field__label" for="tt-pc-freq"><?php esc_html_e( 'How often you are paid', 'timetools-core' ); ?></label>
					<select class="tt-select" id="tt-pc-freq" name="frequency">
						<option value="weekly"><?php esc_html_e( 'Weekly', 'timetools-core' ); ?></option>
						<option value="biweekly" selected><?php esc_html_e( 'Biweekly (every 2 weeks)', 'timetools-core' ); ?></option>
						<option value="semimonthly"><?php esc_html_e( 'Semimonthly (twice a month)', 'timetools-core' ); ?></option>
						<option value="monthly"><?php esc_html_e( 'Monthly', 'timetools-core' ); ?></option>
					</select>
				</div>
				<div class="tt-field">
					<label class="tt-field__label" for="tt-pc-status"><?php esc_html_e( 'Filing status (W-4 Step 1c)', 'timetools-core' ); ?></label>
					<select class="tt-select" id="tt-pc-status" name="status">
						<option value="single"><?php esc_html_e( 'Single', 'timetools-core' ); ?></option>
						<option value="mfj"><?php esc_html_e( 'Married filing jointly', 'timetools-core' ); ?></option>
						<option value="hoh"><?php esc_html_e( 'Head of household', 'timetools-core' ); ?></option>
					</select>
				</div>
			</div>

			<fieldset class="tt-pc__wa" data-wa hidden>
				<legend class="tt-pc__wa-title"><?php esc_html_e( 'Washington premiums', 'timetools-core' ); ?></legend>
				<span class="tt-pc__check">
					<input type="checkbox" id="tt-pc-pfml" name="paidLeaveEmployerPays">
					<label for="tt-pc-pfml"><?php esc_html_e( 'My employer pays my WA Paid Leave premium', 'timetools-core' ); ?></label>
				</span>
				<span class="tt-pc__check">
					<input type="checkbox" id="tt-pc-wacares" name="waCaresExempt">
					<label for="tt-pc-wacares"><?php esc_html_e( 'I have an approved WA Cares exemption', 'timetools-core' ); ?></label>
				</span>
			</fieldset>

			<details class="tt-pc__more" data-more>
				<summary class="tt-pc__more-summary"><?php esc_html_e( 'Optional details', 'timetools-core' ); ?> <span class="tt-pc__more-hint"><?php esc_html_e( 'W-4, 401(k), health and other deductions, year-to-date pay', 'timetools-core' ); ?></span><?php timetools_core_pc_icon( 'keyboard_arrow_down' ); ?></summary>
				<div class="tt-pc__more-body">
					<p class="tt-pc__more-group"><?php esc_html_e( 'Form W-4 (2020 or later)', 'timetools-core' ); ?></p>
					<span class="tt-pc__check">
						<input type="checkbox" id="tt-pc-step2" name="step2">
						<label for="tt-pc-step2"><?php esc_html_e( 'Step 2 box checked (multiple jobs, or spouse also works)', 'timetools-core' ); ?></label>
					</span>
					<div class="tt-pc__grid">
						<?php
						$timetools_pc_money = array(
							'dependents'  => array( __( 'Step 3: dependents amount ($ per year)', 'timetools-core' ), __( '$2,200 per child under 17, $500 per other dependent.', 'timetools-core' ) ),
							'otherIncome' => array( __( 'Step 4(a): other income ($ per year)', 'timetools-core' ), '' ),
							'deductions'  => array( __( 'Step 4(b): deductions ($ per year)', 'timetools-core' ), '' ),
							'extra'       => array( __( 'Step 4(c): extra withholding ($ per paycheck)', 'timetools-core' ), '' ),
						);
						foreach ( $timetools_pc_money as $timetools_pc_name => $timetools_pc_def ) :
							$timetools_pc_id = 'tt-pc-' . strtolower( $timetools_pc_name );
							?>
							<div class="tt-field">
								<label class="tt-field__label" for="<?php echo esc_attr( $timetools_pc_id ); ?>"><?php echo esc_html( $timetools_pc_def[0] ); ?></label>
								<input class="tt-input" type="text" id="<?php echo esc_attr( $timetools_pc_id ); ?>" name="<?php echo esc_attr( $timetools_pc_name ); ?>" inputmode="decimal" autocomplete="off" maxlength="14" placeholder="0" aria-describedby="<?php echo esc_attr( ( $timetools_pc_def[1] ? $timetools_pc_id . '-help ' : '' ) . $timetools_pc_id . '-err' ); ?>">
								<?php if ( $timetools_pc_def[1] ) : ?>
									<p class="tt-field__help" id="<?php echo esc_attr( $timetools_pc_id . '-help' ); ?>"><?php echo esc_html( $timetools_pc_def[1] ); ?></p>
								<?php endif; ?>
								<p class="tt-field__error" id="<?php echo esc_attr( $timetools_pc_id . '-err' ); ?>" data-error="<?php echo esc_attr( $timetools_pc_name ); ?>" hidden></p>
							</div>
						<?php endforeach; ?>
					</div>
					<p class="tt-pc__more-group"><?php esc_html_e( 'Deductions from each paycheck', 'timetools-core' ); ?></p>
					<div class="tt-pc__grid">
						<?php
						$timetools_pc_money = array(
							'k401'      => array( __( 'Pre-tax 401(k) or 403(b) ($)', 'timetools-core' ), __( 'Lowers income tax, not Social Security or Medicare.', 'timetools-core' ) ),
							'cafeteria' => array( __( 'Pre-tax health, HSA or FSA ($)', 'timetools-core' ), __( 'Lowers income tax, Social Security and Medicare.', 'timetools-core' ) ),
							'postTax'   => array( __( 'After-tax deductions ($)', 'timetools-core' ), __( 'Roth 401(k), union dues and similar. Lowers take-home only.', 'timetools-core' ) ),
							'ytd'       => array( __( 'Gross pay so far this year ($)', 'timetools-core' ), __( 'Before this paycheck. Used only for the Social Security, Additional Medicare and Paid Leave caps.', 'timetools-core' ) ),
						);
						foreach ( $timetools_pc_money as $timetools_pc_name => $timetools_pc_def ) :
							$timetools_pc_id = 'tt-pc-' . strtolower( $timetools_pc_name );
							?>
							<div class="tt-field">
								<label class="tt-field__label" for="<?php echo esc_attr( $timetools_pc_id ); ?>"><?php echo esc_html( $timetools_pc_def[0] ); ?></label>
								<input class="tt-input" type="text" id="<?php echo esc_attr( $timetools_pc_id ); ?>" name="<?php echo esc_attr( $timetools_pc_name ); ?>" inputmode="decimal" autocomplete="off" maxlength="14" placeholder="0" aria-describedby="<?php echo esc_attr( $timetools_pc_id . '-help ' . $timetools_pc_id . '-err' ); ?>">
								<p class="tt-field__help" id="<?php echo esc_attr( $timetools_pc_id . '-help' ); ?>"><?php echo esc_html( $timetools_pc_def[1] ); ?></p>
								<p class="tt-field__error" id="<?php echo esc_attr( $timetools_pc_id . '-err' ); ?>" data-error="<?php echo esc_attr( $timetools_pc_name ); ?>" hidden></p>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</details>
			<p class="tt-field__error" data-error="deductionsTotal" role="alert" hidden></p>
		</div>

		<div class="tt-pc__side">
			<div class="tt-result tt-pc__result" data-result>
				<div class="tt-result__header">
					<h3 class="tt-result__title tt-no-anchor"><?php esc_html_e( 'Your paycheck', 'timetools-core' ); ?></h3>
					<span class="tt-pc__badge" data-out="freq"><?php echo esc_html( ( isset( $timetools_pc_states[ $timetools_pc_state ] ) ? $timetools_pc_states[ $timetools_pc_state ] : '' ) . ' · ' . $timetools_pc_i18n['freq']['biweekly'] ); ?></span>
				</div>
				<div class="tt-result__total">
					<span><?php esc_html_e( 'Take-home pay per paycheck', 'timetools-core' ); ?></span>
					<span class="tt-result__total-value" data-out="net">$0.00</span>
					<span class="tt-pc__net-year" data-out="netYear">&nbsp;</span>
				</div>
				<p class="tt-field__error tt-pc__fix" data-fix hidden></p>
				<table class="tt-pc__table">
					<caption class="screen-reader-text"><?php esc_html_e( 'Paycheck breakdown per paycheck and per year', 'timetools-core' ); ?></caption>
					<thead>
						<tr><th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Item', 'timetools-core' ); ?></span></th><th scope="col"><?php esc_html_e( 'Per paycheck', 'timetools-core' ); ?></th><th scope="col"><?php esc_html_e( 'Per year', 'timetools-core' ); ?></th></tr>
					</thead>
					<tbody data-rows>
						<?php
						// Placeholder lines for this state's default result, so the table already has its
						// final height and nothing below it moves when the script fills in the numbers.
						$timetools_pc_name  = isset( $timetools_pc_states[ $timetools_pc_state ] ) ? $timetools_pc_states[ $timetools_pc_state ] : '';
						$timetools_pc_lines = array(
							array( $timetools_pc_i18n['lines']['gross'], '', 'tt-pc__gross' ),
							array( $timetools_pc_i18n['lines']['federal'], '', '' ),
							array( $timetools_pc_i18n['lines']['socialSecurity'], '', '' ),
							array( $timetools_pc_i18n['lines']['medicare'], '', '' ),
							array( sprintf( $timetools_pc_i18n['lines']['stateIncomeTax'], $timetools_pc_name ), sprintf( $timetools_pc_i18n['noStateTax'], $timetools_pc_name ), 'tt-pc__state' ),
						);
						if ( 'WA' === $timetools_pc_state ) {
							$timetools_pc_lines[] = array( $timetools_pc_i18n['lines']['waCares'], '', '' );
							$timetools_pc_lines[] = array( $timetools_pc_i18n['lines']['waPaidLeave'], '', '' );
						}
						$timetools_pc_lines[] = array( $timetools_pc_i18n['lines']['net'], '', 'tt-pc__net' );
						foreach ( $timetools_pc_lines as $timetools_pc_line ) {
							printf(
								'<tr%1$s><th scope="row">%2$s%3$s</th><td>—</td><td>—</td></tr>',
								$timetools_pc_line[2] ? ' class="' . esc_attr( $timetools_pc_line[2] ) . '"' : '',
								esc_html( $timetools_pc_line[0] ),
								$timetools_pc_line[1] ? '<span class="tt-pc__note">' . esc_html( $timetools_pc_line[1] ) . '</span>' : ''
							);
						}
						?>
					</tbody>
				</table>
				<dl class="tt-pc__rates">
					<div><dt><?php esc_html_e( 'Effective tax rate', 'timetools-core' ); ?></dt><dd data-out="effective">0.0%</dd></div>
					<div><dt><?php esc_html_e( 'You keep', 'timetools-core' ); ?></dt><dd data-out="keep">0.0%</dd></div>
				</dl>
				<p class="tt-result__note" data-out="basis"></p>
			</div>
			<p class="screen-reader-text" data-live aria-live="polite"></p>
			<div class="tt-pc__actions">
				<button type="button" class="tt-button tt-button--primary" data-action="print"><?php timetools_core_pc_icon( 'print' ); ?><?php esc_html_e( 'Print or save as PDF', 'timetools-core' ); ?></button>
				<button type="button" class="tt-button tt-button--secondary" data-action="copy"><?php timetools_core_pc_icon( 'content_copy' ); ?><?php esc_html_e( 'Copy summary', 'timetools-core' ); ?></button>
				<button type="button" class="tt-button tt-button--ghost" data-action="reset"><?php esc_html_e( 'Reset', 'timetools-core' ); ?></button>
			</div>
			<p class="tt-pc__privacy"><?php timetools_core_pc_icon( 'lock' ); ?><span><?php esc_html_e( 'What you type stays in this browser. It is never sent to a server.', 'timetools-core' ); ?></span></p>
		</div>
	</form>
	<div class="tt-callout tt-callout--info tt-pc__disclaimer">
		<p><?php echo esc_html( $timetools_pc_i18n['disclaimer'] ); ?> <?php esc_html_e( 'Check with your employer, the official agency, or a qualified tax or legal professional.', 'timetools-core' ); ?></p>
	</div>
	<noscript><p class="tt-field__help"><?php esc_html_e( 'The calculator needs JavaScript turned on. The tables and worked examples below work without it.', 'timetools-core' ); ?></p></noscript>
</section>
<?php
/** This action is documented in tools/time-card-calculator/template.php */
do_action( 'timetools_after_tool', 'paycheck' );

<?php
/**
 * Paycheck Calculator: one tool for every state page. The page fixes the state (config "pages":
 * tool entry slug => state code); there is no in-page state switch, so a Texas URL never shows
 * another state's result. Other states are reached through their own pages (links below the tool).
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
$timetools_pc_name = isset( $timetools_pc_states[ $timetools_pc_state ] ) ? $timetools_pc_states[ $timetools_pc_state ] : '';
$timetools_pc_wa   = 'WA' === $timetools_pc_state;
// Which capped items a year-to-date figure affects, in this state.
$timetools_pc_caps = $timetools_pc_wa ? __( 'Social Security, Medicare and Paid Leave', 'timetools-core' ) : __( 'Social Security and Medicare', 'timetools-core' );

$timetools_pc_i18n = array(
	'errors'         => array(
		'rate'            => array(
			'required' => __( 'Enter your hourly rate, for example 25.', 'timetools-core' ),
			'invalid'  => __( 'Enter your hourly rate as a number, like 25 or 25.50.', 'timetools-core' ),
			'range'    => __( 'Enter an hourly rate up to $100,000.', 'timetools-core' ),
			'zero'     => __( 'Enter an hourly rate above zero, like 25.', 'timetools-core' ),
		),
		'hours'           => array(
			'required' => __( 'Enter your regular hours per week, for example 40.', 'timetools-core' ),
			'invalid'  => __( 'Enter hours as a number, like 40 or 37.5.', 'timetools-core' ),
			'range'    => __( 'A week has 168 hours. Enter 168 or fewer.', 'timetools-core' ),
		),
		'otHours'         => array(
			'invalid' => __( 'Enter overtime hours as a number, like 5 or 2.5, or leave it empty.', 'timetools-core' ),
			'range'   => __( 'Enter 128 overtime hours or fewer.', 'timetools-core' ),
			'week'    => __( 'Regular and overtime hours together can\'t be more than 168 in a week.', 'timetools-core' ),
		),
		'otMultCustom'    => array(
			'required' => __( 'Enter your overtime multiplier, for example 1.25.', 'timetools-core' ),
			'invalid'  => __( 'Enter the multiplier as a number, like 1.25.', 'timetools-core' ),
			'zero'     => __( 'Enter a multiplier above zero, like 1.25.', 'timetools-core' ),
			'range'    => __( 'Enter a multiplier of 10 or less.', 'timetools-core' ),
		),
		'salary'          => array(
			'required' => __( 'Enter your yearly salary, for example 60000.', 'timetools-core' ),
			'invalid'  => __( 'Enter your yearly salary as a number above zero, like 60000.', 'timetools-core' ),
			'range'    => __( 'Enter a salary up to $100,000,000.', 'timetools-core' ),
			'zero'     => __( 'Enter your yearly salary as a number above zero, like 60000.', 'timetools-core' ),
		),
		'money'           => array(
			'invalid' => __( 'Enter dollars and cents only, like 100 or 100.50, or leave it empty.', 'timetools-core' ),
			'range'   => __( 'That amount is too large. Check it and try again.', 'timetools-core' ),
		),
		'deductionsTotal' => __( 'Your deductions add up to more than this paycheck. Lower one of them.', 'timetools-core' ),
	),
	'empty'          => __( 'Enter your pay to see your take-home pay.', 'timetools-core' ),
	'fixErrors'      => __( 'Fix this to see your take-home pay:', 'timetools-core' ),
	'fixDeductions'  => __( 'Your deductions add up to more than this paycheck.', 'timetools-core' ),
	'required'       => array(
		'hourly' => __( 'Only your pay and hours are required. Everything else is optional.', 'timetools-core' ),
		'salary' => __( 'Only your salary is required. Everything else is optional.', 'timetools-core' ),
	),
	'fieldNames'     => array(
		'rate'         => __( 'Hourly rate', 'timetools-core' ),
		'hours'        => __( 'Regular hours per week', 'timetools-core' ),
		'otHours'      => __( 'Overtime hours per week', 'timetools-core' ),
		'otMultCustom' => __( 'Overtime multiplier', 'timetools-core' ),
		'salary'       => __( 'Yearly salary', 'timetools-core' ),
		'dependents'   => __( 'Dependents amount', 'timetools-core' ),
		'otherIncome'  => __( 'Other income', 'timetools-core' ),
		'deductions'   => __( 'Extra deductions', 'timetools-core' ),
		'extra'        => __( 'Extra withholding', 'timetools-core' ),
		'k401'         => __( '401(k) or 403(b)', 'timetools-core' ),
		'cafeteria'    => __( 'Pre-tax health, HSA or FSA', 'timetools-core' ),
		'postTax'      => __( 'After-tax deductions', 'timetools-core' ),
		'bonus'        => __( 'Bonus', 'timetools-core' ),
		'ytd'          => __( 'Year-to-date gross pay', 'timetools-core' ),
	),
	'lines'          => array(
		'regular'          => __( 'Regular pay', 'timetools-core' ),
		'bonus'            => __( 'Bonus', 'timetools-core' ),
		'gross'            => __( 'Gross pay', 'timetools-core' ),
		'federal'          => __( 'Federal income tax withholding', 'timetools-core' ),
		'federalBonus'     => __( 'Federal withholding on bonus (22%)', 'timetools-core' ),
		'extraWithholding' => __( 'Extra withholding (W-4 Step 4c)', 'timetools-core' ),
		'socialSecurity'   => __( 'Social Security (6.2%)', 'timetools-core' ),
		'medicare'         => __( 'Medicare (1.45%)', 'timetools-core' ),
		'addlMedicare'     => __( 'Additional Medicare (0.9%)', 'timetools-core' ),
		/* translators: %s: state name. */
		'stateIncomeTax'   => __( '%s state income tax', 'timetools-core' ),
		'waCares'          => __( 'WA Cares premium (0.58%)', 'timetools-core' ),
		'waPaidLeave'      => __( 'WA Paid Leave premium (employee share, about 0.807%)', 'timetools-core' ),
		'k401'             => __( '401(k) / 403(b)', 'timetools-core' ),
		'cafeteria'        => __( 'Health, HSA, FSA (pre-tax)', 'timetools-core' ),
		'postTax'          => __( 'After-tax deductions', 'timetools-core' ),
		'total'            => __( 'Total deductions', 'timetools-core' ),
		'net'              => __( 'Take-home pay', 'timetools-core' ),
	),
	/* translators: %s: state name. */
	'noStateTax'     => __( '%s has no state income tax on wages.', 'timetools-core' ),
	'exemptNote'     => __( 'Approved exemption: no WA Cares premium.', 'timetools-core' ),
	'employerPay'    => __( 'Your employer pays this premium for you.', 'timetools-core' ),
	'capNote'        => __( 'Stops once your wages for the year reach $184,500.', 'timetools-core' ),
	/* translators: 1: number of paychecks, 2: one paycheck, 3: their total. */
	'roundNote'      => __( '%1$s paychecks of %2$s add up to %3$s because each paycheck is rounded to the cent; the yearly deductions and take-home pay use that total.', 'timetools-core' ),
	'ssSpread'       => __( 'Spread evenly across the year up to the $184,500 cap. Enter year-to-date pay for an accurate single paycheck.', 'timetools-core' ),
	'ssHint'         => __( 'On 2026 wages up to $184,500.', 'timetools-core' ),
	/* translators: %s: hours moved, e.g. 5. */
	'movedNote'      => __( 'Moved %s hours over 40 to Overtime hours.', 'timetools-core' ),
	'restoredNotice' => __( 'Showing your last entries', 'timetools-core' ),
	'sharedNotice'   => __( 'Showing values from a shared link', 'timetools-core' ),
	'linkCopied'     => __( 'Link copied. It holds the values you entered; anyone with it can see them.', 'timetools-core' ),
	/* translators: %s: the capped items in this state, e.g. "Social Security and Medicare". */
	'annualized'     => sprintf( __( 'Annualized estimate: every paycheck this year is assumed to match this one. Add your year-to-date pay under Optional details for an exact %s figure on a high paycheck.', 'timetools-core' ), $timetools_pc_caps ),
	/* translators: %s: the capped items in this state. */
	'ytdNote'        => sprintf( __( 'This paycheck uses your year-to-date pay for the %s caps. The yearly column assumes every other paycheck this year matches this one.', 'timetools-core' ), $timetools_pc_caps ),
	'bonusNote'      => __( 'The yearly column counts the bonus once.', 'timetools-core' ),
	'ssCapWarn'      => __( 'Enter year-to-date pay for an accurate single paycheck; without it the yearly Social Security cap is spread evenly across the year.', 'timetools-core' ),
	'freq'           => array(
		'weekly'      => __( 'weekly', 'timetools-core' ),
		'biweekly'    => __( 'biweekly', 'timetools-core' ),
		'semimonthly' => __( 'semimonthly', 'timetools-core' ),
		'monthly'     => __( 'monthly', 'timetools-core' ),
	),
	'status'         => array(
		'single' => __( 'Single', 'timetools-core' ),
		'mfj'    => __( 'Married filing jointly', 'timetools-core' ),
		'mfs'    => __( 'Married filing separately', 'timetools-core' ),
		'hoh'    => __( 'Head of household', 'timetools-core' ),
	),
	'summaryTitle'   => __( 'Paycheck estimate (2026)', 'timetools-core' ),
	'perYear'        => __( 'Per year', 'timetools-core' ),
	'shares'         => array(
		'taxes'      => __( 'Federal + FICA', 'timetools-core' ),
		'premiums'   => __( 'WA premiums', 'timetools-core' ),
		'deductions' => __( 'Your deductions', 'timetools-core' ),
		'keep'       => __( 'You keep', 'timetools-core' ),
	),
	/* translators: 1: hourly rate, 2: hours, 3: overtime hours, 4: multiplier. */
	'hourlyLine'     => __( '%1$s an hour, %2$s regular hours a week, %3$s overtime hours at %4$s×', 'timetools-core' ),
	/* translators: %s: salary. */
	'salaryLine'     => __( '%s a year', 'timetools-core' ),
	'copied'         => __( 'Summary copied.', 'timetools-core' ),
	'copyFailed'     => __( 'Copying did not work in this browser. Select the text and copy it by hand.', 'timetools-core' ),
	'cleared'        => __( 'Cleared. Enter your pay to see your take-home pay.', 'timetools-core' ),
	/* translators: 1: state name, 2: take-home per paycheck, 3: gross per paycheck, 4: pay frequency. */
	'live'           => __( '%1$s: take-home pay %2$s per paycheck from %3$s gross, paid %4$s.', 'timetools-core' ),
	'disclaimer'     => __( 'Estimate for education only, not tax or legal advice. Your actual withholding depends on your employer\'s payroll, your year-to-date pay, your W-4 and elections, and current federal and state law.', 'timetools-core' ),
);

/**
 * Prints one text field of the paycheck form. Labels always stay visible; the placeholder is
 * only an example. $o: label, ph (example), help (array of lines), req (bool), opt (bool),
 * max (maxlength), extra (attribute string, already escaped).
 */
$timetools_pc_field = static function ( $name, $o ) {
	$id    = 'tt-pc-' . strtolower( $name );
	$help  = isset( $o['help'] ) ? array_filter( (array) $o['help'] ) : array();
	$desc  = array();
	$req   = ! empty( $o['req'] );
	$warn  = ! empty( $o['warn'] );
	$class = isset( $o['class'] ) ? ' ' . $o['class'] : '';
	if ( $help ) {
		$desc[] = $id . '-help';
	}
	if ( $warn ) {
		$desc[] = $id . '-warn';
	}
	$desc[] = $id . '-err';
	?>
	<div class="tt-field<?php echo esc_attr( $class ); ?>">
		<label class="tt-field__label" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $o['label'] ); ?>
			<?php if ( $req ) : ?>
				<span class="tt-pc__tag tt-pc__tag--req"><?php esc_html_e( 'Required', 'timetools-core' ); ?></span>
			<?php elseif ( ! empty( $o['opt'] ) ) : ?>
				<span class="tt-pc__tag"><?php esc_html_e( 'Optional', 'timetools-core' ); ?></span>
			<?php endif; ?>
		</label>
		<input class="tt-input" type="text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" inputmode="decimal" autocomplete="off" maxlength="<?php echo esc_attr( isset( $o['max'] ) ? $o['max'] : 14 ); ?>" placeholder="<?php echo esc_attr( $o['ph'] ); ?>" aria-describedby="<?php echo esc_attr( implode( ' ', $desc ) ); ?>"<?php echo $req ? ' aria-required="true"' : ''; ?>>
		<?php if ( $help ) : ?>
			<p class="tt-field__help" id="<?php echo esc_attr( $id . '-help' ); ?>"><?php echo esc_html( implode( ' ', $help ) ); ?></p>
		<?php endif; ?>
		<?php if ( $warn ) : ?>
			<p class="tt-pc__warn" id="<?php echo esc_attr( $id . '-warn' ); ?>" data-warn="<?php echo esc_attr( $name ); ?>" data-text="<?php echo esc_attr( $o['warn'] ); ?>" aria-live="polite"></p>
		<?php endif; ?>
		<p class="tt-field__error" id="<?php echo esc_attr( $id . '-err' ); ?>" data-error="<?php echo esc_attr( $name ); ?>" hidden></p>
	</div>
	<?php
};
$timetools_pc_yearly = __( 'Yearly amount from your W-4 — not per paycheck.', 'timetools-core' );
$timetools_pc_check  = __( 'Amount per paycheck.', 'timetools-core' );

/**
 * Prints a checkbox with its help line; the whole row is a 44px touch target.
 */
$timetools_pc_checkbox = static function ( $id, $name, $label, $help ) {
	?>
	<div class="tt-pc__check">
		<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" aria-describedby="<?php echo esc_attr( $id . '-help' ); ?>">
		<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
		<p class="tt-field__help" id="<?php echo esc_attr( $id . '-help' ); ?>"><?php echo esc_html( $help ); ?></p>
	</div>
	<?php
};
?>
<section class="tt-tool tt-tool--paycheck" id="calculator" aria-labelledby="tt-pc-title" data-tt-paycheck data-state="<?php echo esc_attr( $timetools_pc_state ); ?>" data-i18n="<?php echo esc_attr( wp_json_encode( $timetools_pc_i18n ) ); ?>">
	<div class="tt-pc__head">
		<h2 class="tt-tool__title tt-no-anchor" id="tt-pc-title"><?php esc_html_e( 'Work out your take-home pay', 'timetools-core' ); ?></h2>
		<p class="tt-pc__trust"><?php esc_html_e( 'Free · No sign-up · Entries stay in your browser', 'timetools-core' ); ?></p>
	</div>
	<form class="tt-pc" novalidate>
		<div class="tt-pc__inputs">
			<p class="tt-pc__required" data-required><?php echo esc_html( $timetools_pc_i18n['required']['hourly'] ); ?></p>
			<p class="tt-tool-notice tt-pc__restored" data-restored hidden><?php timetools_core_pc_icon( 'history' ); ?><span><?php esc_html_e( 'Showing your last entries', 'timetools-core' ); ?></span> <button type="button" class="tt-tool-notice__action" data-action="clear"><?php esc_html_e( 'Clear', 'timetools-core' ); ?></button></p>

			<div class="tt-pc__grid">
				<fieldset class="tt-field tt-pc__choice">
					<legend class="tt-field__label"><?php esc_html_e( 'How you are paid', 'timetools-core' ); ?></legend>
					<div class="tt-pc__segment">
						<input type="radio" id="tt-pc-hourly" name="payType" value="hourly" checked>
						<label for="tt-pc-hourly"><?php esc_html_e( 'Hourly', 'timetools-core' ); ?></label>
						<input type="radio" id="tt-pc-salary-type" name="payType" value="salary">
						<label for="tt-pc-salary-type"><?php esc_html_e( 'Salary', 'timetools-core' ); ?></label>
					</div>
				</fieldset>
				<div class="tt-field">
					<label class="tt-field__label" for="tt-pc-freq"><?php esc_html_e( 'How often you are paid', 'timetools-core' ); ?></label>
					<select class="tt-select" id="tt-pc-freq" name="frequency">
						<option value="weekly"><?php esc_html_e( 'Weekly', 'timetools-core' ); ?></option>
						<option value="biweekly" selected><?php esc_html_e( 'Biweekly (every 2 weeks)', 'timetools-core' ); ?></option>
						<option value="semimonthly"><?php esc_html_e( 'Semimonthly (twice a month)', 'timetools-core' ); ?></option>
						<option value="monthly"><?php esc_html_e( 'Monthly', 'timetools-core' ); ?></option>
					</select>
				</div>
			</div>

			<div class="tt-pc__grid" data-mode="hourly">
				<?php
				$timetools_pc_field(
					'rate',
					array(
						'label' => __( 'Hourly rate ($ per hour)', 'timetools-core' ),
						'ph'    => __( 'e.g. 25', 'timetools-core' ),
						'req'   => true,
						'max'   => 10,
					)
				);
				$timetools_pc_field(
					'hours',
					array(
						'label' => __( 'Regular hours per week (up to 40)', 'timetools-core' ),
						'ph'    => __( 'e.g. 40', 'timetools-core' ),
						'help'  => __( 'Put hours over 40 in Overtime hours below.', 'timetools-core' ),
						'req'   => true,
						'warn'  => __( 'Hours over 40 are calculated as overtime below.', 'timetools-core' ),
						'max'   => 6,
					)
				);
				$timetools_pc_field(
					'otHours',
					array(
						'label' => __( 'Overtime hours per week', 'timetools-core' ),
						'ph'    => __( 'e.g. 5', 'timetools-core' ),
						'help'  => __( 'Hours over 40 in a week. Leave empty for none.', 'timetools-core' ),
						'opt'   => true,
						'max'   => 6,
					)
				);
				?>
				<fieldset class="tt-field tt-pc__choice">
					<legend class="tt-field__label"><?php esc_html_e( 'Overtime pay rate', 'timetools-core' ); ?></legend>
					<div class="tt-pc__segment tt-pc__segment--3">
						<input type="radio" id="tt-pc-mult-15" name="otMult" value="1.5" checked>
						<label for="tt-pc-mult-15"><?php esc_html_e( '1.5×', 'timetools-core' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(time and a half)', 'timetools-core' ); ?></span></label>
						<input type="radio" id="tt-pc-mult-2" name="otMult" value="2">
						<label for="tt-pc-mult-2"><?php esc_html_e( '2×', 'timetools-core' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(double time)', 'timetools-core' ); ?></span></label>
						<input type="radio" id="tt-pc-mult-other" name="otMult" value="other">
						<label for="tt-pc-mult-other"><?php esc_html_e( 'Other', 'timetools-core' ); ?></label>
					</div>
				</fieldset>
				<div class="tt-pc__wide" data-custom-mult hidden>
					<?php
					$timetools_pc_field(
						'otMultCustom',
						array(
							'label' => __( 'Overtime multiplier (× your hourly rate)', 'timetools-core' ),
							'ph'    => __( 'e.g. 1.25', 'timetools-core' ),
							'help'  => __( 'A number above zero, e.g. 1.25.', 'timetools-core' ),
							'req'   => true,
							'max'   => 5,
						)
					);
					?>
				</div>
			</div>

			<div class="tt-pc__grid" data-mode="salary" hidden>
				<?php
				$timetools_pc_field(
					'salary',
					array(
						'label' => __( 'Yearly salary ($ per year, before taxes)', 'timetools-core' ),
						'ph'    => __( 'e.g. 60000', 'timetools-core' ),
						'req'   => true,
						'class' => 'tt-pc__wide',
					)
				);
				?>
			</div>

			<div class="tt-pc__grid">
				<div class="tt-field">
					<label class="tt-field__label" for="tt-pc-status"><?php esc_html_e( 'Filing status', 'timetools-core' ); ?></label>
					<select class="tt-select" id="tt-pc-status" name="status" aria-describedby="tt-pc-status-help">
						<option value="single"><?php esc_html_e( 'Single', 'timetools-core' ); ?></option>
						<option value="mfj"><?php esc_html_e( 'Married filing jointly', 'timetools-core' ); ?></option>
						<option value="mfs"><?php esc_html_e( 'Married filing separately', 'timetools-core' ); ?></option>
						<option value="hoh"><?php esc_html_e( 'Head of household', 'timetools-core' ); ?></option>
					</select>
					<p class="tt-field__help" id="tt-pc-status-help"><?php esc_html_e( 'As shown on your W-4.', 'timetools-core' ); ?></p>
				</div>
			</div>

			<?php if ( $timetools_pc_wa ) : ?>
				<fieldset class="tt-pc__wa">
					<legend class="tt-pc__wa-title"><?php esc_html_e( 'Washington premiums', 'timetools-core' ); ?></legend>
					<?php
					$timetools_pc_checkbox( 'tt-pc-pfml', 'paidLeaveEmployerPays', __( 'My employer pays my WA Paid Leave premium', 'timetools-core' ), __( 'Check only if your pay stub shows no Paid Leave deduction.', 'timetools-core' ) );
					$timetools_pc_checkbox( 'tt-pc-wacares', 'waCaresExempt', __( 'I have an approved WA Cares exemption', 'timetools-core' ), __( 'Check only if the Employment Security Department approved your exemption (for example, as a qualifying veteran, military spouse or out-of-state resident).', 'timetools-core' ) );
					?>
				</fieldset>
			<?php endif; ?>

			<details class="tt-pc__more" data-more>
				<summary class="tt-pc__more-summary"><span class="tt-pc__more-title"><?php esc_html_e( 'Optional details', 'timetools-core' ); ?></span> <span class="tt-pc__more-hint"><?php esc_html_e( 'Open this if your pay stub shows 401(k), health, bonus, or extra withholding.', 'timetools-core' ); ?></span><?php timetools_core_pc_icon( 'keyboard_arrow_down' ); ?></summary>
				<div class="tt-pc__more-body">
					<fieldset class="tt-pc__group">
						<legend class="tt-pc__more-group"><?php esc_html_e( 'From your W-4 (yearly amounts)', 'timetools-core' ); ?></legend>
						<?php $timetools_pc_checkbox( 'tt-pc-step2', 'step2', __( 'Two jobs, or spouse works too (W-4 Step 2c)', 'timetools-core' ), __( 'Withholds more from each paycheck.', 'timetools-core' ) ); ?>
						<div class="tt-pc__grid">
							<?php
							$timetools_pc_field(
								'dependents',
								array(
									'label' => __( 'Dependents (W-4 Step 3, $ per year)', 'timetools-core' ),
									'ph'    => __( 'e.g. 2200', 'timetools-core' ),
									'help'  => array( $timetools_pc_yearly, __( '$2,200 per child under 17, $500 per other dependent.', 'timetools-core' ) ),
								)
							);
							$timetools_pc_field(
								'otherIncome',
								array(
									'label' => __( 'Other income (W-4 Step 4a, $ per year)', 'timetools-core' ),
									'ph'    => __( 'e.g. 5000', 'timetools-core' ),
									'help'  => $timetools_pc_yearly,
								)
							);
							$timetools_pc_field(
								'deductions',
								array(
									'label' => __( 'Extra deductions (W-4 Step 4b, $ per year)', 'timetools-core' ),
									'ph'    => __( 'e.g. 3000', 'timetools-core' ),
									'help'  => $timetools_pc_yearly,
								)
							);
							?>
						</div>
					</fieldset>
					<fieldset class="tt-pc__group">
						<legend class="tt-pc__more-group"><?php esc_html_e( 'Per paycheck deductions', 'timetools-core' ); ?></legend>
						<div class="tt-pc__grid">
							<?php
							$timetools_pc_field(
								'k401',
								array(
									'label' => __( '401(k) or 403(b) ($ per paycheck)', 'timetools-core' ),
									'ph'    => __( 'e.g. 100', 'timetools-core' ),
									'help'  => array( $timetools_pc_check, __( 'Lowers federal income tax, not Social Security or Medicare.', 'timetools-core' ) ),
								)
							);
							$timetools_pc_field(
								'cafeteria',
								array(
									'label' => __( 'Pre-tax health, HSA or FSA ($ per paycheck)', 'timetools-core' ),
									'ph'    => __( 'e.g. 50', 'timetools-core' ),
									'help'  => array( $timetools_pc_check, __( 'Lowers federal tax, Social Security and Medicare.', 'timetools-core' ) ),
								)
							);
							$timetools_pc_field(
								'postTax',
								array(
									'label' => __( 'After-tax deductions ($ per paycheck)', 'timetools-core' ),
									'ph'    => __( 'e.g. 25', 'timetools-core' ),
									'help'  => array( $timetools_pc_check, __( 'Roth 401(k), garnishments, union dues — taken out after tax.', 'timetools-core' ) ),
								)
							);
							$timetools_pc_field(
								'extra',
								array(
									'label' => __( 'Extra withholding (W-4 Step 4c, $ per paycheck)', 'timetools-core' ),
									'ph'    => __( 'e.g. 20', 'timetools-core' ),
									'help'  => array( $timetools_pc_check, __( 'Shown as its own line in the result.', 'timetools-core' ) ),
								)
							);
							$timetools_pc_field(
								'bonus',
								array(
									'label' => __( 'Bonus in this paycheck ($)', 'timetools-core' ),
									'ph'    => __( 'e.g. 1000', 'timetools-core' ),
									'help'  => __( 'Withheld at the 22% federal supplemental rate.', 'timetools-core' ),
								)
							);
							$timetools_pc_field(
								'ytd',
								array(
									'label' => __( 'Year-to-date gross pay ($)', 'timetools-core' ),
									'ph'    => __( 'e.g. 30000', 'timetools-core' ),
									'help'  => __( 'Gross pay already earned this year with this employer. Used for the Social Security cap and Additional Medicare.', 'timetools-core' ),
								)
							);
							?>
						</div>
					</fieldset>
				</div>
			</details>
			<p class="tt-field__error" data-error="deductionsTotal" hidden></p>

			<div class="tt-pc__bar" data-bar aria-hidden="true">
				<span class="tt-pc__bar-label"><?php esc_html_e( 'Take-home per paycheck', 'timetools-core' ); ?></span>
				<span class="tt-pc__bar-value" data-bar-net></span>
				<span class="tt-pc__bar-year" data-bar-year></span>
			</div>
		</div>

		<div class="tt-pc__side">
			<div class="tt-result tt-pc__result is-empty" data-result>
				<div class="tt-result__header">
					<h3 class="tt-result__title tt-no-anchor"><?php esc_html_e( 'Your take-home pay', 'timetools-core' ); ?></h3>
					<span class="tt-pc__badge" data-out="freq"><?php echo esc_html( $timetools_pc_name . ' · ' . $timetools_pc_i18n['freq']['biweekly'] ); ?></span>
				</div>
				<div class="tt-result__total">
					<span><?php esc_html_e( 'Take-home pay per paycheck', 'timetools-core' ); ?></span>
					<span class="tt-result__total-value" data-out="net">—</span>
					<span class="tt-pc__net-year" data-out="netYear">&nbsp;</span>
				</div>
				<div class="tt-pc__status" data-status><?php echo esc_html( $timetools_pc_i18n['empty'] ); ?></div>
				<p class="tt-pc__warn tt-pc__warn--box" data-warn-cap hidden><?php echo esc_html( $timetools_pc_i18n['ssCapWarn'] ); ?></p>
				<table class="tt-pc__table">
					<caption class="screen-reader-text"><?php esc_html_e( 'Paycheck breakdown per paycheck and per year', 'timetools-core' ); ?></caption>
					<thead>
						<tr><th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Item', 'timetools-core' ); ?></span></th><th scope="col"><?php esc_html_e( 'Per paycheck', 'timetools-core' ); ?></th><th scope="col"><?php esc_html_e( 'Per year', 'timetools-core' ); ?></th></tr>
					</thead>
					<tbody data-rows>
						<?php
						// Empty state: the row labels with dashes, never $0.00 or an example amount. The
						// rows match a basic result, so the table keeps its height when numbers arrive.
						$timetools_pc_lines = array(
							array( $timetools_pc_i18n['lines']['gross'], '', 'tt-pc__gross' ),
							array( $timetools_pc_i18n['lines']['federal'], '', '' ),
							array( $timetools_pc_i18n['lines']['socialSecurity'], '', '' ),
							array( $timetools_pc_i18n['lines']['medicare'], '', '' ),
							array( sprintf( $timetools_pc_i18n['lines']['stateIncomeTax'], $timetools_pc_name ), sprintf( $timetools_pc_i18n['noStateTax'], $timetools_pc_name ), 'tt-pc__state' ),
						);
						if ( $timetools_pc_wa ) {
							$timetools_pc_lines[] = array( $timetools_pc_i18n['lines']['waCares'], '', '' );
							$timetools_pc_lines[] = array( $timetools_pc_i18n['lines']['waPaidLeave'], '', '' );
						}
						$timetools_pc_lines[] = array( $timetools_pc_i18n['lines']['total'], '', 'tt-pc__total' );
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
				<div class="tt-pc__shares">
					<dl class="tt-pc__rates">
						<div><dt><?php echo esc_html( $timetools_pc_i18n['shares']['taxes'] ); ?></dt><dd data-share="taxes">—</dd></div>
						<?php if ( $timetools_pc_wa ) : ?>
							<div><dt><?php echo esc_html( $timetools_pc_i18n['shares']['premiums'] ); ?></dt><dd data-share="premiums">—</dd></div>
						<?php endif; ?>
						<div><dt><?php echo esc_html( $timetools_pc_i18n['shares']['deductions'] ); ?></dt><dd data-share="deductions">—</dd></div>
						<div><dt><?php echo esc_html( $timetools_pc_i18n['shares']['keep'] ); ?></dt><dd data-share="keep">—</dd></div>
					</dl>
					<p class="tt-pc__shares-note">
						<?php
						echo esc_html(
							$timetools_pc_wa
								? __( 'Shares of yearly gross pay, adding up to 100%: federal income tax with Social Security and Medicare; WA Cares and Paid Leave; your 401(k), health and after-tax deductions; and what you take home.', 'timetools-core' )
								: __( 'Shares of yearly gross pay, adding up to 100%: federal income tax with Social Security and Medicare; your 401(k), health and after-tax deductions; and what you take home.', 'timetools-core' )
						);
						?>
					</p>
				</div>
				<p class="tt-result__note" data-out="basis"></p>
			</div>
			<p class="screen-reader-text" data-live aria-live="polite"></p>
			<div class="tt-pc__actions">
				<button type="button" class="tt-button tt-button--primary" data-action="print" disabled><?php timetools_core_pc_icon( 'print' ); ?><?php esc_html_e( 'Print or save as PDF', 'timetools-core' ); ?></button>
				<button type="button" class="tt-button tt-button--secondary" data-action="copy" disabled><?php timetools_core_pc_icon( 'content_copy' ); ?><?php esc_html_e( 'Copy summary', 'timetools-core' ); ?></button>
				<button type="button" class="tt-button tt-button--secondary" data-action="share" disabled><?php timetools_core_pc_icon( 'link' ); ?><?php esc_html_e( 'Copy link', 'timetools-core' ); ?></button>
				<button type="button" class="tt-button tt-button--ghost" data-action="clear"><?php esc_html_e( 'Clear', 'timetools-core' ); ?></button>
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

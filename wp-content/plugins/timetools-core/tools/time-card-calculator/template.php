<?php
/**
 * Time Card Calculator interface.
 *
 * The markup of one day and one shift lives only here (functions below). PHP prints the
 * first week; the script clones the <template> copies for more days and shifts, so the
 * server output and the script output can never drift apart. Nothing typed here is sent
 * anywhere: the form has no action and the script saves to this browser only.
 *
 * Available: $config (array) from the tool registration.
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'timetools_core_tc_icon' ) ) {
	/**
	 * Prints a theme icon when the theme provides one (the plugin works without it).
	 *
	 * @param string $name Material Symbols name.
	 */
	function timetools_core_tc_icon( $name ) {
		if ( function_exists( 'timetools_icon' ) ) {
			echo timetools_icon( $name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG built from the theme's own icon data.
		}
	}

	/**
	 * Prints a time field (text input + AM/PM select).
	 *
	 * @param string $id       Field id.
	 * @param string $label_id Id of the visible label.
	 * @param string $context  Ids that give the field its full accessible name.
	 * @param string $mer      Default AM/PM.
	 * @param string $name     Field name inside its row.
	 */
	function timetools_core_tc_time_field( $id, $label_id, $context, $mer, $name ) {
		?>
		<span class="tt-tc-time">
			<input class="tt-input tt-tc-time__input" type="text" id="<?php echo esc_attr( $id ); ?>" data-field="<?php echo esc_attr( $name ); ?>" inputmode="decimal" autocomplete="off" spellcheck="false" maxlength="10" placeholder="<?php echo esc_attr( 'in' === $name || 'lunchOut' === $name ? '9:00' : '5:00' ); ?>"" aria-labelledby="<?php echo esc_attr( $context . ' ' . $label_id ); ?>">
			<select class="tt-select tt-tc-time__mer" data-field="<?php echo esc_attr( $name ); ?>Mer" aria-labelledby="<?php echo esc_attr( $context . ' ' . $label_id . ' tt-tc-ampm' ); ?>">
				<option value="am"<?php selected( $mer, 'am' ); ?>><?php esc_html_e( 'AM', 'timetools-core' ); ?></option>
				<option value="pm"<?php selected( $mer, 'pm' ); ?>><?php esc_html_e( 'PM', 'timetools-core' ); ?></option>
			</select>
		</span>
		<?php
	}

	/**
	 * Prints one shift row.
	 *
	 * @param string|int $d Day index (or the __D__ placeholder).
	 * @param string|int $s Shift index (or the __S__ placeholder).
	 */
	function timetools_core_tc_shift( $d, $s ) {
		$base = "tt-tc-d{$d}-s{$s}";
		$ctx  = "tt-tc-d{$d}-name {$base}-name";
		?>
		<div class="tt-tc-shift" data-shift="<?php echo esc_attr( $s ); ?>">
			<span class="tt-tc-shift__name" id="<?php echo esc_attr( $base . '-name' ); ?>" data-shift-name><?php esc_html_e( 'Shift', 'timetools-core' ); ?> <span data-shift-number><?php echo is_int( $s ) ? esc_html( $s + 1 ) : '__N__'; ?></span></span>
			<div class="tt-tc-cell">
				<label class="tt-tc-cell__label" id="<?php echo esc_attr( $base . '-in-label' ); ?>" for="<?php echo esc_attr( $base . '-in' ); ?>"><?php esc_html_e( 'In', 'timetools-core' ); ?></label>
				<?php timetools_core_tc_time_field( $base . '-in', $base . '-in-label', $ctx, 'am', 'in' ); ?>
			</div>
			<div class="tt-tc-cell">
				<label class="tt-tc-cell__label" id="<?php echo esc_attr( $base . '-out-label' ); ?>" for="<?php echo esc_attr( $base . '-out' ); ?>"><?php esc_html_e( 'Out', 'timetools-core' ); ?></label>
				<?php timetools_core_tc_time_field( $base . '-out', $base . '-out-label', $ctx, 'pm', 'out' ); ?>
			</div>
			<button type="button" class="tt-button tt-button--ghost tt-button--small tt-tc-shift__remove" data-action="remove-shift" aria-labelledby="<?php echo esc_attr( $base . '-remove ' . $ctx ); ?>">
				<?php timetools_core_tc_icon( 'close' ); ?><span class="screen-reader-text" id="<?php echo esc_attr( $base . '-remove' ); ?>"><?php esc_html_e( 'Remove', 'timetools-core' ); ?></span>
			</button>
		</div>
		<?php
	}

	/**
	 * Prints one day.
	 *
	 * @param string|int $d Day index (or the __D__ placeholder).
	 */
	function timetools_core_tc_day( $d ) {
		$base  = "tt-tc-d{$d}";
		$label = is_int( $d ) ? sprintf(
			/* translators: %d: day number in the pay period. */
			__( 'Day %d', 'timetools-core' ),
			$d + 1
		) : '__LABEL__';
		?>
		<fieldset class="tt-tc-day" data-day="<?php echo esc_attr( $d ); ?>" aria-describedby="<?php echo esc_attr( $base . '-msg' ); ?>">
			<legend class="screen-reader-text" data-day-legend><?php echo esc_html( $label ); ?></legend>
			<div class="tt-tc-day__head">
				<span class="tt-tc-day__name" id="<?php echo esc_attr( $base . '-name' ); ?>" data-day-name><?php echo esc_html( $label ); ?></span>
				<span class="tt-tc-day__total" data-day-total aria-live="off">0:00</span>
			</div>
			<div class="tt-tc-day__shifts" data-shifts>
				<?php timetools_core_tc_shift( $d, 0 ); ?>
			</div>
			<div class="tt-tc-day__break" data-break-minutes>
				<label class="tt-tc-cell__label" id="<?php echo esc_attr( $base . '-break-label' ); ?>" for="<?php echo esc_attr( $base . '-break' ); ?>"><?php esc_html_e( 'Unpaid break (min)', 'timetools-core' ); ?></label>
				<input class="tt-input tt-tc-break" type="text" id="<?php echo esc_attr( $base . '-break' ); ?>" data-field="breakMinutes" inputmode="numeric" autocomplete="off" maxlength="5" placeholder="<?php esc_attr_e( 'e.g. 30', 'timetools-core' ); ?>" aria-labelledby="<?php echo esc_attr( $base . '-name ' . $base . '-break-label' ); ?>">
			</div>
			<div class="tt-tc-day__lunch" data-break-punches hidden>
				<div class="tt-tc-cell">
					<label class="tt-tc-cell__label" id="<?php echo esc_attr( $base . '-lo-label' ); ?>" for="<?php echo esc_attr( $base . '-lo' ); ?>"><?php esc_html_e( 'Lunch out', 'timetools-core' ); ?></label>
					<?php timetools_core_tc_time_field( $base . '-lo', $base . '-lo-label', $base . '-name', 'pm', 'lunchOut' ); ?>
				</div>
				<div class="tt-tc-cell">
					<label class="tt-tc-cell__label" id="<?php echo esc_attr( $base . '-li-label' ); ?>" for="<?php echo esc_attr( $base . '-li' ); ?>"><?php esc_html_e( 'Lunch in', 'timetools-core' ); ?></label>
					<?php timetools_core_tc_time_field( $base . '-li', $base . '-li-label', $base . '-name', 'pm', 'lunchIn' ); ?>
				</div>
			</div>
			<div class="tt-tc-day__actions">
				<button type="button" class="tt-button tt-button--secondary tt-button--small tt-tc-copy" data-action="copy-previous" aria-describedby="<?php echo esc_attr( $base . '-name' ); ?>"><?php timetools_core_tc_icon( 'content_copy' ); ?><?php esc_html_e( 'Same as previous day', 'timetools-core' ); ?></button>
				<button type="button" class="tt-button tt-button--ghost tt-button--small" data-action="add-shift" aria-describedby="<?php echo esc_attr( $base . '-name' ); ?>"><?php timetools_core_tc_icon( 'add' ); ?><?php esc_html_e( 'Add shift', 'timetools-core' ); ?></button>
			</div>
			<p class="tt-tc-day__msg" id="<?php echo esc_attr( $base . '-msg' ); ?>" data-day-msg></p>
		</fieldset>
		<?php
	}
}

$timetools_tc_config = array(
	'currency' => isset( $config['currency'] ) ? $config['currency'] : 'USD',
	'locale'   => isset( $config['locale'] ) ? $config['locale'] : 'en-US',
	'i18n'     => array(
		/* translators: %d: day number in the pay period. */
		'day'             => __( 'Day %d', 'timetools-core' ),
		/* translators: %d: week number in the pay period. */
		'week'            => __( 'Week %d', 'timetools-core' ),
		'noEntries'       => __( 'No hours entered yet.', 'timetools-core' ),
		'cleared'         => __( 'Time card cleared.', 'timetools-core' ),
		/* translators: 1: total hours h:mm, 2: decimal hours, 3: regular decimal hours, 4: overtime decimal hours. */
		'summary'         => __( 'Total %1$s hours (%2$s), %3$s regular, %4$s overtime.', 'timetools-core' ),
		/* translators: %s: gross pay amount. */
		'summaryPay'      => __( 'Gross pay estimate %s.', 'timetools-core' ),
		'summaryFix1'     => __( '1 entry needs fixing and is not counted.', 'timetools-core' ),
		/* translators: %d: number of entries with an error. */
		'summaryFix'      => __( '%d entries need fixing and are not counted.', 'timetools-core' ),
		'restoredNotice'  => __( 'Showing your last entries', 'timetools-core' ),
		'sharedNotice'    => __( 'Showing a shared time card', 'timetools-core' ),
		'linkCopied'      => __( 'Link copied. It holds the times you entered (not the name); anyone with it can see them.', 'timetools-core' ),
		/* translators: %s: hourly rate. */
		'hintRate'        => __( '%s an hour', 'timetools-core' ),
		'hintNoRate'      => __( 'add an hourly rate for pay', 'timetools-core' ),
		'hintMore'        => __( 'breaks, rounding, format', 'timetools-core' ),
		'csvDone'         => __( 'CSV file downloaded.', 'timetools-core' ),
		'copied'          => __( 'Copied', 'timetools-core' ),
		'copyDone'        => __( 'Copied. Paste it into Excel or Google Sheets.', 'timetools-core' ),
		'copyFailed'      => __( 'This browser blocked copying. Use Download CSV instead.', 'timetools-core' ),
		'nothingToExport' => __( 'Enter at least one shift first.', 'timetools-core' ),
		'seventhDay'      => __( '7th consecutive day', 'timetools-core' ),
		'overnight'       => __( 'ends next day', 'timetools-core' ),
		/* translators: %d: minutes. */
		'autoBreak'       => __( '%d min break deducted automatically', 'timetools-core' ),
		'errors'          => array(
			'time-invalid'        => __( 'Enter a time like 9:00 or 930.', 'timetools-core' ),
			'time-ambiguous'      => __( 'Add AM or PM.', 'timetools-core' ),
			'missing-in'          => __( 'Clock-in time is missing.', 'timetools-core' ),
			'missing-out'         => __( 'Clock-out time is missing.', 'timetools-core' ),
			'same-time'           => __( 'Clock-in and clock-out are the same time.', 'timetools-core' ),
			'overlap'             => __( 'Two shifts overlap.', 'timetools-core' ),
			'missing-lunch-out'   => __( 'Lunch-out time is missing.', 'timetools-core' ),
			'missing-lunch-in'    => __( 'Lunch-in time is missing.', 'timetools-core' ),
			'lunch-outside-shift' => __( 'Lunch must start and end inside a shift.', 'timetools-core' ),
			'break-too-long'      => __( 'The break is as long as the time worked.', 'timetools-core' ),
			'break-longer'        => __( 'The break is longer than the shift.', 'timetools-core' ),
			'break-invalid'       => __( 'Enter the break in minutes, like 30.', 'timetools-core' ),
			'long-shift'          => __( 'Over 16 hours. Check AM and PM.', 'timetools-core' ),
			'break-without-shift' => __( 'Break entered without a shift.', 'timetools-core' ),
			'hours-invalid'       => __( 'Enter hours like 8 or 7.5.', 'timetools-core' ),
			'rate-invalid'        => __( 'Enter a rate like 18.50.', 'timetools-core' ),
		),
		'print'           => array(
			'title'     => __( 'Timesheet', 'timetools-core' ),
			'employee'  => __( 'Employee', 'timetools-core' ),
			'period'    => __( 'Pay period', 'timetools-core' ),
			'rule'      => __( 'Overtime rule', 'timetools-core' ),
			'rounding'  => __( 'Punch rounding', 'timetools-core' ),
			'none'      => __( 'None', 'timetools-core' ),
			/* translators: %d: rounding increment in minutes. */
			'minutes'   => __( 'Nearest %d minutes', 'timetools-core' ),
			'empSign'   => __( 'Employee signature', 'timetools-core' ),
			'supSign'   => __( 'Supervisor signature', 'timetools-core' ),
			'date'      => __( 'Date', 'timetools-core' ),
			'estimate'  => __( 'Gross pay is an estimate before taxes and deductions.', 'timetools-core' ),
			/* translators: %s: date. */
			'generated' => __( 'Calculated in the browser on %s.', 'timetools-core' ),
		),
		'otHelp'          => array(
			'federal'    => __( 'Over 40 hours in a workweek is overtime. Each workweek is counted on its own.', 'timetools-core' ),
			'california' => __( 'Over 8 hours a day or 40 a week is 1.5×, over 12 a day is 2×, plus the 7th-consecutive-day rule.', 'timetools-core' ),
			'custom'     => __( 'Set your daily and weekly thresholds and the overtime pay rate under More options.', 'timetools-core' ),
			'none'       => __( 'Every hour is counted at the regular rate.', 'timetools-core' ),
		),
		'weekTable'       => array(
			'week'     => __( 'Week', 'timetools-core' ),
			'total'    => __( 'Total', 'timetools-core' ),
			'regular'  => __( 'Regular', 'timetools-core' ),
			'overtime' => __( 'Overtime', 'timetools-core' ),
			'double'   => __( 'Double', 'timetools-core' ),
			'caption'  => __( 'Hours by workweek (decimal)', 'timetools-core' ),
		),
		'rules'           => array(
			'federal'    => __( 'Federal: over 40 hours a week', 'timetools-core' ),
			'california' => __( 'California: daily, weekly and 7th day', 'timetools-core' ),
			'custom'     => __( 'Custom thresholds', 'timetools-core' ),
			'none'       => __( 'No overtime', 'timetools-core' ),
		),
	),
);
?>
<section class="tt-tool tt-tool--time-card" id="calculator" aria-labelledby="tt-tool-title" data-tt-time-card data-config="<?php echo esc_attr( wp_json_encode( $timetools_tc_config ) ); ?>">
	<span class="screen-reader-text" id="tt-tc-ampm"><?php esc_html_e( 'AM or PM', 'timetools-core' ); ?></span>
	<h2 class="tt-tool__title tt-no-anchor" id="tt-tool-title"><?php esc_html_e( 'Weekly or biweekly time card', 'timetools-core' ); ?></h2>

	<p class="tt-tool-notice" data-restored hidden><?php timetools_core_tc_icon( 'history' ); ?><span data-restored-text></span> <button type="button" class="tt-tool-notice__action" data-action="restored-clear"><?php esc_html_e( 'Clear', 'timetools-core' ); ?></button></p>
	<form class="tt-tc" novalidate aria-describedby="tt-tc-privacy">
		<div class="tt-tc-settings">
			<div class="tt-field">
				<label class="tt-field__label" for="tt-tc-weeks"><?php esc_html_e( 'Pay period', 'timetools-core' ); ?></label>
				<select class="tt-select" id="tt-tc-weeks" data-setting="weeks">
					<option value="1"><?php esc_html_e( 'Weekly (1 week)', 'timetools-core' ); ?></option>
					<option value="2"><?php esc_html_e( 'Biweekly (2 weeks)', 'timetools-core' ); ?></option>
					<option value="3"><?php esc_html_e( '3 weeks', 'timetools-core' ); ?></option>
					<option value="4"><?php esc_html_e( '4 weeks', 'timetools-core' ); ?></option>
				</select>
			</div>
			<div class="tt-field">
				<label class="tt-field__label" for="tt-tc-start"><?php esc_html_e( 'First day of the workweek', 'timetools-core' ); ?></label>
				<input class="tt-input" type="date" id="tt-tc-start" data-setting="startDate" aria-describedby="tt-tc-future">
				<p class="tt-field__help tt-tc-future" id="tt-tc-future" data-future-note hidden><?php esc_html_e( 'This week has not started yet. Check the date if you are entering past hours.', 'timetools-core' ); ?></p>
			</div>
		</div>

		<details class="tt-tc-more">
			<summary class="tt-tc-more__summary"><?php esc_html_e( 'More options', 'timetools-core' ); ?> <span class="tt-tc-more__hint" data-more-hint><?php esc_html_e( 'overtime rule, hourly rate, breaks, rounding, format', 'timetools-core' ); ?></span><?php timetools_core_tc_icon( 'keyboard_arrow_down' ); ?></summary>
			<div class="tt-tc-settings">
			<div class="tt-field">
					<label class="tt-field__label" for="tt-tc-ot"><?php esc_html_e( 'Overtime rule', 'timetools-core' ); ?></label>
					<select class="tt-select" id="tt-tc-ot" data-setting="overtimeRule" aria-describedby="tt-tc-ot-help">
						<option value="federal"><?php esc_html_e( 'Federal (weekly)', 'timetools-core' ); ?></option>
						<option value="california"><?php esc_html_e( 'California (daily + weekly)', 'timetools-core' ); ?></option>
						<option value="custom"><?php esc_html_e( 'Custom thresholds', 'timetools-core' ); ?></option>
						<option value="none"><?php esc_html_e( 'No overtime', 'timetools-core' ); ?></option>
					</select>
					<p class="tt-field__help" id="tt-tc-ot-help" data-ot-help><?php esc_html_e( 'Each workweek is counted on its own.', 'timetools-core' ); ?></p>
				</div>
				<div class="tt-field">
					<label class="tt-field__label" for="tt-tc-rate"><?php esc_html_e( 'Hourly rate (optional)', 'timetools-core' ); ?></label>
					<input class="tt-input" type="text" id="tt-tc-rate" data-setting="rate" inputmode="decimal" autocomplete="off" maxlength="10" placeholder="<?php esc_attr_e( 'e.g. 18.50', 'timetools-core' ); ?>" aria-describedby="tt-tc-rate-help">
					<p class="tt-field__help" id="tt-tc-rate-help"><?php esc_html_e( 'For a gross pay estimate in US dollars.', 'timetools-core' ); ?></p>
				</div>
				<div class="tt-field">
					<label class="tt-field__label" for="tt-tc-breaks"><?php esc_html_e( 'Enter breaks as', 'timetools-core' ); ?></label>
					<select class="tt-select" id="tt-tc-breaks" data-setting="breakMethod">
						<option value="minutes"><?php esc_html_e( 'Minutes per day', 'timetools-core' ); ?></option>
						<option value="punches"><?php esc_html_e( 'Lunch out and in times', 'timetools-core' ); ?></option>
					</select>
				</div>
				<div class="tt-field">
					<label class="tt-field__label" for="tt-tc-rounding"><?php esc_html_e( 'Round each punch', 'timetools-core' ); ?></label>
					<select class="tt-select" id="tt-tc-rounding" data-setting="rounding" aria-describedby="tt-tc-rounding-help">
						<option value="0"><?php esc_html_e( 'No rounding (exact)', 'timetools-core' ); ?></option>
						<option value="5"><?php esc_html_e( 'Nearest 5 minutes', 'timetools-core' ); ?></option>
						<option value="6"><?php esc_html_e( 'Nearest 6 minutes (tenth of an hour)', 'timetools-core' ); ?></option>
						<option value="10"><?php esc_html_e( 'Nearest 10 minutes', 'timetools-core' ); ?></option>
						<option value="15"><?php esc_html_e( 'Nearest 15 minutes (7-minute rule)', 'timetools-core' ); ?></option>
					</select>
					<p class="tt-field__help" id="tt-tc-rounding-help"><?php esc_html_e( 'Halfway rounds up.', 'timetools-core' ); ?></p>
				</div>
				<div class="tt-field">
					<label class="tt-field__label" for="tt-tc-format"><?php esc_html_e( 'Time format', 'timetools-core' ); ?></label>
					<select class="tt-select" id="tt-tc-format" data-setting="format">
						<option value="12h"><?php esc_html_e( '12-hour (9:00 AM)', 'timetools-core' ); ?></option>
						<option value="24h"><?php esc_html_e( '24-hour (09:00)', 'timetools-core' ); ?></option>
					</select>
				</div>
				<div class="tt-field">
					<label class="tt-field__label" for="tt-tc-employee"><?php esc_html_e( 'Employee name (for printing)', 'timetools-core' ); ?></label>
					<input class="tt-input" type="text" id="tt-tc-employee" data-setting="employee" autocomplete="off" maxlength="80">
				</div>
				<div class="tt-field tt-tc-custom" data-custom-ot hidden>
					<label class="tt-field__label" for="tt-tc-custom-daily"><?php esc_html_e( 'Daily overtime after (hours)', 'timetools-core' ); ?></label>
					<input class="tt-input" type="text" id="tt-tc-custom-daily" data-setting="customDaily" inputmode="decimal" autocomplete="off" maxlength="5" aria-describedby="tt-tc-custom-help">
				</div>
				<div class="tt-field tt-tc-custom" data-custom-ot hidden>
					<label class="tt-field__label" for="tt-tc-custom-weekly"><?php esc_html_e( 'Weekly overtime after (hours)', 'timetools-core' ); ?></label>
					<input class="tt-input" type="text" id="tt-tc-custom-weekly" data-setting="customWeekly" inputmode="decimal" autocomplete="off" maxlength="5" aria-describedby="tt-tc-custom-help">
					<p class="tt-field__help" id="tt-tc-custom-help"><?php esc_html_e( 'Leave one empty to skip it.', 'timetools-core' ); ?></p>
				</div>
				<div class="tt-field tt-tc-custom" data-custom-ot hidden>
					<label class="tt-field__label" for="tt-tc-custom-rate"><?php esc_html_e( 'Overtime pay rate', 'timetools-core' ); ?></label>
					<select class="tt-select" id="tt-tc-custom-rate" data-setting="customRate">
						<option value="1.5"><?php esc_html_e( '1.5× (time and a half)', 'timetools-core' ); ?></option>
						<option value="2"><?php esc_html_e( '2× (double time)', 'timetools-core' ); ?></option>
					</select>
				</div>
				<div class="tt-field tt-tc-auto">
					<span class="tt-tc-check">
						<input type="checkbox" id="tt-tc-auto" data-setting="autoDeduct.enabled">
						<label for="tt-tc-auto"><?php esc_html_e( 'Deduct a break automatically on days with no break entered', 'timetools-core' ); ?></label>
					</span>
					<span class="tt-tc-auto__fields" data-auto-fields>
						<label for="tt-tc-auto-min"><?php esc_html_e( 'Minutes', 'timetools-core' ); ?></label>
						<input class="tt-input" type="text" id="tt-tc-auto-min" data-setting="autoDeduct.minutes" inputmode="numeric" autocomplete="off" maxlength="3">
						<label for="tt-tc-auto-after"><?php esc_html_e( 'when the day is over (hours)', 'timetools-core' ); ?></label>
						<input class="tt-input" type="text" id="tt-tc-auto-after" data-setting="autoDeduct.after" inputmode="decimal" autocomplete="off" maxlength="5">
					</span>
				</div>
			</div>
		</details>

		<p class="tt-tc-hint" id="tt-tc-hint"><?php esc_html_e( 'Type 9:00 or 930, then pick AM or PM.', 'timetools-core' ); ?> <span class="tt-tc-hint__more"><?php esc_html_e( 'Grey times are only examples.', 'timetools-core' ); ?></span></p>
		<div class="tt-tc-entry">
		<div class="tt-tc-days" data-days>
			<?php
			for ( $timetools_d = 0; $timetools_d < 7; $timetools_d++ ) {
				if ( 0 === $timetools_d ) {
					echo '<h3 class="tt-tc-week tt-no-anchor" data-week-heading hidden>' . esc_html( sprintf( $timetools_tc_config['i18n']['week'], 1 ) ) . '</h3>';
				}
				timetools_core_tc_day( $timetools_d );
			}
			?>
		</div>
		<div class="tt-tc-bar" data-bar aria-hidden="true">
			<span class="tt-tc-bar__item"><span class="tt-tc-bar__label"><?php esc_html_e( 'Total', 'timetools-core' ); ?></span><span class="tt-tc-bar__value" data-bar-out="total">0.00</span></span>
			<span class="tt-tc-bar__item"><span class="tt-tc-bar__label"><?php esc_html_e( 'Regular', 'timetools-core' ); ?></span><span class="tt-tc-bar__value" data-bar-out="regular">0.00</span></span>
			<span class="tt-tc-bar__item"><span class="tt-tc-bar__label"><?php esc_html_e( 'Overtime', 'timetools-core' ); ?></span><span class="tt-tc-bar__value" data-bar-out="overtime">0.00</span></span>
			<span class="tt-tc-bar__item" data-bar-pay hidden><span class="tt-tc-bar__label"><?php esc_html_e( 'Gross pay', 'timetools-core' ); ?></span><span class="tt-tc-bar__value" data-bar-out="pay"></span></span>
		</div>
		</div>
		<template data-template="day"><?php timetools_core_tc_day( '__D__' ); ?></template>
		<template data-template="shift"><?php timetools_core_tc_shift( '__D__', '__S__' ); ?></template>

		<div class="tt-tc-side">
		<div class="tt-result tt-tc-result" data-result>
			<div class="tt-result__header">
				<h3 class="tt-result__title tt-no-anchor"><?php esc_html_e( 'Pay period totals', 'timetools-core' ); ?></h3>
				<span class="tt-tc-result__rule" data-result-rule></span>
			</div>
			<div class="tt-result__total">
				<span><?php esc_html_e( 'Total hours', 'timetools-core' ); ?></span>
				<span class="tt-result__total-value"><span data-out="total-hm">0:00</span> <span class="tt-tc-result__dec">(<span data-out="total-dec">0.00</span>)</span></span>
			</div>
			<dl class="tt-result__rows">
				<div class="tt-result__row"><dt><?php esc_html_e( 'Regular hours', 'timetools-core' ); ?></dt><dd><span data-out="regular-dec">0.00</span> <span class="tt-tc-hm" data-out="regular-hm">0:00</span></dd></div>
				<div class="tt-result__row"><dt><?php esc_html_e( 'Overtime hours', 'timetools-core' ); ?> (<span data-out="ot-mult">1.5</span>×)</dt><dd><span data-out="overtime-dec">0.00</span> <span class="tt-tc-hm" data-out="overtime-hm">0:00</span></dd></div>
				<div class="tt-result__row" data-row="double" hidden><dt><?php esc_html_e( 'Double time hours (2×)', 'timetools-core' ); ?></dt><dd><span data-out="double-dec">0.00</span> <span class="tt-tc-hm" data-out="double-hm">0:00</span></dd></div>
				<div class="tt-result__row"><dt><?php esc_html_e( 'Unpaid breaks', 'timetools-core' ); ?></dt><dd><span data-out="breaks-hm">0:00</span></dd></div>
				<div class="tt-result__row"><dt><?php esc_html_e( 'Days worked', 'timetools-core' ); ?></dt><dd><span data-out="days">0</span></dd></div>
			</dl>
			<div class="tt-tc-weeks" data-weeks hidden></div>
			<dl class="tt-result__rows tt-tc-pay" data-pay hidden>
				<div class="tt-result__row"><dt><?php esc_html_e( 'Regular pay', 'timetools-core' ); ?></dt><dd data-out="pay-regular"></dd></div>
				<div class="tt-result__row"><dt><?php esc_html_e( 'Overtime pay', 'timetools-core' ); ?></dt><dd data-out="pay-overtime"></dd></div>
				<div class="tt-result__row" data-row="pay-double" hidden><dt><?php esc_html_e( 'Double-time pay', 'timetools-core' ); ?></dt><dd data-out="pay-double"></dd></div>
				<div class="tt-result__row tt-tc-pay__total"><dt><?php esc_html_e( 'Gross pay estimate', 'timetools-core' ); ?></dt><dd data-out="pay-total"></dd></div>
			</dl>
			<div class="tt-tc-issues" data-issues hidden role="group" aria-labelledby="tt-tc-issues-title">
				<p class="tt-tc-issues__title" id="tt-tc-issues-title"><?php timetools_core_tc_icon( 'error' ); ?><?php esc_html_e( 'Check these entries:', 'timetools-core' ); ?></p>
				<ul class="tt-tc-issues__list" data-issues-list></ul>
			</div>
			<p class="tt-result__note"><?php esc_html_e( 'Decimal hours first, h:mm after. Pay is an estimate before taxes and deductions.', 'timetools-core' ); ?></p>
		</div>
		<p class="screen-reader-text" aria-live="polite" data-live></p>

		<div class="tt-tc-actions">
			<button type="button" class="tt-button" data-action="print"><?php timetools_core_tc_icon( 'print' ); ?><?php esc_html_e( 'Print or save as PDF', 'timetools-core' ); ?></button>
			<button type="button" class="tt-button tt-button--secondary" data-action="csv"><?php timetools_core_tc_icon( 'download' ); ?><?php esc_html_e( 'Download CSV', 'timetools-core' ); ?></button>
			<button type="button" class="tt-button tt-button--secondary" data-action="copy"><?php timetools_core_tc_icon( 'content_copy' ); ?><span data-copy-label><?php esc_html_e( 'Copy for Excel or Sheets', 'timetools-core' ); ?></span></button>
			<button type="button" class="tt-button tt-button--secondary" data-action="share"><?php timetools_core_tc_icon( 'link' ); ?><?php esc_html_e( 'Copy link', 'timetools-core' ); ?></button>
			<button type="button" class="tt-button tt-button--danger" data-action="clear" aria-expanded="false" aria-controls="tt-tc-confirm"><?php timetools_core_tc_icon( 'delete' ); ?><?php esc_html_e( 'Clear all', 'timetools-core' ); ?></button>
		</div>
		<div class="tt-tc-confirm" id="tt-tc-confirm" data-confirm role="group" aria-labelledby="tt-tc-confirm-text" hidden>
			<p class="tt-tc-confirm__text" id="tt-tc-confirm-text"><?php esc_html_e( 'Clear every entry and setting on this time card, including what is saved in this browser? This cannot be undone.', 'timetools-core' ); ?></p>
			<div class="tt-tc-confirm__actions">
				<button type="button" class="tt-button tt-button--danger tt-button--small" data-action="clear-confirm"><?php esc_html_e( 'Yes, clear all', 'timetools-core' ); ?></button>
				<button type="button" class="tt-button tt-button--secondary tt-button--small" data-action="clear-cancel"><?php esc_html_e( 'Cancel', 'timetools-core' ); ?></button>
			</div>
		</div>
		<p class="tt-tc-privacy" id="tt-tc-privacy"><?php timetools_core_tc_icon( 'lock' ); ?><?php esc_html_e( 'Your entries stay in this browser. They are saved on this device only and never sent to a server.', 'timetools-core' ); ?></p>
		</div>
		<noscript><p class="tt-callout tt-callout--warning"><?php esc_html_e( 'The calculator needs JavaScript turned on.', 'timetools-core' ); ?></p></noscript>
	</form>
	<div class="tt-timesheet" data-timesheet aria-hidden="true"></div>
</section>
<?php
/**
 * Below-tool area. The theme hooks its ad slot and affiliate placeholder here.
 *
 * @param string $key Tool key.
 */
do_action( 'timetools_after_tool', 'time-card-calculator' );

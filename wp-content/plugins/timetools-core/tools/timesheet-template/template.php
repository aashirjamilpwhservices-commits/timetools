<?php
/**
 * Printable weekly/biweekly timesheet template. The blank sheet is in the HTML on page load
 * (it prints even without JavaScript); the script only adds dates and the name.
 *
 * Available: $config (array) from the tool registration.
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="tt-tool tt-tool--template" id="template" aria-labelledby="tt-ts-title" data-tt-template>
	<h2 class="tt-tool__title tt-no-anchor" id="tt-ts-title"><?php esc_html_e( 'Print a timesheet to fill in by hand', 'timetools-core' ); ?></h2>
	<p class="tt-ts-howto">
		<?php
		esc_html_e( 'This sheet prints with empty boxes: add a date and name if you like, print it, then write the times in by hand.', 'timetools-core' );
		$timetools_ts_calc = timetools_core_tool_url( 'time-card-calculator' );
		if ( $timetools_ts_calc ) {
			echo ' ';
			printf(
				/* translators: %s: link to the time card calculator. */
				esc_html__( 'To type your times and get the totals added up, use the %s.', 'timetools-core' ),
				'<a href="' . esc_url( $timetools_ts_calc ) . '">' . esc_html__( 'time card calculator', 'timetools-core' ) . '</a>'
			);
		}
		?>
	</p>
	<form class="tt-ts-controls" novalidate>
		<div class="tt-field">
			<label class="tt-field__label" for="tt-ts-weeks"><?php esc_html_e( 'Template', 'timetools-core' ); ?></label>
			<select class="tt-select" id="tt-ts-weeks">
				<option value="1"><?php esc_html_e( 'Weekly (7 days)', 'timetools-core' ); ?></option>
				<option value="2"><?php esc_html_e( 'Biweekly (14 days)', 'timetools-core' ); ?></option>
			</select>
		</div>
		<div class="tt-field">
			<label class="tt-field__label" for="tt-ts-start"><?php esc_html_e( 'First day (optional)', 'timetools-core' ); ?></label>
			<input class="tt-input" type="date" id="tt-ts-start" aria-describedby="tt-ts-start-help">
			<p class="tt-field__help" id="tt-ts-start-help"><?php esc_html_e( 'Leave empty to print a blank, reusable sheet.', 'timetools-core' ); ?></p>
		</div>
		<div class="tt-field">
			<label class="tt-field__label" for="tt-ts-name"><?php esc_html_e( 'Employee name (optional)', 'timetools-core' ); ?></label>
			<input class="tt-input" type="text" id="tt-ts-name" autocomplete="off" maxlength="80">
		</div>
		<div class="tt-ts-controls__action">
			<button type="button" class="tt-button" data-action="print">
				<?php
				if ( function_exists( 'timetools_icon' ) ) {
					echo timetools_icon( 'print' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG from the theme's icon data.
				}
				esc_html_e( 'Print or save as PDF', 'timetools-core' );
				?>
			</button>
		</div>
	</form>

	<div class="tt-ts-preview">
		<div class="tt-ts-sheet tt-paper" data-sheet data-weeks="1">
			<p class="tt-ts-sheet__title"><?php esc_html_e( 'Timesheet', 'timetools-core' ); ?></p>
			<div class="tt-ts-sheet__fields">
				<?php
				$timetools_ts_fields = array(
					'name'   => __( 'Employee name', 'timetools-core' ),
					'id'     => __( 'Employee ID', 'timetools-core' ),
					'dept'   => __( 'Department', 'timetools-core' ),
					'sup'    => __( 'Supervisor', 'timetools-core' ),
					'period' => __( 'Pay period', 'timetools-core' ),
					'rate'   => __( 'Hourly rate', 'timetools-core' ),
				);
				foreach ( $timetools_ts_fields as $timetools_key => $timetools_label ) {
					printf(
						'<div class="tt-ts-sheet__field"><span>%1$s</span><span class="tt-ts-sheet__line"%2$s></span></div>',
						esc_html( $timetools_label ),
						'name' === $timetools_key ? ' data-name' : ( 'period' === $timetools_key ? ' data-period' : '' )
					);
				}
				?>
			</div>
			<div class="tt-table-wrap" tabindex="0" role="region" aria-labelledby="tt-ts-title">
				<table class="tt-ts-sheet__table">
					<caption class="screen-reader-text"><?php esc_html_e( 'Blank timesheet: one row per day', 'timetools-core' ); ?></caption>
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Date', 'timetools-core' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Day', 'timetools-core' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Time in', 'timetools-core' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Lunch out', 'timetools-core' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Lunch in', 'timetools-core' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Time out', 'timetools-core' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Total hours', 'timetools-core' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Notes', 'timetools-core' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php
						for ( $timetools_row = 0; $timetools_row < 14; $timetools_row++ ) {
							if ( 7 === $timetools_row ) {
								echo '<tr class="tt-ts-sheet__sub" data-week2><th scope="row" colspan="6">' . esc_html__( 'Week 1 total', 'timetools-core' ) . '</th><td></td><td></td></tr>';
							}
							printf(
								'<tr data-row="%1$d"%2$s><td data-date></td><td data-weekday></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>',
								(int) $timetools_row,
								$timetools_row >= 7 ? ' data-week2' : ''
							);
						}
						?>
						<tr class="tt-ts-sheet__sub" data-week2><th scope="row" colspan="6"><?php esc_html_e( 'Week 2 total', 'timetools-core' ); ?></th><td></td><td></td></tr>
						<tr class="tt-ts-sheet__total"><th scope="row" colspan="6"><?php esc_html_e( 'Total hours this period', 'timetools-core' ); ?></th><td></td><td></td></tr>
					</tbody>
				</table>
			</div>
			<div class="tt-ts-sheet__fields tt-ts-sheet__fields--totals">
				<div class="tt-ts-sheet__field"><span><?php esc_html_e( 'Regular hours', 'timetools-core' ); ?></span><span class="tt-ts-sheet__line"></span></div>
				<div class="tt-ts-sheet__field"><span><?php esc_html_e( 'Overtime hours', 'timetools-core' ); ?></span><span class="tt-ts-sheet__line"></span></div>
			</div>
			<div class="tt-ts-sheet__signs">
				<div class="tt-ts-sheet__sign"><span><?php esc_html_e( 'Employee signature', 'timetools-core' ); ?></span><span><?php esc_html_e( 'Date', 'timetools-core' ); ?></span></div>
				<div class="tt-ts-sheet__sign"><span><?php esc_html_e( 'Supervisor signature', 'timetools-core' ); ?></span><span><?php esc_html_e( 'Date', 'timetools-core' ); ?></span></div>
			</div>
		</div>
	</div>
</section>
<?php
/** This action is documented in tools/time-card-calculator/template.php */
do_action( 'timetools_after_tool', 'timesheet-template' );

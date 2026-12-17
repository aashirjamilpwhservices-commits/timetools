<?php
/**
 * Registers the printable Timesheet Template (weekly and biweekly).
 *
 * The engine.js file (pure date helpers, unit-tested) and ui.js are bundled by
 * bin/build-assets.mjs into calculator.min.js, which loads only where the template is shown.
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'init',
	static function () {
		timetools_core_register_tool(
			'timesheet-template',
			array(
				'label'      => __( 'Printable Timesheet Template', 'timetools-core' ),
				'template'   => __DIR__ . '/template.php',
				'shortcodes' => array( 'timesheet_template' ),
				'styles'     => array( 'timetools-timesheet-template' => 'tools/timesheet-template/tool.css' ),
				'scripts'    => array(
					'timetools-timesheet-template' => array( 'src' => 'tools/timesheet-template/calculator.min.js' ),
				),
				'config'     => array(),
			)
		);
	},
	5
);

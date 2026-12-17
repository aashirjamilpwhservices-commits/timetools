<?php
/**
 * Registers the Time to Decimal converter (the tool on the Time to Decimal page).
 *
 * The engine.js file (pure conversion module, unit-tested) and ui.js are bundled by
 * bin/build-assets.mjs into calculator.min.js, which loads only where the tool is shown.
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
			'time-to-decimal',
			array(
				'label'      => __( 'Time to Decimal Converter', 'timetools-core' ),
				'template'   => __DIR__ . '/template.php',
				'shortcodes' => array( 'time_to_decimal' ),
				'styles'     => array(),
				'scripts'    => array(
					'timetools-time-to-decimal' => array( 'src' => 'tools/time-to-decimal/calculator.min.js' ),
				),
				'config'     => array(),
			)
		);
	},
	5
);

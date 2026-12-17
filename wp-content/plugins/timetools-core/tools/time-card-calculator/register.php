<?php
/**
 * Registers the Time Card Calculator.
 *
 * The engine.js file (pure calculation module, unit-tested) and ui.js (browser controller) are
 * bundled by bin/build-assets.mjs into calculator.min.js, which loads only on this tool's page.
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
			'time-card-calculator',
			array(
				'label'      => __( 'Time Card Calculator', 'timetools-core' ),
				'template'   => __DIR__ . '/template.php',
				'shortcodes' => array( 'time_card_calculator' ),
				'styles'     => array( 'timetools-time-card' => 'tools/time-card-calculator/tool.css' ),
				'scripts'    => array(
					'timetools-time-card' => array( 'src' => 'tools/time-card-calculator/calculator.min.js' ),
				),
				'config'     => array(
					// Optional gross-pay estimate only. Hours never need a currency (brief Part 2.6).
					'currency' => 'USD',
					'locale'   => 'en-US',
				),
			)
		);
	},
	5
);

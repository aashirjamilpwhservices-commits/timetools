<?php
/**
 * Registers the Time Card Calculator.
 *
 * Phase 2 registers the tool and its shell so routing, templates and asset loading can be
 * tested. The calculator engine and interface are built in Phase 3 (brief Part 4).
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
				'scripts'    => array(),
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

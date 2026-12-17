<?php
/**
 * Registers the Hours Calculator (add and subtract hours and minutes).
 *
 * The engine.js file (pure module, unit-tested) and ui.js are bundled by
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
			'hours-calculator',
			array(
				'label'      => __( 'Hours Calculator', 'timetools-core' ),
				'template'   => __DIR__ . '/template.php',
				'shortcodes' => array( 'hours_calculator' ),
				'styles'     => array( 'timetools-hours-calculator' => 'tools/hours-calculator/tool.css' ),
				'scripts'    => array(
					'timetools-hours-calculator' => array( 'src' => 'tools/hours-calculator/calculator.min.js' ),
				),
				'config'     => array(),
			)
		);
	},
	5
);

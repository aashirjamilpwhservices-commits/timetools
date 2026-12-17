<?php
/**
 * Registers the Military Time Converter (the small widget on the Military Time Chart page).
 *
 * The engine.js file (pure conversion module, unit-tested) and ui.js are bundled by
 * bin/build-assets.mjs into calculator.min.js, which loads only where the widget is shown.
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
			'military-time-converter',
			array(
				'label'      => __( 'Military Time Converter', 'timetools-core' ),
				'template'   => __DIR__ . '/template.php',
				'shortcodes' => array( 'military_time_converter' ),
				'styles'     => array( 'timetools-military-time' => 'tools/military-time-converter/tool.css' ),
				'scripts'    => array(
					'timetools-military-time' => array( 'src' => 'tools/military-time-converter/calculator.min.js' ),
				),
				'config'     => array(),
			)
		);
	},
	5
);

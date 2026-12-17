<?php
/**
 * Registers the Hours From Now calculator (the tool on the Hours From Now page).
 *
 * The engine.js file (pure date module, unit-tested) and ui.js are bundled by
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
			'hours-from-now',
			array(
				'label'      => __( 'Hours From Now Calculator', 'timetools-core' ),
				'template'   => __DIR__ . '/template.php',
				'shortcodes' => array( 'hours_from_now' ),
				'styles'     => array( 'timetools-hours-from-now' => 'tools/hours-from-now/tool.css' ),
				'scripts'    => array(
					'timetools-hours-from-now' => array( 'src' => 'tools/hours-from-now/calculator.min.js' ),
				),
				'config'     => array(),
			)
		);
	},
	5
);

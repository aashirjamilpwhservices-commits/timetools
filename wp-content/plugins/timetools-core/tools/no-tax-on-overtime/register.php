<?php
/**
 * Registers the No Tax on Overtime Calculator (federal overtime deduction estimate).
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
			'no-tax-on-overtime',
			array(
				'label'      => __( 'No Tax on Overtime Calculator', 'timetools-core' ),
				'template'   => __DIR__ . '/template.php',
				'shortcodes' => array( 'no_tax_on_overtime' ),
				'styles'     => array( 'timetools-no-tax-on-overtime' => 'tools/no-tax-on-overtime/tool.css' ),
				'scripts'    => array(
					'timetools-no-tax-on-overtime' => array( 'src' => 'tools/no-tax-on-overtime/calculator.min.js' ),
				),
				'config'     => array(),
			)
		);
	},
	5
);

<?php
/**
 * Registers the Paycheck Calculator: one tool, used on each state's page.
 *
 * The engine (engine.js, a pure unit-tested module) and ui.js are bundled by bin/build-assets.mjs into
 * calculator.min.js, which loads only where the tool is shown. To add a state: add its rules
 * to STATES in engine.js, its name to "states" below, and its page slug to "pages".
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
			'paycheck',
			array(
				'label'      => __( 'Paycheck Calculator', 'timetools-core' ),
				'template'   => __DIR__ . '/template.php',
				'shortcodes' => array( 'paycheck_calculator' ),
				'styles'     => array( 'timetools-paycheck' => 'tools/paycheck/tool.css' ),
				'scripts'    => array(
					'timetools-paycheck' => array( 'src' => 'tools/paycheck/calculator.min.js' ),
				),
				'config'     => array(
					'default' => 'TX',
					'states'  => array(
						'TX' => __( 'Texas', 'timetools-core' ),
						'FL' => __( 'Florida', 'timetools-core' ),
						'WA' => __( 'Washington', 'timetools-core' ),
					),
					// Tool entry slug => state pre-selected on that page (slugs are permanent).
					'pages'   => array(
						'texas-paycheck-calculator'      => 'TX',
						'florida-paycheck-calculator'    => 'FL',
						'washington-paycheck-calculator' => 'WA',
					),
				),
			)
		);
	},
	5
);

/**
 * Paycheck pages: no separate trust-badge row above the tool. The same three statements sit
 * in one small line under the tool's heading (template.php), so the first fields start higher.
 */
add_filter(
	'timetools_trust_badges',
	static function ( $badges ) {
		if ( is_singular( 'timetools_tool' ) && 'paycheck' === get_post_meta( get_queried_object_id(), '_timetools_tool_key', true ) ) {
			return array();
		}
		return $badges;
	}
);

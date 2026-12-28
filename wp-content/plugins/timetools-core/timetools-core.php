<?php
/**
 * Plugin Name:       ClockMyPay Core
 * Description:       Tool post type, calculator registration, tool rendering and per-page asset loading for the time and hours calculator site. Calculations run in the visitor's browser; entries are never sent to the server.
 * Version:           1.6.0
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Author:            Site owner
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       timetools-core
 * Update URI:        https://github.com/aashirjamilpwhservices-commits/timetools
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TIMETOOLS_CORE_VERSION', '1.6.0' );
define( 'TIMETOOLS_CORE_FILE', __FILE__ );
define( 'TIMETOOLS_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'TIMETOOLS_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once TIMETOOLS_CORE_DIR . 'includes/post-type.php';
require_once TIMETOOLS_CORE_DIR . 'includes/tool-listing.php';
require_once TIMETOOLS_CORE_DIR . 'includes/registry.php';
require_once TIMETOOLS_CORE_DIR . 'includes/render.php';
require_once TIMETOOLS_CORE_DIR . 'includes/assets.php';
require_once TIMETOOLS_CORE_DIR . 'includes/front-tool.php';
require_once TIMETOOLS_CORE_DIR . 'includes/admin.php';
require_once TIMETOOLS_CORE_DIR . 'includes/class-timetools-core-updater.php';
require_once TIMETOOLS_CORE_DIR . 'includes/contact.php';
require_once TIMETOOLS_CORE_DIR . 'includes/launch-content.php';
require_once TIMETOOLS_CORE_DIR . 'includes/site-content.php';
require_once TIMETOOLS_CORE_DIR . 'includes/upgrade.php';
require_once TIMETOOLS_CORE_DIR . 'includes/rank-math.php';
require_once TIMETOOLS_CORE_DIR . 'includes/llms-txt.php';
require_once TIMETOOLS_CORE_DIR . 'includes/security-headers.php';
require_once TIMETOOLS_CORE_DIR . 'includes/ads.php';
require_once TIMETOOLS_CORE_DIR . 'tools/time-card-calculator/register.php';
require_once TIMETOOLS_CORE_DIR . 'tools/military-time-converter/register.php';
require_once TIMETOOLS_CORE_DIR . 'tools/timesheet-template/register.php';
require_once TIMETOOLS_CORE_DIR . 'tools/time-to-decimal/register.php';
require_once TIMETOOLS_CORE_DIR . 'tools/hours-from-now/register.php';
require_once TIMETOOLS_CORE_DIR . 'tools/hours-calculator/register.php';
require_once TIMETOOLS_CORE_DIR . 'tools/no-tax-on-overtime/register.php';
require_once TIMETOOLS_CORE_DIR . 'tools/paycheck/register.php';

/**
 * Activation: register the post type and ask for a one-time rewrite flush on the next
 * request. Nothing is created, changed or deleted in the database beyond that flag.
 */
function timetools_core_activate() {
	timetools_core_register_post_type();
	timetools_core_register_tool_listing();
	update_option( 'timetools_core_flush_rewrites', 1, false );
}
register_activation_hook( __FILE__, 'timetools_core_activate' );

/**
 * Deactivation: remove this plugin's rewrite rules. Tool entries and settings are kept.
 */
function timetools_core_deactivate() {
	unregister_post_type( 'timetools_tool' );
	flush_rewrite_rules( false );
}
register_deactivation_hook( __FILE__, 'timetools_core_deactivate' );

/**
 * One-time flush after activation or an update that changes rewrite rules.
 * Runs late on init, only when the flag is set — never on every page load.
 */
function timetools_core_maybe_flush_rewrites() {
	if ( get_option( 'timetools_core_flush_rewrites' ) ) {
		delete_option( 'timetools_core_flush_rewrites' );
		flush_rewrite_rules( false );
	}
}
add_action( 'init', 'timetools_core_maybe_flush_rewrites', 99 );

( new Timetools_Core_Updater(
	array(
		'type'    => 'plugin',
		'slug'    => 'timetools-core',
		'id'      => plugin_basename( __FILE__ ),
		'name'    => 'ClockMyPay Core',
		'version' => TIMETOOLS_CORE_VERSION,
		'prefix'  => 'plugin-v',
		'main'    => basename( __FILE__ ),
		'uri'     => 'https://github.com/aashirjamilpwhservices-commits/timetools',
	)
) )->register();

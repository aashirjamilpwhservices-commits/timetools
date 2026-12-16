<?php
/**
 * Uninstall: keeps all content by default.
 *
 * Tool entries, their text and the homepage-tool setting are the owner's content, so they
 * are never deleted automatically. To remove the plugin's settings as well, add
 * `define( 'TIMETOOLS_CORE_REMOVE_SETTINGS', true );` to wp-config.php before deleting the
 * plugin. Tool entries are never deleted by this file; remove them in Tools → All tools.
 *
 * @package timetools-core
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'timetools_core_flush_rewrites' );

if ( defined( 'TIMETOOLS_CORE_REMOVE_SETTINGS' ) && TIMETOOLS_CORE_REMOVE_SETTINGS ) {
	delete_option( 'timetools_front_tool' );
}

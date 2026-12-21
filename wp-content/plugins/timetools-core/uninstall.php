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
delete_option( 'timetools_core_tool_sitemap_set' );
delete_option( 'timetools_core_version' );
delete_option( 'timetools_core_new_tool_drafts' );
delete_option( 'timetools_core_edited_tools' );

if ( defined( 'TIMETOOLS_CORE_REMOVE_SETTINGS' ) && TIMETOOLS_CORE_REMOVE_SETTINGS ) {
	delete_option( 'timetools_front_tool' );
	delete_option( 'timetools_tools_title' );
	delete_option( 'timetools_tools_intro' );
	delete_option( 'timetools_ad_publisher' );
	delete_option( 'timetools_ads_live' );
	delete_option( 'timetools_ad_unit_below_tool' );
	delete_option( 'timetools_ad_unit_in_content' );
	delete_option( 'timetools_ad_unit_footer' );
}

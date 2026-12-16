<?php
/**
 * Development-only site setup for WordPress Playground.
 *
 * Run by dev/blueprint.json. Safe to run more than once: every item is looked up
 * first and only created when missing. Never shipped in release ZIPs.
 *
 * Sample posts are marked with the `_timetools_dev_sample` meta key so they can be
 * told apart from real content. They are placeholders for layout testing only.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$timetools_dev_report = array();

/* Theme and plugin: activate only when they exist in the mounted repository. */
if ( wp_get_theme( 'timetools-theme' )->exists() ) {
	switch_theme( 'timetools-theme' );
	$timetools_dev_report[] = 'theme: activated timetools-theme';
} else {
	$timetools_dev_report[] = 'theme: timetools-theme not present yet (skipped)';
}

require_once ABSPATH . 'wp-admin/includes/plugin.php';
if ( file_exists( WP_PLUGIN_DIR . '/timetools-core/timetools-core.php' ) ) {
	$result                 = activate_plugin( 'timetools-core/timetools-core.php' );
	$timetools_dev_report[] = is_wp_error( $result ) ? 'plugin: ' . $result->get_error_message() : 'plugin: activated timetools-core';
} else {
	$timetools_dev_report[] = 'plugin: timetools-core not present yet (skipped)';
}

/* The plugin was activated during this request, after `init`: register its post type now. */
if ( function_exists( 'timetools_core_register_post_type' ) && ! post_type_exists( 'timetools_tool' ) ) {
	timetools_core_register_post_type();
}

/* Pretty permalinks, site basics. Rewrite flush happens once here, never on page load. */
global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/%postname%/' );
update_option( 'blogname', 'Time Tools' ); // Provisional brand until the owner supplies one.
update_option( 'blogdescription', 'Free time card calculator, military time chart and printable timesheets for US workers and small employers.' );
update_option( 'timezone_string', 'America/New_York' );
update_option( 'posts_per_page', 6 );

/* Rank Math (free): skip the first-run wizard and account connection so its front-end output is active. */
if ( defined( 'RANK_MATH_VERSION' ) ) {
	update_option( 'rank_math_wizard_completed', true );
	update_option( 'rank_math_registration_skip', true );
	$timetools_dev_report[] = 'rank math: active, wizard skipped';
}

/* Remove WordPress's default "Hello world!" post and sample page (dev only). */
foreach ( array( array( 'hello-world', 'post' ), array( 'sample-page', 'page' ) ) as $timetools_default ) {
	$timetools_default_post = get_page_by_path( $timetools_default[0], OBJECT, $timetools_default[1] );
	if ( $timetools_default_post ) {
		wp_delete_post( $timetools_default_post->ID, true );
		$timetools_dev_report[] = "removed default {$timetools_default[1]} /{$timetools_default[0]}/";
	}
}
update_user_meta( 1, 'description', 'Development author bio used to test the author box.' );

/* Rank Math breadcrumbs on (the theme prints them; Rank Math adds the BreadcrumbList schema). */
if ( defined( 'RANK_MATH_VERSION' ) ) {
	$timetools_rm                          = (array) get_option( 'rank-math-options-general', array() );
	$timetools_rm['breadcrumbs']           = 'on';
	$timetools_rm['breadcrumbs_separator'] = '›';
	$timetools_rm['breadcrumbs_home']      = 'on';
	update_option( 'rank-math-options-general', $timetools_rm );

	/* Site identity for Organization/WebSite schema and og:site_name. Rank Math stores the
	   site name at install time; the owner sets the same fields in Rank Math → Titles & Meta →
	   Local SEO (see docs). */
	$timetools_rmt                        = (array) get_option( 'rank-math-options-titles', array() );
	$timetools_rmt['knowledgegraph_type'] = 'company';
	$timetools_rmt['knowledgegraph_name'] = get_bloginfo( 'name' );
	$timetools_rmt['website_name']        = get_bloginfo( 'name' );
	update_option( 'rank-math-options-titles', $timetools_rmt );
}

/* Launch content (pages, posts, homepage tool entry, categories, blog page) from the plugin's
   launch-content/ folder: the same installer the owner runs from Tools → Launch content, here in
   "update" mode so edits to the files show up on every dev start. */
if ( function_exists( 'timetools_core_install_launch_content' ) ) {
	$timetools_dev_report = array_merge( $timetools_dev_report, timetools_core_install_launch_content( 'update' ) );
}

flush_rewrite_rules( false );

echo implode( "\n", $timetools_dev_report ) . "\n";

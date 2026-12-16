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
update_option( 'blogname', 'Time Tools (dev)' );
update_option( 'blogdescription', 'Development site' );
update_option( 'timezone_string', 'America/New_York' );
update_option( 'posts_per_page', 6 );

/* Rank Math (free): skip the first-run wizard and account connection so its front-end output is active. */
if ( defined( 'RANK_MATH_VERSION' ) ) {
	update_option( 'rank_math_wizard_completed', true );
	update_option( 'rank_math_registration_skip', true );
	$timetools_dev_report[] = 'rank math: active, wizard skipped';
}

/* Categories from the brief. */
$timetools_dev_categories = array(
	'guides'             => 'Guides',
	'overtime-pay-rules' => 'Overtime & Pay Rules',
	'timesheet-help'     => 'Timesheet Help',
);
foreach ( $timetools_dev_categories as $slug => $name ) {
	if ( ! term_exists( $slug, 'category' ) ) {
		wp_insert_term( $name, 'category', array( 'slug' => $slug ) );
		$timetools_dev_report[] = "category: created $name";
	}
}

/**
 * Creates a page or post once, looked up by slug and post type.
 *
 * @param array $args wp_insert_post arguments; post_name and post_type required.
 * @return int Post ID.
 */
function timetools_dev_ensure_post( array $args ) {
	global $timetools_dev_report;
	$existing = get_page_by_path( $args['post_name'], OBJECT, $args['post_type'] );
	if ( $existing && 'publish' !== $existing->post_status ) {
		// e.g. WordPress's default draft Privacy Policy page: publish it.
		wp_update_post(
			array(
				'ID'          => $existing->ID,
				'post_status' => 'publish',
			)
		);
		$timetools_dev_report[] = "{$args['post_type']}: published existing /{$args['post_name']}/";
		return (int) $existing->ID;
	}
	if ( $existing ) {
		$timetools_dev_report[] = "{$args['post_type']}: exists /{$args['post_name']}/ (skipped)";
		return (int) $existing->ID;
	}
	$args['post_status'] = 'publish';
	$args['post_author'] = 1;
	$id                  = wp_insert_post( wp_slash( $args ), true );
	if ( is_wp_error( $id ) ) {
		$timetools_dev_report[] = "{$args['post_type']}: failed /{$args['post_name']}/ " . $id->get_error_message();
		return 0;
	}
	$timetools_dev_report[] = "{$args['post_type']}: created /{$args['post_name']}/";
	return (int) $id;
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

/* Blog page (posts index). Every other page and post comes from content/ (below). */
timetools_dev_ensure_post(
	array(
		'post_type'    => 'page',
		'post_name'    => 'blog',
		'post_title'   => 'Blog',
		'post_content' => '',
	)
);
$timetools_dev_blog = get_page_by_path( 'blog' );
if ( $timetools_dev_blog ) {
	update_option( 'page_for_posts', $timetools_dev_blog->ID );
}

/* Rank Math breadcrumbs on (the theme prints them; Rank Math adds the BreadcrumbList schema). */
if ( defined( 'RANK_MATH_VERSION' ) ) {
	$timetools_rm                          = (array) get_option( 'rank-math-options-general', array() );
	$timetools_rm['breadcrumbs']           = 'on';
	$timetools_rm['breadcrumbs_separator'] = '›';
	$timetools_rm['breadcrumbs_home']      = 'on';
	update_option( 'rank-math-options-general', $timetools_rm );
}

/* Real Phase 1 content: pages, posts and the homepage tool entry, from content/. */
require_once __DIR__ . '/import-content.php';
$timetools_dev_content = WP_CONTENT_DIR . '/timetools-content';
if ( is_dir( $timetools_dev_content ) ) {
	$timetools_dev_report = array_merge( $timetools_dev_report, timetools_import_content( $timetools_dev_content ) );
}

flush_rewrite_rules( false );

echo implode( "\n", $timetools_dev_report ) . "\n";

<?php
/**
 * Tools post type. Each tool is a normal WordPress entry with its own URL, editable title,
 * content (intro, instructions, FAQs) and Rank Math fields.
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the `timetools_tool` post type. The key is permanent; the public URL base is
 * the rewrite slug (`/tools/`). The directory archive stays off until a second tool exists
 * (a directory of one tool would be a thin page); enable it with the
 * `timetools_core_tools_archive` filter.
 */
function timetools_core_register_post_type() {
	register_post_type(
		'timetools_tool',
		array(
			'labels'          => array(
				'name'               => __( 'Tools', 'timetools-core' ),
				'singular_name'      => __( 'Tool', 'timetools-core' ),
				'add_new_item'       => __( 'Add new tool', 'timetools-core' ),
				'edit_item'          => __( 'Edit tool', 'timetools-core' ),
				'view_item'          => __( 'View tool', 'timetools-core' ),
				'all_items'          => __( 'All tools', 'timetools-core' ),
				'search_items'       => __( 'Search tools', 'timetools-core' ),
				'not_found'          => __( 'No tools found.', 'timetools-core' ),
				'not_found_in_trash' => __( 'No tools found in Trash.', 'timetools-core' ),
				'menu_name'          => __( 'Tools', 'timetools-core' ),
			),
			'public'          => true,
			'show_in_rest'    => true,
			'menu_position'   => 20,
			'menu_icon'       => 'dashicons-clock',
			'has_archive'     => (bool) apply_filters( 'timetools_core_tools_archive', false ),
			'rewrite'         => array(
				'slug'       => 'tools',
				'with_front' => false,
			),
			'supports'        => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'custom-fields', 'author' ),
			'capability_type' => 'page',
			'map_meta_cap'    => true,
		)
	);

	register_post_meta(
		'timetools_tool',
		'_timetools_tool_key',
		array(
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => false,
			'sanitize_callback' => 'sanitize_key',
			'auth_callback'     => static function () {
				return current_user_can( 'edit_pages' );
			},
		)
	);
}
add_action( 'init', 'timetools_core_register_post_type' );

<?php
/**
 * Admin screens: the "Calculator" box on tool entries and the "Tool shown on the homepage"
 * setting under Settings → Reading.
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds the "Calculator" box to the tool editor sidebar.
 */
function timetools_core_add_meta_box() {
	add_meta_box(
		'timetools-tool-key',
		__( 'Calculator', 'timetools-core' ),
		'timetools_core_render_meta_box',
		'timetools_tool',
		'side',
		'high'
	);
}
add_action( 'add_meta_boxes', 'timetools_core_add_meta_box' );

/**
 * Prints the "Calculator" box.
 *
 * @param WP_Post $post Post.
 */
function timetools_core_render_meta_box( $post ) {
	$current = (string) get_post_meta( $post->ID, '_timetools_tool_key', true );
	wp_nonce_field( 'timetools_tool_key', 'timetools_tool_key_nonce' );
	echo '<p><label for="timetools-tool-key-select">' . esc_html__( 'Which calculator this page shows:', 'timetools-core' ) . '</label></p>';
	echo '<select id="timetools-tool-key-select" name="timetools_tool_key" style="width:100%">';
	echo '<option value="">' . esc_html__( '— None —', 'timetools-core' ) . '</option>';
	foreach ( timetools_core_get_tools() as $key => $tool ) {
		printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $key ), selected( $current, $key, false ), esc_html( $tool['label'] ) );
	}
	echo '</select>';
	echo '<p class="description">' . esc_html__( 'Put the calculator\'s shortcode in the content where it should appear. Without it, the calculator is shown above the content.', 'timetools-core' ) . '</p>';
}

/**
 * Saves the "Calculator" box.
 *
 * @param int $post_id Post ID.
 */
function timetools_core_save_meta_box( $post_id ) {
	if ( ! isset( $_POST['timetools_tool_key_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['timetools_tool_key_nonce'] ) ), 'timetools_tool_key' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$key = isset( $_POST['timetools_tool_key'] ) ? sanitize_key( wp_unslash( $_POST['timetools_tool_key'] ) ) : '';
	if ( $key && ! timetools_core_get_tool( $key ) ) {
		return;
	}
	update_post_meta( $post_id, '_timetools_tool_key', $key );
}
add_action( 'save_post_timetools_tool', 'timetools_core_save_meta_box' );

/**
 * Registers the homepage-tool setting on Settings → Reading.
 */
function timetools_core_register_settings() {
	register_setting(
		'reading',
		'timetools_front_tool',
		array(
			'type'              => 'integer',
			'sanitize_callback' => 'timetools_core_sanitize_front_tool',
			'default'           => 0,
			'show_in_rest'      => false,
		)
	);
	add_settings_field(
		'timetools_front_tool',
		__( 'Tool shown on the homepage', 'timetools-core' ),
		'timetools_core_render_front_tool_field',
		'reading',
		'default',
		array( 'label_for' => 'timetools_front_tool' )
	);
}
add_action( 'admin_init', 'timetools_core_register_settings' );

/**
 * Accepts only a published tool entry ID (or 0).
 *
 * @param mixed $value Submitted value.
 * @return int
 */
function timetools_core_sanitize_front_tool( $value ) {
	$id   = absint( $value );
	$post = $id ? get_post( $id ) : null;
	return ( $post && 'timetools_tool' === $post->post_type ) ? $id : 0;
}

/**
 * Prints the homepage-tool dropdown.
 */
function timetools_core_render_front_tool_field() {
	$current = (int) get_option( 'timetools_front_tool', 0 );
	$tools   = get_posts(
		array(
			'post_type'      => 'timetools_tool',
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
	echo '<select id="timetools_front_tool" name="timetools_front_tool">';
	echo '<option value="0">' . esc_html__( '— None (use the setting above) —', 'timetools-core' ) . '</option>';
	foreach ( $tools as $tool ) {
		printf( '<option value="%1$d"%2$s>%3$s</option>', (int) $tool->ID, selected( $current, $tool->ID, false ), esc_html( get_the_title( $tool ) ) );
	}
	echo '</select>';
	echo '<p class="description">' . esc_html__( 'This tool page is served at the site address, and its own tool URL redirects there. Keep "Posts page" set to your Blog page.', 'timetools-core' ) . '</p>';
}

/**
 * Adds the "Tool listing" box: group, card description, icon, sort order, Popular.
 */
function timetools_core_add_listing_box() {
	add_meta_box(
		'timetools-tool-listing',
		__( 'Tool listing', 'timetools-core' ),
		'timetools_core_render_listing_box',
		'timetools_tool',
		'side',
		'default'
	);
}
add_action( 'add_meta_boxes', 'timetools_core_add_listing_box' );

/**
 * Prints the "Tool listing" box.
 *
 * @param WP_Post $post Post.
 */
function timetools_core_render_listing_box( $post ) {
	wp_nonce_field( 'timetools_tool_listing', 'timetools_tool_listing_nonce' );
	$terms   = get_the_terms( $post, 'timetools_tool_group' );
	$current = ( $terms && ! is_wp_error( $terms ) ) ? (int) reset( $terms )->term_id : 0;
	$groups  = get_terms(
		array(
			'taxonomy'   => 'timetools_tool_group',
			'hide_empty' => false,
		)
	);

	echo '<p><label for="timetools-group"><strong>' . esc_html__( 'Group', 'timetools-core' ) . '</strong></label><br>';
	echo '<select id="timetools-group" name="timetools_group" style="width:100%">';
	echo '<option value="0">' . esc_html__( '— No group —', 'timetools-core' ) . '</option>';
	foreach ( is_array( $groups ) ? $groups : array() as $group ) {
		printf( '<option value="%1$d"%2$s>%3$s</option>', (int) $group->term_id, selected( $current, $group->term_id, false ), esc_html( $group->name ) );
	}
	echo '</select><span class="description">' . esc_html__( 'Add or rename groups under Tools → Groups. Groups never appear in tool URLs.', 'timetools-core' ) . '</span></p>';

	printf(
		'<p><label for="timetools-card-desc"><strong>%1$s</strong></label><br><input type="text" id="timetools-card-desc" name="timetools_card_desc" value="%2$s" maxlength="140" style="width:100%%"><span class="description">%3$s</span></p>',
		esc_html__( 'Card description (one line)', 'timetools-core' ),
		esc_attr( (string) get_post_meta( $post->ID, '_timetools_card_desc', true ) ),
		esc_html__( 'Shown on tool cards and in menus. Plain words: what the tool does.', 'timetools-core' )
	);

	$icon = (string) get_post_meta( $post->ID, '_timetools_icon', true );
	echo '<p><label for="timetools-icon"><strong>' . esc_html__( 'Icon', 'timetools-core' ) . '</strong></label><br><select id="timetools-icon" name="timetools_icon" style="width:100%">';
	echo '<option value="">' . esc_html__( '— Default (clock) —', 'timetools-core' ) . '</option>';
	foreach ( timetools_core_tool_icon_choices() as $name ) {
		printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $name ), selected( $icon, $name, false ), esc_html( str_replace( '_', ' ', $name ) ) );
	}
	echo '</select><span class="description">' . esc_html__( 'Google Material Symbols name.', 'timetools-core' ) . '</span></p>';

	printf(
		'<p><label for="timetools-sort"><strong>%1$s</strong></label><br><input type="number" id="timetools-sort" name="timetools_sort" value="%2$d" step="1" style="width:6em"> <span class="description">%3$s</span></p>',
		esc_html__( 'Sort order', 'timetools-core' ),
		(int) get_post_meta( $post->ID, '_timetools_sort', true ),
		esc_html__( 'Lower numbers come first within the group.', 'timetools-core' )
	);

	printf(
		'<p><label><input type="checkbox" name="timetools_popular" value="1"%1$s> %2$s</label></p>',
		checked( (bool) get_post_meta( $post->ID, '_timetools_popular', true ), true, false ),
		esc_html__( 'Popular (homepage and footer)', 'timetools-core' )
	);
}

/**
 * Saves the "Tool listing" box.
 *
 * @param int $post_id Post ID.
 */
function timetools_core_save_listing_box( $post_id ) {
	if ( ! isset( $_POST['timetools_tool_listing_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['timetools_tool_listing_nonce'] ) ), 'timetools_tool_listing' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$group = isset( $_POST['timetools_group'] ) ? absint( $_POST['timetools_group'] ) : 0;
	$term  = $group ? get_term( $group, 'timetools_tool_group' ) : null;
	wp_set_object_terms( $post_id, ( $term && ! is_wp_error( $term ) ) ? array( (int) $term->term_id ) : array(), 'timetools_tool_group' );
	update_post_meta( $post_id, '_timetools_card_desc', isset( $_POST['timetools_card_desc'] ) ? sanitize_text_field( wp_unslash( $_POST['timetools_card_desc'] ) ) : '' );
	update_post_meta( $post_id, '_timetools_icon', timetools_core_sanitize_tool_icon( isset( $_POST['timetools_icon'] ) ? sanitize_key( wp_unslash( $_POST['timetools_icon'] ) ) : '' ) );
	update_post_meta( $post_id, '_timetools_sort', isset( $_POST['timetools_sort'] ) ? intval( wp_unslash( $_POST['timetools_sort'] ) ) : 0 );
	update_post_meta( $post_id, '_timetools_popular', ! empty( $_POST['timetools_popular'] ) );
}
add_action( 'save_post_timetools_tool', 'timetools_core_save_listing_box' );

/**
 * Group order field on the Tool Groups screens.
 *
 * @param WP_Term|string $term Term (edit screen) or taxonomy (add screen).
 */
function timetools_core_group_order_field( $term ) {
	$value = $term instanceof WP_Term ? (int) get_term_meta( $term->term_id, 'timetools_order', true ) : 0;
	wp_nonce_field( 'timetools_group_order', 'timetools_group_order_nonce' );
	printf(
		'<div class="form-field"><label for="timetools-order">%1$s</label><input type="number" id="timetools-order" name="timetools_order" value="%2$d" step="1" style="width:6em"><p>%3$s</p></div>',
		esc_html__( 'Order', 'timetools-core' ),
		(int) $value,
		esc_html__( 'Lower numbers come first in menus and on the tools page. The description is the intro of the group\'s hub page.', 'timetools-core' )
	);
}
add_action( 'timetools_tool_group_add_form_fields', 'timetools_core_group_order_field' );
add_action( 'timetools_tool_group_edit_form_fields', 'timetools_core_group_order_field' );

/**
 * Saves the group order field.
 *
 * @param int $term_id Term ID.
 */
function timetools_core_save_group_order( $term_id ) {
	if ( ! isset( $_POST['timetools_group_order_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['timetools_group_order_nonce'] ) ), 'timetools_group_order' ) || ! current_user_can( 'manage_categories' ) ) {
		return;
	}
	update_term_meta( $term_id, 'timetools_order', isset( $_POST['timetools_order'] ) ? intval( wp_unslash( $_POST['timetools_order'] ) ) : 0 );
}
add_action( 'created_timetools_tool_group', 'timetools_core_save_group_order' );
add_action( 'edited_timetools_tool_group', 'timetools_core_save_group_order' );

/**
 * Tools page heading and intro on Settings → Reading.
 */
function timetools_core_register_tools_page_settings() {
	foreach ( array(
		'timetools_tools_title' => array( 'sanitize_text_field', __( 'Tools page heading', 'timetools-core' ) ),
		'timetools_tools_intro' => array( 'sanitize_textarea_field', __( 'Tools page intro', 'timetools-core' ) ),
	) as $option => $def ) {
		register_setting(
			'reading',
			$option,
			array(
				'type'              => 'string',
				'sanitize_callback' => $def[0],
				'default'           => '',
				'show_in_rest'      => false,
			)
		);
		add_settings_field( $option, $def[1], 'timetools_core_render_tools_page_field', 'reading', 'default', array( 'label_for' => $option ) );
	}
}
add_action( 'admin_init', 'timetools_core_register_tools_page_settings' );

/**
 * Prints a tools-page field.
 *
 * @param array $args Field args (label_for = option name).
 */
function timetools_core_render_tools_page_field( $args ) {
	$option   = $args['label_for'];
	$defaults = timetools_core_archive_text();
	$value    = (string) get_option( $option, '' );
	$config   = timetools_core_nav_config();
	if ( 'timetools_tools_intro' === $option ) {
		printf( '<textarea id="%1$s" name="%1$s" rows="3" class="large-text" placeholder="%2$s">%3$s</textarea>', esc_attr( $option ), esc_attr( $defaults['intro'] ), esc_textarea( $value ) );
		/* translators: %d: number of tools. */
		echo '<p class="description">' . esc_html( sprintf( __( 'The /tools/ page goes live by itself at %d published tools. Its SEO title and description are set in Rank Math → Titles & Meta → Tools.', 'timetools-core' ), $config['archive_min'] ) ) . '</p>';
	} else {
		printf( '<input type="text" id="%1$s" name="%1$s" value="%2$s" class="regular-text" placeholder="%3$s">', esc_attr( $option ), esc_attr( $value ), esc_attr( $defaults['title'] ) );
	}
}

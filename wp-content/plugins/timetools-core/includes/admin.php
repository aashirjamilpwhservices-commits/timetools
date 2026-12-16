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

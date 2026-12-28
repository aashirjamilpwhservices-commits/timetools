<?php
/**
 * After a plugin update (version change), once:
 *
 * 1. Tool pages from before tool entries existed (same slug as a tool in launch-content/
 *    manifest.json, still a page) become tool entries. The post keeps its ID, content, URL
 *    (tool URLs are flat), Rank Math fields and status.
 * 2. New tools: a tool in the manifest with no entry yet (any post type, any status except
 *    trash) is created as a DRAFT for the owner to review and publish. Existing content is
 *    never overwritten, and nothing is published automatically.
 * 3. Rewrite rules are flushed once.
 *
 * Runs on the first admin page load after the update, for any logged-in user who can see
 * wp-admin; it only creates drafts and converts post types, so it needs no extra capability.
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs the upgrade steps when the stored version differs from the code.
 */
function timetools_core_maybe_upgrade() {
	$stored = (string) get_option( 'timetools_core_version', '' );
	if ( TIMETOOLS_CORE_VERSION === $stored || wp_doing_ajax() ) {
		return;
	}
	update_option( 'timetools_core_version', TIMETOOLS_CORE_VERSION, false );
	timetools_core_migrate_tool_pages();
	timetools_core_enable_tool_sitemap();
	if ( '' !== $stored ) {
		$kept = timetools_core_refresh_unedited_tools();
		if ( $kept ) {
			update_option( 'timetools_core_edited_tools', $kept, false );
		}
		$created = timetools_core_create_missing_tool_drafts();
		if ( $created ) {
			$ids = array_unique( array_merge( (array) get_option( 'timetools_core_new_tool_drafts', array() ), $created ) );
			update_option( 'timetools_core_new_tool_drafts', array_map( 'intval', $ids ), false );
		}
	}
	update_option( 'timetools_core_flush_rewrites', 1, false );
}
add_action( 'admin_init', 'timetools_core_maybe_upgrade', 5 );

/**
 * Tool entries listed in the launch manifest.
 *
 * @return array[] Manifest entries (with their order).
 */
function timetools_core_manifest_tools() {
	$manifest = timetools_core_launch_manifest();
	$out      = array();
	if ( ! $manifest ) {
		return $out;
	}
	foreach ( $manifest['entries'] as $order => $entry ) {
		if ( 'timetools_tool' === $entry['type'] ) {
			$entry['_order'] = (int) $order;
			$out[]           = $entry;
		}
	}
	return $out;
}

/**
 * Converts tool pages to tool entries (step 1).
 *
 * @return int[] Converted post IDs.
 */
function timetools_core_migrate_tool_pages() {
	$manifest = timetools_core_launch_manifest();
	$done     = array();
	if ( ! $manifest || ! post_type_exists( 'timetools_tool' ) ) {
		return $done;
	}
	foreach ( timetools_core_manifest_tools() as $entry ) {
		if ( get_page_by_path( $entry['slug'], OBJECT, 'timetools_tool' ) ) {
			continue;
		}
		$page = get_page_by_path( $entry['slug'], OBJECT, 'page' );
		if ( ! $page || 'trash' === $page->post_status || $page->post_parent ) {
			continue;
		}
		$id = wp_update_post(
			array(
				'ID'        => $page->ID,
				'post_type' => 'timetools_tool',
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			continue;
		}
		if ( ! empty( $entry['tool'] ) && ! get_post_meta( $id, '_timetools_tool_key', true ) ) {
			update_post_meta( $id, '_timetools_tool_key', sanitize_key( $entry['tool'] ) );
		}
		if ( ! get_the_terms( $id, 'timetools_tool_group' ) && ! get_post_meta( $id, '_timetools_card_desc', true ) ) {
			timetools_core_launch_listing( $id, $entry, $manifest );
		}
		$done[] = (int) $id;
	}
	return $done;
}

/**
 * Creates missing tool entries (step 2): as drafts for review, or published straight away
 * when the manifest entry says "publishOnUpdate" (a tool the owner asked to go live).
 *
 * @return int[] New entry IDs.
 */
function timetools_core_create_missing_tool_drafts() {
	$manifest = timetools_core_launch_manifest();
	$created  = array();
	if ( ! $manifest || ! post_type_exists( 'timetools_tool' ) ) {
		return $created;
	}
	foreach ( timetools_core_manifest_tools() as $entry ) {
		if ( timetools_core_launch_existing( $entry ) ) {
			continue; // Never overwrite: any post with this slug (draft, published, page...) counts.
		}
		if ( ! empty( $entry['tool'] ) && ! timetools_core_get_tool( sanitize_key( $entry['tool'] ) ) ) {
			continue; // The calculator code is not in this version.
		}
		$status = empty( $entry['publishOnUpdate'] ) ? 'draft' : 'publish';
		$id     = timetools_core_launch_write_entry( $entry, $entry['_order'], null, $manifest, $status, false );
		if ( ! is_wp_error( $id ) ) {
			$created[] = (int) $id;
		}
	}
	return $created;
}

/**
 * Notice listing new tool drafts until each is published or deleted.
 */
function timetools_core_new_tool_notice() {
	$ids = (array) get_option( 'timetools_core_new_tool_drafts', array() );
	if ( ! $ids || ! current_user_can( 'edit_pages' ) ) {
		return;
	}
	$links = array();
	$keep  = array();
	foreach ( $ids as $id ) {
		$post = get_post( (int) $id );
		if ( $post && 'timetools_tool' === $post->post_type && in_array( $post->post_status, array( 'draft', 'pending' ), true ) ) {
			$keep[]  = (int) $id;
			$links[] = '<a href="' . esc_url( get_edit_post_link( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a>';
		}
	}
	if ( $keep !== $ids ) {
		update_option( 'timetools_core_new_tool_drafts', $keep, false );
	}
	if ( ! $links ) {
		return;
	}
	echo '<div class="notice notice-info"><p><strong>' . esc_html__( 'New tools are ready for review.', 'timetools-core' ) . '</strong> ';
	echo esc_html__( 'The plugin update added these tools as drafts. Check each one and publish it when you are happy:', 'timetools-core' ) . ' ';
	echo wp_kses( implode( ', ', $links ), array( 'a' => array( 'href' => array() ) ) ) . '</p></div>';
}
add_action( 'admin_notices', 'timetools_core_new_tool_notice' );

/**
 * Refreshes launch pages, posts and tool entries nobody has edited to the current launch
 * version (step 3), so layout and content improvements reach existing sites. "Not edited"
 * means the content still matches the fingerprint the installer stored or, for entries
 * installed before fingerprints existed (1.0.0), that the entry was never saved after it was
 * created. A refreshed entry also gets the current Rank Math title, description and focus
 * keyword. Edited entries are never changed. The privacy policy is never refreshed
 * automatically: a policy change is the owner's decision. An empty excerpt is filled in
 * either way (the one-sentence intro on tool pages).
 *
 * @return int[] IDs of edited entries whose launch content changed (left as they are).
 */
function timetools_core_refresh_unedited_tools() {
	$manifest = timetools_core_launch_manifest();
	$kept     = array();
	if ( ! $manifest ) {
		return $kept;
	}
	foreach ( $manifest['entries'] as $entry ) {
		if ( empty( $entry['file'] ) || 'privacy-policy' === $entry['slug'] || ! post_type_exists( $entry['type'] ) ) {
			continue;
		}
		$post = get_page_by_path( $entry['slug'], OBJECT, $entry['type'] );
		if ( ! $post || 'trash' === $post->post_status ) {
			continue;
		}
		$body = timetools_core_launch_body( $entry, $manifest );
		$hash = (string) get_post_meta( $post->ID, '_timetools_launch_hash', true );
		if ( '' !== $hash ) {
			$unedited = timetools_core_launch_matches_hash( $post, $hash );
		} else {
			$unedited = abs( strtotime( $post->post_modified_gmt ) - strtotime( $post->post_date_gmt ) ) <= 120;
		}
		// Decided above, before this changes the modified date.
		if ( '' === $post->post_excerpt && ! empty( $entry['excerpt'] ) ) {
			wp_update_post(
				wp_slash(
					array(
						'ID'           => $post->ID,
						'post_excerpt' => $entry['excerpt'],
					)
				)
			);
		}
		if ( timetools_core_launch_same( $post->post_content, $body ) ) {
			timetools_core_launch_remember( $post->ID );
			continue;
		}
		if ( ! $unedited ) {
			$kept[] = (int) $post->ID;
			continue;
		}
		$id = wp_update_post(
			wp_slash(
				array(
					'ID'           => $post->ID,
					'post_content' => $body,
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			continue;
		}
		timetools_core_launch_remember( $id );
		if ( ! empty( $entry['seo'] ) ) {
			update_post_meta( $id, 'rank_math_title', $entry['seo']['title'] . ' %sep% %sitename%' );
			update_post_meta( $id, 'rank_math_description', $entry['seo']['description'] );
			update_post_meta( $id, 'rank_math_focus_keyword', $entry['seo']['focus'] );
		}
	}
	return $kept;
}

/**
 * Notice for tool entries the update left alone because they were edited. Shown once.
 */
function timetools_core_edited_tools_notice() {
	$ids = (array) get_option( 'timetools_core_edited_tools', array() );
	if ( ! $ids || ! current_user_can( 'edit_pages' ) ) {
		return;
	}
	delete_option( 'timetools_core_edited_tools' );
	$links = array();
	foreach ( $ids as $id ) {
		$post = get_post( (int) $id );
		if ( $post ) {
			$links[] = '<a href="' . esc_url( get_edit_post_link( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a>';
		}
	}
	if ( ! $links ) {
		return;
	}
	echo '<div class="notice notice-info is-dismissible"><p><strong>' . esc_html__( 'Some pages were not updated.', 'timetools-core' ) . '</strong> ';
	echo esc_html__( 'This plugin update improves these pages, but they were edited on this site, so they were left exactly as they are. Compare them with the latest version if you like:', 'timetools-core' ) . ' ';
	echo wp_kses( implode( ', ', $links ), array( 'a' => array( 'href' => array() ) ) ) . '</p>';
	if ( current_user_can( 'manage_options' ) ) {
		echo '<p><a href="' . esc_url( admin_url( 'tools.php?page=timetools-launch-content' ) ) . '">' . esc_html__( 'Update them to the latest version under Tools → Launch content', 'timetools-core' ) . '</a></p>';
	}
	echo '</div>';
}
add_action( 'admin_notices', 'timetools_core_edited_tools_notice' );

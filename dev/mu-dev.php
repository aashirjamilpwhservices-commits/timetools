<?php
/**
 * Dev-only must-use plugin (mounted by bin/playground.sh; never shipped).
 * Captures outgoing mail to dev/mail-log.jsonl instead of sending it, so tests can check
 * that a real contact submission arrives and a junk one does not.
 *
 * @package timetools-dev
 */

add_filter(
	'pre_wp_mail',
	static function ( $short, $atts ) {
		$line = wp_json_encode(
			array(
				'to'      => $atts['to'],
				'subject' => $atts['subject'],
				'message' => $atts['message'],
				'headers' => $atts['headers'],
			)
		);
		file_put_contents( WP_CONTENT_DIR . '/timetools-dev/mail-log.jsonl', $line . "\n", FILE_APPEND ); // phpcs:ignore
		return true;
	},
	10,
	2
);

/*
 * Tests can give each run its own fake visitor IP (header X-TT-Test-IP) so the contact
 * form's per-IP rate limit is tested deterministically. Dev only.
 */
if ( ! empty( $_SERVER['HTTP_X_TT_TEST_IP'] ) && filter_var( wp_unslash( $_SERVER['HTTP_X_TT_TEST_IP'] ), FILTER_VALIDATE_IP ) ) { // phpcs:ignore
	$_SERVER['REMOTE_ADDR'] = wp_unslash( $_SERVER['HTTP_X_TT_TEST_IP'] ); // phpcs:ignore
}

// Dev only: build Rank Math sitemaps fresh on every request so tests see current content.
add_filter( 'rank_math/sitemap/enable_caching', '__return_false' );

/*
 * Dev only: navigation stage seeding for tests. ?tt_dev_seed=N makes exactly N published
 * tools (dummy tools are added; for N below the real count, real tools are set to draft
 * temporarily). ?tt_dev_seed=clear deletes the dummies and republishes the real tools.
 * The first 7 dummies join "Work Hours" so that group reaches 9 tools (a live hub).
 */
add_action(
	'init',
	static function () {
		if ( ! isset( $_GET['tt_dev_seed'] ) || ! post_type_exists( 'timetools_tool' ) ) { // phpcs:ignore
			return;
		}
		$want = sanitize_key( wp_unslash( $_GET['tt_dev_seed'] ) ); // phpcs:ignore
		// Reset: remove dummies, republish real tools drafted by an earlier seed.
		foreach ( get_posts( array( 'post_type' => 'timetools_tool', 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => '_tt_dev_dummy', 'fields' => 'ids' ) ) as $id ) { // phpcs:ignore
			wp_delete_post( $id, true );
		}
		foreach ( get_posts( array( 'post_type' => 'timetools_tool', 'post_status' => 'draft', 'numberposts' => -1, 'meta_key' => '_tt_dev_drafted', 'fields' => 'ids' ) ) as $id ) { // phpcs:ignore
			wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
			delete_post_meta( $id, '_tt_dev_drafted' );
		}
		$real = get_posts( array( 'post_type' => 'timetools_tool', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC', 'fields' => 'ids' ) ); // phpcs:ignore
		$n    = 'clear' === $want ? count( $real ) : max( 0, (int) $want );
		$front = (int) get_option( 'timetools_front_tool', 0 );
		if ( $n < count( $real ) ) {
			$keep = array( $front );
			foreach ( $real as $id ) {
				if ( count( $keep ) >= $n ) {
					break;
				}
				if ( $id !== $front ) {
					$keep[] = $id;
				}
			}
			$keep = array_slice( $keep, 0, $n );
			foreach ( $real as $id ) {
				if ( ! in_array( $id, $keep, true ) ) {
					update_post_meta( $id, '_tt_dev_drafted', 1 );
					wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
				}
			}
		}
		$icons = array( 'timer', 'alarm', 'hourglass_top', 'calendar_month', 'pace', 'work_history', 'payments', 'percent', 'today', 'event' );
		for ( $i = 1; $i <= $n - count( $real ); $i++ ) {
			$id = wp_insert_post(
				array(
					'post_type'    => 'timetools_tool',
					'post_status'  => 'publish',
					'post_title'   => sprintf( 'Sample Tool %02d', $i ),
					'post_name'    => sprintf( 'sample-tool-%02d', $i ),
					'post_content' => '<p>Sample tool for navigation tests.</p>',
					'meta_input'   => array(
						'_tt_dev_dummy'        => 1,
						'_timetools_icon'      => $icons[ $i % count( $icons ) ],
						'_timetools_card_desc' => 'Sample tool used to test the navigation at this number of tools.',
						'_timetools_sort'      => 100 + $i,
						'_timetools_popular'   => $i <= 4 ? 1 : 0,
					),
				)
			);
			wp_set_object_terms( $id, $i <= 7 ? 'work-hours' : ( $i % 2 ? 'time-conversion' : 'templates' ), 'timetools_tool_group' );
		}
		flush_rewrite_rules( false );
		wp_safe_redirect( remove_query_arg( 'tt_dev_seed' ) );
		exit;
	},
	20
);

/*
 * Dev only: simulates a plugin update that ships a new tool (Part 2 test).
 * ?tt_dev_upgrade=run   deletes the Hours From Now entry (so the manifest has a tool the
 *                       site lacks), edits the Military Time Chart title (an owner edit that
 *                       must survive), sets the stored plugin version back, then runs the
 *                       upgrade routine. Prints JSON.
 * ?tt_dev_upgrade=refresh gives Time to Decimal its v1.0.0 shape (an extra intro, no stored
 *                       hash, never edited) and adds an owner note to Hours Calculator, then
 *                       runs the upgrade: the first is refreshed, the second kept. Prints JSON.
 * ?tt_dev_upgrade=restore reinstalls the launch content (update mode), as on dev start.
 */
add_action(
	'init',
	static function () {
		if ( ! isset( $_GET['tt_dev_upgrade'] ) || ! function_exists( 'timetools_core_maybe_upgrade' ) ) { // phpcs:ignore
			return;
		}
		$mode = sanitize_key( wp_unslash( $_GET['tt_dev_upgrade'] ) ); // phpcs:ignore
		if ( 'restore' === $mode ) {
			timetools_core_install_launch_content( 'update' );
			delete_option( 'timetools_core_new_tool_drafts' );
			wp_send_json( array( 'restored' => true ) );
		}
		if ( 'refresh' === $mode ) {
			global $wpdb;
			$old_td = get_page_by_path( 'time-to-decimal', OBJECT, 'timetools_tool' );
			$owner  = get_page_by_path( 'hours-calculator', OBJECT, 'timetools_tool' );
			$fresh  = $old_td->post_content;
			$wpdb->update( $wpdb->posts, array( 'post_content' => '<p class="tt-tool-intro">Old intro.</p>' . $fresh, 'post_modified_gmt' => $old_td->post_date_gmt ), array( 'ID' => $old_td->ID ) ); // phpcs:ignore
			delete_post_meta( $old_td->ID, '_timetools_launch_hash' );
			$owner_content = $owner->post_content . '<p>Owner note.</p>';
			$wpdb->update( $wpdb->posts, array( 'post_content' => $owner_content ), array( 'ID' => $owner->ID ) ); // phpcs:ignore
			clean_post_cache( $old_td->ID );
			clean_post_cache( $owner->ID );
			update_option( 'timetools_core_version', '0.0.1', false );
			timetools_core_maybe_upgrade();
			wp_send_json(
				array(
					'refreshed' => get_post_field( 'post_content', $old_td->ID, 'raw' ) === $fresh,
					'kept'      => get_post_field( 'post_content', $owner->ID, 'raw' ) === $owner_content,
					'edited'    => array_map( 'intval', (array) get_option( 'timetools_core_edited_tools', array() ) ),
					'owner_id'  => (int) $owner->ID,
				)
			);
		}
		$old = get_page_by_path( 'hours-from-now', OBJECT, 'timetools_tool' );
		if ( 'rerun' === $mode ) {
			update_option( 'timetools_core_version', '0.0.1', false );
			timetools_core_maybe_upgrade();
			global $wpdb;
			$copies = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'timetools_tool' AND post_status <> 'trash' AND post_name LIKE 'hours-from-now%'" ); // phpcs:ignore
			wp_send_json( array( 'copies' => $copies ) );
		}
		if ( $old ) {
			wp_delete_post( $old->ID, true );
		}
		$ntot = get_page_by_path( 'no-tax-on-overtime-calculator', OBJECT, 'timetools_tool' );
		if ( $ntot ) {
			wp_delete_post( $ntot->ID, true ); // A tool the owner asked to go live (publishOnUpdate).
		}
		$mil = get_page_by_path( 'military-time-chart', OBJECT, 'timetools_tool' );
		wp_update_post( array( 'ID' => $mil->ID, 'post_title' => 'Military Time Chart (owner edit)' ) );
		update_option( 'timetools_core_version', '0.0.1', false );
		timetools_core_maybe_upgrade();
		$new  = get_page_by_path( 'hours-from-now', OBJECT, 'timetools_tool' );
		$ntot = get_page_by_path( 'no-tax-on-overtime-calculator', OBJECT, 'timetools_tool' );
		wp_send_json(
			array(
				'version'      => get_option( 'timetools_core_version' ),
				'drafts'       => array_map( 'intval', (array) get_option( 'timetools_core_new_tool_drafts', array() ) ),
				'new_id'       => $new ? (int) $new->ID : 0,
				'new_status'   => $new ? $new->post_status : '',
				'new_tool_key' => $new ? get_post_meta( $new->ID, '_timetools_tool_key', true ) : '',
				'new_group'    => $new ? wp_list_pluck( (array) get_the_terms( $new, 'timetools_tool_group' ), 'slug' ) : array(),
				'military'     => get_the_title( $mil->ID ),
				'tool_count'   => (int) wp_count_posts( 'timetools_tool' )->publish,
				'ntot_status'  => $ntot ? $ntot->post_status : '',
			)
		);
	},
	20
);

/**
 * Brand checks (dev only).
 * ?tt_dev_logo=light   "uploads" dev/test-logo.png as the Customizer logo.
 * ?tt_dev_logo=both    also "uploads" dev/test-logo-dark.png as the dark mode logo.
 * ?tt_dev_logo=clear   removes both (back to the theme's built-in logo); the media stay for reuse.
 * ?tt_dev_brand=run    runs the launch brand step (Site Icon, Rank Math logo, share image).
 * ?tt_dev_brand=reset  undoes it. Both print JSON.
 */
add_action(
	'init',
	static function () {
		if ( ! function_exists( 'timetools_core_launch_brand_image' ) ) {
			return;
		}
		if ( isset( $_GET['tt_dev_logo'] ) ) { // phpcs:ignore
			$mode = sanitize_key( wp_unslash( $_GET['tt_dev_logo'] ) ); // phpcs:ignore
			// Media are imported once and reused: Playground's PHP workers do not share the
			// uploads folder, so deleting and re-importing files between requests is unreliable.
			remove_theme_mod( 'custom_logo' );
			remove_theme_mod( 'timetools_logo_dark' );
			if ( 'clear' !== $mode ) {
				$dir = WP_CONTENT_DIR . '/timetools-dev/';
				set_theme_mod( 'custom_logo', timetools_core_launch_brand_image( $dir . 'test-logo.png', 'tt-test-logo', 'Test logo' ) );
				if ( 'both' === $mode ) {
					set_theme_mod( 'timetools_logo_dark', timetools_core_launch_brand_image( $dir . 'test-logo-dark.png', 'tt-test-logo-dark', 'Test logo dark' ) );
				}
			}
			wp_send_json( array( 'logo' => (int) get_theme_mod( 'custom_logo' ), 'dark' => (int) get_theme_mod( 'timetools_logo_dark' ) ) );
		}
		if ( isset( $_GET['tt_dev_brand'] ) ) { // phpcs:ignore
			$mode = sanitize_key( wp_unslash( $_GET['tt_dev_brand'] ) ); // phpcs:ignore
			$titles = (array) get_option( 'rank-math-options-titles', array() );
			if ( 'reset' === $mode ) {
				delete_option( 'site_icon' );
				foreach ( array( 'knowledgegraph_logo', 'knowledgegraph_logo_id', 'open_graph_image', 'open_graph_image_id' ) as $key ) {
					unset( $titles[ $key ] );
				}
				update_option( 'rank-math-options-titles', $titles );
				wp_send_json( array( 'reset' => true ) );
			}
			$report = timetools_core_launch_brand( timetools_core_launch_manifest() );
			$again  = timetools_core_launch_brand( timetools_core_launch_manifest() );
			$titles = (array) get_option( 'rank-math-options-titles', array() );
			wp_send_json(
				array(
					'report'    => $report,
					'again'     => $again,
					'site_icon' => (int) get_option( 'site_icon' ),
					'logo'      => isset( $titles['knowledgegraph_logo'] ) ? $titles['knowledgegraph_logo'] : '',
					'og'        => isset( $titles['open_graph_image'] ) ? $titles['open_graph_image'] : '',
				)
			);
		}
	},
	20
);

/**
 * Ads checks (dev only).
 * ?tt_dev_ads=id    saves a test publisher ID only (ads stay off).
 * ?tt_dev_ads=live  saves the ID, ad units for all three positions and switches ads on.
 * ?tt_dev_ads=off   removes every ads setting.
 */
add_action(
	'init',
	static function () {
		if ( ! isset( $_GET['tt_dev_ads'] ) ) { // phpcs:ignore
			return;
		}
		$mode = sanitize_key( wp_unslash( $_GET['tt_dev_ads'] ) ); // phpcs:ignore
		foreach ( array( 'timetools_ad_publisher', 'timetools_ads_live', 'timetools_ad_unit_below_tool', 'timetools_ad_unit_in_content', 'timetools_ad_unit_footer' ) as $option ) {
			delete_option( $option );
		}
		if ( 'id' === $mode || 'live' === $mode ) {
			update_option( 'timetools_ad_publisher', 'pub-1234567890123456' );
		}
		if ( 'live' === $mode ) {
			update_option( 'timetools_ads_live', true );
			update_option( 'timetools_ad_unit_below_tool', '1111111111' );
			update_option( 'timetools_ad_unit_in_content', '2222222222' );
			update_option( 'timetools_ad_unit_footer', '3333333333' );
		}
		wp_send_json( array( 'ads' => $mode ) );
	},
	1
);

/**
 * Content sync checks (dev only).
 * ?tt_dev_content=stale  puts the site in the state the live site was in on Dec 28: old About
 *                        and privacy text, the Florida page's old long intro, the No Tax page's
 *                        old SEO title, the two new guides missing, and the sync not yet run.
 * ?tt_dev_reviewer=NAME  saves a reviewer name; ?tt_dev_reviewer= (empty) removes it.
 */
add_action(
	'init',
	static function () {
		if ( isset( $_GET['tt_dev_reviewer'] ) ) { // phpcs:ignore
			$name = sanitize_text_field( wp_unslash( $_GET['tt_dev_reviewer'] ) ); // phpcs:ignore
			if ( '' === $name ) {
				delete_option( 'timetools_reviewer_name' );
				delete_option( 'timetools_reviewer_role' );
			} else {
				update_option( 'timetools_reviewer_name', $name );
				update_option( 'timetools_reviewer_role', 'Payroll specialist' );
			}
			wp_send_json( array( 'reviewer' => $name ) );
		}
		if ( ! isset( $_GET['tt_dev_content'] ) || 'stale' !== $_GET['tt_dev_content'] ) { // phpcs:ignore
			return;
		}
		kses_remove_filters();
		$set = static function ( $slug, $type, array $args ) {
			$post = get_page_by_path( $slug, OBJECT, $type );
			if ( $post ) {
				wp_update_post( wp_slash( array_merge( array( 'ID' => $post->ID ), $args ) ) );
			}
			return $post;
		};
		$set( 'about-us', 'page', array( 'post_content' => '<!-- wp:paragraph --><p>Old about text: 5 tools.</p><!-- /wp:paragraph -->' ) );
		$set( 'privacy-policy', 'page', array( 'post_content' => '<!-- wp:paragraph --><p>Old privacy text. 0 trackers.</p><!-- /wp:paragraph -->' ) );
		$set( 'terms', 'page', array( 'post_content' => '<!-- wp:paragraph --><p>Results do not include taxes or deductions.</p><!-- /wp:paragraph -->' ) );
		$set( 'florida-paycheck-calculator', 'timetools_tool', array( 'post_excerpt' => 'Florida takes no state income tax from wages, so your 2026 take-home pay is gross pay minus federal income tax, 6.2% Social Security and 1.45% Medicare: a $60,000 salary paid twice a month, married filing jointly, keeps $2,190.42 of each $2,500.00 paycheck.' ) );
		$tool = get_page_by_path( 'no-tax-on-overtime-calculator', OBJECT, 'timetools_tool' );
		if ( $tool ) {
			update_post_meta( $tool->ID, 'rank_math_title', 'Old title %sep% %sitename%' );
		}
		foreach ( array( 'how-to-read-a-pay-stub', 'no-tax-on-overtime-explained' ) as $slug ) {
			$post = get_page_by_path( $slug, OBJECT, 'post' );
			if ( $post ) {
				wp_delete_post( $post->ID, true );
			}
		}
		delete_option( 'timetools_core_content_version' );
		wp_send_json( array( 'content' => 'stale' ) );
	},
	1
);

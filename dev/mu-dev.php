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

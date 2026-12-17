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

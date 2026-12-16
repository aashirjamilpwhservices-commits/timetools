<?php
/**
 * Security headers on front-end pages: HSTS (HTTPS only), nosniff, Referrer-Policy,
 * X-Frame-Options, Permissions-Policy and a Content-Security-Policy that allows only the
 * site's own scripts, styles, fonts and images.
 *
 * Inline scripts are allowed only by hash (filter `timetools_csp_script_hashes`; the theme adds
 * its one-line script there; WordPress's speculation rules are hashed below). JSON-LD blocks are data, not
 * scripts, and need nothing. Logged-in users get no CSP, so the admin bar and editor
 * previews are never affected.
 *
 * Adding analytics or ads later: allow their hosts with the `timetools_csp_directives` filter,
 * or switch the CSP off with `add_filter( 'timetools_send_csp', '__return_false' )`.
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CSP directives.
 *
 * @return array<string,string[]>
 */
function timetools_core_csp_directives() {
	/**
	 * Hash sources ('sha256-…') for inline scripts that must run.
	 *
	 * @param string[] $hashes Hash sources, quoted.
	 */
	$hashes     = array_values( array_unique( (array) apply_filters( 'timetools_csp_script_hashes', array() ) ) );
	$directives = array(
		'default-src'     => array( "'self'" ),
		'script-src'      => array_merge( array( "'self'", "'inline-speculation-rules'" ), $hashes ),
		'style-src'       => array( "'self'", "'unsafe-inline'" ),
		'img-src'         => array( "'self'", 'data:' ),
		'font-src'        => array( "'self'" ),
		'connect-src'     => array( "'self'" ),
		'form-action'     => array( "'self'" ),
		'frame-ancestors' => array( "'self'" ),
		'base-uri'        => array( "'self'" ),
		'object-src'      => array( "'none'" ),
	);
	/**
	 * Filters the Content-Security-Policy directives (name => list of sources).
	 *
	 * @param array<string,string[]> $directives Directives.
	 */
	return (array) apply_filters( 'timetools_csp_directives', $directives );
}

/**
 * The Content-Security-Policy header value.
 *
 * @return string
 */
function timetools_core_csp_header() {
	$parts = array();
	foreach ( timetools_core_csp_directives() as $name => $sources ) {
		$parts[] = trim( $name . ' ' . implode( ' ', (array) $sources ) );
	}
	if ( is_ssl() ) {
		$parts[] = 'upgrade-insecure-requests';
	}
	return implode( '; ', $parts );
}

/**
 * Sends the headers on front-end requests.
 */
function timetools_core_security_headers() {
	if ( is_admin() || headers_sent() ) {
		return;
	}
	if ( is_ssl() ) {
		header( 'Strict-Transport-Security: max-age=31536000' );
	}
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()' );
	/**
	 * Whether to send the Content-Security-Policy header.
	 *
	 * @param bool $send Default: true for visitors, false for logged-in users.
	 */
	if ( apply_filters( 'timetools_send_csp', ! is_user_logged_in() ) ) {
		header( 'Content-Security-Policy: ' . timetools_core_csp_header() );
	}
}
add_action( 'send_headers', 'timetools_core_security_headers' );

/**
 * Allows WordPress's speculation rules (prefetching) by the hash of the exact text core prints:
 * wp_print_speculation_rules() encodes the rules as JSON, and wp_get_inline_script_tag() wraps
 * the text in newlines. The rules depend only on site settings, so the hash is cache-safe.
 *
 * @param string[] $hashes CSP hash sources.
 * @return string[]
 */
function timetools_core_csp_speculation_hash( $hashes ) {
	if ( ! function_exists( 'wp_get_speculation_rules' ) ) {
		return $hashes;
	}
	$rules = wp_get_speculation_rules();
	if ( null === $rules ) {
		return $hashes;
	}
	$data     = "\n" . trim( (string) wp_json_encode( $rules, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ), "\n\r " ) . "\n";
	$hashes[] = "'sha256-" . base64_encode( hash( 'sha256', $data, true ) ) . "'"; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- CSP hash format.
	return $hashes;
}
add_filter( 'timetools_csp_script_hashes', 'timetools_core_csp_speculation_hash' );

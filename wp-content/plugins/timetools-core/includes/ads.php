<?php
/**
 * Google AdSense, prepared but switched off (Settings → Ads).
 *
 * Until the owner switches ads on, nothing here adds a request, a cookie or a box to the
 * site. What each setting does:
 *
 * - Publisher ID (pub-0000000000000000 is the placeholder): serves /ads.txt with Google's line
 *   and prints the `google-adsense-account` meta tag AdSense uses to verify the site. Neither
 *   loads anything from Google.
 * - "Ads are live": loads the AdSense script, fills the theme's ad slots (below the tool,
 *   between content sections, above the footer) with the ad units entered here, and adds a
 *   "Cookie settings" button to the footer. Consent for EEA/UK visitors comes from Google's
 *   own consent message (AdSense → Privacy & messaging), which blocks ad cookies until a
 *   visitor agrees, and from Google Consent Mode v2 defaults printed first in the head
 *   (denied in the EEA, UK and Switzerland until the visitor accepts). While ads are live, the Content-Security-Policy keeps its frame, form,
 *   base and object rules but no longer limits scripts, images or connections: AdSense loads
 *   from many Google hosts that change over time, and Google does not support host lists.
 *
 * Calculator entries are never shared with ads: they stay in the browser either way.
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ad slot positions the theme offers, with their labels.
 *
 * @return array<string,string>
 */
function timetools_core_ad_positions() {
	return array(
		'below-tool' => __( 'Below the tool', 'timetools-core' ),
		'in-content' => __( 'Between content sections', 'timetools-core' ),
		'footer'     => __( 'Above the footer', 'timetools-core' ),
	);
}

/**
 * The saved publisher ID ("pub-" and digits), or ''.
 *
 * @return string
 */
function timetools_core_ad_publisher() {
	return timetools_core_sanitize_ad_publisher( get_option( 'timetools_ad_publisher', '' ) );
}

/**
 * Whether ads are live (switched on and a publisher ID is set).
 *
 * @return bool
 */
function timetools_core_ads_live() {
	return (bool) get_option( 'timetools_ads_live', false ) && '' !== timetools_core_ad_publisher();
}

/**
 * Accepts "pub-1234567890123456" or "ca-pub-1234567890123456"; stores "pub-…".
 *
 * @param mixed $value Submitted value.
 * @return string
 */
function timetools_core_sanitize_ad_publisher( $value ) {
	$value = strtolower( trim( (string) $value ) );
	$value = preg_replace( '/^ca-/', '', $value );
	return preg_match( '/^pub-\d{10,20}$/', $value ) && 'pub-0000000000000000' !== $value ? $value : '';
}

/**
 * Accepts an ad unit (slot) ID: digits only.
 *
 * @param mixed $value Submitted value.
 * @return string
 */
function timetools_core_sanitize_ad_unit( $value ) {
	$value = trim( (string) $value );
	return preg_match( '/^\d{6,20}$/', $value ) ? $value : '';
}

/**
 * Settings → Ads.
 */
function timetools_core_ads_menu() {
	add_options_page( __( 'Ads', 'timetools-core' ), __( 'Ads', 'timetools-core' ), 'manage_options', 'timetools-ads', 'timetools_core_ads_page' );
}
add_action( 'admin_menu', 'timetools_core_ads_menu' );

/**
 * Registers the Ads settings.
 */
function timetools_core_ads_settings() {
	register_setting(
		'timetools_ads',
		'timetools_ad_publisher',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'timetools_core_sanitize_ad_publisher',
			'default'           => '',
		)
	);
	register_setting(
		'timetools_ads',
		'timetools_ads_live',
		array(
			'type'              => 'boolean',
			'sanitize_callback' => 'rest_sanitize_boolean',
			'default'           => false,
		)
	);
	foreach ( array_keys( timetools_core_ad_positions() ) as $position ) {
		register_setting(
			'timetools_ads',
			'timetools_ad_unit_' . str_replace( '-', '_', $position ),
			array(
				'type'              => 'string',
				'sanitize_callback' => 'timetools_core_sanitize_ad_unit',
				'default'           => '',
			)
		);
	}
}
add_action( 'admin_init', 'timetools_core_ads_settings' );

/**
 * Whether the privacy policy page mentions AdSense (checked before ads may go live).
 *
 * @return bool
 */
function timetools_core_privacy_mentions_ads() {
	$id = (int) get_option( 'wp_page_for_privacy_policy' );
	return $id && false !== stripos( (string) get_post_field( 'post_content', $id ), 'adsense' );
}

/**
 * The Settings → Ads screen.
 */
function timetools_core_ads_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$publisher = timetools_core_ad_publisher();
	$privacy   = timetools_core_privacy_mentions_ads();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Ads (Google AdSense)', 'timetools-core' ); ?></h1>
		<p><?php esc_html_e( 'Ads are off until you switch them on here. While they are off, the site loads nothing from Google and sets no cookies.', 'timetools-core' ); ?></p>
		<?php if ( ! $privacy ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'Your privacy policy does not mention Google AdSense yet. Publish the updated policy (advertising cookies, Google’s use of data, opt-out links) before you switch ads on.', 'timetools-core' ); ?></p></div>
		<?php endif; ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'timetools_ads' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="timetools_ad_publisher"><?php esc_html_e( 'AdSense publisher ID', 'timetools-core' ); ?></label></th>
					<td>
						<input name="timetools_ad_publisher" id="timetools_ad_publisher" type="text" class="regular-text code" value="<?php echo esc_attr( $publisher ); ?>" placeholder="pub-0000000000000000" autocomplete="off">
						<p class="description"><?php esc_html_e( 'Paste the ID from AdSense → Account → Settings → Account information (it starts with pub-). Saving it does two things: /ads.txt starts serving Google’s line, and the AdSense verification tag is added to every page. Neither loads anything from Google.', 'timetools-core' ); ?></p>
						<?php if ( $publisher ) : ?>
							<p class="description"><?php esc_html_e( 'ads.txt:', 'timetools-core' ); ?> <a href="<?php echo esc_url( home_url( '/ads.txt' ) ); ?>"><?php echo esc_html( home_url( '/ads.txt' ) ); ?></a></p>
						<?php endif; ?>
					</td>
				</tr>
				<?php foreach ( timetools_core_ad_positions() as $position => $label ) : ?>
					<?php $option = 'timetools_ad_unit_' . str_replace( '-', '_', $position ); ?>
					<tr>
						<th scope="row"><label for="<?php echo esc_attr( $option ); ?>">
							<?php
							/* translators: %s: ad position, e.g. "Below the tool". */
							echo esc_html( sprintf( __( 'Ad unit ID: %s', 'timetools-core' ), $label ) );
							?>
						</label></th>
						<td>
							<input name="<?php echo esc_attr( $option ); ?>" id="<?php echo esc_attr( $option ); ?>" type="text" class="regular-text code" inputmode="numeric" value="<?php echo esc_attr( get_option( $option, '' ) ); ?>" placeholder="1234567890" autocomplete="off">
						</td>
					</tr>
				<?php endforeach; ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Ads are live', 'timetools-core' ); ?></th>
					<td>
						<label for="timetools_ads_live">
							<input name="timetools_ads_live" id="timetools_ads_live" type="checkbox" value="1" <?php checked( (bool) get_option( 'timetools_ads_live', false ) ); ?> <?php disabled( '' === $publisher ); ?>>
							<?php esc_html_e( 'Load AdSense and show ads (only after AdSense has approved the site).', 'timetools-core' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Leave an ad unit ID empty to keep that position free; with Auto ads switched on in AdSense, Google places ads by itself. A Cookie settings button appears in the footer while ads are live.', 'timetools-core' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/**
 * Admin warning while ads are live but the privacy policy does not mention them.
 */
function timetools_core_ads_privacy_notice() {
	if ( ! timetools_core_ads_live() || timetools_core_privacy_mentions_ads() || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	echo '<div class="notice notice-error"><p>' . esc_html__( 'Ads are live, but the privacy policy does not mention Google AdSense. Update the privacy policy now, or switch ads off in Settings → Ads.', 'timetools-core' ) . '</p></div>';
}
add_action( 'admin_notices', 'timetools_core_ads_privacy_notice' );

/**
 * Serves /ads.txt (only when a publisher ID is saved; otherwise WordPress answers 404).
 */
function timetools_core_serve_ads_txt() {
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only compared below.
	$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
	$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	if ( '/ads.txt' !== $path || '/' !== $home ) {
		return; // ads.txt must sit at the domain root.
	}
	$publisher = timetools_core_ad_publisher();
	if ( '' === $publisher ) {
		return;
	}
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'Cache-Control: public, max-age=3600' );
	/**
	 * Filters the lines of ads.txt (for example to add another ad network).
	 *
	 * @param string[] $lines Lines.
	 */
	$lines = (array) apply_filters( 'timetools_ads_txt_lines', array( 'google.com, ' . $publisher . ', DIRECT, f08c47fec0942fa0' ) );
	echo esc_html( implode( "\n", array_map( 'wp_strip_all_tags', $lines ) ) ) . "\n";
	exit;
}
add_action( 'init', 'timetools_core_serve_ads_txt', 0 );

/**
 * The AdSense verification tag (no request to Google).
 */
function timetools_core_adsense_meta() {
	$publisher = timetools_core_ad_publisher();
	if ( '' !== $publisher ) {
		echo '<meta name="google-adsense-account" content="' . esc_attr( 'ca-' . $publisher ) . '">' . "\n";
	}
}
add_action( 'wp_head', 'timetools_core_adsense_meta', 2 );

/**
 * Ads live: the theme's ad slots reserve space.
 *
 * @param bool $enabled Enabled.
 * @return bool
 */
function timetools_core_ads_enabled( $enabled ) {
	return $enabled || timetools_core_ads_live();
}
add_filter( 'timetools_ads_enabled', 'timetools_core_ads_enabled' );

/**
 * Google Consent Mode v2 defaults, printed before any Google tag while ads are live: in the
 * European Economic Area, the UK and Switzerland every Google storage type starts as "denied"
 * and stays so until the visitor accepts in Google's consent message (AdSense → Privacy &
 * messaging); elsewhere the defaults are "granted". Ads are only "non-personalized" until then.
 * One line, so its sha256 can be sent in the Content-Security-Policy as well.
 */
const TIMETOOLS_CORE_CONSENT_JS = "window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('consent','default',{ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',analytics_storage:'denied',region:['AT','BE','BG','HR','CY','CZ','DK','EE','FI','FR','DE','GR','HU','IS','IE','IT','LV','LI','LT','LU','MT','NL','NO','PL','PT','RO','SK','SI','ES','SE','GB','CH'],wait_for_update:500});gtag('consent','default',{ad_storage:'granted',ad_user_data:'granted',ad_personalization:'granted',analytics_storage:'granted'});gtag('set','ads_data_redaction',true);";

/**
 * Ads live: the consent defaults, first thing in the head.
 */
function timetools_core_consent_defaults() {
	if ( timetools_core_ads_live() && ! is_admin() ) {
		wp_print_inline_script_tag( TIMETOOLS_CORE_CONSENT_JS, array( 'id' => 'timetools-consent-defaults' ) );
	}
}
add_action( 'wp_head', 'timetools_core_consent_defaults', 0 );

/**
 * The consent defaults' CSP hash (only matters if another plugin restores a script rule).
 *
 * @param string[] $hashes CSP hash sources.
 * @return string[]
 */
function timetools_core_consent_hash( $hashes ) {
	if ( timetools_core_ads_live() ) {
		$hashes[] = "'sha256-" . base64_encode( hash( 'sha256', TIMETOOLS_CORE_CONSENT_JS, true ) ) . "'"; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- CSP hash format.
	}
	return $hashes;
}
add_filter( 'timetools_csp_script_hashes', 'timetools_core_consent_hash' );

/**
 * Ads live: the AdSense script and the small script that starts each ad unit.
 */
function timetools_core_ads_scripts() {
	if ( ! timetools_core_ads_live() || is_admin() ) {
		return;
	}
	wp_print_script_tag(
		array(
			'src'         => 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' . rawurlencode( 'ca-' . timetools_core_ad_publisher() ),
			'async'       => true,
			'crossorigin' => 'anonymous',
		)
	);
}
add_action( 'wp_head', 'timetools_core_ads_scripts', 3 );

/**
 * Ads live: the unit starter and Cookie settings button script.
 */
function timetools_core_ads_enqueue() {
	if ( ! timetools_core_ads_live() ) {
		return;
	}
	wp_enqueue_script( 'timetools-ads', TIMETOOLS_CORE_URL . 'assets/js/ads.js', array(), TIMETOOLS_CORE_VERSION, array( 'in_footer' => true ) );
}
add_action( 'wp_enqueue_scripts', 'timetools_core_ads_enqueue' );

/**
 * Fills a theme ad slot with the unit set for its position.
 *
 * @param string $position Slot position.
 */
function timetools_core_ad_slot_content( $position ) {
	if ( ! timetools_core_ads_live() || ! isset( timetools_core_ad_positions()[ $position ] ) ) {
		return;
	}
	$unit = timetools_core_sanitize_ad_unit( get_option( 'timetools_ad_unit_' . str_replace( '-', '_', $position ), '' ) );
	if ( '' === $unit ) {
		return;
	}
	printf(
		'<ins class="adsbygoogle" style="display:block" data-ad-client="%1$s" data-ad-slot="%2$s" data-ad-format="auto" data-full-width-responsive="true"></ins>',
		esc_attr( 'ca-' . timetools_core_ad_publisher() ),
		esc_attr( $unit )
	);
}
add_action( 'timetools_ad_slot_content', 'timetools_core_ad_slot_content' );

/**
 * Ads live: the footer "Cookie settings" button (opens Google's consent message again).
 */
function timetools_core_cookie_settings_button() {
	if ( timetools_core_ads_live() ) {
		echo '<p><button type="button" class="tt-footer__button" data-cookie-settings>' . esc_html__( 'Cookie settings', 'timetools-core' ) . '</button></p>';
	}
}
add_action( 'timetools_footer_bottom', 'timetools_core_cookie_settings_button' );

/**
 * Ads live: the CSP keeps its frame, form, base and object rules only (see the file header).
 *
 * @param array<string,string[]> $directives Directives.
 * @return array<string,string[]>
 */
function timetools_core_ads_csp( $directives ) {
	if ( timetools_core_ads_live() ) {
		foreach ( array( 'default-src', 'script-src', 'style-src', 'img-src', 'font-src', 'connect-src' ) as $name ) {
			unset( $directives[ $name ] );
		}
	}
	return $directives;
}
add_filter( 'timetools_csp_directives', 'timetools_core_ads_csp', 20 );

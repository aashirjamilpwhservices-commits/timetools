<?php
/**
 * Brand: the logo in the header and footer, the optional dark-mode logo, and the default
 * favicons.
 *
 * Without an uploaded logo the theme draws its own: an inline SVG mark coloured by the design
 * tokens (so it follows light and dark mode) and the site name as text. An owner logo from
 * Appearance → Customize → Site Identity replaces it; a separate "Dark mode logo" is used in
 * dark mode, falling back to the normal logo. See docs/brand.md.
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * URL of a file in assets/images/brand/.
 *
 * @param string $file File name.
 * @return string
 */
function timetools_brand_url( $file ) {
	return TIMETOOLS_THEME_URI . '/assets/images/brand/' . $file;
}

/**
 * Absolute paths of the default brand files, for the plugin's launch step (site icon,
 * Organization logo, share image).
 *
 * @return array{site_icon:string, logo:string, social:string}
 */
function timetools_brand_files() {
	$dir = TIMETOOLS_THEME_DIR . '/assets/images/brand/';
	return array(
		'site_icon' => $dir . 'site-icon-512.png',
		'logo'      => $dir . 'logo.png',
		'social'    => $dir . 'social-default.png',
	);
}

/**
 * The default mark as inline SVG. Colours come from CSS (tile = accent, lines = on-accent),
 * so it is correct in light and dark mode. Geometry: bin/build-brand.py.
 *
 * @return string
 */
function timetools_brand_mark() {
	return '<svg class="tt-logo-mark" viewBox="0 0 48 48" width="36" height="36" aria-hidden="true" focusable="false">'
		. '<rect class="tt-logo-mark__tile" width="48" height="48" rx="11"/>'
		. '<path class="tt-logo-mark__line" d="M36.39 20.13A14.25 14.25 0 1 1 30.12 12.66" stroke-width="3"/>'
		. '<path class="tt-logo-mark__line" d="M18.02 20.82L23 25L36.02 14.07" stroke-width="3.5"/>'
		. '</svg>';
}

/**
 * The site name as the wordmark. A one-word camel-case name ("BrandName") is set in two
 * tones: the first part in ink, the rest in the accent colour. Other names stay one tone.
 *
 * @return string Escaped HTML.
 */
function timetools_brand_wordmark() {
	$name = get_bloginfo( 'name' );
	if ( preg_match( '/^(\p{Lu}\p{Ll}+)(\p{Lu}\S*)$/u', $name, $m ) ) {
		return '<span class="tt-brand__name">' . esc_html( $m[1] ) . '<span class="tt-brand__name-accent">' . esc_html( $m[2] ) . '</span></span>';
	}
	return '<span class="tt-brand__name">' . esc_html( $name ) . '</span>';
}

/**
 * Prints the brand link: the uploaded logo(s) or the default logo, linked to the homepage.
 *
 * @param string $context "header" or "footer".
 */
function timetools_brand( $context = 'header' ) {
	$name    = get_bloginfo( 'name' );
	$logo_id = (int) get_theme_mod( 'custom_logo' );
	$dark_id = (int) get_theme_mod( 'timetools_logo_dark' );
	$logo_id = $logo_id && wp_attachment_is_image( $logo_id ) ? $logo_id : 0;
	$dark_id = $logo_id && $dark_id && wp_attachment_is_image( $dark_id ) ? $dark_id : 0;
	$classes = 'tt-brand tt-brand--' . $context . ( $logo_id ? ' tt-brand--image' : '' ) . ( $dark_id ? ' tt-brand--has-dark' : '' );

	echo '<a class="' . esc_attr( $classes ) . '" href="' . esc_url( home_url( '/' ) ) . '" rel="home">';
	if ( $logo_id ) {
		$attrs = array(
			'alt'      => $name,
			'loading'  => 'header' === $context ? 'eager' : 'lazy',
			'decoding' => 'async',
		);
		echo wp_get_attachment_image( $logo_id, 'full', false, $attrs + array( 'class' => 'tt-brand__img tt-brand__img--light' ) );
		if ( $dark_id ) {
			echo wp_get_attachment_image( $dark_id, 'full', false, $attrs + array( 'class' => 'tt-brand__img tt-brand__img--dark' ) );
		}
	} else {
		echo timetools_brand_mark() . timetools_brand_wordmark(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG; wordmark escaped.
	}
	echo '</a>';
}

/**
 * Logo support and the "Dark mode logo" control in Customize → Site Identity.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function timetools_brand_customize( $wp_customize ) {
	$wp_customize->add_setting(
		'timetools_logo_dark',
		array(
			'default'           => 0,
			'sanitize_callback' => 'absint',
			'capability'        => 'edit_theme_options',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'timetools_logo_dark',
			array(
				'label'       => __( 'Dark mode logo', 'timetools-theme' ),
				'description' => __( 'Optional. Shown in dark mode instead of the logo above (use light-coloured artwork). Without it, the logo above is used in both modes. Without any logo, the theme\'s built-in logo is shown.', 'timetools-theme' ),
				'section'     => 'title_tagline',
				'mime_type'   => 'image',
				'priority'    => 9,
			)
		)
	);
}
add_action( 'customize_register', 'timetools_brand_customize' );

/**
 * Default favicons when no Site Icon is set in Customize → Site Identity (WordPress prints
 * its own tags for an uploaded Site Icon).
 */
function timetools_brand_favicons() {
	if ( has_site_icon() ) {
		return;
	}
	printf( '<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url( timetools_brand_url( 'favicon.svg' ) ) );
	printf( '<link rel="icon" href="%s" sizes="32x32" type="image/png">' . "\n", esc_url( timetools_brand_url( 'favicon-32.png' ) ) );
	printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( timetools_brand_url( 'apple-touch-icon.png' ) ) );
}
add_action( 'wp_head', 'timetools_brand_favicons', 99 );

/**
 * Never shows a login name such as "admin" as a public byline. If an author has not set a
 * public name (Users → Profile → "Display name publicly as" still equals the username), the
 * site name is shown instead. Applies to bylines, the author box and SEO plugins that read
 * the display name.
 *
 * @param string   $name    Display name.
 * @param int|bool $user_id User ID.
 * @return string
 */
function timetools_brand_author_name( $name, $user_id = false ) {
	$user = $user_id ? get_userdata( (int) $user_id ) : false;
	if ( $user && '' !== $name && $name === $user->user_login ) {
		return get_bloginfo( 'name' );
	}
	return $name;
}
add_filter( 'get_the_author_display_name', 'timetools_brand_author_name', 10, 2 );

/**
 * Same rule for the_author() / get_the_author().
 *
 * @param string|null $name Display name.
 * @return string|null
 */
function timetools_brand_the_author( $name ) {
	$post = get_post();
	return $post && is_string( $name ) ? timetools_brand_author_name( $name, $post->post_author ) : $name;
}
add_filter( 'the_author', 'timetools_brand_the_author' );

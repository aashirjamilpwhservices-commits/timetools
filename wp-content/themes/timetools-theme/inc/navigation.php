<?php
/**
 * Menus: the main and footer menus are edited in Appearance → Menus. Until a menu is
 * assigned, these fallbacks list the Phase 1 pages that exist (never a missing page).
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns [url, label, is_current] for pages that exist, by path.
 *
 * @param array $items Path => label. Use '' for the homepage.
 * @return array
 */
function timetools_fallback_items( array $items ) {
	$out = array();
	foreach ( $items as $path => $label ) {
		if ( '' === $path ) {
			$out[] = array( home_url( '/' ), $label, is_front_page() || ( function_exists( 'timetools_core_is_front_tool' ) && timetools_core_is_front_tool() ) );
			continue;
		}
		$page = get_page_by_path( $path );
		if ( $page && 'publish' === $page->post_status ) {
			$is_current = is_page( $page->ID ) || ( (int) get_option( 'page_for_posts' ) === (int) $page->ID && is_home() );
			$out[]      = array( get_permalink( $page ), $label, $is_current );
		}
	}
	return $out;
}

/**
 * Prints a fallback list of links.
 *
 * @param array  $items Items from timetools_fallback_items().
 * @param string $list_class List class.
 */
function timetools_print_link_list( array $items, $list_class ) {
	echo '<ul class="' . esc_attr( $list_class ) . '">';
	foreach ( $items as $item ) {
		printf(
			'<li><a href="%1$s"%2$s>%3$s</a></li>',
			esc_url( $item[0] ),
			$item[2] ? ' aria-current="page"' : '',
			esc_html( $item[1] )
		);
	}
	echo '</ul>';
}

/**
 * Main menu fallback.
 */
function timetools_primary_menu_fallback() {
	timetools_print_link_list(
		timetools_fallback_items(
			array(
				''                    => __( 'Time Card Calculator', 'timetools-theme' ),
				'military-time-chart' => __( 'Military Time Chart', 'timetools-theme' ),
				'timesheet-template'  => __( 'Timesheet Template', 'timetools-theme' ),
				'what-is-a-timesheet' => __( 'What Is a Timesheet?', 'timetools-theme' ),
				'blog'                => __( 'Blog', 'timetools-theme' ),
			)
		),
		'tt-nav__list'
	);
}

/**
 * Footer menu fallback.
 */
function timetools_footer_menu_fallback() {
	timetools_print_link_list(
		timetools_fallback_items(
			array(
				'about-us'       => __( 'About us', 'timetools-theme' ),
				'contact'        => __( 'Contact', 'timetools-theme' ),
				'privacy-policy' => __( 'Privacy policy', 'timetools-theme' ),
				'terms'          => __( 'Terms of use', 'timetools-theme' ),
			)
		),
		'tt-footer__list'
	);
}

/**
 * Marks the current menu item with aria-current for assistive technology.
 *
 * @param array   $atts Link attributes.
 * @param WP_Post $item Menu item.
 * @return array
 */
function timetools_menu_aria_current( $atts, $item ) {
	if ( ! empty( $item->current ) ) {
		$atts['aria-current'] = 'page';
	}
	return $atts;
}
add_filter( 'nav_menu_link_attributes', 'timetools_menu_aria_current', 10, 2 );

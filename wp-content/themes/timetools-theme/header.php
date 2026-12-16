<?php
/**
 * Site header: skip link, brand, main navigation.
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="tt-site">
	<a class="tt-skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'timetools-theme' ); ?></a>
	<header class="tt-header">
		<div class="tt-container tt-header__inner">
			<div class="tt-header__bar">
				<a class="tt-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
					<span class="tt-brand__mark"><?php echo timetools_icon( 'schedule' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper. ?></span>
					<span class="tt-brand__name"><?php bloginfo( 'name' ); ?></span>
				</a>
				<button class="tt-nav-toggle" type="button" aria-expanded="false" aria-controls="tt-primary-nav"
					data-label-open="<?php esc_attr_e( 'Menu', 'timetools-theme' ); ?>"
					data-label-close="<?php esc_attr_e( 'Close', 'timetools-theme' ); ?>">
					<?php
					echo timetools_icon( 'menu', 'tt-icon--menu' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper.
					echo timetools_icon( 'close', 'tt-icon--close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper.
					?>
					<span class="tt-nav-toggle__label"><?php esc_html_e( 'Menu', 'timetools-theme' ); ?></span>
				</button>
			</div>
			<nav class="tt-nav" id="tt-primary-nav" aria-label="<?php esc_attr_e( 'Main', 'timetools-theme' ); ?>">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_class'     => 'tt-nav__list',
						'depth'          => 1,
						'fallback_cb'    => 'timetools_primary_menu_fallback',
					)
				);
				?>
			</nav>
		</div>
	</header>
	<main class="tt-main" id="main">

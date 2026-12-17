<?php
/**
 * Site header: skip link, brand, main navigation (automatic, by number of tools), tool search
 * (20+ tools), colour-mode toggle, mobile menu drawer.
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
			<a class="tt-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
				<span class="tt-brand__mark"><?php echo timetools_icon( 'schedule' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper. ?></span>
				<span class="tt-brand__name"><?php bloginfo( 'name' ); ?></span>
			</a>
			<nav class="tt-nav" id="tt-primary-nav" aria-label="<?php esc_attr_e( 'Main', 'timetools-theme' ); ?>" data-nav>
				<div class="tt-nav__head">
					<span class="tt-nav__title"><?php esc_html_e( 'Menu', 'timetools-theme' ); ?></span>
					<button class="tt-icon-button tt-nav__close" type="button" data-nav-close aria-label="<?php esc_attr_e( 'Close menu', 'timetools-theme' ); ?>">
						<?php echo timetools_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper. ?>
					</button>
				</div>
				<?php timetools_primary_nav(); ?>
			</nav>
			<div class="tt-header__actions">
				<?php if ( timetools_nav_data()['stage']['search'] ) : ?>
				<button class="tt-icon-button tt-header__search" type="button" data-search-open aria-haspopup="dialog" aria-controls="tt-tool-search"
					aria-label="<?php esc_attr_e( 'Search tools', 'timetools-theme' ); ?>" title="<?php esc_attr_e( 'Search tools', 'timetools-theme' ); ?>">
					<?php echo timetools_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper. ?>
				</button>
				<?php endif; ?>
				<button class="tt-icon-button tt-theme-toggle" type="button" data-theme-toggle
					aria-label="<?php esc_attr_e( 'Switch to dark mode', 'timetools-theme' ); ?>"
					title="<?php esc_attr_e( 'Switch to dark mode', 'timetools-theme' ); ?>"
					data-label-to-dark="<?php esc_attr_e( 'Switch to dark mode', 'timetools-theme' ); ?>"
					data-label-to-light="<?php esc_attr_e( 'Switch to light mode', 'timetools-theme' ); ?>">
					<?php
					echo timetools_icon( 'dark_mode', 'tt-icon--to-dark' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper.
					echo timetools_icon( 'light_mode', 'tt-icon--to-light' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper.
					?>
				</button>
				<button class="tt-icon-button tt-nav-toggle" type="button" aria-expanded="false" aria-controls="tt-primary-nav"
					aria-label="<?php esc_attr_e( 'Open menu', 'timetools-theme' ); ?>">
					<?php echo timetools_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper. ?>
				</button>
			</div>
		</div>
		<div class="tt-nav-backdrop" data-nav-backdrop></div>
	</header>
	<main class="tt-main" id="main">

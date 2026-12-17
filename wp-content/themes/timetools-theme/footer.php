<?php
/**
 * Site footer.
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
	</main>
	<footer class="tt-footer">
		<div class="tt-container">
			<div class="tt-footer__grid">
				<div>
					<?php timetools_brand( 'footer' ); ?>
					<?php if ( get_bloginfo( 'description' ) ) : ?>
					<p class="tt-footer__tagline"><?php bloginfo( 'description' ); ?></p>
					<?php endif; ?>
					<p class="tt-footer__note"><?php esc_html_e( 'Free time card and work-hours tools for US workers and small employers. Results are estimates, not payroll or legal advice — check your pay with your employer and your state\'s rules.', 'timetools-theme' ); ?></p>
				</div>
				<?php timetools_footer_tools(); ?>
				<nav aria-label="<?php esc_attr_e( 'Guides', 'timetools-theme' ); ?>">
					<p class="tt-footer__title"><?php esc_html_e( 'Guides', 'timetools-theme' ); ?></p>
					<?php
					timetools_print_link_list(
						timetools_fallback_items(
							array(
								'what-is-a-timesheet' => __( 'What Is a Timesheet?', 'timetools-theme' ),
								'blog'                => __( 'Blog', 'timetools-theme' ),
							)
						),
						'tt-footer__list'
					);
					?>
				</nav>
				<nav aria-label="<?php esc_attr_e( 'Site', 'timetools-theme' ); ?>">
					<p class="tt-footer__title"><?php esc_html_e( 'Site', 'timetools-theme' ); ?></p>
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'footer',
							'container'      => false,
							'menu_class'     => 'tt-footer__list',
							'depth'          => 1,
							'fallback_cb'    => 'timetools_footer_menu_fallback',
						)
					);
					?>
				</nav>
			</div>
			<div class="tt-footer__bottom">
				<p>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?></p>
				<p><?php echo timetools_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper. ?> <?php esc_html_e( 'Calculator entries stay in your browser and are never sent to our server.', 'timetools-theme' ); ?></p>
			</div>
		</div>
	</footer>
</div>
<?php timetools_tool_search_dialog(); ?>
<?php wp_footer(); ?>
</body>
</html>

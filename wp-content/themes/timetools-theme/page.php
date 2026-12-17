<?php
/**
 * Standard page (guides, template page, About, Contact, legal pages).
 *
 * Layout: a centred reading column; on wide screens, pages with a table of contents get a
 * sticky "On this page" sidebar next to the content.
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<?php
	$timetools_content = timetools_get_rendered_content();
	$timetools_aside   = timetools_toc_aside();
	?>
	<div class="tt-container tt-layout<?php echo $timetools_aside ? ' tt-layout--toc' : ''; ?>">
		<div class="tt-layout__main">
			<?php timetools_breadcrumbs(); ?>
			<article <?php post_class(); ?>>
				<header class="tt-page-header">
					<h1 class="tt-page-header__title"><?php the_title(); ?></h1>
					<?php timetools_byline(); ?>
				</header>
				<div class="tt-prose">
					<?php echo $timetools_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered post content. ?>
				</div>
			</article>
		</div>
		<?php echo $timetools_aside; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with esc_* in timetools_toc_list(). ?>
	</div>
	<?php
endwhile;

get_footer();

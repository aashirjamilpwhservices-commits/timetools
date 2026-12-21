<?php
/**
 * Standard page (guides, template page, About, Contact, legal pages).
 *
 * Layout: one centred reading column (no sidebar). Headings keep their anchor IDs
 * (inc/anchors.php), so links such as /page/#section keep working.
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
	?>
	<div class="tt-container tt-layout">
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
	</div>
	<?php
endwhile;

get_footer();

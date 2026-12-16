<?php
/**
 * Standard page (guides, template page, About, Contact, legal pages).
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
	<div class="tt-container">
		<?php timetools_breadcrumbs(); ?>
		<article <?php post_class(); ?>>
			<header class="tt-page-header">
				<h1 class="tt-page-header__title"><?php the_title(); ?></h1>
				<?php timetools_byline(); ?>
			</header>
			<div class="tt-prose">
				<?php the_content(); ?>
			</div>
		</article>
	</div>
	<?php
endwhile;

get_footer();

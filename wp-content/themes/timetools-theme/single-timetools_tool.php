<?php
/**
 * Shared single-tool template (used by every tool entry, including the homepage tool).
 *
 * Layout: breadcrumb (not on the homepage) → H1 → byline → content. The content holds the
 * short what/how/included block, the tool's shortcode, then the guide, examples and FAQs.
 * The calculator itself is rendered by the timetools-core plugin.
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
	<div class="tt-container tt-tool-page">
		<?php timetools_breadcrumbs(); ?>
		<article <?php post_class(); ?>>
			<header class="tt-page-header">
				<h1 class="tt-page-header__title"><?php the_title(); ?></h1>
				<?php timetools_byline(); ?>
			</header>
			<div class="tt-prose">
				<?php
				if ( function_exists( 'timetools_core_the_tool_if_missing' ) ) {
					timetools_core_the_tool_if_missing();
				}
				the_content();
				?>
			</div>
		</article>
	</div>
	<?php
endwhile;

get_footer();

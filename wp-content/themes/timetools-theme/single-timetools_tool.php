<?php
/**
 * Shared single-tool template (used by every tool entry, including the homepage tool).
 *
 * Layout: breadcrumb (not on the homepage) → H1 → byline → content. The content holds the
 * short what/how/included block, the tool's shortcode, then the guide, examples and FAQs.
 * The calculator itself is rendered by the timetools-core plugin. On wide screens a sticky
 * "On this page" sidebar sits next to the content. Below the tool: Popular tools (homepage
 * tool) or Related tools and Related guides (every other tool).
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
	<div class="tt-container tt-tool-page tt-layout<?php echo $timetools_aside ? ' tt-layout--toc' : ''; ?>">
		<div class="tt-layout__main">
			<?php timetools_breadcrumbs(); ?>
			<article <?php post_class(); ?>>
				<header class="tt-page-header">
					<h1 class="tt-page-header__title"><?php the_title(); ?></h1>
					<?php timetools_byline(); ?>
				</header>
				<div class="tt-prose">
					<?php echo $timetools_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Tool markup and filtered post content. ?>
				</div>
			</article>
			<?php timetools_tool_page_extras(); ?>
		</div>
		<?php echo $timetools_aside; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with esc_* in timetools_toc_list(). ?>
	</div>
	<?php
endwhile;

get_footer();

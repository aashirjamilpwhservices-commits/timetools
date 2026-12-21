<?php
/**
 * Shared single-tool template (used by every tool entry, including the homepage tool).
 *
 * Tool first, on every tool: breadcrumb (not on the homepage) → H1 → one-sentence intro →
 * trust badges → the tool (with a row of links to the other tools right below it) → how to
 * use, method, examples, FAQs and sources (reading width) → author and full last-updated
 * date → Popular tools (homepage tool) or Related tools and Related guides. Nothing else
 * goes above the tool: the content starts with the tool's shortcode (if it does not, the
 * tool is put first anyway). The calculator itself is rendered by the timetools-core plugin.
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
	<div class="tt-container tt-tool-page tt-layout">
		<div class="tt-layout__main">
			<?php timetools_breadcrumbs(); ?>
			<article <?php post_class(); ?>>
				<header class="tt-page-header">
					<h1 class="tt-page-header__title"><?php the_title(); ?></h1>
					<?php timetools_tool_lead(); ?>
					<?php timetools_trust_badges(); ?>
				</header>
				<div class="tt-prose">
					<?php echo $timetools_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Tool markup and filtered post content. ?>
				</div>
				<footer class="tt-article-footer">
					<?php timetools_byline(); ?>
				</footer>
			</article>
			<?php timetools_tool_page_extras(); ?>
		</div>
	</div>
	<?php
endwhile;

get_footer();

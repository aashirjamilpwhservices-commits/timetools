<?php
/**
 * Search results (noindexed by Rank Math's default robots settings for search pages).
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<div class="tt-container">
	<?php timetools_breadcrumbs(); ?>
	<header class="tt-archive-header">
		<h1 class="tt-page-header__title">
			<?php
			/* translators: %s: search query. */
			printf( esc_html__( 'Search results for "%s"', 'timetools-theme' ), esc_html( get_search_query() ) );
			?>
		</h1>
		<?php get_search_form(); ?>
	</header>
	<?php get_template_part( 'template-parts/post-grid', null, array( 'empty' => __( 'No results. Try a different word, or use the menu above.', 'timetools-theme' ) ) ); ?>
</div>
<?php
get_footer();

<?php
/**
 * Blog index (the page chosen as "Posts page"). Guides that live as pages — such as
 * "What Is a Timesheet?" — are shown as pinned cards linking to their one canonical URL,
 * never duplicated as posts. Pinned pages are set with the `timetools_pinned_guides` filter.
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$timetools_blog_page = (int) get_option( 'page_for_posts' );
$timetools_featured  = array();
if ( ! is_paged() ) {
	/**
	 * Page paths shown as pinned guide cards at the top of the blog index (page 1 only).
	 *
	 * @param string[] $paths Page paths.
	 */
	foreach ( (array) apply_filters( 'timetools_pinned_guides', array( 'what-is-a-timesheet' ) ) as $timetools_path ) {
		$timetools_page = get_page_by_path( $timetools_path );
		if ( $timetools_page && 'publish' === $timetools_page->post_status ) {
			$timetools_featured[] = $timetools_page;
		}
	}
}
?>
<div class="tt-container">
	<?php timetools_breadcrumbs(); ?>
	<header class="tt-archive-header">
		<h1 class="tt-page-header__title"><?php echo esc_html( $timetools_blog_page ? get_the_title( $timetools_blog_page ) : __( 'Blog', 'timetools-theme' ) ); ?></h1>
		<?php if ( $timetools_blog_page && has_excerpt( $timetools_blog_page ) ) : ?>
			<p class="tt-page-header__lead"><?php echo esc_html( get_the_excerpt( $timetools_blog_page ) ); ?></p>
		<?php endif; ?>
	</header>
	<?php get_template_part( 'template-parts/category-nav' ); ?>
	<?php
	get_template_part(
		'template-parts/post-grid',
		null,
		array(
			'featured' => $timetools_featured,
			'empty'    => __( 'No articles yet.', 'timetools-theme' ),
		)
	);
	?>
</div>
<?php
get_footer();

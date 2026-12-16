<?php
/**
 * Category links for the blog index and category archives.
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$timetools_cats = get_categories(
	array(
		'hide_empty' => true,
		'exclude'    => array( (int) get_option( 'default_category' ) ),
	)
);
if ( ! $timetools_cats ) {
	return;
}
$timetools_blog_page = (int) get_option( 'page_for_posts' );
$timetools_current   = is_category() ? get_queried_object_id() : 0;
?>
<nav aria-label="<?php esc_attr_e( 'Blog categories', 'timetools-theme' ); ?>">
	<ul class="tt-category-nav">
		<?php if ( $timetools_blog_page ) : ?>
			<li><a href="<?php echo esc_url( get_permalink( $timetools_blog_page ) ); ?>"<?php echo is_home() ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'All articles', 'timetools-theme' ); ?></a></li>
		<?php endif; ?>
		<?php foreach ( $timetools_cats as $timetools_cat ) : ?>
			<li><a href="<?php echo esc_url( get_category_link( $timetools_cat ) ); ?>"<?php echo $timetools_current === $timetools_cat->term_id ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $timetools_cat->name ); ?></a></li>
		<?php endforeach; ?>
	</ul>
</nav>

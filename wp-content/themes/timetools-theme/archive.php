<?php
/**
 * Category, tag, author and date archives.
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
		<h1 class="tt-page-header__title"><?php echo esc_html( wp_strip_all_tags( get_the_archive_title() ) ); ?></h1>
		<?php if ( get_the_archive_description() ) : ?>
			<div class="tt-page-header__lead"><?php echo wp_kses_post( get_the_archive_description() ); ?></div>
		<?php endif; ?>
	</header>
	<?php
	if ( is_category() ) {
		get_template_part( 'template-parts/category-nav' );
	}
	get_template_part( 'template-parts/post-grid', null, array( 'empty' => __( 'No articles in this section yet.', 'timetools-theme' ) ) );
	?>
</div>
<?php
get_footer();

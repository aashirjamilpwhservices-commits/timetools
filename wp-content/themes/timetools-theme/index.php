<?php
/**
 * Fallback template (WordPress requires index.php). Specific templates handle every Phase 1
 * view; this one renders any other listing with the shared post grid.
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
		<h1 class="tt-page-header__title"><?php echo esc_html( wp_strip_all_tags( wp_get_document_title() ) ); ?></h1>
	</header>
	<?php get_template_part( 'template-parts/post-grid' ); ?>
</div>
<?php
get_footer();

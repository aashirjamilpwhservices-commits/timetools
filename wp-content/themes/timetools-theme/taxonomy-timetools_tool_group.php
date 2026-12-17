<?php
/**
 * A tool group page (/tools/group-slug/): live from 8 tools in the group (the Tools plugin
 * returns 404 and noindex below that). Breadcrumbs (Home › Tools › Group), one H1, the
 * group's own intro (its description, edited in Tools → Tool groups), then its tool cards.
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$timetools_term  = get_queried_object();
$timetools_tools = array();
foreach ( timetools_nav_data()['tools'] as $timetools_tool ) {
	if ( $timetools_tool['group'] && (int) $timetools_tool['group']->term_id === (int) $timetools_term->term_id ) {
		$timetools_tools[] = $timetools_tool;
	}
}
$timetools_archive = timetools_nav_data()['archive_url'];
?>
<div class="tt-container tt-tools-page">
	<?php timetools_breadcrumbs(); ?>
	<header class="tt-page-header">
		<h1 class="tt-page-header__title"><?php echo esc_html( single_term_title( '', false ) ); ?></h1>
		<?php if ( term_description() ) : ?>
			<div class="tt-page-header__lead"><?php echo wp_kses_post( term_description() ); ?></div>
		<?php endif; ?>
	</header>
	<?php
	timetools_tool_grid(
		$timetools_tools,
		array(
			'heading'    => 'h2',
			'show_group' => false,
		)
	);
	?>
	<?php if ( $timetools_archive && function_exists( 'timetools_core_archive_live' ) && timetools_core_archive_live() ) : ?>
		<p class="tt-tools-page__back">
			<a class="tt-button tt-button--secondary" href="<?php echo esc_url( $timetools_archive ); ?>"><?php esc_html_e( 'Browse all tools', 'timetools-theme' ); ?></a>
		</p>
	<?php endif; ?>
</div>
<?php
get_footer();

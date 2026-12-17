<?php
/**
 * The tools page (/tools/): live from 8 published tools (the Tools plugin returns 404 and
 * noindex below that). Breadcrumbs, one H1, a short editable intro (Settings → Reading),
 * group filter chips, then every tool card, grouped under an H2 per group.
 *
 * Every card is always in the HTML. With JavaScript, the chips filter the cards in place
 * (no reload, no jump); the chosen group is kept only in the URL hash. Without JavaScript
 * the chips are plain links to the group sections. From 12 tools a search box filters the
 * cards as you type, with a live count. Beyond 60 tools, groups that have their own page
 * show their first cards and link to it (no pagination).
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$timetools_nav    = timetools_nav_data();
$timetools_text   = timetools_tools_page_text();
$timetools_config = function_exists( 'timetools_core_nav_config' ) ? timetools_core_nav_config() : array(
	'archive_search_min'        => 12,
	'archive_no_pagination_max' => 60,
);
$timetools_total  = count( $timetools_nav['tools'] );
$timetools_search = $timetools_total >= $timetools_config['archive_search_min'];
$timetools_large  = $timetools_total > $timetools_config['archive_no_pagination_max'];
?>
<div class="tt-container tt-tools-page" data-tools-page>
	<?php timetools_breadcrumbs(); ?>
	<header class="tt-page-header">
		<h1 class="tt-page-header__title"><?php echo esc_html( $timetools_text['title'] ); ?></h1>
		<?php if ( '' !== $timetools_text['intro'] ) : ?>
			<p class="tt-page-header__lead"><?php echo esc_html( $timetools_text['intro'] ); ?></p>
		<?php endif; ?>
	</header>

	<div class="tt-tools-filter">
		<?php if ( $timetools_search ) : ?>
			<div class="tt-tools-filter__search">
				<label class="screen-reader-text" for="tt-tools-search"><?php esc_html_e( 'Search tools', 'timetools-theme' ); ?></label>
				<?php echo timetools_icon( 'search', 'tt-tools-filter__icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper. ?>
				<input class="tt-input tt-tools-filter__input" id="tt-tools-search" type="search" autocomplete="off" spellcheck="false" data-tools-search
					placeholder="<?php esc_attr_e( 'Search tools', 'timetools-theme' ); ?>" aria-describedby="tt-tools-count">
			</div>
		<?php endif; ?>
		<?php if ( count( $timetools_nav['groups'] ) > 1 ) : ?>
			<nav class="tt-chips" aria-label="<?php esc_attr_e( 'Tool groups', 'timetools-theme' ); ?>" data-tools-chips>
				<a class="tt-chip" href="#all-tools" data-chip="all" aria-current="true"><?php esc_html_e( 'All', 'timetools-theme' ); ?> <span class="tt-chip__count"><?php echo (int) $timetools_total; ?></span></a>
				<?php foreach ( $timetools_nav['groups'] as $timetools_group ) : ?>
					<a class="tt-chip" href="#<?php echo esc_attr( $timetools_group['slug'] ); ?>" data-chip="<?php echo esc_attr( $timetools_group['slug'] ); ?>"><?php echo esc_html( $timetools_group['name'] ); ?> <span class="tt-chip__count"><?php echo (int) count( $timetools_group['tools'] ); ?></span></a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>
		<p class="tt-tools-filter__count" id="tt-tools-count" role="status" data-tools-count
			<?php /* translators: %d: number of tools shown. */ ?>
			data-many="<?php esc_attr_e( '%d tools', 'timetools-theme' ); ?>" data-one="<?php esc_attr_e( '1 tool', 'timetools-theme' ); ?>">
			<?php
			/* translators: %d: number of tools. */
			echo esc_html( sprintf( _n( '%d tool', '%d tools', $timetools_total, 'timetools-theme' ), $timetools_total ) );
			?>
		</p>
	</div>

	<div class="tt-tools-groups" id="all-tools">
		<?php foreach ( $timetools_nav['groups'] as $timetools_group ) : ?>
			<?php
			$timetools_tools = $timetools_group['tools'];
			$timetools_more  = $timetools_large && $timetools_group['live'] && count( $timetools_tools ) > 8;
			if ( $timetools_more ) {
				$timetools_tools = array_slice( $timetools_tools, 0, 8 );
			}
			?>
			<section class="tt-tools-group" id="<?php echo esc_attr( $timetools_group['slug'] ); ?>" data-tools-group="<?php echo esc_attr( $timetools_group['slug'] ); ?>" aria-labelledby="tt-group-<?php echo esc_attr( $timetools_group['slug'] ); ?>">
				<div class="tt-tool-section__head">
					<h2 class="tt-tool-section__title" id="tt-group-<?php echo esc_attr( $timetools_group['slug'] ); ?>"><?php echo esc_html( $timetools_group['name'] ); ?></h2>
					<?php if ( $timetools_group['live'] ) : ?>
						<a class="tt-tool-section__more" href="<?php echo esc_url( get_term_link( $timetools_group['term'] ) ); ?>">
							<?php
							/* translators: %s: group name. */
							echo esc_html( sprintf( __( 'All %s tools', 'timetools-theme' ), $timetools_group['name'] ) );
							echo timetools_icon( 'arrow_forward' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper.
							?>
						</a>
					<?php endif; ?>
				</div>
				<?php timetools_tool_grid( $timetools_tools, array( 'show_group' => false ) ); ?>
			</section>
		<?php endforeach; ?>
	</div>

	<div class="tt-tools-empty" data-tools-empty hidden>
		<?php echo timetools_icon( 'search_off' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper. ?>
		<p><?php esc_html_e( 'No tool matches that search.', 'timetools-theme' ); ?></p>
		<button class="tt-button tt-button--secondary" type="button" data-tools-reset><?php esc_html_e( 'Show all tools', 'timetools-theme' ); ?></button>
	</div>
</div>
<?php
get_footer();

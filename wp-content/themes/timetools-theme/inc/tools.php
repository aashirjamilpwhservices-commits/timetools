<?php
/**
 * Tool listings in the theme: the shared tool card, the card grid, Popular tools (homepage),
 * Related tools and guides (tool pages) and the footer tools list. Data comes from the
 * Tools plugin (timetools_core_* functions); without the plugin these print nothing.
 * The theme only presents tools: no calculator logic here.
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints one tool card: icon, name, short description, group label and an arrow. The whole
 * card is one link (the title link is stretched over the card), with hover, focus and
 * pressed states. Used by /tools/, group pages, Popular tools and Related tools.
 *
 * @param array $tool Tool from timetools_core_tools().
 * @param array $args heading (h2|h3), show_group (bool).
 */
function timetools_tool_card( array $tool, array $args = array() ) {
	$args    = wp_parse_args(
		$args,
		array(
			'heading'    => 'h3',
			'show_group' => true,
		)
	);
	$heading = in_array( $args['heading'], array( 'h2', 'h3' ), true ) ? $args['heading'] : 'h3';
	$group   = ( $args['show_group'] && $tool['group'] ) ? $tool['group']->name : '';
	$search  = strtolower( $tool['title'] . ' ' . $tool['description'] . ' ' . ( $tool['group'] ? $tool['group']->name : '' ) );
	?>
	<article class="tt-tool-card" data-tool-card data-search-text="<?php echo esc_attr( $search ); ?>">
		<span class="tt-tool-card__icon"><?php echo timetools_icon( $tool['icon'] ? $tool['icon'] : 'schedule' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper. ?></span>
		<div class="tt-tool-card__body">
			<?php if ( $group ) : ?>
				<span class="tt-tool-card__group"><?php echo esc_html( $group ); ?></span>
			<?php endif; ?>
			<<?php echo esc_html( $heading ); ?> class="tt-tool-card__title tt-no-anchor">
				<a class="tt-tool-card__link" href="<?php echo esc_url( $tool['url'] ); ?>"<?php echo $tool['current'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $tool['title'] ); ?></a>
			</<?php echo esc_html( $heading ); ?>>
			<?php if ( '' !== $tool['description'] ) : ?>
				<p class="tt-tool-card__desc"><?php echo esc_html( $tool['description'] ); ?></p>
			<?php endif; ?>
		</div>
		<span class="tt-tool-card__arrow"><?php echo timetools_icon( 'arrow_forward' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper. ?></span>
	</article>
	<?php
}

/**
 * Prints a grid of tool cards (1 / 2 / 3 / 4 columns as the space allows).
 *
 * @param array[] $tools Tools.
 * @param array   $args  Card arguments (see timetools_tool_card()).
 */
function timetools_tool_grid( array $tools, array $args = array() ) {
	if ( ! $tools ) {
		return;
	}
	echo '<div class="tt-tool-grid">';
	foreach ( $tools as $tool ) {
		timetools_tool_card( $tool, $args );
	}
	echo '</div>';
}

/**
 * Below a tool: Popular tools on the homepage tool; Related tools and related guides on
 * every other tool page.
 */
function timetools_tool_page_extras() {
	if ( ! function_exists( 'timetools_core_tools' ) || ! is_singular( 'timetools_tool' ) ) {
		return;
	}
	$id     = get_queried_object_id();
	$config = timetools_core_nav_config();
	$front  = function_exists( 'timetools_core_is_front_tool' ) && timetools_core_is_front_tool();

	if ( $front ) {
		$tools = timetools_core_popular_tools( $config['home_popular_max'], $id );
		if ( ! $tools ) {
			return;
		}
		echo '<section class="tt-tool-section" aria-labelledby="tt-popular-title">';
		echo '<div class="tt-tool-section__head"><h2 class="tt-tool-section__title tt-no-anchor" id="tt-popular-title">' . esc_html__( 'Popular tools', 'timetools-theme' ) . '</h2>';
		if ( timetools_core_archive_live() ) {
			printf( '<a class="tt-tool-section__more" href="%1$s">%2$s%3$s</a>', esc_url( timetools_core_archive_url() ), esc_html__( 'View all tools', 'timetools-theme' ), timetools_icon( 'arrow_forward' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper.
		}
		echo '</div>';
		timetools_tool_grid( $tools );
		echo '</section>';
		return;
	}

	$related = timetools_core_related_tools( $id );
	if ( $related ) {
		echo '<section class="tt-tool-section" aria-labelledby="tt-related-tools-title">';
		echo '<div class="tt-tool-section__head"><h2 class="tt-tool-section__title tt-no-anchor" id="tt-related-tools-title">' . esc_html__( 'Related tools', 'timetools-theme' ) . '</h2>';
		if ( timetools_core_archive_live() ) {
			printf( '<a class="tt-tool-section__more" href="%1$s">%2$s%3$s</a>', esc_url( timetools_core_archive_url() ), esc_html__( 'All tools', 'timetools-theme' ), timetools_icon( 'arrow_forward' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper.
		}
		echo '</div>';
		timetools_tool_grid( $related );
		echo '</section>';
	}

	$guides = timetools_core_related_guides( $id, 3 );
	if ( $guides ) {
		echo '<section class="tt-related" aria-labelledby="tt-related-guides-title"><h2 class="tt-related__title tt-no-anchor" id="tt-related-guides-title">' . esc_html__( 'Related guides', 'timetools-theme' ) . '</h2><div class="tt-grid">';
		foreach ( $guides as $guide ) {
			timetools_card( $guide, '', 'h3' );
		}
		echo '</div></section>';
	}
}

/**
 * Footer tools list: every tool while there are 1–7; from 8, the Popular tools (up to 8)
 * and an "All tools" link.
 */
function timetools_footer_tools() {
	$nav = timetools_nav_data();
	if ( ! $nav['tools'] ) {
		return;
	}
	if ( 'link' === $nav['stage']['mode'] ) {
		$tools = timetools_core_popular_tools( timetools_core_nav_config()['footer_popular_max'] );
	} else {
		$tools = $nav['tools'];
	}
	echo '<nav aria-label="' . esc_attr__( 'Tools', 'timetools-theme' ) . '">';
	echo '<p class="tt-footer__title">' . esc_html__( 'Tools', 'timetools-theme' ) . '</p>';
	echo '<ul class="tt-footer__list">';
	foreach ( $tools as $tool ) {
		printf(
			'<li><a href="%1$s"%2$s>%3$s</a></li>',
			esc_url( $tool['url'] ),
			$tool['current'] ? ' aria-current="page"' : '',
			esc_html( $tool['title'] )
		);
	}
	if ( 'link' === $nav['stage']['mode'] ) {
		printf(
			'<li><a class="tt-footer__all" href="%1$s"%2$s>%3$s</a></li>',
			esc_url( $nav['archive_url'] ),
			is_post_type_archive( 'timetools_tool' ) ? ' aria-current="page"' : '',
			esc_html__( 'All tools', 'timetools-theme' )
		);
	}
	echo '</ul></nav>';
}

/**
 * Text for the tools page heading and intro (editable in Settings → Reading).
 *
 * @return array{title:string,intro:string}
 */
function timetools_tools_page_text() {
	if ( function_exists( 'timetools_core_archive_text' ) ) {
		return timetools_core_archive_text();
	}
	return array(
		'title' => __( 'Tools', 'timetools-theme' ),
		'intro' => '',
	);
}

<?php
/**
 * Navigation. The main navigation is automatic (it follows the number of published tools,
 * see timetools_primary_nav()). The footer "Site" menu is edited in Appearance → Menus; until
 * one is assigned, a fallback lists the pages that exist (never a missing page).
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns [url, label, is_current] for pages that exist, by path.
 *
 * @param array $items Path => label. Use '' for the homepage.
 * @return array
 */
function timetools_fallback_items( array $items ) {
	$out = array();
	foreach ( $items as $path => $label ) {
		if ( '' === $path ) {
			$out[] = array( home_url( '/' ), $label, is_front_page() || ( function_exists( 'timetools_core_is_front_tool' ) && timetools_core_is_front_tool() ) );
			continue;
		}
		$page = get_page_by_path( $path );
		if ( $page && 'publish' === $page->post_status ) {
			$is_current = is_page( $page->ID ) || ( (int) get_option( 'page_for_posts' ) === (int) $page->ID && is_home() );
			$out[]      = array( get_permalink( $page ), $label, $is_current );
		}
	}
	return $out;
}

/**
 * Prints a fallback list of links.
 *
 * @param array  $items Items from timetools_fallback_items().
 * @param string $list_class List class.
 */
function timetools_print_link_list( array $items, $list_class ) {
	echo '<ul class="' . esc_attr( $list_class ) . '">';
	foreach ( $items as $item ) {
		printf(
			'<li><a href="%1$s"%2$s>%3$s</a></li>',
			esc_url( $item[0] ),
			$item[2] ? ' aria-current="page"' : '',
			esc_html( $item[1] )
		);
	}
	echo '</ul>';
}

/**
 * Tool data for navigation, from the Tools plugin. Without the plugin: no tools.
 *
 * @return array{stage:array,tools:array,groups:array,archive_url:string}
 */
function timetools_nav_data() {
	static $data = null;
	if ( null !== $data ) {
		return $data;
	}
	$data = array(
		'stage'       => array(
			'count'   => 0,
			'mode'    => 'none',
			'search'  => false,
			'archive' => false,
		),
		'tools'       => array(),
		'groups'      => array(),
		'archive_url' => '',
	);
	if ( function_exists( 'timetools_core_nav_stage' ) ) {
		$data['stage']       = timetools_core_nav_stage();
		$data['tools']       = timetools_core_tools();
		$data['groups']      = timetools_core_tool_groups();
		$data['archive_url'] = timetools_core_archive_url();
	}
	return $data;
}

/**
 * Whether the current view is a tool, the tools page or a group hub (for the Tools item).
 *
 * @return bool
 */
function timetools_nav_in_tools() {
	return is_singular( 'timetools_tool' ) || is_post_type_archive( 'timetools_tool' ) || is_tax( 'timetools_tool_group' )
		|| ( function_exists( 'timetools_core_is_front_tool' ) && timetools_core_is_front_tool() );
}

/**
 * Blog and About links for the header, when those pages exist.
 *
 * @return array[] [url, label, is_current]
 */
function timetools_nav_site_items() {
	$items = array();
	$blog  = (int) get_option( 'page_for_posts' );
	if ( $blog && 'publish' === get_post_status( $blog ) ) {
		$items[] = array( get_permalink( $blog ), __( 'Blog', 'timetools-theme' ), is_home() || is_singular( 'post' ) || is_category() || is_tag() );
	}
	return array_merge( $items, timetools_fallback_items( array( 'about-us' => __( 'About', 'timetools-theme' ) ) ) );
}

/**
 * Prints one tool link (icon + name) for menus and the search list.
 *
 * @param array  $tool       Tool from timetools_core_tools().
 * @param string $link_class Link class.
 */
function timetools_print_tool_link( array $tool, $link_class ) {
	printf(
		'<a class="%1$s" href="%2$s"%3$s>%4$s<span>%5$s</span></a>',
		esc_attr( $link_class ),
		esc_url( $tool['url'] ),
		$tool['current'] ? ' aria-current="page"' : '',
		timetools_icon( $tool['icon'] ? $tool['icon'] : 'schedule', 'tt-tool-link__icon' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper.
		esc_html( $tool['title'] )
	);
}

/**
 * Main navigation. Stages by the number of published tools (thresholds: the plugin's
 * timetools_core_nav_config): 1 tool → a direct link; 2–7 → a "Tools" menu button with every
 * tool in the HTML (grouped when there are 2+ groups); 8+ → a "Tools" link to /tools/. 20+
 * adds tool search (a header icon; the first row of the mobile menu). Then Blog and About.
 * Every destination is a real link in the server-rendered HTML.
 */
function timetools_primary_nav() {
	$nav   = timetools_nav_data();
	$stage = $nav['stage'];
	echo '<ul class="tt-nav__list">';
	if ( $stage['search'] ) {
		echo '<li class="tt-nav__item tt-nav__item--search"><button class="tt-nav__search" type="button" data-search-open aria-haspopup="dialog" aria-controls="tt-tool-search">';
		echo timetools_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper.
		echo '<span>' . esc_html__( 'Search tools', 'timetools-theme' ) . '</span></button></li>';
	}
	if ( 'single' === $stage['mode'] ) {
		$tool = $nav['tools'][0];
		printf(
			'<li class="tt-nav__item"><a href="%1$s"%2$s>%3$s</a></li>',
			esc_url( $tool['url'] ),
			$tool['current'] ? ' aria-current="page"' : '',
			esc_html( $tool['title'] )
		);
	} elseif ( 'menu' === $stage['mode'] ) {
		$grouped = count( $nav['groups'] ) > 1;
		echo '<li class="tt-nav__item tt-nav__item--menu' . ( timetools_nav_in_tools() ? ' is-current' : '' ) . '" data-nav-menu>';
		echo '<button class="tt-nav__menu-btn" type="button" aria-expanded="false" aria-controls="tt-tools-menu">';
		echo '<span>' . esc_html__( 'Tools', 'timetools-theme' ) . '</span>';
		echo timetools_icon( 'keyboard_arrow_down', 'tt-nav__chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper.
		echo '</button>';
		echo '<div class="tt-tools-menu' . ( $grouped ? ' tt-tools-menu--grouped' : '' ) . '" id="tt-tools-menu">';
		foreach ( $nav['groups'] as $i => $group ) {
			echo '<div class="tt-tools-menu__group">';
			if ( $grouped ) {
				printf( '<p class="tt-tools-menu__heading" id="tt-tools-menu-g%1$d">%2$s</p>', (int) $i, esc_html( $group['name'] ) );
			}
			echo '<ul class="tt-tools-menu__list"' . ( $grouped ? ' aria-labelledby="tt-tools-menu-g' . (int) $i . '"' : '' ) . '>';
			foreach ( $group['tools'] as $tool ) {
				echo '<li>';
				timetools_print_tool_link( $tool, 'tt-tool-link' );
				echo '</li>';
			}
			echo '</ul></div>';
		}
		echo '</div></li>';
	} elseif ( 'link' === $stage['mode'] ) {
		$current = is_post_type_archive( 'timetools_tool' );
		printf(
			'<li class="tt-nav__item%1$s"><a href="%2$s"%3$s>%4$s</a></li>',
			timetools_nav_in_tools() ? ' is-current' : '',
			esc_url( $nav['archive_url'] ),
			$current ? ' aria-current="page"' : '',
			esc_html__( 'Tools', 'timetools-theme' )
		);
	}
	foreach ( timetools_nav_site_items() as $item ) {
		printf(
			'<li class="tt-nav__item"><a href="%1$s"%2$s>%3$s</a></li>',
			esc_url( $item[0] ),
			$item[2] ? ' aria-current="page"' : '',
			esc_html( $item[1] )
		);
	}
	echo '</ul>';
}

/**
 * Quick tool search (20+ tools): a dialog with every tool link prebuilt in the HTML. Typing
 * filters the list in the browser; nothing is sent anywhere.
 */
function timetools_tool_search_dialog() {
	$nav = timetools_nav_data();
	if ( ! $nav['stage']['search'] ) {
		return;
	}
	?>
	<dialog class="tt-tool-search" id="tt-tool-search" aria-labelledby="tt-tool-search-title">
		<div class="tt-tool-search__panel">
			<div class="tt-tool-search__head">
				<h2 class="tt-tool-search__title screen-reader-text" id="tt-tool-search-title"><?php esc_html_e( 'Search tools', 'timetools-theme' ); ?></h2>
				<label class="tt-tool-search__field">
					<?php echo timetools_icon( 'search', 'tt-tool-search__icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper. ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Tool name', 'timetools-theme' ); ?></span>
					<input class="tt-tool-search__input" type="search" autocomplete="off" spellcheck="false" data-search-input
						placeholder="<?php esc_attr_e( 'Search tools', 'timetools-theme' ); ?>" aria-controls="tt-tool-search-list" aria-describedby="tt-tool-search-count">
				</label>
				<button class="tt-icon-button tt-tool-search__close" type="button" data-search-close aria-label="<?php esc_attr_e( 'Close search', 'timetools-theme' ); ?>">
					<?php echo timetools_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper. ?>
				</button>
			</div>
			<p class="tt-tool-search__count screen-reader-text" id="tt-tool-search-count" aria-live="polite" data-search-count
				data-one="<?php esc_attr_e( '1 tool found', 'timetools-theme' ); ?>"
				<?php /* translators: %d: number of tools. */ ?>
				data-many="<?php esc_attr_e( '%d tools found', 'timetools-theme' ); ?>"></p>
			<ul class="tt-tool-search__list" id="tt-tool-search-list" data-search-list>
				<?php foreach ( $nav['tools'] as $tool ) : ?>
					<li data-search-text="<?php echo esc_attr( strtolower( $tool['title'] . ' ' . ( $tool['group'] ? $tool['group']->name : '' ) ) ); ?>">
						<?php timetools_print_tool_link( $tool, 'tt-tool-link' ); ?>
					</li>
				<?php endforeach; ?>
			</ul>
			<div class="tt-tool-search__empty" data-search-empty hidden>
				<?php echo timetools_icon( 'search_off' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper. ?>
				<p><?php esc_html_e( 'No tool matches that search.', 'timetools-theme' ); ?></p>
				<a class="tt-button tt-button--secondary" href="<?php echo esc_url( $nav['archive_url'] ); ?>"><?php esc_html_e( 'Browse all tools', 'timetools-theme' ); ?></a>
			</div>
		</div>
	</dialog>
	<?php
}

/**
 * Footer menu fallback.
 */
function timetools_footer_menu_fallback() {
	timetools_print_link_list(
		timetools_fallback_items(
			array(
				'about-us'       => __( 'About us', 'timetools-theme' ),
				'contact'        => __( 'Contact', 'timetools-theme' ),
				'privacy-policy' => __( 'Privacy policy', 'timetools-theme' ),
				'terms'          => __( 'Terms of use', 'timetools-theme' ),
			)
		),
		'tt-footer__list'
	);
}

/**
 * Marks the current menu item with aria-current for assistive technology.
 *
 * @param array   $atts Link attributes.
 * @param WP_Post $item Menu item.
 * @return array
 */
function timetools_menu_aria_current( $atts, $item ) {
	if ( ! empty( $item->current ) ) {
		$atts['aria-current'] = 'page';
	}
	return $atts;
}
add_filter( 'nav_menu_link_attributes', 'timetools_menu_aria_current', 10, 2 );

/**
 * Footer "Guides" list: the guide page, every published guide post (newest first, up to 8;
 * the title before any colon, so links stay short) and the Blog.
 *
 * @return array Items as from timetools_fallback_items().
 */
function timetools_footer_guide_items() {
	$items = timetools_fallback_items( array( 'what-is-a-timesheet' => __( 'What Is a Timesheet?', 'timetools-theme' ) ) );
	$posts = get_posts(
		array(
			'post_type'        => 'post',
			'post_status'      => 'publish',
			'posts_per_page'   => 8,
			'has_password'     => false,
			'no_found_rows'    => true,
			'suppress_filters' => false,
		)
	);
	foreach ( $posts as $guide ) {
		$title   = get_the_title( $guide );
		$short   = trim( strtok( $title, ':' ) );
		$items[] = array( get_permalink( $guide ), '' !== $short ? $short : $title, is_single( $guide->ID ) );
	}
	return array_merge( $items, timetools_fallback_items( array( 'blog' => __( 'All guides (Blog)', 'timetools-theme' ) ) ) );
}


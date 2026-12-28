<?php
/**
 * Tool listing: groups, per-tool listing fields, the navigation stages, flat tool URLs, the
 * /tools/ page and group hub pages, and their SEO (robots, sitemap, breadcrumbs, schema).
 *
 * "Tools" means published entries of the `timetools_tool` post type. Every threshold lives in
 * timetools_core_nav_config(). The theme only reads the data from the functions in this file
 * (timetools_core_tools(), timetools_core_nav_stage(), ...) and prints it.
 *
 * URLs (permanent):
 * - a tool:       /tool-slug/        (flat; groups never appear in tool URLs)
 * - all tools:    /tools/            (live at `archive_min` tools; otherwise 404 to visitors)
 * - a group hub:  /tools/group-slug/ (live at `hub_min` tools in the group; otherwise 404)
 * Old /tools/tool-slug/ addresses redirect (301) to the flat URL.
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Navigation thresholds and limits, all in one place.
 *
 * @return array{dropdown_min:int,archive_min:int,archive_search_min:int,header_search_min:int,hub_min:int,footer_popular_max:int,home_popular_max:int,related_max:int,archive_no_pagination_max:int}
 */
function timetools_core_nav_config() {
	$defaults = array(
		'dropdown_min'              => 2,  // 2+ tools: "Tools" menu button with a dropdown.
		'archive_min'               => 8,  // 8+ tools: /tools/ goes live; "Tools" becomes a link to it.
		'archive_search_min'        => 12, // 12+ tools: search box on /tools/.
		'header_search_min'         => 20, // 20+ tools: search icon in the header (quick tool search).
		'hub_min'                   => 8,  // A group hub /tools/<group>/ goes live with 8+ tools in it.
		'footer_popular_max'        => 8,  // Footer lists all tools below archive_min, else up to 8 Popular.
		'home_popular_max'          => 8,  // Homepage "Popular tools" section.
		'related_max'               => 6,  // "Related tools" on each tool page.
		'archive_no_pagination_max' => 60, // /tools/ shows every card up to this many tools.
	);
	/**
	 * Filters the navigation thresholds.
	 *
	 * @param array $config Thresholds; see the defaults above.
	 */
	$config = (array) apply_filters( 'timetools_core_nav_config', $defaults );
	return array_map( 'absint', wp_parse_args( $config, $defaults ) );
}

/**
 * Material Symbols a tool can use as its icon (self-hosted in the theme's icon set).
 *
 * @return string[]
 */
function timetools_core_tool_icon_choices() {
	return array(
		'schedule',
		'punch_clock',
		'timer',
		'avg_time',
		'more_time',
		'history',
		'update',
		'alarm',
		'hourglass_top',
		'timelapse',
		'pace',
		'avg_pace',
		'calendar_month',
		'calendar_clock',
		'date_range',
		'event',
		'today',
		'edit_calendar',
		'pending_actions',
		'work',
		'work_history',
		'payments',
		'calculate',
		'functions',
		'percent',
		'table_view',
		'description',
		'receipt_long',
		'print',
		'swap_horiz',
		'sync_alt',
		'bedtime',
	);
}

/**
 * Registers the Tool Group taxonomy and the per-tool listing fields.
 */
function timetools_core_register_tool_listing() {
	register_taxonomy(
		'timetools_tool_group',
		'timetools_tool',
		array(
			'labels'            => array(
				'name'          => __( 'Tool Groups', 'timetools-core' ),
				'singular_name' => __( 'Tool Group', 'timetools-core' ),
				'all_items'     => __( 'All groups', 'timetools-core' ),
				'edit_item'     => __( 'Edit group', 'timetools-core' ),
				'add_new_item'  => __( 'Add new group', 'timetools-core' ),
				'menu_name'     => __( 'Groups', 'timetools-core' ),
			),
			'description'       => __( 'The group a tool is listed under. The description is the intro of the group\'s hub page.', 'timetools-core' ),
			'public'            => true,
			'hierarchical'      => false,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'meta_box_cb'       => false, // One primary group: chosen in the "Tool listing" box.
			'rewrite'           => array(
				'slug'       => 'tools',
				'with_front' => false,
			),
		)
	);

	// Internal functions such as intval() reject the extra arguments sanitize_meta() passes.
	$to_int = static function ( $value ) {
		return (int) $value;
	};

	register_term_meta(
		'timetools_tool_group',
		'timetools_order',
		array(
			'type'              => 'integer',
			'single'            => true,
			'default'           => 0,
			'sanitize_callback' => $to_int,
			'show_in_rest'      => true,
		)
	);

	$auth = static function () {
		return current_user_can( 'edit_pages' );
	};
	$meta = array(
		'_timetools_sort'      => array( 'integer', $to_int, 0 ),
		'_timetools_popular'   => array( 'boolean', 'rest_sanitize_boolean', false ),
		'_timetools_card_desc' => array( 'string', 'sanitize_text_field', '' ),
		'_timetools_icon'      => array( 'string', 'timetools_core_sanitize_tool_icon', '' ),
	);
	foreach ( $meta as $key => $def ) {
		register_post_meta(
			'timetools_tool',
			$key,
			array(
				'type'              => $def[0],
				'single'            => true,
				'default'           => $def[2],
				'sanitize_callback' => $def[1],
				'auth_callback'     => $auth,
				'show_in_rest'      => true,
			)
		);
	}

	// /tools/ is the tools archive; the post type itself has no URL base (flat tool URLs).
	add_rewrite_rule( '^tools/?$', 'index.php?post_type=timetools_tool', 'top' );
}
add_action( 'init', 'timetools_core_register_tool_listing', 5 );

/**
 * Keeps only an allowed icon name.
 *
 * @param mixed $value Icon name.
 * @return string
 */
function timetools_core_sanitize_tool_icon( $value ) {
	$value = sanitize_key( (string) $value );
	return in_array( $value, timetools_core_tool_icon_choices(), true ) ? $value : '';
}

// Data for the theme.

/**
 * Sort key for a group: its order field, then its name.
 *
 * @param WP_Term|null $term Group.
 * @return array
 */
function timetools_core_group_sort_key( $term ) {
	if ( ! $term ) {
		return array( PHP_INT_MAX, '' );
	}
	return array( (int) get_term_meta( $term->term_id, 'timetools_order', true ), strtolower( $term->name ) );
}

/**
 * Every published tool, in listing order (group order, then the tool's sort order, then title).
 *
 * Each item: id, title, url, description, icon, popular, sort, group (WP_Term|null), current.
 * Cached for the request; editors' changes show up on the next page load.
 *
 * @return array[]
 */
function timetools_core_tools() {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}
	$cache = array();
	if ( ! post_type_exists( 'timetools_tool' ) ) {
		return $cache;
	}
	$posts   = get_posts(
		array(
			'post_type'        => 'timetools_tool',
			'post_status'      => 'publish',
			'posts_per_page'   => 1000, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- every published tool, cached per request.
			'has_password'     => false,
			'no_found_rows'    => true,
			'suppress_filters' => false,
			'orderby'          => 'title',
			'order'            => 'ASC',
		)
	);
	$current = is_singular( 'timetools_tool' ) ? get_queried_object_id() : 0;
	foreach ( $posts as $post ) {
		$terms   = get_the_terms( $post, 'timetools_tool_group' );
		$group   = ( $terms && ! is_wp_error( $terms ) ) ? reset( $terms ) : null;
		$desc    = (string) get_post_meta( $post->ID, '_timetools_card_desc', true );
		$cache[] = array(
			'id'          => (int) $post->ID,
			'title'       => get_the_title( $post ),
			'url'         => get_permalink( $post ),
			'description' => '' !== $desc ? $desc : wp_strip_all_tags( get_the_excerpt( $post ) ),
			'icon'        => (string) get_post_meta( $post->ID, '_timetools_icon', true ),
			'popular'     => (bool) get_post_meta( $post->ID, '_timetools_popular', true ),
			'sort'        => (int) get_post_meta( $post->ID, '_timetools_sort', true ),
			'group'       => $group,
			'current'     => (int) $post->ID === $current,
		);
	}
	usort(
		$cache,
		static function ( $a, $b ) {
			return array_merge( timetools_core_group_sort_key( $a['group'] ), array( $a['sort'], strtolower( $a['title'] ) ) )
				<=> array_merge( timetools_core_group_sort_key( $b['group'] ), array( $b['sort'], strtolower( $b['title'] ) ) );
		}
	);
	return $cache;
}

/**
 * Number of published tools.
 *
 * @return int
 */
function timetools_core_tool_count() {
	return count( timetools_core_tools() );
}

/**
 * Tools grouped for listings: each item has term (WP_Term|null), slug, name, tools[], live.
 * Tools without a group come last under "Other tools".
 *
 * @return array[]
 */
function timetools_core_tool_groups() {
	$groups = array();
	foreach ( timetools_core_tools() as $tool ) {
		$key = $tool['group'] ? 'g' . $tool['group']->term_id : 'none';
		if ( ! isset( $groups[ $key ] ) ) {
			$groups[ $key ] = array(
				'term'  => $tool['group'],
				'slug'  => $tool['group'] ? $tool['group']->slug : 'other-tools',
				'name'  => $tool['group'] ? $tool['group']->name : __( 'Other tools', 'timetools-core' ),
				'tools' => array(),
			);
		}
		$groups[ $key ]['tools'][] = $tool;
	}
	foreach ( $groups as $key => $group ) {
		$groups[ $key ]['live'] = $group['term'] && timetools_core_hub_live( $group['term'] );
	}
	return array_values( $groups );
}

/**
 * The header/menu stage for the current number of tools.
 *
 * @return array{count:int,mode:string,search:bool,archive:bool} mode: none | single | menu | link.
 */
function timetools_core_nav_stage() {
	$config = timetools_core_nav_config();
	$count  = timetools_core_tool_count();
	if ( 0 === $count ) {
		$mode = 'none';
	} elseif ( $count < $config['dropdown_min'] ) {
		$mode = 'single';
	} elseif ( $count < $config['archive_min'] ) {
		$mode = 'menu';
	} else {
		$mode = 'link';
	}
	return array(
		'count'   => $count,
		'mode'    => $mode,
		'search'  => $count >= $config['header_search_min'],
		'archive' => timetools_core_archive_live(),
	);
}

/**
 * Whether /tools/ is live (enough tools).
 *
 * @return bool
 */
function timetools_core_archive_live() {
	return timetools_core_tool_count() >= timetools_core_nav_config()['archive_min'];
}

/**
 * Number of published tools in a group.
 *
 * @param WP_Term $term Group.
 * @return int
 */
function timetools_core_group_tool_count( $term ) {
	$n = 0;
	foreach ( timetools_core_tools() as $tool ) {
		if ( $tool['group'] && (int) $tool['group']->term_id === (int) $term->term_id ) {
			++$n;
		}
	}
	return $n;
}

/**
 * Whether a group's hub page is live (enough tools in the group).
 *
 * @param WP_Term|int|string $term Group term, ID or slug.
 * @return bool
 */
function timetools_core_hub_live( $term ) {
	if ( ! $term instanceof WP_Term ) {
		$term = get_term_by( is_numeric( $term ) ? 'id' : 'slug', $term, 'timetools_tool_group' );
	}
	return $term instanceof WP_Term && timetools_core_group_tool_count( $term ) >= timetools_core_nav_config()['hub_min'];
}

/**
 * URL of the tools page.
 *
 * @return string
 */
function timetools_core_archive_url() {
	return home_url( user_trailingslashit( 'tools' ) );
}

/**
 * Popular tools (flagged "Popular"), in listing order.
 *
 * @param int $max     Maximum number.
 * @param int $exclude Tool ID to leave out (e.g. the current page).
 * @return array[]
 */
function timetools_core_popular_tools( $max, $exclude = 0 ) {
	$out = array();
	foreach ( timetools_core_tools() as $tool ) {
		if ( $tool['popular'] && $tool['id'] !== (int) $exclude ) {
			$out[] = $tool;
		}
	}
	return array_slice( $out, 0, max( 0, (int) $max ) );
}

/**
 * Related tools for a tool entry: the same group first, then other popular tools, then the rest.
 *
 * @param int|WP_Post $post Tool entry.
 * @return array[]
 */
function timetools_core_related_tools( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return array();
	}
	$terms  = get_the_terms( $post, 'timetools_tool_group' );
	$gid    = ( $terms && ! is_wp_error( $terms ) ) ? (int) reset( $terms )->term_id : 0;
	$ranked = array();
	foreach ( timetools_core_tools() as $i => $tool ) {
		if ( $tool['id'] === (int) $post->ID ) {
			continue;
		}
		$same     = $gid && $tool['group'] && (int) $tool['group']->term_id === $gid;
		$ranked[] = array( array( $same ? 0 : 1, $tool['popular'] ? 0 : 1, $i ), $tool );
	}
	usort(
		$ranked,
		static function ( $a, $b ) {
			return $a[0] <=> $b[0];
		}
	);
	return array_slice( array_column( $ranked, 1 ), 0, timetools_core_nav_config()['related_max'] );
}

/**
 * Posts that link to a tool (its guides), newest first.
 *
 * @param int|WP_Post $post Tool entry.
 * @param int         $max  Maximum number.
 * @return WP_Post[]
 */
function timetools_core_related_guides( $post, $max = 3 ) {
	$post = get_post( $post );
	if ( ! $post || 'publish' !== $post->post_status ) {
		return array();
	}
	$url     = get_permalink( $post );
	$path    = (string) wp_parse_url( $url, PHP_URL_PATH );
	$needles = array( 'href="' . $url . '"', 'href="' . ( '' !== $path ? $path : '/' ) . '"' );
	$found   = array();
	foreach ( get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 50,
			'no_found_rows'  => true,
		)
	) as $candidate ) {
		foreach ( $needles as $needle ) {
			if ( false !== strpos( $candidate->post_content, $needle ) ) {
				$found[] = $candidate;
				break;
			}
		}
		if ( count( $found ) >= $max ) {
			break;
		}
	}
	return $found;
}

// Flat tool URLs.

/**
 * A published tool's permalink is /tool-slug/. Drafts keep WordPress's preview links.
 *
 * @param string  $link Permalink.
 * @param WP_Post $post Post.
 * @return string
 */
function timetools_core_flat_tool_link( $link, $post ) {
	if ( $post instanceof WP_Post && 'timetools_tool' === $post->post_type && 'publish' === $post->post_status && get_option( 'permalink_structure' ) ) {
		return home_url( user_trailingslashit( $post->post_name ) );
	}
	return $link;
}
add_filter( 'post_type_link', 'timetools_core_flat_tool_link', 5, 2 );

/**
 * The tools archive link is /tools/.
 *
 * @param string $link      Archive link.
 * @param string $post_type Post type.
 * @return string
 */
function timetools_core_archive_link( $link, $post_type ) {
	return ( 'timetools_tool' === $post_type && get_option( 'permalink_structure' ) ) ? timetools_core_archive_url() : $link;
}
add_filter( 'post_type_archive_link', 'timetools_core_archive_link', 10, 2 );

/**
 * Resolves /tool-slug/ to the tool entry. WordPress first tries a page with that path and
 * then a post with that name; when neither exists but a tool does, the request becomes the
 * tool. Slugs are unique across posts, pages and tools (see below), so nothing is shadowed.
 *
 * @param array $vars Query vars.
 * @return array
 */
function timetools_core_route_flat_tool( $vars ) {
	if ( is_admin() || empty( $vars['name'] ) || ! empty( $vars['post_type'] ) ) {
		return $vars;
	}
	$extra = array_diff( array_keys( $vars ), array( 'name', 'page' ) );
	if ( $extra ) {
		return $vars;
	}
	$name = sanitize_title( $vars['name'] );
	if ( get_page_by_path( $name, OBJECT, 'post' ) ) {
		return $vars;
	}
	$tool = get_page_by_path( $name, OBJECT, 'timetools_tool' );
	if ( $tool && 'publish' === $tool->post_status ) {
		$vars['post_type'] = 'timetools_tool';
		$vars['name']      = $name;
	}
	return $vars;
}
add_filter( 'request', 'timetools_core_route_flat_tool' );

/**
 * Keeps slugs unique across posts, top-level pages and tools, which all share /slug/ URLs.
 *
 * @param string $slug          Unique slug from WordPress.
 * @param int    $post_id       Post ID.
 * @param string $post_status   Status.
 * @param string $post_type     Post type.
 * @param int    $post_parent   Parent ID.
 * @return string
 */
function timetools_core_unique_flat_slug( $slug, $post_id, $post_status, $post_type, $post_parent ) {
	$shared = array( 'post', 'page', 'timetools_tool' );
	if ( '' === $slug || ! in_array( $post_type, $shared, true ) || ( 'page' === $post_type && $post_parent ) ) {
		return $slug;
	}
	global $wpdb;
	$others = array_values( array_diff( $shared, array( $post_type ) ) );
	$base   = $slug;
	$n      = 2;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Slug check while saving, like core's own.
	while ( $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE post_name = %s AND post_type IN (%s, %s) AND ID != %d AND post_status NOT IN ('trash','auto-draft') AND post_parent = 0 LIMIT 1", $slug, $others[0], $others[1], (int) $post_id ) ) ) {
		$slug = $base . '-' . $n;
		++$n;
	}
	return $slug;
}
add_filter( 'wp_unique_post_slug', 'timetools_core_unique_flat_slug', 10, 5 );

/**
 * Old /tools/tool-slug/ addresses (before tool URLs became flat) redirect to the tool.
 */
function timetools_core_redirect_old_tool_urls() {
	// ?timetools_tool=slug (plain query form) → the flat URL, so one URL per tool.
	if ( is_singular( 'timetools_tool' ) && isset( $_GET['timetools_tool'] ) && ! is_preview() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only redirect.
		$target = get_permalink( get_queried_object_id() );
		if ( $target ) {
			wp_safe_redirect( $target, 301 );
			exit;
		}
	}
	if ( ! is_404() ) {
		return;
	}
	$req  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
	$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	$path = trim( substr( $req, strlen( rtrim( $home, '/' ) ) ), '/' );
	if ( ! preg_match( '#^tools/([a-z0-9-]+)$#', $path, $m ) ) {
		return;
	}
	$tool = get_page_by_path( $m[1], OBJECT, 'timetools_tool' );
	if ( $tool && 'publish' === $tool->post_status ) {
		wp_safe_redirect( get_permalink( $tool ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'timetools_core_redirect_old_tool_urls', 0 );

// /tools/ and group hubs: live only above their thresholds.

/**
 * Whether the current request is the tools page or a hub that is below its threshold.
 *
 * @return bool
 */
function timetools_core_listing_not_live() {
	if ( is_post_type_archive( 'timetools_tool' ) ) {
		return ! timetools_core_archive_live();
	}
	if ( is_tax( 'timetools_tool_group' ) ) {
		return ! timetools_core_hub_live( get_queried_object() );
	}
	return false;
}

/**
 * Below the threshold, the tools page and hubs are not published: visitors get a 404.
 * Editors may preview them (marked noindex).
 */
function timetools_core_gate_listings() {
	if ( ! timetools_core_listing_not_live() || current_user_can( 'edit_pages' ) ) {
		return;
	}
	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();
}
add_action( 'template_redirect', 'timetools_core_gate_listings', 1 );

/**
 * Listings show every card: no pagination (up to archive_no_pagination_max tools).
 *
 * @param WP_Query $query Query.
 */
function timetools_core_listing_query( $query ) {
	if ( ! is_admin() && $query->is_main_query() && ( $query->is_post_type_archive( 'timetools_tool' ) || $query->is_tax( 'timetools_tool_group' ) ) ) {
		$query->set( 'posts_per_page', max( 1, timetools_core_nav_config()['archive_no_pagination_max'] ) );
		$query->set( 'no_found_rows', true );
	}
}
add_action( 'pre_get_posts', 'timetools_core_listing_query' );

/**
 * Rank Math robots: a listing previewed below its threshold is noindex.
 *
 * @param array $robots Robots directives.
 * @return array
 */
function timetools_core_listing_robots( $robots ) {
	// A listing below its threshold (404 to visitors, previewable by editors) and any 404.
	if ( is_404() || timetools_core_listing_not_live() ) {
		$robots['index']  = 'noindex';
		$robots['follow'] = 'follow';
	}
	return $robots;
}
add_filter( 'rank_math/frontend/robots', 'timetools_core_listing_robots' );

/**
 * Without Rank Math, the same noindex through WordPress's robots meta.
 *
 * @param array $robots Directives.
 * @return array
 */
function timetools_core_listing_wp_robots( $robots ) {
	if ( ! defined( 'RANK_MATH_VERSION' ) && timetools_core_listing_not_live() ) {
		$robots['noindex'] = true;
	}
	return $robots;
}
add_filter( 'wp_robots', 'timetools_core_listing_wp_robots' );

/**
 * Rank Math sitemap: the tools page link only when live.
 *
 * @param string|false $link      Archive link.
 * @param string       $post_type Post type.
 * @return string|false
 */
function timetools_core_sitemap_archive_link( $link, $post_type ) {
	if ( 'timetools_tool' === $post_type ) {
		return timetools_core_archive_live() ? timetools_core_archive_url() : false;
	}
	return $link;
}
add_filter( 'rank_math/sitemap/post_type_archive_link', 'timetools_core_sitemap_archive_link', 10, 2 );

/**
 * Rank Math sitemap: groups appear only when at least one hub is live; then only live hubs.
 *
 * @param bool   $exclude  Whether to exclude.
 * @param string $taxonomy Taxonomy.
 * @return bool
 */
function timetools_core_sitemap_exclude_groups( $exclude, $taxonomy ) {
	if ( 'timetools_tool_group' !== $taxonomy ) {
		return $exclude;
	}
	foreach ( timetools_core_tool_groups() as $group ) {
		if ( $group['live'] ) {
			return false;
		}
	}
	return true;
}
add_filter( 'rank_math/sitemap/exclude_taxonomy', 'timetools_core_sitemap_exclude_groups', 10, 2 );

/**
 * Rank Math sitemap: leaves out hubs below the threshold.
 *
 * @param array|false $url    Entry.
 * @param string      $type   Entry type.
 * @param object      $entry  Term, or post row (Rank Math passes a plain object, not WP_Post).
 * @return array|false
 */
function timetools_core_sitemap_entry( $url, $type, $entry ) {
	if ( 'term' === $type && $entry instanceof WP_Term && 'timetools_tool_group' === $entry->taxonomy && ! timetools_core_hub_live( $entry ) ) {
		return false;
	}
	// The homepage tool's permalink is the home URL, which the page sitemap already lists.
	if ( 'post' === $type && is_object( $entry ) && isset( $entry->ID ) && (int) get_option( 'timetools_front_tool', 0 ) === (int) $entry->ID ) {
		return false;
	}
	return $url;
}
add_filter( 'rank_math/sitemap/entry', 'timetools_core_sitemap_entry', 10, 3 );

/**
 * Rank Math defaults for tool entries, the tools page and group pages, set once. Rank Math
 * sets its per-type switches when it is set up; tool entries and groups may come later.
 * Sets: tool entries and groups in the sitemap (groups appear only while a group page is
 * live, see timetools_core_sitemap_exclude_groups), the tools page title and description,
 * and the group page title and description. The owner can change all of them afterwards
 * in Rank Math (Titles & Meta, Sitemap Settings); this never runs again.
 */
function timetools_core_enable_tool_sitemap() {
	if ( get_option( 'timetools_core_tool_sitemap_set' ) ) {
		timetools_core_update_archive_seo();
		return;
	}
	$sitemap = get_option( 'rank-math-options-sitemap' );
	$titles  = get_option( 'rank-math-options-titles' );
	if ( ! is_array( $sitemap ) || ! is_array( $titles ) ) {
		return; // Rank Math not set up yet; try again on a later upgrade or install.
	}
	$sitemap['pt_timetools_tool_sitemap']            = 'on';
	$sitemap['tax_timetools_tool_group_sitemap']     = 'on';
	$titles['pt_timetools_tool_archive_title']       = timetools_core_archive_seo()['title'];
	$titles['pt_timetools_tool_archive_description'] = timetools_core_archive_seo()['description'];
	$titles['tax_timetools_tool_group_title']        = '%term% %sep% %sitename%';
	$titles['tax_timetools_tool_group_description']  = '%term_description%';
	update_option( 'rank-math-options-sitemap', $sitemap );
	update_option( 'rank-math-options-titles', $titles );
	update_option( 'timetools_core_tool_sitemap_set', 3, false );
}

/**
 * SEO title and description of the /tools/ page (Rank Math Titles & Meta). The heading stays
 * short; the title and description give search results a full, specific line.
 *
 * @return array{title:string,description:string}
 */
function timetools_core_archive_seo() {
	return array(
		'title'       => __( 'Free Time and Hours Calculators and Tools', 'timetools-core' ) . ' %sep% %sitename%',
		'description' => __( 'Free time and hours calculators, converters and printable templates for time cards, shifts, overtime and take-home pay. Everything runs in your browser.', 'timetools-core' ),
	);
}

/**
 * Once: sites set up before the /tools/ page had its own SEO title used the heading and the
 * long intro. Replace them only if they are still those defaults (an owner's edit is kept).
 */
function timetools_core_update_archive_seo() {
	if ( (int) get_option( 'timetools_core_tool_sitemap_set' ) >= 3 ) {
		return;
	}
	$titles = get_option( 'rank-math-options-titles' );
	if ( ! is_array( $titles ) ) {
		return;
	}
	$old = timetools_core_archive_text();
	if ( isset( $titles['pt_timetools_tool_archive_title'] ) && $old['title'] . ' %sep% %sitename%' === $titles['pt_timetools_tool_archive_title'] ) {
		$titles['pt_timetools_tool_archive_title'] = timetools_core_archive_seo()['title'];
	}
	if ( isset( $titles['pt_timetools_tool_archive_description'] ) && $old['intro'] === $titles['pt_timetools_tool_archive_description'] ) {
		$titles['pt_timetools_tool_archive_description'] = timetools_core_archive_seo()['description'];
	}
	update_option( 'rank-math-options-titles', $titles );
	update_option( 'timetools_core_tool_sitemap_set', 3, false );
}

// Breadcrumbs and schema (Rank Math).

/**
 * Breadcrumb trail by stage:
 * - tool: Home > Tool (below archive_min), Home > Tools > Tool (from archive_min),
 *   Home > Tools > Group > Tool once the group's hub is live;
 * - /tools/: Home > Tools; a hub: Home > Tools > Group.
 *
 * @param array $crumbs [label, url] pairs from Rank Math (Home first).
 * @return array
 */
function timetools_core_breadcrumbs( $crumbs ) {
	if ( ! is_array( $crumbs ) || ! $crumbs ) {
		return $crumbs;
	}
	$home  = $crumbs[0];
	$tools = array( __( 'Tools', 'timetools-core' ), timetools_core_archive_url() );
	if ( is_singular( 'timetools_tool' ) ) {
		$post  = get_queried_object();
		$trail = array( $home );
		if ( timetools_core_archive_live() ) {
			$trail[] = $tools;
			$terms   = get_the_terms( $post, 'timetools_tool_group' );
			$group   = ( $terms && ! is_wp_error( $terms ) ) ? reset( $terms ) : null;
			if ( $group && timetools_core_hub_live( $group ) ) {
				$trail[] = array( $group->name, get_term_link( $group ) );
			}
		}
		$trail[] = array( get_the_title( $post ), get_permalink( $post ) );
		return $trail;
	}
	if ( is_post_type_archive( 'timetools_tool' ) ) {
		return array( $home, $tools );
	}
	if ( is_tax( 'timetools_tool_group' ) ) {
		$term = get_queried_object();
		return array( $home, $tools, array( $term->name, get_term_link( $term ) ) );
	}
	return $crumbs;
}
add_filter( 'rank_math/frontend/breadcrumb/items', 'timetools_core_breadcrumbs', 20 );

/**
 * Tool pages: the Software Application schema is output as WebApplication (a subtype that
 * says "runs in a browser"). The entry stays editable in Rank Math's Schema tab.
 * Listing pages: exactly one ItemList of their tools, added only if none is present.
 *
 * @param array $data JSON-LD entities.
 * @return array
 */
function timetools_core_listing_schema( $data ) {
	if ( ! is_array( $data ) ) {
		return $data;
	}
	if ( is_singular( 'timetools_tool' ) ) {
		foreach ( $data as $k => $entity ) {
			if ( is_array( $entity ) && isset( $entity['@type'] ) && 'SoftwareApplication' === $entity['@type'] ) {
				$data[ $k ]['@type'] = 'WebApplication';
			}
		}
		return $data;
	}
	if ( ( is_post_type_archive( 'timetools_tool' ) || is_tax( 'timetools_tool_group' ) ) && ! timetools_core_listing_not_live() ) {
		foreach ( $data as $entity ) {
			if ( is_array( $entity ) && isset( $entity['@type'] ) && 'ItemList' === $entity['@type'] ) {
				return $data;
			}
		}
		$data['timetools_itemlist'] = timetools_core_itemlist();
	}
	return $data;
}
add_filter( 'rank_math/json_ld', 'timetools_core_listing_schema', 98 );

/**
 * The tools shown on the current listing page.
 *
 * @return array[]
 */
function timetools_core_listing_tools() {
	$tools = timetools_core_tools();
	if ( is_tax( 'timetools_tool_group' ) ) {
		$term  = get_queried_object();
		$tools = array_values(
			array_filter(
				$tools,
				static function ( $tool ) use ( $term ) {
					return $tool['group'] && (int) $tool['group']->term_id === (int) $term->term_id;
				}
			)
		);
	}
	return $tools;
}

/**
 * ItemList entity for the current listing page.
 *
 * @return array
 */
function timetools_core_itemlist() {
	$items = array();
	foreach ( timetools_core_listing_tools() as $i => $tool ) {
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => $i + 1,
			'url'      => $tool['url'],
			'name'     => $tool['title'],
		);
	}
	return array(
		'@type'           => 'ItemList',
		'@id'             => ( is_tax() ? get_term_link( get_queried_object() ) : timetools_core_archive_url() ) . '#tools',
		'name'            => is_tax() ? single_term_title( '', false ) : __( 'Tools', 'timetools-core' ),
		'numberOfItems'   => count( $items ),
		'itemListElement' => $items,
	);
}

/**
 * Without Rank Math, print the listing's ItemList on its own.
 */
function timetools_core_itemlist_fallback() {
	if ( defined( 'RANK_MATH_VERSION' ) || ! ( is_post_type_archive( 'timetools_tool' ) || is_tax( 'timetools_tool_group' ) ) || timetools_core_listing_not_live() ) {
		return;
	}
	$data = array_merge( array( '@context' => 'https://schema.org' ), timetools_core_itemlist() );
	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES ) . "</script>\n";
}
add_action( 'wp_head', 'timetools_core_itemlist_fallback', 30 );

/**
 * Tools page heading and intro (Settings → Reading). Plain words: what the tools do and for whom.
 *
 * @return array{title:string,intro:string}
 */
function timetools_core_archive_text() {
	$title = trim( (string) get_option( 'timetools_tools_title', '' ) );
	$intro = trim( (string) get_option( 'timetools_tools_intro', '' ) );
	return array(
		'title' => '' !== $title ? $title : __( 'Time and Hours Tools', 'timetools-core' ),
		'intro' => '' !== $intro ? $intro : __( 'Free calculators, converters and printable templates for work hours, time cards, shifts and pay time. Made for US hourly workers, freelancers and small employers. Everything runs in your browser.', 'timetools-core' ),
	);
}

/**
 * [timetools_tool_list]: every published tool as a linked list with its short description,
 * so pages such as About never state a tool count that goes out of date.
 *
 * @return string
 */
function timetools_core_tool_list_shortcode() {
	$tools = timetools_core_tools();
	if ( ! $tools ) {
		return '';
	}
	$items = '';
	foreach ( $tools as $tool ) {
		$items .= sprintf(
			'<li><a href="%1$s">%2$s</a>%3$s</li>',
			esc_url( $tool['url'] ),
			esc_html( $tool['title'] ),
			'' !== $tool['description'] ? ': ' . esc_html( $tool['description'] ) : ''
		);
	}
	return '<ul class="tt-tool-list">' . $items . '</ul>';
}
add_shortcode( 'timetools_tool_list', 'timetools_core_tool_list_shortcode' );

/**
 * [timetools_authors]: the people who write the published guides and tool pages, with the
 * name and biography set in their WordPress profile (Users → Profile). Nothing is made up:
 * a user with no biography is shown by name only. No links (author archives are noindex).
 *
 * @return string
 */
function timetools_core_authors_shortcode() {
	$ids     = get_posts(
		array(
			'post_type'        => array( 'post', 'timetools_tool' ),
			'post_status'      => 'publish',
			'posts_per_page'   => 200,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => false,
		)
	);
	$authors = array();
	foreach ( $ids as $id ) {
		$author = (int) get_post_field( 'post_author', $id );
		if ( $author ) {
			$authors[ $author ] = ( $authors[ $author ] ?? 0 ) + 1;
		}
	}
	arsort( $authors );
	$out = '';
	foreach ( array_keys( $authors ) as $author ) {
		$name = get_the_author_meta( 'display_name', $author );
		if ( '' === trim( (string) $name ) ) {
			continue;
		}
		$bio  = trim( (string) get_the_author_meta( 'description', $author ) );
		$out .= '<p class="tt-author-card"><strong>' . esc_html( $name ) . '</strong>' . ( '' !== $bio ? ' — ' . esc_html( $bio ) : '' ) . '</p>';
	}
	return $out;
}
add_shortcode( 'timetools_authors', 'timetools_core_authors_shortcode' );

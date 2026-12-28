<?php
/**
 * Template helpers: icons, breadcrumbs, byline, cards, monetisation placeholders, related
 * posts. Each prints one shared component (docs/components.md).
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns an inline Material Symbols (Outlined) SVG icon. Decorative by default
 * (aria-hidden); pass a label for a meaningful standalone icon.
 *
 * @param string $name  Icon name from inc/icons.php.
 * @param string $extra_class Extra classes.
 * @param string $label Accessible label (empty = decorative).
 * @return string
 */
function timetools_icon( $name, $extra_class = '', $label = '' ) {
	static $icons = null;
	if ( null === $icons ) {
		$icons = require TIMETOOLS_THEME_DIR . '/inc/icons.php';
	}
	if ( ! isset( $icons[ $name ] ) ) {
		return '';
	}
	$a11y = $label ? 'role="img" aria-label="' . esc_attr( $label ) . '"' : 'aria-hidden="true" focusable="false"';
	return sprintf(
		'<svg class="tt-icon %1$s" viewBox="0 -960 960 960" width="20" height="20" %2$s><path d="%3$s"/></svg>',
		esc_attr( trim( $extra_class ) ),
		$a11y,
		esc_attr( $icons[ $name ] )
	);
}

/**
 * Prints the breadcrumb trail (Rank Math breadcrumbs, which also output the matching
 * BreadcrumbList schema). Never on the homepage.
 */
function timetools_breadcrumbs() {
	if ( is_front_page() || ( function_exists( 'timetools_core_is_front_tool' ) && timetools_core_is_front_tool() ) ) {
		return;
	}
	if ( function_exists( 'rank_math_get_breadcrumbs' ) ) {
		$crumbs = rank_math_get_breadcrumbs();
		if ( $crumbs ) {
			echo '<nav class="tt-breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'timetools-theme' ) . '">' . wp_kses_post( $crumbs ) . '</nav>';
		}
		return;
	}
	// Fallback without Rank Math: Home › current title (no schema).
	printf(
		'<nav class="tt-breadcrumb" aria-label="%1$s"><p><a href="%2$s">%3$s</a><span class="separator"> › </span><span class="last">%4$s</span></p></nav>',
		esc_attr__( 'Breadcrumb', 'timetools-theme' ),
		esc_url( home_url( '/' ) ),
		esc_html__( 'Home', 'timetools-theme' ),
		esc_html( wp_strip_all_tags( wp_get_document_title() ) )
	);
}

/**
 * Prints the byline: author, published date (posts) and "Last updated Month Year".
 * Dates are the real post dates; nothing is faked or auto-refreshed.
 *
 * @param bool $show_published Whether to show the published date (posts).
 */
function timetools_byline( $show_published = false ) {
	$post = get_post();
	if ( ! $post ) {
		return;
	}
	$parts  = array();
	$author = get_the_author_meta( 'display_name', $post->post_author );
	if ( $author ) {
		$parts[] = sprintf(
			/* translators: %s: author name. */
			esc_html__( 'By %s', 'timetools-theme' ),
			'<span class="tt-byline__author">' . esc_html( $author ) . '</span>'
		);
	}
	/**
	 * Filters the "Reviewed by" name in the byline (the Tools plugin fills it from its
	 * Settings → Reviewer screen). Empty: no reviewer line.
	 *
	 * @param string  $name Reviewer name.
	 * @param WP_Post $post Post.
	 */
	$reviewer = trim( (string) apply_filters( 'timetools_byline_reviewer', '', $post ) );
	if ( '' !== $reviewer && $reviewer !== $author ) {
		$parts[] = sprintf(
			/* translators: %s: reviewer name. */
			esc_html__( 'Reviewed by %s', 'timetools-theme' ),
			'<span class="tt-byline__reviewer">' . esc_html( $reviewer ) . '</span>'
		);
	}
	if ( $show_published ) {
		$parts[] = sprintf(
			/* translators: %s: date. */
			esc_html__( 'Published %s', 'timetools-theme' ),
			'<time datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( get_the_date( 'F j, Y', $post ) ) . '</time>'
		);
	}
	$parts[] = sprintf(
		/* translators: %s: full date. */
		esc_html__( 'Last updated %s', 'timetools-theme' ),
		'<time datetime="' . esc_attr( get_the_modified_date( 'c', $post ) ) . '">' . esc_html( get_the_modified_date( 'F j, Y', $post ) ) . '</time>'
	);
	echo '<p class="tt-byline"><span>' . implode( '</span><span>', $parts ) . '</span></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Parts escaped above.
}

/**
 * Prints a post card (archive grids, related posts).
 *
 * @param WP_Post|int|null $post     Post.
 * @param string           $modifier Card modifier (e.g. 'featured').
 * @param string           $heading  Heading tag for the title.
 */
function timetools_card( $post = null, $modifier = '', $heading = 'h2' ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return;
	}
	$heading = in_array( $heading, array( 'h2', 'h3' ), true ) ? $heading : 'h2';
	$eyebrow = '';
	if ( 'post' === $post->post_type ) {
		$cats    = get_the_category( $post->ID );
		$eyebrow = $cats ? $cats[0]->name : '';
	} elseif ( 'timetools_tool' === $post->post_type ) {
		$eyebrow = __( 'Tool', 'timetools-theme' );
	} else {
		$eyebrow = __( 'Guide', 'timetools-theme' );
	}
	?>
	<article class="tt-card<?php echo $modifier ? ' tt-card--' . esc_attr( $modifier ) : ''; ?>">
		<div class="tt-card__media<?php echo has_post_thumbnail( $post ) ? '' : ' tt-card__media--placeholder'; ?>">
			<?php
			if ( has_post_thumbnail( $post ) ) {
				echo get_the_post_thumbnail(
					$post,
					'timetools-card',
					array(
						'loading' => 'lazy',
						'sizes'   => '(min-width: 64rem) 22rem, (min-width: 40rem) 45vw, 100vw',
					)
				);
			} else {
				echo timetools_icon( 'timetools_tool' === $post->post_type ? 'calculate' : ( 'page' === $post->post_type ? 'description' : 'article' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in helper.
			}
			?>
		</div>
		<div class="tt-card__body">
			<?php if ( $eyebrow ) : ?>
				<span class="tt-card__eyebrow"><?php echo esc_html( $eyebrow ); ?></span>
			<?php endif; ?>
			<<?php echo esc_html( $heading ); ?> class="tt-card__title"><a href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a></<?php echo esc_html( $heading ); ?>>
			<p class="tt-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt( $post ), 24 ) ); ?></p>
			<p class="tt-card__meta">
				<?php
				printf(
					/* translators: %s: month and year. */
					esc_html__( 'Updated %s', 'timetools-theme' ),
					'<time datetime="' . esc_attr( get_the_modified_date( 'c', $post ) ) . '">' . esc_html( get_the_modified_date( 'M j, Y', $post ) ) . '</time>'
				);
				?>
			</p>
		</div>
	</article>
	<?php
}

/**
 * Prints an ad slot. Nothing is printed while `timetools_ads_enabled` is off (the default:
 * no ads until the owner switches them on in Settings → Ads, in the tools plugin). When on,
 * the slot reserves a fixed height so nothing shifts, and the plugin fills it through the
 * `timetools_ad_slot_content` action. Slots are only ever placed below a tool, between
 * content sections and above the footer: never above or inside a tool's form.
 *
 * @param string $position below-tool | in-content | footer.
 */
function timetools_ad_slot( $position ) {
	/** This filter is documented in inc/setup.php */
	if ( ! apply_filters( 'timetools_ads_enabled', false ) ) {
		return;
	}
	$position = sanitize_key( $position );
	ob_start();
	/**
	 * Fills an ad slot (the tools plugin prints the ad unit for this position, if one is set).
	 *
	 * @param string $position Slot position.
	 */
	do_action( 'timetools_ad_slot_content', $position );
	$content = trim( (string) ob_get_clean() );
	if ( '' === $content ) {
		return; // No unit for this position: no empty box.
	}
	printf(
		'<aside class="tt-ad-slot tt-ad-slot--%1$s" data-ad-slot="%1$s" aria-label="%2$s"><span class="tt-ad-slot__label" aria-hidden="true">%3$s</span>%4$s</aside>',
		esc_attr( $position ),
		esc_attr__( 'Advertisement', 'timetools-theme' ),
		esc_html__( 'Advertisement', 'timetools-theme' ),
		$content // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Ad unit markup from the tools plugin, built with esc_attr().
	);
}

/**
 * When ads are on: one in-content ad slot before the third H2 of a post or tool page, so it
 * sits between sections and far from the tool's buttons.
 *
 * @param string $content Post content.
 * @return string
 */
function timetools_in_content_ad( $content ) {
	if ( ! apply_filters( 'timetools_ads_enabled', false ) || ! is_singular( array( 'post', 'timetools_tool' ) ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	if ( ! preg_match_all( '/<h2[\s>]/i', $content, $m, PREG_OFFSET_CAPTURE ) || count( $m[0] ) < 3 ) {
		return $content;
	}
	ob_start();
	timetools_ad_slot( 'in-content' );
	$slot = (string) ob_get_clean();
	if ( '' === $slot ) {
		return $content;
	}
	$at = $m[0][2][1];
	return substr( $content, 0, $at ) . $slot . substr( $content, $at );
}
add_filter( 'the_content', 'timetools_in_content_ad', 25 );

/**
 * Prints the affiliate placeholder: an empty container for a future payroll/time-tracking
 * recommendation. No links, product names or disclosure until programs are approved.
 */
function timetools_affiliate_slot() {
	echo '<div class="tt-affiliate-slot" data-affiliate-slot="tool-page"></div>';
}

/**
 * Prints up to three related posts from the same category.
 */
function timetools_related_posts() {
	$post = get_post();
	$cats = wp_get_post_categories( $post->ID );
	$args = array(
		'post_type'           => 'post',
		'posts_per_page'      => 3,
		'post__not_in'        => array( $post->ID ),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);
	if ( $cats ) {
		$args['category__in'] = $cats;
	}
	$related = new WP_Query( $args );
	if ( ! $related->have_posts() ) {
		return;
	}
	echo '<section class="tt-related" aria-labelledby="tt-related-title"><h2 class="tt-related__title tt-no-anchor" id="tt-related-title">' . esc_html__( 'Related articles', 'timetools-theme' ) . '</h2><div class="tt-grid">';
	foreach ( $related->posts as $r ) {
		timetools_card( $r, '', 'h3' );
	}
	echo '</div></section>';
}

/**
 * Below-tool area (hooked from the plugin's tool templates): ad slot + affiliate slot.
 */
function timetools_after_tool() {
	timetools_more_tools_row();
	timetools_ad_slot( 'below-tool' );
	timetools_affiliate_slot();
}
add_action( 'timetools_after_tool', 'timetools_after_tool' );

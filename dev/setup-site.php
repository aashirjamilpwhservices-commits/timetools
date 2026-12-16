<?php
/**
 * Development-only site setup for WordPress Playground.
 *
 * Run by dev/blueprint.json. Safe to run more than once: every item is looked up
 * first and only created when missing. Never shipped in release ZIPs.
 *
 * Sample posts are marked with the `_timetools_dev_sample` meta key so they can be
 * told apart from real content. They are placeholders for layout testing only.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$timetools_dev_report = array();

/* Theme and plugin: activate only when they exist in the mounted repository. */
if ( wp_get_theme( 'timetools-theme' )->exists() ) {
	switch_theme( 'timetools-theme' );
	$timetools_dev_report[] = 'theme: activated timetools-theme';
} else {
	$timetools_dev_report[] = 'theme: timetools-theme not present yet (skipped)';
}

require_once ABSPATH . 'wp-admin/includes/plugin.php';
if ( file_exists( WP_PLUGIN_DIR . '/timetools-core/timetools-core.php' ) ) {
	$result                 = activate_plugin( 'timetools-core/timetools-core.php' );
	$timetools_dev_report[] = is_wp_error( $result ) ? 'plugin: ' . $result->get_error_message() : 'plugin: activated timetools-core';
} else {
	$timetools_dev_report[] = 'plugin: timetools-core not present yet (skipped)';
}

/* The plugin was activated during this request, after `init`: register its post type now. */
if ( function_exists( 'timetools_core_register_post_type' ) && ! post_type_exists( 'timetools_tool' ) ) {
	timetools_core_register_post_type();
}

/* Pretty permalinks, site basics. Rewrite flush happens once here, never on page load. */
global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/%postname%/' );
update_option( 'blogname', 'Time Tools (dev)' );
update_option( 'blogdescription', 'Development site' );
update_option( 'timezone_string', 'America/New_York' );
update_option( 'posts_per_page', 6 );

/* Rank Math (free): skip the first-run wizard and account connection so its front-end output is active. */
if ( defined( 'RANK_MATH_VERSION' ) ) {
	update_option( 'rank_math_wizard_completed', true );
	update_option( 'rank_math_registration_skip', true );
	$timetools_dev_report[] = 'rank math: active, wizard skipped';
}

/* Categories from the brief. */
$timetools_dev_categories = array(
	'guides'             => 'Guides',
	'overtime-pay-rules' => 'Overtime & Pay Rules',
	'timesheet-help'     => 'Timesheet Help',
);
foreach ( $timetools_dev_categories as $slug => $name ) {
	if ( ! term_exists( $slug, 'category' ) ) {
		wp_insert_term( $name, 'category', array( 'slug' => $slug ) );
		$timetools_dev_report[] = "category: created $name";
	}
}

/**
 * Creates a page or post once, looked up by slug and post type.
 *
 * @param array $args wp_insert_post arguments; post_name and post_type required.
 * @return int Post ID.
 */
function timetools_dev_ensure_post( array $args ) {
	global $timetools_dev_report;
	$existing = get_page_by_path( $args['post_name'], OBJECT, $args['post_type'] );
	if ( $existing && 'publish' !== $existing->post_status ) {
		// e.g. WordPress's default draft Privacy Policy page: publish it.
		wp_update_post(
			array(
				'ID'          => $existing->ID,
				'post_status' => 'publish',
			)
		);
		$timetools_dev_report[] = "{$args['post_type']}: published existing /{$args['post_name']}/";
		return (int) $existing->ID;
	}
	if ( $existing ) {
		$timetools_dev_report[] = "{$args['post_type']}: exists /{$args['post_name']}/ (skipped)";
		return (int) $existing->ID;
	}
	$args['post_status'] = 'publish';
	$args['post_author'] = 1;
	$id                  = wp_insert_post( wp_slash( $args ), true );
	if ( is_wp_error( $id ) ) {
		$timetools_dev_report[] = "{$args['post_type']}: failed /{$args['post_name']}/ " . $id->get_error_message();
		return 0;
	}
	$timetools_dev_report[] = "{$args['post_type']}: created /{$args['post_name']}/";
	return (int) $id;
}

/* Remove WordPress's default "Hello world!" post and sample page (dev only). */
foreach ( array( array( 'hello-world', 'post' ), array( 'sample-page', 'page' ) ) as $timetools_default ) {
	$timetools_default_post = get_page_by_path( $timetools_default[0], OBJECT, $timetools_default[1] );
	if ( $timetools_default_post ) {
		wp_delete_post( $timetools_default_post->ID, true );
		$timetools_dev_report[] = "removed default {$timetools_default[1]} /{$timetools_default[0]}/";
	}
}
update_user_meta( 1, 'description', 'Development author bio used to test the author box.' );

/* Phase 1 pages (placeholder bodies for layout testing; real content arrives in Phase 3). */
$timetools_dev_pages = array(
	'military-time-chart' => 'Military Time Chart',
	'what-is-a-timesheet' => 'What Is a Timesheet?',
	'timesheet-template'  => 'Timesheet Template',
	'about-us'            => 'About Us',
	'contact'             => 'Contact',
	'privacy-policy'      => 'Privacy Policy',
	'terms'               => 'Terms of Use',
	'blog'                => 'Blog',
);
foreach ( $timetools_dev_pages as $slug => $title ) {
	timetools_dev_ensure_post(
		array(
			'post_type'    => 'page',
			'post_name'    => $slug,
			'post_title'   => $title,
			'post_content' => '<!-- wp:paragraph --><p>Development placeholder for layout testing.</p><!-- /wp:paragraph -->',
		)
	);
}
$timetools_dev_blog = get_page_by_path( 'blog' );
if ( $timetools_dev_blog ) {
	update_option( 'page_for_posts', $timetools_dev_blog->ID );
}

/**
 * Rank Math FAQ block markup for sample content (the block stores questions as attributes
 * and saves this HTML; the theme renders it as the shared accordion).
 *
 * @param array $qa Question => answer.
 * @return string
 */
function timetools_dev_faq_block( array $qa ) {
	$questions = array();
	$items     = '';
	$i         = 0;
	foreach ( $qa as $q => $a ) {
		++$i;
		$id          = 'faq-question-dev-' . $i;
		$questions[] = array(
			'id'      => $id,
			'title'   => $q,
			'content' => $a,
			'visible' => true,
		);
		$items      .= '<div id="' . $id . '" class="rank-math-list-item"><h3 class="rank-math-question ">' . esc_html( $q ) . '</h3><div class="rank-math-answer ">' . esc_html( $a ) . '</div></div>';
	}
	return '<!-- wp:heading --><h2 class="wp-block-heading">Frequently asked questions</h2><!-- /wp:heading -->'
		. '<!-- wp:rank-math/faq-block ' . wp_json_encode( array( 'questions' => $questions ) ) . ' --><div id="rank-math-faq" class="rank-math-block"><div class="rank-math-list ">' . $items . '</div></div><!-- /wp:rank-math/faq-block -->';
}

/*
Tool entry for the homepage (once the plugin has registered its post type). The layout
	mirrors the brief: short what/how/included block, the calculator, then guide sections. */
if ( post_type_exists( 'timetools_tool' ) ) {
	$timetools_dev_sections = '';
	foreach ( array( 'How to use the time card calculator', 'How overtime works', 'Lunch and break rules', 'Rounding rules', 'Worked examples' ) as $heading ) {
		$timetools_dev_sections .= '<!-- wp:heading --><h2 class="wp-block-heading">' . $heading . '</h2><!-- /wp:heading -->'
			. '<!-- wp:paragraph --><p>Development placeholder text for this section. Real, sourced content is written in Phase 3.</p><!-- /wp:paragraph -->';
	}
	$timetools_dev_intro = '<!-- wp:html --><div class="tt-tool-intro">'
		. '<div class="tt-tool-intro__panel"><p class="tt-tool-intro__heading">What this tool does</p><p>Placeholder: two or three plain sentences about the calculator.</p>'
		. '<p class="tt-tool-intro__heading">How to use it</p><ol><li>Pick weekly or biweekly</li><li>Enter clock-in and clock-out times</li><li>Add lunch and breaks</li><li>Optional: add your hourly rate</li><li>Read your hours and pay</li><li>Print or export</li></ol></div>'
		. '<div class="tt-tool-intro__panel"><p class="tt-tool-intro__heading">What\'s included</p><ul class="tt-checklist"><li>Weekly and biweekly</li><li>Lunch minutes and punches</li><li>Split shifts</li><li>Overnight shifts</li><li>Federal and California overtime</li><li>Punch rounding</li><li>Decimal and h:mm</li><li>Gross-pay estimate</li><li>Printable timesheet</li><li>CSV export</li><li>Saves in your browser</li><li>Free, no sign-up</li></ul></div>'
		. '</div><!-- /wp:html -->';
	$timetools_dev_tool  = timetools_dev_ensure_post(
		array(
			'post_type'    => 'timetools_tool',
			'post_name'    => 'time-card-calculator',
			'post_title'   => 'Time Card Calculator',
			'post_content' => $timetools_dev_intro
				. '<!-- wp:shortcode -->[time_card_calculator]<!-- /wp:shortcode -->'
				. $timetools_dev_sections
				. timetools_dev_faq_block(
					array(
						'Sample question one?'   => 'Sample answer one.',
						'Sample question two?'   => 'Sample answer two.',
						'Sample question three?' => 'Sample answer three.',
					)
				),
		)
	);
	if ( $timetools_dev_tool ) {
		update_post_meta( $timetools_dev_tool, '_timetools_tool_key', 'time-card-calculator' );
		update_option( 'timetools_front_tool', $timetools_dev_tool );
		update_option( 'show_on_front', 'page' );
		$timetools_dev_report[] = 'homepage: serves the Time Card Calculator tool entry';
	}
}

/* Rank Math breadcrumbs on (the theme prints them; Rank Math adds the BreadcrumbList schema). */
if ( defined( 'RANK_MATH_VERSION' ) ) {
	$timetools_rm                          = (array) get_option( 'rank-math-options-general', array() );
	$timetools_rm['breadcrumbs']           = 'on';
	$timetools_rm['breadcrumbs_separator'] = '›';
	$timetools_rm['breadcrumbs_home']      = 'on';
	update_option( 'rank-math-options-general', $timetools_rm );
}

/* Sample blog posts: short, long, with and without FAQ, with and without featured image. */
$timetools_dev_faq  = '<!-- wp:heading --><h2>Frequently asked questions</h2><!-- /wp:heading -->'
	. '<!-- wp:html --><details><summary>Sample question one?</summary><p>Sample answer one.</p></details>'
	. '<details><summary>Sample question two?</summary><p>Sample answer two.</p></details><!-- /wp:html -->';
$timetools_dev_para = '<!-- wp:paragraph --><p>Sample paragraph used to test reading width, line height and spacing on '
	. 'phones, tablets and desktops. It is long enough to wrap across several lines at every breakpoint.</p><!-- /wp:paragraph -->';

$timetools_dev_long = '';
for ( $i = 1; $i <= 6; $i++ ) {
	$timetools_dev_long .= "<!-- wp:heading --><h2>Sample section $i</h2><!-- /wp:heading -->" . str_repeat( $timetools_dev_para, 3 );
	if ( 3 === $i ) {
		$timetools_dev_long .= '<!-- wp:table --><figure class="wp-block-table"><table><thead><tr><th>Minutes</th><th>Decimal hours</th></tr></thead>'
			. '<tbody><tr><td>15</td><td>0.25</td></tr><tr><td>30</td><td>0.50</td></tr><tr><td>45</td><td>0.75</td></tr></tbody></table></figure><!-- /wp:table -->'
			. '<!-- wp:list --><ul><li>Sample list item one</li><li>Sample list item two</li></ul><!-- /wp:list -->'
			. '<!-- wp:quote --><blockquote class="wp-block-quote"><p>Sample quote for styling.</p></blockquote><!-- /wp:quote -->';
	}
}

$timetools_dev_posts = array(
	array( 'dev-sample-short-post', 'Sample short post', $timetools_dev_para, 'guides', array( 'sample' ), false ),
	array(
		'dev-sample-long-post-with-faq',
		'Sample long post with a table, list and FAQ section for layout testing',
		$timetools_dev_long . timetools_dev_faq_block(
			array(
				'Sample question one?' => 'Sample answer one.',
				'Sample question two?' => 'Sample answer two.',
			)
		),
		'overtime-pay-rules',
		array( 'sample', 'overtime' ),
		true,
	),
	array( 'dev-sample-post-with-image', 'Sample post with a featured image', str_repeat( $timetools_dev_para, 4 ), 'timesheet-help', array( 'timesheets' ), true ),
	array( 'dev-sample-post-no-image', 'Sample post without a featured image', str_repeat( $timetools_dev_para, 4 ) . $timetools_dev_faq, 'guides', array( 'timesheets' ), false ),
);

foreach ( $timetools_dev_posts as $p ) {
	list( $slug, $title, $content, $cat, $tags, $with_image ) = $p;
	$existing = get_page_by_path( $slug, OBJECT, 'post' );
	$id       = timetools_dev_ensure_post(
		array(
			'post_type'    => 'post',
			'post_name'    => $slug,
			'post_title'   => $title,
			'post_content' => $content,
			'post_excerpt' => 'Sample excerpt for archive cards.',
		)
	);
	if ( ! $id || $existing ) {
		continue;
	}
	update_post_meta( $id, '_timetools_dev_sample', 1 );
	$term = get_term_by( 'slug', $cat, 'category' );
	if ( $term ) {
		wp_set_post_categories( $id, array( $term->term_id ) );
	}
	wp_set_post_tags( $id, $tags );

	if ( $with_image && function_exists( 'imagewebp' ) ) {
		$upload = wp_upload_dir();
		$file   = trailingslashit( $upload['path'] ) . $slug . '.webp';
		$img    = imagecreatetruecolor( 1200, 675 );
		imagefill( $img, 0, 0, imagecolorallocate( $img, 226, 232, 240 ) );
		imagefilledrectangle( $img, 80, 80, 1120, 595, imagecolorallocate( $img, 203, 213, 225 ) );
		imagewebp( $img, $file, 80 );
		imagedestroy( $img );
		$att = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/webp',
				'post_title'     => "$title image",
				'post_status'    => 'inherit',
			),
			$file,
			$id
		);
		if ( $att && ! is_wp_error( $att ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
			wp_update_attachment_metadata( $att, wp_generate_attachment_metadata( $att, $file ) );
			update_post_meta( $att, '_wp_attachment_image_alt', 'Placeholder graphic for layout testing' );
			set_post_thumbnail( $id, $att );
		}
	}
}

flush_rewrite_rules( false );

echo implode( "\n", $timetools_dev_report ) . "\n";

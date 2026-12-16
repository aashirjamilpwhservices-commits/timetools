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
	if ( $existing ) {
		$timetools_dev_report[] = "{$args['post_type']}: exists /{$args['post_name']}/ (skipped)";
		return (int) $existing->ID;
	}
	$args['post_status'] = 'publish';
	$id                  = wp_insert_post( wp_slash( $args ), true );
	if ( is_wp_error( $id ) ) {
		$timetools_dev_report[] = "{$args['post_type']}: failed /{$args['post_name']}/ " . $id->get_error_message();
		return 0;
	}
	$timetools_dev_report[] = "{$args['post_type']}: created /{$args['post_name']}/";
	return (int) $id;
}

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

/* Tool entry: only once the plugin has registered its post type (Phase 2). */
if ( post_type_exists( 'timetools_tool' ) ) {
	timetools_dev_ensure_post(
		array(
			'post_type'  => 'timetools_tool',
			'post_name'  => 'time-card-calculator',
			'post_title' => 'Time Card Calculator',
		)
	);
}

/* Sample blog posts: short, long, with and without FAQ, with and without featured image. */
$timetools_dev_faq = '<!-- wp:heading --><h2>Frequently asked questions</h2><!-- /wp:heading -->'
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
	array( 'dev-sample-long-post-with-faq', 'Sample long post with a table, list and FAQ section for layout testing', $timetools_dev_long . $timetools_dev_faq, 'overtime-pay-rules', array( 'sample', 'overtime' ), true ),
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

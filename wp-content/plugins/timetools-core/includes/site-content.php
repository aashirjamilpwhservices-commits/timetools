<?php
/**
 * Content sync on plugin update, and the "Reviewed by" credit.
 *
 * Content sync: the page and guide texts ship in launch-content/. When a plugin version raises
 * TIMETOOLS_CORE_CONTENT_VERSION, the first admin page an administrator opens after the update
 * brings every page, tool page and guide in the manifest up to date, once:
 *   - an existing entry is rewritten when its text, excerpt (the intro under the H1), SEO title
 *     or meta description differs from the shipped version; its URL and status stay the same;
 *   - a guide (post) that does not exist yet is created and published;
 *   - WordPress keeps the old text as a revision, so every change can be undone from the
 *     editor's Revisions screen.
 * A notice lists what changed. The same sync runs from Tools → Launch content ("Sync all
 * content now") and from WP-CLI: `wp timetools content-sync`.
 *
 * "Reviewed by": the name and role of the person who checks the figures, set in
 * Settings → Reviewer. Nothing is invented: until a name is saved, visitors see no reviewer
 * line and editors see a marked placeholder on the About page.
 *
 * @package timetools-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Raise this when the shipped content changes and the live pages must follow.
 */
const TIMETOOLS_CORE_CONTENT_VERSION = '2026-12-28.2';

/**
 * Whether a published entry differs from the shipped version.
 *
 * @param array   $entry    Manifest entry.
 * @param WP_Post $post     Existing post.
 * @param array   $manifest Manifest.
 * @return bool
 */
function timetools_core_content_differs( array $entry, WP_Post $post, array $manifest ) {
	if ( ! empty( $entry['file'] ) && ! timetools_core_launch_same( $post->post_content, timetools_core_launch_body( $entry, $manifest ) ) ) {
		return true;
	}
	if ( trim( (string) $post->post_excerpt ) !== trim( isset( $entry['excerpt'] ) ? (string) $entry['excerpt'] : '' ) ) {
		return true;
	}
	if ( ! empty( $entry['seo'] ) ) {
		if ( (string) get_post_meta( $post->ID, 'rank_math_title', true ) !== $entry['seo']['title'] . ' %sep% %sitename%' ) {
			return true;
		}
		if ( (string) get_post_meta( $post->ID, 'rank_math_description', true ) !== $entry['seo']['description'] ) {
			return true;
		}
	}
	return false;
}

/**
 * Brings every manifest entry up to date (see the file header).
 *
 * @return string[] Report lines.
 */
function timetools_core_content_sync() {
	$manifest = timetools_core_launch_manifest();
	$report   = array();
	if ( ! $manifest ) {
		return $report;
	}
	timetools_core_launch_groups( $manifest );
	foreach ( $manifest['entries'] as $order => $entry ) {
		if ( empty( $entry['file'] ) || ! post_type_exists( $entry['type'] ) ) {
			continue;
		}
		$existing = timetools_core_launch_existing( $entry );
		if ( $existing ) {
			if ( ! timetools_core_content_differs( $entry, $existing, $manifest ) ) {
				continue;
			}
			$id = timetools_core_launch_write_entry( $entry, (int) $order, $existing, $manifest, $existing->post_status, false );
			/* translators: %s: page address, e.g. /about-us/. */
			$report[] = is_wp_error( $id ) ? sprintf( __( 'Could not update %s', 'timetools-core' ), '/' . $entry['slug'] . '/' ) : sprintf( __( 'Updated %s', 'timetools-core' ), '/' . $entry['slug'] . '/' );
		} elseif ( 'post' === $entry['type'] ) {
			$id = timetools_core_launch_write_entry( $entry, (int) $order, null, $manifest, 'publish', false );
			/* translators: %s: page address, e.g. /how-to-read-a-pay-stub/. */
			$report[] = is_wp_error( $id ) ? sprintf( __( 'Could not publish %s', 'timetools-core' ), '/' . $entry['slug'] . '/' ) : sprintf( __( 'Published %s', 'timetools-core' ), '/' . $entry['slug'] . '/' );
		}
	}
	return $report;
}

/**
 * Runs the sync once per content version, for an administrator, after a plugin update.
 */
function timetools_core_content_maybe_sync() {
	if ( wp_doing_ajax() || ! current_user_can( 'manage_options' ) || TIMETOOLS_CORE_CONTENT_VERSION === get_option( 'timetools_core_content_version' ) ) {
		return;
	}
	// Mark first, so a failure part-way cannot loop on every admin page.
	update_option( 'timetools_core_content_version', TIMETOOLS_CORE_CONTENT_VERSION, false );
	$report = timetools_core_content_sync();
	update_option( 'timetools_core_content_report', $report, false );
}
add_action( 'admin_init', 'timetools_core_content_maybe_sync', 20 );

/**
 * One notice after a sync: what changed and how to undo it.
 */
function timetools_core_content_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$report = get_option( 'timetools_core_content_report', null );
	if ( null === $report ) {
		return;
	}
	delete_option( 'timetools_core_content_report' );
	echo '<div class="notice notice-success is-dismissible"><p><strong>' . esc_html__( 'Site content updated to the latest version.', 'timetools-core' ) . '</strong> ';
	if ( $report ) {
		echo esc_html__( 'The previous text of each page is saved as a revision (open the page in the editor → Revisions).', 'timetools-core' ) . '</p><ul style="list-style:disc;margin-left:2em">';
		foreach ( (array) $report as $line ) {
			echo '<li>' . esc_html( $line ) . '</li>';
		}
		echo '</ul>';
	} else {
		echo esc_html__( 'Every page was already current.', 'timetools-core' ) . '</p>';
	}
	echo '</div>';
}
add_action( 'admin_notices', 'timetools_core_content_notice' );

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'timetools content-sync',
		function () {
			kses_remove_filters(); // WP-CLI runs as no user: keep the shipped markup as it is.
			$report = timetools_core_content_sync();
			update_option( 'timetools_core_content_version', TIMETOOLS_CORE_CONTENT_VERSION, false );
			foreach ( $report as $line ) {
				WP_CLI::log( $line );
			}
			WP_CLI::success( $report ? count( $report ) . ' entries changed.' : 'Every page was already current.' );
		},
		array( 'shortdesc' => 'Bring every page, tool page and guide up to the shipped version (old text kept as revisions).' )
	);
}

/* ----------------------------------------------------------------- Reviewed by */

/**
 * The reviewer's name and role (empty until the owner saves them).
 *
 * @return array{name:string,role:string}
 */
function timetools_core_reviewer() {
	return array(
		'name' => trim( (string) get_option( 'timetools_reviewer_name', '' ) ),
		'role' => trim( (string) get_option( 'timetools_reviewer_role', '' ) ),
	);
}

/**
 * Settings → Reviewer.
 */
function timetools_core_reviewer_menu() {
	add_options_page( __( 'Reviewer', 'timetools-core' ), __( 'Reviewer', 'timetools-core' ), 'manage_options', 'timetools-reviewer', 'timetools_core_reviewer_page' );
}
add_action( 'admin_menu', 'timetools_core_reviewer_menu' );

/**
 * Registers the reviewer settings.
 */
function timetools_core_reviewer_settings() {
	foreach ( array( 'timetools_reviewer_name', 'timetools_reviewer_role' ) as $option ) {
		register_setting(
			'timetools_reviewer',
			$option,
			array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'default'           => '',
			)
		);
	}
}
add_action( 'admin_init', 'timetools_core_reviewer_settings' );

/**
 * The Settings → Reviewer screen.
 */
function timetools_core_reviewer_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$reviewer = timetools_core_reviewer();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Reviewer', 'timetools-core' ); ?></h1>
		<p><?php esc_html_e( 'The real person who checks the calculators and figures. Once a name is saved, the About page and every byline show “Reviewed by” with it. Leave it empty until you have a real name: nothing is shown to visitors while it is empty.', 'timetools-core' ); ?></p>
		<p><?php esc_html_e( 'Authors come from each post’s author (Users → Profile: display name and biographical info).', 'timetools-core' ); ?></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'timetools_reviewer' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="timetools_reviewer_name"><?php esc_html_e( 'Reviewer name', 'timetools-core' ); ?></label></th>
					<td><input name="timetools_reviewer_name" id="timetools_reviewer_name" type="text" class="regular-text" value="<?php echo esc_attr( $reviewer['name'] ); ?>" placeholder="<?php esc_attr_e( 'Real full name', 'timetools-core' ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="timetools_reviewer_role"><?php esc_html_e( 'Role or credentials', 'timetools-core' ); ?></label></th>
					<td><input name="timetools_reviewer_role" id="timetools_reviewer_role" type="text" class="regular-text" value="<?php echo esc_attr( $reviewer['role'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. payroll specialist, EA, CPA', 'timetools-core' ); ?>"></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/**
 * The reviewer line for the theme's byline (empty while no name is saved).
 *
 * @param string $name Current value.
 * @return string
 */
function timetools_core_byline_reviewer( $name ) {
	$reviewer = timetools_core_reviewer();
	return '' !== $reviewer['name'] ? $reviewer['name'] : $name;
}
add_filter( 'timetools_byline_reviewer', 'timetools_core_byline_reviewer' );

/**
 * [timetools_reviewer]: "Reviewed by" on the About page. Visitors see it only once a real name
 * is saved; editors see a marked placeholder until then.
 *
 * @return string
 */
function timetools_core_reviewer_shortcode() {
	$reviewer = timetools_core_reviewer();
	if ( '' !== $reviewer['name'] ) {
		return '<p class="tt-author-card"><strong>' . esc_html(
			/* translators: %s: reviewer name. */
			sprintf( __( 'Reviewed by %s', 'timetools-core' ), $reviewer['name'] )
		) . '</strong>' . ( '' !== $reviewer['role'] ? ' — ' . esc_html( $reviewer['role'] ) : '' ) . '</p>';
	}
	if ( current_user_can( 'edit_pages' ) ) {
		return '<p class="tt-author-card" data-placeholder="reviewer"><strong>' . esc_html__( '[PLACEHOLDER — only editors see this] Reviewer name not set.', 'timetools-core' ) . '</strong> ' . esc_html__( 'Add the real reviewer in Settings → Reviewer.', 'timetools-core' ) . '</p>';
	}
	return '';
}
add_shortcode( 'timetools_reviewer', 'timetools_core_reviewer_shortcode' );

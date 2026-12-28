<?php
/**
 * Dev-only must-use plugin for the update tests (mounted only by bin/update-test-site.sh;
 * never shipped). Stands in for GitHub so the real WordPress update screens and upgrader can
 * be tested end to end without network access or real releases.
 *
 * - An administrator sets the scenario with ?tt_github_scenario=<name> on any admin URL.
 * - api.github.com release lists and github.com release downloads are answered from
 *   wp-content/timetools-update-test (ZIPs and versions built by the runner script).
 * - ?tt_state=1 (administrator) prints the settings and versions the tests compare.
 *
 * Scenarios: ok, none, ratelimit, network, notfound, badjson, invalid (the plugin package
 * has no main file), renamed (the plugin package's top folder has another name).
 *
 * @package timetools-dev
 */

define( 'TIMETOOLS_DEV_UPDATE_DIR', WP_CONTENT_DIR . '/timetools-update-test' );

add_action(
	'admin_init',
	static function () {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- dev-only test switch.
		if ( isset( $_GET['tt_github_scenario'] ) && current_user_can( 'manage_options' ) ) {
			update_option( 'timetools_dev_github_scenario', sanitize_key( wp_unslash( $_GET['tt_github_scenario'] ) ) );
			delete_site_transient( 'timetools_update_plugin' );
			delete_site_transient( 'timetools_update_theme' );
			delete_site_transient( 'update_plugins' );
			delete_site_transient( 'update_themes' );
		}
		if ( isset( $_GET['tt_state'] ) && current_user_can( 'manage_options' ) ) {
			// phpcs:enable
			if ( ! function_exists( 'get_plugin_data' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			$plugin_file = WP_PLUGIN_DIR . '/timetools-core/timetools-core.php';
			$log         = WP_CONTENT_DIR . '/debug.log';
			wp_send_json(
				array(
					'plugin_version' => file_exists( $plugin_file ) ? get_plugin_data( $plugin_file, false, false )['Version'] : null,
					'plugin_active'  => is_plugin_active( 'timetools-core/timetools-core.php' ),
					'plugin_dirs'    => array_values( array_filter( scandir( WP_PLUGIN_DIR ), static fn( $d ) => 0 === strpos( $d, 'timetools' ) ) ),
					'theme_version'  => wp_get_theme( 'timetools-theme' )->get( 'Version' ),
					'theme_active'   => get_stylesheet(),
					'theme_dirs'     => array_values( array_filter( scandir( get_theme_root() ), static fn( $d ) => 0 === strpos( $d, 'timetools' ) ) ),
					'settings'       => array(
						'show_on_front'       => get_option( 'show_on_front' ),
						'page_for_posts'      => (int) get_option( 'page_for_posts' ),
						'timetools_front'     => (int) get_option( 'timetools_front_tool' ),
						'blogname'            => get_option( 'blogname' ),
						'permalinks'          => get_option( 'permalink_structure' ),
						'nav_menu_locations'  => array_filter( (array) get_theme_mod( 'nav_menu_locations', array() ) ), // Unset and empty are the same: no menus assigned.
						'rank_math_titles'    => count( (array) get_option( 'rank-math-options-titles' ) ),
						'tools'               => (int) wp_count_posts( 'timetools_tool' )->publish,
						'pages'               => (int) wp_count_posts( 'page' )->publish,
						'posts'               => (int) wp_count_posts( 'post' )->publish,
						'military_seo_title'  => get_post_meta( (int) get_page_by_path( 'military-time-chart', OBJECT, array( 'page', 'timetools_tool' ) )?->ID, 'rank_math_title', true ),
					),
					'fatal_errors'   => file_exists( $log ) ? substr_count( (string) file_get_contents( $log ), 'PHP Fatal error' ) : 0, // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
					// The fatal error lines themselves, so a failing test says what broke.
					'fatal_log'      => file_exists( $log ) ? implode( "\n", preg_grep( '/PHP Fatal error/', file( $log ) ) ) : '',
				)
			);
		}
	}
);

add_filter(
	'pre_http_request',
	static function ( $pre, $args, $url ) {
		$scenario = get_option( 'timetools_dev_github_scenario', 'none' );
		$versions = json_decode( (string) @file_get_contents( TIMETOOLS_DEV_UPDATE_DIR . '/next/versions.json' ), true ); // phpcs:ignore

		if ( preg_match( '#^https://api\.github\.com/repos/([^/]+/[^/]+)/releases#', $url, $m ) ) {
			$json = static fn( $code, $body, $headers = array() ) => array(
				'headers'  => $headers,
				'body'     => is_string( $body ) ? $body : wp_json_encode( $body ),
				'response' => array(
					'code'    => $code,
					'message' => '',
				),
				'cookies'  => array(),
				'filename' => null,
			);
			switch ( $scenario ) {
				case 'network':
					return new WP_Error( 'http_request_failed', 'cURL error 28: Operation timed out' );
				case 'ratelimit':
					return $json( 403, array( 'message' => 'API rate limit exceeded' ), array( 'x-ratelimit-remaining' => '0' ) );
				case 'notfound':
					return $json( 404, array( 'message' => 'Not Found' ) );
				case 'badjson':
					return $json( 200, '<html>unavailable</html>' );
				case 'none':
					return $json( 200, array() );
			}
			$repo    = $m[1];
			$release = static function ( $tag, $slug, $extra = array() ) use ( $repo ) {
				$notes = (string) @file_get_contents( TIMETOOLS_DEV_UPDATE_DIR . "/next/{$slug}-notes.md" ); // phpcs:ignore
				return array_merge(
					array(
						'tag_name'     => $tag,
						'draft'        => false,
						'prerelease'   => false,
						'html_url'     => "https://github.com/{$repo}/releases/tag/{$tag}",
						'published_at' => '2026-12-16T12:00:00Z',
						'body'         => $notes,
						'assets'       => array(
							array(
								'name'                 => "{$slug}.zip",
								'state'                => 'uploaded',
								'url'                  => "https://api.github.com/repos/{$repo}/releases/assets/1",
								'browser_download_url' => "https://github.com/{$repo}/releases/download/{$tag}/{$slug}.zip",
							),
						),
					),
					$extra
				);
			};
			// The real releases, plus releases the updater must ignore.
			return $json(
				200,
				array(
					$release( 'plugin-v9.0.0', 'timetools-core', array( 'prerelease' => true ) ),
					$release( 'theme-v9.0.0', 'timetools-theme', array( 'draft' => true ) ),
					$release( 'plugin-v8.0.0', 'timetools-core', array( 'assets' => array() ) ),
					$release( 'v7.0.0', 'timetools-core' ),
					$release( 'theme-v' . $versions['theme'], 'timetools-theme' ),
					$release( 'plugin-v' . $versions['plugin'], 'timetools-core' ),
					$release( 'plugin-v0.0.1', 'timetools-core' ),
				)
			);
		}

		if ( preg_match( '#^https://github\.com/[^/]+/[^/]+/releases/download/[^/]+/(timetools-(?:core|theme))\.zip$#', $url, $m ) ) {
			$zip = TIMETOOLS_DEV_UPDATE_DIR . '/next/' . $m[1] . '.zip';
			if ( 'timetools-core' === $m[1] && in_array( $scenario, array( 'invalid', 'renamed' ), true ) ) {
				$zip = TIMETOOLS_DEV_UPDATE_DIR . "/{$scenario}/timetools-core.zip";
			}
			if ( empty( $args['filename'] ) || ! copy( $zip, $args['filename'] ) ) {
				return new WP_Error( 'http_request_failed', 'mock download failed' );
			}
			return array(
				'headers'  => array( 'content-type' => 'application/zip' ),
				'body'     => '',
				'response' => array(
					'code'    => 200,
					'message' => 'OK',
				),
				'cookies'  => array(),
				'filename' => $args['filename'],
			);
		}
		return $pre;
	},
	10,
	3
);

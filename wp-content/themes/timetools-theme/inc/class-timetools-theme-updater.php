<?php
/**
 * Updates from GitHub Releases through WordPress's own update screens.
 *
 * The theme and the plugin each ship an identical copy of this class (only the class name
 * differs, so each package updates on its own whatever else is active); the unit test
 * tests/unit/updater-sync.test.mjs keeps the copies identical.
 *
 * How it works:
 * - Only stable releases whose tag is "<prefix>X.Y.Z" (theme-v / plugin-v) and that carry the
 *   "<slug>.zip" asset count; drafts, prereleases and the other package's releases are ignored.
 * - The release list is fetched only during WordPress's own update checks and cached for
 *   6 hours (1 hour after an error). "Check again" on Dashboard → Updates refreshes it.
 * - A GitHub outage, rate limit or bad response never breaks the site: no update is offered
 *   and a plain-English notice appears on the update screens.
 * - The repository comes from the package's "Update URI" header; TIMETOOLS_GITHUB_REPO
 *   ("owner/name") overrides it. A private repository needs a read-only token in
 *   TIMETOOLS_GITHUB_TOKEN (wp-config.php only; never stored in the database or shown).
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Timetools_Theme_Updater' ) ) :

	/**
	 * GitHub release updater for one package.
	 */
	final class Timetools_Theme_Updater {

		const CACHE_TTL = 6 * HOUR_IN_SECONDS;
		const ERROR_TTL = HOUR_IN_SECONDS;
		const API       = 'https://api.github.com/repos/';

		/**
		 * Package settings.
		 *
		 * @var array{type:string,slug:string,id:string,name:string,version:string,prefix:string,main:string,uri:string}
		 */
		private $pkg;

		/**
		 * GitHub repository "owner/name", or '' when not configured.
		 *
		 * @var string
		 */
		private $repo;

		/**
		 * Sets up the updater.
		 *
		 * Keys: type ('plugin' or 'theme'), slug (folder name), id (plugin basename or theme
		 * stylesheet), name, version (installed), prefix (tag prefix such as 'plugin-v'),
		 * main (main file inside the package), uri (the Update URI header).
		 *
		 * @param array $pkg Package settings.
		 */
		public function __construct( array $pkg ) {
			$this->pkg  = $pkg;
			$this->repo = self::repo( $pkg['uri'] );
		}

		/**
		 * The configured repository: TIMETOOLS_GITHUB_REPO, else the Update URI path.
		 *
		 * @param string $uri Update URI header.
		 * @return string "owner/name" or ''.
		 */
		public static function repo( $uri ) {
			$repo = defined( 'TIMETOOLS_GITHUB_REPO' ) ? (string) TIMETOOLS_GITHUB_REPO : '';
			if ( '' === $repo && 'github.com' === wp_parse_url( (string) $uri, PHP_URL_HOST ) ) {
				$repo = trim( (string) wp_parse_url( (string) $uri, PHP_URL_PATH ), '/' );
			}
			return preg_match( '#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $repo ) ? $repo : '';
		}

		/**
		 * Hooks into WordPress.
		 */
		public function register() {
			if ( '' === $this->repo ) {
				return;
			}
			$type = $this->pkg['type'];
			add_filter( "pre_set_site_transient_update_{$type}s", array( $this, 'inject' ) );
			add_filter( 'upgrader_source_selection', array( $this, 'check_source' ), 10, 4 );
			add_filter( 'http_request_args', array( $this, 'download_args' ), 10, 2 );
			// Priority 1: before core's own wp_update_themes() / wp_update_plugins() on this hook, so
			// "Check again" offers a new release on the first click.
			add_action( 'load-update-core.php', array( $this, 'maybe_refresh' ), 1 );
			add_action( 'admin_notices', array( $this, 'notice' ) );
			add_action( 'wp_ajax_timetools_release_notes_' . $this->pkg['slug'], array( $this, 'notes_page' ) );
			if ( 'plugin' === $type ) {
				add_filter( 'plugins_api', array( $this, 'plugin_info' ), 20, 3 );
			}
		}

		/**
		 * Cache key (site transient).
		 *
		 * @return string
		 */
		private function key() {
			return 'timetools_update_' . $this->pkg['type'];
		}

		/**
		 * Adds this package to WordPress's update data.
		 *
		 * @param mixed $transient update_plugins / update_themes value.
		 * @return mixed
		 */
		public function inject( $transient ) {
			if ( ! is_object( $transient ) || empty( $transient->checked ) ) {
				return $transient;
			}
			$id      = $this->pkg['id'];
			$current = isset( $transient->checked[ $id ] ) ? (string) $transient->checked[ $id ] : $this->pkg['version'];
			$release = $this->latest();
			if ( ! $release ) {
				return $transient;
			}

			if ( 'plugin' === $this->pkg['type'] ) {
				$item = (object) array(
					'id'            => $this->pkg['uri'],
					'slug'          => $this->pkg['slug'],
					'plugin'        => $id,
					'new_version'   => $release['version'],
					'url'           => $release['url'],
					'package'       => $release['package'],
					'tested'        => $release['tested'],
					'requires'      => $release['requires'],
					'requires_php'  => $release['requires_php'],
					'icons'         => array(),
					'banners'       => array(),
					'banners_rtl'   => array(),
					'translations'  => array(),
					'compatibility' => new stdClass(),
				);
			} else {
				$item = array(
					'theme'        => $id,
					'new_version'  => $release['version'],
					'url'          => add_query_arg( 'action', 'timetools_release_notes_' . $this->pkg['slug'], admin_url( 'admin-ajax.php' ) ),
					'package'      => $release['package'],
					'requires'     => $release['requires'],
					'requires_php' => $release['requires_php'],
				);
			}

			if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
				$transient->response = array();
			}
			if ( ! isset( $transient->no_update ) || ! is_array( $transient->no_update ) ) {
				$transient->no_update = array();
			}
			if ( version_compare( $release['version'], $current, '>' ) ) {
				$transient->response[ $id ] = $item;
				unset( $transient->no_update[ $id ] );
			} else {
				$transient->no_update[ $id ] = $item;
				unset( $transient->response[ $id ] );
			}
			return $transient;
		}

		/**
		 * The newest usable release (cached), or null.
		 *
		 * @return array|null
		 */
		public function latest() {
			$cached = get_site_transient( $this->key() );
			if ( is_array( $cached ) && array_key_exists( 'release', $cached ) ) {
				return $cached['release'];
			}
			$result = $this->fetch();
			if ( is_wp_error( $result ) ) {
				set_site_transient(
					$this->key(),
					array(
						'release' => null,
						'error'   => $result->get_error_message(),
					),
					self::ERROR_TTL
				);
				return null;
			}
			set_site_transient( $this->key(), array( 'release' => $result ), self::CACHE_TTL );
			return $result;
		}

		/**
		 * Reads the release list from GitHub and picks the newest stable release.
		 *
		 * @return array|null|WP_Error Release data, null when there is none, or an error.
		 */
		private function fetch() {
			$response = wp_safe_remote_get(
				self::API . $this->repo . '/releases?per_page=50',
				array(
					'timeout' => 10,
					'headers' => $this->headers( 'application/vnd.github+json' ),
				)
			);
			if ( is_wp_error( $response ) ) {
				return new WP_Error( 'timetools_update_network', __( 'Could not reach GitHub to check for updates. WordPress will try again later.', 'timetools-theme' ) );
			}
			$code = (int) wp_remote_retrieve_response_code( $response );
			if ( 200 !== $code ) {
				if ( ( 403 === $code || 429 === $code ) && '0' === (string) wp_remote_retrieve_header( $response, 'x-ratelimit-remaining' ) ) {
					$message = __( 'GitHub\'s hourly limit for update checks was reached. WordPress will try again later.', 'timetools-theme' );
				} elseif ( 401 === $code ) {
					$message = __( 'GitHub did not accept the access token. Check TIMETOOLS_GITHUB_TOKEN in wp-config.php.', 'timetools-theme' );
				} elseif ( 404 === $code ) {
					$message = __( 'The update repository was not found. Check the repository name, or add an access token if the repository is private.', 'timetools-theme' );
				} else {
					/* translators: %d: HTTP status code. */
					$message = sprintf( __( 'GitHub returned an unexpected response (HTTP %d). WordPress will try again later.', 'timetools-theme' ), $code );
				}
				return new WP_Error( 'timetools_update_http', $message );
			}
			$releases = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( ! is_array( $releases ) ) {
				return new WP_Error( 'timetools_update_json', __( 'GitHub returned an unreadable response. WordPress will try again later.', 'timetools-theme' ) );
			}

			$best    = null;
			$pattern = '/^' . preg_quote( $this->pkg['prefix'], '/' ) . '(\d+\.\d+\.\d+)$/';
			foreach ( $releases as $release ) {
				if ( ! is_array( $release ) || ! empty( $release['draft'] ) || ! empty( $release['prerelease'] ) ) {
					continue;
				}
				if ( ! preg_match( $pattern, (string) ( $release['tag_name'] ?? '' ), $m ) ) {
					continue;
				}
				$asset = null;
				foreach ( (array) ( $release['assets'] ?? array() ) as $a ) {
					if ( is_array( $a ) && ( $a['name'] ?? '' ) === $this->pkg['slug'] . '.zip' && ( $a['state'] ?? 'uploaded' ) === 'uploaded' ) {
						$asset = $a;
						break;
					}
				}
				if ( ! $asset || ( $best && version_compare( $m[1], $best['version'], '<=' ) ) ) {
					continue;
				}
				$notes = (string) ( $release['body'] ?? '' );
				$meta  = array();
				if ( preg_match( '/<!--\s*timetools:([^>]*)-->/', $notes, $mm ) ) {
					wp_parse_str( str_replace( ' ', '&', trim( $mm[1] ) ), $meta );
				}
				$best = array(
					'version'      => $m[1],
					'url'          => esc_url_raw( (string) ( $release['html_url'] ?? '' ) ),
					'package'      => esc_url_raw( (string) ( $this->token() ? ( $asset['url'] ?? '' ) : ( $asset['browser_download_url'] ?? '' ) ) ),
					'notes'        => trim( preg_replace( '/<!--.*?-->/s', '', $notes ) ),
					'date'         => (string) ( $release['published_at'] ?? '' ),
					'requires'     => sanitize_text_field( (string) ( $meta['requires'] ?? '' ) ),
					'tested'       => sanitize_text_field( (string) ( $meta['tested'] ?? '' ) ),
					'requires_php' => sanitize_text_field( (string) ( $meta['requires_php'] ?? '' ) ),
				);
			}
			return $best;
		}

		/**
		 * Optional read-only token for a private repository.
		 *
		 * @return string
		 */
		private function token() {
			return defined( 'TIMETOOLS_GITHUB_TOKEN' ) ? (string) TIMETOOLS_GITHUB_TOKEN : '';
		}

		/**
		 * Request headers for GitHub.
		 *
		 * @param string $accept Accept header.
		 * @return array
		 */
		private function headers( $accept ) {
			$headers = array(
				'Accept'               => $accept,
				'X-GitHub-Api-Version' => '2022-11-28',
				'User-Agent'           => 'WordPress-timetools-updater',
			);
			if ( $this->token() ) {
				$headers['Authorization'] = 'Bearer ' . $this->token();
			}
			return $headers;
		}

		/**
		 * Private repository: the package is the API asset URL, which needs the token.
		 *
		 * @param array  $args Request arguments.
		 * @param string $url  Request URL.
		 * @return array
		 */
		public function download_args( $args, $url ) {
			if ( $this->token() && 0 === strpos( (string) $url, self::API . $this->repo . '/releases/assets/' ) ) {
				$args['headers'] = array_merge( (array) ( $args['headers'] ?? array() ), $this->headers( 'application/octet-stream' ) );
			}
			return $args;
		}

		/**
		 * Checks the unpacked update before WordPress replaces anything: the main file must be
		 * there, and the folder must be the permanent slug (renamed if GitHub named it otherwise).
		 *
		 * @param string|WP_Error $source        Unpacked folder.
		 * @param string          $remote_source Folder the package was unpacked into.
		 * @param WP_Upgrader     $upgrader      Upgrader.
		 * @param array           $hook_extra    Which plugin/theme is being updated.
		 * @return string|WP_Error
		 */
		public function check_source( $source, $remote_source, $upgrader, $hook_extra = array() ) {
			global $wp_filesystem;
			$key = 'plugin' === $this->pkg['type'] ? 'plugin' : 'theme';
			if ( is_wp_error( $source ) || ! is_array( $hook_extra ) || ( $hook_extra[ $key ] ?? '' ) !== $this->pkg['id'] || ! $wp_filesystem ) {
				return $source;
			}
			$source = trailingslashit( $source );
			if ( ! $wp_filesystem->exists( $source . $this->pkg['main'] ) ) {
				return new WP_Error(
					'timetools_invalid_package',
					/* translators: %s: package name. */
					sprintf( __( 'The update package for %s is not valid, so nothing was changed. The installed version keeps working.', 'timetools-theme' ), $this->pkg['name'] )
				);
			}
			if ( basename( untrailingslashit( $source ) ) !== $this->pkg['slug'] ) {
				$target = trailingslashit( $remote_source ) . $this->pkg['slug'] . '/';
				if ( ! $wp_filesystem->move( $source, $target, true ) ) {
					return new WP_Error( 'timetools_rename_failed', __( 'The update package could not be prepared, so nothing was changed.', 'timetools-theme' ) );
				}
				return $target;
			}
			return $source;
		}

		/**
		 * "Check again" on Dashboard → Updates also refreshes the GitHub release list (now, so
		 * the screen's notices show the fresh result).
		 */
		public function maybe_refresh() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only refresh, same as core's own "Check again" link.
			if ( isset( $_GET['force-check'] ) && current_user_can( 'update_' . $this->pkg['type'] . 's' ) ) {
				delete_site_transient( $this->key() );
				$this->latest();
			}
		}

		/**
		 * Shows the last update-check problem on the update screens.
		 */
		public function notice() {
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			$where  = array( 'update-core', 'plugin' === $this->pkg['type'] ? 'plugins' : 'themes' );
			if ( ! $screen || ! in_array( $screen->id, $where, true ) || ! current_user_can( 'update_' . $this->pkg['type'] . 's' ) ) {
				return;
			}
			$cached = get_site_transient( $this->key() );
			if ( is_array( $cached ) && ! empty( $cached['error'] ) ) {
				printf(
					'<div class="notice notice-warning"><p><strong>%1$s:</strong> %2$s</p></div>',
					esc_html( $this->pkg['name'] ),
					esc_html( $cached['error'] )
				);
			}
		}

		/**
		 * Release notes as HTML (from the changelog section in the release).
		 *
		 * @param string $markdown Release body.
		 * @return string Safe HTML.
		 */
		public static function notes_html( $markdown ) {
			$html = '';
			$list = false;
			foreach ( preg_split( '/\r?\n/', (string) $markdown ) as $line ) {
				$text = esc_html( trim( $line ) );
				$text = preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text );
				$text = preg_replace( '/`([^`]+)`/', '<code>$1</code>', $text );
				$item = preg_match( '/^[-*]\s+(.*)$/', $text, $m );
				if ( $list && ! $item ) {
					$html .= '</ul>';
					$list  = false;
				}
				if ( $item ) {
					$html .= ( $list ? '' : '<ul>' ) . '<li>' . $m[1] . '</li>';
					$list  = true;
				} elseif ( preg_match( '/^(#{1,4})\s+(.*)$/', $text, $m ) ) {
					$html .= '<h4>' . $m[2] . '</h4>';
				} elseif ( '' !== $text ) {
					$html .= '<p>' . $text . '</p>';
				}
			}
			return wp_kses_post( $html . ( $list ? '</ul>' : '' ) );
		}

		/**
		 * Plugin "View details" window.
		 *
		 * @param false|object|array $result Default result.
		 * @param string             $action Requested action.
		 * @param object             $args   Request arguments.
		 * @return false|object|array|WP_Error
		 */
		public function plugin_info( $result, $action, $args ) {
			if ( 'plugin_information' !== $action || ! is_object( $args ) || ( $args->slug ?? '' ) !== $this->pkg['slug'] ) {
				return $result;
			}
			$release = $this->latest();
			if ( ! $release ) {
				return new WP_Error( 'plugins_api_failed', __( 'Release details are not available right now. Please try again later.', 'timetools-theme' ) );
			}
			return (object) array(
				'name'          => $this->pkg['name'],
				'slug'          => $this->pkg['slug'],
				'version'       => $release['version'],
				'author'        => '',
				'homepage'      => $release['url'],
				'requires'      => $release['requires'],
				'tested'        => $release['tested'],
				'requires_php'  => $release['requires_php'],
				'last_updated'  => $release['date'],
				'download_link' => $release['package'],
				'sections'      => array( 'changelog' => self::notes_html( $release['notes'] ) ),
				'banners'       => array(),
			);
		}

		/**
		 * Theme "View version details" window (GitHub pages cannot be shown in a frame).
		 */
		public function notes_page() {
			if ( ! current_user_can( 'update_themes' ) && ! current_user_can( 'update_plugins' ) ) {
				wp_die( esc_html__( 'Sorry, you are not allowed to view this page.', 'timetools-theme' ), '', array( 'response' => 403 ) );
			}
			$release = $this->latest();
			header( 'Content-Type: text/html; charset=utf-8' );
			echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' . esc_html( $this->pkg['name'] ) . '</title>';
			echo '<style>body{font:15px/1.6 -apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;margin:24px;color:#1d2327}h1{font-size:20px}h4{margin:20px 0 4px}</style></head><body>';
			if ( $release ) {
				/* translators: 1: package name, 2: version. */
				echo '<h1>' . esc_html( sprintf( __( '%1$s %2$s', 'timetools-theme' ), $this->pkg['name'], $release['version'] ) ) . '</h1>';
				echo self::notes_html( $release['notes'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped and passed through wp_kses_post.
				echo '<p><a href="' . esc_url( $release['url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Release on GitHub', 'timetools-theme' ) . '</a></p>';
			} else {
				echo '<p>' . esc_html__( 'Release details are not available right now. Please try again later.', 'timetools-theme' ) . '</p>';
			}
			echo '</body></html>';
			exit;
		}
	}

endif;

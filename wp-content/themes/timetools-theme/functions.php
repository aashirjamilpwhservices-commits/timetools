<?php
/**
 * Theme bootstrap. Presentation only — calculator logic belongs to the timetools-core plugin.
 *
 * @package timetools-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TIMETOOLS_THEME_VERSION', '0.1.0' );
define( 'TIMETOOLS_THEME_DIR', get_template_directory() );
define( 'TIMETOOLS_THEME_URI', get_template_directory_uri() );

require_once TIMETOOLS_THEME_DIR . '/inc/setup.php';
require_once TIMETOOLS_THEME_DIR . '/inc/assets.php';
require_once TIMETOOLS_THEME_DIR . '/inc/cleanup.php';
require_once TIMETOOLS_THEME_DIR . '/inc/template-tags.php';
require_once TIMETOOLS_THEME_DIR . '/inc/navigation.php';
require_once TIMETOOLS_THEME_DIR . '/inc/toc.php';
require_once TIMETOOLS_THEME_DIR . '/inc/faq.php';
require_once TIMETOOLS_THEME_DIR . '/inc/tables.php';

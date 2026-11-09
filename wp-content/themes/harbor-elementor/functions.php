<?php
/**
 * Harbor Elementor child theme bootstrap.
 *
 * @package HarborElementor
 */

defined( 'ABSPATH' ) || exit;

define( 'HARBOR_THEME_VERSION', '1.0.0' );
define( 'HARBOR_THEME_DIR', get_stylesheet_directory() );
define( 'HARBOR_THEME_URI', get_stylesheet_directory_uri() );

require_once HARBOR_THEME_DIR . '/inc/template-tags.php';
require_once HARBOR_THEME_DIR . '/inc/setup.php';
require_once HARBOR_THEME_DIR . '/inc/assets.php';
require_once HARBOR_THEME_DIR . '/inc/woocommerce.php';
require_once HARBOR_THEME_DIR . '/inc/newsletter.php';
require_once HARBOR_THEME_DIR . '/inc/contact.php';
require_once HARBOR_THEME_DIR . '/inc/elementor/loader.php';

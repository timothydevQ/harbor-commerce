<?php
/**
 * Production wp-config.php additions for GoDaddy hosting.
 * Paste above "That's all, stop editing!" — DB credentials come from the cPanel-generated file.
 *
 * @package Harbor
 */

define( 'WP_ENVIRONMENT_TYPE', 'production' );

// Security.
define( 'DISALLOW_FILE_EDIT', true );
define( 'DISALLOW_FILE_MODS', true );     // updates ship through Composer + deploy.sh, not wp-admin
define( 'FORCE_SSL_ADMIN', true );
define( 'WP_DEBUG', false );
define( 'WP_DEBUG_LOG', false );
define( 'WP_DEBUG_DISPLAY', false );
@ini_set( 'display_errors', '0' );        // phpcs:ignore

// Behind Cloudflare: trust the forwarded scheme so is_ssl() is correct (prevents redirect loops).

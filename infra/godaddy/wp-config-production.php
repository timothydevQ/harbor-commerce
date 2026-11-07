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
if ( isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && 'https' === $_SERVER['HTTP_X_FORWARDED_PROTO'] ) {
	$_SERVER['HTTPS'] = 'on';
}

// Performance.
define( 'WP_MEMORY_LIMIT', '256M' );
define( 'WP_MAX_MEMORY_LIMIT', '512M' );
define( 'WP_POST_REVISIONS', 10 );
define( 'EMPTY_TRASH_DAYS', 14 );
// Real cron from cPanel ("*/5 * * * * cd ~/public_html && wp cron event run --due-now") instead of visitor-triggered WP-Cron.
define( 'DISABLE_WP_CRON', true );

// Redis (GoDaddy Managed WordPress Ultimate / VPS). Omit on plans without Redis.
// define( 'WP_REDIS_HOST', '127.0.0.1' );
// define( 'WP_REDIS_PREFIX', 'harbor:' );

// Integrations — keep secrets out of the database.
define( 'HARBOR_CF_ZONE_ID', '' );         // terraform output zone_id
define( 'HARBOR_CF_API_TOKEN', '' );       // token scoped to Zone → Cache Purge only
define( 'HARBOR_PAY_SECRET', '' );         // webhook signing secret

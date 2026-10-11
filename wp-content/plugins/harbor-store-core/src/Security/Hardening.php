<?php
/**
 * WordPress/WooCommerce hardening that doesn't belong in server config.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Security;

use Harbor\StoreCore\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class Hardening {

	private LoginThrottle $throttle;

	public function __construct( private Settings $settings ) {
		$this->throttle = new LoginThrottle(
			new TransientStore(),
			max( 1, $settings->int( 'login_max_attempts' ) ),
			max( 1, $settings->int( 'login_lockout_minutes' ) ) * MINUTE_IN_SECONDS
		);
	}

	public function register(): void {
		// template_redirect (not send_headers): conditional tags like is_checkout() only work after the main query.
		add_action( 'template_redirect', array( $this, 'send_security_headers' ), 0 );
		add_filter( 'xmlrpc_enabled', '__return_false' );
		add_filter( 'wp_headers', array( $this, 'strip_pingback_header' ) );
		remove_action( 'wp_head', 'wp_generator' );
		add_filter( 'the_generator', '__return_empty_string' );

		// User enumeration: /?author=1 and /wp-json/wp/v2/users.
		add_action( 'template_redirect', array( $this, 'block_author_scans' ), 1 );
		add_filter( 'rest_endpoints', array( $this, 'restrict_user_endpoints' ) );

		// Login: generic errors + throttling (works for wp-login.php and WooCommerce My Account login).
		add_filter( 'login_errors', static fn() => esc_html__( 'Incorrect username or password.', 'harbor-store-core' ) );
		add_filter( 'authenticate', array( $this, 'guard_authenticate' ), 30, 3 );

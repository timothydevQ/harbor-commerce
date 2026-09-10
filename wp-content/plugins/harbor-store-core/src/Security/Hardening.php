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
		add_action( 'wp_login_failed', array( $this, 'on_login_failed' ) );
		add_action( 'wp_login', array( $this, 'on_login_success' ), 10, 1 );

		// Only administrators may create application passwords.
		add_filter( 'wp_is_application_passwords_available_for_user', static fn( $ok, $user ) => $ok && user_can( $user, 'manage_options' ), 10, 2 );
	}

	public function send_security_headers(): void {
		if ( headers_sent() ) {
			return;
		}
		$sensitive = function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() );
		$builder   = new SecurityHeaders( $this->settings->bool( 'csp_report_only' ) );
		foreach ( $builder->headers( is_ssl(), is_admin(), $sensitive ) as $name => $value ) {
			header( "{$name}: {$value}" );
		}
	}

	/** @param array<string,string> $headers */
	public function strip_pingback_header( array $headers ): array {
		unset( $headers['X-Pingback'] );
		return $headers;
	}

	public function block_author_scans(): void {
		if ( is_admin() || ! isset( $_GET['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}

	/** @param array<string,mixed> $endpoints */
	public function restrict_user_endpoints( array $endpoints ): array {
		if ( current_user_can( 'list_users' ) ) {
			return $endpoints;
		}
		unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		return $endpoints;
	}

	/**
	 * @param \WP_User|\WP_Error|null $user
	 */
	public function guard_authenticate( $user, string $username = '', string $password = '' ) {
		if ( '' === $username ) {
			return $user;
		}
		if ( $this->throttle->is_locked( self::client_ip(), $username ) ) {
			return new \WP_Error(
				'harbor_locked',
				esc_html__( 'Too many failed attempts. Please wait a few minutes and try again, or reset your password.', 'harbor-store-core' )
			);
		}
		return $user;
	}

	public function on_login_failed( string $username ): void {
		$this->throttle->record_failure( self::client_ip(), $username );
	}

	public function on_login_success( string $username ): void {
		$this->throttle->clear( self::client_ip(), $username );
	}

	/**
	 * Real client IP. Behind Cloudflare, CF-Connecting-IP is trustworthy only when the request
	 * actually came from Cloudflare — enforce that at the origin (see infra/cloudflare/README).
	 */
	public static function client_ip(): string {
		$candidates = array( 'HTTP_CF_CONNECTING_IP', 'REMOTE_ADDR' );
		foreach ( $candidates as $header ) {
			$ip = isset( $_SERVER[ $header ] ) ? trim( sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) ) ) : '';
			if ( '' !== $ip && filter_var( $ip, FILTER_VALIDATE_IP ) ) {
				return $ip;
			}
		}
		return '0.0.0.0';
	}
}

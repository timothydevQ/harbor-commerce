<?php
/**
 * Builds HTTP security headers for a request context (pure, unit tested).
 *
 * The CSP allow-list covers what a WooCommerce + Elementor + Stripe/PayPal + GA4 store
 * actually loads. Ship it in Report-Only first, watch reports, then enforce.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Security;

final class SecurityHeaders {

	/** @var array<string,list<string>> */
	private const CSP = array(
		'default-src'     => array( "'self'" ),
		'script-src'      => array( "'self'", "'unsafe-inline'", 'https://js.stripe.com', 'https://www.paypal.com', 'https://www.googletagmanager.com', 'https://challenges.cloudflare.com' ),
		'style-src'       => array( "'self'", "'unsafe-inline'", 'https://fonts.googleapis.com' ),
		'font-src'        => array( "'self'", 'data:', 'https://fonts.gstatic.com' ),
		'img-src'         => array( "'self'", 'data:', 'blob:', 'https:' ),
		'connect-src'     => array( "'self'", 'https://api.stripe.com', 'https://www.paypal.com', 'https://*.google-analytics.com', 'https://*.analytics.google.com' ),
		'frame-src'       => array( "'self'", 'https://js.stripe.com', 'https://hooks.stripe.com', 'https://www.paypal.com', 'https://challenges.cloudflare.com' ),
		'frame-ancestors' => array( "'self'" ),
		'form-action'     => array( "'self'", 'https://www.paypal.com' ),
		'base-uri'        => array( "'self'" ),
		'object-src'      => array( "'none'" ),
	);

	public function __construct( private bool $csp_report_only = true ) {}

	/**
	 * @param bool $upgrade_insecure Add upgrade-insecure-requests. Browsers ignore it (and log a
	 *                               console error) in a Report-Only policy, so only enforce mode sets it.
	 */
	public static function csp_string( bool $upgrade_insecure = true ): string {
		$parts = array();
		foreach ( self::CSP as $directive => $sources ) {
			$parts[] = $directive . ' ' . implode( ' ', $sources );
		}
		if ( $upgrade_insecure ) {
			$parts[] = 'upgrade-insecure-requests';
		}
		return implode( '; ', $parts );
	}

	/**
	 * @return array<string,string>
	 */
	public function headers( bool $is_https, bool $is_admin, bool $is_sensitive_page ): array {
		$headers = array(
			'X-Content-Type-Options'     => 'nosniff',
			'X-Frame-Options'            => 'SAMEORIGIN',
			'Referrer-Policy'            => 'strict-origin-when-cross-origin',
			'Permissions-Policy'         => 'camera=(), microphone=(), geolocation=(), payment=(self "https://js.stripe.com")',
			'Cross-Origin-Opener-Policy' => 'same-origin-allow-popups', // PayPal/Stripe popups need this, not same-origin.
		);

		if ( $is_https ) {
			$headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
		}

		// wp-admin and the Elementor editor rely on too many dynamic sources for a strict CSP.
		if ( ! $is_admin ) {
			$name             = $this->csp_report_only ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy';
			$headers[ $name ] = self::csp_string( ! $this->csp_report_only );
		}

		// Cart/checkout/account must never be cached by browsers, proxies or Cloudflare.
		if ( $is_sensitive_page ) {
			$headers['Cache-Control'] = 'no-store, no-cache, must-revalidate, private';
		}

		return $headers;
	}
}

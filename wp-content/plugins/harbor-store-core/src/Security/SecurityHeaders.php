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

	public static function csp_string(): string {
		$parts = array();
		foreach ( self::CSP as $directive => $sources ) {

<?php
/**
 * WooCommerce → Harbor settings screen (Settings API, capability-checked, sanitised).
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Admin;

use Harbor\StoreCore\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class SettingsPage {

	private const SLUG = 'harbor-store-core';

	/** @var array<string,array{label:string,type:string,help?:string}> */
	private const FIELDS = array(
		'free_shipping_threshold'             => array( 'label' => 'Free shipping threshold ($)', 'type' => 'number', 'help' => 'Keep in sync with the Free shipping method minimum. 0 hides the bar.' ),
		'order_bump_product_sku'              => array( 'label' => 'Order bump product SKU', 'type' => 'text', 'help' => 'Low-cost, high-attach accessory. Leave empty to disable.' ),
		'order_bump_discount_pct'             => array( 'label' => 'Order bump discount (%)', 'type' => 'number' ),
		'cod_max_order_total'                 => array( 'label' => 'Hide Cash on Delivery above ($)', 'type' => 'number' ),
		'disable_cart_fragments_outside_shop' => array( 'label' => 'Disable cart fragments outside shop pages', 'type' => 'checkbox', 'help' => 'Removes an uncached AJAX request from every blog/landing page view.' ),
		'dequeue_woo_assets_outside_shop'     => array( 'label' => 'Dequeue WooCommerce CSS/JS outside shop pages', 'type' => 'checkbox' ),
		'login_max_attempts'                  => array( 'label' => 'Login attempts before lockout', 'type' => 'number' ),
		'login_lockout_minutes'               => array( 'label' => 'Lockout duration (minutes)', 'type' => 'number' ),
		'ga4_measurement_id'                  => array( 'label' => 'GA4 Measurement ID', 'type' => 'text', 'help' => 'G-XXXXXXX. Leave empty if GA4 is loaded via Google Tag Manager.' ),
		'csp_report_only'                     => array( 'label' => 'Content-Security-Policy in report-only mode', 'type' => 'checkbox', 'help' => 'Untick only after reviewing CSP reports for a week.' ),
	);

	public function __construct( private Settings $settings ) {}

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ), 60 );
		add_action( 'admin_init', array( $this, 'register_setting' ) );
	}

	public function menu(): void {
		$parent = class_exists( 'WooCommerce' ) ? 'woocommerce' : 'options-general.php';
		add_submenu_page( $parent, 'Harbor Store', 'Harbor Store', 'manage_woocommerce', self::SLUG, array( $this, 'render' ) );
	}

	public function register_setting(): void {
		register_setting(
			self::SLUG,
			Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
			)
		);
	}

	/**
	 * @param mixed $input
	 * @return array<string,mixed>
	 */
	public function sanitize( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$clean = array();
		foreach ( self::FIELDS as $key => $field ) {
			$raw           = $input[ $key ] ?? null;
			$clean[ $key ] = match ( $field['type'] ) {
				'checkbox' => ! empty( $raw ),
				'number'   => max( 0, (float) $raw ),

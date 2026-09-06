<?php
/**
 * Typed access to the plugin's single option array.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Support;

defined( 'ABSPATH' ) || exit;

final class Settings {

	public const OPTION = 'harbor_store_core';

	/** @var array<string,mixed>|null */
	private ?array $cache = null;

	/** @return array<string,mixed> */
	public static function defaults(): array {
		return array(
			'free_shipping_threshold'             => 75,
			'order_bump_product_sku'              => '',
			'order_bump_discount_pct'             => 15,
			'cod_max_order_total'                 => 250,
			'disable_cart_fragments_outside_shop' => true,
			'dequeue_woo_assets_outside_shop'     => true,
			'login_max_attempts'                  => 5,
			'login_lockout_minutes'               => 15,
			'ga4_measurement_id'                  => '',
			'csp_report_only'                     => true,
		);
	}

	/** @return array<string,mixed> */

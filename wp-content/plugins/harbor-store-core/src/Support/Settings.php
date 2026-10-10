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
	public function all(): array {
		if ( null === $this->cache ) {
			$stored      = get_option( self::OPTION, array() );
			$this->cache = array_merge( self::defaults(), is_array( $stored ) ? $stored : array() );
		}
		return $this->cache;
	}

	public function get( string $key, mixed $fallback = null ): mixed {
		return $this->all()[ $key ] ?? $fallback;
	}

	public function float( string $key ): float {
		return (float) $this->get( $key, 0 );
	}

	public function int( string $key ): int {
		return (int) $this->get( $key, 0 );
	}

	public function bool( string $key ): bool {
		return filter_var( $this->get( $key, false ), FILTER_VALIDATE_BOOLEAN );
	}

	public function string( string $key ): string {
		return (string) $this->get( $key, '' );
	}

	/** @param array<string,mixed> $values */
	public function update( array $values ): void {
		$merged = array_merge( $this->all(), $values );
		update_option( self::OPTION, $merged );
		$this->cache = $merged;
	}
}

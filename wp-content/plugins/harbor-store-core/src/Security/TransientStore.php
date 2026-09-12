<?php
/**
 * KeyValueStore backed by WordPress transients (Redis when the object cache is on).
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Security;

defined( 'ABSPATH' ) || exit;

final class TransientStore implements KeyValueStore {

	public function get( string $key ): mixed {
		$value = get_transient( $key );
		return false === $value ? null : $value;
	}

	public function set( string $key, mixed $value, int $ttl ): void {
		set_transient( $key, $value, $ttl );
	}

	public function delete( string $key ): void {
		delete_transient( $key );
	}
}

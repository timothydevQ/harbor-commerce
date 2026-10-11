<?php
/**
 * Minimal TTL key-value storage contract.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Security;

interface KeyValueStore {
	public function get( string $key ): mixed;
	public function set( string $key, mixed $value, int $ttl ): void;
	public function delete( string $key ): void;
}

<?php

namespace Harbor\Tests\Support;

use Harbor\StoreCore\Security\KeyValueStore;

/** In-memory KeyValueStore for tests. */
final class MemoryStore implements KeyValueStore {
	/** @var array<string,mixed> */
	public array $data = array();

	public function get( string $key ): mixed {
		return $this->data[ $key ] ?? null;
	}

	public function set( string $key, mixed $value, int $ttl ): void {
		$this->data[ $key ] = $value;
	}

	public function delete( string $key ): void {
		unset( $this->data[ $key ] );
	}
}

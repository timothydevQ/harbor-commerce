<?php
/**
 * Makes sure core emails have a deliverable From address.
 *
 * WordPress sends as wordpress@<site host>. On hosts without a dot (localhost, intranet names)
 * that is not a valid address, PHPMailer rejects it and wp_mail() silently returns false:
 * contact form, newsletter and admin notifications are lost. When that happens, use the store's
 * configured sender (WooCommerce "From" address) or the admin email instead.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Support;

final class MailSender {

	public function register(): void {
		add_filter( 'wp_mail_from', array( $this, 'filter_from' ), 20 );
		add_filter( 'wp_mail_from_name', array( $this, 'filter_from_name' ), 20 );
	}

	public function filter_from( string $from ): string {
		return self::pick(
			$from,
			array( (string) get_option( 'woocommerce_email_from_address' ), (string) get_option( 'admin_email' ) ),
			'is_email'
		);
	}

	public function filter_from_name( string $name ): string {
		// Only replace WordPress's generic default, never a name set by another plugin.
		return 'WordPress' === $name ? wp_specialchars_decode( (string) get_option( 'blogname' ), ENT_QUOTES ) : $name;
	}

	/**
	 * Keeps $current when valid, otherwise returns the first valid candidate (or $current).
	 *
	 * @param list<string>            $candidates
	 * @param callable(string): mixed $is_valid
	 */
	public static function pick( string $current, array $candidates, callable $is_valid ): string {
		if ( $is_valid( $current ) ) {
			return $current;
		}
		foreach ( $candidates as $candidate ) {
			if ( '' !== $candidate && $is_valid( $candidate ) ) {
				return $candidate;
			}
		}
		return $current;
	}
}

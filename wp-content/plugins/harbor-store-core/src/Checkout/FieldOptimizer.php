<?php
/**
 * Pure transformation of WooCommerce checkout fields (unit tested).
 *
 * Baymard-style checkout simplification:
 *  - email first (enables abandoned-cart recovery and account lookup early)
 *  - remove Company, collapse Address line 2 behind a link (handled in JS)
 *  - phone optional, with correct input types + autocomplete tokens so browsers/password managers autofill
 *  - single "Full name"-friendly ordering: first/last side by side
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Checkout;

final class FieldOptimizer {

	/** Order in which billing fields appear. */
	private const BILLING_ORDER = array(
		'billing_email',
		'billing_first_name',
		'billing_last_name',
		'billing_country',
		'billing_address_1',
		'billing_address_2',
		'billing_postcode',
		'billing_city',
		'billing_state',
		'billing_phone',
	);

	/** HTML autocomplete tokens (WHATWG spec). */
	private const AUTOCOMPLETE = array(
		'email'      => 'email',
		'first_name' => 'given-name',
		'last_name'  => 'family-name',
		'country'    => 'country',
		'address_1'  => 'address-line1',
		'address_2'  => 'address-line2',
		'postcode'   => 'postal-code',
		'city'       => 'address-level2',
		'state'      => 'address-level1',
		'phone'      => 'tel',
	);

	/**
	 * @param array<string,array<string,array<string,mixed>>> $fields WooCommerce checkout fields.
	 * @return array<string,array<string,array<string,mixed>>>
	 */
	public function optimize( array $fields ): array {
		foreach ( array( 'billing', 'shipping' ) as $group ) {
			if ( ! isset( $fields[ $group ] ) ) {
				continue;
			}
			unset( $fields[ $group ][ "{$group}_company" ] );

			foreach ( $fields[ $group ] as $key => &$field ) {
				$suffix = substr( $key, strlen( $group ) + 1 );
				$token  = self::AUTOCOMPLETE[ $suffix ] ?? null;
				if ( $token ) {
					$field['autocomplete'] = ( 'shipping' === $group ? 'shipping ' : 'billing ' ) . $token;
				}
				if ( 'address_2' === $suffix ) {
					$field['required']    = false;
					$field['label_class'] = array( 'screen-reader-text' );
					$field['class']       = array_values( array_unique( array_merge( $field['class'] ?? array(), array( 'harbor-collapsible' ) ) ) );
				}
				if ( 'phone' === $suffix ) {
					$field['required']    = false;
					$field['type']        = 'tel';
					$field['label']       = ( $field['label'] ?? 'Phone' );
					$field['description'] = 'For delivery updates only.';
				}
				if ( 'postcode' === $suffix ) {
					$field['custom_attributes'] = array_merge( $field['custom_attributes'] ?? array(), array( 'inputmode' => 'text' ) );
				}
				if ( 'email' === $suffix ) {
					$field['type']              = 'email';
					$field['custom_attributes'] = array_merge( $field['custom_attributes'] ?? array(), array( 'inputmode' => 'email' ) );
				}
			}
			unset( $field );
		}

		// Priorities drive render order in WooCommerce.
		foreach ( self::BILLING_ORDER as $i => $key ) {
			if ( isset( $fields['billing'][ $key ] ) ) {
				$fields['billing'][ $key ]['priority'] = ( $i + 1 ) * 10;
			}
		}

		// First + last name share a row.
		if ( isset( $fields['billing']['billing_first_name'], $fields['billing']['billing_last_name'] ) ) {
			$fields['billing']['billing_first_name']['class'] = array( 'form-row-first' );
			$fields['billing']['billing_last_name']['class']  = array( 'form-row-last' );
		}
		if ( isset( $fields['billing']['billing_email'] ) ) {
			$fields['billing']['billing_email']['class'] = array( 'form-row-wide' );
		}

		// Order notes are rarely used and add visual weight.
		if ( isset( $fields['order']['order_comments'] ) ) {
			$fields['order']['order_comments']['label']       = 'Delivery notes (optional)';
			$fields['order']['order_comments']['placeholder'] = 'Gate code, leave at side door, etc.';
			$fields['order']['order_comments']['class']       = array( 'form-row-wide', 'harbor-collapsible' );
		}

		return $fields;
	}
}

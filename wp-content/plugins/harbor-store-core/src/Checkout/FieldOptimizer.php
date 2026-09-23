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

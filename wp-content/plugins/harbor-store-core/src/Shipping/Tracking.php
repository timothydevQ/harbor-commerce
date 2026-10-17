<?php
/**
 * Shipment tracking: admin entry, customer emails and My Account display.
 * HPOS-compatible (uses order CRUD, works on both edit screens).
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Shipping;

defined( 'ABSPATH' ) || exit;

final class Tracking {

	public const META = '_harbor_tracking';

	/** @var array<string,string> carrier => URL template */
	public const CARRIERS = array(
		'usps'  => 'https://tools.usps.com/go/TrackConfirmAction?tLabels=%s',
		'ups'   => 'https://www.ups.com/track?tracknum=%s',
		'fedex' => 'https://www.fedex.com/fedextrack/?trknbr=%s',
		'dhl'   => 'https://www.dhl.com/us-en/home/tracking.html?tracking-id=%s',
		'canadapost' => 'https://www.canadapost-postescanada.ca/track-reperage/en#/details/%s',
	);

	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'woocommerce_process_shop_order_meta', array( $this, 'save' ) );
		add_action( 'woocommerce_email_before_order_table', array( $this, 'email_block' ), 10, 4 );
		add_action( 'woocommerce_order_details_before_order_table', array( $this, 'account_block' ) );
	}

	public function add_meta_box(): void {
		$screen = class_exists( \Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController::class )
			&& wc_get_container()->get( \Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController::class )->custom_orders_table_usage_is_enabled()
			? wc_get_page_screen_id( 'shop-order' )

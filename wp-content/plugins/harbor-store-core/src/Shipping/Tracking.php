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
		'usps'       => 'https://tools.usps.com/go/TrackConfirmAction?tLabels=%s',
		'ups'        => 'https://www.ups.com/track?tracknum=%s',
		'fedex'      => 'https://www.fedex.com/fedextrack/?trknbr=%s',
		'dhl'        => 'https://www.dhl.com/us-en/home/tracking.html?tracking-id=%s',
		'canadapost' => 'https://www.canadapost-postescanada.ca/track-reperage/en#/details/%s',
	);

	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'woocommerce_process_shop_order_meta', array( $this, 'save' ) );
		add_action( 'woocommerce_email_before_order_table', array( $this, 'email_block' ), 10, 3 );
		add_action( 'woocommerce_order_details_before_order_table', array( $this, 'account_block' ) );
	}

	public function add_meta_box(): void {
		$screen = class_exists( \Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController::class )
			&& wc_get_container()->get( \Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController::class )->custom_orders_table_usage_is_enabled()
			? wc_get_page_screen_id( 'shop-order' )
			: 'shop_order';

		add_meta_box( 'harbor-tracking', __( 'Shipment tracking', 'harbor-store-core' ), array( $this, 'render_meta_box' ), $screen, 'side', 'high' );
	}

	/** @param \WP_Post|\WC_Order $post_or_order */
	public function render_meta_box( $post_or_order ): void {
		$order = $post_or_order instanceof \WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );
		$data  = (array) $order->get_meta( self::META );
		wp_nonce_field( 'harbor_tracking', 'harbor_tracking_nonce' );
		echo '<p><label>' . esc_html__( 'Carrier', 'harbor-store-core' ) . '<br><select name="harbor_carrier" style="width:100%">';
		foreach ( array_keys( self::CARRIERS ) as $carrier ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $carrier ), selected( $data['carrier'] ?? '', $carrier, false ), esc_html( strtoupper( $carrier ) ) );
		}
		echo '</select></label></p>';
		printf(
			'<p><label>%s<br><input type="text" name="harbor_tracking_number" value="%s" style="width:100%%" autocomplete="off"></label></p>',
			esc_html__( 'Tracking number', 'harbor-store-core' ),
			esc_attr( $data['number'] ?? '' )
		);
		echo '<p class="description">' . esc_html__( 'Saved tracking is added to the Completed order email.', 'harbor-store-core' ) . '</p>';
	}

	public function save( int $order_id ): void {
		if ( ! isset( $_POST['harbor_tracking_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['harbor_tracking_nonce'] ) ), 'harbor_tracking' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}
		$carrier = sanitize_key( wp_unslash( $_POST['harbor_carrier'] ?? '' ) );
		$number  = preg_replace( '/[^A-Za-z0-9]/', '', sanitize_text_field( wp_unslash( $_POST['harbor_tracking_number'] ?? '' ) ) );
		if ( ! isset( self::CARRIERS[ $carrier ] ) ) {
			return;
		}
		$order = wc_get_order( $order_id );
		$prev  = (array) $order->get_meta( self::META );
		$order->update_meta_data(
			self::META,
			array(
				'carrier' => $carrier,
				'number'  => $number,
			)
		);
		if ( $number && ( $prev['number'] ?? '' ) !== $number ) {
			$order->add_order_note( sprintf( 'Tracking added: %s %s', strtoupper( $carrier ), $number ), true );
		}
		$order->save();
	}

	public static function url( \WC_Order $order ): ?string {
		$data = (array) $order->get_meta( self::META );
		if ( empty( $data['number'] ) || ! isset( self::CARRIERS[ $data['carrier'] ?? '' ] ) ) {
			return null;
		}
		return sprintf( self::CARRIERS[ $data['carrier'] ], rawurlencode( $data['number'] ) );
	}

	/** @param \WC_Order $order */
	public function email_block( $order, bool $sent_to_admin, bool $plain_text ): void {
		$url = $order instanceof \WC_Order ? self::url( $order ) : null;
		if ( ! $url || $sent_to_admin ) {
			return;
		}
		if ( $plain_text ) {
			echo esc_html__( 'Track your package:', 'harbor-store-core' ) . ' ' . esc_url_raw( $url ) . "\n\n";
			return;
		}
		printf( '<p style="margin:0 0 16px"><a href="%s" style="font-weight:bold">%s →</a></p>', esc_url( $url ), esc_html__( 'Track your package', 'harbor-store-core' ) );
	}

	public function account_block( \WC_Order $order ): void {
		$url = self::url( $order );
		if ( $url ) {
			printf( '<p class="harbor-tracking"><a class="button" href="%s" target="_blank" rel="noopener">%s</a></p>', esc_url( $url ), esc_html__( 'Track package', 'harbor-store-core' ) );
		}
	}
}

<?php
/**
 * "Harbor Carrier Rates" — a zone-aware WooCommerce shipping method.
 *
 * Live rates from the carrier API when configured; deterministic dimensional-weight
 * table rates otherwise. Each rate shows an estimated delivery date, which measurably
 * reduces "when will it arrive?" checkout abandonment.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Shipping;

defined( 'ABSPATH' ) || exit;

class CarrierRateMethod extends \WC_Shipping_Method {

	/**
	 * @param int $instance_id
	 */
	public function __construct( $instance_id = 0 ) {
		$this->id                 = 'harbor_carrier_rate';
		$this->instance_id        = absint( $instance_id );
		$this->method_title       = __( 'Harbor Carrier Rates', 'harbor-store-core' );
		$this->method_description = __( 'Live carrier rates with dimensional-weight table fallback and delivery estimates.', 'harbor-store-core' );
		$this->supports           = array( 'shipping-zones', 'instance-settings', 'instance-settings-modal' );

		$this->init_instance_form_fields();
		$this->init_settings();
		$this->title   = (string) $this->get_option( 'title', __( 'Shipping', 'harbor-store-core' ) );
		$this->enabled = 'yes';

		add_action( 'woocommerce_update_options_shipping_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	private function init_instance_form_fields(): void {
		$this->instance_form_fields = array(
			'title'         => array(
				'title'   => __( 'Title', 'harbor-store-core' ),
				'type'    => 'text',
				'default' => __( 'Shipping', 'harbor-store-core' ),
			),
			'services'      => array(
				'title'   => __( 'Services', 'harbor-store-core' ),
				'type'    => 'multiselect',
				'class'   => 'wc-enhanced-select',
				'options' => array(
					'ground'  => __( 'Ground', 'harbor-store-core' ),
					'express' => __( 'Express', 'harbor-store-core' ),
				),
				'default' => array( 'ground', 'express' ),
			),
			'handling_fee'  => array(
				'title'   => __( 'Handling fee', 'harbor-store-core' ),
				'type'    => 'price',
				'default' => '0',
			),

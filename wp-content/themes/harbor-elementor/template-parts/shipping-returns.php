<?php
/**
 * Shipping & returns tab content.
 *
 * @package HarborElementor
 */

defined( 'ABSPATH' ) || exit;

$threshold = (float) ( get_option( 'harbor_store_core' )['free_shipping_threshold'] ?? 0 );
?>
<div class="harbor-shipping-returns">
	<h3><?php esc_html_e( 'Shipping', 'harbor-elementor' ); ?></h3>
	<ul>
		<?php if ( $threshold > 0 ) : ?>
			<li><?php echo wp_kses_post( sprintf( /* translators: %s: amount */ __( 'Free standard shipping on orders over %s.', 'harbor-elementor' ), wc_price( $threshold ) ) ); ?></li>
		<?php endif; ?>
		<li><?php esc_html_e( 'Orders placed before 2pm ET ship the same business day.', 'harbor-elementor' ); ?></li>
		<li><?php esc_html_e( 'Express delivery and free local pickup (Howell, MI) available at checkout.', 'harbor-elementor' ); ?></li>
		<li><?php esc_html_e( 'You\'ll get a tracking link by email as soon as your order ships.', 'harbor-elementor' ); ?></li>
	</ul>
	<h3><?php esc_html_e( 'Returns', 'harbor-elementor' ); ?></h3>
	<p><?php esc_html_e( 'Free returns within 30 days of delivery for unused items. Start a return from My Account → Orders.', 'harbor-elementor' ); ?></p>
</div>

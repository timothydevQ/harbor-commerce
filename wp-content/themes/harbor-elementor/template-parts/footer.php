<?php
/**
 * Site footer: newsletter sign-up, link columns and legal line.
 * Overrides Hello Elementor's template-parts/footer.php.
 *
 * @package HarborElementor
 */

defined( 'ABSPATH' ) || exit;

// Read-only display flag set by harbor_newsletter_submit()'s redirect.
$harbor_signup = isset( $_GET['newsletter'] ) ? sanitize_key( wp_unslash( $_GET['newsletter'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>
<footer class="harbor-footer">
	<section class="harbor-footer__newsletter" aria-labelledby="harbor-newsletter-title">
		<div class="harbor-container harbor-newsletter">
			<div>
				<h2 id="harbor-newsletter-title" class="harbor-newsletter__title"><?php esc_html_e( 'Field notes, once a month', 'harbor-elementor' ); ?></h2>
				<p class="harbor-newsletter__text"><?php esc_html_e( 'Trip reports, repair guides and first access to new gear. No spam, unsubscribe any time.', 'harbor-elementor' ); ?></p>
			</div>
			<form class="harbor-newsletter__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="harbor_newsletter">
				<label class="screen-reader-text" for="harbor-newsletter-email"><?php esc_html_e( 'Email address', 'harbor-elementor' ); ?></label>
				<input type="email" id="harbor-newsletter-email" name="email" required autocomplete="email" placeholder="<?php esc_attr_e( 'Your email address', 'harbor-elementor' ); ?>">
				<?php // Honeypot: hidden from people, filled in by bots. ?>
				<input type="text" name="harbor_hp" value="" tabindex="-1" autocomplete="off" class="harbor-hp" aria-hidden="true">
				<button type="submit" class="harbor-button harbor-button--light"><?php esc_html_e( 'Subscribe', 'harbor-elementor' ); ?></button>
				<?php if ( 'ok' === $harbor_signup ) : ?>
					<p class="harbor-newsletter__msg" role="status"><?php esc_html_e( 'Thanks — you\'re on the list.', 'harbor-elementor' ); ?></p>
				<?php elseif ( 'invalid' === $harbor_signup ) : ?>
					<p class="harbor-newsletter__msg harbor-newsletter__msg--error" role="alert"><?php esc_html_e( 'Please enter a valid email address.', 'harbor-elementor' ); ?></p>
				<?php endif; ?>
			</form>
		</div>
	</section>

	<div class="harbor-container harbor-footer__grid">
		<div class="harbor-footer__brand">
			<a class="harbor-logo harbor-logo--footer" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<span class="harbor-logo__text"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
			</a>
			<p><?php esc_html_e( 'Durable, repairable outdoor gear for weekends outside. Designed and repaired in Howell, Michigan.', 'harbor-elementor' ); ?></p>
		</div>

		<?php if ( class_exists( 'WooCommerce' ) ) : ?>
			<nav class="harbor-footer__col" aria-label="<?php esc_attr_e( 'Shop', 'harbor-elementor' ); ?>">
				<h2 class="harbor-footer__heading"><?php esc_html_e( 'Shop', 'harbor-elementor' ); ?></h2>
				<ul>
					<?php
					$harbor_cats = get_terms(
						array(
							'taxonomy'   => 'product_cat',
							'parent'     => 0,
							'hide_empty' => true,
							'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
						)
					);
					foreach ( is_array( $harbor_cats ) ? $harbor_cats : array() as $harbor_cat ) {
						printf( '<li><a href="%s">%s</a></li>', esc_url( get_term_link( $harbor_cat ) ), esc_html( $harbor_cat->name ) );
					}
					?>
				</ul>
			</nav>
		<?php endif; ?>

		<?php
		foreach (
			array(
				'harbor-footer-help'    => __( 'Help', 'harbor-elementor' ),
				'harbor-footer-company' => __( 'Company', 'harbor-elementor' ),
			) as $harbor_location => $harbor_heading
		) :
			if ( ! has_nav_menu( $harbor_location ) ) {
				continue;
			}
			?>
			<nav class="harbor-footer__col" aria-label="<?php echo esc_attr( $harbor_heading ); ?>">
				<h2 class="harbor-footer__heading"><?php echo esc_html( $harbor_heading ); ?></h2>
				<?php
				wp_nav_menu(
					array(
						'theme_location' => $harbor_location,
						'container'      => false,
						'depth'          => 1,
					)
				);
				?>
			</nav>
		<?php endforeach; ?>
	</div>

	<div class="harbor-container harbor-footer__legal">
		<p>
			<?php
			/* translators: 1: year, 2: site name */
			echo esc_html( sprintf( __( '© %1$d %2$s. All rights reserved.', 'harbor-elementor' ), (int) gmdate( 'Y' ), get_bloginfo( 'name' ) ) );
			?>
		</p>
		<p class="harbor-footer__payments"><?php esc_html_e( 'Visa · Mastercard · Amex · PayPal · Apple Pay', 'harbor-elementor' ); ?></p>
	</div>
</footer>

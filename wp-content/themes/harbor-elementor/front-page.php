<?php
/**
 * Homepage.
 *
 * Built in the theme (not Elementor data) so it is versioned with the code and renders on a
 * fresh install. Products come from WooCommerce: "Featured" products fill the best-sellers row,
 * and category tiles use each category's thumbnail.
 *
 * @package HarborElementor
 */

defined( 'ABSPATH' ) || exit;

get_header();

$harbor_woo       = class_exists( 'WooCommerce' );
$harbor_shop_url  = $harbor_woo ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$harbor_threshold = (float) ( get_option( 'harbor_store_core' )['free_shipping_threshold'] ?? 0 );
?>
<main id="content" class="harbor-home">

	<section class="harbor-home-hero" aria-labelledby="harbor-home-hero-title">
		<div class="harbor-home-hero__media">
			<?php
			harbor_site_image(
				'hero-mountain-lake',
				'full',
				array(
					'alt'           => '',
					'loading'       => 'eager',
					'fetchpriority' => 'high',
					'sizes'         => '100vw',
				)
			);
			?>
		</div>
		<div class="harbor-container harbor-home-hero__content">
			<p class="harbor-eyebrow"><?php esc_html_e( 'The autumn collection', 'harbor-elementor' ); ?></p>
			<h1 id="harbor-home-hero-title" class="harbor-home-hero__title"><?php esc_html_e( 'Gear for the long weekend.', 'harbor-elementor' ); ?></h1>
			<p class="harbor-home-hero__text"><?php esc_html_e( 'Packs, shelter and camp kitchen kit built from tough, repairable materials — and backed by lifetime repairs.', 'harbor-elementor' ); ?></p>
			<div class="harbor-home-hero__actions">
				<a class="harbor-button harbor-button--light" href="<?php echo esc_url( $harbor_shop_url ); ?>"><?php esc_html_e( 'Shop the collection', 'harbor-elementor' ); ?></a>
				<a class="harbor-button harbor-button--ghost" href="<?php echo esc_url( harbor_page_url( 'about' ) ); ?>"><?php esc_html_e( 'Our story', 'harbor-elementor' ); ?></a>
			</div>
		</div>
	</section>

	<section class="harbor-values" aria-label="<?php esc_attr_e( 'Why shop with us', 'harbor-elementor' ); ?>">
		<ul class="harbor-container harbor-values__list">
			<li>
				<?php echo harbor_icon( 'truck', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
				<div>
					<strong>
						<?php
						if ( $harbor_threshold > 0 && $harbor_woo ) {
							/* translators: %s: free shipping threshold */
							echo wp_kses_post( sprintf( __( 'Free shipping over %s', 'harbor-elementor' ), wc_price( $harbor_threshold, array( 'decimals' => 0 ) ) ) );
						} else {
							esc_html_e( 'Fast, tracked shipping', 'harbor-elementor' );
						}
						?>
					</strong>
					<span><?php esc_html_e( 'Ships same day before 2pm ET', 'harbor-elementor' ); ?></span>
				</div>
			</li>
			<li>
				<?php echo harbor_icon( 'return', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
				<div><strong><?php esc_html_e( 'Free 30-day returns', 'harbor-elementor' ); ?></strong><span><?php esc_html_e( 'Prepaid label, no questions', 'harbor-elementor' ); ?></span></div>
			</li>
			<li>
				<?php echo harbor_icon( 'tool', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
				<div><strong><?php esc_html_e( 'Lifetime repairs', 'harbor-elementor' ); ?></strong><span><?php esc_html_e( 'On every pack we make', 'harbor-elementor' ); ?></span></div>
			</li>
			<li>
				<?php echo harbor_icon( 'leaf', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
				<div><strong><?php esc_html_e( 'Recycled fabrics', 'harbor-elementor' ); ?></strong><span><?php esc_html_e( 'PFAS-free water repellency', 'harbor-elementor' ); ?></span></div>
			</li>
		</ul>
	</section>

	<?php if ( $harbor_woo ) : ?>
		<?php
		$harbor_cats = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'parent'     => 0,
				'hide_empty' => true,
				'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
				'orderby'    => 'meta_value_num',
				'meta_key'   => 'order', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- small, cached taxonomy.
			)
		);
		if ( is_array( $harbor_cats ) && $harbor_cats ) :
			?>
			<section class="harbor-section" aria-labelledby="harbor-cats-title">
				<div class="harbor-container">
					<div class="harbor-section__head">
						<h2 id="harbor-cats-title" class="harbor-section__title"><?php esc_html_e( 'Shop by category', 'harbor-elementor' ); ?></h2>
						<a class="harbor-link-arrow" href="<?php echo esc_url( $harbor_shop_url ); ?>"><?php esc_html_e( 'View all gear', 'harbor-elementor' ); ?><?php echo harbor_icon( 'arrow', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></a>
					</div>
					<ul class="harbor-cats">
						<?php foreach ( $harbor_cats as $harbor_cat ) : ?>
							<li class="harbor-cat">
								<a href="<?php echo esc_url( get_term_link( $harbor_cat ) ); ?>">
									<span class="harbor-cat__media">
										<?php
										$harbor_thumb = (int) get_term_meta( $harbor_cat->term_id, 'thumbnail_id', true );
										if ( $harbor_thumb ) {
											echo wp_get_attachment_image(
												$harbor_thumb,
												'woocommerce_thumbnail',
												false,
												array(
													'alt' => '',
													'sizes' => '(min-width: 1100px) 200px, (min-width: 700px) 30vw, 45vw',
												)
											);
										}
										?>
									</span>
									<span class="harbor-cat__name"><?php echo esc_html( $harbor_cat->name ); ?></span>
									<span class="harbor-cat__count">
										<?php
										/* translators: %d: number of products */
										echo esc_html( sprintf( _n( '%d product', '%d products', $harbor_cat->count, 'harbor-elementor' ), $harbor_cat->count ) );
										?>
									</span>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			</section>
		<?php endif; ?>

		<section class="harbor-section harbor-section--tint" aria-labelledby="harbor-featured-title">
			<div class="harbor-container">
				<div class="harbor-section__head">
					<h2 id="harbor-featured-title" class="harbor-section__title"><?php esc_html_e( 'Best sellers', 'harbor-elementor' ); ?></h2>
					<a class="harbor-link-arrow" href="<?php echo esc_url( $harbor_shop_url ); ?>"><?php esc_html_e( 'Shop all', 'harbor-elementor' ); ?><?php echo harbor_icon( 'arrow', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></a>
				</div>
				<?php echo do_shortcode( '[products visibility="featured" limit="8" columns="4" orderby="menu_order title"]' ); ?>
			</div>
		</section>
	<?php endif; ?>

	<section class="harbor-story" aria-labelledby="harbor-story-title">
		<div class="harbor-container harbor-story__inner">
			<div class="harbor-story__media">
				<?php harbor_site_image( 'story-tent-view', 'large', array( 'alt' => __( 'A campsite seen from inside a tent, looking out at a pine forest', 'harbor-elementor' ) ) ); ?>
			</div>
			<div class="harbor-story__content">
				<p class="harbor-eyebrow"><?php esc_html_e( 'Made to be mended', 'harbor-elementor' ); ?></p>
				<h2 id="harbor-story-title" class="harbor-story__title"><?php esc_html_e( 'Buy it once. Fix it forever.', 'harbor-elementor' ); ?></h2>
				<p><?php esc_html_e( 'We design every pack, tent and pot around materials that wear in rather than wear out — waxed canvas, recycled nylon, enamel and steel. When something does break, we repair it, for the life of the product.', 'harbor-elementor' ); ?></p>
				<ul class="harbor-story__points">
					<li><?php esc_html_e( 'Replacement parts shipped free, for life', 'harbor-elementor' ); ?></li>
					<li><?php esc_html_e( 'Step-by-step repair guides for every product', 'harbor-elementor' ); ?></li>
					<li><?php esc_html_e( 'Workshop repairs for a flat fee', 'harbor-elementor' ); ?></li>
				</ul>
				<a class="harbor-button" href="<?php echo esc_url( harbor_page_url( 'warranty' ) ); ?>"><?php esc_html_e( 'About our repair promise', 'harbor-elementor' ); ?></a>
			</div>
		</div>
	</section>

	<?php if ( $harbor_woo && term_exists( 'camp-kitchen', 'product_cat' ) ) : ?>
		<section class="harbor-section" aria-labelledby="harbor-kitchen-title">
			<div class="harbor-container">
				<div class="harbor-section__head">
					<h2 id="harbor-kitchen-title" class="harbor-section__title"><?php esc_html_e( 'The camp kitchen', 'harbor-elementor' ); ?></h2>
					<a class="harbor-link-arrow" href="<?php echo esc_url( get_term_link( 'camp-kitchen', 'product_cat' ) ); ?>"><?php esc_html_e( 'Shop camp kitchen', 'harbor-elementor' ); ?><?php echo harbor_icon( 'arrow', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></a>
				</div>
				<?php echo do_shortcode( '[products category="camp-kitchen" limit="4" columns="4" orderby="popularity"]' ); ?>
			</div>
		</section>
	<?php endif; ?>

</main>
<?php
get_footer();

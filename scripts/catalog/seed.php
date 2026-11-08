<?php
/**
 * Seeds (or updates) the sample catalog from scripts/catalog/products.php.
 *
 * Run with: wp eval-file /scripts/catalog/seed.php
 *
 * Idempotent: products are matched by SKU and updated in place, categories by slug, and
 * photos are imported once (tracked by the `_harbor_catalog_image` attachment meta), so
 * re-running only changes what the data file changes.
 *
 * @package HarborCommerce
 */

defined( 'ABSPATH' ) || exit;

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$catalog   = require __DIR__ . '/products.php';
$image_dir = __DIR__ . '/images';

/**
 * Imports a catalog photo once and returns its attachment ID.
 */
$harbor_image = static function ( string $name ) use ( $image_dir ): int {
	$found = get_posts(
		array(
			'post_type'   => 'attachment',
			'post_status' => 'inherit',
			'meta_key'    => '_harbor_catalog_image', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => $name, // phpcs:ignore WordPress.DB.SlowDBQuery
			'fields'      => 'ids',
			'numberposts' => 1,
		)
	);
	if ( $found ) {
		return (int) $found[0];
	}
	$source = "{$image_dir}/{$name}.jpg";
	if ( ! is_readable( $source ) ) {
		WP_CLI::warning( "Missing image {$source}" );
		return 0;
	}
	// media_handle_sideload() moves the file, so hand it a temporary copy.
	$tmp = wp_tempnam( $name );
	copy( $source, $tmp );
	$id = media_handle_sideload(
		array(
			'name'     => "{$name}.jpg",
			'tmp_name' => $tmp,
		),
		0
	);
	if ( is_wp_error( $id ) ) {
		WP_CLI::warning( "Image {$name}: " . $id->get_error_message() );
		return 0;
	}
	update_post_meta( $id, '_harbor_catalog_image', $name );
	return (int) $id;
};

/* ---------------------------------------------------------------- Categories */

$cat_ids = array();
foreach ( $catalog['categories'] as $slug => $cat ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	if ( ! $term ) {
		// Earlier versions created "Packs" etc. by name; adopt those terms instead of duplicating.
		$term = get_term_by( 'name', $cat['name'], 'product_cat' );
	}
	$args = array(
		'name'        => $cat['name'],
		'slug'        => $slug,
		'description' => $cat['description'],
	);
	$term_id = $term ? wp_update_term( $term->term_id, 'product_cat', $args ) : wp_insert_term( $cat['name'], 'product_cat', $args );
	if ( is_wp_error( $term_id ) ) {
		WP_CLI::error( "Category {$slug}: " . $term_id->get_error_message() );
	}
	$cat_ids[ $slug ] = (int) $term_id['term_id'];
	update_term_meta( $cat_ids[ $slug ], 'order', array_search( $slug, array_keys( $catalog['categories'] ), true ) );
}

/* ---------------------------------------------------------------- Products */

$ids = array();
foreach ( $catalog['products'] as $p ) {
	$is_variable = ! empty( $p['variations'] );
	$existing_id = wc_get_product_id_by_sku( $p['sku'] );
	$product     = $existing_id ? wc_get_product( $existing_id ) : null;

	if ( ! $product || ( $is_variable && ! $product->is_type( 'variable' ) ) ) {
		$product = $is_variable ? new WC_Product_Variable() : new WC_Product_Simple();
		$product->set_sku( $p['sku'] );
	}

	[ $length, $width, $height ] = explode( 'x', $p['dims'] );

	$product->set_name( $p['name'] );
	$product->set_status( 'publish' );
	$product->set_catalog_visibility( 'visible' );
	$product->set_short_description( $p['short'] );
	$product->set_description( $p['description'] );
	$product->set_category_ids( array( $cat_ids[ $p['category'] ] ) );
	$product->set_featured( ! empty( $p['featured'] ) );
	$product->set_weight( $p['weight'] );
	$product->set_length( $length );
	$product->set_width( $width );
	$product->set_height( $height );

	// Specs become visible, non-variation attributes ("Specs" tab); variation axes are added after.
	$attributes = array();
	$position   = 0;
	foreach ( $p['variations']['attributes'] ?? array() as $label => $options ) {
		$attr = new WC_Product_Attribute();
		$attr->set_name( $label );
		$attr->set_options( $options );
		$attr->set_visible( true );
		$attr->set_variation( true );
		$attr->set_position( $position++ );
		$attributes[] = $attr;
	}
	foreach ( $p['specs'] ?? array() as $label => $value ) {
		$attr = new WC_Product_Attribute();
		$attr->set_name( $label );
		$attr->set_options( array( $value ) );
		$attr->set_visible( true );
		$attr->set_variation( false );
		$attr->set_position( $position++ );
		$attributes[] = $attr;
	}
	$product->set_attributes( $attributes );

	if ( ! $is_variable ) {
		$product->set_regular_price( $p['price'] );
		$product->set_sale_price( $p['sale'] ?? '' );
		$product->set_manage_stock( true );
		if ( ! $existing_id ) {
			$product->set_stock_quantity( $p['stock'] );
		}
	}

	$images = array_values( array_filter( array_map( $harbor_image, $p['images'] ) ) );
	if ( $images ) {
		$product->set_image_id( array_shift( $images ) );
		$product->set_gallery_image_ids( $images );
	}

	$pid = $product->save();

	if ( $is_variable ) {
		// One variation per combination of the variation attributes; existing ones keep their stock.
		$axes   = $p['variations']['attributes'];
		$combos = array( array() );
		foreach ( $axes as $label => $options ) {
			$next = array();
			foreach ( $combos as $combo ) {
				foreach ( $options as $option ) {
					$next[] = $combo + array( sanitize_title( $label ) => $option );
				}
			}
			$combos = $next;
		}
		$key_of = static function ( array $attrs ): string {
			ksort( $attrs );
			return wp_json_encode( $attrs );
		};
		$have   = array();
		foreach ( $product->get_children() as $child_id ) {
			$child = wc_get_product( $child_id );
			if ( $child ) {
				$have[ $key_of( $child->get_attributes() ) ] = $child;
			}
		}
		foreach ( $combos as $combo ) {
			$key       = $key_of( $combo );
			$variation = $have[ $key ] ?? new WC_Product_Variation();
			$variation->set_parent_id( $pid );
			$variation->set_attributes( $combo );
			$variation->set_regular_price( $p['price'] );
			$variation->set_sale_price( $p['sale'] ?? '' );
			$variation->set_manage_stock( true );
			if ( ! isset( $have[ $key ] ) ) {
				$variation->set_stock_quantity( $p['variations']['stock'] );
				// e.g. HP-TRAIL-40-MOSS-SM, HP-BOOT-10.
				$parts = array_map( static fn( $v ) => strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', $v ) ), $combo );
				$variation->set_sku( $p['sku'] . '-' . implode( '-', $parts ) );
			}
			$variation->save();
		}
		WC_Product_Variable::sync( $pid );
	}

	$ids[ $p['sku'] ] = $pid;
	WP_CLI::log( sprintf( '  %s %s', $existing_id ? '~' : '+', $p['name'] ) );
}

/* ---------------------------------------------------------------- Relationships */

$link = static function ( string $sku, array $cross = array(), array $up = array() ) use ( $ids ): void {
	$product = wc_get_product( $ids[ $sku ] );
	$map     = static fn( array $skus ) => array_values( array_filter( array_map( static fn( $s ) => $ids[ $s ] ?? 0, $skus ) ) );
	$product->set_cross_sell_ids( $map( $cross ) );
	$product->set_upsell_ids( $map( $up ) );
	$product->save();
};
// Cross-sells show in the cart; upsells ("You may also like") on the product page.
$link( 'HP-DAYPACK-22', array( 'HP-BOTTLE-32', 'HP-CARE-KIT' ), array( 'HP-TRAIL-40' ) );
$link( 'HP-TRAIL-40', array( 'HP-BOTTLE-32', 'HP-COMPASS', 'HP-SOCKS' ), array( 'HP-RUCK-45' ) );
$link( 'HP-TENT-2P', array( 'HP-LANTERN', 'HP-CHAIR' ), array( 'HP-TENT-3P' ) );
$link( 'HP-TENT-3P', array( 'HP-LANTERN', 'HP-CHAIR' ), array( 'HP-WALLTENT' ) );
$link( 'HP-ENAMEL-SET', array( 'HP-MUG-12', 'HP-KETTLE' ), array( 'HP-STOVE' ) );
$link( 'HP-BOOT', array( 'HP-SOCKS', 'HP-CARE-KIT' ) );
$link( 'HP-PERC', array( 'HP-MUG-12' ), array( 'HP-ESPRESSO' ) );

/* ---------------------------------------------------------------- Retired products */

foreach ( $catalog['retired'] as $sku ) {
	$id = wc_get_product_id_by_sku( $sku );
	if ( $id ) {
		$old = wc_get_product( $id );
		$old->set_status( 'draft' );
		$old->save();
		WP_CLI::log( "  - {$sku} (retired → draft)" );
	}
}

/* ---------------------------------------------------------------- Category thumbnails */

foreach ( $catalog['categories'] as $slug => $cat ) {
	$thumb = $harbor_image( $cat['image'] );
	if ( $thumb ) {
		update_term_meta( $cat_ids[ $slug ], 'thumbnail_id', $thumb );
	}
}

// Site imagery used by the theme (homepage hero and story band).
$site_images = array();
foreach ( array( 'hero-mountain-lake', 'story-tent-view' ) as $name ) {
	$site_images[ $name ] = $harbor_image( $name );
}
update_option( 'harbor_site_images', $site_images, false );

wc_delete_product_transients();
WP_CLI::success( sprintf( 'Catalog seeded: %d products in %d categories.', count( $ids ), count( $cat_ids ) ) );

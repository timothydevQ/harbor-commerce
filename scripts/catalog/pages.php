<?php
/**
 * Creates the store's content pages and menus, sets the static front page and removes
 * WordPress's sample content.
 *
 * Run with: wp eval-file /scripts/catalog/pages.php
 * Idempotent: pages are matched by slug and their content refreshed.
 *
 * @package HarborCommerce
 */

defined( 'ABSPATH' ) || exit;

$email = 'hello@harborandpine.example';

$p  = static fn( string $text ) => "<!-- wp:paragraph -->\n<p>{$text}</p>\n<!-- /wp:paragraph -->\n\n";
$h2 = static fn( string $text ) => "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">{$text}</h2>\n<!-- /wp:heading -->\n\n";
$ul = static function ( array $items ): string {
	$li = implode( '', array_map( static fn( $i ) => "<!-- wp:list-item -->\n<li>{$i}</li>\n<!-- /wp:list-item -->\n", $items ) );
	return "<!-- wp:list -->\n<ul class=\"wp-block-list\">{$li}</ul>\n<!-- /wp:list -->\n\n";
};
$qa = static fn( string $q, string $a ) => "<!-- wp:details -->\n<details class=\"wp-block-details\"><summary>{$q}</summary><!-- wp:paragraph -->\n<p>{$a}</p>\n<!-- /wp:paragraph --></details>\n<!-- /wp:details -->\n\n";

$pages = array(
	'home'             => array(
		'title'   => 'Home',
		// The homepage layout lives in the theme (front-page.php); this text is its SEO description.
		'content' => $p( 'Harbor &amp; Pine makes durable, repairable outdoor gear for weekends outside — packs, tents, camp kitchen and the small tools that matter.' ),
	),
	'about'            => array(
		'title'   => 'Our Story',
		'content' =>
			$p( 'Harbor &amp; Pine started with a simple frustration: gear that looked good in the shop and fell apart on the second trip. We wanted packs, tents and camp kitchen kit that could be repaired instead of replaced, and that we would still be using in twenty years.' )
			. $h2( 'Made to last, built to be fixed' )
			. $p( 'Every product is designed around durable materials — waxed canvas, recycled nylon, enamel and stainless steel — and around the idea that a broken buckle should never end the life of a pack. We sell replacement parts, publish repair guides, and fix anything we make.' )
			. $h2( 'What we stand for' )
			. $ul(
				array(
					'<strong>Lifetime repairs.</strong> If it breaks, we fix it. If we can\'t, we replace it.',
					'<strong>Fewer, better things.</strong> A small range of gear we use ourselves, not a catalogue of trends.',
					'<strong>Lower-impact materials.</strong> Recycled fabrics and PFAS-free water repellency across our packs and shelters.',
					'<strong>Honest information.</strong> Real weights, real dimensions and straight answers about what each product is for.',
				)
			)
			. $p( 'We are a small team based in Howell, Michigan, and we spend as many weekends as we can outside testing what we make. Thanks for being here.' ),
	),
	'shipping-returns' => array(
		'title'   => 'Shipping & Returns',
		'content' =>
			$h2( 'Shipping' )
			. $ul(
				array(
					'Free standard shipping on US orders over $75.',
					'Orders placed before 2pm ET on a weekday ship the same day.',
					'Standard delivery takes 3–5 business days; express takes 1–2.',
					'We ship to the United States and Canada. Duties for Canadian orders are calculated at checkout.',
				)
			)
			. $h2( 'Returns' )
			. $p( 'Not right? Send unused items back within 30 days of delivery for a full refund. Returns are free for US orders.' )
			. $ul(
				array(
					'Start a return from your account, or email us with your order number.',
					'We email a prepaid label; drop the parcel at any carrier location.',
					'Refunds go back to your original payment method within 5 business days of the parcel arriving.',
				)
			)
			. $p( "Questions about an order? Email <a href=\"mailto:{$email}\">{$email}</a>." ),
	),
	'warranty'         => array(
		'title'   => 'Warranty & Repairs',
		'content' =>
			$p( 'Packs and bags carry a lifetime warranty against defects in materials and workmanship. Tents, furniture and camp kitchen gear are covered for five years. Apparel and footwear are covered for one year.' )
			. $h2( 'Repairs' )
			. $p( 'Wear and tear is not a defect, but it is not the end of the road either. We repair zips, buckles, seams and fabric for a flat fee, and send replacement parts free for the life of the product.' )
			. $p( "To start a warranty claim or repair, email <a href=\"mailto:{$email}\">{$email}</a> with your order number and a photo of the issue." ),
	),
	'faq'              => array(
		'title'   => 'FAQ',
		'content' =>
			$qa( 'When will my order ship?', 'Weekday orders placed before 2pm ET ship the same day. You will get a tracking link by email as soon as the parcel is collected.' )
			. $qa( 'Do you ship internationally?', 'We currently ship to the United States and Canada.' )
			. $qa( 'What is your returns policy?', 'Items can be returned unused within 30 days of delivery. If something fails in use, that is covered by our warranty — see Warranty &amp; Repairs.' )
			. $qa( 'How do I choose a pack size?', 'For day hikes, 18–25 litres is plenty. For one or two nights, look at 35–45 litres. Each pack page lists its torso range and real-world capacity.' )
			. $qa( 'Is waxed canvas waterproof?', 'Waxed canvas is highly water resistant and sheds rain well. For days of sustained rain, pair it with a pack liner, and re-wax once a season with our Gear Care Kit.' )
			. $qa( 'How do I care for enamelware?', 'Enamel is dishwasher safe. Avoid dropping it on rock — chips are cosmetic, but they can rust if left wet.' )
			. $qa( 'Which payment methods do you accept?', 'All major credit and debit cards, Apple Pay, Google Pay and PayPal.' ),
	),
	'contact'          => array(
		'title'   => 'Contact',
		'content' =>
			$p( "We are real people and we read every message. Use the form below or email <a href=\"mailto:{$email}\">{$email}</a>, and we will get back to you within one business day." )
			. "<!-- wp:shortcode -->\n[harbor_contact_form]\n<!-- /wp:shortcode -->\n\n"
			. $h2( 'Customer care hours' )
			. $p( 'Monday to Friday, 9am–5pm ET.' )
			. $h2( 'Visit the workshop' )
			. $p( 'Harbor &amp; Pine<br>100 Harbor Way<br>Howell, MI 48843' )
			. $p( 'The workshop showroom is open Saturdays, 10am–4pm. Bring gear that needs a repair and we will take a look.' ),
	),
);

$ids = array();
foreach ( $pages as $slug => $page ) {
	$existing = get_page_by_path( $slug );
	$postarr  = array(
		'post_type'      => 'page',
		'post_status'    => 'publish',
		'post_name'      => $slug,
		'post_title'     => $page['title'],
		'post_content'   => $page['content'],
		'comment_status' => 'closed',
	);
	if ( $existing ) {
		$postarr['ID'] = $existing->ID;
	}
	$ids[ $slug ] = wp_insert_post( wp_slash( $postarr ), true );
	if ( is_wp_error( $ids[ $slug ] ) ) {
		WP_CLI::error( "Page {$slug}: " . $ids[ $slug ]->get_error_message() );
	}
	WP_CLI::log( "  page: {$page['title']}" );
}

// Static front page.
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $ids['home'] );

// Remove WordPress's sample content.
$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
if ( $hello ) {
	wp_delete_post( $hello->ID, true );
}
$sample = get_page_by_path( 'sample-page' );
if ( $sample ) {
	wp_delete_post( $sample->ID, true );
}

/* ---------------------------------------------------------------- Menus */

$menu = static function ( string $name, string $location, array $items ): void {
	$existing = wp_get_nav_menu_object( $name );
	$menu_id  = $existing ? $existing->term_id : wp_create_nav_menu( $name );
	foreach ( wp_get_nav_menu_items( $menu_id ) ?: array() as $old ) {
		wp_delete_post( $old->ID, true );
	}
	foreach ( $items as $i => $item ) {
		wp_update_nav_menu_item( $menu_id, 0, $item + array( 'menu-item-status' => 'publish', 'menu-item-position' => $i + 1 ) );
	}
	$locations              = get_theme_mod( 'nav_menu_locations', array() );
	$locations[ $location ] = $menu_id;
	set_theme_mod( 'nav_menu_locations', $locations );
};

$cat = static function ( string $slug ): array {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	return array(
		'menu-item-type'      => 'taxonomy',
		'menu-item-object'    => 'product_cat',
		'menu-item-object-id' => $term ? $term->term_id : 0,
		'menu-item-title'     => $term ? $term->name : $slug,
	);
};
$page = static fn( string $slug, string $title = '' ) => array(
	'menu-item-type'      => 'post_type',
	'menu-item-object'    => 'page',
	'menu-item-object-id' => $ids[ $slug ] ?? 0,
	'menu-item-title'     => $title,
);

$menu(
	'Primary',
	'harbor-primary',
	array(
		array(
			'menu-item-type'      => 'post_type',
			'menu-item-object'    => 'page',
			'menu-item-object-id' => wc_get_page_id( 'shop' ),
			'menu-item-title'     => 'Shop All',
		),
		$cat( 'packs' ),
		$cat( 'shelter' ),
		$cat( 'camp-kitchen' ),
		$cat( 'lighting' ),
		$cat( 'apparel' ),
		$page( 'about' ),
	)
);
$menu( 'Footer — Help', 'harbor-footer-help', array( $page( 'shipping-returns' ), $page( 'warranty' ), $page( 'faq' ), $page( 'contact' ) ) );
$menu(
	'Footer — Company',
	'harbor-footer-company',
	array(
		$page( 'about' ),
		array(
			'menu-item-type'      => 'post_type',
			'menu-item-object'    => 'page',
			'menu-item-object-id' => wc_get_page_id( 'myaccount' ),
			'menu-item-title'     => 'Your Account',
		),
	)
);

WP_CLI::success( 'Pages and menus ready.' );

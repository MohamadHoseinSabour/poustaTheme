<?php
/** Native single-product presentation and discovery.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

/** Enable the native WooCommerce slider and its local dependencies. */
function pousta_product_setup() {
	add_theme_support( 'wc-product-gallery-slider' );
}
add_action( 'after_setup_theme', 'pousta_product_setup' );

/** Enqueue product-only local assets. */
function pousta_product_assets() {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return; }
	$version = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'pousta-product', get_template_directory_uri() . '/assets/css/product.css', array( 'pousta-shell' ), $version );
	wp_enqueue_script(
		'pousta-product',
		get_template_directory_uri() . '/assets/js/product.js',
		array( 'wc-single-product' ),
		$version,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
}
add_action( 'wp_enqueue_scripts', 'pousta_product_assets' );

/** Use the concise native quantity label on product pages.
 *
 * @param array $args Native quantity arguments.
 * @return array Updated arguments.
 */
function pousta_product_quantity_label( $args ) {
	if ( function_exists( 'is_product' ) && is_product() ) {
		$args['product_name'] = '';
	}
	return $args;
}
add_filter( 'woocommerce_quantity_input_args', 'pousta_product_quantity_label' );

/** Product-specific hooks, retaining native notices, forms, tabs and structured data. */
function pousta_product_hooks() {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return; }
	remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
	remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_upsell_display', 15 );
	remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );
	add_action( 'woocommerce_single_product_summary', 'pousta_product_brand', 4 );
	add_action( 'woocommerce_single_product_summary', 'pousta_product_buy_open', 8 );
	add_action( 'woocommerce_single_product_summary', 'pousta_product_wishlist', 35 );
	add_action( 'woocommerce_single_product_summary', 'pousta_product_buy_close', 39 );
	add_action( 'woocommerce_after_single_product_summary', 'pousta_product_shelves', 20 );
}
add_action( 'wp', 'pousta_product_hooks' );

/** Render actual native brand terms. */
function pousta_product_brand() {
	$terms = get_the_terms( get_the_ID(), 'product_brand' );
	if ( ! is_array( $terms ) ) {
		return; }
	foreach ( $terms as $term ) {
		$link = get_term_link( $term );
		if ( ! is_wp_error( $link ) ) {
			printf( '<a class="pousta-product-brand" href="%s">%s</a>', esc_url( $link ), esc_html( $term->name ) ); }
	}
}

/** Reference buy panel around native WC summary actions. */
function pousta_product_buy_open() {
	echo '<div class="pousta-buy-panel">'; }
/** Close the reference buy panel. */
function pousta_product_buy_close() {
	echo '</div>'; }
/** Product wishlist control. */
function pousta_product_wishlist() {
	global $product;
	if ( $product instanceof WC_Product && pousta_wishlist_product_valid( $product->get_id() ) ) {
		printf( '<button class="pousta-product-wish" type="button" data-wishlist-toggle="%1$d" aria-pressed="false" disabled>%2$s</button>', esc_attr( $product->get_id() ), esc_html__( 'افزودن به علاقه‌مندی‌ها', 'pousta' ) );
	}
}

/** Render automatic recommendations; allocate complementary slots before related to avoid duplicates. */
function pousta_product_shelves() {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return; }
	$complementary = pousta_recommend_products( $product, 'complementary' );
	$exclude       = array();
	foreach ( $complementary as $item ) {
		$exclude[] = $item['product']->get_id(); }
	$related = pousta_recommend_products( $product, 'related', array( 'exclude' => $exclude ) );
	pousta_product_shelf( 'محصولات مشابه', $related );
	pousta_product_shelf( 'تکمیل روتین مراقبت', $complementary, true );
}

/** Render actual public products with one shared card.
 *
 * @param string $title Shelf title.
 * @param array  $items Ranked entries.
 * @param bool   $routine Whether the shelf shows routine suggestions.
 */
function pousta_product_shelf( $title, $items, $routine = false ) {
	if ( ! $items ) {
		return; }
	echo '<section class="pousta-product-shelf"><h2>' . esc_html( $title ) . '</h2>';
	if ( $routine ) {
		echo '<p>' . esc_html__( 'این پیشنهاد بر اساس برچسب محصول است و سازگاری ترکیبات را تأیید نمی‌کند.', 'pousta' ) . '</p>';
	}
	echo '<ul class="pousta-shelf-grid">';
	foreach ( $items as $item ) {
		echo '<li>';
		get_template_part(
			'template-parts/product/card',
			null,
			array(
				'product'       => $item['product'],
				'heading_level' => 3,
			)
		);
		echo '<p class="pousta-match-reason">' . esc_html( implode( ' · ', $item['reasons'] ) ) . '</p></li>';
	}
	echo '</ul></section>';
}

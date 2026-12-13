<?php
/** Strict local WP-CLI fixtures: create, mutate or delete only a unique marker. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) || 'local-development' !== getenv( 'POUSTA_DEMO_ALLOW' ) ) { exit( 2 ); }
$in = json_decode( stream_get_contents( STDIN ), true );
if ( ! is_array( $in ) || ! preg_match( '/^[a-f0-9]{24}$/D', $in['marker'] ?? '' ) || ! in_array( $in['mode'] ?? '', array( 'create', 'stock', 'stock-reset', 'price', 'cleanup' ), true ) ) { exit( 2 ); }
$marker = $in['marker'];
$items = get_posts( array( 'post_type' => array( 'product', 'product_variation', 'shop_coupon' ), 'post_status' => 'any', 'numberposts' => 30, 'fields' => 'ids', 'meta_key' => '_pousta_p11b_test', 'meta_value' => $marker ) );
if ( 'create' === $in['mode'] ) {
	if ( $items ) { exit( 3 ); }
	$tag = static function ( $id ) use ( $marker ) { update_post_meta( $id, '_pousta_p11b_test', $marker ); };
	$decorate = static function ( $id ) {
		foreach ( array( 'pa_skin-type' => 'dry', 'pa_skin-concern' => 'hydration', 'pa_routine-step' => 'cleanser', 'pa_time-of-use' => 'both' ) as $taxonomy => $term ) { wp_set_object_terms( $id, array( $term ), $taxonomy ); }
	};
	$make_simple = static function ( $name, $sold ) use ( $tag, $decorate ) {
		$p = new WC_Product_Simple(); $p->set_name( $name ); $p->set_status( 'publish' ); $p->set_regular_price( '100' ); $p->set_manage_stock( true ); $p->set_stock_quantity( 3 ); $p->set_sold_individually( $sold ); $id = $p->save(); $tag( $id ); $decorate( $id ); return $id;
	};
	$simple = $make_simple( 'Pousta P11B disposable simple ' . $marker, false );
	$sold = $make_simple( 'Pousta P11B disposable sold-one ' . $marker, true );
	$all = $make_simple( 'Pousta P11B disposable all-skin ' . $marker, false );
	wp_set_object_terms( $all, array( 'suitable-all' ), 'pa_skin-type' ); wp_set_object_terms( $all, array( 'moisturizer' ), 'pa_routine-step' );
	$ambiguous = $make_simple( 'Pousta P11B disposable ambiguous ' . $marker, false );
	wp_set_object_terms( $ambiguous, array( 'cleanser', 'moisturizer' ), 'pa_routine-step' );
	$obsolete = $make_simple( 'Pousta P11B disposable obsolete ' . $marker, false );
	wp_set_object_terms( $obsolete, array( 'cleanser', 'pousta-demo-care' ), 'pa_routine-step' );
	$obsolete_time = $make_simple( 'Pousta P11B disposable obsolete-time ' . $marker, false );
	wp_set_object_terms( $obsolete_time, array( 'both', 'pousta-demo-evening' ), 'pa_time-of-use' );
	$parent = new WC_Product_Variable(); $parent->set_name( 'Pousta P11B disposable variable ' . $marker ); $parent->set_status( 'publish' );
	$attribute = new WC_Product_Attribute(); $attribute->set_name( 'format' ); $attribute->set_options( array( 'small', 'Large Size' ) ); $attribute->set_variation( true ); $parent->set_attributes( array( $attribute ) );
	$parent_id = $parent->save(); $tag( $parent_id ); $decorate( $parent_id );
	$child = new WC_Product_Variation(); $child->set_parent_id( $parent_id ); $child->set_attributes( array( 'format' => 'small' ) ); $child->set_regular_price( '120' ); $child->set_manage_stock( true ); $child->set_stock_quantity( 2 ); $child_id = $child->save(); $tag( $child_id ); WC_Product_Variable::sync( $parent_id );
	$wildcard = new WC_Product_Variation(); $wildcard->set_parent_id( $parent_id ); $wildcard->set_attributes( array( 'format' => '' ) ); $wildcard->set_regular_price( '125' ); $wildcard->set_manage_stock( true ); $wildcard->set_stock_quantity( 4 ); $wildcard_id = $wildcard->save(); $tag( $wildcard_id ); WC_Product_Variable::sync( $parent_id );
	$coupon = new WC_Coupon(); $coupon->set_code( 'p11b-' . $marker ); $coupon->set_discount_type( 'percent' ); $coupon->set_amount( 5 ); $coupon_id = $coupon->save(); $tag( $coupon_id );
	echo wp_json_encode( array( 'simple' => $simple, 'sold' => $sold, 'all' => $all, 'ambiguous' => $ambiguous, 'obsolete' => $obsolete, 'obsolete_time' => $obsolete_time, 'parent' => $parent_id, 'child' => $child_id, 'wildcard' => $wildcard_id, 'coupon' => $coupon->get_code() ) );
	exit;
}
if ( 'cleanup' === $in['mode'] ) {
	foreach ( $items as $id ) { if ( 'product_variation' === get_post_type( $id ) ) { wp_delete_post( $id, true ); } }
	foreach ( $items as $id ) { if ( get_post( $id ) && in_array( get_post_type( $id ), array( 'product', 'shop_coupon' ), true ) ) { wp_delete_post( $id, true ); } }
	echo 'cleaned'; exit;
}
$id = (int) ( $in['id'] ?? 0 );
if ( ! in_array( $id, array_map( 'intval', $items ), true ) ) { exit( 3 ); }
$product = wc_get_product( $id );
if ( ! $product instanceof WC_Product ) { exit( 3 ); }
if ( 'stock' === $in['mode'] ) { $product->set_manage_stock( true ); $product->set_stock_quantity( 0 ); }
if ( 'stock-reset' === $in['mode'] ) { $product->set_manage_stock( true ); $product->set_stock_quantity( 4 ); }
if ( 'price' === $in['mode'] ) { $product->set_regular_price( '999' ); }
$product->save();
if ( $product instanceof WC_Product_Variation ) { WC_Product_Variable::sync( $product->get_parent_id() ); }
echo 'changed';

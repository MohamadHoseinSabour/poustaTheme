<?php
/** Explicit local-only, non-destructive P05 demo classifications. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) || 'local-development' !== getenv( 'POUSTA_DEMO_ALLOW' ) ) { throw new Exception( 'Authorized local WP-CLI only.' ); }
function pousta_p05_demo_term( $taxonomy, $name, $slug ) {
	$existing = get_term_by( 'slug', $slug, $taxonomy );
	if ( $existing ) {
		if ( 'p05' !== get_term_meta( $existing->term_id, '_pousta_demo_key', true ) ) { throw new Exception( 'Existing term is not tagged as P05 demo.' ); }
		return (int) $existing->term_id;
	}
	$result = wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
	if ( is_wp_error( $result ) ) { throw new Exception( $result->get_error_message() ); }
	update_term_meta( $result['term_id'], '_pousta_demo_key', 'p05' );
	return (int) $result['term_id'];
}
function pousta_p05_existing_term( $taxonomy, $slug ) {
	$term = get_term_by( 'slug', $slug, $taxonomy );
	if ( ! $term ) { throw new Exception( 'Missing approved term: ' . $slug ); }
	return (int) $term->term_id;
}
$map = array(
	'pa_skin-type' => array_map( function( $slug ) { return pousta_p05_existing_term( 'pa_skin-type', $slug ); }, array( 'dry', 'oily', 'combination', 'normal' ) ),
	'pa_skin-concern' => array_map( function( $slug ) { return pousta_p05_existing_term( 'pa_skin-concern', $slug ); }, array( 'hydration', 'oil-control', 'barrier-care' ) ),
	'pa_active-ingredient' => array( pousta_p05_demo_term( 'pa_active-ingredient', 'نیاسینامید (نمونه فرضی)', 'pousta-demo-niacinamide' ), pousta_p05_demo_term( 'pa_active-ingredient', 'هیالورونیک اسید (نمونه فرضی)', 'pousta-demo-hyaluronic' ) ),
	'pa_routine-step' => array( pousta_p05_demo_term( 'pa_routine-step', 'پاک‌سازی (نمونه)', 'pousta-demo-cleanse' ), pousta_p05_demo_term( 'pa_routine-step', 'مراقبت (نمونه)', 'pousta-demo-care' ) ),
	'pa_time-of-use' => array( pousta_p05_demo_term( 'pa_time-of-use', 'صبح (نمونه)', 'pousta-demo-morning' ), pousta_p05_demo_term( 'pa_time-of-use', 'شب (نمونه)', 'pousta-demo-evening' ) ),
);
$changed = array();
for ( $n = 1; $n <= 12; $n++ ) {
	$ids = get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => 2, 'fields' => 'ids', 'meta_key' => '_pousta_demo_key', 'meta_value' => 'product-' . $n ) );
	if ( count( $ids ) !== 1 ) { throw new Exception( 'Expected exactly one tagged demo product: ' . $n ); }
	$product = wc_get_product( $ids[0] );
	$attributes = $product->get_attributes();
	$updated = array();
	foreach ( $map as $taxonomy => $terms ) {
		if ( in_array( $taxonomy, array( 'pa_routine-step', 'pa_time-of-use' ), true ) && get_post_meta( $product->get_id(), '_pousta_p06_routine_reviewed', true ) ) { continue; }
		$current = wp_get_object_terms( $product->get_id(), $taxonomy, array( 'fields' => 'ids' ) );
		if ( is_wp_error( $current ) || ! empty( $current ) || isset( $attributes[ $taxonomy ] ) ) { continue; }
		$attribute = new WC_Product_Attribute();
		$attribute->set_id( wc_attribute_taxonomy_id_by_name( $taxonomy ) );
		$attribute->set_name( $taxonomy );
		$attribute->set_options( array( $terms[ ( $n - 1 ) % count( $terms ) ] ) );
		$attribute->set_visible( true );
		$attribute->set_variation( false );
		$attributes[ $taxonomy ] = $attribute;
		$updated[] = $taxonomy;
	}
	if ( $updated ) { $product->set_attributes( $attributes ); $product->save(); $changed[ $product->get_id() ] = $updated; }
}
echo wp_json_encode( array( 'updated' => $changed ), JSON_UNESCAPED_UNICODE ) . PHP_EOL;

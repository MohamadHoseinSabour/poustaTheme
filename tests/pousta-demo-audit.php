<?php
/** Read-only local demo audit; run with WP-CLI. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { throw new Exception( 'WP-CLI only.' ); }
$ids = get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_pousta_demo_key', 'meta_compare' => 'EXISTS' ) );
$out = array( 'products' => count( $ids ), 'variable' => 0, 'discounted' => 0, 'out_of_stock' => 0, 'categories' => array(), 'nonpublic' => 0 );
foreach ( $ids as $id ) {
	$product = wc_get_product( $id );
	if ( ! $product ) { continue; }
	$out['variable'] += $product->is_type( 'variable' ) ? 1 : 0;
	$out['discounted'] += $product->is_on_sale() ? 1 : 0;
	$out['out_of_stock'] += $product->is_in_stock() ? 0 : 1;
	$out['nonpublic'] += pousta_is_public_product( $id ) ? 0 : 1;
	foreach ( $product->get_category_ids() as $term ) { $out['categories'][ $term ] = true; }
}
$out['categories'] = count( $out['categories'] );
foreach ( array( 'post' => 'articles', 'attachment' => 'media' ) as $type => $key ) { $out[ $key ] = count( get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_pousta_demo_key', 'meta_compare' => 'EXISTS' ) ) ); }
$out['brands'] = count( get_terms( array( 'taxonomy' => 'product_brand', 'hide_empty' => false, 'meta_key' => '_pousta_demo', 'meta_value' => '1' ) ) );
foreach ( array( 'hero' => 'slides', 'promotion' => 'slots', 'contact' => 'team', 'faq' => 'items' ) as $group => $key ) { $value = pousta_get_settings( $group ); $out[ $key ] = isset( $value[ $key ] ) && is_array( $value[ $key ] ) ? count( $value[ $key ] ) : 0; }
$out['theme'] = get_option( 'stylesheet' );
echo wp_json_encode( $out, JSON_UNESCAPED_UNICODE ) . PHP_EOL;

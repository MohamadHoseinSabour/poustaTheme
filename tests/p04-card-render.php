<?php
/** Render real local demo product cards into a disposable browser fixture via WP-CLI. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) { throw new Exception( 'Local WP-CLI only.' ); }
$products = wc_get_products( array( 'limit' => 50, 'status' => 'publish' ) );
$sample = array();
foreach ( $products as $product ) {
	if ( ! get_post_meta( $product->get_id(), '_pousta_demo_key', true ) ) { continue; }
	if ( $product->is_type( 'variable' ) && ! isset( $sample['variable'] ) ) { $sample['variable'] = $product; }
	if ( $product->is_type( 'simple' ) && $product->is_on_sale() && ! isset( $sample['sale'] ) ) { $sample['sale'] = $product; }
	if ( ! $product->is_in_stock() && ! isset( $sample['out'] ) ) { $sample['out'] = $product; }
}
if ( count( $sample ) < 3 ) { throw new Exception( 'Required demo product states are missing.' ); }
echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
echo '<base href="' . esc_url( home_url( '/' ) ) . '">';
foreach ( array( 'base.css', 'shell.css' ) as $css ) { echo '<link rel="stylesheet" href="' . esc_url( get_template_directory_uri() . '/assets/css/' . $css ) . '">'; }
echo '</head><body><main class="container"><div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:16px">';
foreach ( $sample as $product ) { get_template_part( 'template-parts/product/card', null, array( 'product' => $product ) ); }
$without_image = clone $sample['sale'];
$without_image->set_image_id( 0 );
get_template_part( 'template-parts/product/card', null, array( 'product' => $without_image ) );
echo '</div></main></body></html>';

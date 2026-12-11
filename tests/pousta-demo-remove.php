<?php
/** Explicit, conservative local-only demo cleanup; defaults to preview. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) || 'local-development' !== getenv( 'POUSTA_DEMO_ALLOW' ) ) { throw new Exception( 'Authorized localhost WP-CLI only.' ); }
$apply = '1' === getenv( 'POUSTA_DEMO_REMOVE' );
$posts = get_posts( array( 'post_type' => array( 'product', 'product_variation', 'post', 'attachment' ), 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_pousta_demo_key', 'meta_compare' => 'EXISTS' ) );
$options = get_option( '_pousta_demo_settings', array() );
echo wp_json_encode( array( 'mode' => $apply ? 'remove' : 'preview', 'tagged_post_ids' => $posts, 'owned_setting_names' => array_keys( $options ) ) ) . PHP_EOL;
if ( ! $apply ) { return; }
foreach ( $options as $name => $hash ) {
	if ( 0 !== strpos( $name, 'pousta_' ) || ! hash_equals( $hash, hash( 'sha256', maybe_serialize( get_option( $name ) ) ) ) ) { echo 'Preserved changed setting: ' . $name . PHP_EOL; continue; }
	delete_option( $name );
}
delete_option( '_pousta_demo_settings' );
delete_option( '_pousta_demo_p07c01' );
foreach ( $posts as $id ) {
	if ( ! get_post( $id ) || 'attachment' === get_post_type( $id ) || ! get_post_meta( $id, '_pousta_demo_key', true ) ) { continue; }
	wp_delete_post( $id, true );
}
foreach ( array( 'product_brand', 'product_cat', 'pa_size', 'category' ) as $taxonomy ) {
	$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false, 'meta_key' => '_pousta_demo', 'meta_value' => '1' ) );
	if ( is_wp_error( $terms ) ) { continue; }
	foreach ( $terms as $term ) { if ( 0 === (int) $term->count ) { wp_delete_term( $term->term_id, $taxonomy ); } }
}
// Media can be referenced outside normal post thumbnails or by owner data.
// Keep all tagged attachments for manual dependency review rather than risking deletion.
echo 'Tagged demo attachments were preserved for manual dependency review.' . PHP_EOL;

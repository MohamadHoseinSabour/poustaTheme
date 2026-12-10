<?php
/** WP-CLI local-only disposable integration checks. Never run on production. */

function pousta_test_check( $condition, $message ) {
	if ( ! $condition ) {
		throw new Exception( 'FAIL: ' . $message );
	}
	echo 'PASS: ' . $message . PHP_EOL;
}

$options = array( 'pousta_identity', 'pousta_announcement' );
foreach ( $options as $option ) {
	if ( false !== get_option( $option, false ) ) {
		throw new Exception( 'Refusing to overwrite existing option: ' . $option );
	}
}
$created = array();
$product = 0;
$variation = 0;
$term = 0;
$attachment = 0;
try {
	pousta_register_settings();
	$schema = pousta_settings_schema();
	pousta_test_check( current_user_can( 'manage_options' ), 'administrator capability' );
	$nonce = wp_create_nonce( 'pousta_catalog_setup' );
	pousta_test_check( (bool) wp_verify_nonce( $nonce, 'pousta_catalog_setup' ) && ! wp_verify_nonce( 'invalid', 'pousta_catalog_setup' ), 'nonce verification' );
	pousta_test_check( ! pousta_valid_structure( $schema['hero']['fields'], array( 'slides' => 'bad' ) ), 'malformed repeater rejected' );
	$clean = pousta_sanitize_fields( $schema['announcement']['fields'], array( 'enabled' => '1', 'text' => '<script>bad</script> hello', 'url' => 'javascript:alert(1)' ) );
	pousta_test_check( $clean['enabled'] && false === strpos( $clean['text'], '<script>' ) && '' === $clean['url'], 'unsafe text and URL rejected' );
	pousta_test_check( 0 === pousta_sanitize_fields( $schema['identity']['fields'], array( 'logotype' => '99999999' ) )['logotype'], 'invalid attachment rejected' );
	update_option( 'pousta_identity', array( 'tagline' => 'اول' ) );
	$created[] = 'pousta_identity';
	update_option( 'pousta_announcement', array( 'enabled' => '1', 'text' => 'آزمایش', 'url' => 'https://example.org/' ) );
	$created[] = 'pousta_announcement';
	pousta_test_check( 'اول' === get_option( 'pousta_identity' )['tagline'] && 'آزمایش' === get_option( 'pousta_announcement' )['text'], 'persisted read and group preservation' );
	update_option( 'pousta_announcement', array( 'enabled' => '0', 'text' => 'دوم', 'url' => '' ) );
	pousta_test_check( 'اول' === get_option( 'pousta_identity' )['tagline'] && false === get_option( 'pousta_announcement' )['enabled'], 'second save and unchecked checkbox' );
	update_option( 'pousta_identity', 'malformed' );
	pousta_test_check( 'اول' === get_option( 'pousta_identity' )['tagline'], 'malformed input preserves prior option' );
	$clean = pousta_sanitize_fields( $schema['faq']['fields'], array( 'items' => array_fill( 0, 35, array( 'question' => 'q', 'answer' => 'a' ) ) ) );
	pousta_test_check( 30 === count( $clean['items'] ), 'repeater bound' );
	global $wpdb;
	$autoload = $wpdb->get_var( $wpdb->prepare( "SELECT autoload FROM {$wpdb->options} WHERE option_name=%s", 'pousta_identity' ) );
	pousta_test_check( in_array( $autoload, array( 'off', 'no' ), true ), 'option is not autoloaded' );
	$upload = wp_upload_bits( 'pousta-p03-test-' . time() . '.png', null, base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9ZlX0AAAAASUVORK5CYII=' ) );
	if ( $upload['error'] ) { throw new Exception( 'upload failed' ); }
	$attachment = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => 'Pousta disposable test', 'post_status' => 'inherit' ), $upload['file'] );
	pousta_test_check( $attachment && $attachment === pousta_sanitize_fields( $schema['identity']['fields'], array( 'logotype' => (string) $attachment ) )['logotype'], 'valid local image' );
	pousta_test_check( 0 === pousta_sanitize_fields( $schema['media']['fields'], array( 'video' => (string) $attachment ) )['video'], 'wrong media MIME rejected' );
	pousta_reconcile_catalog();
	$first = get_terms( array( 'taxonomy' => 'pa_skin-concern', 'hide_empty' => false, 'fields' => 'id=>slug' ) );
	pousta_reconcile_catalog();
	$second = get_terms( array( 'taxonomy' => 'pa_skin-concern', 'hide_empty' => false, 'fields' => 'id=>slug' ) );
	pousta_test_check( $first === $second && count( $first ) >= 3, 'catalog terms stable on repeat' );
	$insert = wp_insert_term( 'Pousta fixture ' . time(), 'pa_size', array( 'slug' => 'pousta-fixture-' . time() ) );
	if ( is_wp_error( $insert ) ) { throw new Exception( $insert->get_error_message() ); }
	$term = $insert['term_id'];
	$parent = new WC_Product_Variable();
	$parent->set_name( 'Pousta disposable fixture' );
	$parent->set_status( 'draft' );
	$attr = new WC_Product_Attribute();
	$attr->set_id( wc_attribute_taxonomy_id_by_name( 'pa_size' ) );
	$attr->set_name( 'pa_size' );
	$attr->set_options( array( $term ) );
	$attr->set_visible( true );
	$attr->set_variation( true );
	$parent->set_attributes( array( $attr ) );
	$product = $parent->save();
	$child = new WC_Product_Variation();
	$child->set_parent_id( $product );
	$child->set_attributes( array( 'pa_size' => get_term( $term )->slug ) );
	$child->set_regular_price( '1' );
	$variation = $child->save();
	$saved = wc_get_product( $variation );
	pousta_test_check( $saved && $saved->get_parent_id() === $product && ! empty( $saved->get_attributes()['pa_size'] ), 'native size variation' );
	$clean = pousta_sanitize_fields( $schema['merchandising']['fields'], array( 'featured' => array( (string) $product, (string) $product, '99999999' ) ) );
	pousta_test_check( array() === $clean['featured'], 'draft product rejected' );
	$parent->set_status( 'publish' );
	$parent->save();
	$clean = pousta_sanitize_fields( $schema['merchandising']['fields'], array( 'featured' => array( (string) $product, (string) $product, '99999999' ) ) );
	pousta_test_check( array( $product ) === $clean['featured'], 'public product validation and deduplication' );
} finally {
	if ( $variation ) { wp_delete_post( $variation, true ); }
	if ( $product ) { wp_delete_post( $product, true ); }
	if ( $term ) { wp_delete_term( $term, 'pa_size' ); }
	if ( $attachment ) { wp_delete_attachment( $attachment, true ); }
	foreach ( $created as $option ) { delete_option( $option ); }
	echo 'Disposable fixture cleanup complete' . PHP_EOL;
}

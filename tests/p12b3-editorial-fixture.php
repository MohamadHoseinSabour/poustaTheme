<?php
/** Create or remove one identified local editorial visual-test post. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) { exit( 2 ); }
$marker = getenv( 'POUSTA_B3_MARKER' );
if ( ! is_string( $marker ) || ! preg_match( '/^p12b3-[a-f0-9]{20}$/D', $marker ) ) { exit( 2 ); }
add_filter( 'pre_wp_mail', '__return_false', PHP_INT_MAX );
add_filter( 'pre_http_request', static function () { return new WP_Error( 'blocked', 'Test network blocked.' ); }, PHP_INT_MAX );
if ( 'create' === getenv( 'POUSTA_B3_ACTION' ) ) {
	$id = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $marker, 'post_content' => '<p>محتوای آزمایشی موقت.</p><h2 id="existing-anchor">بخش نخست</h2><p>متن آزمایشی.</p><h2>بخش دوم</h2><p>متن آزمایشی.</p>' ), true );
	if ( is_wp_error( $id ) || ! $id ) { exit( 3 ); }
	update_post_meta( $id, '_pousta_b3_fixture', $marker );
	$term = wp_insert_term( $marker, 'post_tag' );
	if ( is_wp_error( $term ) ) { wp_delete_post( $id, true ); exit( 3 ); }
	update_post_meta( $id, '_pousta_b3_term', (int) $term['term_id'] );
	wp_set_post_terms( $id, array( (int) $term['term_id'] ), 'post_tag' );
	$products = wc_get_products( array( 'limit' => 30, 'status' => 'publish', 'return' => 'ids' ) );
	foreach ( $products as $product ) {
		if ( pousta_is_public_product( $product ) ) { update_post_meta( $id, 'pousta_related_products', (string) $product ); break; }
	}
	echo (int) $id;
} elseif ( 'cleanup' === getenv( 'POUSTA_B3_ACTION' ) ) {
	$id = absint( getenv( 'POUSTA_B3_ID' ) );
	if ( ! $id || get_post_meta( $id, '_pousta_b3_fixture', true ) !== $marker || get_the_title( $id ) !== $marker ) { exit( 4 ); }
	$term_id = absint( get_post_meta( $id, '_pousta_b3_term', true ) );
	$term = get_term( $term_id, 'post_tag' );
	if ( ! $term || is_wp_error( $term ) || $term->name !== $marker ) { exit( 4 ); }
	if ( ! wp_delete_post( $id, true ) ) { exit( 5 ); }
	$deleted_term = wp_delete_term( $term_id, 'post_tag' );
	if ( ! $deleted_term || is_wp_error( $deleted_term ) ) { exit( 5 ); }
	echo 'Identified temporary editorial post removed.';
} else { exit( 2 ); }

<?php
/** Local disposable editorial filter fixture. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) { exit( 2 ); }
$input = json_decode( stream_get_contents( STDIN ), true );
if ( ! is_array( $input ) || ! preg_match( '/^[a-f0-9]{24}$/D', $input['marker'] ?? '' ) ) { exit( 2 ); }
add_filter( 'pre_wp_mail', '__return_false', PHP_INT_MAX );
add_filter( 'pre_http_request', static function () { return new WP_Error( 'blocked', 'Network blocked.' ); }, PHP_INT_MAX );
$slug = 'p10d-filter-' . $input['marker'];
$existing = get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'numberposts' => 10, 'meta_key' => '_pousta_p10d_fixture', 'meta_value' => $slug ) );
if ( 'cleanup' === $input['operation'] ) {
	foreach ( $existing as $post ) { if ( get_post_meta( $post->ID, '_pousta_p10d_fixture', true ) === $slug ) { wp_delete_post( $post->ID, true ); } }
	foreach ( array( 'category', 'post_tag' ) as $taxonomy ) { $term = get_term_by( 'slug', $slug, $taxonomy ); if ( $term && $term->name === $slug ) { wp_delete_term( $term->term_id, $taxonomy ); } }
	echo '{}'; return;
}
if ( 'create' !== $input['operation'] || $existing || term_exists( $slug, 'category' ) || term_exists( $slug, 'post_tag' ) ) { exit( 3 ); }
$created_terms = array(); $post = 0;
try {
	foreach ( array( 'category', 'post_tag' ) as $taxonomy ) {
		$term = wp_insert_term( $slug, $taxonomy, array( 'slug' => $slug ) );
		if ( is_wp_error( $term ) ) { throw new RuntimeException( 'Term fixture failed.' ); }
		$created_terms[ $taxonomy ] = $term['term_id'];
	}
	$post = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $slug . ' پوست', 'post_content' => 'Synthetic filter test.', 'post_author' => 0 ), true );
	if ( is_wp_error( $post ) || ! $post ) { throw new RuntimeException( 'Post fixture failed.' ); }
	add_post_meta( $post, '_pousta_p10d_fixture', $slug, true );
	wp_set_object_terms( $post, array( (int) $created_terms['category'] ), 'category' );
	wp_set_object_terms( $post, array( (int) $created_terms['post_tag'] ), 'post_tag' );
	echo wp_json_encode( array( 'slug' => $slug, 'category' => $created_terms['category'], 'tag' => $created_terms['post_tag'] ) );
} catch ( Throwable $error ) {
	if ( is_int( $post ) && $post ) { wp_delete_post( $post, true ); }
	foreach ( $created_terms as $taxonomy => $id ) { wp_delete_term( $id, $taxonomy ); }
	throw $error;
}

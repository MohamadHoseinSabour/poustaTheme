<?php
/** Local disposable post and user; existing public products are read-only. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) || ! function_exists( 'wc_get_products' ) ) { exit( 2 ); }
add_filter( 'pre_wp_mail', '__return_false', PHP_INT_MAX );
add_filter( 'pre_http_request', static function () { return new WP_Error( 'blocked', 'Test network blocked.' ); }, PHP_INT_MAX );
remove_all_actions( 'user_register' );
$marker = 'p10d-editorial-' . bin2hex( random_bytes( 10 ) );
$id = 0; $admin = 0; $draft = 0;
try {
	$admin = wp_insert_user( array( 'user_login' => $marker, 'user_pass' => wp_generate_password( 30 ), 'role' => 'administrator' ) );
	if ( is_wp_error( $admin ) ) { throw new RuntimeException( 'Test user failed.' ); }
	wp_set_current_user( $admin );
	$id = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'draft', 'post_title' => $marker ), true );
	$draft = wp_insert_post( array( 'post_type' => 'product', 'post_status' => 'draft', 'post_title' => $marker ), true );
	if ( is_wp_error( $id ) || is_wp_error( $draft ) ) { throw new RuntimeException( 'Test post failed.' ); }
	$products = wc_get_products( array( 'limit' => 30, 'status' => 'publish', 'return' => 'ids' ) );
	$eligible = array_values( array_filter( $products, 'pousta_is_public_product' ) );
	if ( ! $eligible ) { throw new RuntimeException( 'No existing eligible product for read-only selection.' ); }
	$_POST = array( 'pousta_editorial_products_nonce' => wp_create_nonce( 'pousta_editorial_products_' . $id ), 'pousta_editorial_products' => array( (string) $eligible[0], (string) $draft ) );
	pousta_editorial_save_products( $id );
	if ( (string) $eligible[0] !== get_post_meta( $id, 'pousta_related_products', true ) ) { throw new RuntimeException( 'Selection or inaccessible exclusion failed.' ); }
	$_POST['pousta_editorial_products_nonce'] = 'invalid';
	$_POST['pousta_editorial_products'] = array();
	pousta_editorial_save_products( $id );
	if ( (string) $eligible[0] !== get_post_meta( $id, 'pousta_related_products', true ) ) { throw new RuntimeException( 'Invalid nonce modified selection.' ); }
	$_POST['pousta_editorial_products_nonce'] = wp_create_nonce( 'pousta_editorial_products_' . $id );
	pousta_editorial_save_products( $id );
	if ( '' !== get_post_meta( $id, 'pousta_related_products', true ) ) { throw new RuntimeException( 'Removal failed.' ); }
	echo "Editorial selection: existing public product saved/reloaded, draft excluded, invalid nonce denied, removal passed.\n";
} finally {
	$_POST = array(); wp_set_current_user( 0 );
	foreach ( array( $id, $draft ) as $post_id ) { if ( is_int( $post_id ) && $post_id && get_the_title( $post_id ) === $marker ) { wp_delete_post( $post_id, true ); } }
	if ( is_int( $admin ) && $admin ) { require_once ABSPATH . 'wp-admin/includes/user.php'; $user = get_userdata( $admin ); if ( $user && $user->user_login === $marker ) { wp_delete_user( $admin ); } }
}

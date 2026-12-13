<?php
/** Local disposable role and private-record fixtures. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) { exit( 2 ); }
$input = json_decode( stream_get_contents( STDIN ), true );
if ( ! is_array( $input ) || ! preg_match( '/^[a-f0-9]{24}$/D', $input['marker'] ?? '' ) ) { exit( 2 ); }
add_filter( 'pre_wp_mail', '__return_false', PHP_INT_MAX );
add_filter( 'pre_http_request', static function () { return new WP_Error( 'blocked', 'Network blocked.' ); }, PHP_INT_MAX );
remove_all_actions( 'user_register' );
$prefix = 'p10drole-' . $input['marker'];
$posts = get_posts( array( 'post_type' => 'pousta_consultation', 'post_status' => 'private', 'numberposts' => 10, 'meta_key' => '_pousta_p10d_fixture', 'meta_value' => $prefix ) );
$roles = array( 'editor', 'author', 'shop_manager', 'customer', 'subscriber' );
if ( 'inspect' === $input['operation'] ) { echo wp_json_encode( array( 'records' => count( $posts ) ) ); return; }
if ( 'cleanup' === $input['operation'] ) {
	foreach ( $posts as $post ) { if ( $prefix === get_post_meta( $post->ID, '_pousta_p10d_fixture', true ) ) { wp_delete_post( $post->ID, true ); } }
	require_once ABSPATH . 'wp-admin/includes/user.php';
	foreach ( $roles as $role ) { $user = get_user_by( 'login', $prefix . '-' . $role ); if ( $user ) { wp_delete_user( $user->ID ); } }
	echo '{}'; return;
}
if ( 'create' !== $input['operation'] || ! empty( $posts ) || ! is_string( $input['password'] ?? null ) ) { exit( 3 ); }
foreach ( $roles as $role ) { if ( ! get_role( $role ) || get_user_by( 'login', $prefix . '-' . $role ) ) { exit( 3 ); } }
$ids = array(); $post = 0;
try {
	foreach ( $roles as $role ) {
		$id = wp_insert_user( array( 'user_login' => $prefix . '-' . $role, 'user_pass' => $input['password'], 'role' => $role ) );
		if ( is_wp_error( $id ) ) { throw new RuntimeException( 'User fixture failed.' ); }
		$ids[] = $id;
	}
	$post = wp_insert_post( array( 'post_type' => 'pousta_consultation', 'post_status' => 'private', 'post_title' => $prefix ), true );
	if ( is_wp_error( $post ) || ! $post ) { throw new RuntimeException( 'Record fixture failed.' ); }
	add_post_meta( $post, '_pousta_p10d_fixture', $prefix, true );
	add_post_meta( $post, '_pousta_consultation', array( 'name' => $prefix, 'mobile' => '+989910000001', 'concern' => 'synthetic private data', 'status' => 'pending', 'history' => array(), 'version' => 1 ), true );
	echo wp_json_encode( array( 'id' => $post, 'prefix' => $prefix ) );
} catch ( Throwable $error ) {
	if ( is_int( $post ) && $post ) { wp_delete_post( $post, true ); }
	require_once ABSPATH . 'wp-admin/includes/user.php';
	foreach ( $ids as $id ) { wp_delete_user( $id ); }
	throw $error;
}

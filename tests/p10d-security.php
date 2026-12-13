<?php
/** Local, disposable WordPress capability and XML-RPC regression. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) { exit( 2 ); }
add_filter( 'pre_wp_mail', '__return_false', PHP_INT_MAX );
add_filter( 'pre_http_request', static function () { return new WP_Error( 'blocked', 'Test network blocked.' ); }, PHP_INT_MAX );
remove_all_actions( 'user_register' );
$marker = 'p10d-' . bin2hex( random_bytes( 12 ) );
$password = bin2hex( random_bytes( 24 ) );
$users = array();
$post = 0;
try {
	$post = wp_insert_post( array( 'post_type' => 'pousta_consultation', 'post_status' => 'private', 'post_title' => $marker, 'post_author' => 0 ), true );
	if ( is_wp_error( $post ) || ! $post ) { throw new RuntimeException( 'Fixture post failed.' ); }
	add_post_meta( $post, '_pousta_consultation', array( 'name' => $marker ), true );
	require_once ABSPATH . WPINC . '/class-IXR.php';
	require_once ABSPATH . WPINC . '/class-wp-xmlrpc-server.php';
	foreach ( array( 'editor', 'author', 'shop_manager', 'customer', 'subscriber', 'administrator' ) as $role ) {
		if ( ! get_role( $role ) ) { throw new RuntimeException( 'Required role absent: ' . $role ); }
		$login = $marker . '-' . $role;
		$id = wp_insert_user( array( 'user_login' => $login, 'user_pass' => $password, 'role' => $role ) );
		if ( is_wp_error( $id ) ) { throw new RuntimeException( 'Fixture user failed.' ); }
		$users[] = $id;
		$allowed = 'administrator' === $role;
		if ( user_can( $id, 'manage_options' ) !== $allowed ) { throw new RuntimeException( $role . ' unrelated admin capability changed.' ); }
		foreach ( array( 'read_post', 'edit_post', 'delete_post' ) as $cap ) {
			if ( user_can( $id, $cap, $post ) !== $allowed ) { throw new RuntimeException( $role . ' incorrect ' . $cap ); }
		}
		foreach ( array( 'edit_post_meta', 'delete_post_meta' ) as $cap ) {
			if ( ! $allowed && user_can( $id, $cap, $post, '_pousta_consultation' ) ) { throw new RuntimeException( $role . ' incorrect ' . $cap ); }
		}
		wp_set_current_user( 0 );
		$xml = new wp_xmlrpc_server();
		$result = $xml->wp_getPost( array( 0, $login, $password, $post ) );
		if ( ! $allowed && ! is_a( $result, 'IXR_Error' ) ) { throw new RuntimeException( $role . ' XML-RPC exposed record.' ); }
	}
	echo "Native capabilities and XML-RPC: all five non-admin roles denied; admin allowed by capability.\n";
} finally {
	wp_set_current_user( 0 );
	if ( $post && ! is_wp_error( $post ) && get_the_title( $post ) === $marker ) { wp_delete_post( $post, true ); }
	require_once ABSPATH . 'wp-admin/includes/user.php';
	foreach ( $users as $id ) { $user = get_userdata( $id ); if ( $user && 0 === strpos( $user->user_login, $marker . '-' ) ) { wp_delete_user( $id ); } }
}

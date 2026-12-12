<?php
/** Isolated, loopback-only PHP development-server fixture. Never load in WAMP. */
if ( 'cli-server' !== PHP_SAPI || ! in_array( $_SERVER['REMOTE_ADDR'] ?? '', array( '127.0.0.1', '::1' ), true ) || ! getenv( 'POUSTA_HTTP_TEST_TOKEN' ) || ! getenv( 'POUSTA_HTTP_TEST_THEME' ) || ! hash_equals( getenv( 'POUSTA_HTTP_TEST_TOKEN' ), $_SERVER['HTTP_X_POUSTA_TEST_TOKEN'] ?? '' ) ) {
	http_response_code( 404 );
	exit;
}
define( 'POUSTA_HTTP_TEST_HARNESS', true );
define( 'POUSTA_LOCAL_OTP_TEST', true );
$_SERVER['REMOTE_ADDR'] = getenv( 'POUSTA_HTTP_TEST_IP' );
$filter = static function ( $name, $callback, $args = 1 ) {
	$GLOBALS['wp_filter'][ $name ][10][] = array( 'function' => $callback, 'accepted_args' => $args );
};
$filter( 'pre_option_home', static function () { return getenv( 'POUSTA_HTTP_TEST_HOME' ); } );
$filter( 'template_directory', static function () { return getenv( 'POUSTA_HTTP_TEST_THEME' ); } );
$filter( 'stylesheet_directory', static function () { return getenv( 'POUSTA_HTTP_TEST_THEME' ); } );
$filter( 'pre_wp_mail', static function () { return false; } );
$filter( 'pre_http_request', static function () { return new WP_Error( 'p09_test_blocked', 'Network blocked for isolated test.' ); } );
$filter( 'pousta_local_otp_test_delivery', static function ( $result, $phone, $code ) {
	return false !== file_put_contents( getenv( 'POUSTA_HTTP_TEST_SINK' ), $code, LOCK_EX );
}, 3 );
$filter( 'init', static function () {
	remove_all_actions( 'user_register' );
	remove_all_actions( 'wp_login' );
	add_action( 'wp_ajax_pousta_http_probe', static function () {
		$token = $_SERVER['HTTP_X_POUSTA_TEST_TOKEN'] ?? '';
		if ( ! is_string( $token ) || ! hash_equals( getenv( 'POUSTA_HTTP_TEST_TOKEN' ), $token ) ) { wp_die( '', '', 403 ); }
		wp_send_json_success( array( 'id' => get_current_user_id(), 'proof' => pousta_checkout_has_otp_proof(), 'nonce' => wp_create_nonce( 'wp_rest' ) ) );
	} );
	add_action( 'rest_api_init', static function () {
		register_rest_route( 'pousta-test/v1', '/session', array(
			'methods' => array( 'GET', 'POST' ),
			'permission_callback' => static function ( $request ) {
				$token = $request->get_header( 'x-pousta-test-token' );
				return is_user_logged_in() && is_string( $token ) && hash_equals( getenv( 'POUSTA_HTTP_TEST_TOKEN' ), $token );
			},
			'callback' => static function ( $request ) {
				if ( 'POST' === $request->get_method() ) { wp_logout(); return array( 'logged_out' => true ); }
				return array( 'id' => get_current_user_id(), 'proof' => pousta_checkout_has_otp_proof() );
			},
		) );
	} );
} );
$wp_root = getenv( 'POUSTA_HTTP_TEST_WP_ROOT' );
$path = parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
if ( '/wp5/wp-admin/admin-ajax.php' === $path ) {
	$_SERVER['SCRIPT_NAME'] = '/wp5/wp-admin/admin-ajax.php';
	$_SERVER['SCRIPT_FILENAME'] = $wp_root . '/wp-admin/admin-ajax.php';
	require $wp_root . '/wp-admin/admin-ajax.php';
} else {
	$_SERVER['SCRIPT_NAME'] = '/wp5/index.php';
	$_SERVER['SCRIPT_FILENAME'] = $wp_root . '/index.php';
	require $wp_root . '/index.php';
}

<?php
/** Isolated, loopback-only PHP development-server fixture. Never load in WAMP. */
if ( 'cli-server' !== PHP_SAPI || ! in_array( $_SERVER['REMOTE_ADDR'] ?? '', array( '127.0.0.1', '::1' ), true ) || ! getenv( 'POUSTA_HTTP_TEST_TOKEN' ) || ! getenv( 'POUSTA_HTTP_TEST_THEME' ) || ! hash_equals( getenv( 'POUSTA_HTTP_TEST_TOKEN' ), $_SERVER['HTTP_X_POUSTA_TEST_TOKEN'] ?? '' ) ) {
	http_response_code( 404 );
	exit;
}
define( 'POUSTA_HTTP_TEST_HARNESS', true );
define( 'POUSTA_LOCAL_OTP_TEST', true );
if ( getenv( 'POUSTA_HTTP_TEST_SITEURL' ) ) { define( 'COOKIEHASH', md5( getenv( 'POUSTA_HTTP_TEST_SITEURL' ) ) ); }
$_SERVER['REMOTE_ADDR'] = getenv( 'POUSTA_HTTP_TEST_IP' );
$filter = static function ( $name, $callback, $args = 1 ) {
	$GLOBALS['wp_filter'][ $name ][10][] = array( 'function' => $callback, 'accepted_args' => $args );
};
$filter( 'pre_option_home', static function () { return getenv( 'POUSTA_HTTP_TEST_HOME' ); } );
$filter( 'pre_option_siteurl', static function () { return 0 === strpos( $_SERVER['REQUEST_URI'] ?? '', '/wp5/wp-login.php' ) ? getenv( 'POUSTA_HTTP_TEST_HOME' ) : false; } );
$filter( 'template_directory', static function () { return getenv( 'POUSTA_HTTP_TEST_THEME' ); } );
$filter( 'stylesheet_directory', static function () { return getenv( 'POUSTA_HTTP_TEST_THEME' ); } );
$filter( 'template_directory_uri', static function () { return getenv( 'POUSTA_HTTP_TEST_HOME' ) . '/wp-content/themes/poustaTheme'; } );
$filter( 'stylesheet_directory_uri', static function () { return getenv( 'POUSTA_HTTP_TEST_HOME' ) . '/wp-content/themes/poustaTheme'; } );
$filter( 'pre_wp_mail', static function () { return false; } );
$filter( 'pre_http_request', static function () { return new WP_Error( 'p09_test_blocked', 'Network blocked for isolated test.' ); } );
if ( '1' === getenv( 'POUSTA_HTTP_TEST_PURCHASE' ) ) {
	$marker = getenv( 'POUSTA_HTTP_TEST_ORDER_MARKER' );
	if ( ! preg_match( '/^[a-f0-9]{32}$/D', $marker ?: '' ) ) { http_response_code( 404 ); exit; }
	$filter( 'pre_option_woocommerce_cod_settings', static function () { return array( 'enabled' => 'yes', 'title' => 'پرداخت آفلاین آزمایشی', 'enable_for_methods' => array() ); } );
	$filter( 'woocommerce_webhook_should_deliver', '__return_false' );
	$filter( 'woocommerce_defer_transactional_emails', '__return_false' );
	$filter( 'woocommerce_available_payment_gateways', static function ( $gateways ) { return isset( $gateways['cod'] ) ? array( 'cod' => $gateways['cod'] ) : array(); } );
	$filter( 'wp_loaded', static function () use ( $marker ) {
		$blocked = array( 'PW\\PWSMS\\Orders', 'PersianWooCommerce\\Services\\AppNotificationService' );
		$hooks = array( 'woocommerce_checkout_order_created', 'woocommerce_checkout_order_processed', 'woocommerce_order_status_changed', 'woocommerce_new_order' );
		foreach ( $hooks as $hook ) {
			global $wp_filter;
			foreach ( $wp_filter[ $hook ]->callbacks ?? array() as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					$fn = $callback['function'];
					if ( is_array( $fn ) && is_object( $fn[0] ) && in_array( get_class( $fn[0] ), $blocked, true ) ) { remove_action( $hook, $fn, $priority ); }
				}
			}
		}
		$assert_shield = static function () use ( $hooks, $blocked ) {
			global $wp_filter;
			if ( ! has_filter( 'pre_wp_mail' ) || ! has_filter( 'pre_http_request' ) || ! has_filter( 'woocommerce_webhook_should_deliver', '__return_false' ) ) { throw new RuntimeException( 'Test outbound shield missing.' ); }
			foreach ( $hooks as $hook ) {
				foreach ( $wp_filter[ $hook ]->callbacks ?? array() as $callbacks ) {
					foreach ( $callbacks as $callback ) {
						$fn = $callback['function'];
						if ( is_array( $fn ) && is_object( $fn[0] ) && in_array( get_class( $fn[0] ), $blocked, true ) ) { throw new RuntimeException( 'Test notification callback present.' ); }
					}
				}
			}
		};
		add_action( 'woocommerce_before_checkout_process', $assert_shield, 0 );
		add_action( 'woocommerce_new_order', static function ( $id, $order ) use ( $marker, $assert_shield ) {
			$assert_shield();
			if ( ! pousta_checkout_has_otp_proof() || get_current_user_id() !== $order->get_customer_id() ) { throw new RuntimeException( 'Unverified fixture order refused.' ); }
			$order->update_meta_data( '_pousta_p09d_test', $marker );
			$order->save();
		}, 1, 2 );
		add_action( 'woocommerce_checkout_create_order', static function ( $order ) use ( $marker, $assert_shield ) {
			$assert_shield();
			if ( ! pousta_checkout_has_otp_proof() ) { throw new RuntimeException( 'Unverified fixture order refused.' ); }
			$order->update_meta_data( '_pousta_p09d_test', $marker );
		}, 1 );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', static function ( $order ) use ( $marker, $assert_shield ) {
			$assert_shield();
			if ( ! pousta_checkout_has_otp_proof() || get_current_user_id() !== $order->get_customer_id() ) { throw new RuntimeException( 'Unverified fixture draft refused.' ); }
			$order->update_meta_data( '_pousta_p09d_test', $marker );
			$order->save();
		}, 0 );
	} );
}
$filter( 'pousta_local_otp_test_delivery', static function ( $result, $phone, $code ) {
	if ( file_exists( getenv( 'POUSTA_HTTP_TEST_SINK' ) . '.fail' ) ) { return false; }
	return false !== file_put_contents( getenv( 'POUSTA_HTTP_TEST_SINK' ), $code, LOCK_EX );
}, 3 );
$filter( 'init', static function () {
	remove_all_actions( 'user_register' );
	remove_all_actions( 'wp_login' );
	if ( function_exists( 'wc_user_logged_in' ) ) { add_action( 'wp_login', 'wc_user_logged_in', 10, 2 ); }
	add_action( 'wp_ajax_pousta_http_probe', static function () {
		$token = $_SERVER['HTTP_X_POUSTA_TEST_TOKEN'] ?? '';
		if ( ! is_string( $token ) || ! hash_equals( getenv( 'POUSTA_HTTP_TEST_TOKEN' ), $token ) ) { wp_die( '', '', 403 ); }
		wp_send_json_success( array( 'id' => get_current_user_id(), 'proof' => pousta_checkout_has_otp_proof(), 'nonce' => wp_create_nonce( 'wp_rest' ), 'checkout_nonce' => wp_create_nonce( 'woocommerce-process_checkout' ), 'account_nonce' => wp_create_nonce( 'save_account_details' ), 'address_nonce' => wp_create_nonce( 'woocommerce-edit_address' ), 'payment_nonce' => wp_create_nonce( 'woocommerce-add-payment-method' ), 'display' => wp_get_current_user()->display_name, 'billing_country' => get_user_meta( get_current_user_id(), 'billing_country', true ) ) );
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
$asset_roots = array(
	'/wp5/wp-content/themes/poustaTheme/' => getenv( 'POUSTA_HTTP_TEST_THEME' ) . '/',
	'/wp5/wp-content/plugins/' => $wp_root . '/wp-content/plugins/',
	'/wp5/wp-includes/' => $wp_root . '/wp-includes/',
);
foreach ( $asset_roots as $prefix => $directory ) {
	if ( 0 !== strpos( $path, $prefix ) ) { continue; }
	$root = realpath( $directory );
	$file = realpath( $directory . substr( $path, strlen( $prefix ) ) );
	$extension = strtolower( pathinfo( $file ?: '', PATHINFO_EXTENSION ) );
	$types = array( 'css' => 'text/css', 'js' => 'application/javascript', 'woff' => 'font/woff', 'woff2' => 'font/woff2', 'svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg' );
	if ( $root && $file && 0 === strpos( $file, $root . DIRECTORY_SEPARATOR ) && isset( $types[ $extension ] ) ) {
		header( 'Content-Type: ' . $types[ $extension ] );
		readfile( $file );
		exit;
	}
	http_response_code( 404 );
	exit;
}
if ( '/wp5/wp-login.php' === $path ) {
	$_SERVER['SCRIPT_NAME'] = '/wp5/wp-login.php';
	$_SERVER['SCRIPT_FILENAME'] = $wp_root . '/wp-login.php';
	require $wp_root . '/wp-login.php';
} elseif ( '/wp5/wp-admin/admin-ajax.php' === $path ) {
	$_SERVER['SCRIPT_NAME'] = '/wp5/wp-admin/admin-ajax.php';
	$_SERVER['SCRIPT_FILENAME'] = $wp_root . '/wp-admin/admin-ajax.php';
	require $wp_root . '/wp-admin/admin-ajax.php';
} else {
	$_SERVER['SCRIPT_NAME'] = '/wp5/index.php';
	$_SERVER['SCRIPT_FILENAME'] = $wp_root . '/index.php';
	require $wp_root . '/index.php';
}

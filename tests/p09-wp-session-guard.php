<?php
/** Explicit local WP-CLI integration test for the session checkout guard.
 *
 * Creates and deletes one uniquely named disposable customer. No order is made.
 */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
	throw new RuntimeException( 'Local WP-CLI only.' );
}
if ( ! function_exists( 'pousta_checkout_has_otp_proof' ) ) {
	throw new RuntimeException( 'Pousta theme must be active.' );
}
require_once ABSPATH . 'wp-admin/includes/user.php';
add_filter( 'pre_wp_mail', '__return_false', PHP_INT_MAX );
add_filter( 'pre_http_request', static function () {
	return new WP_Error( 'pousta_test_blocked', 'Network blocked for this test.' );
}, PHP_INT_MAX );
// No registration extension hooks or notifications in this synthetic test.
remove_all_actions( 'user_register' );
$name = 'pousta-p09-guard-' . bin2hex( random_bytes( 12 ) );
$id = wp_insert_user( array( 'user_login' => $name, 'user_pass' => wp_generate_password( 40 ), 'user_email' => '', 'role' => 'customer' ) );
if ( is_wp_error( $id ) ) {
	throw new RuntimeException( 'Could not create disposable test user.' );
}
$cleanup = false;
$identity = bin2hex( random_bytes( 32 ) );
$tables = pousta_otp_tables();
$original_key_id = get_option( 'pousta_otp_identity_key_id', '' );
$original_env = getenv( 'POUSTA_OTP_IDENTITY_KEY' );
if ( '' === $original_key_id && false === $original_env ) { putenv( 'POUSTA_OTP_IDENTITY_KEY=' . bin2hex( random_bytes( 32 ) ) ); }
try {
	if ( ! pousta_otp_install() || '' === pousta_otp_identity_key() || 1 !== $GLOBALS['wpdb']->insert( $tables['identity'], array( 'phone' => $identity, 'user_id' => $id, 'key_version' => 1 ) ) ) {
		throw new RuntimeException( 'Disposable identity creation failed.' );
	}
	$manager = WP_Session_Tokens::get_instance( $id );
	$until = time() + 300;
	$token = $manager->create( $until );
	wp_set_current_user( $id );
	$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $id, $until, 'logged_in', $token );
	if ( pousta_checkout_has_otp_proof() ) {
		throw new RuntimeException( 'Unverified session passed.' );
	}
	try {
		pousta_checkout_require_authentication();
		throw new RuntimeException( 'Password-only classic checkout passed.' );
	} catch ( Exception $error ) {
		if ( 'Password-only classic checkout passed.' === $error->getMessage() ) { throw $error; }
	}
	if ( ! is_wp_error( pousta_store_checkout_require_authentication( null, null, new WP_REST_Request( 'POST', '/wc/store/v1/checkout' ) ) ) ) {
		throw new RuntimeException( 'Password-only Store API checkout passed.' );
	}
	$session = $manager->get( $token );
	$session['pousta_otp_until'] = time() + 60;
	$session['pousta_otp_identity'] = bin2hex( random_bytes( 32 ) );
	$manager->update( $token, $session );
	if ( pousta_checkout_has_otp_proof() ) {
		throw new RuntimeException( 'Mismatched identity passed.' );
	}
	$session['pousta_otp_identity'] = $identity;
	$manager->update( $token, $session );
	if ( ! pousta_checkout_has_otp_proof() ) {
		throw new RuntimeException( 'Verified session failed.' );
	}
	$session['pousta_otp_until'] = time() - 1;
	$manager->update( $token, $session );
	if ( pousta_checkout_has_otp_proof() ) {
		throw new RuntimeException( 'Expired proof passed.' );
	}
	$session['pousta_otp_until'] = time() + 60;
	$manager->update( $token, $session );
	$other = $manager->create( $until );
	$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $id, $until, 'logged_in', $other );
	if ( pousta_checkout_has_otp_proof() ) {
		throw new RuntimeException( 'Other session passed.' );
	}
	$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $id, $until, 'logged_in', $token );
	$manager->destroy( $token );
	if ( pousta_checkout_has_otp_proof() ) {
		throw new RuntimeException( 'Revoked session passed.' );
	}
	echo "Native WP session checks: 4 passed.\n";
} finally {
	wp_set_current_user( 0 );
	unset( $_COOKIE[ LOGGED_IN_COOKIE ] );
	$GLOBALS['wpdb']->delete( $tables['identity'], array( 'phone' => $identity, 'user_id' => $id ) );
	if ( '' === $original_key_id ) { delete_option( 'pousta_otp_identity_key_id' ); }
	if ( false === $original_env ) { putenv( 'POUSTA_OTP_IDENTITY_KEY' ); } else { putenv( 'POUSTA_OTP_IDENTITY_KEY=' . $original_env ); }
	$cleanup = wp_delete_user( $id );
	if ( ! $cleanup ) {
		fwrite( STDERR, "Disposable user cleanup failed.\n" );
	}
}
if ( ! $cleanup ) {
	throw new RuntimeException( 'Test cleanup failed.' );
}

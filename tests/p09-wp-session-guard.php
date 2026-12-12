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
try {
	$manager = WP_Session_Tokens::get_instance( $id );
	$until = time() + 300;
	$token = $manager->create( $until );
	wp_set_current_user( $id );
	$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $id, $until, 'logged_in', $token );
	if ( pousta_checkout_has_otp_proof() ) {
		throw new RuntimeException( 'Unverified session passed.' );
	}
	$session = $manager->get( $token );
	$session['pousta_otp_until'] = time() + 60;
	$manager->update( $token, $session );
	if ( ! pousta_checkout_has_otp_proof() ) {
		throw new RuntimeException( 'Verified session failed.' );
	}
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
	$cleanup = wp_delete_user( $id );
	if ( ! $cleanup ) {
		fwrite( STDERR, "Disposable user cleanup failed.\n" );
	}
}
if ( ! $cleanup ) {
	throw new RuntimeException( 'Test cleanup failed.' );
}

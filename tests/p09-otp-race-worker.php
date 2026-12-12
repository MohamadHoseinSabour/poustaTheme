<?php
/** Invoked by the local integration test with private input over stdin. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'local' !== wp_get_environment_type() || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
	exit( 2 );
}
add_filter( 'pre_wp_mail', '__return_false', PHP_INT_MAX );
add_filter( 'pre_http_request', static function () { return new WP_Error( 'blocked', 'Local test network blocked.' ); }, PHP_INT_MAX );
remove_all_actions( 'user_register' );
remove_all_actions( 'wp_login' );
$input = json_decode( stream_get_contents( STDIN ), true );
if ( ! is_array( $input ) ) { exit( 2 ); }
$ok = pousta_otp_verify_code( $input['phone'], $input['code'], $input['flow'], $input['ip'] );
echo $ok ? 'success' : 'rejected';

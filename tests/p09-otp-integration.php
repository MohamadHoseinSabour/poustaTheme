<?php
/** Explicit WP-CLI-only local OTP lifecycle test. No real SMS or order. */
set_exception_handler( static function ( $error ) { fwrite( STDERR, 'OTP test failure: ' . $error->getMessage() . "\n" ); exit( 1 ); } );
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) || 'local' !== wp_get_environment_type() ) {
	throw new RuntimeException( 'Local WP-CLI with WP_ENVIRONMENT_TYPE=local required.' );
}
define( 'POUSTA_LOCAL_OTP_TEST', true );
require_once ABSPATH . 'wp-admin/includes/user.php';
add_filter( 'pre_wp_mail', '__return_false', PHP_INT_MAX );
add_filter( 'pre_http_request', static function () { return new WP_Error( 'blocked', 'Local test network blocked.' ); }, PHP_INT_MAX );
remove_all_actions( 'user_register' );
remove_all_actions( 'wp_login' );
$GLOBALS['p09_code'] = '';
$GLOBALS['p09_deliver'] = true;
add_filter( 'pousta_local_otp_test_delivery', static function ( $result, $phone, $code ) {
	$GLOBALS['p09_code'] = $code;
	return $GLOBALS['p09_deliver'];
}, 10, 3 );
$GLOBALS['p09_cookie'] = '';
add_action( 'set_logged_in_cookie', static function ( $cookie ) { $GLOBALS['p09_cookie'] = $cookie; }, 10, 1 );
function p09_check( $condition, $label ) {
	if ( ! $condition ) { throw new RuntimeException( $label ); }
}
function p09_logout() {
	wp_set_current_user( 0 );
	unset( $_COOKIE[ LOGGED_IN_COOKIE ] );
}
function p09_rest( $method, $route, $body = null, $csrf = '' ) {
	$request = new WP_REST_Request( $method, $route );
	$request->set_header( 'Origin', 'http://localhost' );
	if ( $csrf ) { $request->set_header( 'X-Pousta-Flow', $csrf ); }
	if ( null !== $body ) {
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( wp_json_encode( $body ) );
	}
	return rest_do_request( $request );
}
global $wpdb;
p09_check( pousta_otp_install(), 'Schema installation failed.' );
$original_key_id = get_option( 'pousta_otp_identity_key_id', '' );
$original_env = getenv( 'POUSTA_OTP_IDENTITY_KEY' );
if ( '' === $original_key_id && false === $original_env ) {
	putenv( 'POUSTA_OTP_IDENTITY_KEY=' . bin2hex( random_bytes( 32 ) ) );
}
p09_check( '' !== pousta_otp_identity_key(), 'Identity key unavailable or legacy migration required.' );
$test_key = getenv( 'POUSTA_OTP_IDENTITY_KEY' );
$tables = pousta_otp_tables();
$ip = '198.18.0.17';
$_SERVER['REMOTE_ADDR'] = $ip;
$phones = array();
for ( $i = 0; $i < 7; ++$i ) {
	do { $candidate = '099' . str_pad( (string) random_int( 0, 99999999 ), 8, '0', STR_PAD_LEFT ); } while ( pousta_otp_legacy_collision( pousta_normalize_mobile( $candidate ) ) );
	$phones[] = $candidate;
}
$flows = array();
$users = array();
$legacy_id = 0;
$salt_filter = null;
$initial_users = array_map( 'intval', get_users( array( 'fields' => 'ID' ) ) );
$other_ip = '198.18.0.18';
$unexpected_hash = bin2hex( random_bytes( 32 ) );
$legacy_key_hash = bin2hex( random_bytes( 32 ) );
$prune_hash = bin2hex( random_bytes( 32 ) );
$prune_flow = bin2hex( random_bytes( 32 ) );
try {
	$flow = bin2hex( random_bytes( 32 ) );
	$flows[] = $flow;
	$_COOKIE['pousta_otp_flow'] = $flow;
	$csrf_response = p09_rest( 'GET', '/pousta/v1/otp/flow' );
	p09_check( 200 === $csrf_response->get_status(), 'Flow endpoint failed.' );
	$csrf = $csrf_response->get_data()['token'];
	p09_check( in_array( p09_rest( 'POST', '/pousta/v1/otp/request', array( 'phone' => $phones[0] ) )->get_status(), array( 401, 403 ), true ), 'Missing CSRF accepted.' );
	$cross = new WP_REST_Request( 'POST', '/pousta/v1/otp/request' );
	$cross->set_header( 'Origin', 'http://attacker.invalid' );
	$cross->set_header( 'X-Pousta-Flow', $csrf );
	p09_check( in_array( rest_do_request( $cross )->get_status(), array( 401, 403 ), true ), 'Cross-origin request accepted.' );
	$request_response = p09_rest( 'POST', '/pousta/v1/otp/request', array( 'phone' => $phones[0] ), $csrf );
	p09_check( 200 === $request_response->get_status() && array( 'success' => true ) === $request_response->get_data(), 'Fake request failed or exposed extra data.' );
	$code = $GLOBALS['p09_code'];
	p09_check( ! pousta_otp_request_code( $phones[0], $flow, $ip ), 'Resend cooldown bypassed.' );
	p09_check( ! pousta_otp_request_code( $phones[0], bin2hex( random_bytes( 32 ) ), $ip ), 'Phone cooldown bypassed by changing flows.' );
	$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE flow=%s', $tables['challenge'], pousta_otp_hash( 'flow', $flow ) ), ARRAY_A );
	p09_check( is_array( $row ) && ! in_array( $code, $row, true ) && ! in_array( $phones[0], $row, true ), 'Plaintext OTP or phone persisted.' );
	p09_check( 400 === p09_rest( 'POST', '/pousta/v1/otp/verify', array( 'phone' => $phones[0], 'code' => '999999' === $code ? '000000' : '999999' ), $csrf )->get_status(), 'Wrong code accepted.' );
	p09_check( 200 === p09_rest( 'POST', '/pousta/v1/otp/verify', array( 'phone' => $phones[0], 'code' => $code ), $csrf )->get_status(), 'Valid code rejected.' );
	$first_id = get_current_user_id();
	$users[] = $first_id;
	$_COOKIE[ LOGGED_IN_COOKIE ] = $GLOBALS['p09_cookie'];
	p09_check( pousta_checkout_has_otp_proof(), 'Genuine OTP session failed checkout guard.' );
	pousta_checkout_require_authentication();
	p09_check( null === pousta_store_checkout_require_authentication( null, null, new WP_REST_Request( 'POST', '/wc/store/v1/checkout' ) ), 'Verified session was rejected by Store API guard.' );
	$identity_hash = pousta_otp_identity_hash( pousta_normalize_mobile( $phones[0] ) );
	$auth_hash_before = pousta_otp_hash( 'test-salt', 'rotation' );
	$salt_filter = static function ( $salt, $scheme ) { return 'auth' === $scheme ? $salt . '-synthetic-rotation' : $salt; };
	add_filter( 'salt', $salt_filter, 10, 2 );
	p09_check( $auth_hash_before !== pousta_otp_hash( 'test-salt', 'rotation' ), 'Authentication salt simulation did not change.' );
	p09_check( $identity_hash === pousta_otp_identity_hash( pousta_normalize_mobile( $phones[0] ) ) && pousta_otp_identity_valid( $first_id, $identity_hash ), 'WordPress salt rotation changed identity.' );
	$rotated_user = pousta_otp_customer( pousta_normalize_mobile( $phones[0] ) );
	p09_check( $rotated_user && $first_id === $rotated_user->ID, 'Salt rotation created or disconnected a customer.' );
	remove_filter( 'salt', $salt_filter, 10 );
	$active_key = getenv( 'POUSTA_OTP_IDENTITY_KEY' );
	putenv( 'POUSTA_OTP_IDENTITY_KEY' );
	p09_check( '' === pousta_otp_identity_hash( pousta_normalize_mobile( $phones[0] ) ), 'Missing identity key did not fail closed.' );
	putenv( 'POUSTA_OTP_IDENTITY_KEY=' . bin2hex( random_bytes( 32 ) ) );
	p09_check( '' === pousta_otp_identity_hash( pousta_normalize_mobile( $phones[0] ) ) && ! pousta_otp_customer( pousta_normalize_mobile( $phones[0] ) ), 'Wrong identity key did not fail closed.' );
	putenv( 'POUSTA_OTP_IDENTITY_KEY=' . $active_key );
	p09_check( 1 === $wpdb->insert( $tables['identity'], array( 'phone' => $legacy_key_hash, 'user_id' => 0, 'key_version' => 0 ) ), 'Legacy key fixture failed.' );
	p09_check( '' === pousta_otp_identity_hash( pousta_normalize_mobile( $phones[0] ) ), 'Legacy identity did not require migration.' );
	p09_check( 1 === (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE phone=%s AND key_version=0', $tables['identity'], $legacy_key_hash ) ), 'Legacy identity was changed or removed.' );
	$wpdb->delete( $tables['identity'], array( 'phone' => $legacy_key_hash, 'user_id' => 0 ) );
	if ( '' === $original_key_id ) {
		$fingerprint = get_option( 'pousta_otp_identity_key_id' );
		delete_option( 'pousta_otp_identity_key_id' );
		p09_check( '' === pousta_otp_identity_hash( pousta_normalize_mobile( $phones[0] ) ), 'Missing key fingerprint with existing identity did not fail closed.' );
		add_option( 'pousta_otp_identity_key_id', $fingerprint, '', false );
	}
	$wpdb->delete( $tables['identity'], array( 'phone' => $identity_hash, 'user_id' => $first_id ) );
	p09_check( ! pousta_checkout_has_otp_proof(), 'Removed identity did not revoke proof.' );
	p09_check( 1 === $wpdb->insert( $tables['identity'], array( 'phone' => $identity_hash, 'user_id' => $first_id, 'key_version' => 1 ) ), 'Could not restore disposable identity.' );
	p09_check( pousta_checkout_has_otp_proof(), 'Restored identity proof failed.' );
	$manager = WP_Session_Tokens::get_instance( $first_id );
	$first_token = wp_get_session_token();
	$unrelated = $manager->create( time() + 300 );
	$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $first_id, time() + 300, 'logged_in', $unrelated );
	p09_check( ! pousta_checkout_has_otp_proof(), 'Unrelated native session accepted.' );
	$_COOKIE[ LOGGED_IN_COOKIE ] = $GLOBALS['p09_cookie'];
	wp_logout();
	p09_check( ! pousta_checkout_has_otp_proof(), 'Revoked native session accepted.' );
	p09_check( ! $manager->get( $first_token ), 'Logout did not revoke native session.' );
	p09_logout();
	p09_check( ! pousta_otp_verify_code( $phones[0], $code, $flow, $ip ), 'Replay accepted.' );
	$wpdb->update( $tables['challenge'], array( 'sent_at' => time() - 61 ), array( 'flow' => pousta_otp_hash( 'flow', $flow ) ) );
	p09_check( pousta_otp_request_code( $phones[0], $flow, $ip ), 'Resend failed.' );
	$new_code = $GLOBALS['p09_code'];
	if ( $code !== $new_code ) { p09_check( ! pousta_otp_verify_code( $phones[0], $code, $flow, $ip ), 'Old code accepted after resend.' ); }
	p09_check( pousta_otp_verify_code( $phones[0], $new_code, $flow, $ip ), 'Returning login failed.' );
	p09_check( $first_id === get_current_user_id(), 'Returning login created a different customer.' );
	p09_logout();
	$flow2 = bin2hex( random_bytes( 32 ) ); $flows[] = $flow2;
	p09_check( pousta_otp_request_code( $phones[1], $flow2, $ip ), 'Expiration fixture failed.' );
	$expired = $GLOBALS['p09_code'];
	$wpdb->update( $tables['challenge'], array( 'expires' => time() - 1 ), array( 'flow' => pousta_otp_hash( 'flow', $flow2 ) ) );
	p09_check( ! pousta_otp_verify_code( $phones[1], $expired, $flow2, $ip ), 'Expired code accepted.' );
	$flow3 = bin2hex( random_bytes( 32 ) ); $flows[] = $flow3;
	p09_check( pousta_otp_request_code( $phones[2], $flow3, $ip ), 'Attempts fixture failed.' );
	$actual = $GLOBALS['p09_code']; $wrong = '999999' === $actual ? '000000' : '999999';
	for ( $i = 0; $i < 5; ++$i ) { p09_check( ! pousta_otp_verify_code( $phones[2], $wrong, $flow3, $ip ), 'Wrong code accepted.' ); }
	p09_check( ! pousta_otp_verify_code( $phones[2], $actual, $flow3, $ip ), 'Attempt cap bypassed.' );
	$wpdb->update( $tables['challenge'], array( 'sent_at' => time() - 61 ), array( 'flow' => pousta_otp_hash( 'flow', $flow3 ) ) );
	p09_check( pousta_otp_request_code( $phones[2], $flow3, $ip ), 'Verification rate resend fixture failed.' );
	$resent_code = $GLOBALS['p09_code'];
	for ( $i = 6; $i < 25; ++$i ) { p09_check( pousta_otp_rate( 'verify-phone', pousta_normalize_mobile( $phones[2] ), 25 ), 'Verification limit triggered early.' ); }
	p09_check( ! pousta_otp_verify_code( $phones[2], $resent_code, $flow3, $ip ), 'Resend reset aggregate verification limit.' );
	$flow4 = bin2hex( random_bytes( 32 ) ); $flows[] = $flow4;
	$GLOBALS['p09_deliver'] = false;
	p09_check( ! pousta_otp_request_code( $phones[3], $flow4, $ip ), 'Failed provider accepted.' );
	p09_check( ! pousta_otp_verify_code( $phones[3], $GLOBALS['p09_code'], $flow4, $ip ), 'Failed delivery challenge usable.' );
	$GLOBALS['p09_deliver'] = true;
	$legacy_id = wp_insert_user( array( 'user_login' => 'p09_legacy_' . bin2hex( random_bytes( 8 ) ), 'user_pass' => wp_generate_password( 40 ), 'role' => 'administrator' ) );
	p09_check( ! is_wp_error( $legacy_id ), 'Legacy fixture failed.' );
	update_user_meta( $legacy_id, 'billing_phone', $phones[4] );
	$flow5 = bin2hex( random_bytes( 32 ) ); $flows[] = $flow5;
	p09_check( pousta_otp_request_code( $phones[4], $flow5, $ip ), 'Collision fixture failed.' );
	wp_set_current_user( $legacy_id );
	p09_check( ! pousta_otp_verify_code( $phones[4], $GLOBALS['p09_code'], $flow5, $ip ) && $legacy_id === get_current_user_id(), 'Privileged session was changed.' );
	p09_logout();
	p09_check( ! pousta_otp_verify_code( $phones[4], $GLOBALS['p09_code'], $flow5, $ip ), 'Legacy administrator collision accepted.' );
	$legacy_user = get_user_by( 'id', $legacy_id );
	$legacy_user->set_role( 'customer' );
	$legacy_user->add_cap( 'manage_options' );
	p09_check( ! pousta_otp_customer_eligible( $legacy_user ), 'Customer with privileged capability accepted.' );
	$legacy_user->remove_cap( 'manage_options' );
	update_user_meta( $legacy_id, 'contact_phone', 'unrecognized-test-value' );
	p09_check( ! pousta_otp_legacy_collision( pousta_normalize_mobile( $phones[6] ) ), 'Unrelated malformed phone blocked authentication.' );
	update_user_meta( $legacy_id, 'contact_phone', $phones[6] . ' ext 42' );
	p09_check( pousta_otp_legacy_collision( pousta_normalize_mobile( $phones[6] ) ), 'Potentially matching malformed phone was ignored.' );
	update_user_meta( $legacy_id, 'contact_phone', substr( $phones[6], -8 ) );
	p09_check( pousta_otp_legacy_collision( pousta_normalize_mobile( $phones[6] ) ), 'Ambiguous matching phone fragment was ignored.' );
	delete_user_meta( $legacy_id, 'contact_phone' );
	$wpdb->update( $tables['challenge'], array( 'sent_at' => time() - 61 ), array( 'flow' => pousta_otp_hash( 'flow', $flow5 ) ) );
	p09_check( pousta_otp_request_code( $phones[4], $flow5, $ip ), 'Legacy customer fixture resend failed.' );
	p09_check( ! pousta_otp_verify_code( $phones[4], $GLOBALS['p09_code'], $flow5, $ip ), 'Unverified customer phone was linked.' );
	$flow6 = bin2hex( random_bytes( 32 ) ); $flows[] = $flow6;
	for ( $i = 0; $i < 5; ++$i ) {
		p09_check( pousta_otp_request_code( $phones[5], $flow6, $ip ), 'Allowed phone request failed.' );
		$wpdb->update( $tables['challenge'], array( 'sent_at' => time() - 61 ), array( 'flow' => pousta_otp_hash( 'flow', $flow6 ) ) );
	}
	p09_check( ! pousta_otp_request_code( $phones[5], $flow6, $ip ), 'Phone send rate limit bypassed.' );
	for ( $i = 0; $i < 20; ++$i ) { p09_check( pousta_otp_rate( 'send-ip', $other_ip, 20 ), 'IP limit triggered early.' ); }
	$before = $GLOBALS['p09_code'];
	p09_check( ! pousta_otp_request_code( $phones[6], bin2hex( random_bytes( 32 ) ), $other_ip ) && $before === $GLOBALS['p09_code'], 'IP limit did not block delivery.' );
	$flow7 = bin2hex( random_bytes( 32 ) ); $flows[] = $flow7;
	p09_check( pousta_otp_request_code( $phones[6], $flow7, $ip ), 'Race fixture failed.' );
	$payload = wp_json_encode( array( 'phone' => $phones[6], 'code' => $GLOBALS['p09_code'], 'flow' => $flow7, 'ip' => $ip ) );
	$phar = getenv( 'POUSTA_WP_CLI_PHAR' ) ?: 'X:/apps/wamp/bin/wp-cli/wp-cli.phar';
	$command = array( PHP_BINARY, $phar, '--path=' . ABSPATH, 'eval-file', __DIR__ . '/p09-otp-race-worker.php' );
	$spec = array( array( 'pipe', 'r' ), array( 'pipe', 'w' ), array( 'pipe', 'w' ) );
	$workers = array();
	for ( $i = 0; $i < 2; ++$i ) {
		$process = proc_open( $command, $spec, $pipes );
		p09_check( is_resource( $process ), 'Race worker failed to start.' );
		fwrite( $pipes[0], $payload ); fclose( $pipes[0] );
		$workers[] = array( $process, $pipes );
	}
	$outcomes = array();
	foreach ( $workers as $worker ) {
		$outcomes[] = stream_get_contents( $worker[1][1] );
		$error = stream_get_contents( $worker[1][2] );
		fclose( $worker[1][1] ); fclose( $worker[1][2] );
		p09_check( 0 === proc_close( $worker[0] ) && '' === $error, 'Race worker failed.' );
	}
	sort( $outcomes );
	p09_check( array( 'rejected', 'success' ) === $outcomes, 'Concurrent challenge consumption was not single-use.' );
	$race_id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT user_id FROM %i WHERE phone=%s', $tables['identity'], pousta_otp_identity_hash( pousta_normalize_mobile( $phones[6] ) ) ) );
	if ( $race_id ) { $users[] = $race_id; }
	p09_check( $race_id > 0, 'Concurrent registration did not create identity.' );
	$old_suppress = $wpdb->suppress_errors( true );
	$duplicate = $wpdb->insert( $tables['identity'], array( 'phone' => pousta_otp_identity_hash( pousta_normalize_mobile( $phones[6] ) ), 'user_id' => $first_id, 'key_version' => 1 ) );
	$duplicate_owner = $wpdb->insert( $tables['identity'], array( 'phone' => $unexpected_hash, 'user_id' => $first_id, 'key_version' => 1 ) );
	$wpdb->suppress_errors( $old_suppress );
	p09_check( false === $duplicate, 'Duplicate identity database constraint failed.' );
	p09_check( false === $duplicate_owner, 'Duplicate customer identity database constraint failed.' );
	p09_check( (bool) wp_next_scheduled( 'pousta_otp_cleanup' ), 'Expiry cleanup was not scheduled.' );
	$old_prefix = $wpdb->prefix;
	$wpdb->prefix = $old_prefix . 'p09tmp_' . bin2hex( random_bytes( 4 ) ) . '_';
	$temp_tables = pousta_otp_tables();
	try {
		p09_check( false !== $wpdb->query( $wpdb->prepare( 'CREATE TEMPORARY TABLE %i (bucket_key CHAR(64), bucket BIGINT, amount INT)', $temp_tables['rate'] ) ), 'Temporary rate table failed.' );
		p09_check( false !== $wpdb->query( $wpdb->prepare( 'CREATE TEMPORARY TABLE %i (flow CHAR(64), expires BIGINT)', $temp_tables['challenge'] ) ), 'Temporary challenge table failed.' );
		$wpdb->insert( $temp_tables['rate'], array( 'bucket_key' => $prune_hash, 'bucket' => (int) floor( time() / 3600 ) - 3, 'amount' => 1 ) );
		$wpdb->insert( $temp_tables['challenge'], array( 'flow' => $prune_flow, 'expires' => time() - 7200 ) );
		pousta_otp_cleanup();
		p09_check( 0 === (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $temp_tables['rate'] ) ), 'Expired rate not removed.' );
		p09_check( 0 === (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $temp_tables['challenge'] ) ), 'Expired challenge not removed.' );
	} finally {
		$wpdb->query( $wpdb->prepare( 'DROP TEMPORARY TABLE IF EXISTS %i', $temp_tables['rate'] ) );
		$wpdb->query( $wpdb->prepare( 'DROP TEMPORARY TABLE IF EXISTS %i', $temp_tables['challenge'] ) );
		$wpdb->prefix = $old_prefix;
	}
	echo "OTP integration lifecycle: passed.\n";
} finally {
	p09_logout();
	if ( $salt_filter ) { remove_filter( 'salt', $salt_filter, 10 ); }
	putenv( 'POUSTA_OTP_IDENTITY_KEY=' . $test_key );
	if ( '' === $original_key_id && '' === get_option( 'pousta_otp_identity_key_id', '' ) ) { add_option( 'pousta_otp_identity_key_id', hash( 'sha256', 'pousta-identity-key-v1:' . strtolower( $test_key ) ), '', false ); }
	$wpdb->delete( $tables['identity'], array( 'phone' => $legacy_key_hash, 'user_id' => 0 ) );
	foreach ( $phones as $phone ) {
		$id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT user_id FROM %i WHERE phone=%s', $tables['identity'], pousta_otp_identity_hash( pousta_normalize_mobile( $phone ) ) ) );
		if ( $id && ! in_array( $id, $initial_users, true ) ) { $users[] = $id; }
	}
	$users = array_unique( $users );
	foreach ( $users as $id ) { wp_delete_user( $id ); }
	if ( $legacy_id && ! is_wp_error( $legacy_id ) ) { wp_delete_user( $legacy_id ); }
	foreach ( $flows as $flow ) { $wpdb->delete( $tables['challenge'], array( 'flow' => pousta_otp_hash( 'flow', $flow ) ) ); }
	foreach ( $phones as $phone ) {
		$canonical = pousta_normalize_mobile( $phone );
		$wpdb->delete( $tables['identity'], array( 'phone' => pousta_otp_identity_hash( $canonical ) ) );
		foreach ( array( 'send-phone', 'verify-phone' ) as $kind ) { $wpdb->delete( $tables['rate'], array( 'bucket_key' => pousta_otp_hash( 'rate:' . $kind, $canonical ) ) ); }
	}
	foreach ( array( 'send-ip', 'verify-ip' ) as $kind ) { $wpdb->delete( $tables['rate'], array( 'bucket_key' => pousta_otp_hash( 'rate:' . $kind, $ip ) ) ); }
	$wpdb->delete( $tables['rate'], array( 'bucket_key' => pousta_otp_hash( 'rate:send-ip', $other_ip ) ) );
	$wpdb->delete( $tables['identity'], array( 'phone' => $unexpected_hash ) );
	if ( '' === $original_key_id ) { delete_option( 'pousta_otp_identity_key_id' ); }
	if ( false === $original_env ) { putenv( 'POUSTA_OTP_IDENTITY_KEY' ); } else { putenv( 'POUSTA_OTP_IDENTITY_KEY=' . $original_env ); }
	unset( $_COOKIE['pousta_otp_flow'] );
}

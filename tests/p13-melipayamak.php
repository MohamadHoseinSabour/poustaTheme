<?php
/**
 * P13 unit & integration tests for MeliPayamak SMS adapter, pattern catalog,
 * fallback customer naming, masked logging, and abandoned-cart lifecycle.
 *
 * Run via WP-CLI:
 *   php wp-cli.phar --path=<wp-root> eval-file tests/p13-melipayamak.php
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

$passed = 0;
$failed = 0;

$assert = static function ( $cond, $label ) use ( &$passed, &$failed ) {
	if ( $cond ) {
		++$passed;
	} else {
		++$failed;
		echo "FAIL: {$label}\n";
	}
};

// 1. Phone formatting & masking.
$assert( '09123456789' === pousta_sms_format_phone( '+989123456789' ), 'format +98' );
$assert( '09123456789' === pousta_sms_format_phone( '00989123456789' ), 'format 0098' );
$assert( '09123456789' === pousta_sms_format_phone( '۰۹۱۲۳۴۵۶۷۸۹' ), 'format Persian digits' );
$assert( '' === pousta_sms_format_phone( '12345' ), 'reject short phone' );
$assert( '0912***6789' === pousta_sms_mask_phone( '09123456789' ), 'mask phone' );

// 2. Fallback customer naming rules.
$assert( false === pousta_sms_is_valid_name( 'pousta_8a7f12bc' ), 'reject pousta_ login' );
$assert( false === pousta_sms_is_valid_name( '09123456789' ), 'reject mobile as name' );
$assert( false === pousta_sms_is_valid_name( 'user@example.com' ), 'reject email as name' );
$assert( false === pousta_sms_is_valid_name( '' ), 'reject empty name' );
$assert( true === pousta_sms_is_valid_name( 'سارا رضایی' ), 'accept Persian name' );
$assert( 'دوست گرامی' === pousta_sms_customer_name( 0, null ), 'guest defaults to دوست گرامی' );

$temp_user = wp_insert_user(
	array(
		'user_login'   => 'pousta_test_' . wp_generate_password( 8, false ),
		'user_pass'    => wp_generate_password( 24 ),
		'display_name' => 'pousta_abc12345',
		'role'         => 'customer',
	)
);
$assert( ! is_wp_error( $temp_user ), 'temp OTP-style user created' );
if ( ! is_wp_error( $temp_user ) ) {
	$assert( 'دوست گرامی' === pousta_sms_customer_name( $temp_user, null ), 'OTP user without name uses fixed fallback' );
	update_user_meta( $temp_user, 'first_name', 'مریم' );
	clean_user_cache( $temp_user );
	$assert( 'مریم' === pousta_sms_customer_name( $temp_user, null ), 'named user returns real first_name' );
}

// 3. Argument sanitization (classic delimiter & newlines).
$assert( 'علی،سلام دنیا' === pousta_sms_clean_arg( "<b>علی</b>;سلام\nدنیا" ), 'clean_arg strips html, newline, semicolon' );

// 4. Response parsers.
$ok_console = pousta_sms_parse_console_response(
	array(
		'response' => array( 'code' => 200 ),
		'body'     => wp_json_encode( array( 'recId' => '3741437414', 'status' => 'Ok' ) ),
	)
);
$assert( true === $ok_console['ok'] && '3741437414' === $ok_console['rec_id'], 'console ok response' );
$bad_console = pousta_sms_parse_console_response(
	array(
		'response' => array( 'code' => 500 ),
		'body'     => 'error',
	)
);
$assert( false === $bad_console['ok'], 'console HTTP 500 fails closed' );
$err_console = pousta_sms_parse_console_response( new WP_Error( 'timeout', 'timed out' ) );
$assert( false === $err_console['ok'], 'console WP_Error fails closed' );

$ok_classic = pousta_sms_parse_classic_response(
	array(
		'response' => array( 'code' => 200 ),
		'body'     => wp_json_encode( array( 'Value' => '1234567890123456' ) ),
	)
);
$assert( true === $ok_classic['ok'] && '1234567890123456' === $ok_classic['rec_id'], 'classic ok 16-digit recId' );
foreach ( array( '0', '2', '-4', '-5', '35' ) as $err_code ) {
	$res = pousta_sms_parse_classic_response(
		array(
			'response' => array( 'code' => 200 ),
			'body'     => wp_json_encode( array( 'Value' => $err_code ) ),
		)
	);
	$assert( false === $res['ok'] && '' !== $res['error'], 'classic error code ' . $err_code );
}

// 5. Catalog placeholders match variable definitions sequentially {0}, {1}, ...
$catalog = pousta_sms_events_catalog();
$assert( count( $catalog ) === 13, 'catalog has all 13 events' );
foreach ( $catalog as $key => $meta ) {
	$count = count( $meta['vars'] );
	for ( $i = 0; $i < $count; $i++ ) {
		$token = '{' . $i . '}';
		$assert( isset( $meta['vars'][ $token ] ), "event {$key} defines {$token}" );
		$assert( false !== strpos( $meta['pattern'], $token ), "event {$key} pattern uses {$token}" );
	}
	$extra = '{' . $count . '}';
	$assert( false === strpos( $meta['pattern'], $extra ), "event {$key} pattern has no stray {$extra}" );
}

// 6. Fail-closed when unconfigured + mocked send + masked log (no OTP leak).
$prev_opt = get_option( POUSTA_SMS_OPTION, null );
$prev_log = get_option( POUSTA_SMS_LOG_OPTION, null );

update_option( POUSTA_SMS_OPTION, pousta_sms_defaults(), false );
$disabled = pousta_sms_send_pattern( '09123456789', 1234, array( '998877' ), 'otp' );
$assert( false === $disabled['ok'], 'disabled SMS fails closed' );

$configured                            = pousta_sms_defaults();
$configured['enabled']                 = true;
$configured['mode']                    = 'console';
$configured['token']                   = 'test-token-placeholder';
$configured['events']['otp']['enabled'] = true;
$configured['events']['otp']['body_id'] = 54321;
update_option( POUSTA_SMS_OPTION, $configured, false );

$captured = array();
$mock_cb  = static function ( $mock, $to, $body_id, $args, $event, $mode ) use ( &$captured ) {
	$captured = compact( 'to', 'body_id', 'args', 'event', 'mode' );
	return array(
		'ok'     => true,
		'rec_id' => '1112223334445556',
		'error'  => '',
	);
};
add_filter( 'pousta_sms_mock_send', $mock_cb, 10, 6 );
$otp_ok = pousta_sms_send_otp( '+989123456789', '741852' );
remove_filter( 'pousta_sms_mock_send', $mock_cb, 10 );

$assert( true === $otp_ok, 'mocked OTP send succeeds' );
$assert( '09123456789' === ( $captured['to'] ?? '' ), 'mocked OTP uses domestic format' );
$assert( 54321 === ( $captured['body_id'] ?? 0 ), 'mocked OTP uses configured body_id' );
$assert( array( '741852' ) === ( $captured['args'] ?? array() ), 'mocked OTP passes single arg' );

$log = get_option( POUSTA_SMS_LOG_OPTION, array() );
$assert( is_array( $log ) && ! empty( $log ), 'delivery log recorded entry' );
$log_json = wp_json_encode( $log, JSON_UNESCAPED_UNICODE );
$assert( false === strpos( $log_json, '741852' ), 'OTP code never written to log' );
$assert( false === strpos( $log_json, '09123456789' ), 'full phone never written to log' );
$assert( false === strpos( $log_json, 'test-token-placeholder' ), 'token never written to log' );

// 7. Abandoned cart table & cleanup.
$assert( true === pousta_abandoned_install(), 'abandoned cart table installs' );
if ( ! is_wp_error( $temp_user ) ) {
	require_once ABSPATH . 'wp-admin/includes/user.php';
	wp_delete_user( $temp_user );
}

// Restore options exactly.
if ( null === $prev_opt ) {
	delete_option( POUSTA_SMS_OPTION );
} else {
	update_option( POUSTA_SMS_OPTION, $prev_opt, false );
}
if ( null === $prev_log ) {
	delete_option( POUSTA_SMS_LOG_OPTION );
} else {
	update_option( POUSTA_SMS_LOG_OPTION, $prev_log, false );
}

echo "P13 MeliPayamak tests: {$passed} passed, {$failed} failed\n";
if ( $failed > 0 ) {
	exit( 1 );
}

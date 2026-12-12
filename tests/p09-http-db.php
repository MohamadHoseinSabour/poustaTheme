<?php
/** WP-CLI-only fixture bookkeeping; input and output remain local to the runner. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'local' !== wp_get_environment_type() || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) { exit( 2 ); }
require_once ABSPATH . 'wp-admin/includes/user.php';
$input = json_decode( stream_get_contents( STDIN ), true );
if ( ! is_array( $input ) || ! isset( $input['phone'], $input['ip'], $input['mode'] ) || ! pousta_otp_install() ) { exit( 2 ); }
global $wpdb;
$tables = pousta_otp_tables();
$phone = pousta_normalize_mobile( $input['phone'] );
if ( ! $phone || ! filter_var( $input['ip'], FILTER_VALIDATE_IP ) ) { exit( 2 ); }
$keys = array();
foreach ( array( 'send-phone', 'verify-phone' ) as $kind ) { $keys[] = pousta_otp_hash( 'rate:' . $kind, $phone ); }
foreach ( array( 'send-ip', 'verify-ip' ) as $kind ) { $keys[] = pousta_otp_hash( 'rate:' . $kind, $input['ip'] ); }
if ( 'baseline' === $input['mode'] ) {
	if ( '' !== get_option( 'pousta_otp_identity_key_id', '' ) || 0 !== (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $tables['identity'] ) ) || pousta_otp_legacy_collision( $phone ) ) { exit( 3 ); }
	foreach ( $keys as $key ) {
		if ( 0 !== (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE bucket_key=%s', $tables['rate'], $key ) ) ) { exit( 3 ); }
	}
	echo wp_json_encode( array( 'users' => array_map( 'intval', get_users( array( 'fields' => 'ID' ) ) ) ) );
	exit;
}
if ( 'cleanup' !== $input['mode'] || ! is_array( $input['users'] ?? null ) ) { exit( 2 ); }
$identity_hash = pousta_otp_identity_hash( $phone );
if ( ! $identity_hash ) { exit( 3 ); }
$id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT user_id FROM %i WHERE phone=%s', $tables['identity'], $identity_hash ) );
if ( $id ) {
	$user = get_user_by( 'id', $id );
	if ( in_array( $id, $input['users'], true ) || ! $user || 0 !== strpos( $user->user_login, 'pousta_' ) ) { exit( 3 ); }
	$wpdb->delete( $tables['identity'], array( 'phone' => $identity_hash, 'user_id' => $id ) );
	if ( ! wp_delete_user( $id ) ) { exit( 3 ); }
}
if ( ! empty( $input['flow'] ) ) { $wpdb->delete( $tables['challenge'], array( 'flow' => pousta_otp_hash( 'flow', $input['flow'] ) ) ); }
foreach ( $keys as $key ) { $wpdb->delete( $tables['rate'], array( 'bucket_key' => $key ) ); }
if ( ! empty( $input['keep_marker'] ) ) { echo 'clean'; exit; }
if ( 0 !== (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $tables['identity'] ) ) ) { exit( 3 ); }
$key = getenv( 'POUSTA_OTP_IDENTITY_KEY' );
$fingerprint = hash( 'sha256', 'pousta-identity-key-v1:' . strtolower( $key ) );
if ( hash_equals( $fingerprint, (string) get_option( 'pousta_otp_identity_key_id', '' ) ) ) { delete_option( 'pousta_otp_identity_key_id' ); }
echo 'clean';

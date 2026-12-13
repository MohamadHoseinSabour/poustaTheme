<?php
/** Local WP-CLI test helper, restricted to the caller's authenticated disposable guest session. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) || 'local-development' !== getenv( 'POUSTA_DEMO_ALLOW' ) ) { exit( 2 ); }
$data = json_decode( stream_get_contents( STDIN ), true );
if ( ! is_array( $data ) || ! preg_match( '/^t_[a-f0-9]{30}$/D', $data['session'] ?? '' ) || ! preg_match( '/^[a-f0-9]{64}$/D', $data['token'] ?? '' ) || ! preg_match( '/^[a-f0-9]{32}$/D', $data['operation'] ?? '' ) || ! in_array( $data['mode'] ?? '', array( 'interrupted', 'expired', 'restore' ), true ) ) { exit( 2 ); }
wc_load_cart();
$session = WC()->session;
if ( ! $session instanceof WC_Session_Handler ) { exit( 2 ); }
$record = $session->get_session( $data['session'], array() );
if ( ! is_array( $record ) || ! isset( $record['pousta_routine_token'] ) || ! hash_equals( $data['token'], (string) maybe_unserialize( $record['pousta_routine_token'] ) ) ) { exit( 3 ); }
$key = pousta_routine_ledger_key( $data['session'], $data['operation'] );
$ledger = get_transient( $key );
if ( 'interrupted' === $data['mode'] ) {
	if ( ! is_array( $ledger ) || 'complete' !== ( $ledger['state'] ?? '' ) || ! isset( $ledger['fingerprint'] ) ) { exit( 3 ); }
	$ledger['state'] = 'processing';
	set_transient( $key, $ledger, 3600 );
} elseif ( 'expired' === $data['mode'] ) {
	if ( ! is_array( $ledger ) || 'processing' !== ( $ledger['state'] ?? '' ) ) { exit( 3 ); }
	delete_transient( $key );
} else {
	if ( false !== $ledger ) { exit( 3 ); }
	set_transient( $key, array( 'state' => 'issued', 'items' => array() ), 3600 );
}
echo 'ok';

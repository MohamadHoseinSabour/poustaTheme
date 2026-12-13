<?php
/** Remove only the guest session and operation created by the calling local test. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) || 'local-development' !== getenv( 'POUSTA_DEMO_ALLOW' ) ) { exit( 2 ); }
$data = json_decode( stream_get_contents( STDIN ), true );
if ( ! is_array( $data ) || ! preg_match( '/^t_[a-f0-9]{30}$/D', $data['session'] ?? '' ) || ! is_array( $data['operations'] ?? null ) || ! $data['operations'] || ! preg_match( '/^[a-f0-9]{64}$/D', $data['token'] ?? '' ) ) { exit( 2 ); }
wc_load_cart();
$session = WC()->session;
if ( ! $session instanceof WC_Session_Handler ) { exit( 2 ); }
$record = $session->get_session( $data['session'], array() );
if ( ! is_array( $record ) || ! isset( $record['pousta_routine_token'] ) || ! hash_equals( $data['token'], (string) maybe_unserialize( $record['pousta_routine_token'] ) ) ) { exit( 3 ); }
foreach ( $data['operations'] as $operation ) {
	if ( ! is_string( $operation ) || ! preg_match( '/^[a-f0-9]{32}$/D', $operation ) || ! is_array( get_transient( pousta_routine_ledger_key( $data['session'], $operation ) ) ) ) { exit( 3 ); }
}
foreach ( $data['operations'] as $operation ) { delete_transient( pousta_routine_ledger_key( $data['session'], $operation ) ); }
$session->delete_session( $data['session'] );
echo 'Removed identified disposable guest session and operation.';

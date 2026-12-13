<?php
/** Scoped local settings persistence test; restores the original group. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) || 'local-development' !== getenv( 'POUSTA_DEMO_ALLOW' ) || ! current_user_can( 'manage_options' ) ) { exit( 2 ); }
$before = get_option( 'pousta_homepage', null );
if ( ! is_array( $before ) ) { throw new RuntimeException( 'Existing group unavailable.' ); }
$marker = 'p10b-test-' . bin2hex( random_bytes( 12 ) );
$input = $before; $input['support'] = $marker;
pousta_register_settings();
$expected = pousta_sanitize_fields( pousta_settings_schema()['homepage']['fields'], $input );
$started = false;
try {
	$nonce = wp_create_nonce( 'pousta_test' );
	if ( ! wp_verify_nonce( $nonce, 'pousta_test' ) || wp_verify_nonce( 'invalid', 'pousta_test' ) ) { throw new RuntimeException( 'Nonce check failed.' ); }
	$started = true;
	update_option( 'pousta_homepage', $input );
	$saved = get_option( 'pousta_homepage' );
	if ( $saved !== $expected || $saved['support'] !== $marker ) { throw new RuntimeException( 'Persistence or settings integrity failed.' ); }
	wp_set_current_user( 0 );
	if ( current_user_can( 'manage_options' ) ) { throw new RuntimeException( 'Guest capability unexpectedly allowed.' ); }
	echo "Admin capability, nonce, settings persistence and guest denial: passed.\n";
} finally {
	if ( $started ) {
		$current = get_option( 'pousta_homepage' );
		if ( $current !== $expected ) { throw new RuntimeException( 'Settings changed during test; refusing to overwrite.' ); }
		remove_all_filters( 'sanitize_option_pousta_homepage' );
		update_option( 'pousta_homepage', $before );
		if ( get_option( 'pousta_homepage' ) !== $before ) { throw new RuntimeException( 'Original settings not restored.' ); }
	}
}

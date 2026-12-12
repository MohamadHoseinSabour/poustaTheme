<?php
/** Explicitly verify fake delivery cannot be enabled without all local guards. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) { exit( 2 ); }
add_filter( 'pousta_local_otp_test_delivery', '__return_true' );
$phone = '099' . str_pad( (string) random_int( 0, 99999999 ), 8, '0', STR_PAD_LEFT );
$code = str_pad( (string) random_int( 0, 999999 ), 6, '0', STR_PAD_LEFT );
if ( pousta_otp_deliver( $phone, $code ) ) { throw new RuntimeException( 'Fake worked without opt-in.' ); }
define( 'POUSTA_LOCAL_OTP_TEST', true );
$expected = 'local' === wp_get_environment_type();
if ( $expected !== pousta_otp_deliver( $phone, $code ) ) { throw new RuntimeException( 'Fake environment guard failed.' ); }
echo "Fake provider guards: passed.\n";

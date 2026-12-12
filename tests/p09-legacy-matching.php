<?php
/** Standalone regression checks for matching legacy phone values. */
define( 'ABSPATH', __DIR__ );
function add_action( ...$args ) {}
require dirname( __DIR__ ) . '/inc/phone.php';
require dirname( __DIR__ ) . '/inc/otp.php';
$phone = '+989123456789';
$cases = array(
	array( '09123456789', true ),
	array( '۰۹۱۲۳۴۵۶۷۸۹ داخلی ۴۲', true ),
	array( '3456789', false ),
	array( '23456789', true ),
	array( 'not a number', false ),
	array( '09123333333', false ),
	array( '', false ),
);
foreach ( $cases as $case ) {
	if ( pousta_otp_legacy_value_matches( $case[0], $phone ) !== $case[1] ) {
		fwrite( STDERR, "Legacy phone comparison failed.\n" );
		exit( 1 );
	}
}
echo "Legacy phone comparison: 7 cases passed.\n";

<?php
/** Standalone normalization checks; no WordPress, database or SMS calls. */
define( 'ABSPATH', __DIR__ );
require dirname( __DIR__ ) . '/inc/phone.php';

$cases = array(
	'09123456789'       => '+989123456789',
	'+989123456789'     => '+989123456789',
	'00989123456789'    => '+989123456789',
	'۰۹۱۲۳۴۵۶۷۸۹'       => '+989123456789',
	'٠٩١٢٣٤٥٦٧٨٩'       => '+989123456789',
	' 0912-345-6789 '   => '+989123456789',
	'02123456789'       => '',
	'+12025550123'      => '',
	'0912345678'        => '',
	'091234567890'      => '',
	'+9809123456789'    => '',
	'09123456789abc'    => '',
	'++989123456789'    => '',
);
foreach ( $cases as $input => $expected ) {
	if ( pousta_normalize_mobile( (string) $input ) !== $expected ) {
		fwrite( STDERR, "Phone normalization failed.\n" );
		exit( 1 );
	}
}
foreach ( array( null, array(), 9123456789, str_repeat( '0', 81 ), "\xff" ) as $invalid ) {
	if ( '' !== pousta_normalize_mobile( $invalid ) ) {
		fwrite( STDERR, "Phone input validation failed.\n" );
		exit( 1 );
	}
}
echo "Phone normalization: 18 cases passed.\n";

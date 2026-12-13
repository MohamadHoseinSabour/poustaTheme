<?php
/** Local WP-CLI-only focused consultation validation checks. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) { exit( 2 ); }
require_once get_template_directory() . '/inc/consultation.php';
pousta_consultation_register();
$type = get_post_type_object( 'pousta_consultation' );
if ( ! $type || $type->public || $type->publicly_queryable || $type->show_in_rest || ! $type->exclude_from_search ) { throw new RuntimeException( 'Private type configuration failed.' ); }
$valid = pousta_consultation_validate( array( 'name' => 'نمونه', 'mobile' => '۰۹۱۲۱۲۳۴۵۶۷', 'concern' => 'آزمایش', 'consent' => '1' ) );
if ( is_wp_error( $valid ) || '+989121234567' !== $valid['mobile'] ) { throw new RuntimeException( 'Valid normalization failed.' ); }
foreach ( array( null, array(), array( 'name' => array( 'bad' ), 'mobile' => '09121234567', 'consent' => '1' ), array( 'name' => 'نمونه', 'mobile' => 'bad', 'consent' => '1' ), array( 'name' => 'نمونه', 'mobile' => '09121234567', 'consent' => '0' ), array( 'name' => str_repeat( 'x', 101 ), 'mobile' => '09121234567', 'consent' => '1' ), array( 'name' => 'نمونه', 'mobile' => '09121234567', 'concern' => str_repeat( 'x', 501 ), 'consent' => '1' ) ) as $invalid ) {
	if ( ! is_wp_error( pousta_consultation_validate( $invalid ) ) ) { throw new RuntimeException( 'Invalid input was accepted.' ); }
}
$marker = bin2hex( random_bytes( 16 ) );
foreach ( array( 'phone' => 3, 'ip' => 15 ) as $kind => $limit ) {
	$lock = pousta_otp_lock( array( 'consult-' . $kind . ':' . $marker ) );
	if ( false === $lock ) { throw new RuntimeException( 'Rate lock failed.' ); }
	try {
		for ( $i = 0; $i < $limit; ++$i ) { if ( ! pousta_consultation_rate( $kind, $marker, $limit ) ) { throw new RuntimeException( 'Rate rejected early.' ); } }
		if ( pousta_consultation_rate( $kind, $marker, $limit ) ) { throw new RuntimeException( 'Rate limit failed.' ); }
	} finally {
		foreach ( array( (int) floor( time() / 3600 ), (int) floor( time() / 3600 ) - 1 ) as $hour ) { delete_transient( 'pousta_consult_rate_' . hash_hmac( 'sha256', $kind . ':' . $marker . ':' . $hour, wp_salt( 'nonce' ) ) ); }
		pousta_otp_unlock( $lock );
	}
}
echo "Consultation private type and focused validation: passed.\n";

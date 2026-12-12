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
echo "Consultation private type and focused validation: passed.\n";

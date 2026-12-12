<?php
/** Iranian mobile identity normalization.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

/** Convert Persian and Arabic-Indic digits to ASCII.
 *
 * @param string $value Text containing optional localized digits.
 * @return string Text with ASCII digits.
 */
function pousta_ascii_digits( $value ) {
	return strtr(
		$value,
		array_combine(
			array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' ),
			array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' )
		)
	);
}

/** Normalize a mobile number without treating it as proof of ownership.
 *
 * @param mixed $value User-supplied phone number.
 * @return string Canonical +98 mobile number, or an empty string if invalid.
 */
function pousta_normalize_mobile( $value ) {
	if ( ! is_string( $value ) || strlen( $value ) > 80 ) {
		return '';
	}
	$value = pousta_ascii_digits( $value );
	$value = preg_replace( '/[\s()-]+/u', '', $value );
	if ( ! is_string( $value ) || ! preg_match( '/^(?:0|\+98|0098)(9[0-9]{9})$/D', $value, $matches ) ) {
		return '';
	}
	return '+98' . $matches[1];
}

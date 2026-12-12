<?php
/** Private consultation records and validation.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

/** Register private records without a public route or REST endpoint. */
function pousta_consultation_register() {
	register_post_type(
		'pousta_consultation',
		array(
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => false,
			'show_in_rest'        => false,
			'has_archive'         => false,
			'rewrite'             => false,
			'query_var'           => false,
			'supports'            => array(),
		)
	);
}
add_action( 'init', 'pousta_consultation_register' );

/** Validate bounded submission data without treating contact details as verified identity.
 *
 * @param mixed $input Submitted fields.
 * @return array|WP_Error Sanitized values or generic validation error.
 */
function pousta_consultation_validate( $input ) {
	if ( ! is_array( $input ) ) {
		return new WP_Error( 'pousta_consult_invalid', __( 'اطلاعات درخواست را بررسی کنید.', 'pousta' ) );
	}
	$name    = $input['name'] ?? null;
	$mobile  = $input['mobile'] ?? null;
	$concern = $input['concern'] ?? '';
	$consent = $input['consent'] ?? null;
	if ( ! is_string( $name ) || ! is_string( $mobile ) || ! is_string( $concern ) || ! is_string( $consent ) || strlen( $name ) > 400 || strlen( $mobile ) > 80 || strlen( $concern ) > 2000 || '1' !== $consent ) {
		return new WP_Error( 'pousta_consult_invalid', __( 'اطلاعات درخواست را بررسی کنید.', 'pousta' ) );
	}
	$name    = trim( sanitize_text_field( $name ) );
	$concern = trim( sanitize_textarea_field( $concern ) );
	$mobile  = pousta_normalize_mobile( $mobile );
	if ( '' === $name || mb_strlen( $name ) > 100 || mb_strlen( $concern ) > 500 || '' === $mobile ) {
		return new WP_Error( 'pousta_consult_invalid', __( 'نام، شماره موبایل و رضایت خود را بررسی کنید.', 'pousta' ) );
	}
	return array(
		'name'    => $name,
		'mobile'  => $mobile,
		'concern' => $concern,
	);
}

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
			'capability_type'     => array( 'pousta_consultation', 'pousta_consultations' ),
			'map_meta_cap'        => true,
			'capabilities'        => array_fill_keys(
				array( 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts' ),
				'manage_options'
			),
		)
	);
}
add_action( 'init', 'pousta_consultation_register' );

/** Require the same administrator capability on every native singular post operation.
 *
 * @param string[] $caps Mapped primitive capabilities.
 * @param string   $cap Requested meta capability.
 * @param int      $user_id User identifier.
 * @param array    $args Meta capability arguments.
 * @return string[] Required capabilities.
 */
function pousta_consultation_map_cap( $caps, $cap, $user_id, $args ) {
	if ( in_array( $cap, array( 'read_post', 'edit_post', 'delete_post' ), true ) && ! empty( $args[0] ) && 'pousta_consultation' === get_post_type( (int) $args[0] ) ) {
		return array( 'manage_options' );
	}
	return $caps;
}
add_filter( 'map_meta_cap', 'pousta_consultation_map_cap', 10, 4 );

/** Avoid serving a shared cached form token. */
function pousta_consultation_no_cache() {
	if ( is_page( array( 'about', 'pousta-about' ) ) ) {
		nocache_headers();
	}
}
add_action( 'template_redirect', 'pousta_consultation_no_cache' );

/** Add a transparent phone-only privacy procedure to the native policy guide. */
function pousta_consultation_privacy_policy() {
	if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
		wp_add_privacy_policy_content( 'پوستا — مشاوره', '<p>' . esc_html__( 'نام، موبایل، موضوع اختیاری و تاریخچه تماس فقط برای پیگیری مشاوره نگهداری می‌شوند. مدیر باید مدت نگهداری متناسب با نیاز مجموعه را تعیین کند. چون درخواست ایمیل ندارد، پیش از جستجو، ارائه یا حذف اطلاعات، هویت و مالکیت شماره را از طریق روشی مطمئن بررسی کنید و سپس از صفحه مدیریت درخواست‌ها استفاده کنید.', 'pousta' ) . '</p>' );
	}
}
add_action( 'admin_init', 'pousta_consultation_privacy_policy' );

/** Hide only the obsolete demo disclaimer without changing the stored setting.
 *
 * @param mixed $value Configured introduction.
 * @return string Safe-to-display introduction.
 */
function pousta_consultation_intro( $value ) {
	if ( ! is_string( $value ) || 'این بخش نمونه معرفی مشاوره است؛ امکان ثبت درخواست در نسخه فعلی فعال نیست.' === trim( $value ) ) {
		return '';
	}
	return $value;
}

/** Render a unique short-lived form; contact details never appear in URLs. */
function pousta_consultation_form() {
	$token  = wp_generate_password( 40, false, false ) . '.' . time();
	$token .= '.' . hash_hmac( 'sha256', $token, wp_salt( 'nonce' ) );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only receipt lookup uses a one-use secret.
	$result  = isset( $_GET['consultation_result'] ) && is_string( $_GET['consultation_result'] ) ? sanitize_key( wp_unslash( $_GET['consultation_result'] ) ) : '';
	$receipt = preg_match( '/^[a-z0-9]{40}$/D', $result ) ? 'pousta_consult_receipt_' . hash_hmac( 'sha256', $result, wp_salt( 'nonce' ) ) : '';
	if ( $receipt && get_transient( $receipt ) ) {
		delete_transient( $receipt );
		echo '<p role="status">' . esc_html__( 'درخواست شما ثبت شد. از اعتماد شما سپاسگزاریم.', 'pousta' ) . '</p>';
	} elseif ( 'error' === $result ) {
		echo '<p role="alert">' . esc_html__( 'درخواست ثبت نشد. اطلاعات را بررسی کنید و دوباره تلاش کنید.', 'pousta' ) . '</p>';
	}
	echo '<form class="consultation-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="pousta_consultation"><input type="hidden" name="token" value="' . esc_attr( $token ) . '">';
	wp_nonce_field( 'pousta_consultation' );
	echo '<p><label for="consult-name">' . esc_html__( 'نام (ضروری)', 'pousta' ) . '</label><input id="consult-name" name="name" required maxlength="100" autocomplete="name"></p>';
	echo '<p><label for="consult-mobile">' . esc_html__( 'شماره موبایل (ضروری)', 'pousta' ) . '</label><input id="consult-mobile" name="mobile" required maxlength="20" inputmode="tel" autocomplete="tel"></p>';
	echo '<p><label for="consult-concern">' . esc_html__( 'موضوع کوتاه مشاوره (اختیاری)', 'pousta' ) . '</label><textarea id="consult-concern" name="concern" maxlength="500" rows="3"></textarea></p>';
	echo '<p><label><input type="checkbox" name="consent" value="1" required> ' . esc_html__( 'با استفاده از اطلاعاتم برای تماس مشاوره موافقم. (ضروری)', 'pousta' ) . '</label></p><button type="submit">' . esc_html__( 'ثبت درخواست مشاوره', 'pousta' ) . '</button></form>';
}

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

/** Count a fixed hourly window while the caller holds the corresponding lock.
 *
 * @param string $kind Rate category.
 * @param string $value Phone or server-observed address.
 * @param int    $limit Maximum requests per window.
 * @return bool Whether the request is permitted.
 */
function pousta_consultation_rate( $kind, $value, $limit ) {
	$key   = 'pousta_consult_rate_' . hash_hmac( 'sha256', $kind . ':' . $value . ':' . (string) floor( time() / 3600 ), wp_salt( 'nonce' ) );
	$count = (int) get_transient( $key );
	if ( $count >= $limit ) {
		return false;
	}
	return set_transient( $key, $count + 1, 7200 );
}

/** Submit a private contact request. A one-use token is protected by a database lock. */
function pousta_consultation_submit() {
	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
	$length = isset( $_SERVER['CONTENT_LENGTH'] ) ? absint( wp_unslash( $_SERVER['CONTENT_LENGTH'] ) ) : 0;
	if ( 'POST' !== $method || $length < 1 || $length > 8192 ) {
		wp_die( esc_html__( 'درخواست نامعتبر است.', 'pousta' ), '', array( 'response' => 400 ) );
	}
	$origin = isset( $_SERVER['HTTP_ORIGIN'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_ORIGIN'] ) ) : wp_get_raw_referer();
	$host   = wp_parse_url( home_url() );
	$source = is_string( $origin ) ? wp_parse_url( $origin ) : false;
	if ( ! is_array( $source ) || strtolower( $source['host'] ?? '' ) !== strtolower( $host['host'] ?? '' ) || ( $source['scheme'] ?? '' ) !== ( $host['scheme'] ?? '' ) || ( $source['port'] ?? null ) !== ( $host['port'] ?? null ) ) {
		wp_die( esc_html__( 'درخواست نامعتبر است.', 'pousta' ), '', array( 'response' => 403 ) );
	}
	$token          = isset( $_POST['token'] ) && is_string( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
	$nonce          = isset( $_POST['_wpnonce'] ) && is_string( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
	$input          = pousta_consultation_validate( wp_unslash( $_POST ) );
	$result         = 'error';
	$receipt_failed = false;
	$valid_token    = preg_match( '/^([a-zA-Z0-9]{40})\.([0-9]{10})\.([a-f0-9]{64})$/D', $token, $parts ) && (int) $parts[2] <= time() && (int) $parts[2] >= time() - 1800 && hash_equals( hash_hmac( 'sha256', $parts[1] . '.' . $parts[2], wp_salt( 'nonce' ) ), $parts[3] );
	if ( $valid_token && wp_verify_nonce( $nonce, 'pousta_consultation' ) && ! is_wp_error( $input ) ) {
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$locks = pousta_otp_lock( array( 'consult-token:' . $token, 'consult-phone:' . $input['mobile'], 'consult-ip:' . $ip ) );
		if ( false !== $locks ) {
			try {
				$key   = 'pousta_consult_' . hash_hmac( 'sha256', $token, wp_salt( 'nonce' ) );
				$dedup = 'pousta_consult_dup_' . hash_hmac( 'sha256', $input['name'] . "\0" . $input['mobile'] . "\0" . $input['concern'], wp_salt( 'nonce' ) );
				if ( ! get_transient( $key ) && ! get_transient( $dedup ) && '' !== $ip && pousta_consultation_rate( 'phone', $input['mobile'], 3 ) && pousta_consultation_rate( 'ip', $ip, 15 ) && set_transient( $dedup, 1, 60 ) && set_transient( $key, 1, 1800 ) ) {
					$id = wp_insert_post(
						array(
							'post_type'   => 'pousta_consultation',
							'post_status' => 'private',
							'post_title'  => 'Consultation',
							'post_author' => 0,
						),
						true
					);
					if ( ! is_wp_error( $id ) ) {
						$data = array(
							'name'            => $input['name'],
							'mobile'          => $input['mobile'],
							'concern'         => $input['concern'],
							'status'          => 'pending',
							'followup'        => false,
							'due'             => '',
							'history'         => array(),
							'version'         => 1,
							'consent_time'    => time(),
							'consent_version' => '1',
						);
						if ( add_post_meta( $id, '_pousta_consultation', $data, true ) ) {
							do_action( 'pousta_consultation_created', $id, $data );
							$receipt = strtolower( wp_generate_password( 40, false, false ) );
							if ( set_transient( 'pousta_consult_receipt_' . hash_hmac( 'sha256', $receipt, wp_salt( 'nonce' ) ), 1, 300 ) ) {
								$result = $receipt;
							} else {
								$receipt_failed = true;
							}
						} else {
							wp_delete_post( $id, true );
							delete_transient( $dedup );
						}
					} else {
						delete_transient( $dedup );
					}
				}
			} finally {
				pousta_otp_unlock( $locks );
			}
		}
	}
	if ( $receipt_failed ) {
		wp_die( esc_html__( 'درخواست شما ثبت شد. از اعتماد شما سپاسگزاریم.', 'pousta' ), esc_html__( 'درخواست مشاوره', 'pousta' ), array( 'response' => 200 ) );
	}
	$url = pousta_about_url();
	wp_safe_redirect( add_query_arg( 'consultation_result', $result, $url ? $url : home_url( '/' ) ) . '#consultation', 303 );
	exit;
}
add_action( 'admin_post_nopriv_pousta_consultation', 'pousta_consultation_submit' );
add_action( 'admin_post_pousta_consultation', 'pousta_consultation_submit' );

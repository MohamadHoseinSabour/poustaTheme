<?php
/** MeliPayamak transactional/pattern SMS adapter and event catalog.
 *
 * Supports both official MeliPayamak shared-pattern REST endpoints:
 * - Console API: POST https://console.melipayamak.com/api/send/shared/{token}
 * - Classic API: POST https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

const POUSTA_SMS_OPTION     = 'pousta_sms';
const POUSTA_SMS_LOG_OPTION = 'pousta_sms_log';
const POUSTA_SMS_LOG_MAX    = 100;

/** Canonical catalog of SMS events, variables, and ready-to-register pattern texts.
 *
 * @return array<string,array<string,mixed>> Event definitions keyed by event slug.
 */
function pousta_sms_events_catalog() {
	return array(
		'otp'               => array(
			'label'   => 'کد تایید ورود (OTP)',
			'group'   => 'auth',
			'vars'    => array(
				'{0}' => 'کد ۶ رقمی ورود',
			),
			'pattern' => "کد تایید ورود شما به پوستا: {0}\nاین کد تا ۵ دقیقه معتبر است. آن را در اختیار دیگران قرار ندهید.",
		),
		'order_pending'     => array(
			'label'   => 'ثبت سفارش (در انتظار پرداخت)',
			'group'   => 'order',
			'vars'    => array(
				'{0}' => 'نام مشتری (یا مقدار ثابت پیش‌فرض)',
				'{1}' => 'شماره سفارش',
				'{2}' => 'مبلغ کل سفارش',
			),
			'pattern' => "{0} عزیز، سفارش شماره {1} به مبلغ {2} در پوستا ثبت شد و در انتظار پرداخت است.\nلغو11",
		),
		'order_processing'  => array(
			'label'   => 'تایید پرداخت / در حال آماده‌سازی',
			'group'   => 'order',
			'vars'    => array(
				'{0}' => 'نام مشتری (یا مقدار ثابت پیش‌فرض)',
				'{1}' => 'شماره سفارش',
			),
			'pattern' => "{0} عزیز، پرداخت سفارش شماره {1} با موفقیت انجام شد و سفارش شما در حال آماده‌سازی در پوستا است.\nاز اعتماد شما سپاسگزاریم.",
		),
		'order_on_hold'     => array(
			'label'   => 'سفارش در انتظار بررسی (On Hold)',
			'group'   => 'order',
			'vars'    => array(
				'{0}' => 'نام مشتری (یا مقدار ثابت پیش‌فرض)',
				'{1}' => 'شماره سفارش',
			),
			'pattern' => '{0} عزیز، سفارش شماره {1} در پوستا ثبت شد و هم‌اکنون در انتظار بررسی کارشناسان ما است.',
		),
		'order_completed'   => array(
			'label'   => 'سفارش تکمیل‌شده / ارسال‌شده',
			'group'   => 'order',
			'vars'    => array(
				'{0}' => 'نام مشتری (یا مقدار ثابت پیش‌فرض)',
				'{1}' => 'شماره سفارش',
			),
			'pattern' => "{0} عزیز، سفارش شماره {1} شما در پوستا تکمیل و تحویل/ارسال شد.\nامیدواریم از خرید خود رضایت داشته باشید.",
		),
		'order_cancelled'   => array(
			'label'   => 'سفارش لغوشده',
			'group'   => 'order',
			'vars'    => array(
				'{0}' => 'نام مشتری (یا مقدار ثابت پیش‌فرض)',
				'{1}' => 'شماره سفارش',
			),
			'pattern' => '{0} عزیز، سفارش شماره {1} در پوستا لغو شد. در صورت نیاز به راهنمایی با پشتیبانی پوستا تماس بگیرید.',
		),
		'order_refunded'    => array(
			'label'   => 'سفارش مستردشده (بازگشت وجه)',
			'group'   => 'order',
			'vars'    => array(
				'{0}' => 'نام مشتری (یا مقدار ثابت پیش‌فرض)',
				'{1}' => 'شماره سفارش',
				'{2}' => 'مبلغ کل سفارش',
			),
			'pattern' => '{0} عزیز، مبلغ {2} مربوط به سفارش شماره {1} در پوستا مسترد شد.',
		),
		'order_failed'      => array(
			'label'   => 'پرداخت ناموفق',
			'group'   => 'order',
			'vars'    => array(
				'{0}' => 'نام مشتری (یا مقدار ثابت پیش‌فرض)',
				'{1}' => 'شماره سفارش',
			),
			'pattern' => '{0} عزیز، پرداخت سفارش شماره {1} در پوستا ناموفق بود. برای تکمیل سفارش می‌توانید از حساب کاربری دوباره تلاش کنید.',
		),
		'order_note'        => array(
			'label'   => 'یادداشت جدید مشتری روی سفارش',
			'group'   => 'order',
			'vars'    => array(
				'{0}' => 'نام مشتری (یا مقدار ثابت پیش‌فرض)',
				'{1}' => 'شماره سفارش',
				'{2}' => 'متن کوتاه یادداشت',
			),
			'pattern' => "{0} عزیز، یادداشت جدیدی برای سفارش شماره {1} ثبت شد:\n{2}\nپوستا",
		),
		'abandoned_cart_1'  => array(
			'label'   => 'سبد خرید رهاشده — یادآوری اول',
			'group'   => 'cart',
			'vars'    => array(
				'{0}' => 'نام مشتری (یا مقدار ثابت پیش‌فرض)',
				'{1}' => 'تعداد اقلام سبد',
				'{2}' => 'لینک صفحه سبد خرید',
			),
			'pattern' => "{0} عزیز، {1} محصول در سبد خرید شما در پوستا باقی مانده است.\nبرای تکمیل سفارش کلیک کنید:\n{2}",
		),
		'abandoned_cart_2'  => array(
			'label'   => 'سبد خرید رهاشده — یادآوری دوم (اختیاری)',
			'group'   => 'cart',
			'vars'    => array(
				'{0}' => 'نام مشتری (یا مقدار ثابت پیش‌فرض)',
				'{1}' => 'لینک صفحه سبد خرید',
			),
			'pattern' => "{0} عزیز، سبد خرید شما در پوستا همچنان منتظر شماست.\nدر صورت نیاز به راهنمایی پیش از خرید همراهتان هستیم:\n{1}",
		),
		'admin_new_order'   => array(
			'label'   => 'اطلاع سفارش جدید به مدیر',
			'group'   => 'admin',
			'vars'    => array(
				'{0}' => 'شماره سفارش',
				'{1}' => 'مبلغ کل سفارش',
			),
			'pattern' => 'سفارش جدید شماره {0} به مبلغ {1} در فروشگاه پوستا ثبت شد.',
		),
		'admin_consult_new' => array(
			'label'   => 'اطلاع درخواست مشاوره جدید به مدیر',
			'group'   => 'admin',
			'vars'    => array(
				'{0}' => 'شناسه درخواست مشاوره',
			),
			'pattern' => 'درخواست مشاوره جدید با شناسه {0} در پنل مدیریت پوستا ثبت شد.',
		),
	);
}

/** Return default non-secret SMS configuration.
 *
 * @return array<string,mixed> Default settings.
 */
function pousta_sms_defaults() {
	$events = array();
	foreach ( array_keys( pousta_sms_events_catalog() ) as $event_key ) {
		$events[ $event_key ] = array(
			'enabled' => false,
			'body_id' => 0,
		);
	}
	return array(
		'enabled'             => false,
		'mode'                => 'console',
		'token'               => '',
		'username'            => '',
		'password'            => '',
		'fallback_name'       => 'دوست گرامی',
		'admin_phone'         => '',
		'abandoned_delay_h'   => 2,
		'abandoned_delay_2_h' => 24,
		'events'              => $events,
	);
}

/** Read merged SMS settings (non-autoloaded).
 *
 * @return array<string,mixed> Current settings.
 */
function pousta_sms_get_settings() {
	$defaults = pousta_sms_defaults();
	$saved    = get_option( POUSTA_SMS_OPTION, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	$merged           = array_merge( $defaults, $saved );
	$merged['events'] = array();
	$saved_events     = isset( $saved['events'] ) && is_array( $saved['events'] ) ? $saved['events'] : array();
	foreach ( $defaults['events'] as $event_key => $event_default ) {
		$row                            = isset( $saved_events[ $event_key ] ) && is_array( $saved_events[ $event_key ] ) ? $saved_events[ $event_key ] : array();
		$merged['events'][ $event_key ] = array(
			'enabled' => ! empty( $row['enabled'] ),
			'body_id' => isset( $row['body_id'] ) ? absint( $row['body_id'] ) : 0,
		);
	}
	$merged['mode']                = in_array( $merged['mode'], array( 'console', 'classic' ), true ) ? $merged['mode'] : 'console';
	$merged['fallback_name']       = is_string( $merged['fallback_name'] ) && '' !== trim( $merged['fallback_name'] ) ? mb_substr( trim( $merged['fallback_name'] ), 0, 40 ) : 'دوست گرامی';
	$merged['abandoned_delay_h']   = max( 1, min( 168, absint( $merged['abandoned_delay_h'] ) ) );
	$merged['abandoned_delay_2_h'] = max( 2, min( 336, absint( $merged['abandoned_delay_2_h'] ) ) );
	return $merged;
}

/** Resolve one secret/config value from wp-config constant, environment, or saved option.
 *
 * @param string $constant Constant/env name.
 * @param string $option_key Key inside pousta_sms option.
 * @param array  $settings Preloaded settings array.
 * @return array{value:string,source:string} Resolved value and origin.
 */
function pousta_sms_resolve_config( $constant, $option_key, $settings ) {
	if ( defined( $constant ) && is_string( constant( $constant ) ) && '' !== trim( constant( $constant ) ) ) {
		return array(
			'value'  => trim( constant( $constant ) ),
			'source' => 'constant',
		);
	}
	$env = getenv( $constant );
	if ( is_string( $env ) && '' !== trim( $env ) ) {
		return array(
			'value'  => trim( $env ),
			'source' => 'env',
		);
	}
	$opt = isset( $settings[ $option_key ] ) && is_string( $settings[ $option_key ] ) ? trim( $settings[ $option_key ] ) : '';
	return array(
		'value'  => $opt,
		'source' => '' !== $opt ? 'option' : 'none',
	);
}

/** Return effective runtime connection credentials and source flags.
 *
 * @return array<string,mixed> Runtime connection descriptor.
 */
function pousta_sms_connection() {
	$settings = pousta_sms_get_settings();
	$enabled  = ! empty( $settings['enabled'] );
	if ( defined( 'POUSTA_MELIPAYAMAK_ENABLED' ) ) {
		$enabled = (bool) constant( 'POUSTA_MELIPAYAMAK_ENABLED' );
	}
	$mode_res = pousta_sms_resolve_config( 'POUSTA_MELIPAYAMAK_MODE', 'mode', $settings );
	$mode     = in_array( strtolower( $mode_res['value'] ), array( 'console', 'classic' ), true ) ? strtolower( $mode_res['value'] ) : 'console';
	$token    = pousta_sms_resolve_config( 'POUSTA_MELIPAYAMAK_TOKEN', 'token', $settings );
	$username = pousta_sms_resolve_config( 'POUSTA_MELIPAYAMAK_USERNAME', 'username', $settings );
	$password = pousta_sms_resolve_config( 'POUSTA_MELIPAYAMAK_PASSWORD', 'password', $settings );
	$ready    = 'console' === $mode
		? ( '' !== $token['value'] )
		: ( '' !== $username['value'] && '' !== $password['value'] );
	return array(
		'enabled'         => $enabled,
		'ready'           => $ready,
		'mode'            => $mode,
		'token'           => $token['value'],
		'token_source'    => $token['source'],
		'username'        => $username['value'],
		'username_source' => $username['source'],
		'password'        => $password['value'],
		'password_source' => $password['source'],
	);
}

/** Convert canonical or user phone input to MeliPayamak domestic format (09xxxxxxxxx).
 *
 * @param mixed $phone Raw or canonical phone.
 * @return string Domestic 11-digit mobile or empty string when invalid.
 */
function pousta_sms_format_phone( $phone ) {
	$canonical = pousta_normalize_mobile( $phone );
	if ( '' === $canonical ) {
		return '';
	}
	return '0' . substr( $canonical, 3 );
}

/** Mask a phone number for safe internal delivery logs (e.g. 0912***6789).
 *
 * @param string $phone Domestic or raw mobile.
 * @return string Masked number.
 */
function pousta_sms_mask_phone( $phone ) {
	$formatted = pousta_sms_format_phone( $phone );
	if ( '' === $formatted ) {
		return '***';
	}
	return substr( $formatted, 0, 4 ) . '***' . substr( $formatted, -4 );
}

/** Determine whether a string is a usable real customer display name.
 *
 * Rejects empty values, generated pousta_* logins, emails, and raw phone numbers.
 *
 * @param mixed $candidate Potential customer name.
 * @return bool True when safe and meaningful for greeting text.
 */
function pousta_sms_is_valid_name( $candidate ) {
	if ( ! is_string( $candidate ) ) {
		return false;
	}
	$name = trim( preg_replace( '/\s+/u', ' ', sanitize_text_field( $candidate ) ) );
	if ( '' === $name || mb_strlen( $name ) < 2 ) {
		return false;
	}
	if ( 0 === stripos( $name, 'pousta_' ) || false !== strpos( $name, '@' ) ) {
		return false;
	}
	if ( '' !== pousta_normalize_mobile( $name ) ) {
		return false;
	}
	return 1 !== preg_match( '/^[0-9۰-۹٠-٩\s+()-]+$/u', $name );
}

/** Resolve a readable customer name for SMS templates, falling back to a fixed label.
 *
 * @param int            $user_id WordPress user ID.
 * @param WC_Order|mixed $order   Optional WooCommerce order object.
 * @return string Safe readable name or configured fallback (default: دوست گرامی).
 */
function pousta_sms_customer_name( $user_id = 0, $order = null ) {
	$settings = pousta_sms_get_settings();
	$fallback = $settings['fallback_name'];

	$candidates = array();
	if ( is_object( $order ) && method_exists( $order, 'get_billing_first_name' ) ) {
		$candidates[] = $order->get_billing_first_name();
	}
	if ( $user_id > 0 ) {
		$user = get_userdata( $user_id );
		if ( $user instanceof WP_User ) {
			$candidates[] = $user->first_name;
			$candidates[] = get_user_meta( $user_id, 'billing_first_name', true );
			$candidates[] = $user->display_name;
		}
	}
	foreach ( $candidates as $candidate ) {
		if ( pousta_sms_is_valid_name( $candidate ) ) {
			return mb_substr( trim( preg_replace( '/\s+/u', ' ', sanitize_text_field( $candidate ) ) ), 0, 40 );
		}
	}
	return $fallback;
}

/** Sanitize a single pattern argument before sending to MeliPayamak.
 *
 * Removes newlines and semicolons (which are classic BaseServiceNumber delimiters).
 *
 * @param mixed $value Raw variable value.
 * @param int   $max_len Maximum character length.
 * @return string Clean single-line argument.
 */
function pousta_sms_clean_arg( $value, $max_len = 120 ) {
	if ( ! is_scalar( $value ) ) {
		return '';
	}
	$text = wp_strip_all_tags( (string) $value );
	$text = str_replace( array( "\r", "\n", "\t", ';' ), array( ' ', ' ', ' ', '،' ), $text );
	$text = trim( preg_replace( '/\s+/u', ' ', $text ) );
	return mb_substr( $text, 0, max( 1, $max_len ) );
}

/** Human-readable Persian labels for documented MeliPayamak classic error codes.
 *
 * @param string $code Returned value from BaseServiceNumber.
 * @return string Concise Persian explanation.
 */
function pousta_sms_error_label( $code ) {
	$map = array(
		'0'  => 'نام کاربری یا رمز عبور ملی‌پیامک نادرست است.',
		'2'  => 'اعتبار پنل ملی‌پیامک کافی نیست.',
		'3'  => 'محدودیت در ارسال روزانه.',
		'4'  => 'محدودیت در حجم ارسال.',
		'5'  => 'شماره فرستنده معتبر نیست.',
		'6'  => 'سامانه در حال به‌روزرسانی است.',
		'7'  => 'متن حاوی کلمه فیلترشده است.',
		'9'  => 'ارسال از خطوط عمومی از طریق وب‌سرویس مجاز نیست.',
		'10' => 'کاربر موردنظر فعال نیست.',
		'11' => 'ارسال نشده است.',
		'12' => 'مدارک کاربر کامل نیست.',
		'-1' => 'دسترسی وب‌سرویس فعال نیست.',
		'-2' => 'محدودیت تعداد شماره در هر درخواست.',
		'-3' => 'خط ارسالی تعریف نشده است.',
		'-4' => 'کد پترن (bodyId) نامعتبر یا تاییدنشده است.',
		'-5' => 'تعداد متغیرهای ارسالی با الگوی تاییدشده همخوانی ندارد.',
		'-6' => 'خطای داخلی سامانه پیامک.',
		'-7' => 'خطا در شماره گیرنده.',
		'35' => 'شماره در لیست سیاه مخابرات است یا الگو خدماتی نیست.',
	);
	return isset( $map[ $code ] ) ? $map[ $code ] : 'پاسخ ناموفق از ملی‌پیامک.';
}

/** Append a sanitized entry to the bounded non-autoload delivery log.
 *
 * Never logs OTP codes, credentials, passwords, tokens, or full phone numbers.
 *
 * @param string $event   Event key.
 * @param string $phone   Recipient mobile (masked before saving).
 * @param bool   $success Whether provider accepted the message.
 * @param string $detail  Safe status/error message.
 * @param string $rec_id  Optional provider receipt ID.
 */
function pousta_sms_log( $event, $phone, $success, $detail, $rec_id = '' ) {
	$log = get_option( POUSTA_SMS_LOG_OPTION, array() );
	if ( ! is_array( $log ) ) {
		$log = array();
	}
	array_unshift(
		$log,
		array(
			'time'    => time(),
			'event'   => sanitize_key( $event ),
			'phone'   => pousta_sms_mask_phone( $phone ),
			'success' => (bool) $success,
			'detail'  => mb_substr( sanitize_text_field( $detail ), 0, 160 ),
			'rec_id'  => preg_replace( '/[^0-9A-Za-z_-]/', '', substr( (string) $rec_id, 0, 40 ) ),
		)
	);
	$log = array_slice( $log, 0, POUSTA_SMS_LOG_MAX );
	if ( false === get_option( POUSTA_SMS_LOG_OPTION, false ) ) {
		add_option( POUSTA_SMS_LOG_OPTION, $log, '', false );
	} else {
		update_option( POUSTA_SMS_LOG_OPTION, $log, false );
	}
}

/** Send one approved pattern SMS via MeliPayamak.
 *
 * @param string   $phone   Mobile number (any Iranian format).
 * @param int      $body_id Approved MeliPayamak pattern ID.
 * @param string[] $args    Ordered values for {0}, {1}, ...
 * @param string   $event   Event identifier for logging.
 * @return array{ok:bool,rec_id:string,error:string} Structured result.
 */
function pousta_sms_send_pattern( $phone, $body_id, $args, $event = 'manual' ) {
	$to      = pousta_sms_format_phone( $phone );
	$body_id = absint( $body_id );
	$conn    = pousta_sms_connection();

	if ( '' === $to ) {
		return array(
			'ok'     => false,
			'rec_id' => '',
			'error'  => 'شماره موبایل گیرنده معتبر نیست.',
		);
	}
	if ( $body_id < 1 ) {
		return array(
			'ok'     => false,
			'rec_id' => '',
			'error'  => 'شناسه پترن (bodyId) تنظیم نشده است.',
		);
	}
	if ( ! $conn['enabled'] || ! $conn['ready'] ) {
		return array(
			'ok'     => false,
			'rec_id' => '',
			'error'  => 'سرویس پیامک ملی‌پیامک فعال یا پیکربندی نشده است.',
		);
	}

	$clean_args = array_values( array_map( 'pousta_sms_clean_arg', $args ) );

	/** Allow unit tests to intercept outbound MeliPayamak requests safely. */
	$mock = apply_filters( 'pousta_sms_mock_send', null, $to, $body_id, $clean_args, $event, $conn['mode'] );
	if ( is_array( $mock ) ) {
		$ok     = ! empty( $mock['ok'] );
		$rec_id = isset( $mock['rec_id'] ) ? (string) $mock['rec_id'] : '';
		$error  = isset( $mock['error'] ) ? (string) $mock['error'] : '';
		pousta_sms_log( $event, $to, $ok, $ok ? 'ارسال شبیه‌سازی‌شده موفق.' : $error, $rec_id );
		return array(
			'ok'     => $ok,
			'rec_id' => $rec_id,
			'error'  => $error,
		);
	}

	if ( 'console' === $conn['mode'] ) {
		$endpoint = 'https://console.melipayamak.com/api/send/shared/' . rawurlencode( $conn['token'] );
		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout'     => 8,
				'redirection' => 0,
				'sslverify'   => true,
				'headers'     => array(
					'Content-Type' => 'application/json; charset=utf-8',
					'Accept'       => 'application/json',
				),
				'body'        => wp_json_encode(
					array(
						'bodyId' => $body_id,
						'to'     => $to,
						'args'   => $clean_args,
					),
					JSON_UNESCAPED_UNICODE
				),
			)
		);
		$result   = pousta_sms_parse_console_response( $response );
	} else {
		$response = wp_remote_post(
			'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber',
			array(
				'timeout'     => 8,
				'redirection' => 0,
				'sslverify'   => true,
				'headers'     => array(
					'Accept' => 'application/json',
				),
				'body'        => array(
					'username' => $conn['username'],
					'password' => $conn['password'],
					'text'     => implode( ';', $clean_args ),
					'to'       => $to,
					'bodyId'   => $body_id,
				),
			)
		);
		$result   = pousta_sms_parse_classic_response( $response );
	}

	pousta_sms_log( $event, $to, $result['ok'], $result['ok'] ? 'ارسال موفق.' : $result['error'], $result['rec_id'] );
	return $result;
}

/** Decode a MeliPayamak HTTP response into a JSON array or safe error.
 *
 * @param array|WP_Error $response Response from wp_remote_post.
 * @return array{ok:bool,data:array<string,mixed>,error:string} Decoded payload.
 */
function pousta_sms_decode_response( $response ) {
	if ( is_wp_error( $response ) ) {
		return array(
			'ok'    => false,
			'data'  => array(),
			'error' => 'خطای ارتباط با سرور ملی‌پیامک.',
		);
	}
	$http = (int) wp_remote_retrieve_response_code( $response );
	$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
	if ( $http < 200 || $http >= 300 || ! is_array( $data ) ) {
		return array(
			'ok'    => false,
			'data'  => array(),
			'error' => 'پاسخ نامعتبر از سرویس ملی‌پیامک (HTTP ' . $http . ').',
		);
	}
	return array(
		'ok'    => true,
		'data'  => $data,
		'error' => '',
	);
}

/** Parse MeliPayamak Console Shared REST JSON response.
 *
 * @param array|WP_Error $response Response from wp_remote_post.
 * @return array{ok:bool,rec_id:string,error:string} Parsed status.
 */
function pousta_sms_parse_console_response( $response ) {
	$decoded = pousta_sms_decode_response( $response );
	if ( ! $decoded['ok'] ) {
		return array(
			'ok'     => false,
			'rec_id' => '',
			'error'  => $decoded['error'],
		);
	}
	$data   = $decoded['data'];
	$rec_id = isset( $data['recId'] ) && is_scalar( $data['recId'] ) ? trim( (string) $data['recId'] ) : '';
	$status = isset( $data['status'] ) && is_string( $data['status'] ) ? trim( $data['status'] ) : '';
	if ( '' !== $rec_id && ctype_digit( $rec_id ) && '0' !== $rec_id && strlen( $rec_id ) >= 5 ) {
		return array(
			'ok'     => true,
			'rec_id' => $rec_id,
			'error'  => '',
		);
	}
	return array(
		'ok'     => false,
		'rec_id' => '',
		'error'  => '' !== $status ? $status : 'ارسال توسط ملی‌پیامک تایید نشد.',
	);
}

/** Parse MeliPayamak Classic BaseServiceNumber REST response.
 *
 * Per official docs, a numeric Value with >= 15 digits is a successful recId;
 * smaller/negative values are documented error codes.
 *
 * @param array|WP_Error $response Response from wp_remote_post.
 * @return array{ok:bool,rec_id:string,error:string} Parsed status.
 */
function pousta_sms_parse_classic_response( $response ) {
	$decoded = pousta_sms_decode_response( $response );
	if ( ! $decoded['ok'] || ! isset( $decoded['data']['Value'] ) || ! is_scalar( $decoded['data']['Value'] ) ) {
		return array(
			'ok'     => false,
			'rec_id' => '',
			'error'  => $decoded['ok'] ? 'پاسخ نامعتبر از سرویس ملی‌پیامک.' : $decoded['error'],
		);
	}
	$value = trim( (string) $decoded['data']['Value'] );
	if ( ctype_digit( $value ) && strlen( $value ) >= 15 ) {
		return array(
			'ok'     => true,
			'rec_id' => $value,
			'error'  => '',
		);
	}
	return array(
		'ok'     => false,
		'rec_id' => '',
		'error'  => pousta_sms_error_label( $value ),
	);
}

/** Send a configured event SMS if enabled and given a valid bodyId.
 *
 * @param string   $event Event key from pousta_sms_events_catalog().
 * @param string   $phone Recipient mobile number.
 * @param string[] $args  Ordered arguments matching {0}, {1}, ...
 * @return array{ok:bool,rec_id:string,error:string} Send outcome.
 */
function pousta_sms_send_event( $event, $phone, $args ) {
	$catalog  = pousta_sms_events_catalog();
	$settings = pousta_sms_get_settings();
	if ( ! isset( $catalog[ $event ] ) || empty( $settings['events'][ $event ]['enabled'] ) ) {
		return array(
			'ok'     => false,
			'rec_id' => '',
			'error'  => 'این رویداد پیامکی غیرفعال است.',
		);
	}
	$body_id = absint( $settings['events'][ $event ]['body_id'] );
	if ( $body_id < 1 ) {
		return array(
			'ok'     => false,
			'rec_id' => '',
			'error'  => 'کد پترن برای این رویداد وارد نشده است.',
		);
	}
	return pousta_sms_send_pattern( $phone, $body_id, $args, $event );
}

/** Send an OTP verification code through the configured MeliPayamak OTP pattern.
 *
 * @param string $phone Canonical or local Iranian mobile.
 * @param string $code  Six-digit verification code.
 * @return bool Whether provider accepted delivery.
 */
function pousta_sms_send_otp( $phone, $code ) {
	$result = pousta_sms_send_event( 'otp', $phone, array( (string) $code ) );
	return ! empty( $result['ok'] );
}

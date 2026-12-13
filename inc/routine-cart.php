<?php
/** Session-bound routine cart mutations through the native WC cart.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

/** Serialize supported native cookie-session cart writes before WC loads the session. */
function pousta_routine_native_cart_lock() {
	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
	if ( ! class_exists( 'WC_Session_Handler' ) || 'POST' !== $method || 'WC_Session_Handler' !== apply_filters( 'woocommerce_session_handler', 'WC_Session_Handler' ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Routing only; native endpoints retain their own validation.
	$action = isset( $_POST['action'] ) && is_string( $_POST['action'] ) ? wp_unslash( $_POST['action'] ) : '';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Routing only.
	$wc_ajax = isset( $_GET['wc-ajax'] ) && is_string( $_GET['wc-ajax'] ) ? wp_unslash( $_GET['wc-ajax'] ) : '';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Routing only.
	$rest       = isset( $_GET['rest_route'] ) && is_string( $_GET['rest_route'] ) ? wp_unslash( $_GET['rest_route'] ) : '';
	$uri        = isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	$store_cart = 1 === preg_match( '~/wc/store/(?:v[0-9]+/)?cart(?:/|\?|$)~', $uri ) || 1 === preg_match( '~/wc/store/(?:v[0-9]+/)?cart(?:/|\?|$)~', $rest );
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Detect the native classic-cart form; WooCommerce validates the request.
	$classic = isset( $_POST['update_cart'] ) || isset( $_POST['apply_coupon'] ) || isset( $_POST['remove_coupon'] );
	if ( ! $store_cart && ! $classic && ! in_array( $action, array( 'pousta_routine_bootstrap', 'pousta_routine_add' ), true ) && ! in_array( $wc_ajax, array( 'add_to_cart', 'remove_from_cart', 'apply_coupon', 'remove_coupon' ), true ) ) {
		return;
	}
	$probe  = new WC_Session_Handler();
	$cookie = $probe->get_session_cookie();
	if ( ! is_array( $cookie ) || ! isset( $cookie[0] ) ) {
		return;
	}
	$keys = array( 'routine-cart:' . $cookie[0] );
	if ( is_user_logged_in() ) {
		$keys[] = 'routine-cart:' . get_current_user_id();
	}
	$locks = pousta_otp_lock( $keys );
	if ( false === $locks ) {
		wp_die( esc_html__( 'سبد در حال پردازش است؛ دوباره تلاش کنید.', 'pousta' ), '', array( 'response' => 409 ) );
	}
	add_action(
		'shutdown',
		static function () use ( $locks ) {
			pousta_otp_unlock( $locks );
		},
		9999
	);
}
add_action( 'before_woocommerce_init', 'pousta_routine_native_cart_lock' );

/** Require a browser request from the exact configured origin.
 *
 * @return bool Whether the origin matches.
 */
function pousta_routine_same_origin() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Read an origin header before checking the session-bound secret.
	$origin = isset( $_SERVER['HTTP_ORIGIN'] ) && is_string( $_SERVER['HTTP_ORIGIN'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_ORIGIN'] ) ) : '';
	$site   = wp_parse_url( home_url( '/' ) );
	$from   = wp_parse_url( $origin );
	if ( ! is_array( $site ) || ! is_array( $from ) || empty( $site['scheme'] ) || empty( $site['host'] ) || empty( $from['scheme'] ) || empty( $from['host'] ) || isset( $from['user'] ) || isset( $from['pass'] ) || isset( $from['path'] ) || isset( $from['query'] ) || isset( $from['fragment'] ) ) {
		return false;
	}
	$site_port = isset( $site['port'] ) ? (int) $site['port'] : ( 'https' === strtolower( $site['scheme'] ) ? 443 : 80 );
	$from_port = isset( $from['port'] ) ? (int) $from['port'] : ( 'https' === strtolower( $from['scheme'] ) ? 443 : 80 );
	return strtolower( $site['scheme'] ) === strtolower( $from['scheme'] ) && strtolower( $site['host'] ) === strtolower( $from['host'] ) && $site_port === $from_port;
}

/** Load only the native WC cart/session in supported AJAX requests.
 *
 * @return bool Whether a native session is ready.
 */
function pousta_routine_load_cart() {
	if ( ! function_exists( 'wc_load_cart' ) ) {
		return false;
	}
	wc_load_cart();
	return WC()->session instanceof WC_Session_Handler;
}

/** Opaque session-scoped ledger name for one bounded operation.
 *
 * @param string $session_id Native WC session identifier.
 * @param string $operation Random identifier.
 * @return string Transient key.
 */
function pousta_routine_ledger_key( $session_id, $operation ) {
	return 'pousta_rt_' . substr( hash_hmac( 'sha256', $session_id . ':' . $operation, wp_salt( 'auth' ) ), 0, 40 );
}

/** Refresh native cart fields, including values removed by another request.
 *
 * @param WC_Session_Handler $session Native cookie session.
 * @return array Current serialized session record.
 */
function pousta_routine_refresh_session( $session ) {
	if ( ! $session->has_session() ) {
		return array();
	}
	if ( function_exists( 'wp_cache_flush_runtime' ) ) {
		wp_cache_flush_runtime();
	}
	$fresh = $session->get_session_data();
	foreach ( array( 'cart', 'cart_totals', 'applied_coupons', 'coupon_discount_totals', 'coupon_discount_tax_totals', 'removed_cart_contents' ) as $key ) {
		if ( ! array_key_exists( $key, $fresh ) ) {
			$session->set( $key, null );
		}
	}
	foreach ( $fresh as $key => $value ) {
		$session->set( $key, maybe_unserialize( $value ) );
	}
	return $fresh;
}

/** Issue an unpredictable secret to the current native WC session, never a shared guest nonce. */
function pousta_routine_cart_bootstrap() {
	if ( ! pousta_routine_same_origin() || ! pousta_routine_load_cart() ) {
		wp_send_json_error( array( 'message' => 'دسترسی به سبد ممکن نیست.' ), 403 );
	}
	$session = WC()->session;
	if ( ! $session instanceof WC_Session_Handler ) {
		wp_send_json_error( array( 'message' => 'نشست سبد پشتیبانی نمی‌شود.' ), 503 );
	}
	$locks = pousta_otp_lock( array( 'routine-cart:' . $session->get_customer_id() ) );
	if ( false === $locks ) {
		wp_send_json_error( array( 'message' => 'سبد در حال پردازش است؛ دوباره تلاش کنید.' ), 409 );
	}
	pousta_routine_refresh_session( $session );
	$token = $session->get( 'pousta_routine_token' );
	if ( ! is_string( $token ) || ! preg_match( '/^[a-f0-9]{64}$/D', $token ) ) {
		$token = bin2hex( random_bytes( 32 ) );
		$session->set( 'pousta_routine_token', $token );
	}
	$session->set_customer_session_cookie( true );
	$session->save_data();
	pousta_otp_unlock( $locks );
	if ( pousta_otp_database_failed() ) {
		wp_send_json_error( array( 'message' => 'ذخیرهٔ نشست سبد ممکن نیست.' ), 503 );
	}
	$operation = bin2hex( random_bytes( 16 ) );
	$ledger    = pousta_routine_ledger_key( $session->get_customer_id(), $operation );
	if ( ! set_transient(
		$ledger,
		array(
			'state' => 'issued',
			'items' => array(),
		),
		3600
	) ) {
		wp_send_json_error( array( 'message' => 'آماده‌سازی سبد ممکن نشد.' ), 503 );
	}
	nocache_headers();
	wp_send_json_success(
		array(
			'token'     => $token,
			'operation' => $operation,
		)
	);
}
add_action( 'wp_ajax_pousta_routine_bootstrap', 'pousta_routine_cart_bootstrap' );
add_action( 'wp_ajax_nopriv_pousta_routine_bootstrap', 'pousta_routine_cart_bootstrap' );

/** Validate an exact real variation against the requested parent and attributes.
 *
 * @param WC_Product $product Parent product.
 * @param int        $variation_id Selected variation or zero.
 * @param mixed      $attributes Exact native attributes.
 * @param float|null $budget Optional per-item ceiling.
 * @return bool Whether the selected item is eligible.
 */
function pousta_routine_exact_variation( $product, $variation_id, $attributes, $budget ) {
	if ( ! is_array( $attributes ) ) {
		return false;
	}
	if ( $product->is_type( 'simple' ) ) {
		return 0 === $variation_id && ! $attributes && ( null === $budget || (float) $product->get_price() <= $budget );
	}
	if ( ! $product instanceof WC_Product_Variable || ! $variation_id ) {
		return false;
	}
	$variation = wc_get_product( $variation_id );
	if ( ! $variation instanceof WC_Product_Variation || $variation->get_parent_id() !== $product->get_id() || ! pousta_routine_variation( $variation, $budget ) ) {
		return false;
	}
	$expected = $variation->get_variation_attributes();
	if ( ! $expected || count( $attributes ) !== count( $expected ) ) {
		return false;
	}
	foreach ( $expected as $key => $value ) {
		if ( ! isset( $attributes[ $key ] ) || ! is_string( $attributes[ $key ] ) ) {
			return false;
		}
		if ( '' === $value ) {
			$name    = 0 === strpos( $key, 'attribute_' ) ? substr( $key, 10 ) : '';
			$options = $product->get_variation_attributes();
			$allowed = isset( $options[ $name ] ) ? $options[ $name ] : array();
			if ( taxonomy_exists( $name ) ) {
				$allowed = array_map( 'sanitize_title', $allowed );
			}
			if ( ! in_array( $attributes[ $key ], $allowed, true ) ) {
				return false;
			}
		} elseif ( ! hash_equals( $value, $attributes[ $key ] ) ) {
			return false;
		}
	}
	return true;
}

/** Validate and add one submitted product without trusting browser prices or metadata.
 *
 * @param mixed      $item Untrusted item.
 * @param string     $skin Chosen skin.
 * @param float|null $budget Optional price ceiling.
 * @param array      $seen Previously processed product/variation keys.
 * @return array Per-item result.
 */
function pousta_routine_add_item( $item, $skin, $budget, &$seen ) {
	$failed = array(
		'ok'      => false,
		'message' => 'این محصول با شرایط فعلی قابل افزودن نیست.',
	);
	if ( ! is_array( $item ) || ! isset( $item['product'], $item['variation'], $item['quantity'], $item['step'], $item['period'], $item['attributes'] ) || ! is_int( $item['product'] ) || ! is_int( $item['variation'] ) || ! is_int( $item['quantity'] ) || $item['product'] < 1 || $item['variation'] < 0 || $item['quantity'] < 1 || $item['quantity'] > 20 || ! is_string( $item['step'] ) || ! is_string( $item['period'] ) ) {
		return $failed;
	}
	if ( ! is_array( $item['attributes'] ) ) {
		return $failed;
	}
	$attributes = $item['attributes'];
	ksort( $attributes );
	$key = $item['product'] . ':' . $item['variation'] . ':' . wp_json_encode( $attributes );
	if ( isset( $seen[ $key ] ) ) {
		return $failed;
	}
	$seen[ $key ] = true;
	$product      = wc_get_product( $item['product'] );
	if ( ! $product instanceof WC_Product || ! pousta_quiz_routine_slot( $product, $skin, $item['step'], $item['period'], $budget ) || ! pousta_routine_exact_variation( $product, $item['variation'], $item['attributes'], $budget ) || ( $product->is_sold_individually() && 1 !== $item['quantity'] ) ) {
		return $failed;
	}
	$selected_product = $item['variation'] ? wc_get_product( $item['variation'] ) : $product;
	if ( ! $selected_product instanceof WC_Product || $item['quantity'] < $selected_product->get_min_purchase_quantity() || ( $selected_product->get_max_purchase_quantity() >= 0 && $item['quantity'] > $selected_product->get_max_purchase_quantity() ) ) {
		return $failed;
	}
	$valid = apply_filters( 'woocommerce_add_to_cart_validation', true, $item['product'], $item['quantity'], $item['variation'], $item['attributes'] );
	if ( ! $valid || ! WC()->cart->add_to_cart( $item['product'], $item['quantity'], $item['variation'], $item['attributes'] ) ) {
		return $failed;
	}
	return array(
		'ok'      => true,
		'message' => 'به سبد خرید افزوده شد.',
	);
}

/** Process one idempotent partial-success operation inside a session-specific database lock.
 *
 * @throws RuntimeException If the operation cannot be recorded safely.
 */
function pousta_routine_cart_add() {
	if ( ! pousta_routine_same_origin() || ! pousta_routine_load_cart() ) {
		wp_send_json_error( array( 'message' => 'دسترسی به سبد ممکن نیست.' ), 403 );
	}
	$session = WC()->session;
	if ( ! $session instanceof WC_Session_Handler || ! $session->has_session() ) {
		wp_send_json_error( array( 'message' => 'نشست سبد موجود نیست.' ), 403 );
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Bounded JSON is decoded and fields are validated below.
	$raw  = isset( $_POST['payload'] ) && is_string( $_POST['payload'] ) ? wp_unslash( $_POST['payload'] ) : '';
	$data = strlen( $raw ) <= 16000 ? json_decode( $raw, true ) : null;
	if ( ! is_array( $data ) || ! isset( $data['token'], $data['operation'], $data['skin'], $data['concern'], $data['time'], $data['items'] ) || ! is_string( $data['token'] ) || ! is_string( $data['operation'] ) || ! preg_match( '/^[a-f0-9]{32}$/D', $data['operation'] ) || ! array_key_exists( 'budget', $data ) || ! pousta_routine_valid_preferences( $data['skin'], $data['concern'], $data['time'], $data['budget'] ) || ! is_array( $data['items'] ) || ! count( $data['items'] ) || count( $data['items'] ) > 5 ) {
		wp_send_json_error( array( 'message' => 'درخواست معتبر نیست.' ), 403 );
	}
	$session_id = $session->get_customer_id();
	$locks      = pousta_otp_lock( array( 'routine-cart:' . $session_id ) );
	if ( false === $locks ) {
		wp_send_json_error( array( 'message' => 'سبد در حال پردازش است؛ دوباره تلاش کنید.' ), 409 );
	}
	$ledger = pousta_routine_ledger_key( $session_id, $data['operation'] );
	try {
		$fresh = pousta_routine_refresh_session( $session );
		$token = isset( $fresh['pousta_routine_token'] ) ? maybe_unserialize( $fresh['pousta_routine_token'] ) : null;
		if ( ! is_string( $token ) || ! hash_equals( $token, $data['token'] ) ) {
			pousta_otp_unlock( $locks );
			wp_send_json_error( array( 'message' => 'نشست سبد معتبر نیست.' ), 403 );
		}
		WC()->cart->get_cart_from_session();
		$payload = array_intersect_key( $data, array_flip( array( 'skin', 'concern', 'time', 'budget', 'items' ) ) );
		foreach ( $payload['items'] as &$payload_item ) {
			if ( is_array( $payload_item ) ) {
				if ( isset( $payload_item['attributes'] ) && is_array( $payload_item['attributes'] ) ) {
					ksort( $payload_item['attributes'] );
				}
				ksort( $payload_item );
			}
		}
		unset( $payload_item );
		ksort( $payload );
		$fingerprint = hash( 'sha256', wp_json_encode( $payload ) );
		$prior       = get_transient( $ledger );
		if ( ! is_array( $prior ) ) {
			$result = array(
				'state' => 'expired',
				'items' => array(),
			);
		} elseif ( 'issued' !== $prior['state'] && ( ! isset( $prior['fingerprint'] ) || ! hash_equals( $prior['fingerprint'], $fingerprint ) ) ) {
			$result = array(
				'state' => 'rejected',
				'items' => array(),
			);
		} elseif ( 'issued' !== $prior['state'] ) {
			$result = $prior;
		} else {
			// An interrupted operation remains uncertain and cannot be replayed.
			$result = array(
				'state'       => 'processing',
				'items'       => array(),
				'fingerprint' => $fingerprint,
			);
			if ( ! set_transient( $ledger, $result, 3600 ) ) {
				throw new RuntimeException( 'Routine operation could not be recorded.' );
			}
			$seen   = array();
			$budget = null === $data['budget'] ? null : (float) $data['budget'];
			foreach ( $data['items'] as $item ) {
				$period            = is_array( $item ) && isset( $item['period'] ) ? $item['period'] : null;
				$result['items'][] = 'both' === $data['time'] || $data['time'] === $period ? pousta_routine_add_item( $item, $data['skin'], $budget, $seen ) : array(
					'ok'      => false,
					'message' => 'زمان انتخابی معتبر نیست.',
				);
				WC()->cart->calculate_totals();
				$session->save_data();
				if ( pousta_otp_database_failed() || ! set_transient( $ledger, $result, 3600 ) ) {
					throw new RuntimeException( 'Routine result could not be saved.' );
				}
			}
			$result['state'] = 'complete';
			if ( ! set_transient( $ledger, $result, 3600 ) ) {
				throw new RuntimeException( 'Routine completion could not be recorded.' );
			}
		}
		$result['count'] = WC()->cart->get_cart_contents_count();
		ob_start();
		woocommerce_mini_cart();
		$result['mini_cart'] = ob_get_clean();
	} finally {
		pousta_otp_unlock( $locks );
	}
	nocache_headers();
	wp_send_json_success( $result );
}
add_action( 'wp_ajax_pousta_routine_add', 'pousta_routine_cart_add' );
add_action( 'wp_ajax_nopriv_pousta_routine_add', 'pousta_routine_cart_add' );

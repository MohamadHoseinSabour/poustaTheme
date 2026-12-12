<?php
/** Native cart and authenticated checkout boundaries.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

/** Check OTP proof attached to this exact native customer session.
 *
 * Password authentication and user-wide metadata are not OTP proof. Until a
 * verified OTP flow creates this session field, new checkout fails closed.
 *
 * @return bool Whether the current customer session carries unexpired proof.
 */
function pousta_checkout_has_otp_proof() {
	if ( ! is_user_logged_in() ) {
		return false;
	}
	$user = wp_get_current_user();
	if ( ! function_exists( 'pousta_otp_customer_eligible' ) || ! pousta_otp_customer_eligible( $user ) ) {
		return false;
	}
	$token = wp_get_session_token();
	if ( ! $token ) {
		return false;
	}
	$session = WP_Session_Tokens::get_instance( $user->ID )->get( $token );
	return is_array( $session ) && isset( $session['pousta_otp_until'], $session['pousta_otp_identity'], $session['expiration'] )
		&& is_int( $session['pousta_otp_until'] ) && $session['pousta_otp_until'] > time()
		&& (int) $session['expiration'] > time()
		&& function_exists( 'pousta_otp_identity_valid' ) && pousta_otp_identity_valid( $user->ID, $session['pousta_otp_identity'] );
}

/** Present a truthful entry state without changing the cart or existing order endpoints.
 *
 * @param string $content Page content.
 * @return string Page content.
 */
function pousta_checkout_guest_content( $content ) {
	if ( is_admin() || ! in_the_loop() || ! is_main_query() || pousta_checkout_has_otp_proof() || ! function_exists( 'is_checkout' ) || ! is_checkout() || is_checkout_pay_page() || is_order_received_page() ) {
		return $content;
	}
	$checkout = pousta_wc_page_url( 'checkout' );
	$account  = $checkout ? wp_login_url( $checkout ) : '';
	$cart     = pousta_wc_page_url( 'cart' );
	$html     = '<section class="pousta-auth-required"><h2>' . esc_html__( 'برای ادامه وارد حساب کاربری شوید', 'pousta' ) . '</h2><p>' . esc_html__( 'سبد خرید شما حفظ می‌شود. ورود با کد پیامکی هنوز در دسترس نیست.', 'pousta' ) . '</p>';
	if ( $account ) {
		$html .= '<a class="button" href="' . esc_url( $account ) . '">' . esc_html__( 'ورود به حساب کاربری', 'pousta' ) . '</a>';
	}
	if ( $cart ) {
		$html .= ' <a href="' . esc_url( $cart ) . '">' . esc_html__( 'بازگشت به سبد خرید', 'pousta' ) . '</a>';
	}
	return $html . '</section>';
}
add_filter( 'the_content', 'pousta_checkout_guest_content', 20 );

/** Deny classic checkout before processing or order creation.
 *
 * @throws Exception When the customer is not authenticated.
 */
function pousta_checkout_require_authentication() {
	if ( ! pousta_checkout_has_otp_proof() ) {
		throw new Exception( esc_html__( 'برای ثبت سفارش تأیید شماره موبایل لازم است.', 'pousta' ) );
	}
}
add_action( 'woocommerce_before_checkout_process', 'pousta_checkout_require_authentication', 1 );

/** Whether a physical cart has no active shipping methods at all.
 *
 * @return bool True when configuration cannot offer a delivery method.
 */
function pousta_checkout_missing_shipping() {
	if ( ! pousta_cart_available() || ! function_exists( 'wc_get_shipping_method_count' ) || ( wc_shipping_enabled() && wc_get_shipping_method_count( true ) > 0 ) ) {
		return false;
	}
	foreach ( WC()->cart->get_cart() as $item ) {
		if ( isset( $item['data'] ) && $item['data']->needs_shipping() ) {
			return true;
		}
	}
	return false;
}

/** Show a truthful missing-delivery state in the native checkout. */
function pousta_checkout_missing_shipping_notice() {
	if ( pousta_checkout_missing_shipping() ) {
		wc_print_notice( __( 'روش ارسال برای کالاهای سبد تنظیم نشده است؛ برای ادامه با فروشگاه تماس بگیرید.', 'pousta' ), 'notice' );
	}
}
add_action( 'woocommerce_before_checkout_form', 'pousta_checkout_missing_shipping_notice', 5 );

/** Stop classic checkout when physical products have no configured delivery method. */
function pousta_checkout_validate_shipping() {
	if ( pousta_checkout_missing_shipping() ) {
		wc_add_notice( __( 'روش ارسال برای کالاهای سبد تنظیم نشده است.', 'pousta' ), 'error' );
	}
}
add_action( 'woocommerce_checkout_process', 'pousta_checkout_validate_shipping', 1 );

/** Stop the new-order Store API before payment when no shipping method exists.
 *
 * @param WC_Order        $order Native draft order.
 * @param WP_REST_Request $request Store API request.
 * @throws Automattic\WooCommerce\StoreApi\Exceptions\RouteException When delivery is unavailable.
 */
function pousta_store_checkout_validate_shipping( $order, $request ) {
	if ( 'POST' === $request->get_method() && '/wc/store/v1/checkout' === untrailingslashit( $request->get_route() ) && pousta_checkout_missing_shipping() ) {
		throw new Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'pousta_shipping_unavailable', esc_html__( 'روش ارسال برای کالاهای سبد تنظیم نشده است.', 'pousta' ), 400 );
	}
}
add_action( 'woocommerce_store_api_checkout_update_order_from_request', 'pousta_store_checkout_validate_shipping', 1, 2 );

/** Deny only the new-cart checkout route before it creates or updates a draft.
 *
 * @param mixed           $result Existing dispatch result.
 * @param WP_REST_Server  $server REST server.
 * @param WP_REST_Request $request Request.
 * @return mixed Existing result or authentication error.
 */
function pousta_store_checkout_require_authentication( $result, $server, $request ) {
	if ( null === $result && ! pousta_checkout_has_otp_proof() && preg_match( '#^/wc/store/v1/checkout/?$#', $request->get_route() ) ) {
		return new WP_Error( 'pousta_checkout_auth_required', __( 'برای ثبت سفارش تأیید شماره موبایل لازم است.', 'pousta' ), array( 'status' => 401 ) );
	}
	return $result;
}
add_filter( 'rest_pre_dispatch', 'pousta_store_checkout_require_authentication', 10, 3 );

/** Prevent public caching of customer-specific commerce pages. */
function pousta_checkout_no_cache() {
	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
		wc_nocache_headers();
	}
}
add_action( 'template_redirect', 'pousta_checkout_no_cache', 1 );

/** Keep cart and checkout presentation local and scoped. */
function pousta_checkout_assets() {
	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() ) ) {
		wp_enqueue_style( 'pousta-checkout', get_template_directory_uri() . '/assets/css/checkout.css', array( 'pousta-shell' ), wp_get_theme()->get( 'Version' ) );
	}
}
add_action( 'wp_enqueue_scripts', 'pousta_checkout_assets' );

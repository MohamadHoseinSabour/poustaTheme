<?php
/** Customer account and phone sign-in presentation.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

/** Render the same phone form for account and checkout.
 *
 * @param string $destination Allowlisted return destination.
 * @return string Form markup.
 */
function pousta_auth_form( $destination = 'account' ) {
	$return = pousta_wc_page_url( 'checkout' === $destination ? 'checkout' : 'myaccount' );
	if ( ! $return ) {
		$return = home_url( '/' );
	}
	ob_start();
	?>
	<section class="pousta-auth" data-pousta-auth data-return="<?php echo esc_url( $return ); ?>">
		<h2><?php esc_html_e( 'ورود یا ساخت حساب', 'pousta' ); ?></h2>
		<p><?php esc_html_e( 'شماره موبایل خود را وارد کنید تا کد ورود دریافت کنید.', 'pousta' ); ?></p>
		<?php if ( 'checkout' === $destination ) : ?>
			<p><?php esc_html_e( 'کالاها و کد تخفیف سبد شما برای ادامه خرید حفظ می‌شوند.', 'pousta' ); ?></p>
		<?php endif; ?>
		<form data-auth-phone method="post">
			<fieldset disabled data-auth-fields>
			<label for="pousta-phone"><?php esc_html_e( 'شماره موبایل', 'pousta' ); ?></label>
			<input id="pousta-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel-national" dir="ltr" required maxlength="32" placeholder="09xxxxxxxxx">
			<button type="submit"><?php esc_html_e( 'دریافت کد ورود', 'pousta' ); ?></button>
			</fieldset>
		</form>
		<form data-auth-code method="post" hidden>
			<fieldset disabled data-auth-fields>
			<label for="pousta-code"><?php esc_html_e( 'کد شش‌رقمی ورود', 'pousta' ); ?></label>
			<input id="pousta-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" dir="ltr" required maxlength="6" pattern="[0-9۰-۹٠-٩]{6}">
			<button type="submit"><?php esc_html_e( 'تأیید و ادامه', 'pousta' ); ?></button>
			<div class="pousta-auth-actions"><button type="button" data-auth-resend><?php esc_html_e( 'ارسال دوباره کد', 'pousta' ); ?></button><button type="button" data-auth-change><?php esc_html_e( 'تغییر شماره', 'pousta' ); ?></button></div>
			</fieldset>
		</form>
		<p class="pousta-auth-status" role="status" aria-live="polite" data-auth-status></p>
		<?php if ( is_user_logged_in() && function_exists( 'wc_logout_url' ) ) : ?>
			<p><a href="<?php echo esc_url( wc_logout_url( $return ) ); ?>"><?php esc_html_e( 'خروج از نشست فعلی', 'pousta' ); ?></a></p>
		<?php endif; ?>
		<noscript><p><?php esc_html_e( 'برای ورود با کد، جاوااسکریپت مرورگر را فعال کنید.', 'pousta' ); ?></p></noscript>
	</section>
	<?php
	return (string) ob_get_clean();
}

/** Replace only unverified customer account page output.
 *
 * @param string $content Page content.
 * @return string Filtered content.
 */
function pousta_account_auth_content( $content ) {
	if ( is_admin() || ! in_the_loop() || ! is_main_query() || ! function_exists( 'is_account_page' ) || ! is_account_page() || pousta_checkout_has_otp_proof() || is_wc_endpoint_url( 'customer-logout' ) ) {
		return $content;
	}
	return pousta_auth_form();
}
add_filter( 'the_content', 'pousta_account_auth_content', 20 );

/** Give native account endpoints concise Persian labels.
 *
 * @param array $items Native menu items.
 * @return array Menu items.
 */
function pousta_account_menu_labels( $items ) {
	if ( is_user_logged_in() && function_exists( 'wc_get_customer_available_downloads' ) && ! wc_get_customer_available_downloads( get_current_user_id() ) ) {
		unset( $items['downloads'] );
	}
	$labels = array(
		'dashboard'       => 'حساب کاربری',
		'orders'          => 'سفارش‌ها',
		'edit-address'    => 'آدرس‌ها',
		'edit-account'    => 'اطلاعات حساب',
		'customer-logout' => 'خروج',
	);
	foreach ( $labels as $key => $label ) {
		if ( isset( $items[ $key ] ) ) {
			$items[ $key ] = $label;
		}
	}
	return $items;
}
add_filter( 'woocommerce_account_menu_items', 'pousta_account_menu_labels' );

/** Welcome customers without displaying a generated login identifier. */
function pousta_account_dashboard() {
	$user = wp_get_current_user();
	$name = trim( $user->first_name );
	printf( '<h2>%s</h2>', esc_html( $name ? sprintf( /* translators: %s: customer first name. */ __( '%s، خوش آمدید', 'pousta' ), $name ) : __( 'به حساب کاربری خود خوش آمدید', 'pousta' ) ) );
	echo '<p>' . esc_html__( 'از اینجا می‌توانید سفارش‌ها، آدرس‌ها و اطلاعات حساب خود را مدیریت کنید.', 'pousta' ) . '</p>';
}

/** Block native customer account mutations before WooCommerce processes them. */
function pousta_account_guard() {
	if ( ! is_user_logged_in() || current_user_can( 'manage_options' ) || pousta_checkout_has_otp_proof() || ! function_exists( 'is_account_page' ) || ! is_account_page() || is_wc_endpoint_url( 'customer-logout' ) ) {
		return;
	}
	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
	if ( 'POST' === $method || is_wc_endpoint_url( 'delete-payment-method' ) || is_wc_endpoint_url( 'set-default-payment-method' ) ) {
		wp_die( esc_html__( 'برای تغییر اطلاعات، ابتدا ورود با کد را تأیید کنید.', 'pousta' ), '', array( 'response' => 403 ) );
	}
}
add_action( 'wp', 'pousta_account_guard', 1 );

/** WooCommerce processes these POST actions on any front-end URL. */
function pousta_account_post_guard() {
	if ( is_admin() || ! is_user_logged_in() || current_user_can( 'manage_options' ) || pousta_checkout_has_otp_proof() ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Guard runs before native handlers verify their nonces.
	$action = isset( $_POST['action'] ) && is_string( $_POST['action'] ) ? sanitize_key( wp_unslash( $_POST['action'] ) ) : '';
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Block this native handler before its own nonce check.
	$add_payment = isset( $_POST['woocommerce_add_payment_method'], $_POST['payment_method'] );
	if ( in_array( $action, array( 'save_account_details', 'edit_address' ), true ) || $add_payment ) {
		wp_die( esc_html__( 'برای تغییر اطلاعات، ابتدا ورود با کد را تأیید کنید.', 'pousta' ), '', array( 'response' => 403 ) );
	}
}
add_action( 'wp_loaded', 'pousta_account_post_guard', 1 );

/** Keep account actions requiring ownership behind OTP, including cancellation. */
function pousta_account_cancel_guard() {
	if ( ! is_admin() && ( isset( $_GET['cancel_order'] ) || isset( $_GET['order_again'] ) ) && is_user_logged_in() && ! current_user_can( 'manage_options' ) && ! pousta_checkout_has_otp_proof() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		wp_die( esc_html__( 'برای تغییر سفارش، ابتدا ورود با کد را تأیید کنید.', 'pousta' ), '', array( 'response' => 403 ) );
	}
}
add_action( 'wp_loaded', 'pousta_account_cancel_guard', 1 );

/** Enqueue local account assets only when needed. */
function pousta_account_assets() {
	if ( ! function_exists( 'is_account_page' ) || ! ( is_account_page() || is_checkout() ) ) {
		return;
	}
	$version = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'pousta-account', get_template_directory_uri() . '/assets/css/account.css', array( 'pousta-shell' ), $version );
	wp_enqueue_script( 'pousta-account', get_template_directory_uri() . '/assets/js/account.js', array(), $version, true );
	$config = array(
		'base'  => esc_url_raw( rest_url( 'pousta/v1/otp/' ) ),
		'nonce' => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
	);
	wp_add_inline_script( 'pousta-account', 'window.poustaAccount=' . wp_json_encode( $config ) . ';', 'before' );
}
add_action( 'wp_enqueue_scripts', 'pousta_account_assets' );

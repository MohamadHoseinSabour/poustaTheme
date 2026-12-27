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

/** Replace only unverified non-admin customer account page output.
 *
 * @param string $content Page content.
 * @return string Filtered content.
 */
function pousta_account_auth_content( $content ) {
	if ( is_admin() || ! in_the_loop() || ! is_main_query() || ! function_exists( 'is_account_page' ) || ! is_account_page() || pousta_checkout_has_otp_proof() || current_user_can( 'manage_options' ) || is_wc_endpoint_url( 'customer-logout' ) ) {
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

/** Render a reference-aligned dashboard greeting, summary and native shortcut tiles. */
function pousta_account_dashboard() {
	$user      = wp_get_current_user();
	$full_name = trim( $user->first_name . ' ' . $user->last_name );
	$display   = '' !== $full_name ? $full_name : ( 0 !== strpos( (string) $user->display_name, 'pousta_' ) ? trim( (string) $user->display_name ) : '' );
	$initials  = '';
	if ( '' !== $display ) {
		$words = preg_split( '/\s+/u', $display, -1, PREG_SPLIT_NO_EMPTY );
		if ( is_array( $words ) ) {
			$letters = array();
			foreach ( array_slice( $words, 0, 2 ) as $word ) {
				$letters[] = function_exists( 'mb_substr' ) ? mb_substr( $word, 0, 1, 'UTF-8' ) : substr( $word, 0, 1 );
			}
			$initials = implode( ' ', array_filter( $letters ) );
		}
	}
	$account_url = pousta_wc_page_url( 'myaccount' );
	$logout_url  = function_exists( 'wc_logout_url' ) ? wc_logout_url( $account_url ? $account_url : home_url( '/' ) ) : wp_logout_url( home_url( '/' ) );
	$email       = is_email( $user->user_email ) ? $user->user_email : '';
	$subtitle    = $email ? $email . ' · ' . __( 'حساب کاربری پوستا', 'pousta' ) : __( 'حساب کاربری پوستا', 'pousta' );

	echo '<section class="pousta-account-hero" aria-labelledby="pousta-account-greeting">';
	echo '<div class="pousta-account-hero-main"><span class="pousta-account-avatar" aria-hidden="true">';
	if ( '' !== $initials ) {
		echo '<span data-pousta-account-identity>' . esc_html( $initials ) . '</span>';
	} else {
		pousta_icon( 'user' );
	}
	echo '</span><div class="pousta-account-hero-copy" data-pousta-account-identity>';
	printf(
		'<h2 id="pousta-account-greeting">%s</h2>',
		esc_html(
			'' !== $display
				? sprintf( /* translators: %s: customer display name. */ __( 'سلام %s', 'pousta' ), $display )
				: __( 'به حساب کاربری خود خوش آمدید', 'pousta' )
		)
	);
	echo '<p class="pousta-account-hero-sub">' . esc_html( $subtitle ) . '</p></div></div>';
	printf(
		'<a class="pousta-account-logout" href="%s" aria-label="%s">%s</a>',
		esc_url( $logout_url ),
		esc_attr__( 'خروج از حساب کاربری', 'pousta' ),
		esc_html__( 'خروج', 'pousta' )
	);
	echo '</section>';

	echo '<div class="pousta-account-intro"><p>';
	esc_html_e( 'از پیشخوان حساب کاربری خود می‌توانید سفارش‌های اخیر، آدرس‌های صورتحساب و ارسال، اطلاعات حساب و علاقه‌مندی‌ها را مدیریت کنید.', 'pousta' );
	echo '</p></div>';

	if ( ! function_exists( 'wc_get_account_endpoint_url' ) ) {
		return;
	}
	$orders_count = function_exists( 'wc_get_customer_order_count' ) ? (int) wc_get_customer_order_count( $user->ID ) : 0;
	$orders_meta  = $orders_count > 0
		? sprintf( /* translators: %s: order count. */ __( '%s سفارش ثبت‌شده', 'pousta' ), number_format_i18n( $orders_count ) )
		: __( 'مشاهده وضعیت سفارش‌ها', 'pousta' );
	$address_meta = function_exists( 'wc_shipping_enabled' ) && wc_shipping_enabled()
		? __( 'صورتحساب و حمل‌ونقل', 'pousta' )
		: __( 'نشانی صورتحساب', 'pousta' );
	$saved        = get_user_meta( $user->ID, '_pousta_wishlist', true );
	$wish_meta    = __( 'مشاهده محصولات برگزیده', 'pousta' );
	if ( is_array( $saved ) && $saved && count( $saved ) <= 20 && function_exists( 'pousta_wishlist_product_valid' ) ) {
		$wish_count = count( array_filter( $saved, 'pousta_wishlist_product_valid' ) );
		if ( $wish_count > 0 ) {
			$wish_meta = sprintf( /* translators: %s: saved wishlist item count. */ __( '%s محصول ذخیره‌شده', 'pousta' ), number_format_i18n( $wish_count ) );
		}
	}

	$tiles = array(
		array(
			'url'   => wc_get_account_endpoint_url( 'orders' ),
			'title' => __( 'سفارش‌های من', 'pousta' ),
			'meta'  => $orders_meta,
		),
		array(
			'url'   => wc_get_account_endpoint_url( 'edit-address' ),
			'title' => __( 'آدرس‌های ثبت‌شده', 'pousta' ),
			'meta'  => $address_meta,
		),
		array(
			'url'   => wc_get_account_endpoint_url( 'edit-account' ),
			'title' => __( 'اطلاعات حساب', 'pousta' ),
			'meta'  => __( 'ویرایش نام و ایمیل', 'pousta' ),
		),
		array(
			'url'   => wc_get_account_endpoint_url( 'pousta-wishlist' ),
			'title' => __( 'علاقه‌مندی‌ها', 'pousta' ),
			'meta'  => $wish_meta,
		),
	);
	echo '<div class="pousta-account-tiles">';
	foreach ( $tiles as $tile ) {
		printf(
			'<a class="pousta-account-tile" href="%s"><strong>%s</strong><span>%s</span></a>',
			esc_url( $tile['url'] ),
			esc_html( $tile['title'] ),
			esc_html( $tile['meta'] )
		);
	}
	echo '</div>';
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
	wp_enqueue_script(
		'pousta-account',
		get_template_directory_uri() . '/assets/js/account.js',
		array(),
		$version,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
	$config = array(
		'base'  => esc_url_raw( rest_url( 'pousta/v1/otp/' ) ),
		'nonce' => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
	);
	wp_add_inline_script( 'pousta-account', 'window.poustaAccount=' . wp_json_encode( $config ) . ';', 'before' );
}
add_action( 'wp_enqueue_scripts', 'pousta_account_assets' );

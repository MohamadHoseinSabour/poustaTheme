<?php
/** WP-CLI-only fixture bookkeeping; input and output remain local to the runner. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'local' !== wp_get_environment_type() || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) { exit( 2 ); }
require_once ABSPATH . 'wp-admin/includes/user.php';
$input = json_decode( stream_get_contents( STDIN ), true );
if ( ! is_array( $input ) || ! isset( $input['phone'], $input['ip'], $input['mode'] ) || ! pousta_otp_install() ) { exit( 2 ); }
global $wpdb;
$tables = pousta_otp_tables();
$phone = pousta_normalize_mobile( $input['phone'] );
if ( ! $phone || ! filter_var( $input['ip'], FILTER_VALIDATE_IP ) ) { exit( 2 ); }
if ( 'p11b-guest-cleanup' === $input['mode'] ) {
	$session_id = $input['session'] ?? '';
	if ( ! is_string( $session_id ) || ! preg_match( '/^t_[a-f0-9]{30}$/D', $session_id ) || ! preg_match( '/^[a-f0-9]{32}$/D', $input['operation'] ?? '' ) || ! preg_match( '/^[a-f0-9]{64}$/D', $input['token'] ?? '' ) ) { exit( 3 ); }
	wc_load_cart(); $session = WC()->session;
	if ( ! $session instanceof WC_Session_Handler ) { exit( 3 ); }
	$record = $session->get_session( $session_id, array() ); $ledger = pousta_routine_ledger_key( $session_id, $input['operation'] );
	if ( ! is_array( $record ) || ! isset( $record['pousta_routine_token'] ) || ! hash_equals( $input['token'], (string) maybe_unserialize( $record['pousta_routine_token'] ) ) || ! is_array( get_transient( $ledger ) ) ) { exit( 3 ); }
	delete_transient( $ledger ); $session->delete_session( $session_id ); echo 'clean'; exit;
}
if ( 'p11b-routine-cleanup' === $input['mode'] ) {
	$id = (int) ( $input['user_id'] ?? 0 );
	if ( ! $id || in_array( $id, $input['users'] ?? array(), true ) || ! preg_match( '/^[a-f0-9]{32}$/D', $input['operation'] ?? '' ) || ! preg_match( '/^[a-f0-9]{64}$/D', $input['token'] ?? '' ) || ! pousta_otp_identity_valid( $id, pousta_otp_identity_hash( $phone ) ) ) { exit( 3 ); }
	$user = get_user_by( 'id', $id );
	if ( ! $user || 0 !== strpos( $user->user_login, 'pousta_' ) ) { exit( 3 ); }
	wc_load_cart(); $session = WC()->session;
	if ( ! $session instanceof WC_Session_Handler ) { exit( 3 ); }
	$session_id = $input['session'] ?? '';
	if ( ! is_string( $session_id ) || ( (string) $id !== $session_id && ! preg_match( '/^t_[a-f0-9]{30}$/D', $session_id ) ) ) { exit( 3 ); }
	foreach ( array_unique( array( $session_id, (string) $id ) ) as $candidate_session ) {
		$record = $session->get_session( $candidate_session, array() );
		$ledger = pousta_routine_ledger_key( $candidate_session, $input['operation'] );
		if ( empty( $record ) && is_array( get_transient( $ledger ) ) ) { delete_transient( $ledger ); echo 'clean'; exit; }
		if ( is_array( $record ) && isset( $record['pousta_routine_token'] ) && hash_equals( $input['token'], (string) maybe_unserialize( $record['pousta_routine_token'] ) ) && is_array( get_transient( $ledger ) ) ) {
			delete_transient( $ledger ); $session->delete_session( $candidate_session ); echo 'clean'; exit;
		}
	}
	exit( 3 );
}
$keys = array();
foreach ( array( 'send-phone', 'verify-phone' ) as $kind ) { $keys[] = pousta_otp_hash( 'rate:' . $kind, $phone ); }
foreach ( array( 'send-ip', 'verify-ip' ) as $kind ) { $keys[] = pousta_otp_hash( 'rate:' . $kind, $input['ip'] ); }
if ( in_array( $input['mode'], array( 'p09d-zone-create', 'p09d-zone-remove' ), true ) ) {
	if ( ! isset( $input['marker'] ) || ! preg_match( '/^[a-f0-9]{32}$/D', $input['marker'] ) ) { exit( 2 ); }
	$name = 'POUSTA P09D TEMP ' . $input['marker'];
	$zones = WC_Shipping_Zones::get_zones();
	if ( 'p09d-zone-create' === $input['mode'] ) {
		foreach ( $zones as $zone ) { if ( $zone['zone_name'] === $name ) { exit( 3 ); } }
		$zone = new WC_Shipping_Zone();
		$zone->set_zone_name( $name );
		$zone->set_zone_order( 0 );
		$zone->add_location( 'IR', 'country' );
		$zone->save();
		$method = $zone->add_shipping_method( 'flat_rate' );
		if ( ! $method ) { exit( 3 ); }
		update_option( 'woocommerce_flat_rate_' . $method . '_settings', array( 'title' => 'ارسال آزمایشی', 'tax_status' => 'none', 'cost' => '40000', 'enabled' => 'yes' ), false );
		echo wp_json_encode( array( 'zone' => $zone->get_id(), 'method' => (int) $method ) );
		exit;
	}
	foreach ( $zones as $data ) {
		if ( $name !== $data['zone_name'] ) { continue; }
		$zone = new WC_Shipping_Zone( (int) $data['zone_id'] );
		foreach ( $zone->get_shipping_methods( false ) as $method ) {
			if ( 'flat_rate' !== $method->id ) { exit( 3 ); }
			delete_option( 'woocommerce_flat_rate_' . $method->instance_id . '_settings' );
		}
		$zone->delete();
	}
	echo 'removed';
	exit;
}
if ( in_array( $input['mode'], array( 'p09d-orders-inspect', 'p09d-orders-remove' ), true ) ) {
	$id = (int) ( $input['user_id'] ?? 0 );
	$hash = pousta_otp_identity_hash( $phone );
	if ( ! isset( $input['marker'] ) || ! preg_match( '/^[a-f0-9]{32}$/D', $input['marker'] ) || ! is_array( $input['users'] ?? null ) || in_array( $id, $input['users'], true ) || ! $hash || ! pousta_otp_identity_valid( $id, $hash ) ) { exit( 3 ); }
	add_filter( 'pre_wp_mail', '__return_false', PHP_INT_MAX );
	add_filter( 'pre_http_request', static function () { return new WP_Error( 'blocked', 'Local test network blocked.' ); }, PHP_INT_MAX );
	add_filter( 'woocommerce_webhook_should_deliver', '__return_false', PHP_INT_MAX );
	foreach ( array( 'woocommerce_order_status_changed', 'woocommerce_order_status_cancelled', 'woocommerce_order_status_pending', 'woocommerce_order_status_on-hold', 'woocommerce_new_order' ) as $hook ) { remove_all_actions( $hook ); }
	$orders = wc_get_orders( array( 'customer_id' => $id, 'limit' => 20, 'status' => array_merge( array_keys( wc_get_order_statuses() ), array( 'checkout-draft' ) ) ) );
	$summary = array();
	foreach ( $orders as $order ) {
		if ( $input['marker'] !== $order->get_meta( '_pousta_p09d_test', true ) ) { exit( 3 ); }
		if ( 'p09d-orders-remove' === $input['mode'] ) {
			wc_maybe_increase_stock_levels( $order->get_id() );
			$order->delete( true );
			continue;
		}
		$lines = array();
		foreach ( $order->get_items() as $item ) { $lines[] = array( 'product' => $item->get_product_id(), 'variation' => $item->get_variation_id(), 'qty' => $item->get_quantity(), 'subtotal' => $item->get_subtotal(), 'total' => $item->get_total(), 'reduced' => $item->get_meta( '_reduced_stock', true ) ); }
		$model = 'PersianWooCommerce\\Models\\AppNotification';
		$notifications = class_exists( $model ) ? $model::query()->where( 'order_id', $order->get_id() )->count() : null;
		$summary[] = array( 'id' => $order->get_id(), 'status' => $order->get_status(), 'created_via' => $order->get_created_via(), 'customer_id' => $order->get_customer_id(), 'payment' => $order->get_payment_method(), 'shipping' => $order->get_shipping_total(), 'discount' => $order->get_discount_total(), 'total' => $order->get_total(), 'lines' => $lines, 'notifications' => $notifications );
	}
	echo wp_json_encode( 'p09d-orders-remove' === $input['mode'] ? 'removed' : $summary );
	exit;
}
if ( in_array( $input['mode'], array( 'wish-fixtures-create', 'wish-fixtures-remove' ), true ) ) {
	if ( ! isset( $input['marker'] ) || ! preg_match( '/^[a-f0-9]{32}$/D', $input['marker'] ) ) { exit( 2 ); }
	add_filter( 'pre_wp_mail', '__return_false', PHP_INT_MAX );
	add_filter( 'pre_http_request', static function () { return new WP_Error( 'blocked', 'Local test network blocked.' ); }, PHP_INT_MAX );
	foreach ( array( 'save_post', 'save_post_product', 'wp_insert_post', 'transition_post_status', 'woocommerce_new_product', 'woocommerce_update_product' ) as $hook ) { remove_all_actions( $hook ); }
	if ( 'wish-fixtures-create' === $input['mode'] ) {
		$ids = array();
		for ( $i = 0; $i < 103; $i++ ) {
			$id = wp_insert_post( array( 'post_type' => 'product', 'post_title' => 'P09-C disposable ' . $input['marker'] . ' ' . $i, 'post_status' => 101 === $i ? 'private' : 'publish', 'post_password' => 102 === $i ? 'temporary' : '', 'meta_input' => array( '_pousta_test_marker' => $input['marker'] ) ), true );
			if ( is_wp_error( $id ) || ! $id ) { exit( 3 ); }
			$ids[] = (int) $id;
		}
		update_post_meta( $ids[100], '_stock_status', 'outofstock' );
		echo wp_json_encode( $ids );
		exit;
	}
	$query = array( 'post_type' => 'product', 'post_status' => array( 'publish', 'private', 'draft', 'pending', 'future', 'trash' ), 'numberposts' => 105, 'fields' => 'ids', 'meta_key' => '_pousta_test_marker', 'meta_value' => $input['marker'] );
	$ids = get_posts( $query );
	foreach ( $ids as $id ) {
		if ( get_post_meta( $id, '_pousta_test_marker', true ) !== $input['marker'] ) { exit( 3 ); }
		wp_delete_post( $id, true );
	}
	if ( get_posts( $query ) ) { exit( 3 ); }
	echo 'removed';
	exit;
}
if ( 'wish-fixture-delete' === $input['mode'] ) {
	$id = (int) ( $input['product_id'] ?? 0 );
	if ( ! isset( $input['marker'] ) || ! preg_match( '/^[a-f0-9]{32}$/D', $input['marker'] ) || get_post_meta( $id, '_pousta_test_marker', true ) !== $input['marker'] ) { exit( 3 ); }
	wp_delete_post( $id, true );
	echo 'removed';
	exit;
}
if ( in_array( $input['mode'], array( 'wish-clear', 'wish-add' ), true ) ) {
	$id = (int) ( $input['user_id'] ?? 0 );
	$hash = pousta_otp_identity_hash( $phone );
	if ( ! is_array( $input['users'] ?? null ) || in_array( $id, $input['users'], true ) || ! $hash || ! pousta_otp_identity_valid( $id, $hash ) ) { exit( 3 ); }
	wp_set_current_user( $id );
	if ( 'wish-clear' === $input['mode'] ) { delete_user_meta( $id, '_pousta_wishlist' ); echo 'cleared'; exit; }
	$request = new WP_REST_Request( 'POST', '/pousta/v1/wishlist' );
	$request->set_header( 'Content-Type', 'application/json' );
	$request->set_body( wp_json_encode( array( 'operation' => 'add', 'ids' => array( $input['product_id'] ?? 0 ) ) ) );
	$result = pousta_wishlist_endpoint( $request );
	if ( is_wp_error( $result ) ) { exit( 3 ); }
	echo wp_json_encode( $result->get_data() );
	exit;
}
if ( in_array( $input['mode'], array( 'order-create', 'order-remove' ), true ) ) {
	if ( ! isset( $input['marker'] ) || ! preg_match( '/^[a-f0-9]{32}$/D', $input['marker'] ) ) { exit( 2 ); }
	add_filter( 'pre_wp_mail', '__return_false', PHP_INT_MAX );
	add_filter( 'pre_http_request', static function () { return new WP_Error( 'blocked', 'Local test network blocked.' ); }, PHP_INT_MAX );
	add_filter( 'woocommerce_webhook_should_deliver', '__return_false', PHP_INT_MAX );
	foreach ( array( 'woocommerce_new_order', 'woocommerce_new_order_notification', 'woocommerce_order_status_changed', 'woocommerce_order_status_pending', 'woocommerce_checkout_order_created', 'woocommerce_checkout_order_processed' ) as $hook ) { remove_all_actions( $hook ); }
	if ( 'order-create' === $input['mode'] ) {
		$id = (int) ( $input['user_id'] ?? 0 );
		$hash = pousta_otp_identity_hash( $phone );
		if ( ! is_array( $input['users'] ?? null ) || in_array( $id, $input['users'], true ) || ! $hash || ! pousta_otp_identity_valid( $id, $hash ) ) { exit( 3 ); }
		$order = new WC_Order();
		$order->set_customer_id( $id );
		$order->set_created_via( 'p09b_test' );
		$order->set_status( 'pending' );
		$order->set_total( 100 );
		$order->update_meta_data( '_pousta_test_marker', $input['marker'] );
		$order->save();
		echo wp_json_encode( array( 'id' => $order->get_id(), 'key' => $order->get_order_key() ) );
		exit;
	}
	$order = wc_get_order( (int) ( $input['order_id'] ?? 0 ) );
	if ( ! $order ) {
		$matches = wc_get_orders( array( 'limit' => 2, 'meta_query' => array( array( 'key' => '_pousta_test_marker', 'value' => $input['marker'] ) ) ) );
		if ( count( $matches ) > 1 ) { exit( 3 ); }
		$order = $matches ? $matches[0] : false;
	}
	if ( $order ) {
		if ( 'p09b_test' !== $order->get_created_via() || $order->get_meta( '_pousta_test_marker', true ) !== $input['marker'] ) { exit( 3 ); }
		$order->delete( true );
	}
	echo 'removed';
	exit;
}
if ( in_array( $input['mode'], array( 'coupon-create', 'coupon-remove' ), true ) ) {
	if ( ! isset( $input['coupon'], $input['marker'] ) || ! preg_match( '/^p09b-[a-f0-9]{20}$/D', $input['coupon'] ) || ! preg_match( '/^[a-f0-9]{32}$/D', $input['marker'] ) ) { exit( 2 ); }
	add_filter( 'pre_wp_mail', '__return_false', PHP_INT_MAX );
	add_filter( 'pre_http_request', static function () { return new WP_Error( 'blocked', 'Local test network blocked.' ); }, PHP_INT_MAX );
	$coupon_id = wc_get_coupon_id_by_code( $input['coupon'] );
	if ( 'coupon-create' === $input['mode'] ) {
		if ( $coupon_id ) { exit( 3 ); }
		$coupon = new WC_Coupon();
		$coupon->set_code( $input['coupon'] );
		$coupon->set_discount_type( 'fixed_cart' );
		$coupon->set_amount( '1' );
		$coupon->update_meta_data( '_pousta_test_marker', $input['marker'] );
		$coupon->save();
		echo 'created';
		exit;
	}
	if ( $coupon_id ) {
		$coupon = new WC_Coupon( $coupon_id );
		if ( $coupon->get_meta( '_pousta_test_marker', true ) !== $input['marker'] ) { exit( 3 ); }
		$coupon->delete( true );
	}
	echo 'removed';
	exit;
}
if ( 'baseline' === $input['mode'] ) {
	if ( '' !== get_option( 'pousta_otp_identity_key_id', '' ) || 0 !== (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $tables['identity'] ) ) || pousta_otp_legacy_collision( $phone ) ) { exit( 3 ); }
	foreach ( $keys as $key ) {
		if ( 0 !== (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE bucket_key=%s', $tables['rate'], $key ) ) ) { exit( 3 ); }
	}
	$variation = 0;
	foreach ( wc_get_products( array( 'type' => 'variable', 'status' => 'publish', 'limit' => 100 ) ) as $product ) {
		if ( ! $product->get_meta( '_pousta_demo_key', true ) ) { continue; }
		foreach ( $product->get_children() as $child_id ) {
			$child = wc_get_product( $child_id );
			if ( $child && $child->is_purchasable() && $child->is_in_stock() && $child->has_enough_stock( 2 ) ) { $variation = $child_id; break 2; }
		}
	}
	$products = array();
	foreach ( wc_get_products( array( 'status' => 'publish', 'limit' => 100 ) ) as $candidate ) {
		if ( $candidate->get_meta( '_pousta_demo_key', true ) && pousta_wishlist_product_valid( $candidate->get_id() ) ) { $products[] = $candidate->get_id(); }
	}
	$variation_product = $variation ? wc_get_product( $variation ) : null;
	$stock_id = $variation_product ? $variation_product->get_stock_managed_by_id() : 0;
	$stock_product = $stock_id ? wc_get_product( $stock_id ) : null;
	echo wp_json_encode( array( 'users' => array_map( 'intval', get_users( array( 'fields' => 'ID' ) ) ), 'variation' => $variation, 'variation_parent' => $variation_product ? $variation_product->get_parent_id() : 0, 'variation_attributes' => $variation_product ? $variation_product->get_variation_attributes() : array(), 'products' => $products, 'siteurl' => get_option( 'siteurl' ), 'stock_id' => $stock_id, 'stock' => $stock_product ? $stock_product->get_stock_quantity() : null, 'zones' => count( WC_Shipping_Zones::get_zones() ), 'cod_fingerprint' => hash( 'sha256', serialize( get_option( 'woocommerce_cod_settings', null ) ) ) ) );
	exit;
}
if ( 'p09d-state' === $input['mode'] ) {
	$stock_product = wc_get_product( (int) ( $input['stock_id'] ?? 0 ) );
	echo wp_json_encode( array( 'stock' => $stock_product ? $stock_product->get_stock_quantity() : null, 'zones' => count( WC_Shipping_Zones::get_zones() ), 'cod_fingerprint' => hash( 'sha256', serialize( get_option( 'woocommerce_cod_settings', null ) ) ) ) );
	exit;
}
if ( 'test-password' === $input['mode'] && isset( $input['user_id'], $input['users'], $input['password'] ) && is_array( $input['users'] ) ) {
	$id = (int) $input['user_id'];
	$hash = pousta_otp_identity_hash( $phone );
	if ( ! $hash || in_array( $id, $input['users'], true ) || ! pousta_otp_identity_valid( $id, $hash ) || ! preg_match( '/^[a-f0-9]{64}$/D', $input['password'] ) ) { exit( 3 ); }
	$user = get_user_by( 'id', $id );
	if ( ! $user || ! in_array( 'customer', (array) $user->roles, true ) ) { exit( 3 ); }
	wp_set_password( $input['password'], $id );
	echo wp_json_encode( array( 'login' => $user->user_login ) );
	exit;
}
if ( in_array( $input['mode'], array( 'cooldown', 'expire' ), true ) && ! empty( $input['flow'] ) ) {
	$flow_hash = pousta_otp_hash( 'flow', $input['flow'] );
	$phone_hash = pousta_otp_identity_hash( $phone );
	if ( ! $phone_hash ) { exit( 3 ); }
	$changes = 'cooldown' === $input['mode'] ? array( 'sent_at' => time() - 61 ) : array( 'expires' => time() - 1 );
	if ( 1 !== $wpdb->update( $tables['challenge'], $changes, array( 'flow' => $flow_hash, 'phone' => $phone_hash ) ) ) { exit( 3 ); }
	echo 'updated';
	exit;
}
if ( 'expire-proof' === $input['mode'] && isset( $input['user_id'], $input['users'], $input['flow'] ) && is_array( $input['users'] ) ) {
	$user_id = (int) $input['user_id'];
	$hash = pousta_otp_identity_hash( $phone );
	if ( ! $hash || in_array( $user_id, $input['users'], true ) || ! pousta_otp_identity_valid( $user_id, $hash ) ) { exit( 3 ); }
	$sessions = get_user_meta( $user_id, 'session_tokens', true );
	if ( ! is_array( $sessions ) || ! $sessions ) { exit( 3 ); }
	foreach ( $sessions as &$session ) { if ( is_array( $session ) && isset( $session['pousta_otp_until'] ) ) { $session['pousta_otp_until'] = time() - 1; } }
	unset( $session );
	update_user_meta( $user_id, 'session_tokens', $sessions );
	$wpdb->update( $tables['challenge'], array( 'sent_at' => time() - 61 ), array( 'flow' => pousta_otp_hash( 'flow', $input['flow'] ), 'phone' => $hash ) );
	$wpdb->delete( $tables['rate'], array( 'bucket_key' => pousta_otp_hash( 'rate:send-phone', $phone ) ) );
	echo 'expired';
	exit;
}
if ( 'cleanup' !== $input['mode'] || ! is_array( $input['users'] ?? null ) ) { exit( 2 ); }
$identity_hash = pousta_otp_identity_hash( $phone );
if ( ! $identity_hash ) { exit( 3 ); }
$id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT user_id FROM %i WHERE phone=%s', $tables['identity'], $identity_hash ) );
if ( $id ) {
	$user = get_user_by( 'id', $id );
	if ( in_array( $id, $input['users'], true ) || ! $user || 0 !== strpos( $user->user_login, 'pousta_' ) ) { exit( 3 ); }
	$wpdb->delete( $tables['identity'], array( 'phone' => $identity_hash, 'user_id' => $id ) );
	if ( ! wp_delete_user( $id ) ) { exit( 3 ); }
}
if ( ! empty( $input['flow'] ) ) { $wpdb->delete( $tables['challenge'], array( 'flow' => pousta_otp_hash( 'flow', $input['flow'] ) ) ); }
foreach ( $keys as $key ) { $wpdb->delete( $tables['rate'], array( 'bucket_key' => $key ) ); }
if ( ! empty( $input['keep_marker'] ) ) { echo 'clean'; exit; }
if ( 0 !== (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $tables['identity'] ) ) ) { exit( 3 ); }
$key = getenv( 'POUSTA_OTP_IDENTITY_KEY' );
$fingerprint = hash( 'sha256', 'pousta-identity-key-v1:' . strtolower( $key ) );
if ( hash_equals( $fingerprint, (string) get_option( 'pousta_otp_identity_key_id', '' ) ) ) { delete_option( 'pousta_otp_identity_key_id' ); }
echo 'clean';

<?php
/** WooCommerce order lifecycle, consultation alert, and abandoned-cart SMS events.
 *
 * Uses native HPOS-compatible WC_Order APIs and a bounded, non-autoloaded table
 * for abandoned-cart tracking of authenticated/phone-known customers only.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

const POUSTA_ABANDONED_SCHEMA_VERSION = '1';

/** Return the abandoned-cart table name.
 *
 * @return string Full table name.
 */
function pousta_abandoned_table() {
	global $wpdb;
	return $wpdb->prefix . 'pousta_abandoned_cart';
}

/** Install the lightweight abandoned-cart table when enabled.
 *
 * @return bool Whether table exists.
 */
function pousta_abandoned_install() {
	global $wpdb;
	$table = pousta_abandoned_table();
	if ( POUSTA_ABANDONED_SCHEMA_VERSION === get_option( 'pousta_abandoned_schema' ) ) {
		return true;
	}
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$charset = $wpdb->get_charset_collate();
	dbDelta(
		"CREATE TABLE {$table} (
		user_id bigint unsigned NOT NULL,
		phone varchar(20) NOT NULL,
		item_count int unsigned NOT NULL DEFAULT 0,
		updated_at bigint unsigned NOT NULL,
		reminded_1 tinyint unsigned NOT NULL DEFAULT 0,
		reminded_2 tinyint unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (user_id),
		KEY updated_at (updated_at)
	) $charset;"
	);
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Verify table existence before tracking.
	$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table;
	if ( $exists ) {
		update_option( 'pousta_abandoned_schema', POUSTA_ABANDONED_SCHEMA_VERSION, false );
	}
	return $exists;
}

/** Register a 15-minute WP-Cron schedule for abandoned-cart reminders.
 *
 * @param array $schedules Existing schedules.
 * @return array Updated schedules.
 */
function pousta_sms_cron_schedules( $schedules ) {
	if ( ! isset( $schedules['pousta_every_15_minutes'] ) ) {
		$schedules['pousta_every_15_minutes'] = array(
			'interval' => 900,
			'display'  => __( 'هر ۱۵ دقیقه (یادآوری سبد خرید پوستا)', 'pousta' ),
		);
	}
	return $schedules;
}
add_filter( 'cron_schedules', 'pousta_sms_cron_schedules' );

/** Schedule or unschedule abandoned-cart cron strictly based on active setting. */
function pousta_sms_sync_cron() {
	$settings = pousta_sms_get_settings();
	$needed   = ! empty( $settings['enabled'] ) && ( ! empty( $settings['events']['abandoned_cart_1']['enabled'] ) || ! empty( $settings['events']['abandoned_cart_2']['enabled'] ) );
	$next     = wp_next_scheduled( 'pousta_sms_abandoned_cron' );
	if ( $needed && ! $next ) {
		wp_schedule_event( time() + 900, 'pousta_every_15_minutes', 'pousta_sms_abandoned_cron' );
	} elseif ( ! $needed && $next ) {
		wp_unschedule_event( $next, 'pousta_sms_abandoned_cron' );
	}
}
add_action( 'init', 'pousta_sms_sync_cron', 20 );

/** Format order total cleanly as plain text for SMS variables.
 *
 * @param WC_Order $order WooCommerce order.
 * @return string Plain-text formatted amount with currency symbol.
 */
function pousta_sms_order_total_text( $order ) {
	$raw = wp_strip_all_tags( html_entity_decode( (string) wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ), ENT_QUOTES, 'UTF-8' ) );
	return pousta_sms_clean_arg( $raw, 50 );
}

/** Resolve the best available mobile number for an order.
 *
 * @param WC_Order $order WooCommerce order.
 * @return string Formatted domestic phone or empty string.
 */
function pousta_sms_order_phone( $order ) {
	$phone = pousta_sms_format_phone( $order->get_billing_phone() );
	if ( '' !== $phone ) {
		return $phone;
	}
	$user_id = (int) $order->get_customer_id();
	if ( $user_id > 0 ) {
		return pousta_sms_format_phone( get_user_meta( $user_id, 'billing_phone', true ) );
	}
	return '';
}

/** Send customer order-status SMS once per status transition (HPOS safe).
 *
 * @param int      $order_id   Order ID.
 * @param string   $old_status Previous status slug (without wc- prefix).
 * @param string   $new_status New status slug (without wc- prefix).
 * @param WC_Order $order      Optional order instance.
 */
function pousta_sms_on_order_status( $order_id, $old_status, $new_status, $order = null ) {
	if ( ! function_exists( 'wc_get_order' ) ) {
		return;
	}
	$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
	if ( ! $order instanceof WC_Order ) {
		return;
	}
	$status_map = array(
		'pending'    => 'order_pending',
		'processing' => 'order_processing',
		'on-hold'    => 'order_on_hold',
		'completed'  => 'order_completed',
		'cancelled'  => 'order_cancelled',
		'refunded'   => 'order_refunded',
		'failed'     => 'order_failed',
	);
	if ( ! isset( $status_map[ $new_status ] ) ) {
		return;
	}
	$event    = $status_map[ $new_status ];
	$meta_key = '_pousta_sms_sent_' . $new_status;
	if ( '1' === (string) $order->get_meta( $meta_key, true ) ) {
		return;
	}
	$phone = pousta_sms_order_phone( $order );
	if ( '' === $phone ) {
		return;
	}
	$name   = pousta_sms_customer_name( (int) $order->get_customer_id(), $order );
	$number = (string) $order->get_order_number();
	$total  = pousta_sms_order_total_text( $order );
	$args   = in_array( $event, array( 'order_pending', 'order_refunded' ), true )
		? array( $name, $number, $total )
		: array( $name, $number );

	$result = pousta_sms_send_event( $event, $phone, $args );
	if ( ! empty( $result['ok'] ) ) {
		$order->update_meta_data( $meta_key, '1' );
		$order->save_meta_data();
	}
}
add_action( 'woocommerce_order_status_changed', 'pousta_sms_on_order_status', 20, 4 );

/** Notify admin of a newly created order when configured.
 *
 * @param int $order_id Order ID.
 */
function pousta_sms_on_new_order_admin( $order_id ) {
	if ( ! function_exists( 'wc_get_order' ) ) {
		return;
	}
	$order = wc_get_order( $order_id );
	if ( ! $order instanceof WC_Order ) {
		return;
	}
	if ( '1' === (string) $order->get_meta( '_pousta_sms_admin_notified', true ) ) {
		return;
	}
	$settings    = pousta_sms_get_settings();
	$admin_phone = pousta_sms_format_phone( $settings['admin_phone'] );
	if ( '' === $admin_phone ) {
		return;
	}
	$result = pousta_sms_send_event(
		'admin_new_order',
		$admin_phone,
		array( (string) $order->get_order_number(), pousta_sms_order_total_text( $order ) )
	);
	if ( ! empty( $result['ok'] ) ) {
		$order->update_meta_data( '_pousta_sms_admin_notified', '1' );
		$order->save_meta_data();
	}
}
add_action( 'woocommerce_new_order', 'pousta_sms_on_new_order_admin', 20, 1 );

/** Send customer order-note SMS when an order note is added for the customer.
 *
 * @param array $data Hook payload containing order_id and customer_note.
 */
function pousta_sms_on_customer_note( $data ) {
	if ( empty( $data['order_id'] ) || empty( $data['customer_note'] ) || ! function_exists( 'wc_get_order' ) ) {
		return;
	}
	$order = wc_get_order( absint( $data['order_id'] ) );
	if ( ! $order instanceof WC_Order ) {
		return;
	}
	$phone = pousta_sms_order_phone( $order );
	if ( '' === $phone ) {
		return;
	}
	$name = pousta_sms_customer_name( (int) $order->get_customer_id(), $order );
	$note = pousta_sms_clean_arg( (string) $data['customer_note'], 110 );
	pousta_sms_send_event( 'order_note', $phone, array( $name, (string) $order->get_order_number(), $note ) );
}
add_action( 'woocommerce_new_customer_note', 'pousta_sms_on_customer_note', 20, 1 );

/** Notify admin when a new private consultation request is stored.
 *
 * @param int $request_id Consultation post ID.
 */
function pousta_sms_on_consultation_created( $request_id ) {
	$settings    = pousta_sms_get_settings();
	$admin_phone = pousta_sms_format_phone( $settings['admin_phone'] );
	if ( '' === $admin_phone || absint( $request_id ) < 1 ) {
		return;
	}
	pousta_sms_send_event( 'admin_consult_new', $admin_phone, array( (string) absint( $request_id ) ) );
}
add_action( 'pousta_consultation_created', 'pousta_sms_on_consultation_created', 20, 1 );

/** Persist abandoned-cart state for logged-in customers with a valid mobile number. */
function pousta_abandoned_track_cart() {
	if ( ! is_user_logged_in() || ! pousta_cart_available() ) {
		return;
	}
	$settings = pousta_sms_get_settings();
	if ( empty( $settings['enabled'] ) || ( empty( $settings['events']['abandoned_cart_1']['enabled'] ) && empty( $settings['events']['abandoned_cart_2']['enabled'] ) ) ) {
		return;
	}
	$user_id = get_current_user_id();
	$phone   = pousta_sms_format_phone( get_user_meta( $user_id, 'billing_phone', true ) );
	if ( '' === $phone || ! pousta_abandoned_install() ) {
		return;
	}
	global $wpdb;
	$table = pousta_abandoned_table();
	$count = pousta_cart_count();
	if ( $count < 1 ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic cart cleanup.
		$wpdb->delete( $table, array( 'user_id' => $user_id ), array( '%d' ) );
		return;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic abandoned-cart upsert.
	$wpdb->query(
		$wpdb->prepare(
			'INSERT INTO %i (user_id, phone, item_count, updated_at, reminded_1, reminded_2) VALUES (%d, %s, %d, %d, 0, 0) ON DUPLICATE KEY UPDATE phone=VALUES(phone), item_count=VALUES(item_count), updated_at=VALUES(updated_at), reminded_1=0, reminded_2=0',
			$table,
			$user_id,
			$phone,
			$count,
			time()
		)
	);
}
add_action( 'woocommerce_cart_updated', 'pousta_abandoned_track_cart', 30 );

/** Clear abandoned-cart record immediately after a customer creates an order.
 *
 * @param int $order_id Created order ID.
 */
function pousta_abandoned_clear_on_order( $order_id ) {
	if ( ! function_exists( 'wc_get_order' ) ) {
		return;
	}
	$order   = wc_get_order( $order_id );
	$user_id = $order instanceof WC_Order ? (int) $order->get_customer_id() : get_current_user_id();
	if ( $user_id < 1 || POUSTA_ABANDONED_SCHEMA_VERSION !== get_option( 'pousta_abandoned_schema' ) ) {
		return;
	}
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic abandoned-cart cleanup.
	$wpdb->delete( pousta_abandoned_table(), array( 'user_id' => $user_id ), array( '%d' ) );
}
add_action( 'woocommerce_checkout_order_processed', 'pousta_abandoned_clear_on_order', 20, 1 );
add_action( 'woocommerce_store_api_checkout_order_processed', 'pousta_abandoned_clear_on_order', 20, 1 );

/** Process due abandoned-cart SMS reminders in small bounded batches. */
function pousta_sms_process_abandoned_carts() {
	$settings = pousta_sms_get_settings();
	if ( empty( $settings['enabled'] ) || ! pousta_abandoned_install() ) {
		return;
	}
	$send_1 = ! empty( $settings['events']['abandoned_cart_1']['enabled'] );
	$send_2 = ! empty( $settings['events']['abandoned_cart_2']['enabled'] );
	if ( ! $send_1 && ! $send_2 ) {
		return;
	}
	global $wpdb;
	$table    = pousta_abandoned_table();
	$now      = time();
	$cart_url = pousta_wc_page_url( 'cart' );
	if ( '' === $cart_url ) {
		$cart_url = home_url( '/cart/' );
	}

	if ( $send_1 ) {
		$cutoff_1 = $now - ( (int) $settings['abandoned_delay_h'] * 3600 );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bounded cron batch.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT user_id, phone, item_count FROM %i WHERE reminded_1 = 0 AND item_count > 0 AND updated_at <= %d ORDER BY updated_at ASC LIMIT 25', $table, $cutoff_1 ), 'ARRAY_A' );
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$name   = pousta_sms_customer_name( (int) $row['user_id'] );
			$result = pousta_sms_send_event( 'abandoned_cart_1', $row['phone'], array( $name, (string) (int) $row['item_count'], $cart_url ) );
			if ( ! empty( $result['ok'] ) ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Mark reminder delivered.
				$wpdb->update( $table, array( 'reminded_1' => 1 ), array( 'user_id' => (int) $row['user_id'] ), array( '%d' ), array( '%d' ) );
			}
		}
	}

	if ( $send_2 ) {
		$cutoff_2 = $now - ( (int) $settings['abandoned_delay_2_h'] * 3600 );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bounded cron batch.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT user_id, phone FROM %i WHERE reminded_1 = 1 AND reminded_2 = 0 AND item_count > 0 AND updated_at <= %d ORDER BY updated_at ASC LIMIT 25', $table, $cutoff_2 ), 'ARRAY_A' );
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$name   = pousta_sms_customer_name( (int) $row['user_id'] );
			$result = pousta_sms_send_event( 'abandoned_cart_2', $row['phone'], array( $name, $cart_url ) );
			if ( ! empty( $result['ok'] ) ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Mark reminder delivered.
				$wpdb->update( $table, array( 'reminded_2' => 1 ), array( 'user_id' => (int) $row['user_id'] ), array( '%d' ), array( '%d' ) );
			}
		}
	}
}
add_action( 'pousta_sms_abandoned_cron', 'pousta_sms_process_abandoned_carts' );

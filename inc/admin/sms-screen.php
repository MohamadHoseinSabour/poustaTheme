<?php
/** Administrator screen for MeliPayamak SMS settings, pattern templates, test send and logs.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

/** Save MeliPayamak settings via admin-post with strict capability and nonce checks. */
function pousta_sms_save_action() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'دسترسی مجاز نیست.', 'pousta' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'pousta_sms_save' );
	$current = pousta_sms_get_settings();
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified via check_admin_referer above.
	$raw_mode    = isset( $_POST['mode'] ) && is_string( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'console';
	$raw_token   = isset( $_POST['token'] ) && is_string( $_POST['token'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['token'] ) ) ) : '';
	$raw_user    = isset( $_POST['username'] ) && is_string( $_POST['username'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['username'] ) ) ) : '';
	$raw_pass    = isset( $_POST['password'] ) && is_string( $_POST['password'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['password'] ) ) ) : '';
	$raw_name    = isset( $_POST['fallback_name'] ) && is_string( $_POST['fallback_name'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['fallback_name'] ) ) ) : 'دوست گرامی';
	$raw_admin   = isset( $_POST['admin_phone'] ) && is_string( $_POST['admin_phone'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['admin_phone'] ) ) ) : '';
	$delay_1     = isset( $_POST['abandoned_delay_h'] ) ? max( 1, min( 168, absint( $_POST['abandoned_delay_h'] ) ) ) : 2;
	$delay_2     = isset( $_POST['abandoned_delay_2_h'] ) ? max( 2, min( 336, absint( $_POST['abandoned_delay_2_h'] ) ) ) : 24;
	$raw_events  = isset( $_POST['events'] ) && is_array( $_POST['events'] ) ? wp_unslash( $_POST['events'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized field-by-field below.
	$clear_creds = ! empty( $_POST['clear_credentials'] );
	$enabled     = ! empty( $_POST['enabled'] );
	// phpcs:enable WordPress.Security.NonceVerification.Missing

	$updated = array(
		'enabled'             => $enabled,
		'mode'                => in_array( $raw_mode, array( 'console', 'classic' ), true ) ? $raw_mode : 'console',
		'token'               => $clear_creds ? '' : ( '' !== $raw_token ? mb_substr( $raw_token, 0, 200 ) : $current['token'] ),
		'username'            => $clear_creds ? '' : ( '' !== $raw_user ? mb_substr( $raw_user, 0, 120 ) : $current['username'] ),
		'password'            => $clear_creds ? '' : ( '' !== $raw_pass ? mb_substr( $raw_pass, 0, 200 ) : $current['password'] ),
		'fallback_name'       => '' !== $raw_name ? mb_substr( $raw_name, 0, 40 ) : 'دوست گرامی',
		'admin_phone'         => '' !== $raw_admin ? pousta_sms_format_phone( $raw_admin ) : '',
		'abandoned_delay_h'   => $delay_1,
		'abandoned_delay_2_h' => max( $delay_1 + 1, $delay_2 ),
		'events'              => array(),
	);
	foreach ( array_keys( pousta_sms_events_catalog() ) as $event_key ) {
		$row                             = isset( $raw_events[ $event_key ] ) && is_array( $raw_events[ $event_key ] ) ? $raw_events[ $event_key ] : array();
		$updated['events'][ $event_key ] = array(
			'enabled' => ! empty( $row['enabled'] ),
			'body_id' => isset( $row['body_id'] ) ? absint( $row['body_id'] ) : 0,
		);
	}
	if ( false === get_option( POUSTA_SMS_OPTION, false ) ) {
		add_option( POUSTA_SMS_OPTION, $updated, '', false );
	} else {
		update_option( POUSTA_SMS_OPTION, $updated, false );
	}
	pousta_sms_sync_cron();
	set_transient(
		'pousta_sms_notice_' . get_current_user_id(),
		array(
			'type' => 'success',
			'text' => 'تنظیمات پیامک ملی‌پیامک ذخیره شد.',
		),
		60
	);
	wp_safe_redirect( admin_url( 'admin.php?page=pousta-settings&tab=sms' ) );
	exit;
}
add_action( 'admin_post_pousta_sms_save', 'pousta_sms_save_action' );

/** Trigger a controlled admin test SMS using one configured event pattern. */
function pousta_sms_test_action() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'دسترسی مجاز نیست.', 'pousta' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'pousta_sms_test' );
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified via check_admin_referer above.
	$phone = isset( $_POST['test_phone'] ) && is_string( $_POST['test_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['test_phone'] ) ) : '';
	$event = isset( $_POST['test_event'] ) && is_string( $_POST['test_event'] ) ? sanitize_key( wp_unslash( $_POST['test_event'] ) ) : 'otp';
	// phpcs:enable WordPress.Security.NonceVerification.Missing

	$settings = pousta_sms_get_settings();
	$catalog  = pousta_sms_events_catalog();
	$fallback = $settings['fallback_name'];
	$body_id  = isset( $settings['events'][ $event ]['body_id'] ) ? absint( $settings['events'][ $event ]['body_id'] ) : 0;
	$sample   = array(
		'otp'               => array( '123456' ),
		'order_pending'     => array( $fallback, '1001', '450,000 تومان' ),
		'order_processing'  => array( $fallback, '1001' ),
		'order_on_hold'     => array( $fallback, '1001' ),
		'order_completed'   => array( $fallback, '1001' ),
		'order_cancelled'   => array( $fallback, '1001' ),
		'order_refunded'    => array( $fallback, '1001', '450,000 تومان' ),
		'order_failed'      => array( $fallback, '1001' ),
		'order_note'        => array( $fallback, '1001', 'بسته شما تحویل پیک شد.' ),
		'abandoned_cart_1'  => array( $fallback, '2', home_url( '/cart/' ) ),
		'abandoned_cart_2'  => array( $fallback, home_url( '/cart/' ) ),
		'admin_new_order'   => array( '1001', '450,000 تومان' ),
		'admin_consult_new' => array( '12' ),
	);
	if ( ! isset( $catalog[ $event ] ) ) {
		$notice = array(
			'type' => 'error',
			'text' => 'رویداد انتخاب‌شده نامعتبر است.',
		);
	} else {
		$res    = pousta_sms_send_pattern( $phone, $body_id, $sample[ $event ], 'test_' . $event );
		$notice = ! empty( $res['ok'] )
			? array(
				'type' => 'success',
				'text' => 'پیامک آزمایشی پذیرفته شد. شناسه پیگیری: ' . $res['rec_id'],
			)
			: array(
				'type' => 'error',
				'text' => 'ارسال ناموفق بود: ' . $res['error'],
			);
	}
	set_transient( 'pousta_sms_notice_' . get_current_user_id(), $notice, 60 );
	wp_safe_redirect( admin_url( 'admin.php?page=pousta-settings&tab=sms' ) );
	exit;
}
add_action( 'admin_post_pousta_sms_test', 'pousta_sms_test_action' );

/** Clear bounded SMS delivery log. */
function pousta_sms_clear_log_action() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'دسترسی مجاز نیست.', 'pousta' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'pousta_sms_clear_log' );
	update_option( POUSTA_SMS_LOG_OPTION, array(), false );
	set_transient(
		'pousta_sms_notice_' . get_current_user_id(),
		array(
			'type' => 'success',
			'text' => 'گزارش ارسال‌ها پاک شد.',
		),
		60
	);
	wp_safe_redirect( admin_url( 'admin.php?page=pousta-settings&tab=sms' ) );
	exit;
}
add_action( 'admin_post_pousta_sms_clear_log', 'pousta_sms_clear_log_action' );

/** Render the MeliPayamak SMS management tab inside Pousta settings. */
function pousta_sms_render_screen() {
	$settings = pousta_sms_get_settings();
	$conn     = pousta_sms_connection();
	$catalog  = pousta_sms_events_catalog();
	$log      = get_option( POUSTA_SMS_LOG_OPTION, array() );
	$notice   = get_transient( 'pousta_sms_notice_' . get_current_user_id() );
	delete_transient( 'pousta_sms_notice_' . get_current_user_id() );

	if ( is_array( $notice ) && ! empty( $notice['text'] ) ) {
		printf( '<div class="notice notice-%s"><p>%s</p></div>', esc_attr( 'success' === ( $notice['type'] ?? '' ) ? 'success' : 'error' ), esc_html( $notice['text'] ) );
	}

	echo '<h2>' . esc_html__( 'مدیریت پیامک‌ها (ملی‌پیامک)', 'pousta' ) . '</h2>';
	echo '<p>' . esc_html__( 'اتصال بر اساس مستندات رسمی وب‌سرویس الگوی خدماتی ملی‌پیامک (BaseServiceNumber / Console Shared API) انجام می‌شود. برای امنیت بیشتر، می‌توانید کلیدها را داخل wp-config.php تعریف کنید:', 'pousta' ) . '</p>';
	echo '<pre dir="ltr" style="background:#f6f7f7;border:1px solid #dcdcde;padding:10px;overflow:auto;text-align:left">';
	echo esc_html( "define( 'POUSTA_MELIPAYAMAK_ENABLED', true );\ndefine( 'POUSTA_MELIPAYAMAK_MODE', 'console' ); // or 'classic'\ndefine( 'POUSTA_MELIPAYAMAK_TOKEN', 'YOUR_CONSOLE_API_TOKEN' );\n// For classic mode:\n// define( 'POUSTA_MELIPAYAMAK_USERNAME', 'YOUR_USERNAME' );\n// define( 'POUSTA_MELIPAYAMAK_PASSWORD', 'YOUR_PASSWORD_OR_APIKEY' );" );
	echo '</pre>';

	if ( ! $conn['ready'] ) {
		echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'اطلاعات اتصال ملی‌پیامک هنوز تکمیل نشده است. تا زمان تکمیل و فعال‌سازی، هیچ پیامکی ارسال نمی‌شود.', 'pousta' ) . '</p></div>';
	} else {
		echo '<div class="notice notice-success inline"><p>' . esc_html( sprintf( 'اطلاعات اتصال در حالت %s آماده است.', 'console' === $conn['mode'] ? 'Console Shared API' : 'Classic BaseServiceNumber' ) ) . '</p></div>';
	}

	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	echo '<input type="hidden" name="action" value="pousta_sms_save">';
	wp_nonce_field( 'pousta_sms_save' );

	echo '<table class="form-table" role="presentation">';
	printf( '<tr><th scope="row">%s</th><td><label><input type="checkbox" name="enabled" value="1" %s> %s</label></td></tr>', esc_html__( 'فعال‌سازی ارسال پیامک', 'pousta' ), checked( ! empty( $settings['enabled'] ), true, false ), esc_html__( 'ارسال پیامک از طریق ملی‌پیامک فعال باشد', 'pousta' ) );
	printf( '<tr><th scope="row"><label for="pousta-sms-mode">%s</label></th><td><select id="pousta-sms-mode" name="mode"><option value="console" %s>Console Shared REST API (پیشنهادی)</option><option value="classic" %s>Classic REST BaseServiceNumber</option></select></td></tr>', esc_html__( 'حالت وب‌سرویس', 'pousta' ), selected( $settings['mode'], 'console', false ), selected( $settings['mode'], 'classic', false ) );
	printf( '<tr><th scope="row"><label for="pousta-sms-token">%s</label></th><td><input id="pousta-sms-token" class="regular-text" type="password" autocomplete="new-password" name="token" value="" placeholder="%s"><p class="description">%s</p></td></tr>', esc_html__( 'توکن API کنسول ملی‌پیامک', 'pousta' ), esc_attr( 'option' === $conn['token_source'] ? 'ذخیره شده (برای تغییر مقدار جدید بنویسید)' : 'در حالت console' ), esc_html( in_array( $conn['token_source'], array( 'constant', 'env' ), true ) ? 'از wp-config/env خوانده می‌شود.' : 'اختیاری اگر در wp-config.php تعریف شده باشد.' ) );
	printf( '<tr><th scope="row"><label for="pousta-sms-user">%s</label></th><td><input id="pousta-sms-user" class="regular-text" type="text" autocomplete="off" name="username" value="%s" dir="ltr"></td></tr>', esc_html__( 'نام کاربری (حالت کلاسیک)', 'pousta' ), esc_attr( $settings['username'] ) );
	printf( '<tr><th scope="row"><label for="pousta-sms-pass">%s</label></th><td><input id="pousta-sms-pass" class="regular-text" type="password" autocomplete="new-password" name="password" value="" placeholder="%s"></td></tr>', esc_html__( 'رمز عبور / ApiKey (حالت کلاسیک)', 'pousta' ), esc_attr( 'option' === $conn['password_source'] ? 'ذخیره شده (برای تغییر مقدار جدید بنویسید)' : 'در حالت classic' ) );
	printf( '<tr><th scope="row">%s</th><td><label><input type="checkbox" name="clear_credentials" value="1"> %s</label></td></tr>', esc_html__( 'پاک‌سازی کلیدهای ذخیره‌شده', 'pousta' ), esc_html__( 'حذف توکن و رمز عبور ذخیره‌شده در دیتابیس', 'pousta' ) );
	printf( '<tr><th scope="row"><label for="pousta-sms-fallback">%s</label></th><td><input id="pousta-sms-fallback" class="regular-text" type="text" maxlength="40" name="fallback_name" value="%s"><p class="description">%s</p></td></tr>', esc_html__( 'نام جایگزین کاربران بدون نام', 'pousta' ), esc_attr( $settings['fallback_name'] ), esc_html__( 'برای کاربرانی که فقط با شماره موبایل وارد شده‌اند و نامی ثبت نکرده‌اند ارسال می‌شود.', 'pousta' ) );
	printf( '<tr><th scope="row"><label for="pousta-sms-admin-phone">%s</label></th><td><input id="pousta-sms-admin-phone" class="regular-text" type="tel" dir="ltr" name="admin_phone" value="%s" placeholder="09xxxxxxxxx"></td></tr>', esc_html__( 'شماره موبایل مدیر (اطلاع‌رسانی)', 'pousta' ), esc_attr( $settings['admin_phone'] ) );
	printf( '<tr><th scope="row"><label for="pousta-sms-delay1">%s</label></th><td><input id="pousta-sms-delay1" type="number" min="1" max="168" name="abandoned_delay_h" value="%d"> %s</td></tr>', esc_html__( 'تأخیر یادآوری اول سبد رهاشده', 'pousta' ), (int) $settings['abandoned_delay_h'], esc_html__( 'ساعت (فقط برای کاربران واردشده دارای شماره)', 'pousta' ) );
	printf( '<tr><th scope="row"><label for="pousta-sms-delay2">%s</label></th><td><input id="pousta-sms-delay2" type="number" min="2" max="336" name="abandoned_delay_2_h" value="%d"> %s</td></tr>', esc_html__( 'تأخیر یادآوری دوم سبد رهاشده', 'pousta' ), (int) $settings['abandoned_delay_2_h'], esc_html__( 'ساعت پس از آخرین تغییر سبد', 'pousta' ) );
	echo '</table>';

	echo '<h3>' . esc_html__( 'رویدادها، کد الگو (bodyId) و متن‌های پیشنهادی ملی‌پیامک', 'pousta' ) . '</h3>';
	echo '<p>' . esc_html__( 'هر متن را دقیقاً مطابق الگوی زیر در پنل ملی‌پیامک (بخش وب‌سرویس خدماتی) ثبت و تایید کنید و کد عددیش را در ستون bodyId وارد نمایید.', 'pousta' ) . '</p>';
	echo '<table class="widefat striped" style="margin-block:12px"><thead><tr><th>' . esc_html__( 'فعال', 'pousta' ) . '</th><th>' . esc_html__( 'رویداد', 'pousta' ) . '</th><th>' . esc_html__( 'کد پترن (bodyId)', 'pousta' ) . '</th><th>' . esc_html__( 'متغیرها و متن پیشنهادی', 'pousta' ) . '</th></tr></thead><tbody>';
	foreach ( $catalog as $event_key => $meta ) {
		$row = $settings['events'][ $event_key ];
		echo '<tr>';
		printf( '<td><input type="checkbox" name="events[%s][enabled]" value="1" %s aria-label="%s"></td>', esc_attr( $event_key ), checked( ! empty( $row['enabled'] ), true, false ), esc_attr( $meta['label'] ) );
		printf( '<td><strong>%s</strong><br><code>%s</code></td>', esc_html( $meta['label'] ), esc_html( $event_key ) );
		printf( '<td><input type="number" min="0" name="events[%s][body_id]" value="%d" class="small-text" style="width:110px" dir="ltr"></td>', esc_attr( $event_key ), (int) $row['body_id'] );
		echo '<td><textarea readonly rows="3" class="large-text" style="font-family:inherit;background:#fff" id="pousta-tpl-' . esc_attr( $event_key ) . '">' . esc_textarea( $meta['pattern'] ) . '</textarea>';
		echo '<div style="margin-top:4px;display:flex;gap:10px;align-items:center;flex-wrap:wrap">';
		printf( '<button type="button" class="button button-small" onclick="navigator.clipboard&&navigator.clipboard.writeText(document.getElementById(\'pousta-tpl-%s\').value)">%s</button>', esc_js( $event_key ), esc_html__( 'کپی متن پیشنهادی', 'pousta' ) );
		$var_parts = array();
		foreach ( $meta['vars'] as $token => $desc ) {
			$var_parts[] = $token . ' = ' . $desc;
		}
		echo '<small>' . esc_html( implode( ' | ', $var_parts ) ) . '</small></div></td>';
		echo '</tr>';
	}
	echo '</tbody></table>';
	submit_button( 'ذخیره تنظیمات پیامک' );
	echo '</form><hr>';

	echo '<h3>' . esc_html__( 'ارسال پیامک آزمایشی', 'pousta' ) . '</h3>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">';
	echo '<input type="hidden" name="action" value="pousta_sms_test">';
	wp_nonce_field( 'pousta_sms_test' );
	echo '<select name="test_event">';
	foreach ( $catalog as $event_key => $meta ) {
		printf( '<option value="%s">%s</option>', esc_attr( $event_key ), esc_html( $meta['label'] ) );
	}
	echo '</select>';
	echo '<input type="tel" name="test_phone" dir="ltr" required placeholder="09xxxxxxxxx" class="regular-text">';
	submit_button( 'ارسال تست', 'secondary', 'submit', false );
	echo '</form><hr>';

	echo '<h3>' . esc_html__( 'گزارش آخرین ارسال‌ها (شماره‌ها ماسک می‌شوند و کد ورود ذخیره نمی‌شود)', 'pousta' ) . '</h3>';
	if ( is_array( $log ) && $log ) {
		echo '<table class="widefat striped"><thead><tr><th>زمان</th><th>رویداد</th><th>شماره</th><th>وضعیت</th><th>توضیح</th><th>کد پیگیری</th></tr></thead><tbody>';
		foreach ( array_slice( $log, 0, 50 ) as $entry ) {
			printf(
				'<tr><td>%s</td><td><code>%s</code></td><td dir="ltr">%s</td><td>%s</td><td>%s</td><td dir="ltr">%s</td></tr>',
				esc_html( wp_date( 'Y/m/d H:i:s', (int) ( $entry['time'] ?? 0 ) ) ),
				esc_html( (string) ( $entry['event'] ?? '' ) ),
				esc_html( (string) ( $entry['phone'] ?? '' ) ),
				! empty( $entry['success'] ) ? esc_html__( 'موفق', 'pousta' ) : esc_html__( 'ناموفق', 'pousta' ),
				esc_html( (string) ( $entry['detail'] ?? '' ) ),
				esc_html( (string) ( $entry['rec_id'] ?? '' ) )
			);
		}
		echo '</tbody></table>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:8px"><input type="hidden" name="action" value="pousta_sms_clear_log">';
		wp_nonce_field( 'pousta_sms_clear_log' );
		submit_button( 'پاک کردن گزارش', 'delete', 'submit', false );
		echo '</form>';
	} else {
		echo '<p>' . esc_html__( 'هنوز گزارشی ثبت نشده است.', 'pousta' ) . '</p>';
	}
}

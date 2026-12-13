<?php
/** Private consultation management.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

/** Register the administrator-only screen. */
function pousta_consultation_menu() {
	add_submenu_page( 'pousta-settings', 'درخواست‌های مشاوره', 'درخواست‌های مشاوره', 'manage_options', 'pousta-consultations', 'pousta_consultation_admin' );
}
add_action( 'admin_menu', 'pousta_consultation_menu' );

/** Keep sensitive search terms out of URLs and web server access logs. */
function pousta_consultation_search() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'دسترسی مجاز نیست.', 'pousta' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'pousta_consultation_search' );
	$search = isset( $_POST['s'] ) && is_string( $_POST['s'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['s'] ) ), 0, 100 ) : '';
	$status = isset( $_POST['status'] ) && is_string( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
	$reset  = isset( $_POST['reset'] );
	$key    = 'pousta_consult_search_' . get_current_user_id();
	if ( $reset || '' === $search ) {
		delete_transient( $key );
	} else {
		set_transient( $key, $search, 900 );
	}
	$query = array( 'page' => 'pousta-consultations' );
	if ( ! $reset && isset( pousta_consultation_statuses()[ $status ] ) ) {
		$query['status'] = $status;
	}
	if ( ! $reset && isset( $_POST['followup'] ) && '1' === $_POST['followup'] ) {
		$query['followup'] = '1';
	}
	wp_safe_redirect( add_query_arg( $query, admin_url( 'admin.php' ) ), 303 );
	exit;
}
add_action( 'admin_post_pousta_consultation_search', 'pousta_consultation_search' );

/** Status labels. */
function pousta_consultation_statuses() {
	return array(
		'pending'   => 'در انتظار تماس',
		'attempted' => 'بی‌پاسخ',
		'contacted' => 'تماس موفق',
		'completed' => 'تکمیل‌شده',
	);
}

/** Save one contact event or delete a request with optimistic version checking. */
function pousta_consultation_admin_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'دسترسی مجاز نیست.', 'pousta' ), '', array( 'response' => 403 ) );
	}
	$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	check_admin_referer( 'pousta_consultation_' . $id );
	$lock = pousta_otp_lock( array( 'consult-admin:' . $id ) );
	if ( false === $lock ) {
		wp_die( esc_html__( 'لطفاً دوباره تلاش کنید.', 'pousta' ), '', array( 'response' => 409 ) );
	}
	$version = isset( $_POST['version'] ) ? absint( $_POST['version'] ) : 0;
	$action  = isset( $_POST['operation'] ) && is_string( $_POST['operation'] ) ? sanitize_key( wp_unslash( $_POST['operation'] ) ) : '';
	try {
		$ok = pousta_consultation_apply_admin_change( $id, $version, $action );
	} finally {
		pousta_otp_unlock( $lock );
	}
	if ( is_wp_error( $ok ) ) {
		wp_die( esc_html( $ok->get_error_message() ), '', array( 'response' => (int) $ok->get_error_data() ) );
	}
	if ( ! $ok ) {
		wp_die( esc_html__( 'ذخیره انجام نشد.', 'pousta' ), '', array( 'response' => 500 ) );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=pousta-consultations' ), 303 );
	exit;
}
add_action( 'admin_post_pousta_consultation_admin', 'pousta_consultation_admin_save' );

/** Apply a change only after a lock, using uncached record and metadata.
 *
 * @param int    $id Record ID.
 * @param int    $version Expected version.
 * @param string $action Requested operation.
 * @return bool|WP_Error Result.
 */
function pousta_consultation_apply_admin_change( $id, $version, $action ) {
	clean_post_cache( $id );
	wp_cache_delete( $id, 'post_meta' );
	$post = get_post( $id );
	$data = get_post_meta( $id, '_pousta_consultation', true );
	if ( ! $post || 'pousta_consultation' !== $post->post_type || ! is_array( $data ) || (int) ( $data['version'] ?? 0 ) !== $version ) {
		return new WP_Error( 'pousta_conflict', __( 'درخواست تغییر کرده است؛ صفحه را بازخوانی کنید.', 'pousta' ), 409 );
	}
	if ( 'delete' === $action ) {
		$ok = (bool) wp_delete_post( $id, true );
	} else {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- The caller verifies the record-specific nonce before locking.
		$status   = isset( $_POST['status'] ) && is_string( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
		$note     = isset( $_POST['note'] ) && is_string( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';
		$due      = isset( $_POST['due'] ) && is_string( $_POST['due'] ) ? sanitize_text_field( wp_unslash( $_POST['due'] ) ) : '';
		$followup = isset( $_POST['followup'] ) && '1' === $_POST['followup'];
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		$date = $due ? DateTimeImmutable::createFromFormat( '!Y-m-d', $due ) : false;
		if ( 'event' !== $action || ! isset( pousta_consultation_statuses()[ $status ] ) || strlen( $note ) > 4000 || mb_strlen( $note ) > 1000 || ( $due && ( ! $date || $date->format( 'Y-m-d' ) !== $due || ! $followup ) ) || count( $data['history'] ?? array() ) >= 100 ) {
			return new WP_Error( 'pousta_invalid', __( 'اطلاعات تماس نامعتبر است.', 'pousta' ), 400 );
		}
		$data['history'][] = array(
			'operator' => get_current_user_id(),
			'time'     => time(),
			'status'   => $status,
			'note'     => $note,
			'followup' => $followup,
			'due'      => $due,
		);
		$data['status']    = $status;
		$data['followup']  = $followup;
		$data['due']       = $due;
		++$data['version'];
		$ok = (bool) update_post_meta( $id, '_pousta_consultation', $data );
	}
	return $ok;
}

/** Render private records or a single protected management form. */
function pousta_consultation_admin() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'دسترسی مجاز نیست.', 'pousta' ), '', array( 'response' => 403 ) );
	}
	$statuses = pousta_consultation_statuses();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only, capability-protected record selection.
	$id = isset( $_GET['request'] ) ? absint( $_GET['request'] ) : 0;
	echo '<div class="wrap"><h1>' . esc_html__( 'درخواست‌های مشاوره', 'pousta' ) . '</h1>';
	if ( $id ) {
		$post = get_post( $id );
		$data = get_post_meta( $id, '_pousta_consultation', true );
		if ( ! $post || 'pousta_consultation' !== $post->post_type || ! is_array( $data ) ) {
			echo '<p>' . esc_html__( 'درخواست پیدا نشد.', 'pousta' ) . '</p></div>';
			return;
		}
		echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=pousta-consultations' ) ) . '">' . esc_html__( 'بازگشت به فهرست', 'pousta' ) . '</a></p>';
		echo '<h2>' . esc_html( $data['name'] ?? '' ) . ' — ' . esc_html( $data['mobile'] ?? '' ) . '</h2><p>' . esc_html( $data['concern'] ?? '' ) . '</p>';
		echo '<h3>' . esc_html__( 'تاریخچه تماس', 'pousta' ) . '</h3><ol>';
		foreach ( is_array( $data['history'] ?? null ) ? $data['history'] : array() as $event ) {
			$operator = get_userdata( (int) $event['operator'] );
			printf( '<li><strong>%s — %s — %s</strong><p>%s</p><p>%s %s</p></li>', esc_html( wp_date( 'Y/m/d H:i', (int) $event['time'] ) ), esc_html( $operator ? $operator->display_name : __( 'کاربر حذف‌شده', 'pousta' ) ), esc_html( $statuses[ $event['status'] ] ?? '' ), esc_html( $event['note'] ), esc_html( $event['followup'] ? __( 'نیازمند پیگیری', 'pousta' ) : '' ), esc_html( $event['due'] ) );
		}
		echo '</ol><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="pousta_consultation_admin"><input type="hidden" name="id" value="' . esc_attr( $id ) . '"><input type="hidden" name="version" value="' . esc_attr( $data['version'] ) . '">';
		wp_nonce_field( 'pousta_consultation_' . $id );
		echo '<p><label for="consult-status">' . esc_html__( 'نتیجه تماس', 'pousta' ) . '</label> <select id="consult-status" name="status">';
		foreach ( $statuses as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '" ' . selected( $data['status'], $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></p><p><label for="consult-note">' . esc_html__( 'یادداشت خصوصی', 'pousta' ) . '</label><br><textarea id="consult-note" name="note" maxlength="1000" rows="4" cols="60"></textarea></p>';
		echo '<p><label><input type="checkbox" name="followup" value="1" ' . checked( ! empty( $data['followup'] ), true, false ) . '> ' . esc_html__( 'نیاز به پیگیری', 'pousta' ) . '</label></p><p><label for="consult-due">' . esc_html__( 'تاریخ پیگیری اختیاری', 'pousta' ) . '</label> <input type="date" id="consult-due" name="due" value="' . esc_attr( $data['due'] ) . '"></p>';
		echo '<button class="button button-primary" name="operation" value="event">' . esc_html__( 'ثبت تماس', 'pousta' ) . '</button> <button class="button" name="operation" value="delete" onclick="return confirm(\'' . esc_js( __( 'این درخواست و تاریخچه آن حذف شود؟', 'pousta' ) ) . '\')">' . esc_html__( 'حذف درخواست', 'pousta' ) . '</button></form></div>';
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only, capability-protected list filters.
	$search   = get_transient( 'pousta_consult_search_' . get_current_user_id() );
	$search   = is_string( $search ) ? $search : '';
	$status   = isset( $_GET['status'] ) && is_string( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
	$followup = isset( $_GET['followup'] ) && '1' === $_GET['followup'];
	$page     = isset( $_GET['paged'] ) ? max( 1, min( 10000, absint( $_GET['paged'] ) ) ) : 1;
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	$meta = array( 'relation' => 'AND' );
	if ( isset( $statuses[ $status ] ) || $followup ) {
		$current = array( 'relation' => 'OR' );
		foreach ( array_keys( isset( $statuses[ $status ] ) ? array( $status => true ) : $statuses ) as $candidate ) {
			$pattern   = 's:6:"status";s:' . strlen( $candidate ) . ':"' . $candidate . '";s:8:"followup";';
			$current[] = array(
				'key'     => '_pousta_consultation',
				'value'   => $pattern . ( $followup ? 'b:1;' : '' ),
				'compare' => 'LIKE',
			);
		}
		$meta[] = $current;
	}
	$args = array(
		'post_type'      => 'pousta_consultation',
		'post_status'    => 'private',
		'posts_per_page' => 20,
		'paged'          => $page,
		'meta_query'     => $meta, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Private MVP list with bounded pages.
	);
	if ( '' !== $search ) {
		if ( ctype_digit( $search ) && strlen( $search ) < 10 ) {
			$args['post__in'] = array( absint( $search ) );
		} else {
			$normalized           = pousta_normalize_mobile( $search );
			$args['meta_query'][] = array(
				'key'     => '_pousta_consultation',
				'value'   => '' !== $normalized ? $normalized : $search,
				'compare' => 'LIKE',
			);
		}
	}
	$query = new WP_Query( $args );
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="pousta_consultation_search">';
	wp_nonce_field( 'pousta_consultation_search' );
	echo '<label for="consult-search">' . esc_html__( 'نام، موبایل یا شناسه', 'pousta' ) . '</label> <input id="consult-search" name="s" value="' . esc_attr( $search ) . '"> <label for="consult-filter">' . esc_html__( 'وضعیت', 'pousta' ) . '</label> <select id="consult-filter" name="status"><option value="">' . esc_html__( 'همه', 'pousta' ) . '</option>';
	foreach ( $statuses as $value => $label ) {
		echo '<option value="' . esc_attr( $value ) . '" ' . selected( $status, $value, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select> <label><input type="checkbox" name="followup" value="1" ' . checked( $followup, true, false ) . '> ' . esc_html__( 'نیازمند پیگیری', 'pousta' ) . '</label> <button class="button">' . esc_html__( 'جستجو', 'pousta' ) . '</button> <button class="button" name="reset" value="1">' . esc_html__( 'پاک کردن', 'pousta' ) . '</button></form>';
	echo '<div role="region" tabindex="0" aria-label="' . esc_attr__( 'فهرست درخواست‌ها', 'pousta' ) . '" style="max-width:100%;overflow-x:auto"><table class="widefat striped"><thead><tr>';
	foreach ( array( 'شناسه', 'نام', 'موبایل', 'تاریخ', 'وضعیت', 'آخرین نتیجه', 'پیگیری', 'موعد' ) as $heading ) {
		echo '<th>' . esc_html( $heading ) . '</th>';
	}
	echo '</tr></thead><tbody>';
	foreach ( $query->posts as $post ) {
		$data = get_post_meta( $post->ID, '_pousta_consultation', true );
		if ( ! is_array( $data ) ) {
			continue;
		}
		$history = is_array( $data['history'] ?? null ) ? $data['history'] : array();
		$last    = $history ? end( $history ) : null;
		$url     = add_query_arg( 'request', $post->ID, admin_url( 'admin.php?page=pousta-consultations' ) );
		printf( '<tr><td><a href="%s">%d</a></td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>', esc_url( $url ), (int) $post->ID, esc_html( $data['name'] ?? '' ), esc_html( $data['mobile'] ?? '' ), esc_html( get_the_date( '', $post ) ), esc_html( $statuses[ $data['status'] ?? '' ] ?? '' ), esc_html( $last ? ( $statuses[ $last['status'] ] ?? '' ) : '—' ), esc_html( ! empty( $data['followup'] ) ? '✓' : '—' ), esc_html( $data['due'] ?? '' ) );
	}
	echo '</tbody></table></div>';
	$pagination_base = str_replace( '999999999', '%#%', add_query_arg( 'paged', '999999999' ) );
	$links           = paginate_links(
		array(
			'base'    => $pagination_base,
			'format'  => '',
			'current' => $page,
			'total'   => $query->max_num_pages,
		)
	);
	if ( $links ) {
		echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( $links ) . '</div></div>';
	}
	echo '<p>' . esc_html__( 'برای درخواست حریم خصوصی، هویت متقاضی را خارج از سامانه تأیید و سپس رکورد مرتبط را جستجو و حذف کنید. این اطلاعات فقط برای تماس مشاوره نگهداری می‌شوند.', 'pousta' ) . '</p></div>';
}

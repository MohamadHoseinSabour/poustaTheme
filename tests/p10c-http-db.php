<?php
/** Local-only disposable P10-C HTTP fixtures, invoked by the isolated harness. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) { exit( 2 ); }
$input = json_decode( stream_get_contents( STDIN ), true );
if ( ! is_array( $input ) || ! preg_match( '/^[a-f0-9]{24}$/D', $input['marker'] ?? '' ) ) { exit( 2 ); }
add_filter( 'pre_wp_mail', '__return_false' );
add_filter( 'pre_http_request', static function () { return new WP_Error( 'blocked', 'Network blocked in fixture.' ); } );
remove_all_actions( 'user_register' );
$login = 'p10c_' . $input['marker'];
$name = 'P10C-' . $input['marker'];
$user = get_user_by( 'login', $login );
$subscriber = get_user_by( 'login', $login . '_sub' );
$snapshot = isset( $input['snapshot'] ) && is_string( $input['snapshot'] ) ? $input['snapshot'] : '';
$posts = get_posts( array( 'post_type' => 'pousta_consultation', 'post_status' => 'private', 'numberposts' => 100, 'meta_query' => array( array( 'key' => '_pousta_consultation', 'value' => $name, 'compare' => 'LIKE' ) ) ) );
$ids = array();
$consent = array();
foreach ( $posts as $post ) {
	$data = get_post_meta( $post->ID, '_pousta_consultation', true );
	if ( is_array( $data ) && $name === $data['name'] ) {
		$ids[] = $post->ID;
		$consent[] = isset( $data['consent_time'], $data['consent_version'] ) && is_int( $data['consent_time'] ) && '1' === $data['consent_version'];
		if ( in_array( $input['operation'], array( 'cleanup', 'clear' ), true ) ) {
			delete_transient( 'pousta_consult_dup_' . hash_hmac( 'sha256', $data['name'] . "\0" . $data['mobile'] . "\0" . $data['concern'], wp_salt( 'nonce' ) ) );
		}
	}
}
if ( 'create' === $input['operation'] ) {
	if ( $user || $subscriber || ! empty( $ids ) || ! is_string( $input['password'] ?? null ) ) { exit( 3 ); }
	$id = wp_insert_user( array( 'user_login' => $login, 'user_pass' => $input['password'], 'role' => 'administrator' ) );
	if ( is_wp_error( $id ) ) { exit( 4 ); }
	$id = wp_insert_user( array( 'user_login' => $login . '_sub', 'user_pass' => $input['password'], 'role' => 'subscriber' ) );
	if ( is_wp_error( $id ) ) { require_once ABSPATH . 'wp-admin/includes/user.php'; $owner = get_user_by( 'login', $login ); if ( $owner ) { wp_delete_user( $owner->ID ); } exit( 4 ); }
} elseif ( 'settings_begin' === $input['operation'] ) {
	$parent = $snapshot ? realpath( dirname( $snapshot ) ) : false;
	if ( ! $parent || file_exists( $snapshot ) || basename( $snapshot ) !== 'settings-' . $input['marker'] . '.bin' || 0 !== strpos( basename( $parent ), 'pousta-p10c-http-' ) || dirname( $parent ) !== realpath( sys_get_temp_dir() ) ) { exit( 6 ); }
	$original = array( 'contact' => get_option( 'pousta_contact', null ), 'media' => get_option( 'pousta_media', null ) );
	if ( false === file_put_contents( $snapshot, serialize( array( 'original' => $original, 'saved' => null ) ), LOCK_EX ) ) { exit( 6 ); }
} elseif ( 'settings_record' === $input['operation'] ) {
	$backup = $snapshot && is_file( $snapshot ) ? unserialize( file_get_contents( $snapshot ), array( 'allowed_classes' => false ) ) : false;
	if ( ! is_array( $backup ) ) { exit( 6 ); }
	$backup['saved'] = array( 'contact' => get_option( 'pousta_contact', null ), 'media' => get_option( 'pousta_media', null ) );
	if ( $backup['saved']['contact'] !== $backup['original']['contact'] && ( ! is_array( $backup['saved']['contact'] ) || ( $backup['saved']['contact']['mission'] ?? '' ) !== $name ) ) { exit( 7 ); }
	if ( $backup['saved']['media'] !== $backup['original']['media'] ) {
		$caption = is_array( $backup['saved']['media'] ) ? absint( $backup['saved']['media']['caption_id'] ?? 0 ) : 0;
		if ( ! $caption || get_the_title( $caption ) !== $name ) { exit( 7 ); }
	}
	if ( false === file_put_contents( $snapshot, serialize( $backup ), LOCK_EX ) ) { exit( 6 ); }
} elseif ( 'settings_verify' === $input['operation'] ) {
	$backup = $snapshot && is_file( $snapshot ) ? unserialize( file_get_contents( $snapshot ), array( 'allowed_classes' => false ) ) : false;
	if ( ! is_array( $backup ) ) { exit( 6 ); }
	foreach ( array( 'contact', 'media' ) as $group ) { if ( get_option( 'pousta_' . $group, null ) !== $backup['original'][ $group ] ) { exit( 7 ); } }
} elseif ( 'settings_restore' === $input['operation'] ) {
	$backup = $snapshot && is_file( $snapshot ) ? unserialize( file_get_contents( $snapshot ), array( 'allowed_classes' => false ) ) : false;
	if ( ! is_array( $backup ) || ! is_array( $backup['saved'] ) ) { exit( 6 ); }
	foreach ( array( 'contact', 'media' ) as $group ) {
		$current = get_option( 'pousta_' . $group, null );
		if ( $current !== $backup['saved'][ $group ] ) { exit( 7 ); }
	}
	foreach ( array( 'contact', 'media' ) as $group ) {
		if ( null === $backup['original'][ $group ] ) { delete_option( 'pousta_' . $group ); } else { update_option( 'pousta_' . $group, $backup['original'][ $group ] ); }
		if ( get_option( 'pousta_' . $group, null ) !== $backup['original'][ $group ] ) { exit( 8 ); }
	}
} elseif ( 'editorial_begin' === $input['operation'] ) {
	$products = function_exists( 'wc_get_products' ) ? wc_get_products( array( 'limit' => 30, 'status' => 'publish', 'return' => 'ids' ) ) : array();
	$products = array_values( array_filter( $products, 'pousta_is_public_product' ) );
	if ( ! $products ) { exit( 9 ); }
	$post_id = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'draft', 'post_title' => $name ), true );
	if ( is_wp_error( $post_id ) || ! $post_id ) { exit( 9 ); }
	update_post_meta( $post_id, '_pousta_p10d_fixture', $input['marker'] );
	$product = wc_get_product( $products[0] );
	echo wp_json_encode( array( 'post' => $post_id, 'product' => $products[0], 'product_name' => $product->get_name() ) );
	return;
} elseif ( 'seed' === $input['operation'] ) {
	for ( $i = 0; $i < 21; ++$i ) {
		$id = wp_insert_post( array( 'post_type' => 'pousta_consultation', 'post_status' => 'private', 'post_title' => 'Consultation', 'post_author' => 0 ), true );
		if ( is_wp_error( $id ) ) { exit( 5 ); }
		add_post_meta( $id, '_pousta_consultation', array( 'name' => $name, 'mobile' => pousta_normalize_mobile( $input['mobile'] ), 'concern' => 'P10C pagination', 'status' => 'pending', 'followup' => false, 'due' => '', 'history' => array(), 'version' => 1 ), true );
	}
} elseif ( 'clear' === $input['operation'] ) {
	foreach ( $ids as $id ) { wp_delete_post( $id, true ); }
} elseif ( 'cleanup' === $input['operation'] ) {
	foreach ( $ids as $id ) { wp_delete_post( $id, true ); }
	$media = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 50, 's' => $name ) );
	foreach ( $media as $attachment ) { if ( get_the_title( $attachment ) === $name ) { wp_delete_attachment( $attachment->ID, true ); } }
	$articles = get_posts( array( 'post_type' => 'post', 'post_status' => 'draft', 'numberposts' => 10, 'meta_key' => '_pousta_p10d_fixture', 'meta_value' => $input['marker'] ) );
	foreach ( $articles as $article ) { if ( get_the_title( $article ) === $name && get_post_meta( $article->ID, '_pousta_p10d_fixture', true ) === $input['marker'] ) { wp_delete_post( $article->ID, true ); } }
	if ( $user || $subscriber ) { require_once ABSPATH . 'wp-admin/includes/user.php'; if ( $user ) { wp_delete_user( $user->ID ); } if ( $subscriber ) { wp_delete_user( $subscriber->ID ); } }
	if ( $user ) { delete_transient( 'pousta_consult_search_' . $user->ID ); }
	foreach ( $input['tokens'] ?? array() as $token ) { if ( is_string( $token ) ) { delete_transient( 'pousta_consult_' . hash_hmac( 'sha256', $token, wp_salt( 'nonce' ) ) ); } }
	foreach ( $input['receipts'] ?? array() as $receipt ) { if ( is_string( $receipt ) ) { delete_transient( 'pousta_consult_receipt_' . hash_hmac( 'sha256', $receipt, wp_salt( 'nonce' ) ) ); } }
	if ( ! empty( $input['mobile'] ) && ! empty( $input['ip'] ) ) {
		foreach ( array( 'phone' => pousta_normalize_mobile( $input['mobile'] ), 'ip' => $input['ip'], 'phone2' => pousta_normalize_mobile( $input['mobile2'] ?? '' ) ) as $kind => $value ) {
			if ( 'phone2' === $kind ) { $kind = 'phone'; }
			foreach ( array( (int) floor( time() / 3600 ), (int) floor( time() / 3600 ) - 1 ) as $hour ) {
				delete_transient( 'pousta_consult_rate_' . hash_hmac( 'sha256', $kind . ':' . $value . ':' . $hour, wp_salt( 'nonce' ) ) );
			}
		}
	}
}
$counts = count_users();
$rate_key = 'pousta_consult_rate_' . hash_hmac( 'sha256', 'phone:' . pousta_normalize_mobile( $input['mobile'] ?? '' ) . ':' . floor( time() / 3600 ), wp_salt( 'nonce' ) );
echo wp_json_encode( array( 'ids' => $ids, 'consent' => $consent, 'user' => $user ? $user->ID : 0, 'users_total' => $counts['total_users'], 'phone_rate' => (int) get_transient( $rate_key ) ) );

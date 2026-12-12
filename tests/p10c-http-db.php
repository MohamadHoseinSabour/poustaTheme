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
$posts = get_posts( array( 'post_type' => 'pousta_consultation', 'post_status' => 'private', 'numberposts' => 100, 'meta_query' => array( array( 'key' => '_pousta_consultation', 'value' => $name, 'compare' => 'LIKE' ) ) ) );
$ids = array();
foreach ( $posts as $post ) {
	$data = get_post_meta( $post->ID, '_pousta_consultation', true );
	if ( is_array( $data ) && $name === $data['name'] ) {
		$ids[] = $post->ID;
		if ( 'cleanup' === $input['operation'] ) {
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
} elseif ( 'seed' === $input['operation'] ) {
	for ( $i = 0; $i < 21; ++$i ) {
		$id = wp_insert_post( array( 'post_type' => 'pousta_consultation', 'post_status' => 'private', 'post_title' => 'Consultation', 'post_author' => 0 ), true );
		if ( is_wp_error( $id ) ) { exit( 5 ); }
		add_post_meta( $id, '_pousta_consultation', array( 'name' => $name, 'mobile' => pousta_normalize_mobile( $input['mobile'] ), 'concern' => 'P10C pagination', 'status' => 'pending', 'followup' => false, 'due' => '', 'history' => array(), 'version' => 1 ), true );
	}
} elseif ( 'cleanup' === $input['operation'] ) {
	foreach ( $ids as $id ) { wp_delete_post( $id, true ); }
	if ( $user || $subscriber ) { require_once ABSPATH . 'wp-admin/includes/user.php'; if ( $user ) { wp_delete_user( $user->ID ); } if ( $subscriber ) { wp_delete_user( $subscriber->ID ); } }
	foreach ( $input['tokens'] ?? array() as $token ) { if ( is_string( $token ) ) { delete_transient( 'pousta_consult_' . hash_hmac( 'sha256', $token, wp_salt( 'nonce' ) ) ); } }
	foreach ( $input['receipts'] ?? array() as $receipt ) { if ( is_string( $receipt ) ) { delete_transient( 'pousta_consult_receipt_' . hash_hmac( 'sha256', $receipt, wp_salt( 'nonce' ) ) ); } }
	if ( ! empty( $input['mobile'] ) && ! empty( $input['ip'] ) ) {
		foreach ( array( 'phone' => pousta_normalize_mobile( $input['mobile'] ), 'ip' => $input['ip'] ) as $kind => $value ) {
			foreach ( array( (int) floor( time() / 3600 ), (int) floor( time() / 3600 ) - 1 ) as $hour ) {
				delete_transient( 'pousta_consult_rate_' . hash_hmac( 'sha256', $kind . ':' . $value . ':' . $hour, wp_salt( 'nonce' ) ) );
			}
		}
	}
}
$counts = count_users();
echo wp_json_encode( array( 'ids' => $ids, 'user' => $user ? $user->ID : 0, 'users_total' => $counts['total_users'] ) );

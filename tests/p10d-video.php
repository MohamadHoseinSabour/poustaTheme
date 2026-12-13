<?php
/** Local disposable WebVTT upload and review lifecycle regression. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) { exit( 2 ); }
add_filter( 'pre_wp_mail', '__return_false', PHP_INT_MAX );
add_filter( 'pre_http_request', static function () { return new WP_Error( 'blocked', 'Network blocked.' ); }, PHP_INT_MAX );
remove_all_actions( 'user_register' );
$marker = 'p10d-vtt-' . bin2hex( random_bytes( 10 ) );
$admin = 0; $subscriber = 0; $path = ''; $attachment = 0; $temp = '';
try {
	$admin = wp_insert_user( array( 'user_login' => $marker, 'user_pass' => wp_generate_password( 30 ), 'role' => 'administrator' ) );
	$subscriber = wp_insert_user( array( 'user_login' => $marker . '-sub', 'user_pass' => wp_generate_password( 30 ), 'role' => 'subscriber' ) );
	if ( is_wp_error( $admin ) || is_wp_error( $subscriber ) ) { throw new RuntimeException( 'Fixture user failed.' ); }
	$temp = tempnam( sys_get_temp_dir(), 'p10d-vtt-' );
	file_put_contents( $temp, "WEBVTT\n\n00:00:00.000 --> 00:00:01.000\nSynthetic caption\n" );
	wp_set_current_user( $subscriber );
	if ( isset( get_allowed_mime_types()['vtt'] ) || empty( pousta_vtt_upload_check( array( 'name' => 'fixture.vtt', 'tmp_name' => $temp ) )['error'] ) ) { throw new RuntimeException( 'Unauthorized VTT upload allowed.' ); }
	wp_set_current_user( $admin );
	if ( 'text/vtt' !== ( get_allowed_mime_types()['vtt'] ?? '' ) ) { throw new RuntimeException( 'Admin VTT MIME absent.' ); }
	require_once ABSPATH . 'wp-admin/includes/file.php';
	$file = array( 'name' => $marker . '.vtt', 'type' => 'text/vtt', 'tmp_name' => $temp, 'error' => 0, 'size' => filesize( $temp ) );
	$upload = wp_handle_sideload( $file, array( 'test_form' => false ) );
	if ( ! empty( $upload['error'] ) || empty( $upload['file'] ) || 'text/vtt' !== $upload['type'] ) { throw new RuntimeException( 'Native VTT upload failed: ' . ( $upload['error'] ?? 'type' ) ); }
	$path = $upload['file']; $temp = '';
	$attachment = wp_insert_attachment( array( 'post_title' => $marker, 'post_mime_type' => 'text/vtt', 'post_status' => 'inherit' ), $path );
	if ( is_wp_error( $attachment ) || ! $attachment || ! pousta_valid_vtt( $path ) ) { throw new RuntimeException( 'Uploaded attachment invalid.' ); }
	if ( ! pousta_local_media_url( home_url( '/test.vtt' ) ) || pousta_local_media_url( 'https://evil.example/test.vtt' ) || pousta_local_media_url( 'https://localhost/test.vtt' ) ) { throw new RuntimeException( 'Same-origin validation failed.' ); }
	file_put_contents( $path, 'WEBVTT' );
	if ( pousta_valid_vtt( $path ) ) { throw new RuntimeException( 'Malformed VTT accepted.' ); }
	file_put_contents( $path, "WEBVTT\n\n" . str_repeat( 'A', 1048577 ) );
	if ( pousta_valid_vtt( $path ) ) { throw new RuntimeException( 'Oversized VTT accepted.' ); }
	echo "Native VTT upload, unauthorized denial, size/format and same-origin checks passed.\n";
} finally {
	wp_set_current_user( 0 );
	if ( is_int( $attachment ) && $attachment && get_the_title( $attachment ) === $marker ) { wp_delete_attachment( $attachment, true ); }
	if ( $path && is_file( $path ) && false !== strpos( basename( $path ), $marker ) ) { unlink( $path ); }
	if ( $temp && is_file( $temp ) ) { unlink( $temp ); }
	require_once ABSPATH . 'wp-admin/includes/user.php';
	foreach ( array( $admin, $subscriber ) as $id ) { if ( is_int( $id ) && $id ) { $user = get_userdata( $id ); if ( $user && 0 === strpos( $user->user_login, $marker ) ) { wp_delete_user( $id ); } } }
}

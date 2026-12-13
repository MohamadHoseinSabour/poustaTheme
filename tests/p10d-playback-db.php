<?php
/** Local-only, identifiable disposable media fixtures. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) { exit( 2 ); }
$input = json_decode( stream_get_contents( STDIN ), true );
if ( ! is_array( $input ) || ! preg_match( '/^[a-f0-9]{24}$/D', $input['marker'] ?? '' ) ) { exit( 2 ); }
add_filter( 'pre_wp_mail', '__return_false', PHP_INT_MAX );
add_filter( 'pre_http_request', static function () { return new WP_Error( 'blocked', 'Network blocked.' ); }, PHP_INT_MAX );
$marker = 'p10d-play-' . $input['marker'];
$posts = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 10, 'meta_key' => '_pousta_p10d_fixture', 'meta_value' => $marker ) );
if ( 'cleanup' === $input['operation'] ) {
	foreach ( $posts as $post ) { if ( $marker === get_post_meta( $post->ID, '_pousta_p10d_fixture', true ) ) { wp_delete_attachment( $post->ID, true ); } }
	echo '{}'; return;
}
if ( 'create' !== $input['operation'] || $posts ) { exit( 3 ); }
$source = isset( $input['video'] ) ? realpath( $input['video'] ) : false;
$parent = $source ? realpath( dirname( $source ) ) : false;
if ( ! $source || ! $parent || dirname( $parent ) !== realpath( sys_get_temp_dir() ) || 0 !== strpos( basename( $parent ), 'pousta-p10d-playback-' ) || 'video.mp4' !== basename( $source ) ) { exit( 4 ); }
$upload = wp_upload_dir(); $dir = $upload['path']; $ids = array(); $files = array();
try {
	foreach ( array( 'mp4' => 'video/mp4', 'vtt' => 'text/vtt' ) as $ext => $mime ) {
		$file = trailingslashit( $dir ) . $marker . '.' . $ext;
		if ( file_exists( $file ) ) { throw new RuntimeException( 'Fixture collision.' ); }
		$created = 'mp4' === $ext ? copy( $source, $file ) : file_put_contents( $file, "WEBVTT\n\n00:00:00.000 --> 00:00:01.000\nSynthetic caption\n" );
		if ( ! $created ) { throw new RuntimeException( 'Fixture file failed.' ); }
		$files[] = $file;
		$id = wp_insert_attachment( array( 'post_title' => $marker, 'post_mime_type' => $mime, 'post_status' => 'inherit' ), $file );
		if ( is_wp_error( $id ) || ! $id ) { throw new RuntimeException( 'Fixture attachment failed.' ); }
		add_post_meta( $id, '_pousta_p10d_fixture', $marker, true ); $ids[] = $id;
	}
	echo wp_json_encode( array( 'video' => $ids[0], 'caption' => $ids[1] ) );
} catch ( Throwable $error ) {
	foreach ( $ids as $id ) { wp_delete_attachment( $id, true ); }
	foreach ( $files as $file ) { if ( is_file( $file ) && false !== strpos( basename( $file ), $marker ) ) { unlink( $file ); } }
	throw $error;
}

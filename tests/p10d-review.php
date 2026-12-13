<?php
/** In-memory settings hooks with explicitly marked local media fixtures. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) { exit( 2 ); }
add_filter( 'pre_wp_mail', '__return_false', PHP_INT_MAX );
add_filter( 'pre_http_request', static function () { return new WP_Error( 'blocked', 'Network blocked.' ); }, PHP_INT_MAX );
$marker = 'p10d-review-' . bin2hex( random_bytes( 10 ) );
$dir = wp_upload_dir()['path']; $files = array(); $ids = array();
try {
	foreach ( array( 'mp4' => 'video/mp4', 'vtt' => 'text/vtt' ) as $ext => $mime ) {
		$file = trailingslashit( $dir ) . $marker . '.' . $ext;
		if ( file_exists( $file ) ) { throw new RuntimeException( 'Fixture collision.' ); }
		file_put_contents( $file, 'mp4' === $ext ? "\0\0\0\x18ftypmp42" : "WEBVTT\n\n00:00:00.000 --> 00:00:01.000\nSynthetic\n" );
		$files[] = $file;
		$id = wp_insert_attachment( array( 'post_title' => $marker, 'post_mime_type' => $mime, 'post_status' => 'inherit' ), $file );
		if ( is_wp_error( $id ) || ! $id ) { throw new RuntimeException( 'Fixture failed.' ); }
		$ids[] = $id;
	}
	$home = array( 'video_text' => 'Synthetic alternate text.' );
	$old = array();
	add_filter( 'pre_option_pousta_homepage', static function () use ( &$home ) { return $home; } );
	add_filter( 'pre_option_pousta_media', static function () use ( &$old ) { return $old; } );
	pousta_register_settings();
	$input = array( 'video' => (string) $ids[0], 'caption_id' => (string) $ids[1], 'video_verified' => '1' );
	$approved = sanitize_option( 'pousta_media', $input );
	if ( empty( $approved['video_verified'] ) || empty( $approved['_video_attestation'] ) ) { throw new RuntimeException( 'Fresh review failed.' ); }
	$old = $approved; unset( $input['video_verified'] );
	$unchanged = sanitize_option( 'pousta_media', $input );
	if ( empty( $unchanged['video_verified'] ) ) { throw new RuntimeException( 'Unchanged review lost.' ); }
	add_filter( 'pre_option_pousta_video_revoked', static function () use ( &$old ) { return hash( 'sha256', $old['_video_attestation'] ?? '' ); } );
	$revoked = sanitize_option( 'pousta_media', $input );
	if ( ! empty( $revoked['video_verified'] ) ) { throw new RuntimeException( 'Revoked review silently survived.' ); }
	remove_all_filters( 'pre_option_pousta_video_revoked' );
	$input['caption_id'] = '0';
	$changed = sanitize_option( 'pousta_media', $input );
	if ( ! empty( $changed['video_verified'] ) ) { throw new RuntimeException( 'Changed media retained review.' ); }
	$old = $changed; $input['caption_id'] = (string) $ids[1];
	$reverted = sanitize_option( 'pousta_media', $input );
	if ( ! empty( $reverted['video_verified'] ) ) { throw new RuntimeException( 'Reverting media silently approved it.' ); }
	$input['video_verified'] = '1';
	$fresh = sanitize_option( 'pousta_media', $input );
	if ( empty( $fresh['video_verified'] ) ) { throw new RuntimeException( 'Fresh reapproval failed.' ); }
	ob_start(); pousta_render_fields( pousta_settings_schema()['media']['fields'], $fresh, 'pousta_media' ); $html = ob_get_clean();
	if ( preg_match( '/name="pousta_media\[video_verified\]"[^>]*checked/', $html ) ) { throw new RuntimeException( 'Old checkbox stayed checked.' ); }
	$old = $fresh; $intercepted = null;
	add_filter( 'pre_update_option_pousta_media', static function ( $value, $previous ) use ( &$intercepted ) { $intercepted = $value; return $previous; }, 10, 2 );
	$before_home = $home; $home = array( 'video_text' => 'Changed.' );
	pousta_video_text_changed( $before_home, $home );
	if ( ! is_array( $intercepted ) || ! empty( $intercepted['video_verified'] ) || ! empty( $intercepted['_video_attestation'] ) ) { throw new RuntimeException( 'Text change did not invalidate review.' ); }
	echo "Video review: fresh approval, unchanged save, invalidation, no silent reapproval and text change passed.\n";
} finally {
	remove_all_filters( 'pre_option_pousta_homepage' ); remove_all_filters( 'pre_option_pousta_media' ); remove_all_filters( 'pre_update_option_pousta_media' );
	foreach ( $ids as $id ) { if ( get_the_title( $id ) === $marker ) { wp_delete_attachment( $id, true ); } }
	foreach ( $files as $file ) { if ( is_file( $file ) && false !== strpos( basename( $file ), $marker ) ) { unlink( $file ); } }
}

<?php
/** Explicit local-only, synthetic video gate test; creates and deletes marked fixtures. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) || 'local-development' !== getenv( 'POUSTA_DEMO_ALLOW' ) ) { exit( 2 ); }
add_filter( 'pre_wp_mail', '__return_false', PHP_INT_MAX );
add_filter( 'pre_http_request', static function () { return new WP_Error( 'blocked', 'Local test blocked outbound HTTP.' ); }, PHP_INT_MAX );
$marker = 'p10b-video-' . bin2hex( random_bytes( 12 ) );
$upload = wp_upload_dir();
$video_file = trailingslashit( $upload['path'] ) . $marker . '.mp4';
$caption_file = trailingslashit( $upload['path'] ) . $marker . '.vtt';
$ids = array();
$revoked = '';
add_filter( 'pre_option_pousta_video_revoked', static function () use ( &$revoked ) { return $revoked; } );
add_filter( 'pre_update_option_pousta_video_revoked', static function ( $value, $old ) use ( &$revoked ) { $revoked = $value; return $old; }, 10, 2 );
try {
	file_put_contents( $video_file, "\0\0\0\x18ftypmp42" );
	file_put_contents( $caption_file, "WEBVTT\n\n00:00:00.000 --> 00:00:01.000\nSynthetic test\n" );
	foreach ( array( array( $video_file, 'video/mp4' ), array( $caption_file, 'text/vtt' ) ) as $entry ) {
		$id = wp_insert_attachment( array( 'post_title' => $marker, 'post_mime_type' => $entry[1], 'post_status' => 'inherit' ), $entry[0] );
		if ( is_wp_error( $id ) || ! $id ) { throw new RuntimeException( 'Fixture creation failed.' ); }
		$ids[] = $id;
	}
	$media = array( 'video' => $ids[0], 'caption_id' => (string) $ids[1], 'video_verified' => false );
	$schema = pousta_settings_schema();
	$clean = pousta_sanitize_fields( $schema['media']['fields'], $media );
	if ( $clean['caption_id'] !== $ids[1] || $clean['video'] !== $ids[0] ) { throw new RuntimeException( 'Valid native media selection rejected.' ); }
	$invalid = pousta_sanitize_fields( $schema['media']['fields'], array( 'video' => (string) $ids[1], 'caption_id' => (string) $ids[0] ) );
	if ( $invalid['caption_id'] || $invalid['video'] ) { throw new RuntimeException( 'Invalid media type accepted.' ); }
	$home = array( 'video_text' => 'Synthetic test alternative.' );
	add_filter( 'pre_option_pousta_media', static function () use ( &$media ) { return $media; } );
	add_filter( 'pre_option_pousta_homepage', static function () use ( &$home ) { return $home; } );
	ob_start(); pousta_accessible_video(); $hidden = ob_get_clean();
	if ( false !== strpos( $hidden, '<video' ) ) { throw new RuntimeException( 'Unverified video visible.' ); }
	$media['video_verified'] = true;
	$media['_video_attestation'] = pousta_video_attestation( $ids[0], $ids[1], $home['video_text'] );
	ob_start(); pousta_accessible_video(); $visible = ob_get_clean();
	if ( false === strpos( $visible, '<video controls' ) || false === strpos( $visible, 'kind="captions"' ) || false === strpos( $visible, 'Synthetic test alternative.' ) ) { throw new RuntimeException( 'Verified fixture not rendered.' ); }
	file_put_contents( $caption_file, "WEBVTT\n\n00:00:00.000 --> 00:00:01.000\nChanged caption\n" );
	ob_start(); pousta_accessible_video(); $altered = ob_get_clean();
	if ( false !== strpos( $altered, '<video' ) ) { throw new RuntimeException( 'Changed caption retained verification.' ); }
	file_put_contents( $caption_file, "WEBVTT\n\n00:00:00.000 --> 00:00:01.000\nSynthetic test\n" );
	$home['video_text'] = 'Changed alternative';
	ob_start(); pousta_accessible_video(); $changed = ob_get_clean();
	if ( false !== strpos( $changed, '<video' ) ) { throw new RuntimeException( 'Changed content retained verification.' ); }
	$home['video_text'] = 'Synthetic test alternative.';
	ob_start(); pousta_accessible_video(); $reverted = ob_get_clean();
	if ( false !== strpos( $reverted, '<video' ) ) { throw new RuntimeException( 'Observed changed media silently regained approval.' ); }
	wp_delete_attachment( $ids[1], true );
	ob_start(); pousta_accessible_video(); $deleted = ob_get_clean();
	if ( false !== strpos( $deleted, '<video' ) ) { throw new RuntimeException( 'Deleted caption remained visible.' ); }
	echo "Video gate: unverified hidden, verified local fixture rendered, changed text hidden.\n";
} finally {
	foreach ( $ids as $id ) { if ( get_post_field( 'post_title', $id ) === $marker ) { wp_delete_attachment( $id, true ); } }
	foreach ( array( $video_file, $caption_file ) as $file ) { if ( is_file( $file ) ) { unlink( $file ); } }
}

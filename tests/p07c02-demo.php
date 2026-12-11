<?php
/** Explicitly enrich only unchanged local demo settings with existing licensed media. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) || 'local-development' !== getenv( 'POUSTA_DEMO_ALLOW' ) ) { throw new Exception( 'Authorized local WP-CLI only.' ); }
$registry = get_option( '_pousta_demo_settings', array() );
$old = get_option( 'pousta_homepage', null );
$name = 'pousta_homepage';
$changed = false;
if ( is_array( $old ) && ! empty( $registry[$name] ) && hash_equals( $registry[$name], hash( 'sha256', maybe_serialize( $old ) ) ) ) {
	foreach ( array( 'story_image' => 'media-p07c01-6', 'institute_image' => 'media-p07c01-4' ) as $field => $key ) {
		if ( ! empty( $old[$field] ) ) { continue; }
		$ids = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => 2, 'fields' => 'ids', 'meta_key' => '_pousta_demo_key', 'meta_value' => $key ) );
		if ( count( $ids ) === 1 && wp_attachment_is_image( $ids[0] ) ) { $old[$field] = (int) $ids[0]; $changed = true; }
	}
	if ( $changed ) { update_option( $name, $old, false ); $registry[$name] = hash( 'sha256', maybe_serialize( get_option( $name ) ) ); update_option( '_pousta_demo_settings', $registry, false ); }
}
echo wp_json_encode( array( 'changed' => $changed ) ) . PHP_EOL;

<?php
/** Explicit guarded P05 demo-photo enrichment; local media remains private. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) || 'local-development' !== getenv( 'POUSTA_DEMO_ALLOW' ) ) { throw new Exception( 'Authorized local WP-CLI only.' ); }
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
function pousta_p05_id( $key, $type = 'attachment' ) {
	$ids = get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'numberposts' => 2, 'fields' => 'ids', 'meta_key' => '_pousta_demo_key', 'meta_value' => $key ) );
	if ( count( $ids ) > 1 ) { throw new Exception( 'Duplicate demo key: ' . $key ); }
	return $ids ? (int) $ids[0] : 0;
}
function pousta_p05_import( $key, $file, $source ) {
	$id = pousta_p05_id( $key );
	if ( $id ) { return $id; }
	$path = get_template_directory() . '/.private/demo-media/' . $file;
	if ( ! is_file( $path ) ) { throw new Exception( 'Missing local licensed photo: ' . $file ); }
	$tmp = wp_tempnam( $path );
	if ( ! $tmp || ! copy( $path, $tmp ) ) { throw new Exception( 'Media copy failed.' ); }
	$id = media_handle_sideload( array( 'name' => $file, 'tmp_name' => $tmp ), 0, 'تصویر مفهومی نمایشی' );
	if ( is_wp_error( $id ) ) { @unlink( $tmp ); throw new Exception( $id->get_error_message() ); }
	$credit = 'Shixart1985; CC BY 2.0; ' . $source;
	wp_update_post( array( 'ID' => $id, 'post_content' => $credit, 'post_excerpt' => $credit ) );
	update_post_meta( $id, '_pousta_demo_key', $key );
	update_post_meta( $id, '_wp_attachment_image_alt', 'تصویر مفهومی نمایشی مراقبت پوست، نه بسته‌بندی محصول' );
	return (int) $id;
}
$groups = array(
	array( 'numbers' => array( 10, 11, 12 ), 'old' => 'media-cream', 'key' => 'media-p05-open', 'file' => 'p05-open.jpg', 'source' => 'https://commons.wikimedia.org/wiki/File:People_open_a_jar_of_cream_and_apply_skincare_indoors_during_the_day.jpg' ),
	array( 'numbers' => array( 16, 17, 18 ), 'old' => 'media-serum', 'key' => 'media-p05-apply', 'file' => 'p05-apply.jpg', 'source' => 'https://commons.wikimedia.org/wiki/File:Person_applies_cream_for_skin_from_a_jar_closeup.jpg' ),
	array( 'numbers' => array( 1, 2, 3 ), 'old' => 'media-serum', 'key' => 'media-p05-bag', 'file' => 'p05-bag.jpg', 'source' => 'https://commons.wikimedia.org/wiki/File:Clear_cosmetic_bag_organized_with_various_beauty_products_and_tools_on_a_soft_pink_background.jpg' ),
	array( 'numbers' => array( 7, 8, 9 ), 'old' => 'media-serum', 'key' => 'media-p05-set', 'file' => 'p05-set.jpg', 'source' => 'https://commons.wikimedia.org/wiki/File:Skin_care_products_displayed_on_a_light_pink_background_with_a_spoonful_of_powder_near_jars.jpg' ),
);
$changed = array();
foreach ( $groups as $group ) {
	$old = pousta_p05_id( $group['old'] );
	if ( ! $old ) { throw new Exception( 'Expected previous demo photo missing.' ); }
	$new = pousta_p05_import( $group['key'], $group['file'], $group['source'] );
	foreach ( $group['numbers'] as $number ) {
		$id = pousta_p05_id( 'product-' . $number, 'product' );
		$product = $id ? wc_get_product( $id ) : false;
		if ( ! $product || $old !== (int) $product->get_image_id() ) { continue; }
		$product->set_image_id( $new ); $product->save(); $changed[] = $id;
	}
}
echo wp_json_encode( array( 'updated' => $changed ), JSON_UNESCAPED_UNICODE ) . PHP_EOL;

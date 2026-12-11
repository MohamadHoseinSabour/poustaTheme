<?php
/** Explicit local-only P04 demo-media enrichment; never include in a release. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) || 'local-development' !== getenv( 'POUSTA_DEMO_ALLOW' ) ) { throw new Exception( 'Authorized local WP-CLI only.' ); }
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

function pousta_p04_demo_id( $key ) {
	$posts = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_pousta_demo_key', 'meta_value' => $key ) );
	return $posts ? (int) $posts[0] : 0;
}
function pousta_p04_demo_import( $key, $file, $source ) {
	$id = pousta_p04_demo_id( $key );
	if ( $id ) { return $id; }
	$path = get_template_directory() . '/.private/demo-media/' . $file;
	if ( ! is_file( $path ) ) { throw new Exception( 'Missing licensed local media: ' . $file ); }
	$tmp = wp_tempnam( $path );
	if ( ! $tmp || ! copy( $path, $tmp ) ) { throw new Exception( 'Temporary media copy failed.' ); }
	$id = media_handle_sideload( array( 'name' => $file, 'tmp_name' => $tmp ), 0, 'تصویر مفهومی نمایشی' );
	if ( is_wp_error( $id ) ) { @unlink( $tmp ); throw new Exception( $id->get_error_message() ); }
	$credit = 'Shixart1985; CC BY 2.0; ' . $source;
	wp_update_post( array( 'ID' => $id, 'post_content' => $credit, 'post_excerpt' => $credit ) );
	update_post_meta( $id, '_pousta_demo_key', $key );
	update_post_meta( $id, '_wp_attachment_image_alt', 'تصویر مفهومی نمایشی مراقبت پوست' );
	return (int) $id;
}
$images = array(
	'masks' => pousta_p04_demo_import( 'media-p04-mask', 'p04-mask.jpg', 'https://commons.wikimedia.org/wiki/File:Cucumber_slices_placed_beside_a_green_facial_mask_and_a_skincare_applicator_on_a_light_pink_background.jpg' ),
	'lip-body' => pousta_p04_demo_import( 'media-p04-care', 'p04-care.jpg', 'https://commons.wikimedia.org/wiki/File:Person_holding_an_open_jar_of_natural_skincare_product_in_a_cozy_setting_during_daylight.jpg' ),
);
$old = array( 'masks' => pousta_p04_demo_id( 'media-cream' ), 'lip-body' => pousta_p04_demo_id( 'media-serum' ) );
$changed = array();
foreach ( $images as $slug => $image ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	if ( ! $term || ! $old[ $slug ] ) { throw new Exception( 'Expected existing demo term or media is missing.' ); }
	$products = wc_get_products( array( 'limit' => 50, 'status' => 'publish', 'category' => array( $slug ) ) );
	foreach ( $products as $product ) {
		if ( ! get_post_meta( $product->get_id(), '_pousta_demo_key', true ) || (int) $product->get_image_id() !== $old[ $slug ] ) { continue; }
		$product->set_image_id( $image ); $product->save(); $changed[] = $product->get_id();
	}
}
$names = array(
	'product-19' => array( 'نمونه نمایشی — ماسک صورت 1', 'نمونه نمایشی — ماسک کرمی', 'نمونهٔ ماسک کرمی؛ تصویر مفهومی و قیمت آزمایشی است.' ),
	'product-20' => array( 'نمونه نمایشی — ماسک صورت 2', 'نمونه نمایشی — ماسک ژلی', 'نمونهٔ ماسک ژلی برای بررسی چیدمان فروشگاه است.' ),
	'product-21' => array( 'نمونه نمایشی — ماسک صورت 3', 'نمونه نمایشی — ماسک ورقه‌ای', 'نمونهٔ ماسک ورقه‌ای؛ مشخصات نهایی ارائه نشده است.' ),
	'product-22' => array( 'نمونه نمایشی — مراقبت لب و بدن 1', 'نمونه نمایشی — کرم بدن', 'نمونهٔ کرم بدن؛ تصویر نشان‌دهندهٔ بسته‌بندی واقعی نیست.' ),
	'product-23' => array( 'نمونه نمایشی — مراقبت لب و بدن 2', 'نمونه نمایشی — بالم لب', 'نمونهٔ بالم لب برای نمایش وضعیت ناموجود است.' ),
	'product-24' => array( 'نمونه نمایشی — مراقبت لب و بدن 3', 'نمونه نمایشی — کرم دست', 'نمونهٔ کرم دست؛ موجودی و قیمت آزمایشی هستند.' ),
);
$renamed = array();
foreach ( $names as $key => $labels ) {
	$ids = get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_pousta_demo_key', 'meta_value' => $key ) );
	if ( ! $ids ) { continue; }
	$product = wc_get_product( $ids[0] );
	if ( ! $product || $product->get_name() !== $labels[0] || 'نمونه توسعه؛ قابل سفارش واقعی نیست.' !== $product->get_short_description() ) { continue; }
	$product->set_name( $labels[1] ); $product->set_short_description( $labels[2] ); $product->save(); $renamed[] = $product->get_id();
}
echo wp_json_encode( array( 'media' => $images, 'updated_demo_products' => $changed, 'renamed_demo_products' => $renamed ), JSON_UNESCAPED_UNICODE ) . PHP_EOL;

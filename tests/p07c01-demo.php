<?php
/** Explicit, repeatable local P07 correction demo. Never loaded by the theme. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) || 'local-development' !== getenv( 'POUSTA_DEMO_ALLOW' ) ) { throw new Exception( 'Authorized local WP-CLI only.' ); }
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
function p07c_find( $key, $type ) {
	$ids = get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'numberposts' => 2, 'fields' => 'ids', 'meta_key' => '_pousta_demo_key', 'meta_value' => $key ) );
	if ( count( $ids ) > 1 ) { throw new Exception( 'Duplicate demo key: ' . $key ); }
	return $ids ? (int) $ids[0] : 0;
}
$manifest = json_decode( file_get_contents( __DIR__ . '/p07c01-media.json' ), true );
$images = array(); $created = array();
foreach ( $manifest as $index => $item ) {
	$key = 'media-p07c01-' . ( $index + 1 );
	$id = p07c_find( $key, 'attachment' );
	if ( ! $id ) {
		$path = get_template_directory() . '/.private/demo-media/' . basename( $item['file'] );
		if ( ! is_file( $path ) ) { throw new Exception( 'Missing licensed local file: ' . $path ); }
		$tmp = wp_tempnam( $path );
		if ( ! $tmp || ! copy( $path, $tmp ) ) { throw new Exception( 'Cannot prepare image.' ); }
		$id = media_handle_sideload( array( 'name' => basename( $path ), 'tmp_name' => $tmp ), 0, 'تصویر مفهومی نمایشی مراقبت پوست' );
		if ( is_wp_error( $id ) ) { @unlink( $tmp ); throw new Exception( $id->get_error_message() ); }
		$credit = $item['author'] . '; ' . $item['license'] . '; ' . $item['source'];
		update_post_meta( $id, '_pousta_demo_key', $key );
		update_post_meta( $id, '_wp_attachment_image_alt', 'تصویر مفهومی نمایشی مراقبت پوست' );
		wp_update_post( array( 'ID' => $id, 'post_content' => $credit, 'post_excerpt' => $credit ) );
		$created[] = $key;
	}
	$images[] = (int) $id;
}
$registry = get_option( '_pousta_demo_settings', array() ); $changed = array();
function p07c_owned( $group, $edit, &$registry, &$changed ) {
	$name = 'pousta_' . $group; $old = get_option( $name, null );
	if ( ! is_array( $old ) || empty( $registry[$name] ) || ! hash_equals( $registry[$name], hash( 'sha256', maybe_serialize( $old ) ) ) ) { return; }
	$new = $edit( $old );
	if ( $new !== $old ) { update_option( $name, $new, false ); $registry[$name] = hash( 'sha256', maybe_serialize( get_option( $name ) ) ); update_option( '_pousta_demo_settings', $registry, false ); $changed[] = $group; }
}
if ( null === get_option( 'pousta_homepage', null ) ) {
	$home = array( 'benefits' => array( array( 'text' => 'مرور دسته‌های محصولات' ), array( 'text' => 'بررسی مشخصات کالا' ), array( 'text' => 'سبد خرید ووکامرس' ), array( 'text' => 'مطالب آموزشی مراقبت' ) ), 'shopping' => 'نمونه نمایشی: مشخصات و قیمت کالا را بررسی کنید و محصول را به سبد بیفزایید. شرایط پرداخت و ارسال واقعی هنوز از سوی فروشگاه اعلام نشده است.', 'consultation' => 'این بخش نمونه معرفی مشاوره است؛ امکان ثبت درخواست در نسخه فعلی فعال نیست.', 'support' => 'نمونه نمایشی: وضعیت سفارش‌ها از حساب کاربری قابل مشاهده است. اطلاعات تماس واقعی هنوز اعلام نشده است.', 'video_text' => '' );
	if ( add_option( 'pousta_homepage', $home, '', false ) ) { $registry['pousta_homepage'] = hash( 'sha256', maybe_serialize( get_option( 'pousta_homepage' ) ) ); update_option( '_pousta_demo_settings', $registry, false ); $changed[] = 'homepage'; }
}
p07c_owned( 'sections', function ( $v ) { foreach ( array( 'trust-bar', 'consultation-hub', 'institute', 'bundles', 'customer-gallery', 'shopping-delivery', 'support-tracking' ) as $key ) { if ( ! isset( $v[$key] ) || false === $v[$key] ) { $v[$key] = true; } } return $v; }, $registry, $changed );
p07c_owned( 'homepage', function ( $v ) { if ( isset( $v['benefits'][2]['text'] ) && 'سبد خرید ووکامرس' === $v['benefits'][2]['text'] ) { $v['benefits'][2]['text'] = 'افزودن کالا به سبد خرید'; } return $v; }, $registry, $changed );
p07c_owned( 'contact', function ( $v ) { if ( empty( $v['institute'] ) ) { $v['institute'] = 'معرفی نمایشی مجموعه: این متن صرفاً برای نمایش جایگاه معرفی مؤسسه است و درباره مجوز، خدمات یا اشخاص واقعی ادعایی ندارد.'; } return $v; }, $registry, $changed );
p07c_owned( 'media', function ( $v ) use ( $images ) { if ( empty( $v['gallery'] ) ) { $v['gallery'] = array(); foreach ( array_slice( $images, 3, 4 ) as $id ) { $v['gallery'][] = array( 'image' => $id, 'alt' => 'عکس مفهومی مراقبت پوست', 'caption' => 'تصویر مفهومی نمونه' ); } } return $v; }, $registry, $changed );
p07c_owned( 'hero', function ( $v ) use ( $images ) { if ( empty( get_option( '_pousta_demo_p07c01' ) ) && count( $v['slides'] ) === 3 ) { foreach ( $v['slides'] as $i => &$slide ) { $slide['desktop'] = $images[$i]; $slide['mobile'] = $images[$i]; } } return $v; }, $registry, $changed );
p07c_owned( 'promotion', function ( $v ) use ( $images ) { if ( empty( get_option( '_pousta_demo_p07c01' ) ) && count( $v['slots'] ) === 4 ) { foreach ( $v['slots'] as $i => &$slot ) { $slot['image'] = $images[$i + 3]; } } return $v; }, $registry, $changed );
$bundle = p07c_find( 'p07c01-bundle', 'product' );
if ( ! $bundle ) {
	$term = get_term_by( 'slug', 'bundles', 'product_cat' );
	if ( ! $term ) { $term = wp_insert_term( 'مجموعه‌های نمایشی', 'product_cat', array( 'slug' => 'bundles' ) ); if ( is_wp_error( $term ) ) { throw new Exception( $term->get_error_message() ); } add_term_meta( $term['term_id'], '_pousta_demo', '1', true ); $term = get_term( $term['term_id'], 'product_cat' ); }
	$product = new WC_Product_Simple(); $product->set_name( 'مجموعه نمایشی مراقبت روزانه' ); $product->set_status( 'publish' ); $product->set_regular_price( '720000' ); $product->set_manage_stock( true ); $product->set_stock_quantity( 8 ); $product->set_description( 'مجموعه نمونه برای آزمایش فروشگاه؛ موجودی، تصویر و قیمت نمایشی است.' ); $product->set_image_id( $images[0] ); $product->set_category_ids( array( $term->term_id ) ); $bundle = $product->save(); update_post_meta( $bundle, '_pousta_demo_key', 'p07c01-bundle' ); $created[] = 'p07c01-bundle';
}
// Only replace known P07 demo thumbnails, never an administrator's replacement.
$old = array( p07c_find( 'media-p05-open', 'attachment' ), p07c_find( 'media-p05-set', 'attachment' ), p07c_find( 'media-p05-bag', 'attachment' ), p07c_find( 'media-p04-mask', 'attachment' ) );
foreach ( array( 0, 1, 2, 3, 0, 1 ) as $i => $previous ) {
	$id = p07c_find( 'article-' . ( $i + 1 ), 'post' );
	if ( $id && ! get_post_meta( $id, '_pousta_demo_p07c01_image', true ) && (int) get_post_thumbnail_id( $id ) === $old[$previous] ) {
		set_post_thumbnail( $id, $images[( $i + 2 ) % count( $images )] ); update_post_meta( $id, '_pousta_demo_p07c01_image', 1 ); $changed[] = 'article-' . ( $i + 1 );
	}
}
foreach ( array( 2 => 'media-p05-bag', 3 => 'media-p05-bag', 8 => 'media-p05-set', 9 => 'media-p05-set', 11 => 'media-p05-open', 12 => 'media-p05-open', 17 => 'media-p05-apply', 18 => 'media-p05-apply' ) as $number => $previous_key ) {
	$id = p07c_find( 'product-' . $number, 'product' ); $previous = p07c_find( $previous_key, 'attachment' ); $product = $id ? wc_get_product( $id ) : false;
	if ( $product && $previous && ! get_post_meta( $id, '_pousta_demo_p07c01_image', true ) && (int) $product->get_image_id() === $previous ) {
		$product->set_image_id( $images[$number % count( $images )] ); $product->save(); update_post_meta( $id, '_pousta_demo_p07c01_image', 1 ); $changed[] = 'product-' . $number;
	}
}
update_option( '_pousta_demo_p07c01', 1, false );
echo wp_json_encode( array( 'created' => $created, 'changed' => $changed, 'bundle' => $bundle ), JSON_UNESCAPED_UNICODE ) . PHP_EOL;

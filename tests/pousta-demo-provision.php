<?php
/** Explicit local-only WP-CLI demo provisioning. Never include in a runtime release. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) || 'local-development' !== getenv( 'POUSTA_DEMO_ALLOW' ) ) {
	throw new Exception( 'This workflow is restricted to the explicitly authorized local site.' );
}
if ( ! function_exists( 'wc_get_product' ) || ! function_exists( 'pousta_settings_schema' ) ) {
	throw new Exception( 'Activate WooCommerce and Pousta before provisioning.' );
}
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

/** Find only records previously tagged by this workflow. */
function pousta_demo_find( $key, $type ) {
	$items = get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_pousta_demo_key', 'meta_value' => $key ) );
	return $items ? (int) $items[0] : 0;
}
/** Create or reuse an explicitly tagged term without overwriting other terms. */
function pousta_demo_term( $name, $slug, $taxonomy ) {
	$term = get_term_by( 'slug', $slug, $taxonomy );
	if ( $term ) { return (int) $term->term_id; }
	$result = wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
	if ( is_wp_error( $result ) ) { throw new Exception( $result->get_error_message() ); }
	add_term_meta( $result['term_id'], '_pousta_demo', '1', true );
	return (int) $result['term_id'];
}
/** Import an identified, licensed local media file once. */
function pousta_demo_media( $key, $file, $title, $credit ) {
	$id = pousta_demo_find( 'media-' . $key, 'attachment' );
	if ( $id ) { return $id; }
	$path = get_template_directory() . '/.private/demo-media/' . $file;
	if ( ! is_file( $path ) ) { throw new Exception( 'Missing authorized local media: ' . $file ); }
	$tmp = wp_tempnam( $path );
	if ( ! $tmp || ! copy( $path, $tmp ) ) { throw new Exception( 'Cannot copy local media.' ); }
	$id = media_handle_sideload( array( 'name' => $file, 'tmp_name' => $tmp ), 0, $title );
	if ( is_wp_error( $id ) ) { @unlink( $tmp ); throw new Exception( $id->get_error_message() ); }
	update_post_meta( $id, '_pousta_demo_key', 'media-' . $key );
	wp_update_post( array( 'ID' => $id, 'post_content' => $credit, 'post_excerpt' => $credit ) );
	update_post_meta( $id, '_wp_attachment_image_alt', 'تصویر نمایشی مراقبت پوست' );
	return (int) $id;
}

$media = array(
	'cream' => pousta_demo_media( 'cream', 'cream.jpg', 'نمونه: تصویر مفهومی کرم', 'stux; CC0; https://commons.wikimedia.org/wiki/File:Cream_in_round_container.jpg' ),
	'serum' => pousta_demo_media( 'serum', 'serum.jpg', 'نمونه: مراقبت با سرم', 'Shixart1985; CC BY 2.0; https://commons.wikimedia.org/wiki/File:Woman_applying_serum_on_her_face_closeup.jpg' ),
	'lifestyle' => pousta_demo_media( 'lifestyle', 'lifestyle.jpg', 'نمونه: مراقبت روزانه', 'Shixart1985; CC BY 2.0; https://commons.wikimedia.org/wiki/File:Woman_applying_cream_on_her_arm_in_a_bathroom.jpg' ),
	'sun' => pousta_demo_media( 'sun', 'sun.webm', 'نمونه آموزشی: نمایش تصویری ضدآفتاب', 'Ewoud fotografie; CC BY 3.0; https://commons.wikimedia.org/wiki/File:(Full-spectrum-_Ultraviolet)_-_Applying_sunscreen_-_Kolari_Vision_UV_bandpass.webm' ),
	'sunburn' => pousta_demo_media( 'sunburn', 'sunburn.webm', 'نمونه آموزشی: آفتاب‌سوختگی، زبان انگلیسی', 'Ilya at Simpleshow Foundation; CC BY-SA 3.0; https://commons.wikimedia.org/wiki/File:Simpleshow-foundation_Why_does_sunburn_hurt_.webm' ),
);

$brands = array();
foreach ( array( 'سپید', 'ماه', 'برگ', 'باران', 'روشن', 'نرم' ) as $i => $name ) {
	$brands[] = pousta_demo_term( 'برند نمایشی ' . $name, 'pousta-demo-brand-' . ( $i + 1 ), 'product_brand' );
}
$sizes = array( pousta_demo_term( '۵۰ میلی‌لیتر (نمونه)', 'pousta-demo-50ml', 'pa_size' ), pousta_demo_term( '۱۰۰ میلی‌لیتر (نمونه)', 'pousta-demo-100ml', 'pa_size' ) );
$categories = array( 'sunscreen' => 'ضدآفتاب', 'cleansers' => 'شوینده صورت', 'serums' => 'سرم مراقبتی', 'moisturizers' => 'مرطوب‌کننده', 'toners' => 'تونر', 'eye-care' => 'مراقبت دور چشم', 'masks' => 'ماسک صورت', 'lip-body' => 'مراقبت لب و بدن' );
$products = array();
$n = 0;
foreach ( $categories as $slug => $label ) {
	$category = get_term_by( 'slug', $slug, 'product_cat' );
	if ( ! $category ) { throw new Exception( 'Missing approved category: ' . $slug ); }
	for ( $i = 1; $i <= 3; $i++ ) {
		$n++;
		$key = 'product-' . $n;
		$id = pousta_demo_find( $key, 'product' );
		if ( ! $id ) {
			$product = $n <= 4 ? new WC_Product_Variable() : new WC_Product_Simple();
			$product->set_name( 'نمونه نمایشی — ' . $label . ' ' . $i );
			$product->set_status( 'publish' );
			$product->set_description( 'این محصول و قیمت آن صرفاً داده نمایشی برای توسعه است. تصویر، مفهومی است و بسته‌بندی واقعی کالا را نشان نمی‌دهد.' );
			$product->set_short_description( 'نمونه توسعه؛ قابل سفارش واقعی نیست.' );
			$product->set_category_ids( array( $category->term_id ) );
			$product->set_image_id( 'moisturizers' === $slug || 'masks' === $slug ? $media['cream'] : $media['serum'] );
			if ( $n <= 4 ) {
				$a = new WC_Product_Attribute(); $a->set_id( wc_attribute_taxonomy_id_by_name( 'pa_size' ) ); $a->set_name( 'pa_size' ); $a->set_options( $sizes ); $a->set_visible( true ); $a->set_variation( true ); $product->set_attributes( array( $a ) );
			} else {
				$price = 280000 + ( $n * 15000 ); $product->set_regular_price( (string) $price );
				if ( $n <= 10 ) { $product->set_sale_price( (string) ( $price - 40000 ) ); }
				$product->set_manage_stock( true ); $product->set_stock_quantity( $n >= 23 ? 0 : 8 + $n );
			}
			$id = $product->save(); update_post_meta( $id, '_pousta_demo_key', $key ); wp_set_object_terms( $id, array( $brands[ ( $n - 1 ) % count( $brands ) ] ), 'product_brand' );
			if ( $n <= 4 ) {
				foreach ( $sizes as $j => $size ) {
					$variation = new WC_Product_Variation(); $variation->set_parent_id( $id ); $variation->set_attributes( array( 'pa_size' => get_term( $size )->slug ) ); $variation->set_regular_price( (string) ( 390000 + $n * 20000 + $j * 100000 ) ); $variation->set_manage_stock( true ); $variation->set_stock_quantity( 10 ); $child = $variation->save(); update_post_meta( $child, '_pousta_demo_key', 'variation-' . $n . '-' . $j );
				}
				WC_Product_Variable::sync( $id );
			}
		}
		$products[] = $id;
	}
}

$topics = array( 'رعایت ساده بهداشت پوست', 'آشنایی با انتخاب شوینده', 'مرطوب‌کننده در برنامه روزانه', 'معرفی مفهومی ضدآفتاب', 'خواندن برچسب محصول', 'آشنایی با روتین ساده' );
$article_terms = array();
foreach ( array( 'مبانی مراقبت', 'شناخت محصول', 'مراقبت روزانه', 'آموزش آفتاب' ) as $i => $label ) { $article_terms[] = pousta_demo_term( 'نمونه: ' . $label, 'pousta-demo-topic-' . ( $i + 1 ), 'category' ); }
foreach ( $topics as $i => $title ) {
	$key = 'article-' . ( $i + 1 );
	if ( pousta_demo_find( $key, 'post' ) ) { continue; }
	$body = '<p>این مطلب محتوای نمایشی برای بررسی قالب است و جایگزین راهنمایی تخصصی نیست.</p><p>محصول را مطابق برچسب آن انتخاب کنید و در صورت بروز ناراحتی، استفاده را متوقف کنید.</p>';
	if ( 3 === $i || 5 === $i ) {
		$video = 3 === $i ? $media['sun'] : $media['sunburn'];
		$credit = 3 === $i ? 'Ewoud fotografie؛ <a href="https://commons.wikimedia.org/wiki/File:(Full-spectrum-_Ultraviolet)_-_Applying_sunscreen_-_Kolari_Vision_UV_bandpass.webm">منبع</a>؛ <a href="https://creativecommons.org/licenses/by/3.0/">CC BY 3.0</a>' : 'Ilya at Simpleshow Foundation؛ <a href="https://commons.wikimedia.org/wiki/File:Simpleshow-foundation_Why_does_sunburn_hurt_.webm">منبع</a>؛ <a href="https://creativecommons.org/licenses/by-sa/3.0/">CC BY-SA 3.0</a>';
		$body .= '<p>ویدیوی نمونه با مجوز ثبت‌شده در کتابخانه رسانه؛ ممکن است به زبان انگلیسی باشد.</p><video controls preload="none" src="' . esc_url( wp_get_attachment_url( $video ) ) . '"></video><p>اعتبار ویدیو: ' . $credit . '؛ بدون تغییر.</p>';
	}
	$id = wp_insert_post( array( 'post_title' => 'نمونه آموزشی — ' . $title, 'post_status' => 'publish', 'post_type' => 'post', 'post_content' => $body, 'post_category' => array( $article_terms[ $i % 4 ] ) ), true );
	if ( is_wp_error( $id ) ) { throw new Exception( $id->get_error_message() ); }
	update_post_meta( $id, '_pousta_demo_key', $key ); set_post_thumbnail( $id, $media['lifestyle'] );
}

$shop_url = wc_get_page_permalink( 'shop' );
$slides = array(); foreach ( array( 'مراقبت روزانه', 'شناخت نیاز پوست', 'انتخاب آگاهانه' ) as $label ) { $slides[] = array( 'enabled' => true, 'desktop' => $media['serum'], 'mobile' => $media['serum'], 'alt' => 'تصویر مفهومی نمایشی', 'heading' => 'نمونه: ' . $label, 'body' => 'محتوای نمایشی برای بررسی قالب', 'cta' => 'دیدن محصولات', 'url' => $shop_url ); }
$banners = array(); foreach ( array( 'شوینده', 'آبرسان', 'مراقبت روزانه', 'سرم' ) as $label ) { $banners[] = array( 'enabled' => true, 'image' => $media['cream'], 'alt' => 'تصویر مفهومی نمایشی', 'text' => 'نمونه: ' . $label, 'cta' => 'مشاهده', 'url' => $shop_url ); }
$faq = array(); foreach ( array( 'چگونه محصول را انتخاب کنم؟', 'از کجا مشخصات را ببینم؟', 'تصاویر چه کاربردی دارند؟', 'آیا قیمت‌ها واقعی هستند؟', 'آیا نمونه‌ها قابل سفارش‌اند؟', 'چگونه نیاز پوست را بررسی کنم؟', 'ویدیوها چه هستند؟', 'این فروشگاه در چه وضعیتی است؟' ) as $q ) { $faq[] = array( 'question' => $q, 'answer' => 'این پاسخ نمایشی است و پیش از بهره‌برداری با اطلاعات تأییدشده جایگزین می‌شود.' ); }
$team = array(); foreach ( array( 'همکار نمونه یک', 'همکار نمونه دو', 'همکار نمونه سه' ) as $name ) { $team[] = array( 'name' => $name, 'role' => 'نقش نمایشی', 'bio' => 'پروفایل نمونه برای بررسی قالب؛ معرف شخص یا صلاحیت واقعی نیست.', 'photo' => 0 ); }
$settings = array( 'hero' => array( 'slides' => $slides ), 'promotion' => array( 'slots' => $banners ), 'merchandising' => array( 'featured' => array_slice( $products, 0, 8 ), 'expert' => array_slice( $products, 8, 4 ), 'featured_brand' => $brands[0] ), 'media' => array( 'video' => $media['sun'], 'poster' => $media['lifestyle'] ), 'contact' => array( 'team' => $team, 'about' => 'متن نمایشی درباره پوستا؛ پیش از انتشار با اطلاعات واقعی جایگزین شود.' ), 'faq' => array( 'items' => $faq ) );
$registry = get_option( '_pousta_demo_settings', array() );
foreach ( $settings as $group => $value ) {
	$name = 'pousta_' . $group;
	if ( false !== get_option( $name, false ) ) { continue; }
	$schema = pousta_settings_schema(); $clean = pousta_sanitize_fields( $schema[ $group ]['fields'], $value );
	if ( add_option( $name, $clean, '', false ) ) { $registry[ $name ] = hash( 'sha256', maybe_serialize( get_option( $name ) ) ); update_option( '_pousta_demo_settings', $registry, false ); }
}
echo wp_json_encode( array( 'products' => $products, 'brands' => $brands, 'media' => $media, 'settings_owned' => array_keys( $registry ) ), JSON_UNESCAPED_UNICODE ) . PHP_EOL;

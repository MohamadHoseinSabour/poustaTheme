<?php
/** Pousta content schema and Settings API persistence.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

// Increment only with a reviewed, non-destructive migration for saved groups.
const POUSTA_SETTINGS_SCHEMA_VERSION = 1;

/** One source of truth for labels, field types and limits. */
function pousta_settings_schema() {
	$text     = static function ( $label, $max = 120 ) {
		return array(
			'label' => $label,
			'type'  => 'text',
			'max'   => $max,
		);
	};
	$area     = static function ( $label, $max = 500 ) {
		return array(
			'label' => $label,
			'type'  => 'textarea',
			'max'   => $max,
		);
	};
	$url      = static function ( $label ) {
		return array(
			'label' => $label,
			'type'  => 'url',
		);
	};
	$image    = static function ( $label ) {
		return array(
			'label' => $label,
			'type'  => 'image',
		);
	};
	$toggle   = static function ( $label ) {
		return array(
			'label' => $label,
			'type'  => 'bool',
		);
	};
	$products = static function ( $label ) {
		return array(
			'label' => $label,
			'type'  => 'products',
			'max'   => 24,
		);
	};
	$repeat   = static function ( $label, $max, $fields ) {
		return array(
			'label'  => $label,
			'type'   => 'repeater',
			'max'    => $max,
			'fields' => $fields,
		);
	};
	$promo    = array(
		'enabled' => $toggle( 'فعال' ),
		'image'   => $image( 'تصویر' ),
		'alt'     => $text( 'متن جایگزین', 160 ),
		'text'    => $area( 'متن', 240 ),
		'cta'     => $text( 'متن دکمه', 50 ),
		'url'     => $url( 'نشانی مقصد' ),
	);
	$sections = array();
	foreach ( array(
		'trust-bar'           => 'مزیت‌های فروشگاه',
		'promotional-banners' => 'بنرهای صفحه اصلی',
		'best-sellers'        => 'محصولات منتخب',
		'trending-restocked'  => 'محصولات دیگر',
		'categories'          => 'دسته‌بندی‌ها',
		'flash-deals'         => 'پیشنهادها',
		'popular-brands'      => 'برندها',
		'new-arrivals'        => 'تازه‌رسیده‌ها',
		'shop-by-concern'     => 'خرید بر اساس نیاز پوست',
		'shop-by-skin'        => 'خرید بر اساس نوع پوست',
		'shop-by-budget'      => 'خرید بر اساس بودجه',
		'consultation-hub'    => 'معرفی مشاوره',
		'our-story'           => 'داستان پوستا',
		'meet-the-team'       => 'معرفی تیم',
		'institute'           => 'معرفی مؤسسه',
		'expert-picks'        => 'منتخب کارشناسان',
		'seasonal-collection' => 'مجموعه فصلی',
		'skin-quiz'           => 'آزمون پوست',
		'routine-builder'     => 'روتین',
		'bundles'             => 'مجموعه محصولات',
		'shop-by-ingredient'  => 'مواد مؤثر',
		'featured-brand'      => 'برند منتخب',
		'gift-collection'     => 'محصولات هدیه',
		'customer-reviews'    => 'دیدگاه خریداران',
		'before-after'        => 'تصاویر قبل و بعد',
		'customer-gallery'    => 'گالری',
		'behind-scenes'       => 'پشت صحنه',
		'authenticity'        => 'اصالت',
		'magazine'            => 'مجله',
		'education-videos'    => 'ویدیوهای آموزشی',
		'ingredient-guide'    => 'راهنمای مواد',
		'social-community'    => 'شبکه‌های اجتماعی',
		'shopping-delivery'   => 'خرید و ارسال',
		'support-tracking'    => 'پشتیبانی',
		'faq'                 => 'پرسش‌های متداول',
	) as $key => $label ) {
		$sections[ $key ] = $toggle( $label );
	}
	return array(
		'identity'      => array(
			'label'  => 'هویت پوستا',
			'fields' => array(
				'logotype' => $image( 'تصویر لوگوتایپ' ),
				'tagline'  => $text( 'شعار کوتاه' ),
			),
		),
		'announcement'  => array(
			'label'  => 'اطلاعیه',
			'fields' => array(
				'enabled' => $toggle( 'نمایش اطلاعیه' ),
				'text'    => $text( 'متن اطلاعیه', 180 ),
				'url'     => $url( 'نشانی مقصد' ),
			),
		),
		'hero'          => array(
			'label'  => 'اسلایدهای اصلی',
			'fields' => array(
				'slides' => $repeat(
					'اسلایدها',
					6,
					array(
						'enabled'       => $toggle( 'فعال' ),
						'desktop'       => $image( 'تصویر دسکتاپ' ),
						'mobile'        => $image( 'تصویر موبایل' ),
						'alt'           => $text( 'متن جایگزین', 160 ),
						'eyebrow'       => $text( 'برچسب کوتاه بالای عنوان', 80 ),
						'accent'        => $text( 'بخش تأکیدی عنوان', 80 ),
						'photo_label'   => $text( 'برچسب روی تصویر', 80 ),
						'heading'       => $text( 'عنوان' ),
						'body'          => $area( 'متن', 240 ),
						'cta'           => $text( 'متن دکمه', 50 ),
						'url'           => $url( 'نشانی مقصد' ),
						'secondary_cta' => $text( 'متن دکمه دوم', 50 ),
						'secondary_url' => $url( 'نشانی دکمه دوم' ),
					)
				),
			),
		),
		'promotion'     => array(
			'label'  => 'بنرهای تبلیغاتی',
			'fields' => array( 'slots' => $repeat( 'جایگاه بنر', 8, $promo ) ),
		),
		'merchandising' => array(
			'label'  => 'پیشنهادهای منتخب پوستا',
			'fields' => array(
				'featured'          => $products( 'محصولات منتخب پوستا' ),
				'expert'            => $products( 'منتخب کارشناسان' ),
				'seasonal_title'    => $text( 'عنوان مجموعه فصلی' ),
				'seasonal_text'     => $area( 'متن مجموعه فصلی' ),
				'seasonal_image'    => $image( 'تصویر مجموعه فصلی' ),
				'seasonal_url'      => $url( 'نشانی مجموعه فصلی' ),
				'seasonal_products' => $products( 'محصولات فصلی' ),
				'featured_brand'    => array(
					'label' => 'برند منتخب',
					'type'  => 'brand',
				),
			),
		),
		'media'         => array(
			'label'  => 'تصاویر و آموزش',
			'fields' => array(
				'before_after'   => $repeat(
					'تصاویر قبل و بعد',
					24,
					array(
						'before'  => $image( 'تصویر قبل' ),
						'after'   => $image( 'تصویر بعد' ),
						'alt'     => $text( 'متن جایگزین', 160 ),
						'caption' => $text( 'توضیح تصویر', 200 ),
					)
				),
				'gallery'        => $repeat(
					'گالری',
					24,
					array(
						'image'   => $image( 'تصویر' ),
						'alt'     => $text( 'متن جایگزین', 160 ),
						'caption' => $text( 'توضیح تصویر', 200 ),
					)
				),
				'video'          => array(
					'label' => 'ویدیوی محلی',
					'type'  => 'video',
				),
				'poster'         => $image( 'تصویر روی ویدیو' ),
				'caption_id'     => array(
					'label' => 'زیرنویس WebVTT محلی',
					'type'  => 'caption',
				),
				'video_verified' => $toggle( 'زیرنویس همگام و متن جایگزین کامل را با همین ویدیو بازبینی کرده‌ام' ),
			),
		),
		'contact'       => array(
			'label'  => 'تماس و معرفی',
			'fields' => array(
				'phone'           => $text( 'تلفن', 60 ),
				'hours'           => $text( 'ساعات پاسخگویی', 180 ),
				'address'         => $area( 'نشانی', 500 ),
				'social'          => $repeat(
					'شبکه‌های اجتماعی',
					12,
					array(
						'label' => $text( 'نام', 80 ),
						'url'   => $url( 'نشانی رسمی' ),
					)
				),
				'institute'       => $area( 'معرفی مؤسسه', 2000 ),
				'about'           => $area( 'درباره پوستا', 3000 ),
				'mission'         => $area( 'مأموریت مجموعه', 1600 ),
				'values'          => $area( 'ارزش‌های مجموعه', 1600 ),
				'quality_process' => $area( 'فرایند بررسی اصالت و کیفیت', 1600 ),
				'team'            => $repeat(
					'اعضای تیم',
					20,
					array(
						'name'  => $text( 'نام', 100 ),
						'role'  => $text( 'سمت', 100 ),
						'bio'   => $area( 'معرفی', 800 ),
						'photo' => $image( 'تصویر' ),
					)
				),
			),
		),
		'homepage'      => array(
			'label'  => 'محتوای صفحه اصلی',
			'fields' => array(
				'benefits'        => $repeat( 'چهار مزیت واقعی فروشگاه', 4, array( 'text' => $text( 'متن مزیت', 120 ) ) ),
				'shopping'        => $area( 'اطلاعات خرید و ارسال', 1200 ),
				'consultation'    => $area( 'معرفی مشاوره', 800 ),
				'support'         => $area( 'معرفی پشتیبانی', 800 ),
				'story_image'     => $image( 'تصویر مفهومی داستان پوستا' ),
				'institute_image' => $image( 'تصویر مفهومی معرفی مجموعه' ),
				'video_text'      => $area( 'متن جایگزین کامل و تأییدشده ویدیو', 3000 ),
			),
		),
		'footer'        => array(
			'label'  => 'پاورقی',
			'fields' => array(
				'copy'   => $area( 'متن پاورقی' ),
				'badges' => $repeat(
					'نشان‌ها و پیوندهای رسمی',
					12,
					array(
						'image' => $image( 'تصویر نشان' ),
						'alt'   => $text( 'متن جایگزین', 160 ),
						'url'   => $url( 'نشانی رسمی' ),
					)
				),
			),
		),
		'faq'           => array(
			'label'  => 'پرسش‌های متداول',
			'fields' => array(
				'items' => $repeat(
					'پرسش و پاسخ',
					30,
					array(
						'question' => $text( 'پرسش', 200 ),
						'answer'   => $area( 'پاسخ', 1200 ),
					)
				),
			),
		),
		'sections'      => array(
			'label'  => 'بخش‌های اختیاری',
			'fields' => $sections,
		),
		'chat'          => array(
			'label'  => 'گفتگوی بیرونی',
			'fields' => array(
				'enabled'     => $toggle( 'فعال‌سازی پس از تأیید اتصال' ),
				'integration' => array(
					'label' => 'شناسه اتصال تأییدشده',
					'type'  => 'integration',
				),
			),
		),
	);
}

/**
 * Read one saved group, retaining safe empty defaults.
 *
 * @param string $group Group key.
 * @return array Saved settings.
 */
function pousta_get_settings( $group ) {
	static $groups = array( 'identity', 'announcement', 'hero', 'promotion', 'merchandising', 'media', 'contact', 'homepage', 'footer', 'faq', 'sections', 'chat' );
	if ( ! in_array( $group, $groups, true ) ) {
		return array(); }
	$value = get_option( 'pousta_' . $group, array() );
	$value = is_array( $value ) ? $value : array();
	if ( 'sections' === $group ) {
		// Preserve the previously unconditional sections for existing installations.
		$value += array_fill_keys( array( 'trust-bar', 'promotional-banners', 'best-sellers', 'trending-restocked' ), true );
	}
	if ( 'chat' === $group ) {
		$value['enabled']     = false;
		$value['integration'] = '';
	}
	if ( 'merchandising' === $group ) {
		foreach ( array( 'featured', 'expert', 'seasonal_products' ) as $key ) {
			if ( isset( $value[ $key ] ) && is_array( $value[ $key ] ) ) {
				$value[ $key ] = array_values( array_filter( $value[ $key ], 'pousta_is_public_product' ) );
			}
		}
	}
	return $value;
}

/** Whether a selection is a publicly visible WC product.
 *
 * @param mixed $id Product ID.
 * @return bool Whether it is suitable for storefront selection.
 */
function pousta_is_public_product( $id ) {
	if ( ! is_scalar( $id ) || ! ctype_digit( (string) $id ) || ! function_exists( 'wc_get_product' ) ) {
		return false;
	}
	$product = wc_get_product( (int) $id );
	return $product && 'publish' === $product->get_status() && '' === get_post_field( 'post_password', (int) $id ) && 'hidden' !== $product->get_catalog_visibility();
}

/** Register one option per group so unrelated tabs are never overwritten. */
function pousta_register_settings() {
	foreach ( pousta_settings_schema() as $group => $definition ) {
		register_setting(
			'pousta_' . $group,
			'pousta_' . $group,
			array(
				'type'              => 'array',
				'default'           => array(),
				'sanitize_callback' => static function ( $input ) use ( $definition, $group ) {
					if ( ! pousta_valid_structure( $definition['fields'], $input ) ) {
						add_settings_error( 'pousta', 'invalid', 'ساختار داده نامعتبر بود؛ تنظیمات قبلی حفظ شد.' );
						return pousta_get_settings( $group ); }
					$clean = pousta_sanitize_fields( $definition['fields'], $input );
					if ( 'media' === $group ) {
						$homepage = pousta_get_settings( 'homepage' );
						$expected = pousta_video_attestation( absint( $clean['video'] ?? 0 ), absint( $clean['caption_id'] ?? 0 ), (string) ( $homepage['video_text'] ?? '' ), absint( $clean['poster'] ?? 0 ) );
						$old = pousta_get_settings( 'media' );
						$old_attestation = isset( $old['_video_attestation'] ) && is_string( $old['_video_attestation'] ) ? $old['_video_attestation'] : '';
						$reviewed = ! empty( $clean['video_verified'] );
						$revoked = get_option( 'pousta_video_revoked', '' );
						$previous_valid = ! empty( $old['video_verified'] ) && pousta_video_proof_matches( $old_attestation, $expected ) && ( ! is_string( $revoked ) || ! hash_equals( hash( 'sha256', $old_attestation ), $revoked ) );
						$verified = $reviewed || $previous_valid;
						$clean['video_verified'] = (bool) ( $verified && $expected );
						$clean['_video_attestation'] = $clean['video_verified'] ? ( $reviewed ? $expected . ':' . wp_generate_password( 24, false, false ) : $old_attestation ) : '';
					}
					if ( 'chat' === $group ) {
						$clean['enabled'] = false;
						$clean['integration'] = '';
					}
					return $clean;
				},
			)
		);
	}
}
add_action( 'admin_init', 'pousta_register_settings' );

/** Invalidate a prior video review when its alternative text changes.
 *
 * @param mixed $old Previous homepage option.
 * @param mixed $updated Updated homepage option.
 */
function pousta_video_text_changed( $old, $updated ) {
	$old_text = is_array( $old ) && is_string( $old['video_text'] ?? null ) ? $old['video_text'] : '';
	$new_text = is_array( $updated ) && is_string( $updated['video_text'] ?? null ) ? $updated['video_text'] : '';
	if ( $old_text === $new_text ) {
		return;
	}
	$media = get_option( 'pousta_media', array() );
	if ( is_array( $media ) && ( ! empty( $media['video_verified'] ) || ! empty( $media['_video_attestation'] ) ) ) {
		$media['video_verified']     = false;
		$media['_video_attestation'] = '';
		update_option( 'pousta_media', $media );
	}
}
add_action( 'update_option_pousta_homepage', 'pousta_video_text_changed', 10, 2 );

/**
 * Keep newly created content options out of the autoloaded option cache.
 *
 * @param string $option Option name.
 */
function pousta_settings_disable_autoload( $option ) {
	foreach ( array_keys( pousta_settings_schema() ) as $group ) {
		if ( 'pousta_' . $group === $option && function_exists( 'wp_set_option_autoload_values' ) ) {
			wp_set_option_autoload_values( array( $option => false ) );
			return;
		}
	}
}
add_action( 'added_option', 'pousta_settings_disable_autoload' );

/**
 * Reject malformed nested structures before replacing existing content.
 *
 * @param array $fields Schema fields.
 * @param mixed $input Submitted data.
 * @return bool Valid structure.
 */
function pousta_valid_structure( $fields, $input ) {
	if ( ! is_array( $input ) ) {
		return false; }
	foreach ( $fields as $key => $field ) {
		if ( ! isset( $input[ $key ] ) ) {
			continue; }
		$value = $input[ $key ];
		if ( 'repeater' === $field['type'] ) {
			if ( ! is_array( $value ) ) {
				return false; }
			foreach ( $value as $row ) {
				if ( ! pousta_valid_structure( $field['fields'], $row ) ) {
					return false; }
			}
		} elseif ( 'products' === $field['type'] ) {
			if ( ! is_array( $value ) ) {
				return false; }
			foreach ( $value as $id ) {
				if ( ! is_scalar( $id ) ) {
					return false; }
			}
		} elseif ( ! is_scalar( $value ) ) {
			return false; }
	}
	return true;
}

/**
 * Sanitize recursively using the fixed schema, never accepting arbitrary keys.
 *
 * @param array $fields Schema fields.
 * @param mixed $input Submitted data.
 * @return array Sanitized values.
 */
function pousta_sanitize_fields( $fields, $input ) {
	if ( ! is_array( $input ) ) {
		add_settings_error( 'pousta', 'invalid', 'داده نامعتبر بود؛ مقادیر پذیرفته نشدند.' );
		return array(); }
	$out = array();
	foreach ( $fields as $key => $field ) {
		$value = isset( $input[ $key ] ) ? $input[ $key ] : null;
		$type  = $field['type'];
		if ( 'bool' === $type ) {
			$out[ $key ] = '1' === $value || 1 === $value || true === $value;
			continue; }
		if ( 'repeater' === $type ) {
			$out[ $key ] = array();
			if ( is_array( $value ) ) {
				foreach ( array_slice( $value, 0, $field['max'] ) as $row ) {
					if ( is_array( $row ) ) {
						$out[ $key ][] = pousta_sanitize_fields( $field['fields'], $row ); }
				}
			}
			continue;
		}
		if ( 'products' === $type ) {
			$out[ $key ] = array();
			if ( is_array( $value ) && function_exists( 'wc_get_product' ) ) {
				foreach ( array_slice( $value, 0, $field['max'] ) as $id ) {
					if ( pousta_is_public_product( $id ) ) {
						$out[ $key ][] = (int) $id; }
				}
			}
			$out[ $key ] = array_values( array_unique( $out[ $key ] ) );
			continue;
		}
		if ( in_array( $type, array( 'image', 'video', 'caption', 'brand' ), true ) ) {
			$id = is_scalar( $value ) && ctype_digit( (string) $value ) ? (int) $value : 0;
			if ( 'brand' === $type ) {
				$valid = $id && taxonomy_exists( 'product_brand' ) && term_exists( $id, 'product_brand' );
			} else {
				$mime  = $id ? get_post_mime_type( $id ) : '';
				$path  = $id ? get_attached_file( $id ) : false;
				$valid = $id && 'attachment' === get_post_type( $id ) && is_string( $mime ) && ( 'caption' === $type ? 'text/vtt' === $mime : 0 === strpos( $mime, $type . '/' ) ) && is_string( $path ) && is_file( $path ) && ( 'caption' !== $type || ( 'vtt' === strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) && pousta_valid_vtt( $path ) ) ); }
			$out[ $key ] = $valid ? $id : 0;
			if ( $id && ! $valid ) {
				add_settings_error( 'pousta', 'reference_' . $key, 'یک رسانه یا شناسه انتخاب‌شده معتبر نیست.' ); }
			continue;
		}
		if ( ! is_string( $value ) ) {
			$out[ $key ] = '';
			continue; }
		if ( 'integration' === $type ) {
			$out[ $key ] = '';
			continue; }
		if ( 'url' === $type ) {
			$out[ $key ] = esc_url_raw( $value, array( 'http', 'https' ) );
			if ( '' !== $value && '' === $out[ $key ] ) {
				add_settings_error( 'pousta', 'url_' . $key, 'نشانی معتبر نیست.' );
			} continue; }
		$clean       = 'textarea' === $type ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
		$out[ $key ] = mb_substr( $clean, 0, $field['max'] );
	}
	return $out;
}

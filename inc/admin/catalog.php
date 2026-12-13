<?php
/** Native catalog initialization. No product data is fabricated.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

/** The deliberately small starter dictionary. */
function pousta_catalog_dictionary() {
	return array(
		'size'              => array(
			'label' => 'حجم و وزن',
			'terms' => array(),
		),
		'skin-type'         => array(
			'label' => 'نوع پوست',
			'terms' => array(
				'normal'       => 'معمولی',
				'dry'          => 'خشک',
				'oily'         => 'چرب',
				'combination'  => 'مختلط',
				'suitable-all' => 'مناسب همه انواع پوست',
			),
		),
		'skin-concern'      => array(
			'label' => 'نیاز پوست',
			'terms' => array(
				'hydration'      => 'آبرسانی',
				'oil-control'    => 'کنترل چربی',
				'barrier-care'   => 'مراقبت از سد پوستی',
				'brightness'     => 'شفافیت',
				'sun-protection' => 'محافظت آفتاب',
			),
		),
		'active-ingredient' => array(
			'label' => 'ماده مؤثر',
			'terms' => array(),
		),
		'routine-step'      => array(
			'label' => 'مرحله روتین',
			'terms' => array(
				'cleanser'    => 'شوینده',
				'moisturizer' => 'مرطوب‌کننده',
				'sunscreen'   => 'ضدآفتاب',
			),
		),
		'time-of-use'       => array(
			'label' => 'زمان استفاده',
			'terms' => array(
				'am'   => 'صبح',
				'pm'   => 'شب',
				'both' => 'صبح و شب',
			),
		),
		'origin'            => array(
			'label' => 'کشور مبدأ',
			'terms' => array(),
		),
	);
}

/** Create missing native entries; conflicts and deferred taxonomies are returned. */
function pousta_reconcile_catalog() {
	if ( ! function_exists( 'wc_get_attribute_taxonomies' ) || ! taxonomy_exists( 'product_cat' ) ) {
		return array( 'ووکامرس فعال نیست.' );
	}
	$messages = array();
	$existing = array();
	foreach ( wc_get_attribute_taxonomies() as $attribute ) {
		$existing[ $attribute->attribute_name ] = $attribute;
	}
	foreach ( pousta_catalog_dictionary() as $slug => $definition ) {
		if ( isset( $existing[ $slug ] ) && 'select' !== $existing[ $slug ]->attribute_type ) {
			$messages[] = sprintf( 'نوع ویژگی %s ناسازگار است؛ بدون تغییر باقی ماند.', $slug );
			continue;
		}
		if ( isset( $existing[ $slug ] ) && $definition['label'] !== $existing[ $slug ]->attribute_label ) {
			$messages[] = sprintf( 'نام ویژگی %s متفاوت است؛ مقدار موجود حفظ شد.', $slug );
		}
		if ( ! isset( $existing[ $slug ] ) ) {
			$result = wc_create_attribute(
				array(
					'name'         => $definition['label'],
					'slug'         => $slug,
					'type'         => 'select',
					'order_by'     => 'menu_order',
					'has_archives' => false,
				)
			);
			if ( is_wp_error( $result ) ) {
				$messages[] = sprintf( '%s: %s', $slug, $result->get_error_message() );
				continue;
			}
		}
		$taxonomy = wc_attribute_taxonomy_name( $slug );
		if ( ! taxonomy_exists( $taxonomy ) ) {
			if ( ! empty( $definition['terms'] ) ) {
				$messages[] = sprintf( 'ویژگی %s ساخته شد؛ برای ساخت گزینه‌ها دوباره اجرا کنید.', $slug );
			}
			continue;
		}
		foreach ( $definition['terms'] as $term_slug => $label ) {
			pousta_catalog_add_term( $taxonomy, $term_slug, $label, $messages );
		}
	}
	$categories = array(
		'sunscreen'    => 'ضدآفتاب',
		'cleansers'    => 'شوینده صورت',
		'serums'       => 'سرم و محصولات مراقبتی',
		'moisturizers' => 'آبرسان و مرطوب‌کننده',
		'toners'       => 'تونر',
		'eye-care'     => 'مراقبت دور چشم',
		'masks'        => 'ماسک صورت',
		'lip-body'     => 'مراقبت لب و بدن',
	);
	foreach ( $categories as $slug => $label ) {
		pousta_catalog_add_term( 'product_cat', $slug, $label, $messages );
	}
	return $messages;
}

/**
 * Preserve existing slugs/names; report ambiguity instead of duplicating.
 *
 * @param string $taxonomy Taxonomy name.
 * @param string $slug Stable English slug.
 * @param string $label Persian label.
 * @param array  $messages Collected status messages.
 */
function pousta_catalog_add_term( $taxonomy, $slug, $label, &$messages ) {
	$by_slug = get_term_by( 'slug', $slug, $taxonomy );
	if ( $by_slug ) {
		if ( $by_slug->name !== $label ) {
			$messages[] = sprintf( '%s: نامک موجود با نام متفاوت است؛ مقدار موجود حفظ شد.', $slug );
		}
		return;
	}
	if ( term_exists( $label, $taxonomy ) ) {
		$messages[] = sprintf( '%s: نام موجود با نامک متفاوت است؛ بررسی دستی لازم است.', $label );
		return;
	}
	$result = wp_insert_term( $label, $taxonomy, array( 'slug' => $slug ) );
	if ( is_wp_error( $result ) ) {
		$messages[] = sprintf( '%s: %s', $label, $result->get_error_message() );
	}
}

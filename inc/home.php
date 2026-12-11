<?php
/** Reference-ordered homepage, using only configured and native content.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

/** Load local homepage-only styles and controls. */
function pousta_home_assets() {
	if ( ! is_front_page() ) {
		return; }
	$version = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'pousta-home', get_template_directory_uri() . '/assets/css/home.css', array( 'pousta-shell' ), $version );
	wp_enqueue_script( 'pousta-home', get_template_directory_uri() . '/assets/js/home.js', array(), $version, true );
}
add_action( 'wp_enqueue_scripts', 'pousta_home_assets' );

/** Whether an optional section is explicitly enabled.
 *
 * @param string $key Settings key.
 * @return bool Whether enabled.
 */
function pousta_home_enabled( $key ) {
	$sections = pousta_get_settings( 'sections' );
	return ! empty( $sections[ $key ] );
}

/** Render and record a local image attachment.
 *
 * @param int    $id Attachment ID.
 * @param string $size WP image size.
 * @param array  $attrs Image attributes.
 */
function pousta_home_image( $id, $size = 'large', $attrs = array() ) {
	if ( $id && wp_attachment_is_image( $id ) && is_file( (string) get_attached_file( $id ) ) ) {
		pousta_credit_images( $id );
		echo wp_get_attachment_image( $id, $size, false, $attrs );
	}
}

/** Begin an identifiable reference section.
 *
 * @param string $id Section ID.
 * @param string $title Heading.
 * @param string $visual_class Optional visual class.
 */
function pousta_home_start( $id, $title, $visual_class = '' ) {
	printf( '<section id="%s" class="home-section %s"><h2>%s</h2>', esc_attr( $id ), esc_attr( $visual_class ), esc_html( $title ) );
}

/** Reuse the canonical card with a contextual heading.
 *
 * @param array $products Product objects.
 */
function pousta_home_cards( $products ) {
	if ( ! $products ) {
		return; }
	echo '<ul class="home-products">';
	foreach ( $products as $product ) {
		if ( ! $product instanceof WC_Product || ! pousta_recommend_eligible( $product ) ) {
			continue; }
		echo '<li>';
		get_template_part(
			'template-parts/product/card',
			null,
			array(
				'product'       => $product,
				'heading_level' => 3,
			)
		);
		echo '</li>';
	}
	echo '</ul>';
}

/** Small bounded native product query.
 *
 * @param array $args WC query arguments.
 * @return array Products.
 */
function pousta_home_products( $args = array() ) {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return array(); }
	$args = array_merge(
		array(
			'limit'   => 8,
			'status'  => 'publish',
			'orderby' => 'date',
			'order'   => 'DESC',
		),
		$args
	);
	return array_values( array_filter( wc_get_products( $args ), 'pousta_recommend_eligible' ) );
}

/** Resolve a bounded curated product list.
 *
 * @param array $ids Product IDs.
 * @return array Products.
 */
function pousta_home_curated( $ids ) {
	$out = array();
	if ( ! function_exists( 'wc_get_product' ) ) {
		return $out; }
	foreach ( array_slice( $ids, 0, 8 ) as $id ) {
		$product = wc_get_product( (int) $id );
		if ( $product && pousta_recommend_eligible( $product ) ) {
			$out[] = $product; }
	}
	return $out;
}

/** Find a small set of actual products in a configured brand.
 *
 * @param WP_Term $brand Native brand term.
 * @return array Eligible products.
 */
function pousta_home_brand_products( $brand ) {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return array(); }
	$ids = get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 8,
			'fields'         => 'ids',
			'has_password'   => false,
			// Bounded to eight product IDs; native taxonomy index narrows the brand.
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Explicitly bounded native brand query.
			'tax_query'      => array(
				array(
					'taxonomy' => 'product_brand',
					'field'    => 'term_id',
					'terms'    => array( $brand->term_id ),
				),
			),
		)
	);
	return pousta_home_curated( $ids );
}

/** Term navigation backed by live WooCommerce taxonomies.
 *
 * @param string $section Section ID.
 * @param string $taxonomy Taxonomy.
 * @param string $title Heading.
 * @param string $param Optional catalog filter parameter.
 */
function pousta_home_terms( $section, $taxonomy, $title, $param = '' ) {
	if ( ! pousta_home_enabled( $section ) || ! taxonomy_exists( $taxonomy ) || ( $param && ! pousta_wc_page_url( 'shop' ) ) ) {
		return; }
	$terms = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => true,
			'number'     => 12,
		)
	);
	if ( is_wp_error( $terms ) || ! $terms ) {
		return; }
	pousta_home_start( $section, $title, 'home-discovery' );
	echo '<ul class="home-terms">';
	foreach ( $terms as $term ) {
		$url = $param ? add_query_arg( $param, $term->term_id, pousta_wc_page_url( 'shop' ) ) : get_term_link( $term );
		if ( is_wp_error( $url ) || ! $url ) {
			continue; }
		echo '<li><a href="' . esc_url( $url ) . '">';
		if ( 'product_cat' === $taxonomy ) {
			$thumbnail = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
			echo '<span class="home-term-image">';
			if ( $thumbnail ) {
				pousta_home_image(
					$thumbnail,
					'thumbnail',
					array(
						'alt'     => '',
						'loading' => 'lazy',
					)
				);
			} else {
				echo '<span aria-hidden="true">' . esc_html( mb_substr( $term->name, 0, 1 ) ) . '</span>';
			}
			echo '</span>';
		}
		echo '<span>' . esc_html( $term->name ) . '</span></a></li>';
	}
	echo '</ul>';
	if ( 'product_cat' === $taxonomy && pousta_wc_page_url( 'shop' ) ) {
		printf( '<a class="home-view-all" href="%s">%s</a>', esc_url( pousta_wc_page_url( 'shop' ) ), esc_html__( 'مشاهده همه محصولات', 'pousta' ) );
	}
	echo '</section>';
}

/** Render the configured hero; scrolling works without JavaScript. */
function pousta_home_hero() {
	$settings = pousta_get_settings( 'hero' );
	$slides   = array_values(
		array_filter(
			isset( $settings['slides'] ) && is_array( $settings['slides'] ) ? $settings['slides'] : array(),
			static function ( $slide ) {
				return ! empty( $slide['enabled'] ) && ( ! empty( $slide['heading'] ) || ! empty( $slide['desktop'] ) || ! empty( $slide['mobile'] ) );
			}
		)
	);
	echo '<section id="hero" class="home-hero" aria-label="' . esc_attr__( 'معرفی پوستا', 'pousta' ) . '">';
	if ( ! $slides ) {
		echo '<div class="home-hero-fallback"><h1>' . esc_html__( 'محصولات مراقبت پوست', 'pousta' ) . '</h1><p>' . esc_html__( 'محصولات را در فروشگاه پوستا ببینید.', 'pousta' ) . '</p>';
		if ( pousta_wc_page_url( 'shop' ) ) {
			printf( '<a class="home-action" href="%s">%s</a>', esc_url( pousta_wc_page_url( 'shop' ) ), esc_html__( 'مشاهده محصولات', 'pousta' ) ); }
		echo '</div></section>';
		return;
	}
	echo '<div class="home-track" id="home-track" tabindex="0" aria-label="' . esc_attr__( 'اسلایدهای معرفی', 'pousta' ) . '">';
	foreach ( $slides as $index => $slide ) {
		echo '<article class="home-slide"><div class="home-slide-media">';
		$desktop    = ! empty( $slide['desktop'] ) ? (int) $slide['desktop'] : ( ! empty( $slide['mobile'] ) ? (int) $slide['mobile'] : 0 );
		$mobile     = ! empty( $slide['mobile'] ) ? (int) $slide['mobile'] : $desktop;
		$mobile_src = $mobile && wp_attachment_is_image( $mobile ) && is_file( (string) get_attached_file( $mobile ) ) ? wp_get_attachment_image_src( $mobile, 'large' ) : false;
		if ( $mobile !== $desktop && $mobile_src ) {
			pousta_credit_images( $mobile );
			echo '<picture><source media="(max-width: 767px)" srcset="' . esc_url( $mobile_src[0] ) . '">'; }
		pousta_home_image(
			$desktop,
			'large',
			array(
				'alt'           => isset( $slide['alt'] ) ? $slide['alt'] : '',
				'loading'       => 0 === $index ? 'eager' : 'lazy',
				'fetchpriority' => 0 === $index ? 'high' : 'low',
			)
		);
		if ( $mobile !== $desktop && $mobile_src ) {
			echo '</picture>'; }
		echo '</div><div class="home-slide-copy">';
		$tag = 0 === $index ? 'h1' : 'h2';
		printf( '<%1$s>%2$s</%1$s>', esc_attr( $tag ), esc_html( ! empty( $slide['heading'] ) ? $slide['heading'] : __( 'محصولات مراقبت پوست', 'pousta' ) ) );
		if ( ! empty( $slide['body'] ) ) {
			echo '<p>' . esc_html( $slide['body'] ) . '</p>'; }
		if ( ! empty( $slide['url'] ) && ! empty( $slide['cta'] ) ) {
			printf( '<a class="home-action" href="%s">%s</a>', esc_url( $slide['url'] ), esc_html( $slide['cta'] ) ); }
		echo '</div></article>';
	}
	echo '</div>';
	if ( count( $slides ) > 1 ) {
		echo '<div class="home-slider-controls" hidden><button type="button" data-hero-prev aria-label="' . esc_attr__( 'اسلاید قبلی', 'pousta' ) . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></button><span data-hero-status aria-live="polite" dir="ltr"></span><button type="button" data-hero-next aria-label="' . esc_attr__( 'اسلاید بعدی', 'pousta' ) . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></button></div>';
	}
	echo '</section>';
}

/** Configured promotional images and links. */
function pousta_home_promotions() {
	if ( ! pousta_home_enabled( 'promotional-banners' ) ) {
		return;
	}
	$settings = pousta_get_settings( 'promotion' );
	$slots    = isset( $settings['slots'] ) && is_array( $settings['slots'] ) ? array_slice( $settings['slots'], 0, 8 ) : array();
	$slots    = array_filter(
		$slots,
		static function ( $slot ) {
			return ! empty( $slot['enabled'] ) && ! empty( $slot['image'] ) && wp_attachment_is_image( (int) $slot['image'] );
		}
	);
	if ( ! $slots ) {
		return; }
	pousta_home_start( 'promotional-banners', 'پیشنهادهای منتخب', 'home-promos' );
	echo '<div class="home-promo-grid">';
	foreach ( $slots as $slot ) {
		echo '<article class="home-promo">';
		pousta_home_image(
			(int) $slot['image'],
			'medium_large',
			array(
				'alt'     => isset( $slot['alt'] ) ? $slot['alt'] : '',
				'loading' => 'lazy',
			)
		);
		echo '<div><h3>' . esc_html( isset( $slot['text'] ) ? $slot['text'] : '' ) . '</h3>';
		if ( ! empty( $slot['url'] ) && ! empty( $slot['cta'] ) ) {
			printf( '<a href="%s">%s</a>', esc_url( $slot['url'] ), esc_html( $slot['cta'] ) ); }
		echo '</div></article>';
	}
	echo '</div></section>';
}

/** Output one nonempty native product shelf.
 *
 * @param string $id Section key.
 * @param string $title Heading.
 * @param array  $products Product objects.
 * @param bool   $optional Whether settings must enable it.
 */
function pousta_home_shelf( $id, $title, $products, $optional = true ) {
	if ( ( $optional && ! pousta_home_enabled( $id ) ) || ! $products ) {
		return; }
	pousta_home_start( $id, $title );
	pousta_home_cards( $products );
	if ( pousta_wc_page_url( 'shop' ) ) {
		printf( '<a class="home-view-all" href="%s">%s</a>', esc_url( pousta_wc_page_url( 'shop' ) ), esc_html__( 'مشاهده همه محصولات', 'pousta' ) );
	}
	echo '</section>';
}

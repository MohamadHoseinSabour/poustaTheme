<?php
/** Shared storefront helpers.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

/** Return a published native WooCommerce page URL, or an empty string.
 *
 * @param string $page WooCommerce page key.
 * @return string Published URL.
 */
function pousta_wc_page_url( $page ) {
	if ( ! function_exists( 'wc_get_page_id' ) ) {
		return ''; }
	$id = wc_get_page_id( $page );
	return $id > 0 && 'publish' === get_post_status( $id ) ? (string) get_permalink( $id ) : '';
}

/** Return the actual posts index URL when it is publicly reachable. */
function pousta_journal_url() {
	return add_query_arg( 'pousta_journal', '1', home_url( '/' ) );
}

/** Return the published native about page when available. */
function pousta_about_url() {
	$page = get_page_by_path( 'pousta-about' );
	return $page && 'publish' === $page->post_status ? (string) get_permalink( $page ) : '';
}

/** Load the about styles only for its native page. */
function pousta_about_assets() {
	if ( is_page( 'pousta-about' ) ) {
		wp_enqueue_style( 'pousta-about', get_template_directory_uri() . '/assets/css/about.css', array( 'pousta-shell' ), wp_get_theme()->get( 'Version' ) );
		wp_enqueue_script(
			'pousta-consultation',
			get_template_directory_uri() . '/assets/js/consultation.js',
			array(),
			wp_get_theme()->get( 'Version' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}
}
add_action( 'wp_enqueue_scripts', 'pousta_about_assets' );

/** Render one decorative icon from the local sprite.
 *
 * @param string $name Icon identifier.
 */
function pousta_icon( $name ) {
	$allowed = array( 'menu', 'search', 'bag', 'heart', 'home', 'shop', 'user', 'close', 'grid', 'arrow', 'plus', 'routine' );
	if ( ! in_array( $name, $allowed, true ) ) {
		return; }
	$url = get_template_directory_uri() . '/assets/icons.svg#' . $name;
	printf( '<svg class="pousta-icon" aria-hidden="true" focusable="false"><use href="%s"></use></svg>', esc_url( $url ) );
}

/** Whether WooCommerce initialized its frontend cart. */
function pousta_cart_available() {
	if ( ! function_exists( 'WC' ) ) {
		return false;
	}
	$properties = get_object_vars( WC() );
	return isset( $properties['cart'] ) && is_callable( array( $properties['cart'], 'get_cart_contents_count' ) );
}

/** Real cart count without creating a separate cart session. */
function pousta_cart_count() {
	return pousta_cart_available() ? (int) WC()->cart->get_cart_contents_count() : 0;
}

/** Render native public product categories and brands with bounded queries. */
function pousta_discovery_links() {
	foreach ( array(
		'product_cat'   => 'دسته‌بندی محصولات',
		'product_brand' => 'برندها',
	) as $taxonomy => $label ) {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			continue; }
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true,
				'number'     => 20,
			)
		);
		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			continue; }
		printf( '<section class="drawer-group"><h3>%s</h3><ul>', esc_html( $label ) );
		foreach ( $terms as $term ) {
			$link = get_term_link( $term );
			if ( ! is_wp_error( $link ) ) {
				printf( '<li><a href="%s">%s</a></li>', esc_url( $link ), esc_html( $term->name ) ); }
		}
		echo '</ul></section>';
	}
}

/** Local attribution for tagged demo attachments.
 *
 * @param int $attachment_id Media attachment ID.
 */
function pousta_media_credit( $attachment_id ) {
	if ( ! get_post_meta( $attachment_id, '_pousta_demo_key', true ) ) {
		return; }
	$credit   = get_post_field( 'post_excerpt', $attachment_id );
	$parts    = array_map( 'trim', explode( ';', $credit ) );
	$licenses = array(
		'CC0'          => 'https://creativecommons.org/publicdomain/zero/1.0/',
		'CC BY 2.0'    => 'https://creativecommons.org/licenses/by/2.0/',
		'CC BY 3.0'    => 'https://creativecommons.org/licenses/by/3.0/',
		'CC BY-SA 3.0' => 'https://creativecommons.org/licenses/by-sa/3.0/',
	);
	if ( count( $parts ) < 3 || ! isset( $licenses[ $parts[1] ] ) ) {
		return; }
	printf( '<small class="pousta-credit">%s · <a href="%s">%s</a> · <a href="%s">%s</a>%s</small>', esc_html( $parts[0] ), esc_url( $parts[2] ), esc_html__( 'منبع تصویر', 'pousta' ), esc_url( $licenses[ $parts[1] ] ), esc_html( $parts[1] ), 'CC BY 2.0' === $parts[1] ? esc_html__( ' · نسخه کوچک‌شده', 'pousta' ) : '' );
}

/** Collect attachment IDs displayed by reusable product cards.
 *
 * @param int $id Attachment ID, or zero to read the list.
 * @return int[] Collected IDs.
 */
function pousta_credit_images( $id = 0 ) {
	static $images = array();
	if ( $id > 0 ) {
		$images[] = $id; }
	return $images;
}

/** Keep credits reachable on native WooCommerce views using demo images. */
function pousta_demo_image_credits() {
	global $wp_query;
	$images = array();
	if ( isset( $wp_query->posts ) && is_array( $wp_query->posts ) ) {
		foreach ( $wp_query->posts as $post ) {
			if ( 'product' === get_post_type( $post ) ) {
				$images[] = (int) get_post_thumbnail_id( $post );
			}
		}
	}
	if ( pousta_cart_available() ) {
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( isset( $item['data'] ) && $item['data'] instanceof WC_Product ) {
				$images[] = (int) $item['data']->get_image_id();
			}
		}
	}
	if ( function_exists( 'is_product' ) && is_product() && function_exists( 'wc_get_product' ) ) {
		$single = wc_get_product( get_queried_object_id() );
		if ( $single ) {
			$images = array_merge( $images, $single->get_gallery_image_ids(), pousta_credit_images() );
			if ( $single->is_type( 'variable' ) ) {
				foreach ( array_slice( $single->get_children(), 0, 40 ) as $child_id ) {
					$child = wc_get_product( $child_id );
					if ( $child ) {
						$images[] = (int) $child->get_image_id(); }
				}
			}
		}
	}
	$images = array_merge( $images, pousta_credit_images() );
	$images = array_filter(
		array_unique( $images ),
		static function ( $image ) {
			return $image && get_post_meta( $image, '_pousta_demo_key', true );
		}
	);
	if ( empty( $images ) ) {
		return; }
	echo '<details class="footer-credits"><summary>' . esc_html__( 'اعتبار تصاویر نمایشی', 'pousta' ) . '</summary>';
	foreach ( $images as $image ) {
		echo '<p>';
		pousta_media_credit( (int) $image );
		echo '</p>'; }
	echo '</details>';
}

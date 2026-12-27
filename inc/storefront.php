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

/** Return the clean English magazine archive URL. */
function pousta_journal_url() {
	return get_option( 'permalink_structure' ) ? home_url( '/journal/' ) : add_query_arg( 'pousta_journal', '1', home_url( '/' ) );
}

/** Return the published native about page (preferring /about/ with legacy /pousta-about/ fallback). */
function pousta_about_url() {
	foreach ( array( 'about', 'pousta-about' ) as $slug ) {
		$page = get_page_by_path( $slug );
		if ( $page && 'publish' === $page->post_status ) {
			return (string) get_permalink( $page );
		}
	}
	return '';
}

/** Redirect legacy /pousta-about/ requests to /about/ when the standard slug exists. */
function pousta_redirect_legacy_about() {
	if ( is_admin() ) {
		return;
	}
	$about = get_page_by_path( 'about' );
	if ( ! $about || 'publish' !== $about->post_status ) {
		return;
	}
	$path = isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
	if ( is_string( $path ) && preg_match( '#/pousta-about/?$#i', $path ) ) {
		wp_safe_redirect( (string) get_permalink( $about ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'pousta_redirect_legacy_about', 2 );

/** Load the about styles only for its native page. */
function pousta_about_assets() {
	if ( is_page( array( 'about', 'pousta-about' ) ) ) {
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

/** Render icon, name and product count inside one category drawer item.
 *
 * @param WP_Term $term Category term object.
 */
function pousta_discovery_cat_label( $term ) {
	echo '<span class="drawer-cat-icon">';
	if ( function_exists( 'pousta_home_category_icon' ) ) {
		pousta_home_category_icon( $term->slug );
	}
	echo '</span>';
	printf( '<span class="drawer-cat-name">%s</span>', esc_html( $term->name ) );
	printf( '<span class="drawer-cat-count">%s</span>', esc_html( number_format_i18n( (int) $term->count ) ) );
}

/** Render one hierarchical product_cat branch recursively up to three levels.
 *
 * @param WP_Term $term Current category term.
 * @param array   $by_parent Map of parent ID to child terms.
 * @param int     $depth Current depth (0 = root).
 */
function pousta_discovery_cat_node( $term, $by_parent, $depth = 0 ) {
	$link = get_term_link( $term );
	if ( is_wp_error( $link ) ) {
		return;
	}
	$children = isset( $by_parent[ $term->term_id ] ) && $depth < 2 ? $by_parent[ $term->term_id ] : array();
	$item_cls = 0 === $depth ? 'drawer-cat-item' : 'drawer-subcat-item';
	if ( $children ) {
		printf( '<li class="%s drawer-cat-item--parent"><details class="drawer-cat-branch"><summary>', esc_attr( $item_cls ) );
		if ( 0 === $depth ) {
			pousta_discovery_cat_label( $term );
		} else {
			printf( '<span class="drawer-cat-name">%s</span><span class="drawer-cat-count">%s</span>', esc_html( $term->name ), esc_html( number_format_i18n( (int) $term->count ) ) );
		}
		echo '</summary><ul class="drawer-subcat-list">';
		printf( '<li><a class="drawer-subcat-all" href="%s">%s</a></li>', esc_url( $link ), esc_html( sprintf( /* translators: %s: parent category name. */ __( 'همه %s', 'pousta' ), $term->name ) ) );
		foreach ( $children as $child ) {
			pousta_discovery_cat_node( $child, $by_parent, $depth + 1 );
		}
		echo '</ul></details></li>';
	} elseif ( 0 === $depth ) {
		printf( '<li class="%s"><a class="drawer-cat-link" href="%s">', esc_attr( $item_cls ), esc_url( $link ) );
		pousta_discovery_cat_label( $term );
		echo '</a></li>';
	} else {
		printf( '<li class="%s"><a href="%s"><span>%s</span><span class="drawer-cat-count">%s</span></a></li>', esc_attr( $item_cls ), esc_url( $link ), esc_html( $term->name ), esc_html( number_format_i18n( (int) $term->count ) ) );
	}
}

/** Render native public product categories hierarchically and brands as pills. */
function pousta_discovery_links() {
	if ( taxonomy_exists( 'product_cat' ) ) {
		$categories = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
				'number'     => 100,
			)
		);
		if ( ! is_wp_error( $categories ) && ! empty( $categories ) ) {
			$by_parent = array();
			$term_map  = array();
			foreach ( $categories as $term ) {
				$term_map[ $term->term_id ]   = $term;
				$by_parent[ $term->parent ][] = $term;
			}
			$roots = array();
			foreach ( $categories as $term ) {
				if ( 0 === (int) $term->parent || ! isset( $term_map[ $term->parent ] ) ) {
					$roots[] = $term;
				}
			}
			if ( $roots ) {
				printf( '<section class="drawer-group drawer-group--categories"><h3>%s</h3><ul class="drawer-cat-list">', esc_html__( 'دسته‌بندی محصولات', 'pousta' ) );
				foreach ( $roots as $parent ) {
					pousta_discovery_cat_node( $parent, $by_parent, 0 );
				}
				echo '</ul></section>';
			}
		}
	}
	if ( taxonomy_exists( 'product_brand' ) ) {
		$brands = get_terms(
			array(
				'taxonomy'   => 'product_brand',
				'hide_empty' => true,
				'number'     => 24,
			)
		);
		if ( ! is_wp_error( $brands ) && ! empty( $brands ) ) {
			printf( '<section class="drawer-group drawer-group--brands"><h3>%s</h3><ul class="drawer-brand-grid">', esc_html__( 'برندها', 'pousta' ) );
			foreach ( $brands as $brand ) {
				$link = get_term_link( $brand );
				if ( ! is_wp_error( $link ) ) {
					printf( '<li><a href="%s">%s</a></li>', esc_url( $link ), esc_html( $brand->name ) );
				}
			}
			echo '</ul></section>';
		}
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

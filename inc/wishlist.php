<?php
/** Bounded private wishlist and public product presentation.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

/** Validate a public parent product, including out-of-stock products.
 *
 * @param mixed $id Product ID.
 * @return bool Whether valid.
 */
function pousta_wishlist_product_valid( $id ) {
	if ( ! is_scalar( $id ) || ! ctype_digit( (string) $id ) || (int) $id < 1 || ! pousta_is_public_product( $id ) ) {
		return false;
	}
	$product = wc_get_product( (int) $id );
	return $product && ! $product->is_type( 'variation' );
}

/** Private endpoints require both the current OTP proof and WP REST nonce.
 *
 * @param WP_REST_Request $request Request.
 * @return bool Authorization.
 */
function pousta_wishlist_permission( $request ) {
	return is_user_logged_in() && pousta_checkout_has_otp_proof() && (bool) wp_verify_nonce( $request->get_header( 'X-WP-Nonce' ), 'wp_rest' );
}

/** Public product cards for an explicitly bounded ID list.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error Response.
 */
function pousta_wishlist_products( $request ) {
	$ids = $request->get_param( 'ids' );
	if ( ! is_array( $ids ) || count( $ids ) > 100 ) {
		return new WP_Error( 'pousta_invalid_ids', __( 'فهرست نامعتبر است.', 'pousta' ), array( 'status' => 400 ) );
	}
	$products = array();
	foreach ( array_unique( $ids, SORT_REGULAR ) as $id ) {
		if ( ! pousta_wishlist_product_valid( $id ) ) {
			continue;
		}
		ob_start();
		get_template_part( 'template-parts/product/card', null, array( 'product' => (int) $id ) );
		$products[] = array(
			'id'   => (int) $id,
			'html' => (string) ob_get_clean(),
		);
	}
	$response = new WP_REST_Response( array( 'products' => $products ) );
	$response->header( 'Cache-Control', 'no-store' );
	return $response;
}

/** Read or modify only the current verified customer's bounded list under a database lock.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error Response.
 */
function pousta_wishlist_endpoint( $request ) {
	$user_id = get_current_user_id();
	$locks   = pousta_otp_lock( array( 'wishlist:' . $user_id ) );
	if ( false === $locks ) {
		return new WP_Error( 'pousta_wishlist_busy', __( 'لطفاً دوباره تلاش کنید.', 'pousta' ), array( 'status' => 503 ) );
	}
	try {
		wp_cache_delete( $user_id, 'user_meta' );
		$stored = get_user_meta( $user_id, '_pousta_wishlist', true );
		$items  = array();
		foreach ( is_array( $stored ) ? array_slice( $stored, 0, 100 ) : array() as $id ) {
			if ( pousta_wishlist_product_valid( $id ) && ! in_array( (int) $id, $items, true ) ) {
				$items[] = (int) $id;
			}
		}
		$accepted = array();
		$rejected = array();
		$excess   = array();
		if ( 'POST' === $request->get_method() ) {
			$data      = $request->get_json_params();
			$operation = is_array( $data ) && isset( $data['operation'] ) && is_string( $data['operation'] ) ? $data['operation'] : '';
			$ids       = is_array( $data ) && isset( $data['ids'] ) ? $data['ids'] : null;
			if ( ! in_array( $operation, array( 'add', 'remove', 'merge' ), true ) || ! is_array( $ids ) || count( $ids ) > 100 || ( 'merge' !== $operation && 1 !== count( $ids ) ) ) {
				return new WP_Error( 'pousta_invalid_wishlist', __( 'درخواست نامعتبر است.', 'pousta' ), array( 'status' => 400 ) );
			}
			foreach ( $ids as $id ) {
				if ( ! is_scalar( $id ) || ! ctype_digit( (string) $id ) || (int) $id < 1 ) {
					$rejected[] = $id;
					continue;
				}
				$id = (int) $id;
				if ( 'remove' === $operation ) {
					$items      = array_values( array_diff( $items, array( $id ) ) );
					$accepted[] = $id;
				} elseif ( ! pousta_wishlist_product_valid( $id ) ) {
					$rejected[] = $id;
				} elseif ( ! in_array( $id, $items, true ) && count( $items ) >= 100 ) {
					$excess[] = $id;
				} else {
					if ( ! in_array( $id, $items, true ) ) {
						$items[] = $id; }
					$accepted[] = $id;
				}
			}
			$updated = update_user_meta( $user_id, '_pousta_wishlist', $items );
			if ( false === $updated && get_user_meta( $user_id, '_pousta_wishlist', true ) !== $items ) {
				return new WP_Error( 'pousta_wishlist_save', __( 'ذخیره انجام نشد.', 'pousta' ), array( 'status' => 500 ) );
			}
		}
		$response = new WP_REST_Response(
			array(
				'items'    => $items,
				'accepted' => $accepted,
				'rejected' => $rejected,
				'excess'   => $excess,
			)
		);
		$response->header( 'Cache-Control', 'no-store, private' );
		return $response;
	} finally {
		pousta_otp_unlock( $locks );
	}
}

/** Register bounded routes. */
function pousta_wishlist_routes() {
	register_rest_route(
		'pousta/v1',
		'/wishlist/products',
		array(
			'methods'             => 'POST',
			'callback'            => 'pousta_wishlist_products',
			'permission_callback' => '__return_true',
		)
	);
	register_rest_route(
		'pousta/v1',
		'/wishlist',
		array(
			'methods'             => array( 'GET', 'POST' ),
			'callback'            => 'pousta_wishlist_endpoint',
			'permission_callback' => 'pousta_wishlist_permission',
		)
	);
}
add_action( 'rest_api_init', 'pousta_wishlist_routes' );

/** Shared wishlist container. */
function pousta_wishlist_view() {
	echo '<div data-wishlist-view><p data-wishlist-status role="status" aria-live="polite">' . esc_html__( 'در حال بارگذاری…', 'pousta' ) . '</p><div class="pousta-wishlist-grid" data-wishlist-products></div></div>';
}

/** Link to the wishlist inside the existing native account dashboard.
 *
 * @param array $items Menu items.
 * @return array Menu items.
 */
function pousta_wishlist_menu( $items ) {
	$logout = isset( $items['customer-logout'] ) ? $items['customer-logout'] : null;
	unset( $items['customer-logout'] );
	$items['pousta-wishlist'] = __( 'علاقه‌مندی‌ها', 'pousta' );
	if ( null !== $logout ) {
		$items['customer-logout'] = $logout; }
	return $items;
}
add_filter( 'woocommerce_account_menu_items', 'pousta_wishlist_menu' );

/** Route the account menu link to the native dashboard without new rewrite rules.
 *
 * @param string $url Endpoint URL.
 * @param string $endpoint Endpoint name.
 * @return string URL.
 */
function pousta_wishlist_menu_url( $url, $endpoint ) {
	return 'pousta-wishlist' === $endpoint ? add_query_arg( 'pousta-wishlist', '1', wc_get_page_permalink( 'myaccount' ) ) : $url;
}
add_filter( 'woocommerce_get_endpoint_url', 'pousta_wishlist_menu_url', 10, 2 );

/** Mark the wishlist menu item as current on the query-based dashboard view.
 *
 * @param array  $classes Menu classes.
 * @param string $endpoint Menu endpoint.
 * @return array Menu classes.
 */
function pousta_wishlist_menu_classes( $classes, $endpoint ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only presentation.
	if ( isset( $_GET['pousta-wishlist'] ) ) {
		$classes = array_values( array_diff( $classes, array( 'is-active' ) ) );
		if ( 'pousta-wishlist' === $endpoint ) {
			$classes[] = 'is-active';
		}
	}
	return $classes;
}
add_filter( 'woocommerce_account_menu_item_classes', 'pousta_wishlist_menu_classes', 10, 2 );

/** Enqueue shared wishlist assets. */
function pousta_wishlist_assets() {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return; }
	$version = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'pousta-wishlist', get_template_directory_uri() . '/assets/css/wishlist.css', array( 'pousta-shell' ), $version );
	wp_enqueue_script(
		'pousta-wishlist',
		get_template_directory_uri() . '/assets/js/wishlist.js',
		array(),
		$version,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
	$config = array(
		'base'     => esc_url_raw( rest_url( 'pousta/v1/wishlist' ) ),
		'verified' => pousta_checkout_has_otp_proof(),
		'nonce'    => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
		'shop'     => esc_url_raw( pousta_wc_page_url( 'shop' ) ),
	);
	wp_add_inline_script( 'pousta-wishlist', 'window.poustaWishlist=' . wp_json_encode( $config ) . ';', 'before' );
}
add_action( 'wp_enqueue_scripts', 'pousta_wishlist_assets' );

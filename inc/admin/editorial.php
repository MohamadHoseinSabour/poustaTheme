<?php
/** Explicit article product selection using native WooCommerce controls.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

/** Register the post editor box only when WooCommerce is available. */
function pousta_editorial_product_box_register() {
	if ( function_exists( 'wc_get_product' ) ) {
		add_meta_box( 'pousta-editorial-products', __( 'محصولات مرتبط مقاله', 'pousta' ), 'pousta_editorial_product_box', 'post', 'side' );
	}
}
add_action( 'add_meta_boxes_post', 'pousta_editorial_product_box_register' );

/** Load the existing WooCommerce product search in post editing screens.
 *
 * @param string $hook Current admin screen.
 */
function pousta_editorial_admin_assets( $hook ) {
	$screen = get_current_screen();
	if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && $screen && 'post' === $screen->post_type && function_exists( 'WC' ) ) {
		wp_enqueue_script( 'wc-enhanced-select' );
		wp_enqueue_style( 'woocommerce_admin_styles' );
	}
}
add_action( 'admin_enqueue_scripts', 'pousta_editorial_admin_assets' );

/** Render explicit selected products.
 *
 * @param WP_Post $post Edited article.
 */
function pousta_editorial_product_box( $post ) {
	$selected = get_post_meta( $post->ID, 'pousta_related_products', true );
	$selected = is_string( $selected ) ? explode( ',', $selected ) : ( is_array( $selected ) ? $selected : array() );
	wp_nonce_field( 'pousta_editorial_products_' . $post->ID, 'pousta_editorial_products_nonce' );
	echo '<p>' . esc_html__( 'فقط محصولات انتخاب‌شده و قابل نمایش در فروشگاه کنار این مقاله نشان داده می‌شوند.', 'pousta' ) . '</p>';
	echo '<select class="wc-product-search" multiple="multiple" style="width:100%" name="pousta_editorial_products[]" data-action="woocommerce_json_search_products" data-limit="24" data-placeholder="' . esc_attr__( 'جستجوی محصول', 'pousta' ) . '">';
	foreach ( array_slice( array_unique( array_map( 'absint', $selected ) ), 0, 12 ) as $id ) {
		if ( 'product' === get_post_type( $id ) && pousta_is_public_product( $id ) ) {
			$product = wc_get_product( $id );
			if ( $product ) {
				printf( '<option value="%s" selected>%s</option>', esc_attr( $id ), esc_html( $product->get_name() ) );
			}
		}
	}
	echo '</select>';
}

/** Persist an explicitly edited selection without changing unrelated post data.
 *
 * @param int $post_id Article ID.
 */
function pousta_editorial_save_products( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ! current_user_can( 'edit_post', $post_id ) || ! isset( $_POST['pousta_editorial_products_nonce'] ) || ! is_string( $_POST['pousta_editorial_products_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pousta_editorial_products_nonce'] ) ), 'pousta_editorial_products_' . $post_id ) ) {
		return;
	}
	$raw = isset( $_POST['pousta_editorial_products'] ) && is_array( $_POST['pousta_editorial_products'] ) ? wp_unslash( $_POST['pousta_editorial_products'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each candidate is validated as a bounded numeric product ID below.
	$ids = array();
	foreach ( array_slice( $raw, 0, 24 ) as $candidate ) {
		if ( is_scalar( $candidate ) && ctype_digit( (string) $candidate ) && 'product' === get_post_type( (int) $candidate ) && pousta_is_public_product( (int) $candidate ) ) {
			$ids[] = (int) $candidate;
		}
	}
	update_post_meta( $post_id, 'pousta_related_products', implode( ',', array_slice( array_unique( $ids ), 0, 12 ) ) );
}
add_action( 'save_post_post', 'pousta_editorial_save_products' );

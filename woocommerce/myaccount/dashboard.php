<?php
/** Native account dashboard with Pousta welcome copy.
 *
 * @package Pousta
 * @version 4.4.0
 */

defined( 'ABSPATH' ) || exit;
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only dashboard presentation.
if ( isset( $_GET['pousta-wishlist'] ) ) {
	echo '<h2>' . esc_html__( 'علاقه‌مندی‌ها', 'pousta' ) . '</h2>';
	pousta_wishlist_view();
} else {
	pousta_account_dashboard();
}
do_action( 'woocommerce_account_dashboard' );
do_action( 'woocommerce_before_my_account' );
do_action( 'woocommerce_after_my_account' );

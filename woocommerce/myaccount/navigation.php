<?php
/** Native account navigation with query-based wishlist current state.
 *
 * @package Pousta
 * @version 9.3.0
 */

defined( 'ABSPATH' ) || exit;
do_action( 'woocommerce_before_account_navigation' );
?>
<nav class="woocommerce-MyAccount-navigation" aria-label="<?php esc_attr_e( 'صفحه‌های حساب', 'pousta' ); ?>">
	<ul>
		<?php foreach ( wc_get_account_menu_items() as $endpoint => $label ) : ?>
			<?php $classes = wc_get_account_menu_item_classes( $endpoint ); ?>
			<li class="<?php echo esc_attr( $classes ); ?>">
				<a href="<?php echo esc_url( wc_get_account_endpoint_url( $endpoint ) ); ?>" <?php echo in_array( 'is-active', explode( ' ', $classes ), true ) ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>
<?php do_action( 'woocommerce_after_account_navigation' ); ?>

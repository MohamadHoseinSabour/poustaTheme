<?php
/** Shared mobile navigation and native dialogs.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;
$shop    = pousta_wc_page_url( 'shop' );
$cart    = pousta_wc_page_url( 'cart' );
$account = pousta_wc_page_url( 'myaccount' );
$journal = pousta_journal_url();
?>
<nav class="bottom-nav" aria-label="<?php esc_attr_e( 'ناوبری سریع موبایل', 'pousta' ); ?>">
	<svg class="bottom-nav-surface" aria-hidden="true" focusable="false"><path class="bottom-nav-path" d=""></path></svg>
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>" <?php echo is_front_page() && ! ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) ? 'aria-current="page"' : ''; ?>><?php pousta_icon( 'home' ); ?><span><?php esc_html_e( 'خانه', 'pousta' ); ?></span></a>
	<?php
	if ( $shop ) :
		?>
		<a href="<?php echo esc_url( $shop ); ?>" <?php echo function_exists( 'is_woocommerce' ) && is_woocommerce() ? 'aria-current="page"' : ''; ?>><?php pousta_icon( 'shop' ); ?><span><?php esc_html_e( 'فروشگاه', 'pousta' ); ?></span></a>
		<?php
else :
	?>
		<span class="bottom-disabled"><?php pousta_icon( 'shop' ); ?><?php esc_html_e( 'فروشگاه', 'pousta' ); ?></span><?php endif; ?>
	<button class="bottom-routine" type="button" data-drawer="pousta-routine" aria-controls="pousta-routine" aria-expanded="false"><?php pousta_icon( 'routine' ); ?><span><?php esc_html_e( 'روتین پوست', 'pousta' ); ?></span></button>
	<?php
	if ( $cart ) :
		?>
		<a href="<?php echo esc_url( $cart ); ?>" <?php echo function_exists( 'is_cart' ) && is_cart() ? 'aria-current="page"' : ''; ?>><?php pousta_icon( 'bag' ); ?><span><?php esc_html_e( 'سبد خرید', 'pousta' ); ?></span></a>
		<?php
else :
	?>
		<span class="bottom-disabled"><?php pousta_icon( 'bag' ); ?><?php esc_html_e( 'سبد خرید', 'pousta' ); ?></span><?php endif; ?>
	<?php
	if ( $account ) :
		?>
		<a href="<?php echo esc_url( $account ); ?>" <?php echo function_exists( 'is_account_page' ) && is_account_page() ? 'aria-current="page"' : ''; ?>><?php pousta_icon( 'user' ); ?><span><?php esc_html_e( 'حساب کاربری', 'pousta' ); ?></span></a>
		<?php
else :
	?>
		<span class="bottom-disabled"><?php pousta_icon( 'user' ); ?><?php esc_html_e( 'حساب کاربری', 'pousta' ); ?></span><?php endif; ?>
</nav>

<dialog class="pousta-drawer pousta-drawer--start" id="pousta-menu" aria-labelledby="pousta-menu-title">
	<div class="drawer-head"><h2 id="pousta-menu-title"><?php esc_html_e( 'منوی پوستا', 'pousta' ); ?></h2><button type="button" data-close-drawer aria-label="<?php esc_attr_e( 'بستن', 'pousta' ); ?>"><?php pousta_icon( 'close' ); ?></button></div>
	<div class="drawer-body">
	<?php
	if ( has_nav_menu( 'primary' ) ) :
		wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => false,
				'depth'          => 2,
			)
		); else :
			?>
			<nav class="drawer-quick-links" aria-label="<?php esc_attr_e( 'پیوندهای سریع', 'pousta' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php pousta_icon( 'home' ); ?><span><?php esc_html_e( 'صفحه اصلی', 'pousta' ); ?></span></a>
				<?php if ( $shop ) : ?>
					<a href="<?php echo esc_url( $shop ); ?>"><?php pousta_icon( 'shop' ); ?><span><?php esc_html_e( 'فروشگاه', 'pousta' ); ?></span></a>
				<?php endif; ?>
				<?php if ( $journal ) : ?>
					<a href="<?php echo esc_url( $journal ); ?>"><?php pousta_icon( 'grid' ); ?><span><?php esc_html_e( 'مجله پوستا', 'pousta' ); ?></span></a>
				<?php endif; ?>
				<?php if ( pousta_about_url() ) : ?>
					<a href="<?php echo esc_url( pousta_about_url() ); ?>"><?php pousta_icon( 'user' ); ?><span><?php esc_html_e( 'درباره و تماس', 'pousta' ); ?></span></a>
				<?php endif; ?>
			</nav>
			<?php pousta_discovery_links(); ?>
		<?php endif; ?>
	</div>
</dialog>
<dialog class="pousta-drawer pousta-drawer--end" id="pousta-catalog" aria-labelledby="pousta-catalog-title">
	<div class="drawer-head"><h2 id="pousta-catalog-title"><?php esc_html_e( 'خرید بر اساس دسته و برند', 'pousta' ); ?></h2><button type="button" data-close-drawer aria-label="<?php esc_attr_e( 'بستن', 'pousta' ); ?>"><?php pousta_icon( 'close' ); ?></button></div>
	<div class="drawer-body">
	<?php pousta_discovery_links(); ?>
	<?php
	if ( $shop ) :
		?>
		<p class="drawer-all-link"><a class="drawer-cta-link" href="<?php echo esc_url( $shop ); ?>"><?php esc_html_e( 'همه محصولات', 'pousta' ); ?></a></p><?php endif; ?>
	</div>
</dialog>
<dialog class="pousta-drawer pousta-drawer--end" id="pousta-cart" aria-labelledby="pousta-cart-title">
	<div class="drawer-head"><h2 id="pousta-cart-title"><?php esc_html_e( 'سبد خرید', 'pousta' ); ?></h2><button type="button" data-close-drawer aria-label="<?php esc_attr_e( 'بستن', 'pousta' ); ?>"><?php pousta_icon( 'close' ); ?></button></div>
	<div class="drawer-body" data-routine-minicart>
	<?php
	if ( pousta_cart_available() && function_exists( 'woocommerce_mini_cart' ) ) :
		woocommerce_mini_cart(); else :
			?>
		<p><?php esc_html_e( 'سبد خرید در حال حاضر در دسترس نیست.', 'pousta' ); ?></p><?php endif; ?>
	</div>
</dialog>
<dialog class="pousta-drawer pousta-drawer--end" id="pousta-wishlist" aria-labelledby="pousta-wishlist-title">
	<div class="drawer-head"><h2 id="pousta-wishlist-title"><?php esc_html_e( 'علاقه‌مندی‌ها', 'pousta' ); ?></h2><button type="button" data-close-drawer aria-label="<?php esc_attr_e( 'بستن', 'pousta' ); ?>"><?php pousta_icon( 'close' ); ?></button></div>
	<div class="drawer-body">
	<?php pousta_wishlist_view(); ?>
	</div>
</dialog>
<dialog class="pousta-drawer pousta-drawer--sheet" id="pousta-routine" aria-labelledby="pousta-routine-title">
	<div class="drawer-head"><h2 id="pousta-routine-title"><?php esc_html_e( 'روتین پوست', 'pousta' ); ?></h2><button type="button" data-close-drawer aria-label="<?php esc_attr_e( 'بستن', 'pousta' ); ?>"><?php pousta_icon( 'close' ); ?></button></div>
	<div class="drawer-body">
	<?php pousta_routine_view(); ?>
	</div>
</dialog>

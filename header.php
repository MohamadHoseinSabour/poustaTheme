<?php
/**
 * Header.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main-content"><?php esc_html_e( 'رفتن به محتوا', 'pousta' ); ?></a>
<?php
$pousta_identity     = pousta_get_settings( 'identity' );
$pousta_announcement = pousta_get_settings( 'announcement' );
$pousta_shop         = pousta_wc_page_url( 'shop' );
$pousta_journal      = pousta_journal_url();
if ( ! empty( $pousta_announcement['enabled'] ) && ! empty( $pousta_announcement['text'] ) ) :
	?>
	<div class="pousta-announcement"><div class="container">
		<?php
		if ( ! empty( $pousta_announcement['url'] ) ) :
			?>
			<a href="<?php echo esc_url( $pousta_announcement['url'] ); ?>"><?php echo esc_html( $pousta_announcement['text'] ); ?></a>
			<?php
else :
			echo esc_html( $pousta_announcement['text'] );
endif;
?>
	</div></div>
<?php endif; ?>
<header class="site-header">
	<div class="container">
		<div class="shell-top">
			<div class="shell-start"><button class="shell-icon mobile-menu" type="button" data-drawer="pousta-menu" aria-controls="pousta-menu" aria-expanded="false" aria-label="<?php esc_attr_e( 'باز کردن منو', 'pousta' ); ?>"><?php pousta_icon( 'menu' ); ?></button></div>
			<div class="shell-brand">
				<?php
				if ( has_custom_logo() ) :
					the_custom_logo(); elseif ( ! empty( $pousta_identity['logotype'] ) && wp_attachment_is_image( (int) $pousta_identity['logotype'] ) ) :
						?>
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo wp_get_attachment_image( (int) $pousta_identity['logotype'], 'medium', false, array( 'class' => 'shell-logo' ) ); ?></a>
									<?php
				else :
					?>
										<a class="site-title" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a><?php endif; ?>
				<?php
				if ( ! empty( $pousta_identity['tagline'] ) ) :
					?>
					<span class="shell-tagline"><?php echo esc_html( $pousta_identity['tagline'] ); ?></span><?php endif; ?>
			</div>
			<div class="shell-actions">
				<button class="shell-icon" type="button" data-drawer="pousta-wishlist" aria-controls="pousta-wishlist" aria-expanded="false" aria-label="<?php esc_attr_e( 'علاقه‌مندی‌ها', 'pousta' ); ?>"><?php pousta_icon( 'heart' ); ?><span class="cart-count" data-wishlist-count hidden>۰</span></button><span class="screen-reader-text" data-wishlist-status role="status" aria-live="polite"></span>
				<?php
				if ( pousta_wc_page_url( 'cart' ) ) :
					?>
					<button class="shell-icon shell-cart" type="button" data-drawer="pousta-cart" aria-controls="pousta-cart" aria-expanded="false" aria-label="<?php esc_attr_e( 'سبد خرید', 'pousta' ); ?>"><?php pousta_icon( 'bag' ); ?>
					<?php
					if ( pousta_cart_count() > 0 ) :
						?>
					<span class="cart-count"><?php echo esc_html( number_format_i18n( pousta_cart_count() ) ); ?></span><?php endif; ?></button><?php endif; ?>
			</div>
		</div>
		<div class="shell-navigation">
			<nav class="desktop-nav" aria-label="<?php esc_attr_e( 'ناوبری اصلی', 'pousta' ); ?>">
				<?php
				if ( has_nav_menu( 'primary' ) ) :
					wp_nav_menu(
						array(
							'theme_location' => 'primary',
							'container'      => false,
							'depth'          => 1,
						)
					); else :
						?>
					<button type="button" data-drawer="pousta-catalog" aria-controls="pousta-catalog" aria-expanded="false"><?php esc_html_e( 'دسته‌بندی محصولات', 'pousta' ); ?></button>
						<?php
						if ( $pousta_shop ) :
							?>
							<a href="<?php echo esc_url( $pousta_shop ); ?>"><?php esc_html_e( 'فروشگاه', 'pousta' ); ?></a><?php endif; ?>
					<button type="button" data-drawer="pousta-catalog" aria-controls="pousta-catalog" aria-expanded="false"><?php esc_html_e( 'برندها', 'pousta' ); ?></button>
					<button type="button" data-drawer="pousta-routine" aria-controls="pousta-routine" aria-expanded="false"><?php esc_html_e( 'روتین پوست', 'pousta' ); ?></button>
						<?php
						if ( $pousta_journal ) :
							?>
							<a href="<?php echo esc_url( $pousta_journal ); ?>"><?php esc_html_e( 'مجله پوستا', 'pousta' ); ?></a><?php endif; ?>
						<?php
						if ( pousta_about_url() ) :
							?>
							<a href="<?php echo esc_url( pousta_about_url() ); ?>"><?php esc_html_e( 'درباره و تماس', 'pousta' ); ?></a><?php endif; ?>
								<?php endif; ?>
			</nav>
			<form class="shell-search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<label class="screen-reader-text" for="pousta-search"><?php esc_html_e( 'جستجوی محصول', 'pousta' ); ?></label>
				<input id="pousta-search" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'جستجوی محصول…', 'pousta' ); ?>">
				<?php
				if ( function_exists( 'WC' ) ) :
					?>
					<input type="hidden" name="post_type" value="product"><?php endif; ?>
				<button type="submit" aria-label="<?php esc_attr_e( 'جستجو', 'pousta' ); ?>"><?php pousta_icon( 'search' ); ?></button>
			</form>
			<button class="shell-icon mobile-catalog" type="button" data-drawer="pousta-catalog" aria-controls="pousta-catalog" aria-expanded="false" aria-label="<?php esc_attr_e( 'دسته‌بندی محصولات', 'pousta' ); ?>"><?php pousta_icon( 'grid' ); ?></button>
		</div>
	</div>
</header>
<?php if ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) : ?>
<div id="main-content" class="container" tabindex="-1">
<?php else : ?>
<main id="main-content" class="container">
<?php endif; ?>

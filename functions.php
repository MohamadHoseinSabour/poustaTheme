<?php
/**
 * Theme setup and assets.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

require_once get_template_directory() . '/inc/admin/catalog.php';
require_once get_template_directory() . '/inc/admin/catalog-screen.php';
require_once get_template_directory() . '/inc/admin/settings.php';
require_once get_template_directory() . '/inc/admin/settings-screen.php';
require_once get_template_directory() . '/inc/storefront.php';
require_once get_template_directory() . '/inc/catalog.php';
require_once get_template_directory() . '/inc/recommendations.php';
require_once get_template_directory() . '/inc/quiz.php';
require_once get_template_directory() . '/inc/routine.php';
require_once get_template_directory() . '/inc/routine-cart.php';
require_once get_template_directory() . '/inc/product.php';
require_once get_template_directory() . '/inc/home.php';
require_once get_template_directory() . '/inc/checkout.php';
require_once get_template_directory() . '/inc/phone.php';
require_once get_template_directory() . '/inc/sms-melipayamak.php';
require_once get_template_directory() . '/inc/sms-events.php';
require_once get_template_directory() . '/inc/admin/sms-screen.php';
require_once get_template_directory() . '/inc/otp.php';
require_once get_template_directory() . '/inc/consultation.php';
require_once get_template_directory() . '/inc/admin/consultation-screen.php';
require_once get_template_directory() . '/inc/account.php';
require_once get_template_directory() . '/inc/wishlist.php';
require_once get_template_directory() . '/inc/editorial.php';
require_once get_template_directory() . '/inc/admin/editorial.php';
require_once get_template_directory() . '/inc/seo.php';

/** Register core theme support. */
function pousta_setup() {
	load_theme_textdomain( 'pousta', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo' );
	add_theme_support( 'woocommerce' );
	register_nav_menus(
		array(
			'primary' => __( 'Primary menu', 'pousta' ),
			'footer'  => __( 'Footer menu', 'pousta' ),
		)
	);
}
add_action( 'after_setup_theme', 'pousta_setup' );

/** Preload the critical local body font weight and disable unused core emoji assets. */
function pousta_head_assets() {
	printf(
		'<link rel="preload" href="%s" as="font" type="font/woff" crossorigin>' . "\n",
		esc_url( get_template_directory_uri() . '/assets/fonts/YekanBakh-Regular.woff' )
	);
}
add_action( 'wp_head', 'pousta_head_assets', 2 );

remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

/** Enqueue the local foundation stylesheet. */
function pousta_enqueue_assets() {
	$theme_version = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'pousta-base', get_template_directory_uri() . '/assets/css/base.css', array(), $theme_version );
	wp_enqueue_style( 'pousta-shell', get_template_directory_uri() . '/assets/css/shell.css', array( 'pousta-base' ), $theme_version );
	wp_enqueue_script(
		'pousta-drawers',
		get_template_directory_uri() . '/assets/js/drawers.js',
		array(),
		$theme_version,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
}
add_action( 'wp_enqueue_scripts', 'pousta_enqueue_assets' );

/** Warn administrators when the required shop plugin is unavailable. */
function pousta_woocommerce_notice() {
	if ( class_exists( 'WooCommerce' ) || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	?>
	<div class="notice notice-warning"><p><?php esc_html_e( 'برای امکانات فروشگاه پوستا، ووکامرس باید فعال باشد.', 'pousta' ); ?></p></div>
	<?php
}
add_action( 'admin_notices', 'pousta_woocommerce_notice' );

<?php
/** Administrator-triggered catalog reconciliation.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

/** Register the Pousta settings entry point. */
function pousta_admin_menu() {
	add_menu_page( 'تنظیمات پوستا', 'تنظیمات پوستا', 'manage_options', 'pousta-settings', 'pousta_catalog_screen', 'dashicons-admin-generic' );
}
add_action( 'admin_menu', 'pousta_admin_menu' );

/** Render the setup action, with status from this administrator's last run. */
function pousta_catalog_screen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'دسترسی مجاز نیست.', 'pousta' ) );
	}
	$messages = get_transient( 'pousta_catalog_' . get_current_user_id() );
	delete_transient( 'pousta_catalog_' . get_current_user_id() );
	?>
	<div class="wrap" dir="rtl">
		<h1><?php esc_html_e( 'تنظیمات پوستا', 'pousta' ); ?></h1>
		<?php pousta_settings_screen(); ?>
		<?php if ( is_array( $messages ) ) : ?>
			<div class="notice notice-info"><ul>
				<?php foreach ( $messages as $message ) : ?>
					<li><?php echo esc_html( $message ); ?></li>
				<?php endforeach; ?>
			</ul></div>
		<?php endif; ?>
		<h2><?php esc_html_e( 'دسته‌ها و ویژگی‌های فروشگاه', 'pousta' ); ?></h2>
		<p><?php esc_html_e( 'گزینه‌های اولیه ووکامرس را بدون تغییر محتوای موجود آماده کنید. ممکن است اجرای دوباره برای ساخت گزینه‌های ویژگی لازم باشد.', 'pousta' ); ?></p>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<input type="hidden" name="action" value="pousta_catalog_setup">
			<?php wp_nonce_field( 'pousta_catalog_setup' ); ?>
			<?php submit_button( 'آماده‌سازی دسته‌ها و ویژگی‌ها' ); ?>
		</form>
	</div>
	<?php
}

/** Verify authorization before any store data mutation. */
function pousta_catalog_setup_action() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'دسترسی مجاز نیست.', 'pousta' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'pousta_catalog_setup' );
	$messages = pousta_reconcile_catalog();
	if ( empty( $messages ) ) {
		$messages[] = 'ساختار اولیه بررسی شد و مورد معوقی وجود ندارد.';
	}
	set_transient( 'pousta_catalog_' . get_current_user_id(), $messages, 60 );
	wp_safe_redirect( admin_url( 'admin.php?page=pousta-settings' ) );
	exit;
}
add_action( 'admin_post_pousta_catalog_setup', 'pousta_catalog_setup_action' );

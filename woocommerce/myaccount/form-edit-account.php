<?php
/** Native WC account details without a customer password form.
 *
 * @package Pousta
 * @version 10.5.0
 */

defined( 'ABSPATH' ) || exit;
$user = wp_get_current_user();
do_action( 'woocommerce_before_edit_account_form' );
?>
<form class="woocommerce-EditAccountForm edit-account" action="" method="post" <?php do_action( 'woocommerce_edit_account_form_tag' ); ?>>
	<?php do_action( 'woocommerce_edit_account_form_start' ); ?>
	<p class="woocommerce-form-row form-row form-row-first"><label for="account_first_name"><?php esc_html_e( 'نام', 'pousta' ); ?> <span aria-hidden="true">*</span></label><input type="text" name="account_first_name" id="account_first_name" autocomplete="given-name" value="<?php echo esc_attr( $user->first_name ); ?>" required></p>
	<p class="woocommerce-form-row form-row form-row-last"><label for="account_last_name"><?php esc_html_e( 'نام خانوادگی', 'pousta' ); ?> <span aria-hidden="true">*</span></label><input type="text" name="account_last_name" id="account_last_name" autocomplete="family-name" value="<?php echo esc_attr( $user->last_name ); ?>" required></p>
	<p class="woocommerce-form-row form-row form-row-wide"><label for="account_display_name"><?php esc_html_e( 'نام نمایشی', 'pousta' ); ?> <span aria-hidden="true">*</span></label><input type="text" name="account_display_name" id="account_display_name" value="<?php echo esc_attr( $user->display_name ); ?>" required></p>
	<p class="woocommerce-form-row form-row form-row-wide"><label for="account_email"><?php esc_html_e( 'ایمیل', 'pousta' ); ?> <span aria-hidden="true">*</span></label><input type="email" name="account_email" id="account_email" autocomplete="email" value="<?php echo esc_attr( $user->user_email ); ?>" required></p>
	<p><?php esc_html_e( 'شماره ورود تأییدشده از شماره تماس ارسال جداست. برای تغییر شماره ورود با پشتیبانی تماس بگیرید.', 'pousta' ); ?></p>
	<?php do_action( 'woocommerce_edit_account_form_fields' ); ?>
	<?php do_action( 'woocommerce_edit_account_form' ); ?>
	<p><?php wp_nonce_field( 'save_account_details', 'save-account-details-nonce' ); ?><button type="submit" class="woocommerce-Button button" name="save_account_details" value="<?php esc_attr_e( 'ذخیره تغییرات', 'pousta' ); ?>"><?php esc_html_e( 'ذخیره تغییرات', 'pousta' ); ?></button><input type="hidden" name="action" value="save_account_details"></p>
	<?php do_action( 'woocommerce_edit_account_form_end' ); ?>
</form>
<?php do_action( 'woocommerce_after_edit_account_form' ); ?>

<?php
/**
 * Footer.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;
?>
<?php if ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) : ?>
</div>
<?php else : ?>
</main>
<?php endif; ?>
<?php
$pousta_footer  = pousta_get_settings( 'footer' );
$pousta_contact = pousta_get_settings( 'contact' );
$pousta_shop    = pousta_wc_page_url( 'shop' );
$pousta_cart    = pousta_wc_page_url( 'cart' );
$pousta_account = pousta_wc_page_url( 'myaccount' );
?>
<footer class="site-footer"><div class="container">
	<div class="footer-intro"><strong class="footer-brand"><?php bloginfo( 'name' ); ?></strong>
	<?php
	if ( ! empty( $pousta_footer['copy'] ) ) :
		?>
		<p><?php echo esc_html( $pousta_footer['copy'] ); ?></p><?php endif; ?></div>
	<div class="footer-columns">
		<section><h2><?php esc_html_e( 'فروشگاه', 'pousta' ); ?></h2>
		<?php
		if ( $pousta_shop ) :
			?>
			<a href="<?php echo esc_url( $pousta_shop ); ?>"><?php esc_html_e( 'مشاهده محصولات', 'pousta' ); ?></a><?php endif; ?>
			<?php
			if ( $pousta_cart ) :
				?>
			<a href="<?php echo esc_url( $pousta_cart ); ?>"><?php esc_html_e( 'سبد خرید', 'pousta' ); ?></a><?php endif; ?></section>
		<section><h2><?php esc_html_e( 'پوستا', 'pousta' ); ?></h2><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'صفحه اصلی', 'pousta' ); ?></a>
		<a href="<?php echo esc_url( pousta_journal_url() ); ?>"><?php esc_html_e( 'مجله پوستا', 'pousta' ); ?></a>
		<?php
		if ( pousta_about_url() ) :
			?>
			<a href="<?php echo esc_url( pousta_about_url() ); ?>"><?php esc_html_e( 'درباره و تماس', 'pousta' ); ?></a><?php endif; ?>
		<?php
		if ( get_privacy_policy_url() ) :
			?>
			<a href="<?php echo esc_url( get_privacy_policy_url() ); ?>"><?php esc_html_e( 'حریم خصوصی', 'pousta' ); ?></a><?php endif; ?>
		</section>
		<section><h2><?php esc_html_e( 'خدمات مشتریان', 'pousta' ); ?></h2>
		<?php if ( $pousta_account ) : ?>
			<a href="<?php echo esc_url( $pousta_account ); ?>"><?php esc_html_e( 'حساب کاربری', 'pousta' ); ?></a>
		<?php endif; ?>
		<?php if ( pousta_about_url() ) : ?>
			<a href="<?php echo esc_url( pousta_about_url() . '#consultation' ); ?>"><?php esc_html_e( 'درخواست مشاوره', 'pousta' ); ?></a>
		<?php endif; ?>
		<?php $pousta_faq = pousta_get_settings( 'faq' ); ?>
		<?php
		$pousta_faq_items = ! empty( $pousta_faq['items'] ) && is_array( $pousta_faq['items'] ) ? array_filter(
			$pousta_faq['items'],
			static function ( $item ) {
				return ! empty( $item['question'] ) && ! empty( $item['answer'] );
			}
		) : array();
		?>
		<?php if ( pousta_home_enabled( 'faq' ) && $pousta_faq_items ) : ?>
			<a href="<?php echo esc_url( home_url( '/#faq' ) ); ?>"><?php esc_html_e( 'پرسش‌های متداول', 'pousta' ); ?></a>
		<?php endif; ?>
		</section>
		<?php
		if ( ! empty( $pousta_contact['phone'] ) || ! empty( $pousta_contact['hours'] ) || ! empty( $pousta_contact['address'] ) ) :
			?>
			<section><h2><?php esc_html_e( 'راه‌های ارتباط', 'pousta' ); ?></h2>
			<?php
			foreach ( array( 'phone', 'hours', 'address' ) as $pousta_key ) :
				if ( ! empty( $pousta_contact[ $pousta_key ] ) ) :
					?>
		<p><?php echo esc_html( $pousta_contact[ $pousta_key ] ); ?></p>
					<?php
			endif;
endforeach;
			?>
</section><?php endif; ?>
	</div>
	<?php
	if ( ! empty( $pousta_contact['social'] ) && is_array( $pousta_contact['social'] ) ) :
		?>
		<div class="footer-social">
		<?php
		foreach ( $pousta_contact['social'] as $pousta_social ) :
			if ( empty( $pousta_social['url'] ) || empty( $pousta_social['label'] ) ) {
				continue; }
			?>
	<a href="<?php echo esc_url( $pousta_social['url'] ); ?>"><?php echo esc_html( $pousta_social['label'] ); ?></a><?php endforeach; ?></div><?php endif; ?>
	<?php
	if ( has_nav_menu( 'footer' ) ) :
		?>
		<nav aria-label="<?php esc_attr_e( 'پیوندهای پاورقی', 'pousta' ); ?>">
		<?php
		wp_nav_menu(
			array(
				'theme_location' => 'footer',
				'container'      => false,
				'depth'          => 1,
			)
		);
		?>
		</nav><?php endif; ?>
	<?php
	if ( ! empty( $pousta_footer['badges'] ) && is_array( $pousta_footer['badges'] ) ) :
		?>
		<div class="footer-badges">
		<?php
		foreach ( $pousta_footer['badges'] as $pousta_badge ) :
			if ( empty( $pousta_badge['image'] ) || empty( $pousta_badge['url'] ) ) {
				continue; }
			?>
	<a href="<?php echo esc_url( $pousta_badge['url'] ); ?>"><?php echo wp_get_attachment_image( (int) $pousta_badge['image'], 'thumbnail', false, array( 'alt' => isset( $pousta_badge['alt'] ) ? $pousta_badge['alt'] : '' ) ); ?></a><?php endforeach; ?></div><?php endif; ?>
	<?php pousta_demo_image_credits(); ?>
	<p class="footer-bottom">&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?></p>
</div></footer>
<?php get_template_part( 'template-parts/storefront/navigation' ); ?>
<?php wp_footer(); ?>
</body>
</html>

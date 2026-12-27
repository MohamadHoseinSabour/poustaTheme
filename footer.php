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
	<div class="footer-intro">
		<div class="footer-intro-top">
		<?php
		$pousta_footer_logo_id = (int) get_theme_mod( 'custom_logo' );
		if ( ! $pousta_footer_logo_id ) {
			$pousta_identity       = pousta_get_settings( 'identity' );
			$pousta_footer_logo_id = ! empty( $pousta_identity['logotype'] ) ? (int) $pousta_identity['logotype'] : 0;
		}
		if ( $pousta_footer_logo_id && wp_attachment_is_image( $pousta_footer_logo_id ) ) :
			?>
			<a class="footer-brand-link" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"><?php echo wp_get_attachment_image( $pousta_footer_logo_id, 'medium', false, array( 'class' => 'footer-brand-logo' ) ); ?></a>
		<?php else : ?>
			<strong class="footer-brand"><?php bloginfo( 'name' ); ?></strong>
		<?php endif; ?>
			<button class="footer-scroll-top" type="button" data-scroll-top aria-label="<?php esc_attr_e( 'بازگشت به بالا', 'pousta' ); ?>"><?php pousta_icon( 'arrow' ); ?><span><?php esc_html_e( 'بازگشت به بالا', 'pousta' ); ?></span></button>
		</div>
	<?php
	if ( ! empty( $pousta_footer['copy'] ) ) :
		?>
		<p><?php echo esc_html( $pousta_footer['copy'] ); ?></p><?php endif; ?></div>
	<div class="footer-columns">
		<details class="footer-group" name="pousta-footer-acc" open>
			<summary><?php esc_html_e( 'لینک‌های مهم', 'pousta' ); ?></summary>
			<div class="footer-group-body">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'صفحه اصلی', 'pousta' ); ?></a>
				<?php if ( $pousta_shop ) : ?>
					<a href="<?php echo esc_url( $pousta_shop ); ?>"><?php esc_html_e( 'مشاهده محصولات', 'pousta' ); ?></a>
				<?php endif; ?>
				<?php if ( $pousta_cart ) : ?>
					<a href="<?php echo esc_url( $pousta_cart ); ?>"><?php esc_html_e( 'سبد خرید', 'pousta' ); ?></a>
				<?php endif; ?>
				<a href="<?php echo esc_url( pousta_journal_url() ); ?>"><?php esc_html_e( 'مجله پوستا', 'pousta' ); ?></a>
			</div>
		</details>
		<details class="footer-group" name="pousta-footer-acc">
			<summary><?php esc_html_e( 'پوستا', 'pousta' ); ?></summary>
			<div class="footer-group-body">
				<?php if ( pousta_about_url() ) : ?>
					<a href="<?php echo esc_url( pousta_about_url() ); ?>"><?php esc_html_e( 'درباره و تماس', 'pousta' ); ?></a>
				<?php endif; ?>
				<a href="<?php echo esc_url( home_url( '/#our-story' ) ); ?>"><?php esc_html_e( 'داستان پوستا', 'pousta' ); ?></a>
				<?php if ( get_privacy_policy_url() ) : ?>
					<a href="<?php echo esc_url( get_privacy_policy_url() ); ?>"><?php esc_html_e( 'حریم خصوصی', 'pousta' ); ?></a>
				<?php endif; ?>
			</div>
		</details>
		<details class="footer-group" name="pousta-footer-acc">
			<summary><?php esc_html_e( 'خدمات مشتریان', 'pousta' ); ?></summary>
			<div class="footer-group-body">
				<?php if ( $pousta_account ) : ?>
					<a href="<?php echo esc_url( $pousta_account ); ?>"><?php esc_html_e( 'حساب کاربری', 'pousta' ); ?></a>
				<?php endif; ?>
				<?php if ( pousta_about_url() ) : ?>
					<a href="<?php echo esc_url( pousta_about_url() . '#consultation' ); ?>"><?php esc_html_e( 'درخواست مشاوره', 'pousta' ); ?></a>
				<?php endif; ?>
				<?php
				$pousta_faq       = pousta_get_settings( 'faq' );
				$pousta_faq_items = ! empty( $pousta_faq['items'] ) && is_array( $pousta_faq['items'] ) ? array_filter(
					$pousta_faq['items'],
					static function ( $item ) {
						return ! empty( $item['question'] ) && ! empty( $item['answer'] );
					}
				) : array();
				if ( pousta_home_enabled( 'faq' ) && $pousta_faq_items ) :
					?>
					<a href="<?php echo esc_url( home_url( '/#faq' ) ); ?>"><?php esc_html_e( 'پرسش‌های متداول', 'pousta' ); ?></a>
				<?php endif; ?>
			</div>
		</details>
		<?php if ( ! empty( $pousta_contact['phone'] ) || ! empty( $pousta_contact['hours'] ) || ! empty( $pousta_contact['address'] ) ) : ?>
			<details class="footer-group" name="pousta-footer-acc">
				<summary><?php esc_html_e( 'راه‌های ارتباط', 'pousta' ); ?></summary>
				<div class="footer-group-body">
					<?php
					foreach ( array( 'phone', 'hours', 'address' ) as $pousta_key ) :
						if ( ! empty( $pousta_contact[ $pousta_key ] ) ) :
							?>
							<p><?php echo esc_html( $pousta_contact[ $pousta_key ] ); ?></p>
							<?php
						endif;
					endforeach;
					?>
				</div>
			</details>
		<?php endif; ?>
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
		<section class="footer-trust" aria-label="<?php esc_attr_e( 'نماد اطمینان', 'pousta' ); ?>">
			<h3 class="footer-trust-title"><?php esc_html_e( 'نماد اطمینان', 'pousta' ); ?></h3>
			<div class="footer-badges">
			<?php
			foreach ( $pousta_footer['badges'] as $pousta_badge ) :
				if ( empty( $pousta_badge['image'] ) || ! wp_attachment_is_image( (int) $pousta_badge['image'] ) ) {
					continue;
				}
				$pousta_badge_img = wp_get_attachment_image(
					(int) $pousta_badge['image'],
					'full',
					false,
					array(
						'alt'     => isset( $pousta_badge['alt'] ) ? $pousta_badge['alt'] : '',
						'loading' => 'lazy',
					)
				);
				if ( ! empty( $pousta_badge['url'] ) ) :
					?>
					<a class="footer-badge" href="<?php echo esc_url( $pousta_badge['url'] ); ?>"><?php echo $pousta_badge_img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core wp_get_attachment_image() output. ?></a>
				<?php else : ?>
					<span class="footer-badge"><?php echo $pousta_badge_img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core wp_get_attachment_image() output. ?></span>
					<?php
				endif;
			endforeach;
			?>
			</div>
		</section>
	<?php endif; ?>
	<div class="footer-bottom">
		<p class="footer-designer"><a href="https://mohamadhoseinsabour.github.io/myResume/" rel="nofollow noopener noreferrer" target="_blank"><?php esc_html_e( 'طراحی و اجرا محمدحسین صبور', 'pousta' ); ?></a></p>
		<p class="footer-copyright">&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?></p>
	</div>
</div></footer>
<?php get_template_part( 'template-parts/storefront/navigation' ); ?>
<?php wp_footer(); ?>
</body>
</html>

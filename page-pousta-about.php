<?php
/** Native about and contact page, backed by existing Pousta settings.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;
get_header();
if ( post_password_required() ) {
	while ( have_posts() ) {
		the_post();
		the_content(); }
	get_footer();
	return;
}
$contact = pousta_get_settings( 'contact' );
$home    = pousta_get_settings( 'homepage' );
$faq     = pousta_get_settings( 'faq' );
$media   = pousta_get_settings( 'media' );
foreach ( array( 'phone', 'hours', 'address', 'about', 'institute', 'mission', 'values', 'quality_process' ) as $field ) {
	if ( isset( $contact[ $field ] ) && ! is_string( $contact[ $field ] ) ) {
		unset( $contact[ $field ] ); }
}
foreach ( array( 'support', 'consultation' ) as $field ) {
	if ( isset( $home[ $field ] ) && ! is_string( $home[ $field ] ) ) {
		unset( $home[ $field ] ); }
}
$phone            = ! empty( $contact['phone'] ) && is_string( $contact['phone'] ) ? preg_replace( '/[^0-9+]/', '', pousta_ascii_digits( $contact['phone'] ) ) : '';
$contact['team']  = array_values(
	array_filter(
		is_array( $contact['team'] ?? null ) ? $contact['team'] : array(),
		static function ( $member ) {
			return is_array( $member ) && ! empty( $member['name'] ) && is_string( $member['name'] );
		}
	)
);
$faq['items']     = array_values(
	array_filter(
		is_array( $faq['items'] ?? null ) ? $faq['items'] : array(),
		static function ( $item ) {
			return is_array( $item ) && ! empty( $item['question'] ) && is_string( $item['question'] ) && ! empty( $item['answer'] ) && is_string( $item['answer'] );
		}
	)
);
$media['gallery'] = array_values(
	array_filter(
		is_array( $media['gallery'] ?? null ) ? $media['gallery'] : array(),
		static function ( $item ) {
			$id = is_array( $item ) ? absint( $item['image'] ?? 0 ) : 0;
			return $id && wp_attachment_is_image( $id ) && is_file( (string) get_attached_file( $id ) );
		}
	)
);
?>
<div class="about-page container">
	<nav aria-label="<?php esc_attr_e( 'مسیر صفحه', 'pousta' ); ?>"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'خانه', 'pousta' ); ?></a> / <?php esc_html_e( 'درباره و تماس', 'pousta' ); ?></nav>
	<h1><?php the_title(); ?></h1>
	<?php
	if ( 'page-about-pousta' === get_post_meta( get_the_ID(), '_pousta_demo_key', true ) ) :
		?>
		<p><?php esc_html_e( 'این برگه در محیط توسعه با محتوای نمایشی آماده شده است.', 'pousta' ); ?></p><?php endif; ?>
	<?php
	while ( have_posts() ) :
		the_post(); if ( get_the_content() ) :
			?>
		<div class="about-copy"><?php the_content(); ?></div>
			<?php
endif;
endwhile;
	?>
	<?php
	if ( ! empty( $contact['about'] ) ) :
		?>
		<section id="story" class="about-section about-split"><div><h2><?php esc_html_e( 'داستان پوستا', 'pousta' ); ?></h2><p><?php echo esc_html( $contact['about'] ); ?></p></div>
		<?php
		if ( ! empty( $home['story_image'] ) ) {
				pousta_home_image( (int) $home['story_image'], 'large', array( 'loading' => 'lazy' ) ); }
		?>
</section><?php endif; ?>
	<?php
	foreach ( array(
		'mission'         => 'مأموریت ما',
		'values'          => 'ارزش‌های ما',
		'quality_process' => 'فرایند بررسی اصالت و کیفیت',
	) as $field => $label ) :
		?>
		<?php if ( ! empty( $contact[ $field ] ) ) : ?>
			<section class="about-section"><h2><?php echo esc_html( $label ); ?></h2><p><?php echo nl2br( esc_html( $contact[ $field ] ) ); ?></p></section>
		<?php endif; ?>
	<?php endforeach; ?>
	<?php
	if ( ! empty( $contact['institute'] ) ) :
		?>
		<section id="institute" class="about-section about-olive"><div class="about-split"><div><h2><?php esc_html_e( 'معرفی مجموعه', 'pousta' ); ?></h2><p><?php echo esc_html( $contact['institute'] ); ?></p></div>
		<?php
		if ( ! empty( $home['institute_image'] ) ) {
				pousta_home_image( (int) $home['institute_image'], 'large', array( 'loading' => 'lazy' ) ); }
		?>
</div></section><?php endif; ?>
	<?php
	if ( ! empty( $contact['team'] ) ) :
		?>
		<section id="team" class="about-section"><h2><?php esc_html_e( 'آشنایی با مجموعه', 'pousta' ); ?></h2><div class="about-team">
		<?php
		foreach ( array_slice( $contact['team'], 0, 20 ) as $member ) :
			?>
	<article>
			<?php
			if ( ! empty( $member['photo'] ) ) {
				pousta_home_image( (int) $member['photo'], 'medium', array( 'loading' => 'lazy' ) ); }
			?>
<h3><?php echo esc_html( $member['name'] ); ?></h3>
			<?php
			if ( ! empty( $member['role'] ) && is_string( $member['role'] ) ) :
				?>
		<p><?php echo esc_html( $member['role'] ); ?></p><?php endif; ?>
			<?php
			if ( ! empty( $member['bio'] ) && is_string( $member['bio'] ) ) :
				?>
	<p><?php echo esc_html( $member['bio'] ); ?></p><?php endif; ?></article><?php endforeach; ?></div></section><?php endif; ?>
	<section id="contact" class="about-section about-sand"><h2><?php esc_html_e( 'تماس و پشتیبانی', 'pousta' ); ?></h2>
		<?php
		if ( ! empty( $home['support'] ) ) :
			?>
			<p><?php echo esc_html( $home['support'] ); ?></p><?php endif; ?>
		<?php
		if ( $phone && preg_match( '/^\+?[0-9]{7,15}$/D', $phone ) ) :
			?>
			<p><a href="<?php echo esc_url( 'tel:' . $phone ); ?>"><?php echo esc_html( $contact['phone'] ); ?></a></p><?php endif; ?>
		<?php
		foreach ( array( 'hours', 'address' ) as $field ) :
			if ( ! empty( $contact[ $field ] ) ) :
				?>
			<p><?php echo esc_html( $contact[ $field ] ); ?></p>
				<?php
endif;
endforeach;
		?>
		<?php
		if ( ! empty( $contact['social'] ) && is_array( $contact['social'] ) ) :
			?>
			<div class="about-links">
			<?php
			foreach ( $contact['social'] as $social ) :
				if ( ! is_array( $social ) || empty( $social['url'] ) || ! is_string( $social['url'] ) || empty( $social['label'] ) || ! is_string( $social['label'] ) || ! wp_http_validate_url( $social['url'] ) ) {
					continue; }
				?>
	<a href="<?php echo esc_url( $social['url'] ); ?>"><?php echo esc_html( $social['label'] ); ?></a><?php endforeach; ?></div><?php endif; ?>
		<div id="consultation"><h3><?php esc_html_e( 'درخواست مشاوره', 'pousta' ); ?></h3>
		<?php
		if ( pousta_consultation_intro( $home['consultation'] ?? '' ) ) :
			?>
			<p><?php echo esc_html( pousta_consultation_intro( $home['consultation'] ) ); ?></p><?php endif; ?>
		<p><?php esc_html_e( 'برای هماهنگی تماس، اطلاعات زیر را وارد کنید. از ارسال اطلاعات حساس پزشکی خودداری کنید.', 'pousta' ); ?></p>
		<?php pousta_consultation_form(); ?></div>
	</section>
	<?php
	if ( ! empty( $faq['items'] ) ) :
		?>
		<section id="faq" class="about-section"><h2><?php esc_html_e( 'پرسش‌های متداول', 'pousta' ); ?></h2>
		<?php
		foreach ( array_slice( $faq['items'], 0, 20 ) as $item ) :
			?>
	<details><summary><?php echo esc_html( $item['question'] ); ?></summary><p><?php echo esc_html( $item['answer'] ); ?></p></details><?php endforeach; ?></section><?php endif; ?>
	<?php
	if ( ! empty( $media['gallery'] ) ) :
		?>
		<section id="gallery" class="about-section"><h2><?php esc_html_e( 'گالری', 'pousta' ); ?></h2><div class="about-gallery">
		<?php
		foreach ( array_slice( $media['gallery'], 0, 12 ) as $entry ) :
			if ( empty( $entry['image'] ) || ! wp_attachment_is_image( (int) $entry['image'] ) || ! is_file( (string) get_attached_file( (int) $entry['image'] ) ) ) {
				continue; }
			?>
	<figure><?php pousta_home_image( (int) $entry['image'], 'medium_large', array( 'loading' => 'lazy' ) ); ?>
			<?php
			if ( ! empty( $entry['caption'] ) ) :
				?>
		<figcaption><?php echo esc_html( $entry['caption'] ); ?></figcaption><?php endif; ?></figure><?php endforeach; ?></div></section><?php endif; ?>
</div>
<?php
get_footer();

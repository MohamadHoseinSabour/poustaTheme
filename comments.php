<?php
/** Native comments without external avatars.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;
if ( post_password_required() ) {
	return; }
?>
<section id="comments"><h2><?php esc_html_e( 'دیدگاه‌ها', 'pousta' ); ?></h2>
	<?php
	if ( have_comments() ) :
		?>
		<ol>
		<?php
		wp_list_comments(
			array(
				'avatar_size' => 0,
				'style'       => 'ol',
				'short_ping'  => true,
			)
		);
		?>
		</ol><?php the_comments_pagination(); ?><?php endif; ?>
	<?php
	if ( comments_open() ) {
		comment_form();
	} else {
		echo '<p>' . esc_html__( 'دیدگاه‌ها بسته هستند.', 'pousta' ) . '</p>'; }
	?>
</section>

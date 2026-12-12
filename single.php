<?php
/** Native single article.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$article = get_post();
	$locked  = post_password_required();
	$content = apply_filters( 'the_content', get_the_content() );
	$toc     = array();
	if ( ! $locked ) {
		$index   = 0;
		$content = preg_replace_callback(
			'~<h([23])\b([^>]*)>(.*?)</h\1\s*>~isu',
			static function ( $matches ) use ( &$toc, &$index, $article ) {
				$title = trim( wp_strip_all_tags( $matches[3] ) );
				if ( '' === $title ) {
					return $matches[0]; }
				++$index;
				$id    = 'pousta-toc-' . $article->ID . '-' . $index;
				$toc[] = array(
					'id'    => $id,
					'title' => $title,
				);
				return '<span id="' . esc_attr( $id ) . '"></span>' . $matches[0];
			},
			$content
		);
	}
	?>
	<article <?php post_class( 'editorial-wrap' ); ?>>
		<nav aria-label="<?php esc_attr_e( 'مسیر صفحه', 'pousta' ); ?>"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'خانه', 'pousta' ); ?></a> / <a href="<?php echo esc_url( pousta_journal_url() ); ?>"><?php esc_html_e( 'مجله پوستا', 'pousta' ); ?></a></nav>
		<h1><?php the_title(); ?></h1><p class="editorial-meta"><?php echo esc_html( get_the_author() ); ?> · <?php echo esc_html( get_the_date() ); ?>
		<?php
		if ( ! $locked ) :
			?>
			· <?php echo esc_html( sprintf( /* translators: %s: estimated minutes. */ __( 'زمان تقریبی مطالعه: %s دقیقه', 'pousta' ), number_format_i18n( max( 1, (int) ceil( mb_strlen( wp_strip_all_tags( strip_shortcodes( $article->post_content ) ) ) / 1000 ) ) ) ) ); ?><?php endif; ?></p>
		<?php
		if ( ! $locked && has_post_thumbnail() ) {
			the_post_thumbnail( 'large' ); }
		?>
		<?php
		if ( $toc ) :
			?>
			<nav class="editorial-toc" aria-label="<?php esc_attr_e( 'فهرست مقاله', 'pousta' ); ?>"><h2><?php esc_html_e( 'آنچه در این مقاله می‌خوانید', 'pousta' ); ?></h2><ol>
			<?php
			foreach ( $toc as $entry ) :
				?>
			<li><a href="#<?php echo esc_attr( $entry['id'] ); ?>"><?php echo esc_html( $entry['title'] ); ?></a></li><?php endforeach; ?></ol></nav><?php endif; ?>
		<div class="editorial-prose"><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Native filtered post content. ?></div>
		<?php
		if ( ! $locked ) :
			?>
			<?php the_tags( '<div class="editorial-chips">', ' ', '</div>' ); ?><p><?php echo esc_html( get_the_author_meta( 'description' ) ); ?></p>
			<nav aria-label="<?php esc_attr_e( 'نوشته‌های مجاور', 'pousta' ); ?>">
			<?php
			foreach ( array( get_previous_post(), get_next_post() ) as $adjacent ) :
				if ( $adjacent && 'publish' === $adjacent->post_status && '' === $adjacent->post_password ) :
					?>
				<a href="<?php echo esc_url( get_permalink( $adjacent ) ); ?>"><?php echo esc_html( get_the_title( $adjacent ) ); ?></a>
					<?php
endif;
endforeach;
			?>
			</nav><?php endif; ?>
		<?php
		if ( comments_open() || get_comments_number() ) {
			comments_template(); }
		?>
	</article>
	<?php
	if ( ! $locked ) {
		$related = new WP_Query(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'has_password'        => false,
				'posts_per_page'      => 3,
				'post__not_in'        => array( get_the_ID() ),
				'category__in'        => wp_get_post_categories( get_the_ID() ),
				'ignore_sticky_posts' => true,
			)
		);
		if ( $related->posts && wp_get_post_categories( get_the_ID() ) ) {
			echo '<section class="editorial-wrap"><h2>' . esc_html__( 'نوشته‌های مرتبط', 'pousta' ) . '</h2><div class="editorial-grid">';
			foreach ( $related->posts as $related_post ) {
				pousta_editorial_card( $related_post ); }
			echo '</div></section>';
		}
	}
endwhile;
get_footer();

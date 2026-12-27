<?php
/**
 * Fallback template.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;
get_header();
if ( have_posts() ) :
	while ( have_posts() ) :
		the_post();
		?>
		<article <?php post_class(); ?>>
			<?php if ( is_singular() ) : ?>
				<h1><?php the_title(); ?></h1>
			<?php else : ?>
				<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
			<?php endif; ?>
			<?php the_content(); ?>
		</article>
		<?php
	endwhile;
	the_posts_pagination();
else :
	?>
	<p><?php esc_html_e( 'محتوایی یافت نشد.', 'pousta' ); ?></p>
	<?php
endif;
get_footer();

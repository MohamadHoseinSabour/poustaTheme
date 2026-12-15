<?php
/** Native editorial routes and bounded queries.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

/** Register a query-based magazine route without changing reading settings.
 *
 * @param array $vars Public query variables.
 * @return array Query variables.
 */
function pousta_editorial_query_vars( $vars ) {
	$vars[] = 'pousta_journal';
	return $vars;
}
add_filter( 'query_vars', 'pousta_editorial_query_vars' );

/** Select the editorial template before front-page.php can replace it.
 *
 * @param string $template Current template.
 * @return string Selected template.
 */
function pousta_editorial_template( $template ) {
	if ( pousta_is_journal_request() || is_category() || is_tag() ) {
		return get_template_directory() . '/journal.php';
	}
	return $template;
}
add_filter( 'template_include', 'pousta_editorial_template', 99 );

/** Keep native taxonomy pagination aligned with the magazine's six-item pages.
 *
 * @param WP_Query $query Native query.
 */
function pousta_editorial_native_archive_query( $query ) {
	if ( ! is_admin() && $query->is_main_query() && ( $query->is_category() || $query->is_tag() ) ) {
		$query->set( 'posts_per_page', 6 );
		$query->set( 'has_password', false );
	}
}
add_action( 'pre_get_posts', 'pousta_editorial_native_archive_query' );

/** Whether this is the explicitly requested root magazine, never a singular route.
 *
 * @return bool True for the intended magazine route.
 */
function pousta_is_journal_request() {
	$value = get_query_var( 'pousta_journal' );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only route disambiguation.
	$explicit_object = isset( $_GET['p'] ) || isset( $_GET['page_id'] ) || isset( $_GET['attachment_id'] ) || isset( $_GET['pagename'] );
	return is_scalar( $value ) && '1' === (string) $value && ! $explicit_object && ! is_preview() && ! is_search() && ! is_archive() && ! is_404() && ( is_home() || is_front_page() ) && ( ! is_singular() || is_front_page() );
}

/** Enqueue editorial styles on magazine and posts. */
function pousta_editorial_assets() {
	if ( pousta_is_journal_request() || is_category() || is_tag() || is_singular( 'post' ) ) {
		wp_enqueue_style( 'pousta-editorial', get_template_directory_uri() . '/assets/css/editorial.css', array( 'pousta-shell' ), wp_get_theme()->get( 'Version' ) );
	}
}
add_action( 'wp_enqueue_scripts', 'pousta_editorial_assets' );

/** Render a real public article card.
 *
 * @param WP_Post $post Article.
 * @param array   $image_attrs Optional thumbnail attributes.
 */
function pousta_editorial_card( $post, $image_attrs = array() ) {
	?>
	<article class="editorial-card">
		<?php
		if ( has_post_thumbnail( $post ) ) :
			?>
			<a href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php echo get_the_post_thumbnail( $post, 'medium_large', $image_attrs ); ?></a><?php endif; ?>
		<div><p class="editorial-meta"><?php echo esc_html( get_the_date( '', $post ) ); ?></p><h2><a href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a></h2><p><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $post->post_excerpt ? $post->post_excerpt : strip_shortcodes( $post->post_content ) ), 25 ) ); ?></p><a href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php esc_html_e( 'ادامه مطلب', 'pousta' ); ?></a></div>
	</article>
	<?php
}

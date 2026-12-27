<?php
/** Native editorial routes and bounded queries.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

/** Register query vars for the magazine route without changing reading settings.
 *
 * @param array $vars Public query variables.
 * @return array Query variables.
 */
function pousta_editorial_query_vars( $vars ) {
	$vars[] = 'pousta_journal';
	$vars[] = 'journal_page';
	return $vars;
}
add_filter( 'query_vars', 'pousta_editorial_query_vars' );

/** Add clean English /journal/ rewrite rules and flush on theme version change. */
function pousta_editorial_rewrite_rules() {
	add_rewrite_rule( '^journal/page/([0-9]{1,})/?$', 'index.php?pousta_journal=1&journal_page=$matches[1]', 'top' );
	add_rewrite_rule( '^journal/?$', 'index.php?pousta_journal=1', 'top' );
}
add_action( 'init', 'pousta_editorial_rewrite_rules', 10 );

/** Redirect legacy ?pousta_journal=1 URLs to clean /journal/ when pretty permalinks are enabled. */
function pousta_editorial_redirect_legacy_journal() {
	if ( is_admin() || ! get_option( 'permalink_structure' ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only redirect from legacy URL.
	$journal_flag = isset( $_GET['pousta_journal'] ) && is_string( $_GET['pousta_journal'] ) ? sanitize_text_field( wp_unslash( $_GET['pousta_journal'] ) ) : '';
	if ( '1' !== $journal_flag ) {
		return;
	}
	// Preserve clean pagination only when no legacy search/filter prevents a safe canonical redirect.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL building.
	$page = isset( $_GET['journal_page'] ) ? absint( $_GET['journal_page'] ) : 0;
	$args = array();
	foreach ( array( 'journal_search', 'journal_category', 'journal_tag' ) as $param ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL building.
		if ( isset( $_GET[ $param ] ) && is_string( $_GET[ $param ] ) && '' !== $_GET[ $param ] ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL building.
			$args[ $param ] = sanitize_text_field( wp_unslash( $_GET[ $param ] ) );
		}
	}
	$target = $page > 1 ? home_url( '/journal/page/' . $page . '/' ) : home_url( '/journal/' );
	if ( $args ) {
		$target = add_query_arg( $args, $target );
	}
	wp_safe_redirect( $target, 301 );
	exit;
}
add_action( 'template_redirect', 'pousta_editorial_redirect_legacy_journal', 1 );

/** Set clean document title for the /journal/ archive.
 *
 * @param array<string,string> $parts Title parts.
 * @return array<string,string> Updated title parts.
 */
function pousta_editorial_document_title( $parts ) {
	if ( pousta_is_journal_request() ) {
		$parts['title'] = __( 'مجله پوستا', 'pousta' );
	}
	return $parts;
}
add_filter( 'document_title_parts', 'pousta_editorial_document_title' );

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

<?php
/** Magazine archive, using native published post queries.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;
get_header();
// Read-only filters, never used as SQL fragments.
$journal_search   = isset( $_GET['journal_search'] ) && is_string( $_GET['journal_search'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_GET['journal_search'] ) ), 0, 120 ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$journal_category = isset( $_GET['journal_category'] ) && is_scalar( $_GET['journal_category'] ) ? min( 1000000, absint( $_GET['journal_category'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$journal_tag      = isset( $_GET['journal_tag'] ) && is_scalar( $_GET['journal_tag'] ) ? min( 1000000, absint( $_GET['journal_tag'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$journal_page     = get_query_var( 'journal_page' ) ? min( 10000, max( 1, absint( get_query_var( 'journal_page' ) ) ) ) : ( isset( $_GET['journal_page'] ) && is_scalar( $_GET['journal_page'] ) ? min( 10000, max( 1, absint( $_GET['journal_page'] ) ) ) : max( 1, (int) get_query_var( 'paged' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( is_category() ) {
	$journal_category = get_queried_object_id(); }
if ( is_tag() ) {
	$journal_tag = get_queried_object_id(); }
$args = array(
	'post_type'           => 'post',
	'post_status'         => 'publish',
	'has_password'        => false,
	'posts_per_page'      => 6,
	'paged'               => $journal_page,
	's'                   => $journal_search,
	'cat'                 => $journal_category,
	'tag_id'              => $journal_tag,
	'ignore_sticky_posts' => true,
);
if ( is_category() ) {
	$args['cat'] = get_queried_object_id(); }
if ( is_tag() ) {
	$args['tag_id'] = get_queried_object_id(); }
$query      = new WP_Query( $args );
$categories = get_categories( array( 'hide_empty' => true ) );
$tags       = get_tags(
	array(
		'hide_empty' => true,
		'number'     => 20,
	)
);
?>
<section class="editorial-wrap">
	<nav aria-label="<?php esc_attr_e( 'مسیر صفحه', 'pousta' ); ?>"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'خانه', 'pousta' ); ?></a> / <?php esc_html_e( 'مجله پوستا', 'pousta' ); ?></nav>
	<h1><?php esc_html_e( 'مجله آگاهی و مراقبت پوستا', 'pousta' ); ?></h1><p><?php esc_html_e( 'نوشته‌هایی درباره مراقبت روزانه و محصولات پوست.', 'pousta' ); ?></p>
	<form class="editorial-search" method="get" action="<?php echo esc_url( pousta_journal_url() ); ?>">
	<?php if ( ! get_option( 'permalink_structure' ) ) : ?>
		<input type="hidden" name="pousta_journal" value="1">
	<?php endif; ?>
	<?php
	if ( $journal_category ) :
		?>
		<input type="hidden" name="journal_category" value="<?php echo esc_attr( $journal_category ); ?>"><?php endif; ?>
		<?php
		if ( $journal_tag ) :
			?>
		<input type="hidden" name="journal_tag" value="<?php echo esc_attr( $journal_tag ); ?>"><?php endif; ?><label for="journal-search"><?php esc_html_e( 'جستجو در مقالات', 'pousta' ); ?></label><input id="journal-search" name="journal_search" type="search" maxlength="120" value="<?php echo esc_attr( $journal_search ); ?>" placeholder="<?php esc_attr_e( 'عنوان یا موضوع مقاله…', 'pousta' ); ?>"><button type="submit"><?php esc_html_e( 'جستجو', 'pousta' ); ?></button>
		<?php
		if ( $journal_search || $journal_category || $journal_tag ) :
			?>
			<a href="<?php echo esc_url( pousta_journal_url() ); ?>"><?php esc_html_e( 'پاک کردن فیلترها', 'pousta' ); ?></a><?php endif; ?></form>
	<details class="editorial-category-filter" <?php echo $journal_category ? 'open' : ''; ?>><summary><?php esc_html_e( 'دسته‌های نوشته', 'pousta' ); ?></summary><nav class="editorial-chips" aria-label="<?php esc_attr_e( 'دسته‌های نوشته', 'pousta' ); ?>"><a href="<?php echo esc_url( pousta_journal_url() ); ?>"><?php esc_html_e( 'همه نوشته‌ها', 'pousta' ); ?></a>
	<?php
	foreach ( $categories as $journal_term ) :
		?>
		<a <?php echo $journal_category === $journal_term->term_id ? 'aria-current="page"' : ''; ?> href="
		<?php
		echo esc_url(
			add_query_arg(
				array_filter(
					array(
						'journal_search' => $journal_search,
						'journal_tag'    => $journal_tag,
					)
				),
				get_category_link( $journal_term )
			)
		);
		?>
				"><?php echo esc_html( $journal_term->name ); ?></a><?php endforeach; ?></nav></details>
	<p><?php echo esc_html( sprintf( /* translators: %s: number of matching articles. */ __( '%s نوشته', 'pousta' ), number_format_i18n( $query->found_posts ) ) ); ?></p>
	<?php
	if ( $query->have_posts() ) :
		?>
		<?php $show_featured = 1 === $journal_page && '' === $journal_search && ! is_category() && ! is_tag() && ! $journal_category && ! $journal_tag; ?>
		<?php if ( $show_featured ) : ?>
			<section class="editorial-featured"><h2><?php esc_html_e( 'نوشته برگزیده', 'pousta' ); ?></h2><?php pousta_editorial_card( $query->posts[0] ); ?></section>
		<?php endif; ?>
		<?php if ( count( $query->posts ) > ( $show_featured ? 1 : 0 ) ) : ?>
		<h2><?php esc_html_e( 'تازه‌ترین نوشته‌ها', 'pousta' ); ?></h2>
		<div class="editorial-grid">
			<?php
			foreach ( $query->posts as $journal_index => $journal_post ) {
				if ( 0 === $journal_index && $show_featured ) {
					continue; }
				pousta_editorial_card( $journal_post ); }
			?>
</div>
		<?php endif; ?>
		<?php
		$journal_filter_args = array_filter(
			array(
				'journal_search'   => $journal_search,
				'journal_category' => $journal_category,
				'journal_tag'      => $journal_tag,
			)
		);
		$journal_base        = get_option( 'permalink_structure' ) && ! is_category() && ! is_tag()
			? add_query_arg( $journal_filter_args, home_url( '/journal/page/%#%/' ) )
			: add_query_arg( 'journal_page', '%#%' );
		echo wp_kses_post(
			paginate_links(
				array(
					'base'    => $journal_base,
					'format'  => '',
					'current' => $journal_page,
					'total'   => $query->max_num_pages,
				)
			)
		);
		?>
		<?php
	else :
		?>
		<p><?php esc_html_e( 'نوشته‌ای مطابق جستجوی شما پیدا نشد.', 'pousta' ); ?></p><a href="<?php echo esc_url( pousta_journal_url() ); ?>"><?php esc_html_e( 'مشاهده همه نوشته‌ها', 'pousta' ); ?></a><?php endif; ?>
	<?php
	if ( $tags && ! is_wp_error( $tags ) ) :
		?>
		<section><h2><?php esc_html_e( 'برچسب‌ها', 'pousta' ); ?></h2><div class="editorial-chips">
		<?php
		foreach ( $tags as $journal_term ) :
			?>
		<a <?php echo $journal_tag === $journal_term->term_id ? 'aria-current="page"' : ''; ?> href="
			<?php
			echo esc_url(
				add_query_arg(
					array_filter(
						array(
							'journal_search'   => $journal_search,
							'journal_category' => $journal_category,
						)
					),
					get_tag_link( $journal_term )
				)
			);
			?>
			"><?php echo esc_html( $journal_term->name ); ?></a><?php endforeach; ?></div></section><?php endif; ?>
</section>
<?php
get_footer();

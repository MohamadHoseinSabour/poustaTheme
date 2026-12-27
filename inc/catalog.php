<?php
/** Native WooCommerce catalog integration.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

/** Allowlisted catalog filters. */
function pousta_catalog_dimensions() {
	return array(
		'pousta_category'   => array( 'product_cat', 'دسته‌بندی' ),
		'pousta_brand'      => array( 'product_brand', 'برند' ),
		'pousta_skin'       => array( 'pa_skin-type', 'نوع پوست' ),
		'pousta_concern'    => array( 'pa_skin-concern', 'نیاز پوست' ),
		'pousta_ingredient' => array( 'pa_active-ingredient', 'ترکیبات مؤثر' ),
	);
}

/** Read a bounded scalar GET value. Catalog filters are public and read-only.
 *
 * @param string $key Parameter name.
 * @return string Raw bounded value.
 */
function pousta_catalog_get( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only catalog filters.
	$value = isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
	return strlen( $value ) <= 80 ? $value : '';
}

/** Reject malformed sort inputs before WooCommerce reads the main query.
 *
 * @param WP_Query $query Main query.
 */
function pousta_catalog_normalize_sort( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! function_exists( 'wc_get_page_id' ) ) {
		return;
	}
	$is_catalog = $query->is_post_type_archive( 'product' ) || $query->is_tax( get_object_taxonomies( 'product' ) ) || ( $query->is_search() && 'product' === $query->get( 'post_type' ) ) || (int) $query->get( 'page_id' ) === wc_get_page_id( 'shop' );
	if ( ! $is_catalog ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only sorting.
	if ( isset( $_GET['orderby'] ) && '' === pousta_catalog_get( 'orderby' ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Discard malformed sort input.
		unset( $_GET['orderby'] );
	}
}
add_action( 'pre_get_posts', 'pousta_catalog_normalize_sort', 9 );

/** Apply allowlisted filters to the native main product query.
 *
 * @param WP_Query $query WooCommerce main product query.
 */
function pousta_catalog_query( $query ) {
	$tax_query = array(
		'relation' => 'AND',
		(array) $query->get( 'tax_query' ),
	);
	foreach ( pousta_catalog_dimensions() as $key => $definition ) {
		$raw = pousta_catalog_get( $key );
		if ( ! ctype_digit( $raw ) || strlen( $raw ) > 10 || ! taxonomy_exists( $definition[0] ) ) {
			continue;
		}
		$term = get_term( (int) $raw, $definition[0] );
		if ( $term && ! is_wp_error( $term ) ) {
			$term_ids = array( $term->term_id );
			if ( 'pousta_skin' === $key && '1' === pousta_catalog_get( 'pousta_quiz_match' ) ) {
				$all_skin = get_term_by( 'slug', 'suitable-all', 'pa_skin-type' );
				if ( $all_skin instanceof WP_Term ) {
					$term_ids[] = $all_skin->term_id;
				}
			}
			$tax_query[] = array(
				'taxonomy'         => $definition[0],
				'field'            => 'term_id',
				'terms'            => $term_ids,
				'include_children' => true,
			);
		}
	}
	// Broad quiz preferences can span two explicitly tagged concerns.
	$care_terms = array(
		'hydration'  => array( 'hydration', 'barrier-care' ),
		'brightness' => array( 'brightness', 'sun-protection' ),
	);
	$care       = pousta_catalog_get( 'pousta_care' );
	if ( isset( $care_terms[ $care ] ) ) {
		$tax_query[] = array(
			'taxonomy' => 'pa_skin-concern',
			'field'    => 'slug',
			'terms'    => $care_terms[ $care ],
		);
	}
	if ( '1' === pousta_catalog_get( 'pousta_stock' ) ) {
		$visibility  = wc_get_product_visibility_term_ids();
		$tax_query[] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'term_taxonomy_id',
			'terms'    => array( $visibility['outofstock'] ),
			'operator' => 'NOT IN',
		);
	}
	$query->set( 'tax_query', $tax_query );
	$query->set( 'has_password', false );
	// Native WC price lookup is authoritative; discard malformed or unbounded values before its SQL filter runs.
	foreach ( array( 'min_price', 'max_price' ) as $key ) {
		$value = pousta_catalog_get( $key );
		if ( '' === $value || ! preg_match( '/^\d{1,10}(?:\.\d{1,2})?$/D', $value ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only price filter.
			unset( $_GET[ $key ] );
		}
	}
}
add_action( 'woocommerce_product_query', 'pousta_catalog_query' );

/** Render shared card within native WC loop, retaining the native hook lifecycle. */
function pousta_catalog_card() {
	global $product;
	if ( $product instanceof WC_Product ) {
		get_template_part( 'template-parts/product/card', null, array( 'product' => $product ) );
	}
}

/** Identify only native catalog contexts, not single product pages. */
function pousta_is_catalog_view() {
	return function_exists( 'is_woocommerce' ) && ( is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) ) );
}

/** Enqueue catalog styles only on catalog and product-search views. */
function pousta_catalog_assets() {
	if ( pousta_is_catalog_view() ) {
		wp_enqueue_style( 'pousta-catalog', get_template_directory_uri() . '/assets/css/catalog.css', array( 'pousta-shell' ), wp_get_theme()->get( 'Version' ) );
	}
}
add_action( 'wp_enqueue_scripts', 'pousta_catalog_assets' );

/** Scope catalog styles to archive and product-search views.
 *
 * @param string[] $classes Existing body classes.
 * @return string[] Body classes.
 */
function pousta_catalog_body_class( $classes ) {
	if ( pousta_is_catalog_view() ) {
		$classes[] = 'pousta-catalog-page';
	}
	return $classes;
}
add_filter( 'body_class', 'pousta_catalog_body_class' );

/** Adapt only the native product loop, leaving third-party hooks in place. */
function pousta_catalog_hooks() {
	if ( ! pousta_is_catalog_view() ) {
		return;
	}
	remove_action( 'woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10 );
	remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
	remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10 );
	remove_action( 'woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title', 10 );
	remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5 );
	remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10 );
	remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5 );
	remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
	add_action( 'woocommerce_before_shop_loop_item', 'pousta_catalog_card', 10 );
	remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
	add_action( 'woocommerce_before_shop_loop', 'pousta_catalog_ordering', 30 );
	add_action( 'woocommerce_shop_loop_header', 'pousta_catalog_header_open', 5 );
	add_action( 'woocommerce_shop_loop_header', 'pousta_catalog_categories', 20 );
	add_action( 'woocommerce_shop_loop_header', 'pousta_catalog_header_close', 30 );
	add_filter( 'woocommerce_page_title', 'pousta_catalog_title' );
	add_action( 'woocommerce_before_shop_loop', 'pousta_catalog_prime', 1 );
	add_action( 'woocommerce_before_shop_loop', 'pousta_catalog_toolbar_open', 14 );
	add_action( 'woocommerce_before_shop_loop', 'pousta_catalog_filter_trigger', 15 );
	add_action( 'woocommerce_before_shop_loop', 'pousta_catalog_toolbar_close', 31 );
	add_action( 'woocommerce_no_products_found', 'pousta_catalog_filter_trigger', 5 );
	remove_action( 'woocommerce_no_products_found', 'wc_no_products_found', 10 );
	add_action( 'woocommerce_no_products_found', 'pousta_catalog_empty', 10 );
	add_action( 'wp_footer', 'pousta_catalog_filter_dialog', 5 );
}
add_action( 'wp', 'pousta_catalog_hooks' );

/** Batch-prime brand terms for products in the current native catalog loop. */
function pousta_catalog_prime() {
	global $wp_query;
	if ( empty( $wp_query->posts ) || ! is_array( $wp_query->posts ) ) {
		return; }
	$ids = array_values( array_filter( array_map( 'absint', wp_list_pluck( $wp_query->posts, 'ID' ) ) ) );
	if ( $ids ) {
		update_object_term_cache( $ids, 'product' );
	}
}

/** Open the aligned catalog toolbar container. */
function pousta_catalog_toolbar_open() {
	echo '<div class="catalog-toolbar">';
}

/** Close the aligned catalog toolbar container. */
function pousta_catalog_toolbar_close() {
	echo '</div>';
}

/** Render native WooCommerce ordering with its visible label. */
function pousta_catalog_ordering() {
	woocommerce_catalog_ordering( array( 'useLabel' => true ) );
}

/** Add a concise, context-specific catalog title.
 *
 * @param string $title WooCommerce title.
 * @return string Display title.
 */
function pousta_catalog_title( $title ) {
	return is_shop() && ! is_search() ? __( 'تمام محصولات مراقبت از پوست', 'pousta' ) : $title;
}

/** Wrap native archive header and descriptions in the reference panel. */
function pousta_catalog_header_open() {
	echo '<div class="catalog-heading"><span class="catalog-eyebrow">' . esc_html__( 'فروشگاه پوستا', 'pousta' ) . '</span>';
}

/** Close the reference panel after native header and category navigation. */
function pousta_catalog_header_close() {
	echo '</div>';
}

/** Real top-level category links plus contextual child pills when browsing a category. */
function pousta_catalog_categories() {
	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'parent'     => 0,
			'number'     => 20,
		)
	);
	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return;
	}
	$current_cat = is_tax( 'product_cat' ) ? get_queried_object() : null;
	$active_root = $current_cat instanceof WP_Term ? ( $current_cat->parent ? get_term( $current_cat->parent, 'product_cat' ) : $current_cat ) : null;
	$subterms    = array();
	if ( $current_cat instanceof WP_Term ) {
		$children = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
				'parent'     => $current_cat->term_id,
				'number'     => 20,
			)
		);
		if ( ! is_wp_error( $children ) && $children ) {
			$subterms = $children;
		} elseif ( $current_cat->parent ) {
			$siblings = get_terms(
				array(
					'taxonomy'   => 'product_cat',
					'hide_empty' => true,
					'parent'     => $current_cat->parent,
					'number'     => 20,
				)
			);
			if ( ! is_wp_error( $siblings ) && $siblings ) {
				$subterms = $siblings;
			}
		}
	}
	echo '<p class="catalog-intro">' . esc_html__( 'محصولات مراقبت پوست را بر اساس دسته‌بندی، نوع پوست و نیازتان پیدا کنید.', 'pousta' ) . '</p>';
	echo '<nav class="catalog-categories" aria-label="' . esc_attr__( 'دسته‌بندی محصولات', 'pousta' ) . '">';
	printf( '<a href="%s" %s>%s</a>', esc_url( pousta_wc_page_url( 'shop' ) ), is_shop() && ! is_search() ? 'aria-current="page"' : '', esc_html__( 'همه محصولات', 'pousta' ) );
	foreach ( $terms as $term ) {
		$link = get_term_link( $term );
		if ( ! is_wp_error( $link ) ) {
			$is_current = $current_cat instanceof WP_Term && ( $term->term_id === $current_cat->term_id || ( $active_root instanceof WP_Term && $term->term_id === $active_root->term_id ) );
			printf( '<a href="%s" %s>%s</a>', esc_url( $link ), $is_current ? 'aria-current="page"' : '', esc_html( $term->name ) );
		}
	}
	echo '</nav>';
	if ( $subterms ) {
		echo '<nav class="catalog-categories catalog-subcategories" aria-label="' . esc_attr__( 'زیردسته‌ها', 'pousta' ) . '">';
		foreach ( $subterms as $sub ) {
			$link = get_term_link( $sub );
			if ( ! is_wp_error( $link ) ) {
				printf( '<a href="%s" %s>%s</a>', esc_url( $link ), is_tax( 'product_cat', $sub->term_id ) ? 'aria-current="page"' : '', esc_html( $sub->name ) );
			}
		}
		echo '</nav>';
	}
}

/** Render filter entry point and no-JS access. */
function pousta_catalog_filter_trigger() {
	$labels      = array();
	$care_labels = array(
		'hydration'  => 'آبرسانی و مراقبت از سد پوستی',
		'brightness' => 'شفافیت و محافظت آفتاب',
	);
	$care        = pousta_catalog_get( 'pousta_care' );
	if ( isset( $care_labels[ $care ] ) ) {
		$labels[] = $care_labels[ $care ];
	}
	foreach ( pousta_catalog_dimensions() as $key => $definition ) {
		$value = pousta_catalog_get( $key );
		if ( ctype_digit( $value ) && strlen( $value ) <= 10 && taxonomy_exists( $definition[0] ) ) {
			$term = get_term( (int) $value, $definition[0] );
			if ( $term && ! is_wp_error( $term ) ) {
				$labels[] = $term->name; }
		}
	}
	foreach ( array(
		'min_price' => 'از قیمت',
		'max_price' => 'تا قیمت',
	) as $key => $label ) {
		$value = pousta_catalog_get( $key );
		if ( '' !== $value ) {
			$labels[] = $label . ' ' . $value; }
	}
	if ( '1' === pousta_catalog_get( 'pousta_stock' ) ) {
		$labels[] = 'فقط موجود'; }
	if ( $labels ) {
		printf( '<p class="catalog-active">%s: %s</p>', esc_html__( 'فیلترهای فعال', 'pousta' ), esc_html( implode( ' · ', $labels ) ) );
	}
	echo '<button class="catalog-filter-button" type="button" data-drawer="pousta-filters" aria-controls="pousta-filters" aria-expanded="false">' . esc_html__( 'فیلتر محصولات', 'pousta' ) . '</button>';
	echo '<noscript><style>.catalog-filter-button{display:none}</style><details><summary>' . esc_html__( 'فیلتر محصولات', 'pousta' ) . '</summary>';
	pousta_catalog_filter_form( 'fallback' );
	echo '</details></noscript>';
}

/** Distinguish an empty catalog context from an empty filtered result. */
function pousta_catalog_empty() {
	$filtered = is_search();
	foreach ( array_merge( array_keys( pousta_catalog_dimensions() ), array( 'min_price', 'max_price', 'pousta_stock', 'pousta_care' ) ) as $key ) {
		$filtered = $filtered || '' !== pousta_catalog_get( $key );
	}
	$message = $filtered ? 'محصولی با این انتخاب‌ها پیدا نشد. فیلترها را تغییر دهید یا حذف کنید.' : 'در این بخش هنوز محصولی برای نمایش وجود ندارد.';
	printf( '<p class="woocommerce-info">%s <a href="%s">%s</a></p>', esc_html( $message ), esc_url( pousta_catalog_base_url() ), esc_html__( 'مشاهده محصولات', 'pousta' ) );
}

/** Current base URL, retaining archive or search context but excluding filters and pagination. */
function pousta_catalog_base_url() {
	if ( is_product_taxonomy() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$link = get_term_link( $term );
			if ( ! is_wp_error( $link ) ) {
				return $link;
			}
		}
	}
	return is_search() ? home_url( '/' ) : pousta_wc_page_url( 'shop' );
}

/** Render one catalog filter form.
 *
 * @param string $prefix Unique element ID prefix.
 */
function pousta_catalog_filter_form( $prefix ) {
	$base = pousta_catalog_base_url();
	?>
	<form class="catalog-filter-form" method="get" action="<?php echo esc_url( $base ); ?>">
		<?php if ( in_array( pousta_catalog_get( 'pousta_care' ), array( 'hydration', 'brightness' ), true ) ) : ?>
			<input type="hidden" name="pousta_care" value="<?php echo esc_attr( pousta_catalog_get( 'pousta_care' ) ); ?>">
		<?php endif; ?>
		<?php if ( '1' === pousta_catalog_get( 'pousta_quiz_match' ) ) : ?>
			<input type="hidden" name="pousta_quiz_match" value="1">
		<?php endif; ?>
		<?php if ( is_search() ) : ?>
			<input type="hidden" name="s" value="<?php echo esc_attr( get_search_query() ); ?>"><input type="hidden" name="post_type" value="product">
		<?php endif; ?>
		<?php
		foreach ( pousta_catalog_dimensions() as $key => $definition ) {
			if ( ! taxonomy_exists( $definition[0] ) || is_tax( $definition[0] ) ) {
				continue;
			}
			$terms = get_terms(
				array(
					'taxonomy'   => $definition[0],
					'hide_empty' => true,
					'number'     => 100,
				)
			);
			if ( is_wp_error( $terms ) || empty( $terms ) ) {
				continue;
			}
			$id = $prefix . '-' . $key;
			printf( '<label for="%s">%s</label><select id="%s" name="%s"><option value="">%s</option>', esc_attr( $id ), esc_html( $definition[1] ), esc_attr( $id ), esc_attr( $key ), esc_html__( 'همه', 'pousta' ) );
			foreach ( $terms as $term ) {
				printf( '<option value="%s" %s>%s</option>', esc_attr( (string) $term->term_id ), selected( pousta_catalog_get( $key ), (string) $term->term_id, false ), esc_html( $term->name ) );
			}
			echo '</select>';
		}
		foreach ( array(
			'min_price' => 'کمترین قیمت',
			'max_price' => 'بیشترین قیمت',
		) as $key => $label ) {
			printf( '<label for="%1$s-%2$s">%3$s</label><input id="%1$s-%2$s" type="number" min="0" max="9999999999" step="0.01" name="%2$s" value="%4$s">', esc_attr( $prefix ), esc_attr( $key ), esc_html( $label ), esc_attr( pousta_catalog_get( $key ) ) );
		}
		?>
		<label class="catalog-stock"><input type="checkbox" name="pousta_stock" value="1" <?php checked( pousta_catalog_get( 'pousta_stock' ), '1' ); ?>> <?php esc_html_e( 'فقط کالاهای موجود', 'pousta' ); ?></label>
		<?php $orderby = pousta_catalog_get( 'orderby' ); if ( in_array( $orderby, array( 'menu_order', 'date', 'price', 'price-desc', 'popularity', 'rating', 'relevance' ), true ) ) : ?>
			<input type="hidden" name="orderby" value="<?php echo esc_attr( $orderby ); ?>">
		<?php endif; ?>
		<button class="catalog-apply" type="submit"><?php esc_html_e( 'اعمال فیلترها', 'pousta' ); ?></button>
		<a href="
		<?php
		echo esc_url(
			is_search() ? add_query_arg(
				array(
					's'         => get_search_query(),
					'post_type' => 'product',
				),
				$base
			) : $base
		);
		?>
		"><?php esc_html_e( 'حذف فیلترها', 'pousta' ); ?></a>
	</form>
	<?php
}

/** Reuse the shared accessible dialog controller. */
function pousta_catalog_filter_dialog() {
	?>
	<dialog class="pousta-drawer pousta-drawer--end" id="pousta-filters" aria-labelledby="pousta-filters-title">
		<div class="drawer-head"><h2 id="pousta-filters-title"><?php esc_html_e( 'فیلتر محصولات', 'pousta' ); ?></h2><button type="button" data-close-drawer aria-label="<?php esc_attr_e( 'بستن', 'pousta' ); ?>"><?php pousta_icon( 'close' ); ?></button></div>
		<div class="drawer-body">
		<?php pousta_catalog_filter_form( 'drawer' ); ?>
		</div>
	</dialog>
	<?php
}

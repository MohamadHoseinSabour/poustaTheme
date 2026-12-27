<?php
/** Lightweight native SEO metadata, canonical tags, robots rules and JSON-LD.
 *
 * Yields cleanly if a dedicated SEO plugin (Yoast, Rank Math, AIOSEO, SEOPress)
 * is active so duplicate meta tags or schemas are never emitted.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

/** Whether a dedicated SEO plugin manages head metadata and schemas.
 *
 * @return bool True when an external SEO plugin is active.
 */
function pousta_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}

/** Whether the current catalog URL carries filter, price, stock or sort parameters.
 *
 * @return bool True on faceted/filtered URLs that should consolidate canonicals.
 */
function pousta_seo_is_filtered_catalog() {
	if ( ! function_exists( 'pousta_is_catalog_view' ) || ! pousta_is_catalog_view() ) {
		return false;
	}
	$keys = array( 'pousta_category', 'pousta_brand', 'pousta_skin', 'pousta_concern', 'pousta_ingredient', 'pousta_care', 'pousta_quiz_match', 'pousta_stock', 'min_price', 'max_price', 'orderby' );
	foreach ( $keys as $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only SEO state check.
		if ( isset( $_GET[ $key ] ) && '' !== $_GET[ $key ] ) {
			return true;
		}
	}
	return false;
}

/** Compute the clean canonical URL for the current view.
 *
 * @return string Absolute canonical URL or empty string.
 */
function pousta_seo_canonical_url() {
	if ( is_404() || is_search() ) {
		return '';
	}
	if ( function_exists( 'pousta_is_journal_request' ) && pousta_is_journal_request() ) {
		$page = absint( get_query_var( 'journal_page' ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination state.
		if ( ! $page && isset( $_GET['journal_page'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination state.
			$page = absint( wp_unslash( $_GET['journal_page'] ) );
		}
		$page = max( 1, $page );
		if ( get_option( 'permalink_structure' ) ) {
			return $page > 1 ? home_url( '/journal/page/' . $page . '/' ) : home_url( '/journal/' );
		}
		return $page > 1 ? add_query_arg( 'journal_page', $page, pousta_journal_url() ) : pousta_journal_url();
	}
	if ( is_front_page() ) {
		return home_url( '/' );
	}
	if ( function_exists( 'is_shop' ) && is_shop() ) {
		$shop = pousta_wc_page_url( 'shop' );
		if ( $shop ) {
			$paged = max( 1, (int) get_query_var( 'paged' ) );
			return $paged > 1 && get_option( 'permalink_structure' ) ? user_trailingslashit( untrailingslashit( $shop ) . '/page/' . $paged ) : $shop;
		}
	}
	if ( is_tax() || is_category() || is_tag() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$link = get_term_link( $term );
			if ( ! is_wp_error( $link ) ) {
				$paged = max( 1, (int) get_query_var( 'paged' ) );
				return $paged > 1 && get_option( 'permalink_structure' ) ? user_trailingslashit( untrailingslashit( $link ) . '/page/' . $paged ) : $link;
			}
		}
	}
	if ( is_singular() ) {
		$link = get_permalink( get_queried_object_id() );
		return is_string( $link ) ? $link : '';
	}
	return '';
}

/** Build a concise plain-text meta description for the current view.
 *
 * @return string Description capped around 160 characters.
 */
function pousta_seo_description() {
	$text = '';
	if ( function_exists( 'pousta_is_journal_request' ) && pousta_is_journal_request() ) {
		$text = 'مجله آموزشی پوستا؛ راهنماهای ساده و کاربردی درباره روتین مراقبت پوست، شناخت ترکیبات و انتخاب محصولات مناسب.';
	} elseif ( is_front_page() ) {
		$identity = pousta_get_settings( 'identity' );
		$text     = ! empty( $identity['tagline'] ) ? (string) $identity['tagline'] : (string) get_bloginfo( 'description' );
		if ( '' === trim( $text ) ) {
			$text = 'فروشگاه تخصصی محصولات مراقبت از پوست پوستا؛ انتخاب آگاهانه بر اساس نوع پوست، نیاز و روتین روزانه.';
		}
	} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
		$text = 'مشاهده و فیلتر تمامی محصولات مراقبت پوست فروشگاه پوستا بر اساس دسته‌بندی، نوع پوست، نیاز و محدوده قیمت.';
	} elseif ( is_tax() || is_category() || is_tag() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$text = '' !== trim( $term->description ) ? $term->description : sprintf( 'مشاهده محصولات و مطالب دسته %s در پوستا.', $term->name );
		}
	} elseif ( is_singular() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post && '' === $post->post_password ) {
			$raw  = '' !== trim( $post->post_excerpt ) ? $post->post_excerpt : strip_shortcodes( $post->post_content );
			$text = wp_strip_all_tags( $raw );
		}
		if ( '' === trim( $text ) && is_page( array( 'about', 'pousta-about' ) ) ) {
			$contact = pousta_get_settings( 'contact' );
			$text    = ! empty( $contact['about'] ) && is_string( $contact['about'] )
				? $contact['about']
				: 'آشنایی با فروشگاه تخصصی مراقبت از پوست پوستا، تیم مشاوره و راه‌های ارتباط و پشتیبانی.';
		}
	}
	$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $text ) ) );
	return mb_substr( $text, 0, 160 );
}

/** Append a term and its ancestors to a breadcrumb trail.
 *
 * @param array<int,array{name:string,url:string}> $items Existing items.
 * @param WP_Term                                  $term  Leaf taxonomy term.
 * @return array<int,array{name:string,url:string}> Updated items.
 */
function pousta_seo_append_term_trail( $items, $term ) {
	foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $ancestor_id ) {
		$anc = get_term( (int) $ancestor_id, $term->taxonomy );
		if ( $anc instanceof WP_Term ) {
			$link    = get_term_link( $anc );
			$items[] = array(
				'name' => $anc->name,
				'url'  => ! is_wp_error( $link ) ? $link : '',
			);
		}
	}
	$link    = get_term_link( $term );
	$items[] = array(
		'name' => $term->name,
		'url'  => ! is_wp_error( $link ) ? $link : '',
	);
	return $items;
}

/** Build structured breadcrumb items matching the live hierarchy.
 *
 * @return array<int,array{name:string,url:string}> Ordered trail items.
 */
function pousta_seo_breadcrumb_items() {
	$items = array(
		array(
			'name' => 'خانه',
			'url'  => home_url( '/' ),
		),
	);
	if ( function_exists( 'pousta_is_journal_request' ) && pousta_is_journal_request() ) {
		$items[] = array(
			'name' => 'مجله پوستا',
			'url'  => pousta_journal_url(),
		);
		return $items;
	}
	if ( is_category() || is_tag() ) {
		$items[] = array(
			'name' => 'مجله پوستا',
			'url'  => pousta_journal_url(),
		);
		$term    = get_queried_object();
		return $term instanceof WP_Term ? pousta_seo_append_term_trail( $items, $term ) : $items;
	}
	if ( is_singular( 'post' ) ) {
		$items[] = array(
			'name' => 'مجله پوستا',
			'url'  => pousta_journal_url(),
		);
		$cats    = get_the_category();
		if ( ! empty( $cats ) ) {
			$items = pousta_seo_append_term_trail( $items, $cats[0] );
		}
		$items[] = array(
			'name' => get_the_title(),
			'url'  => (string) get_permalink(),
		);
		return $items;
	}
	if ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) {
		$shop = pousta_wc_page_url( 'shop' );
		if ( $shop ) {
			$items[] = array(
				'name' => 'فروشگاه',
				'url'  => $shop,
			);
		}
		if ( is_product_taxonomy() ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term ) {
				$items = pousta_seo_append_term_trail( $items, $term );
			}
		} elseif ( is_product() ) {
			$terms = get_the_terms( get_the_ID(), 'product_cat' );
			if ( is_array( $terms ) && $terms ) {
				$deepest = $terms[0];
				$depth   = -1;
				foreach ( $terms as $candidate ) {
					$d = count( get_ancestors( $candidate->term_id, 'product_cat', 'taxonomy' ) );
					if ( $d > $depth ) {
						$depth   = $d;
						$deepest = $candidate;
					}
				}
				$items = pousta_seo_append_term_trail( $items, $deepest );
			}
			$items[] = array(
				'name' => get_the_title(),
				'url'  => (string) get_permalink(),
			);
		}
		return $items;
	}
	if ( is_page() && ! is_front_page() ) {
		$items[] = array(
			'name' => get_the_title(),
			'url'  => (string) get_permalink(),
		);
		return $items;
	}
	return array();
}

/** Prevent duplicate core canonical tag on views managed by Pousta SEO. */
function pousta_seo_remove_core_canonical() {
	if ( ! pousta_seo_plugin_active() ) {
		remove_action( 'wp_head', 'rel_canonical' );
	}
}
add_action( 'init', 'pousta_seo_remove_core_canonical', 20 );

/** Adjust wp_robots cleanly for filtered catalog views and search without breaking blog_public.
 *
 * @param array<string,bool|string> $robots Existing directives.
 * @return array<string,bool|string> Updated directives.
 */
function pousta_seo_robots( $robots ) {
	if ( pousta_seo_plugin_active() ) {
		return $robots;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only SEO state check.
	$journal_filtered = function_exists( 'pousta_is_journal_request' ) && pousta_is_journal_request() && ( ! empty( $_GET['journal_search'] ) || ! empty( $_GET['journal_category'] ) || ! empty( $_GET['journal_tag'] ) );
	$private_wc       = function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() );
	if ( pousta_seo_is_filtered_catalog() || is_search() || $journal_filtered || $private_wc ) {
		unset( $robots['index'] );
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
}
add_filter( 'wp_robots', 'pousta_seo_robots' );

/** Print canonical, meta description, Open Graph and JSON-LD in wp_head. */
function pousta_seo_head() {
	if ( pousta_seo_plugin_active() ) {
		return;
	}
	$canonical   = pousta_seo_canonical_url();
	$description = pousta_seo_description();
	$title       = wp_get_document_title();
	$site_name   = get_bloginfo( 'name' );

	if ( '' !== $canonical ) {
		printf( "<link rel=\"canonical\" href=\"%s\">\n", esc_url( $canonical ) );
	}
	if ( '' !== $description ) {
		printf( "<meta name=\"description\" content=\"%s\">\n", esc_attr( $description ) );
	}
	if ( ! is_404() ) {
		printf( "<meta property=\"og:locale\" content=\"%s\">\n", esc_attr( str_replace( '-', '_', get_bloginfo( 'language' ) ) ) );
		printf( "<meta property=\"og:type\" content=\"%s\">\n", is_singular( 'post' ) ? 'article' : 'website' );
		printf( "<meta property=\"og:title\" content=\"%s\">\n", esc_attr( $title ) );
		printf( "<meta property=\"og:site_name\" content=\"%s\">\n", esc_attr( $site_name ) );
		if ( '' !== $description ) {
			printf( "<meta property=\"og:description\" content=\"%s\">\n", esc_attr( $description ) );
		}
		if ( '' !== $canonical ) {
			printf( "<meta property=\"og:url\" content=\"%s\">\n", esc_url( $canonical ) );
		}
		$image_url = '';
		if ( is_singular() && has_post_thumbnail() ) {
			$img = wp_get_attachment_image_url( get_post_thumbnail_id(), 'large' );
			if ( is_string( $img ) ) {
				$image_url = $img;
			}
		} elseif ( get_theme_mod( 'custom_logo' ) ) {
			$img = wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' );
			if ( is_string( $img ) ) {
				$image_url = $img;
			}
		}
		if ( '' !== $image_url ) {
			printf( "<meta property=\"og:image\" content=\"%s\">\n", esc_url( $image_url ) );
			echo "<meta name=\"twitter:card\" content=\"summary_large_image\">\n";
		} else {
			echo "<meta name=\"twitter:card\" content=\"summary\">\n";
		}
	}

	$graph = array();
	if ( is_front_page() && ! ( function_exists( 'pousta_is_journal_request' ) && pousta_is_journal_request() ) ) {
		$logo_id  = (int) get_theme_mod( 'custom_logo' );
		$logo_url = $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : '';
		$org      = array(
			'@type' => 'Organization',
			'@id'   => home_url( '/#organization' ),
			'name'  => $site_name,
			'url'   => home_url( '/' ),
		);
		if ( is_string( $logo_url ) && '' !== $logo_url ) {
			$org['logo'] = $logo_url;
		}
		$contact = pousta_get_settings( 'contact' );
		if ( ! empty( $contact['social'] ) && is_array( $contact['social'] ) ) {
			$same_as = array();
			foreach ( $contact['social'] as $social ) {
				if ( is_array( $social ) && ! empty( $social['url'] ) && wp_http_validate_url( $social['url'] ) ) {
					$same_as[] = $social['url'];
				}
			}
			if ( $same_as ) {
				$org['sameAs'] = array_values( array_unique( $same_as ) );
			}
		}
		$graph[] = $org;
		$graph[] = array(
			'@type'           => 'WebSite',
			'@id'             => home_url( '/#website' ),
			'url'             => home_url( '/' ),
			'name'            => $site_name,
			'inLanguage'      => 'fa-IR',
			'publisher'       => array( '@id' => home_url( '/#organization' ) ),
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => array(
					'@type'       => 'EntryPoint',
					'urlTemplate' => add_query_arg(
						array(
							's'         => '{search_term_string}',
							'post_type' => 'product',
						),
						home_url( '/' )
					),
				),
				'query-input' => 'required name=search_term_string',
			),
		);
	}
	$crumbs = pousta_seo_breadcrumb_items();
	if ( count( $crumbs ) >= 2 ) {
		$list = array();
		foreach ( $crumbs as $index => $crumb ) {
			$entry = array(
				'@type'    => 'ListItem',
				'position' => $index + 1,
				'name'     => $crumb['name'],
			);
			if ( '' !== $crumb['url'] ) {
				$entry['item'] = $crumb['url'];
			}
			$list[] = $entry;
		}
		$graph[] = array(
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $list,
		);
	}
	if ( $graph ) {
		$json = wp_json_encode(
			array(
				'@context' => 'https://schema.org',
				'@graph'   => $graph,
			),
			JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
		);
		if ( is_string( $json ) ) {
			echo '<script type="application/ld+json">' . $json . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Encoded JSON-LD payload.
		}
	}
}
add_action( 'wp_head', 'pousta_seo_head', 5 );

/** Exclude transactional WooCommerce utility pages from the native XML sitemap.
 *
 * @param array  $args      Query arguments for wp-sitemap.
 * @param string $post_type Post type slug.
 * @return array Filtered query arguments.
 */
function pousta_seo_sitemap_exclude_pages( $args, $post_type ) {
	if ( 'page' !== $post_type || ! function_exists( 'wc_get_page_id' ) ) {
		return $args;
	}
	$exclude = array_filter(
		array(
			wc_get_page_id( 'cart' ),
			wc_get_page_id( 'checkout' ),
			wc_get_page_id( 'myaccount' ),
		),
		static function ( $id ) {
			return $id > 0;
		}
	);
	if ( $exclude ) {
		$existing             = isset( $args['post__not_in'] ) && is_array( $args['post__not_in'] ) ? $args['post__not_in'] : array();
		$args['post__not_in'] = array_values( array_unique( array_merge( $existing, $exclude ) ) );
	}
	return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'pousta_seo_sitemap_exclude_pages', 10, 2 );

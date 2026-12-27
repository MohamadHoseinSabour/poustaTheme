<?php
/** Reference-ordered homepage, using only configured and native content.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

/** Check bounded, local WebVTT content with at least one timed cue.
 *
 * @param mixed $path Local file path.
 * @return bool Whether the caption is usable.
 */
function pousta_valid_vtt( $path ) {
	if ( is_string( $path ) ) {
		clearstatcache( true, $path );
	}
	if ( ! is_string( $path ) || ! is_file( $path ) || filesize( $path ) > 1048576 || filesize( $path ) < 20 ) {
		return false;
	}
	$content = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Bounded local caption validation.
	return is_string( $content ) && 1 === preg_match( '/^(?:\xEF\xBB\xBF)?WEBVTT(?:[ \t][^\r\n]*)?\r?\n/u', $content ) && 1 === preg_match( '/(?:^|\n)(?:[0-9]{2}:)?[0-5][0-9]:[0-5][0-9]\.[0-9]{3}[ \t]+-->[ \t]+(?:[0-9]{2}:)?[0-5][0-9]:[0-5][0-9]\.[0-9]{3}[^\r\n]*\r?\n[ \t]*[^\s\r\n][^\r\n]*/u', $content );
}

/** Verify full same-origin URL, including scheme and effective port.
 *
 * @param mixed $url Attachment URL.
 * @return bool Whether it is same-origin.
 */
function pousta_local_media_url( $url ) {
	$expected = wp_parse_url( home_url() );
	$actual   = is_string( $url ) ? wp_parse_url( $url ) : false;
	if ( ! is_array( $expected ) || ! is_array( $actual ) || isset( $actual['user'] ) || isset( $actual['pass'] ) ) {
		return false;
	}
	$scheme = strtolower( $expected['scheme'] ?? '' );
	$port   = 'https' === $scheme ? 443 : 80;
	return in_array( $scheme, array( 'http', 'https' ), true ) && strtolower( $actual['scheme'] ?? '' ) === $scheme && strtolower( $actual['host'] ?? '' ) === strtolower( $expected['host'] ?? '' ) && (int) ( $actual['port'] ?? $port ) === (int) ( $expected['port'] ?? $port );
}

/** Add VTT uploads only for authorized administrators.
 *
 * @param array $mimes Existing allowed MIME types.
 * @return array Allowed types.
 */
function pousta_vtt_mimes( $mimes ) {
	if ( current_user_can( 'manage_options' ) && current_user_can( 'upload_files' ) ) {
		$mimes['vtt'] = 'text/vtt';
	} else {
		unset( $mimes['vtt'] );
	}
	return $mimes;
}
add_filter( 'upload_mimes', 'pousta_vtt_mimes' );

/** Reject unauthorized, oversized or malformed VTT uploads.
 *
 * @param array $file Native upload data.
 * @return array Checked upload.
 */
function pousta_vtt_upload_check( $file ) {
	if ( isset( $file['name'] ) && 'vtt' === strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) ) && ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'upload_files' ) || ! pousta_valid_vtt( $file['tmp_name'] ?? '' ) ) ) {
		$file['error'] = __( 'فایل زیرنویس معتبر نیست یا مجوز بارگذاری وجود ندارد.', 'pousta' );
	}
	return $file;
}
add_filter( 'wp_handle_upload_prefilter', 'pousta_vtt_upload_check' );

/** Bind review to the current local files and text, failing closed when unavailable.
 *
 * @param int    $video Video attachment ID.
 * @param int    $caption Caption attachment ID.
 * @param string $text Full media-specific alternative.
 * @param int    $poster Optional poster attachment.
 * @return string Fingerprint or empty string.
 */
function pousta_video_attestation( $video, $caption, $text, $poster = 0 ) {
	$video_path   = get_attached_file( $video );
	$caption_path = get_attached_file( $caption );
	if ( is_string( $video_path ) ) {
		clearstatcache( true, $video_path );
	}
	if ( ! is_string( $video_path ) || ! is_file( $video_path ) || ! pousta_valid_vtt( $caption_path ) || '' === trim( $text ) || ! pousta_local_media_url( wp_get_attachment_url( $video ) ) || ! pousta_local_media_url( wp_get_attachment_url( $caption ) ) ) {
		return ''; }
	$caption_hash = hash_file( 'sha256', $caption_path );
	$video_hash   = hash_file( 'sha256', $video_path );
	$poster_path  = $poster ? get_attached_file( $poster ) : '';
	if ( is_string( $poster_path ) && '' !== $poster_path ) {
		clearstatcache( true, $poster_path );
	}
	if ( $poster && ( ! wp_attachment_is_image( $poster ) || ! is_string( $poster_path ) || ! is_file( $poster_path ) || ! pousta_local_media_url( wp_get_attachment_url( $poster ) ) ) ) {
		return '';
	}
	$poster_hash = $poster ? hash_file( 'sha256', $poster_path ) : 'none';
	if ( ! $caption_hash || ! $video_hash || ! $poster_hash ) {
		return '';
	}
	return hash( 'sha256', $video . ':' . $caption . ':' . $video_hash . ':' . $caption_hash . ':' . $poster . ':' . $poster_hash . ':' . $text );
}

/** Compare a current fingerprint with a uniquely identified review.
 *
 * @param string $proof Stored review proof.
 * @param string $expected Current fingerprint.
 * @return bool Whether the media still matches.
 */
function pousta_video_proof_matches( $proof, $expected ) {
	$parts = explode( ':', $proof, 2 );
	return '' !== $expected && 1 === preg_match( '/^[a-f0-9]{64}$/D', $parts[0] ) && hash_equals( $expected, $parts[0] );
}

/** Render only a locally stored video whose exact caption and alternative were reviewed. */
function pousta_accessible_video() {
	$media       = pousta_get_settings( 'media' );
	$home        = pousta_get_settings( 'homepage' );
	$video       = isset( $media['video'] ) ? absint( $media['video'] ) : 0;
	$caption     = isset( $media['caption_id'] ) && is_scalar( $media['caption_id'] ) && ctype_digit( (string) $media['caption_id'] ) ? absint( $media['caption_id'] ) : 0;
	$raw_text    = isset( $home['video_text'] ) && is_string( $home['video_text'] ) ? $home['video_text'] : '';
	$text        = trim( $raw_text );
	$poster      = isset( $media['poster'] ) ? absint( $media['poster'] ) : 0;
	$attestation = isset( $media['_video_attestation'] ) && is_string( $media['_video_attestation'] ) ? $media['_video_attestation'] : '';
	if ( empty( $media['video_verified'] ) || '' === $attestation ) {
		return;
	}
	$expected = pousta_video_attestation( $video, $caption, $raw_text, $poster );
	$matches  = pousta_video_proof_matches( $attestation, $expected );
	if ( ! $matches ) {
		update_option( 'pousta_video_revoked', hash( 'sha256', $attestation ), false );
	}
	$revoked = get_option( 'pousta_video_revoked', '' );
	if ( ! $video || ! $caption || ! $text || ! $matches || ( is_string( $revoked ) && hash_equals( hash( 'sha256', $attestation ), $revoked ) ) ) {
		return; }
	$video_path   = get_attached_file( $video );
	$caption_path = get_attached_file( $caption );
	$video_url    = wp_get_attachment_url( $video );
	$caption_url  = wp_get_attachment_url( $caption );
	if ( 'attachment' !== get_post_type( $video ) || 'attachment' !== get_post_type( $caption ) || 0 !== strpos( (string) get_post_mime_type( $video ), 'video/' ) || 'text/vtt' !== get_post_mime_type( $caption ) || ! is_string( $video_path ) || ! is_file( $video_path ) || ! pousta_valid_vtt( $caption_path ) || strtolower( pathinfo( $caption_path, PATHINFO_EXTENSION ) ) !== 'vtt' || ! pousta_local_media_url( $video_url ) || ! pousta_local_media_url( $caption_url ) ) {
		return; }
	$poster_url = $poster && wp_attachment_is_image( $poster ) && is_file( (string) get_attached_file( $poster ) ) ? wp_get_attachment_image_url( $poster, 'large' ) : '';
	if ( $poster_url && ! pousta_local_media_url( $poster_url ) ) {
		$poster_url = ''; }
	pousta_home_start( 'education-videos', 'ویدیوی آموزشی' );
	printf( '<video controls preload="metadata"%s><source src="%s" type="%s"><track kind="captions" srclang="fa" label="%s" src="%s" default></video>', $poster_url ? ' poster="' . esc_url( $poster_url ) . '"' : '', esc_url( $video_url ), esc_attr( get_post_mime_type( $video ) ), esc_attr__( 'زیرنویس فارسی', 'pousta' ), esc_url( $caption_url ) );
	printf( '<details><summary>%s</summary><p>%s</p></details></section>', esc_html__( 'متن جایگزین ویدیو', 'pousta' ), nl2br( esc_html( $text ) ) );
}

/** Load local homepage-only styles and controls, plus privacy-safe recently-viewed tracker on product views. */
function pousta_home_assets() {
	$version = wp_get_theme()->get( 'Version' );
	$defer   = array(
		'strategy'  => 'defer',
		'in_footer' => true,
	);
	$is_prod = function_exists( 'is_product' ) && is_product();
	if ( is_front_page() || $is_prod ) {
		wp_enqueue_script( 'pousta-recent', get_template_directory_uri() . '/assets/js/recently-viewed.js', array(), $version, $defer );
		$recent_id = 0;
		if ( $is_prod ) {
			$candidate_id = get_queried_object_id();
			if ( $candidate_id && function_exists( 'pousta_is_public_product' ) && pousta_is_public_product( $candidate_id ) ) {
				$recent_id = (int) $candidate_id;
			}
		}
		$config = array(
			'productId' => $recent_id,
			'endpoint'  => esc_url_raw( rest_url( 'pousta/v1/wishlist/products' ) ),
		);
		wp_add_inline_script( 'pousta-recent', 'window.poustaRecent=' . wp_json_encode( $config ) . ';', 'before' );
	}
	if ( ! is_front_page() ) {
		return; }
	wp_enqueue_style( 'pousta-home', get_template_directory_uri() . '/assets/css/home.css', array( 'pousta-shell' ), $version );
	wp_enqueue_script( 'pousta-home', get_template_directory_uri() . '/assets/js/home.js', array(), $version, $defer );
	wp_enqueue_style( 'pousta-quiz', get_template_directory_uri() . '/assets/css/quiz.css', array( 'pousta-home' ), $version );
	wp_enqueue_script( 'pousta-quiz', get_template_directory_uri() . '/assets/js/quiz.js', array(), $version, $defer );
}
add_action( 'wp_enqueue_scripts', 'pousta_home_assets' );

/** Whether an optional section is explicitly enabled.
 *
 * @param string $key Settings key.
 * @return bool Whether enabled.
 */
function pousta_home_enabled( $key ) {
	$sections = pousta_get_settings( 'sections' );
	return ! empty( $sections[ $key ] );
}

/** Render and record a local image attachment.
 *
 * @param int    $id Attachment ID.
 * @param string $size WP image size.
 * @param array  $attrs Image attributes.
 */
function pousta_home_image( $id, $size = 'large', $attrs = array() ) {
	if ( $id && wp_attachment_is_image( $id ) && is_file( (string) get_attached_file( $id ) ) ) {
		pousta_credit_images( $id );
		echo wp_get_attachment_image( $id, $size, false, $attrs );
	}
}

/** Begin an identifiable reference section.
 *
 * @param string $id Section ID.
 * @param string $title Heading.
 * @param string $visual_class Optional visual class.
 */
function pousta_home_start( $id, $title, $visual_class = '' ) {
	printf( '<section id="%s" class="home-section %s"><h2>%s</h2>', esc_attr( $id ), esc_attr( $visual_class ), esc_html( $title ) );
}

/** Batch-prime product terms, images and variation caches to avoid per-card SQL loops.
 *
 * @param array $products Candidate products.
 */
function pousta_home_prime_products( $products ) {
	$product_ids = array();
	$child_ids   = array();
	$image_ids   = array();
	foreach ( $products as $product ) {
		if ( ! $product instanceof WC_Product ) {
			continue; }
		$product_ids[] = $product->get_id();
		$image_id      = (int) $product->get_image_id();
		if ( $image_id > 0 ) {
			$image_ids[] = $image_id; }
		if ( $product->is_type( 'variable' ) ) {
			foreach ( array_slice( $product->get_children(), 0, 40 ) as $child_id ) {
				$child_ids[] = (int) $child_id; }
		}
	}
	if ( $product_ids ) {
		update_object_term_cache( array_unique( $product_ids ), 'product' );
	}
	if ( $child_ids ) {
		_prime_post_caches( array_values( array_unique( $child_ids ) ), false, true );
	}
	if ( $image_ids ) {
		_prime_post_caches( array_values( array_unique( $image_ids ) ), false, true );
	}
}

/** Reuse the canonical card with a contextual heading.
 *
 * @param array $products Product objects.
 * @param bool  $verified Whether eligibility was already verified in this request.
 * @param bool  $featured Whether to render the cards in featured layout.
 */
function pousta_home_cards( $products, $verified = false, $featured = false ) {
	$eligible = array();
	foreach ( $products as $product ) {
		if ( ! $product instanceof WC_Product || ( ! $verified && ! pousta_recommend_eligible( $product ) ) ) {
			continue; }
		$eligible[] = $product;
	}
	if ( ! $eligible ) {
		return; }
	echo '<ul class="home-products">';
	foreach ( $eligible as $product ) {
		echo '<li>';
		get_template_part(
			'template-parts/product/card',
			null,
			array(
				'product'       => $product,
				'heading_level' => 3,
				'featured'      => $featured,
			)
		);
		echo '</li>';
	}
	echo '</ul>';
}

/** Resolve real best-selling products (total_sales > 0), falling back cleanly to curated picks.
 *
 * @param array $fallback_ids Curated product IDs when no real sales exist yet.
 * @return array{products: array, is_real: bool}
 */
function pousta_home_best_sellers( $fallback_ids ) {
	$sold = array();
	if ( function_exists( 'wc_get_products' ) ) {
		$candidates = wc_get_products(
			array(
				'limit'    => 12,
				'status'   => 'publish',
				'orderby'  => 'popularity',
				'order'    => 'DESC',
				'meta_key' => 'total_sales', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Bounded WC sales lookup.
			)
		);
		foreach ( $candidates as $candidate ) {
			if ( $candidate instanceof WC_Product && (int) $candidate->get_total_sales() > 0 && pousta_recommend_eligible( $candidate ) ) {
				$sold[] = $candidate;
			}
		}
		if ( $sold ) {
			pousta_home_prime_products( $sold );
			return array(
				'products' => array_slice( $sold, 0, 8 ),
				'is_real'  => true,
			);
		}
	}
	return array(
		'products' => pousta_home_curated( $fallback_ids ),
		'is_real'  => false,
	);
}

/** Small bounded native product query.
 *
 * @param array $args WC query arguments.
 * @return array Products.
 */
function pousta_home_products( $args = array() ) {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return array(); }
	$args     = array_merge(
		array(
			'limit'   => 8,
			'status'  => 'publish',
			'orderby' => 'date',
			'order'   => 'DESC',
		),
		$args
	);
	$products = wc_get_products( $args );
	pousta_home_prime_products( $products );
	return array_values( array_filter( $products, 'pousta_recommend_eligible' ) );
}

/** Resolve a bounded curated product list.
 *
 * @param array $ids Product IDs.
 * @return array Products.
 */
function pousta_home_curated( $ids ) {
	$out = array();
	if ( ! function_exists( 'wc_get_product' ) ) {
		return $out; }
	$clean_ids = array_values( array_filter( array_map( 'absint', array_slice( $ids, 0, 8 ) ) ) );
	if ( ! $clean_ids ) {
		return $out; }
	_prime_post_caches( $clean_ids, false, true );
	update_object_term_cache( $clean_ids, 'product' );
	$candidates = array();
	foreach ( $clean_ids as $id ) {
		$product = wc_get_product( $id );
		if ( $product instanceof WC_Product ) {
			$candidates[] = $product; }
	}
	pousta_home_prime_products( $candidates );
	foreach ( $candidates as $product ) {
		if ( pousta_recommend_eligible( $product ) ) {
			$out[] = $product; }
	}
	return $out;
}

/** Find a small set of actual products in a configured brand.
 *
 * @param WP_Term $brand Native brand term.
 * @return array Eligible products.
 */
function pousta_home_brand_products( $brand ) {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return array(); }
	$ids = get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 8,
			'fields'         => 'ids',
			'has_password'   => false,
			// Bounded to eight product IDs; native taxonomy index narrows the brand.
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Explicitly bounded native brand query.
			'tax_query'      => array(
				array(
					'taxonomy' => 'product_brand',
					'field'    => 'term_id',
					'terms'    => array( $brand->term_id ),
				),
			),
		)
	);
	return pousta_home_curated( $ids );
}

/** Render a local, category-specific fallback when no taxonomy thumbnail exists.
 *
 * @param string $slug Category slug.
 */
function pousta_home_category_icon( $slug ) {
	$paths = array(
		'sunscreen'    => '<circle cx="12" cy="12" r="4"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3M5 5l2 2m10 10 2 2M19 5l-2 2M7 17l-2 2"/>',
		'cleansers'    => '<path d="M12 3S5 11 5 15a7 7 0 0 0 14 0c0-4-7-12-7-12z"/><path d="M8 15a4 4 0 0 0 4 4"/>',
		'treatments'   => '<path d="M9 3h6v4l3 6v6a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2v-6l3-6V3zM9 13h6"/>',
		'serums'       => '<path d="M10 3h4v5l2 2v9a2 2 0 0 1-2 2h-4a2 2 0 0 1-2-2v-9l2-2zM10 6h4M10 14h4"/>',
		'moisturizers' => '<path d="M4 10h16l-1 9H5zM6 10V7h12v3M8 7V5h8v2"/><path d="M12 12s-2 2-2 3a2 2 0 0 0 4 0c0-1-2-3-2-3z"/>',
		'toners'       => '<path d="M9 3h6v3H9zM8 6h8l1 3v10a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2V9zM9 13h6"/>',
		'eye-care'     => '<path d="M2 12s4-6 10-6 10 6 10 6-4 6-10 6S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
		'masks'        => '<path d="M5 5c4-2 10-2 14 0v7c0 4-3 7-7 9-4-2-7-5-7-9zM8 10h2m4 0h2M9 15c2 1 4 1 6 0"/>',
		'lip-body'     => '<path d="M12 20S3 15 3 9a5 5 0 0 1 9-3 5 5 0 0 1 9 3c0 6-9 11-9 11z"/>',
		'bundles'      => '<path d="M4 9h16v12H4zM3 6h18v3H3zM12 6v15M12 6c-5 0-6-1-5-3 1-2 4 0 5 3zm0 0c5 0 6-1 5-3-1-2-4 0-5 3z"/>',
	);
	$path  = isset( $paths[ $slug ] ) ? $paths[ $slug ] : $paths['toners'];
	echo '<svg class="pousta-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $path . '</svg>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed local SVG paths only.
}

/** Term navigation backed by live WooCommerce taxonomies.
 *
 * @param string $section Section ID.
 * @param string $taxonomy Taxonomy.
 * @param string $title Heading.
 * @param string $param Optional catalog filter parameter.
 * @param array  $products Optional actual product objects for a bounded preview.
 */
function pousta_home_terms( $section, $taxonomy, $title, $param = '', $products = array() ) {
	if ( ! pousta_home_enabled( $section ) || ! taxonomy_exists( $taxonomy ) || ( $param && ! pousta_wc_page_url( 'shop' ) ) ) {
		return; }
	$term_args = array(
		'taxonomy'   => $taxonomy,
		'hide_empty' => true,
		'number'     => 12,
	);
	if ( 'product_cat' === $taxonomy ) {
		$term_args['parent'] = 0;
	}
	$terms = get_terms( $term_args );
	if ( is_wp_error( $terms ) || ! $terms ) {
		return; }
	$preview = $param && in_array( $section, array( 'shop-by-concern', 'shop-by-skin' ), true );
	$key     = 'shop-by-concern' === $section ? 'home_concern' : 'home_skin';
	// These query parameters choose only a bounded, public preview, never a product query.
	$requested = isset( $_GET[ $key ] ) && is_scalar( $_GET[ $key ] ) ? absint( wp_unslash( $_GET[ $key ] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview selection.
	$selected  = reset( $terms );
	foreach ( $terms as $candidate ) {
		if ( $requested === (int) $candidate->term_id ) {
			$selected = $candidate;
			break;
		}
	}
	if ( 'product_cat' === $taxonomy && pousta_wc_page_url( 'shop' ) ) {
		printf( '<section id="%s" class="home-section home-discovery"><div class="home-section-head"><h2>%s</h2><a class="home-view-all" href="%s">%s</a></div>', esc_attr( $section ), esc_html( $title ), esc_url( pousta_wc_page_url( 'shop' ) ), esc_html__( 'مشاهده همه محصولات', 'pousta' ) );
	} else {
		pousta_home_start( $section, $title, 'home-discovery' );
	}
	if ( $preview ) {
		echo '<div class="home-discovery-layout"><div class="home-discovery-copy">';
	}
	echo '<ul class="home-terms">';
	foreach ( $terms as $term ) {
		$url = $preview ? add_query_arg( $key, $term->term_id, home_url( '/' ) ) . '#' . $section : ( $param ? add_query_arg( $param, $term->term_id, pousta_wc_page_url( 'shop' ) ) : get_term_link( $term ) );
		if ( is_wp_error( $url ) || ! $url ) {
			continue; }
		echo '<li><a href="' . esc_url( $url ) . '"' . ( $preview && $selected->term_id === $term->term_id ? ' aria-current="true"' : '' ) . '>';
		if ( 'product_cat' === $taxonomy ) {
			$thumbnail = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
			echo '<span class="home-term-image">';
			if ( $thumbnail ) {
				pousta_home_image(
					$thumbnail,
					'thumbnail',
					array(
						'alt'     => '',
						'loading' => 'lazy',
					)
				);
			} else {
				pousta_home_category_icon( $term->slug );
			}
			echo '</span>';
		}
		echo '<span>' . esc_html( $term->name ) . '</span></a></li>';
	}
	echo '</ul>';
	if ( $preview ) {
		$matches = array_filter(
			$products,
			static function ( $product ) use ( $selected, $taxonomy ) {
				return has_term( $selected->term_id, $taxonomy, $product->get_id() );
			}
		);
		printf( '<p class="home-filter-caption">%s</p>', esc_html( sprintf( /* translators: %s: an actual product classification. */ __( 'محصولات: %s', 'pousta' ), $selected->name ) ) );
		printf( '<a class="home-view-all" href="%s">%s</a>', esc_url( add_query_arg( $param, $selected->term_id, pousta_wc_page_url( 'shop' ) ) ), esc_html__( 'مشاهده در فروشگاه', 'pousta' ) );
		echo '</div>';
		if ( $matches ) {
			pousta_home_cards( array_slice( array_values( $matches ), 0, 4 ), true );
		} else {
			echo '<p>' . esc_html__( 'در محصولات اخیر، موردی برای این انتخاب وجود ندارد.', 'pousta' ) . '</p>';
		}
		echo '</div>';
	}
	echo '</section>';
}

/** Render the configured hero; scrolling works without JavaScript. */
function pousta_home_hero() {
	$settings = pousta_get_settings( 'hero' );
	$slides   = array_values(
		array_filter(
			isset( $settings['slides'] ) && is_array( $settings['slides'] ) ? $settings['slides'] : array(),
			static function ( $slide ) {
				return ! empty( $slide['enabled'] ) && ( ! empty( $slide['heading'] ) || ! empty( $slide['desktop'] ) || ! empty( $slide['mobile'] ) );
			}
		)
	);
	echo '<section id="hero" class="home-hero" aria-label="' . esc_attr__( 'معرفی پوستا', 'pousta' ) . '">';
	if ( ! $slides ) {
		echo '<div class="home-hero-fallback"><h1>' . esc_html__( 'محصولات مراقبت پوست', 'pousta' ) . '</h1><p>' . esc_html__( 'محصولات را در فروشگاه پوستا ببینید.', 'pousta' ) . '</p>';
		if ( pousta_wc_page_url( 'shop' ) ) {
			printf( '<a class="home-action" href="%s">%s</a>', esc_url( pousta_wc_page_url( 'shop' ) ), esc_html__( 'مشاهده محصولات', 'pousta' ) ); }
		echo '</div></section>';
		return;
	}
	echo '<div class="home-track" id="home-track" tabindex="0" aria-label="' . esc_attr__( 'اسلایدهای معرفی', 'pousta' ) . '">';
	foreach ( $slides as $index => $slide ) {
		echo '<article class="home-slide"><div class="home-slide-media">';
		$desktop    = ! empty( $slide['desktop'] ) ? (int) $slide['desktop'] : ( ! empty( $slide['mobile'] ) ? (int) $slide['mobile'] : 0 );
		$mobile     = ! empty( $slide['mobile'] ) ? (int) $slide['mobile'] : $desktop;
		$mobile_src = $mobile && wp_attachment_is_image( $mobile ) && is_file( (string) get_attached_file( $mobile ) ) ? wp_get_attachment_image_src( $mobile, 'large' ) : false;
		if ( $mobile !== $desktop && $mobile_src ) {
			pousta_credit_images( $mobile );
			echo '<picture><source media="(max-width: 767px)" srcset="' . esc_url( $mobile_src[0] ) . '">'; }
		pousta_home_image(
			$desktop,
			'large',
			array(
				'alt'           => isset( $slide['alt'] ) ? $slide['alt'] : '',
				'loading'       => 0 === $index ? 'eager' : 'lazy',
				'decoding'      => 'async',
				'fetchpriority' => 0 === $index ? 'high' : 'low',
			)
		);
		if ( $mobile !== $desktop && $mobile_src ) {
			echo '</picture>'; }
		if ( ! empty( $slide['photo_label'] ) ) {
			printf( '<span class="home-photo-label">%s</span>', esc_html( $slide['photo_label'] ) );
		}
		echo '</div><div class="home-slide-copy">';
		if ( ! empty( $slide['eyebrow'] ) ) {
			printf( '<span class="home-eyebrow">%s</span>', esc_html( $slide['eyebrow'] ) );
		}
		$tag     = 0 === $index ? 'h1' : 'h2';
		$heading = ! empty( $slide['heading'] ) && is_string( $slide['heading'] ) ? $slide['heading'] : __( 'محصولات مراقبت پوست', 'pousta' );
		$accent  = ! empty( $slide['accent'] ) && is_string( $slide['accent'] ) ? $slide['accent'] : '';
		$pos     = '' !== $accent ? strpos( $heading, $accent ) : false;
		$title   = false === $pos ? esc_html( $heading ) : esc_html( substr( $heading, 0, $pos ) ) . '<span class="home-accent">' . esc_html( $accent ) . '</span>' . esc_html( substr( $heading, $pos + strlen( $accent ) ) );
		printf( '<%1$s>%2$s</%1$s>', esc_attr( $tag ), wp_kses_post( $title ) );
		if ( ! empty( $slide['body'] ) ) {
			echo '<p>' . esc_html( $slide['body'] ) . '</p>'; }
		echo '<div class="home-hero-actions">';
		if ( ! empty( $slide['url'] ) && ! empty( $slide['cta'] ) ) {
			printf( '<a class="home-action" href="%s"><span>%s</span>', esc_url( $slide['url'] ), esc_html( $slide['cta'] ) );
			pousta_icon( 'arrow' );
			echo '</a>'; }
		if ( ! empty( $slide['secondary_url'] ) && ! empty( $slide['secondary_cta'] ) ) {
			printf( '<a class="home-action-secondary" href="%s">%s</a>', esc_url( $slide['secondary_url'] ), esc_html( $slide['secondary_cta'] ) ); }
		echo '</div>';
		echo '</div></article>';
	}
	echo '</div>';
	if ( count( $slides ) > 1 ) {
		echo '<div class="home-slider-controls" hidden aria-label="' . esc_attr__( 'انتخاب اسلاید', 'pousta' ) . '">';
		foreach ( $slides as $index => $slide ) {
			printf( '<button type="button" class="home-dot" data-hero-dot="%1$d" aria-label="%2$s" aria-pressed="%3$s"><span></span></button>', (int) $index, esc_attr( sprintf( /* translators: %d: slide number. */ __( 'اسلاید %d', 'pousta' ), $index + 1 ) ), 0 === $index ? 'true' : 'false' );
		}
		echo '</div>';
	}
	echo '</section>';
}

/** Configured promotional images and links. */
function pousta_home_promotions() {
	if ( ! pousta_home_enabled( 'promotional-banners' ) ) {
		return;
	}
	$settings = pousta_get_settings( 'promotion' );
	$slots    = isset( $settings['slots'] ) && is_array( $settings['slots'] ) ? array_slice( $settings['slots'], 0, 8 ) : array();
	$slots    = array_filter(
		$slots,
		static function ( $slot ) {
			return ! empty( $slot['enabled'] ) && ! empty( $slot['image'] ) && wp_attachment_is_image( (int) $slot['image'] );
		}
	);
	if ( ! $slots ) {
		return; }
	pousta_home_start( 'promotional-banners', 'پیشنهادهای منتخب', 'home-promos' );
	echo '<div class="home-promo-grid">';
	foreach ( $slots as $slot ) {
		echo '<article class="home-promo">';
		pousta_home_image(
			(int) $slot['image'],
			'medium_large',
			array(
				'alt'     => isset( $slot['alt'] ) ? $slot['alt'] : '',
				'loading' => 'lazy',
			)
		);
		echo '<div><h3>' . esc_html( isset( $slot['text'] ) ? $slot['text'] : '' ) . '</h3>';
		if ( ! empty( $slot['url'] ) && ! empty( $slot['cta'] ) ) {
			printf( '<a href="%s">%s</a>', esc_url( $slot['url'] ), esc_html( $slot['cta'] ) ); }
		echo '</div></article>';
	}
	echo '</div></section>';
}

/** Output one nonempty native product shelf.
 *
 * @param string $id Section key.
 * @param string $title Heading.
 * @param array  $products Product objects.
 * @param bool   $optional Whether settings must enable it.
 */
function pousta_home_shelf( $id, $title, $products, $optional = true ) {
	if ( ( $optional && ! pousta_home_enabled( $id ) ) || ! $products ) {
		return; }
	printf( '<section id="%s" class="home-section"><div class="home-section-head"><h2>%s</h2>', esc_attr( $id ), esc_html( $title ) );
	if ( pousta_wc_page_url( 'shop' ) ) {
		printf( '<a class="home-view-all" href="%s">%s</a>', esc_url( pousta_wc_page_url( 'shop' ) ), esc_html__( 'مشاهده همه محصولات', 'pousta' ) );
	}
	echo '</div>';
	pousta_home_cards( $products, true );
	echo '</section>';
}

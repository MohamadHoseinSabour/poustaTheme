<?php
/** Native homepage, in approved reference order.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;
get_header();
$shop    = pousta_wc_page_url( 'shop' );
$merch   = pousta_get_settings( 'merchandising' );
$contact = pousta_get_settings( 'contact' );
$media   = pousta_get_settings( 'media' );
$faq     = pousta_get_settings( 'faq' );
$home    = pousta_get_settings( 'homepage' );
$recent  = pousta_home_products( array( 'limit' => 24 ) );
// 01 hero. 02 trust requires verified service content and is omitted when absent.
pousta_home_hero();
$footer_settings = pousta_get_settings( 'footer' );
if ( pousta_home_enabled( 'trust-bar' ) && ! empty( $home['benefits'] ) && is_array( $home['benefits'] ) ) {
	$benefits = array_filter(
		array_slice( $home['benefits'], 0, 4 ),
		static function ( $item ) {
			return ! empty( $item['text'] );
		}
	);
	if ( $benefits ) {
		pousta_home_start( 'trust-bar', 'همراه شما در انتخاب' );
		echo '<ul class="home-benefits">';
		foreach ( $benefits as $benefit ) {
			echo '<li><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="m8 12 3 3 5-6"></path></svg><span>' . esc_html( $benefit['text'] ) . '</span></li>';
		}
		echo '</ul></section>';
	}
}
// 03 categories and 04 current native sale products.
pousta_home_terms( 'categories', 'product_cat', 'دسته‌بندی محصولات' );
$sale = array_slice(
	array_values(
		array_filter(
			$recent,
			static function ( $product ) {
				return $product->is_on_sale();
			}
		)
	),
	0,
	8
);
pousta_home_shelf( 'flash-deals', 'تخفیف‌های فعال فروشگاه', $sale, true );
// 05–08 dynamic best-sellers (real total_sales > 0, truthful fallback to curated), client-only recently viewed, campaigns, and recent products.
$best = pousta_home_best_sellers( isset( $merch['featured'] ) && is_array( $merch['featured'] ) ? $merch['featured'] : array() );
pousta_home_shelf( 'best-sellers', $best['is_real'] ? 'پرفروش‌ترین‌های پوستا' : 'منتخب پوستا', $best['products'], true );
echo '<section id="recently-viewed" class="home-section" hidden aria-labelledby="recent-heading"><div class="home-section-head"><h2 id="recent-heading">' . esc_html__( 'آخرین بازدیدهای شما', 'pousta' ) . '</h2><button type="button" class="home-view-all home-clear-recent" data-recent-clear>' . esc_html__( 'پاک کردن تاریخچه', 'pousta' ) . '</button></div><p class="home-recent-note">' . esc_html__( 'فقط روی همین مرورگر نگهداری می‌شود و در دیتابیس سرور ذخیره نمی‌شود.', 'pousta' ) . '</p><p class="screen-reader-text" data-recent-status role="status" aria-live="polite"></p><ul class="home-products" data-recent-list></ul></section>';
pousta_home_promotions();
pousta_home_terms( 'popular-brands', 'product_brand', 'برندهای موجود در پوستا' );
if ( pousta_home_enabled( 'new-arrivals' ) && $recent ) {
	echo '<section id="new-arrivals" class="home-section"><div class="home-section-head"><h2>' . esc_html__( 'تازه‌ترین‌های پوستا', 'pousta' ) . '</h2>';
	if ( $shop ) {
		printf( '<a class="home-view-all" href="%s">%s</a>', esc_url( $shop ), esc_html__( 'مشاهده همه محصولات', 'pousta' ) );
	}
	echo '</div><div class="home-new-layout"><div class="home-new-feature">';
	pousta_home_cards( array_slice( $recent, 0, 1 ), true, true );
	echo '</div>';
	pousta_home_cards( array_slice( $recent, 1, 4 ), true );
	echo '</div></section>';
}
// 09–11 discovery links use the actual P05 filter vocabulary and configured currency.
pousta_home_terms( 'shop-by-concern', 'pa_skin-concern', 'انتخاب بر اساس نیاز پوست', 'pousta_concern', $recent );
pousta_home_terms( 'shop-by-skin', 'pa_skin-type', 'انتخاب بر اساس نوع پوست', 'pousta_skin', $recent );
if ( pousta_home_enabled( 'shop-by-budget' ) && $shop && function_exists( 'wc_price' ) ) {
	$prices = array_values(
		array_filter(
			array_map(
				static function ( $product ) {
					return (float) wc_get_price_to_display( $product );
				},
				$recent
			)
		)
	);
	if ( $prices ) {
		sort( $prices );
		$limits = array_values( array_unique( array( $prices[ (int) floor( ( count( $prices ) - 1 ) / 3 ) ], $prices[ (int) floor( 2 * ( count( $prices ) - 1 ) / 3 ) ], end( $prices ) ) ) );
		$choice = isset( $_GET['home_budget'] ) && is_scalar( $_GET['home_budget'] ) ? absint( wp_unslash( $_GET['home_budget'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview selection.
		$choice = min( $choice, count( $limits ) - 1 );
		$limit  = $limits[ $choice ];
		pousta_home_start( 'shop-by-budget', 'انتخاب در محدودهٔ بودجه', 'home-sand' );
		echo '<p>' . esc_html__( 'مقایسهٔ سریع بر پایهٔ قیمت‌های فعلی فروشگاه', 'pousta' ) . '</p><ul class="home-terms">';
		foreach ( $limits as $index => $price ) {
			printf( '<li><a href="%s"%s><span class="home-budget-prefix">%s</span> %s</a></li>', esc_url( add_query_arg( 'home_budget', $index, home_url( '/' ) ) . '#shop-by-budget' ), $index === $choice ? ' aria-current="true"' : '', esc_html__( 'تا', 'pousta' ), wp_kses_post( wc_price( $price ) ) );
		}
		echo '</ul>';
		$affordable = array_filter(
			$recent,
			static function ( $product ) use ( $limit ) {
				$price = (float) wc_get_price_to_display( $product );
				return $price > 0 && $price <= $limit;
			}
		);
		pousta_home_cards( array_slice( array_values( $affordable ), 0, 4 ), true );
		printf( '<a class="home-view-all" href="%s">%s</a>', esc_url( add_query_arg( 'max_price', $limit, $shop ) ), esc_html__( 'مشاهده در فروشگاه', 'pousta' ) );
		echo '</section>';
	}
}
// 12 consultation: unified pale-olive guidance hub with quiz dialog, routine builder trigger, and consultation request link.
$consultation_about = pousta_about_url();
if ( pousta_home_enabled( 'consultation-hub' ) ) {
	$consultation_intro = pousta_consultation_intro( $home['consultation'] ?? '' );
	echo '<section id="consultation-hub" class="home-section home-olive-light" aria-labelledby="consult-heading"><div class="home-consult-panel"><div class="home-consult-copy">';
	echo '<h2 id="consult-heading">' . esc_html__( 'راهنمای انتخاب و مشاوره', 'pousta' ) . '</h2>';
	if ( $consultation_intro ) {
		echo '<p>' . esc_html( $consultation_intro ) . '</p>';
	} else {
		echo '<p>' . esc_html__( 'اگر بین چند محصول مردد هستید، با آزمون کوتاه شناخت پوست نقطهٔ شروع را پیدا کنید یا درخواست مشاوره خود را برای تیم پوستا ثبت کنید. این راهنمایی جایگزین تشخیص یا ویزیت پزشک نیست.', 'pousta' ) . '</p>';
	}
	if ( ! empty( $contact['phone'] ) ) {
		echo '<p class="home-consult-phone">' . esc_html( $contact['phone'] ) . '</p>';
	}
	echo '</div><div class="home-consult-actions">';
	echo '<button type="button" class="home-action" data-drawer="pousta-quiz" aria-controls="pousta-quiz" aria-expanded="false">' . esc_html__( 'آزمون شناخت پوست', 'pousta' ) . '</button>';
	echo '<button type="button" class="home-action-secondary" data-drawer="pousta-routine" aria-controls="pousta-routine" aria-expanded="false">' . esc_html__( 'چیدمان روتین', 'pousta' ) . '</button>';
	if ( $consultation_about ) {
		printf( '<a class="home-action-secondary" href="%s">%s</a>', esc_url( $consultation_about . '#consultation' ), esc_html__( 'ثبت درخواست مشاوره', 'pousta' ) );
	}
	echo '</div></div>';
	echo '<dialog class="pousta-drawer pousta-drawer--sheet home-quiz-dialog" id="pousta-quiz" aria-labelledby="pousta-quiz-title"><div class="drawer-head"><h2 id="pousta-quiz-title">' . esc_html__( 'آزمون شناخت پوست', 'pousta' ) . '</h2><button type="button" data-close-drawer aria-label="' . esc_attr__( 'بستن', 'pousta' ) . '">';
	pousta_icon( 'close' );
	echo '</button></div><div class="drawer-body">';
	pousta_quiz_form();
	echo '</div></dialog></section>';
}
// 13–15 story (merged with short institute intro), team, and optional standalone institute.
if ( pousta_home_enabled( 'our-story' ) && ! empty( $contact['about'] ) ) {
	echo '<section id="our-story" class="home-section home-story"><div class="home-split"><div><h2>' . esc_html__( 'درباره پوستا', 'pousta' ) . '</h2>';
	echo '<p>' . esc_html( $contact['about'] ) . '</p>';
	if ( ! empty( $contact['institute'] ) && ! pousta_home_enabled( 'institute' ) ) {
		echo '<p class="home-story-sub">' . esc_html( $contact['institute'] ) . '</p>';
	}
	if ( pousta_about_url() ) {
		printf( '<p><a href="%s">%s</a></p>', esc_url( pousta_about_url() . '#story' ), esc_html__( 'بیشتر درباره پوستا', 'pousta' ) ); }
	echo '</div>';
	if ( ! empty( $home['story_image'] ) ) {
		pousta_home_image(
			(int) $home['story_image'],
			'large',
			array(
				'loading' => 'lazy',
			)
		);
	}
	echo '</div></section>';
}
if ( pousta_home_enabled( 'meet-the-team' ) && ! empty( $contact['team'] ) && is_array( $contact['team'] ) ) {
	pousta_home_start( 'meet-the-team', 'آشنایی با مجموعه' );
	echo '<div class="home-team">';
	foreach ( array_slice( $contact['team'], 0, 6 ) as $member ) {
		if ( empty( $member['name'] ) ) {
			continue; }
		echo '<article>';
		if ( ! empty( $member['photo'] ) ) {
			pousta_home_image( (int) $member['photo'], 'medium', array( 'loading' => 'lazy' ) ); }
		echo '<h3>' . esc_html( $member['name'] ) . '</h3>';
		if ( ! empty( $member['role'] ) ) {
			echo '<p>' . esc_html( $member['role'] ) . '</p>';
		} if ( ! empty( $member['bio'] ) ) {
			echo '<p>' . esc_html( $member['bio'] ) . '</p>';
		} echo '</article>';
	}
	echo '</div></section>';
}
if ( pousta_home_enabled( 'institute' ) && ! empty( $contact['institute'] ) ) {
	echo '<section id="institute" class="home-section home-story"><div class="home-split"><div><h2>' . esc_html__( 'معرفی مجموعه', 'pousta' ) . '</h2><p>' . esc_html( $contact['institute'] ) . '</p>';
	if ( pousta_about_url() ) {
		printf( '<p><a href="%s">%s</a></p>', esc_url( pousta_about_url() . '#institute' ), esc_html__( 'معرفی مجموعه', 'pousta' ) ); }
	echo '</div>';
	if ( ! empty( $home['institute_image'] ) ) {
		pousta_home_image(
			(int) $home['institute_image'],
			'large',
			array(
				'loading' => 'lazy',
			)
		);
	}
	echo '</div></section>'; }
// 16–17 selected and seasonal products.
$expert = pousta_home_curated( isset( $merch['expert'] ) && is_array( $merch['expert'] ) ? $merch['expert'] : array() );
pousta_home_shelf( 'expert-picks', 'انتخاب‌های پیشنهادی برای روتین', $expert, true );
if ( pousta_home_enabled( 'seasonal-collection' ) && ! empty( $merch['seasonal_title'] ) ) {
	echo '<section id="seasonal-collection" class="home-section"><div class="home-seasonal-banner">';
	if ( ! empty( $merch['seasonal_image'] ) ) {
		pousta_home_image( (int) $merch['seasonal_image'], 'large', array( 'loading' => 'lazy' ) ); }
	echo '<div class="home-seasonal-copy"><h2>' . esc_html( $merch['seasonal_title'] ) . '</h2>';
	if ( ! empty( $merch['seasonal_text'] ) ) {
		echo '<p>' . esc_html( $merch['seasonal_text'] ) . '</p>'; }
	if ( ! empty( $merch['seasonal_url'] ) ) {
		printf( '<a class="home-action" href="%s">%s</a>', esc_url( $merch['seasonal_url'] ), esc_html__( 'مشاهده مجموعه', 'pousta' ) ); }
	echo '</div></div>';
	pousta_home_cards( pousta_home_curated( isset( $merch['seasonal_products'] ) && is_array( $merch['seasonal_products'] ) ? $merch['seasonal_products'] : array() ), true );
	echo '</section>';
}
// 18–19 quiz and routine discovery.
if ( pousta_home_enabled( 'skin-quiz' ) ) {
	pousta_home_start( 'skin-quiz', 'آزمون شناخت پوست', 'home-olive' );
	echo '<p>' . esc_html__( 'با چند انتخاب کوتاه، محصولات متناسب با نیاز خود را بررسی کنید.', 'pousta' ) . '</p>';
	echo '<button type="button" class="home-action" data-drawer="pousta-quiz" aria-controls="pousta-quiz" aria-expanded="false">' . esc_html__( 'آغاز آزمون کوتاه', 'pousta' ) . '</button>';
	if ( ! pousta_home_enabled( 'consultation-hub' ) ) {
		echo '<dialog class="pousta-drawer pousta-drawer--sheet home-quiz-dialog" id="pousta-quiz" aria-labelledby="pousta-quiz-title"><div class="drawer-head"><h2 id="pousta-quiz-title">' . esc_html__( 'آزمون شناخت پوست', 'pousta' ) . '</h2><button type="button" data-close-drawer aria-label="' . esc_attr__( 'بستن', 'pousta' ) . '">';
		pousta_icon( 'close' );
		echo '</button></div><div class="drawer-body">';
		pousta_quiz_form();
		echo '</div></dialog>';
	}
	echo '</section>';
}
if ( pousta_home_enabled( 'routine-builder' ) ) {
	pousta_home_start( 'routine-builder', 'چیدمان روتین مراقبت', 'home-olive' );
	echo '<p>' . esc_html__( 'محصولات پایهٔ صبح و شب را بر اساس مشخصات واقعی بررسی کنید.', 'pousta' ) . '</p>';
	echo '<button type="button" class="home-action" data-drawer="pousta-routine" aria-controls="pousta-routine" aria-expanded="false">' . esc_html__( 'چیدمان روتین', 'pousta' ) . '</button></section>';
}
// 20 native purchasable set category only; 21 real ingredient filter; 22 configured brand.
if ( pousta_home_enabled( 'bundles' ) && taxonomy_exists( 'product_cat' ) ) {
	$bundle_term = get_term_by( 'slug', 'bundles', 'product_cat' );
	if ( $bundle_term ) {
		$bundle_products = pousta_home_products( array( 'category' => array( $bundle_term->slug ) ) );
		$bundle_url      = get_term_link( $bundle_term );
		if ( $bundle_products && ! is_wp_error( $bundle_url ) ) {
			echo '<section id="bundles" class="home-section home-sand"><div class="home-section-head"><h2>' . esc_html__( 'پک‌ها و مجموعه‌های مراقبت', 'pousta' ) . '</h2>';
			printf( '<a class="home-view-all" href="%s">%s</a>', esc_url( $bundle_url ), esc_html__( 'مشاهده مجموعه‌ها', 'pousta' ) );
			echo '</div><div class="home-new-layout"><div class="home-new-feature">';
			pousta_home_cards( array_slice( $bundle_products, 0, 1 ), true, true );
			echo '</div>';
			pousta_home_cards( array_slice( $bundle_products, 1, 4 ), true );
			echo '</div></section>';
		}
	}
}
pousta_home_terms( 'shop-by-ingredient', 'pa_active-ingredient', 'جست‌وجو بر اساس مادهٔ مؤثر', 'pousta_ingredient' );
if ( pousta_home_enabled( 'featured-brand' ) && ! empty( $merch['featured_brand'] ) && taxonomy_exists( 'product_brand' ) ) {
	$brand = get_term( (int) $merch['featured_brand'], 'product_brand' );
	if ( $brand && ! is_wp_error( $brand ) && $brand->count > 0 ) {
		$pousta_link    = get_term_link( $brand );
		$brand_products = pousta_home_brand_products( $brand );
		if ( ! is_wp_error( $pousta_link ) && $brand_products ) {
			pousta_home_start( 'featured-brand', $brand->name, 'home-sand' );
			if ( ! empty( $brand->description ) ) {
				echo '<p>' . esc_html( wp_strip_all_tags( $brand->description ) ) . '</p>';
			}
			printf( '<a class="home-action" href="%s">%s</a>', esc_url( $pousta_link ), esc_html__( 'مشاهده محصولات برند', 'pousta' ) );
			pousta_home_cards( array_slice( $brand_products, 0, 4 ), true );
			echo '</section>'; }
	}
}
// 23 useful catalog shelf with no invented popularity; 24 gift packaging removed.
$other_products = array_slice( $recent, 8, 4 );
if ( pousta_home_enabled( 'trending-restocked' ) && $shop && $other_products ) {
	pousta_home_start( 'trending-restocked', 'محصولات دیگر فروشگاه' );
	pousta_home_cards( $other_products, true );
	printf( '<a class="home-action" href="%s">%s</a>', esc_url( $shop ), esc_html__( 'مشاهده همه محصولات', 'pousta' ) );
	echo '</section>';
}
// 25 approved public WC reviews only.
if ( pousta_home_enabled( 'customer-reviews' ) && function_exists( 'wc_get_product' ) ) {
	$reviews = get_comments(
		array(
			'status'    => 'approve',
			'type'      => 'review',
			'number'    => 4,
			'post_type' => 'product',
		)
	);
	$reviews = array_filter(
		$reviews,
		static function ( $review ) {
			return pousta_is_public_product( $review->comment_post_ID );
		}
	);
	if ( $reviews ) {
		pousta_home_start( 'customer-reviews', 'دیدگاه خریداران' );
		foreach ( $reviews as $review ) {
			echo '<blockquote>' . esc_html( $review->comment_content ) . '</blockquote>';
		} echo '</section>'; }
}
// 26 verified configured before/after pairs with factual captions.
if ( pousta_home_enabled( 'before-after' ) && ! empty( $media['before_after'] ) && is_array( $media['before_after'] ) ) {
	$pairs = array_filter(
		$media['before_after'],
		static function ( $pair ) {
			return ! empty( $pair['before'] ) && ! empty( $pair['after'] ) && ! empty( $pair['caption'] ) && wp_attachment_is_image( (int) $pair['before'] ) && wp_attachment_is_image( (int) $pair['after'] ) && '1' === get_post_meta( (int) $pair['before'], '_pousta_consent_verified', true ) && '1' === get_post_meta( (int) $pair['after'], '_pousta_consent_verified', true );
		}
	);
	if ( $pairs ) {
		pousta_home_start( 'before-after', 'تصاویر ثبت‌شده' );
		foreach ( array_slice( $pairs, 0, 4 ) as $pair ) {
			echo '<figure>';
			pousta_home_image( (int) $pair['before'], 'medium', array( 'loading' => 'lazy' ) );
			pousta_home_image( (int) $pair['after'], 'medium', array( 'loading' => 'lazy' ) );
			echo '<figcaption>' . esc_html( $pair['caption'] ) . '</figcaption></figure>';
		} echo '</section>'; }
}
// 27 configured gallery; 28–29 require specific approved behind-scenes and assurance content.
if ( pousta_home_enabled( 'customer-gallery' ) && ! empty( $media['gallery'] ) && is_array( $media['gallery'] ) ) {
	$gallery = array_filter(
		$media['gallery'],
		static function ( $item ) {
			return ! empty( $item['image'] ) && wp_attachment_is_image( (int) $item['image'] );
		}
	);
	if ( $gallery ) {
		pousta_home_start( 'customer-gallery', 'گالری تصاویر' );
		echo '<div class="home-gallery">';
		foreach ( array_slice( $gallery, 0, 8 ) as $item ) {
			echo '<figure>';
			pousta_home_image(
				(int) $item['image'],
				'medium',
				array(
					'alt'     => isset( $item['alt'] ) ? $item['alt'] : '',
					'loading' => 'lazy',
				)
			);
			if ( ! empty( $item['caption'] ) ) {
				echo '<figcaption>' . esc_html( $item['caption'] ) . '</figcaption>';
			} echo '</figure>';
		} echo '</div></section>'; }
}
// 28 only explicitly captioned configured editorial material; 29 owner-configured trust links.
if ( pousta_home_enabled( 'behind-scenes' ) && ! empty( $media['gallery'] ) && is_array( $media['gallery'] ) ) {
	$behind = array_filter(
		$media['gallery'],
		static function ( $item ) {
			return ! empty( $item['image'] ) && ! empty( $item['caption'] ) && false !== strpos( $item['caption'], 'پشت صحنه' ) && wp_attachment_is_image( (int) $item['image'] );
		}
	);
	if ( $behind ) {
		pousta_home_start( 'behind-scenes', 'پشت صحنه' );
		foreach ( array_slice( $behind, 0, 4 ) as $item ) {
			echo '<figure>';
			pousta_home_image( (int) $item['image'], 'medium', array( 'loading' => 'lazy' ) );
			echo '<figcaption>' . esc_html( $item['caption'] ) . '</figcaption></figure>';
		} echo '</section>'; }
}
if ( pousta_home_enabled( 'authenticity' ) && ! empty( $footer_settings['badges'] ) && is_array( $footer_settings['badges'] ) ) {
	$badges = array_filter(
		$footer_settings['badges'],
		static function ( $badge ) {
			return ! empty( $badge['image'] ) && ! empty( $badge['url'] ) && ! empty( $badge['alt'] ) && wp_attachment_is_image( (int) $badge['image'] );
		}
	);
	if ( $badges ) {
		pousta_home_start( 'authenticity', 'پیوندهای رسمی' );
		foreach ( array_slice( $badges, 0, 6 ) as $badge ) {
			echo '<a href="' . esc_url( $badge['url'] ) . '">';
			pousta_home_image(
				(int) $badge['image'],
				'thumbnail',
				array(
					'alt'     => $badge['alt'],
					'loading' => 'lazy',
				)
			);
			echo '</a>';
		} echo '</section>'; }
}
// 30 real posts and 31 local video with attribution, no autoplay.
$pousta_posts = get_posts(
	array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'numberposts'         => 4,
		'ignore_sticky_posts' => true,
		'has_password'        => false,
	)
);
if ( pousta_home_enabled( 'magazine' ) && $pousta_posts ) {
	pousta_home_start( 'magazine', 'خواندنی‌های مجلهٔ پوستا' );
	printf( '<a class="home-view-all" href="%s">%s</a>', esc_url( pousta_journal_url() ), esc_html__( 'همه نوشته‌های مجله', 'pousta' ) );
	echo '<div class="home-posts">';
	foreach ( $pousta_posts as $post_item ) {
		echo '<article>';
		$image = (int) get_post_thumbnail_id( $post_item );
		if ( $image ) {
			echo '<a href="' . esc_url( get_permalink( $post_item ) ) . '">';
			pousta_home_image( $image, 'medium_large', array( 'loading' => 'lazy' ) );
			echo '</a>';
		} printf( '<h3><a href="%s">%s</a></h3><p>%s</p>', esc_url( get_permalink( $post_item ) ), esc_html( get_the_title( $post_item ) ), esc_html( wp_trim_words( wp_strip_all_tags( $post_item->post_excerpt ? $post_item->post_excerpt : $post_item->post_content ), 18 ) ) );
		echo '</article>';
	} echo '</div></section>';
}
// A video stays hidden unless its exact caption and text alternative were reviewed.
if ( pousta_home_enabled( 'education-videos' ) ) {
	pousta_accessible_video(); }
// 32 ingredient education uses actual articles rather than invented compatibility claims.
if ( pousta_home_enabled( 'ingredient-guide' ) && $pousta_posts ) {
	pousta_home_start( 'ingredient-guide', 'مطالعه درباره مراقبت پوست', 'home-olive' );
	printf( '<p>%s</p><a href="%s">%s</a>', esc_html__( 'مطالب منتشرشده را بخوانید.', 'pousta' ), esc_url( get_permalink( $pousta_posts[0] ) ), esc_html__( 'خواندن مطلب', 'pousta' ) );
	echo '</section>'; }
// 33 real social destinations; 34 loyalty removed.
if ( pousta_home_enabled( 'social-community' ) && ! empty( $contact['social'] ) && is_array( $contact['social'] ) ) {
	pousta_home_start( 'social-community', 'شبکه‌های اجتماعی' );
	foreach ( $contact['social'] as $social ) {
		if ( ! empty( $social['url'] ) && ! empty( $social['label'] ) ) {
			printf( '<p><a href="%s">%s</a></p>', esc_url( $social['url'] ), esc_html( $social['label'] ) );
		}
	} echo '</section>';
}
// 35–36 only configured truthful information and existing account route.
if ( pousta_home_enabled( 'shopping-delivery' ) && ! empty( $home['shopping'] ) ) {
	pousta_home_start( 'shopping-delivery', 'اطلاعات خرید' );
	echo '<p>' . esc_html( $home['shopping'] ) . '</p>';
	echo '</section>'; }
if ( pousta_home_enabled( 'support-tracking' ) && ( ! empty( $home['support'] ) || ! empty( $contact['phone'] ) || pousta_wc_page_url( 'myaccount' ) ) ) {
	pousta_home_start( 'support-tracking', 'پشتیبانی و حساب کاربری', 'home-sand' );
	if ( ! empty( $home['support'] ) ) {
		echo '<p>' . esc_html( $home['support'] ) . '</p>'; }
	if ( ! empty( $contact['phone'] ) ) {
		echo '<p>' . esc_html( $contact['phone'] ) . '</p>';
	} if ( pousta_wc_page_url( 'myaccount' ) ) {
		printf( '<a href="%s">%s</a>', esc_url( pousta_wc_page_url( 'myaccount' ) ), esc_html__( 'حساب کاربری و سفارش‌ها', 'pousta' ) );
	} if ( pousta_about_url() ) {
		printf( ' <a href="%s">%s</a>', esc_url( pousta_about_url() . '#contact' ), esc_html__( 'راه‌های پشتیبانی', 'pousta' ) );
	} echo '</section>'; }
// 37 real FAQs; 38 history and 39 newsletter removed.
if ( pousta_home_enabled( 'faq' ) && ! empty( $faq['items'] ) && is_array( $faq['items'] ) ) {
	$items = array_filter(
		$faq['items'],
		static function ( $item ) {
			return ! empty( $item['question'] ) && ! empty( $item['answer'] );
		}
	);
	if ( $items ) {
		pousta_home_start( 'faq', 'پرسش‌های متداول' );
		if ( ! pousta_home_enabled( 'shopping-delivery' ) && ( ! empty( $home['shopping'] ) || ! empty( $home['support'] ) ) ) {
			echo '<div class="home-faq-support">';
			if ( ! empty( $home['shopping'] ) ) {
				echo '<p>' . esc_html( $home['shopping'] ) . '</p>';
			}
			if ( ! empty( $home['support'] ) ) {
				echo '<p>' . esc_html( $home['support'] ) . '</p>';
			}
			echo '<div class="home-consult-actions">';
			if ( pousta_wc_page_url( 'myaccount' ) ) {
				printf( '<a class="home-action-secondary" href="%s">%s</a>', esc_url( pousta_wc_page_url( 'myaccount' ) ), esc_html__( 'حساب کاربری و سفارش‌ها', 'pousta' ) );
			}
			if ( pousta_about_url() ) {
				printf( '<a class="home-action-secondary" href="%s">%s</a>', esc_url( pousta_about_url() . '#consultation' ), esc_html__( 'ثبت درخواست مشاوره', 'pousta' ) );
			}
			echo '</div></div>';
		}
		foreach ( array_slice( $items, 0, 12 ) as $item ) {
			echo '<details><summary>' . esc_html( $item['question'] ) . '</summary><p>' . esc_html( $item['answer'] ) . '</p></details>';
		} echo '</section>'; }
}
get_footer();

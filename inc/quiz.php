<?php
/** Transient, non-diagnostic product discovery. No answers are stored.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

/** Return explicit canonical concerns for each broad preference. */
function pousta_quiz_concerns() {
	return array(
		'hydration'  => array( 'hydration', 'barrier-care' ),
		'oil'        => array( 'oil-control' ),
		'brightness' => array( 'brightness', 'sun-protection' ),
	);
}

/** Do not show a variable product when its advertised minimum has no purchasable matching variation.
 *
 * @param WC_Product $product Candidate product.
 * @param mixed      $budget Optional maximum in shop price units.
 * @return bool Whether the advertised minimum can actually be purchased.
 */
function pousta_quiz_price_available( $product, $budget = null ) {
	if ( ! $product instanceof WC_Product_Variable ) {
		return true;
	}
	$minimum = $product->get_variation_price( 'min', false );
	if ( '' === $minimum ) {
		return false;
	}
	foreach ( array_slice( $product->get_children(), 0, 40 ) as $child_id ) {
		$child = wc_get_product( $child_id );
		if ( $child instanceof WC_Product_Variation && $child->variation_is_visible() && $child->is_purchasable() && 'instock' === $child->get_stock_status() && $child->is_in_stock() && '' !== $child->get_price() && (float) $child->get_price() === (float) $minimum && ( null === $budget || (float) $child->get_price() <= $budget ) ) {
			return true;
		}
	}
	return false;
}

/** A future routine slot needs explicit skin, step and time metadata.
 *
 * @param mixed  $product Candidate.
 * @param string $skin Canonical skin slug.
 * @param string $step Canonical slot.
 * @param string $time am or pm.
 * @param mixed  $budget Maximum per-product price in native WC units.
 * @return bool Eligible.
 */
function pousta_quiz_routine_slot( $product, $skin, $step, $time, $budget = null ) {
	if ( ! $product instanceof WC_Product || ! in_array( $skin, array( 'unknown', 'dry', 'oily', 'normal', 'combination' ), true ) || ! in_array( $time, array( 'am', 'pm' ), true ) || ! in_array( $step, array( 'cleanser', 'moisturizer', 'sunscreen' ), true ) || ( 'pm' === $time && 'sunscreen' === $step ) || ( null !== $budget && ( ! is_numeric( $budget ) || ! is_finite( (float) $budget ) || $budget < 0 || $budget > 1000000000000 ) ) || ! pousta_recommend_eligible( $product, $budget ) ) {
		return false;
	}
	$data        = pousta_recommend_dimensions( $product );
	$basic_steps = array_values( array_intersect( array( 'cleanser', 'moisturizer', 'sunscreen' ), $data['step'] ) );
	if ( array_diff( $data['skin'], array( 'dry', 'oily', 'normal', 'combination', 'suitable-all' ) ) || array_diff( $data['time'], array( 'am', 'pm', 'both' ) ) ) {
		return false;
	}
	$skin_match = 'unknown' === $skin ? in_array( 'suitable-all', $data['skin'], true ) : pousta_recommend_skin_match( array( $skin ), $data['skin'] );
	return count( $data['step'] ) === 1 && count( $basic_steps ) === 1 && $basic_steps[0] === $step && $skin_match && ( in_array( $time, $data['time'], true ) || in_array( 'both', $data['time'], true ) );
}

/** Bounded deterministic recommendations based on genuine preference metadata.
 *
 * @param string $skin Canonical skin slug or unknown.
 * @param string $preference Canonical preference.
 * @param mixed  $budget Maximum per-product native price.
 * @return array WC products.
 */
function pousta_quiz_products( $skin, $preference, $budget = null ) {
	$concerns = pousta_quiz_concerns();
	if ( ! function_exists( 'wc_get_products' ) || ! in_array( $skin, array( 'unknown', 'dry', 'oily', 'normal', 'combination' ), true ) || ! isset( $concerns[ $preference ] ) || ( null !== $budget && ( ! is_numeric( $budget ) || ! is_finite( (float) $budget ) || $budget < 0 || $budget > 1000000000000 ) ) ) {
		return array();
	}
	$ranked = array();
	$query  = new WP_Query(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'no_found_rows'  => true,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Bounded native term query.
			'tax_query'      => array(
				array(
					'taxonomy' => 'pa_skin-concern',
					'field'    => 'slug',
					'terms'    => $concerns[ $preference ],
				),
			),
		)
	);
	foreach ( $query->posts as $product_id ) {
		$product = wc_get_product( $product_id );
		if ( ! $product instanceof WC_Product || ! pousta_recommend_eligible( $product, $budget ) || ! pousta_quiz_price_available( $product, $budget ) ) {
			continue;
		}
		$data  = pousta_recommend_dimensions( $product );
		$match = array_intersect( $concerns[ $preference ], $data['concern'] );
		if ( ! $match || ( 'unknown' !== $skin && ! pousta_recommend_skin_match( array( $skin ), $data['skin'] ) ) ) {
			continue;
		}
		$ranked[] = array(
			'product' => $product,
			'score'   => min( 4, 2 * count( array_unique( $match ) ) ) + ( 'unknown' === $skin ? 0 : 3 ),
		);
	}
	usort( $ranked, 'pousta_recommend_compare' );
	return array_map(
		static function ( $item ) {
			return $item['product'];
		},
		array_slice( $ranked, 0, 4 )
	);
}

/** Register a read-only discovery endpoint.
 *
 * @param string $path Route path.
 * @param string $callback Handler name.
 */
function pousta_discovery_route( $path, $callback ) {
	register_rest_route(
		'pousta/v1',
		$path,
		array(
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'callback'            => $callback,
		)
	);
}

/** Register a read-only POST endpoint; choices are never persisted or logged here. */
function pousta_quiz_route() {
	pousta_discovery_route( '/quiz', 'pousta_quiz_result' );
}
add_action( 'rest_api_init', 'pousta_quiz_route' );

/** Return rendered native cards for validated transient choices.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response Response.
 */
function pousta_quiz_result( $request ) {
	$skin       = $request->get_param( 'skin' );
	$preference = $request->get_param( 'preference' );
	$raw_budget = $request->get_param( 'budget' );
	if ( ! is_string( $skin ) || ! is_string( $preference ) || ! in_array( $skin, array( 'unknown', 'dry', 'oily', 'normal', 'combination' ), true ) || ! array_key_exists( $preference, pousta_quiz_concerns() ) || ( null !== $raw_budget && ( ! is_string( $raw_budget ) || ! preg_match( '/^\d{1,10}(?:\.\d{1,2})?$/D', $raw_budget ) ) ) ) {
		return new WP_REST_Response( array( 'message' => 'انتخاب‌ها معتبر نیستند.' ), 400 );
	}
	$budget   = null === $raw_budget ? null : (float) $raw_budget;
	$products = pousta_quiz_products( $skin, $preference, $budget );
	ob_start();
	pousta_home_cards( $products );
	$cards = ob_get_clean();
	$url   = pousta_wc_page_url( 'shop' );
	if ( null !== $budget ) {
		$url = add_query_arg( 'max_price', $raw_budget, $url );
	}
	if ( 'unknown' !== $skin ) {
		$term = get_term_by( 'slug', $skin, 'pa_skin-type' );
		if ( $term instanceof WP_Term ) {
			$url = add_query_arg( 'pousta_skin', $term->term_id, $url );
			$url = add_query_arg( 'pousta_quiz_match', '1', $url );
		}
	}
	$slugs = pousta_quiz_concerns()[ $preference ];
	if ( in_array( $preference, array( 'hydration', 'brightness' ), true ) ) {
		$url = add_query_arg( 'pousta_care', $preference, $url );
	}
	if ( count( $slugs ) === 1 ) {
		$term = get_term_by( 'slug', $slugs[0], 'pa_skin-concern' );
		if ( $term instanceof WP_Term ) {
			$url = add_query_arg( 'pousta_concern', $term->term_id, $url );
		}
	}
	$response = new WP_REST_Response(
		array(
			'html'  => $cards,
			'url'   => $url,
			'count' => count( $products ),
		)
	);
	$response->header( 'Cache-Control', 'no-store, private' );
	return $response;
}

/** Render a three-stage quiz in the existing homepage section. */
function pousta_quiz_form() {
	?>
	<form class="pousta-quiz" method="post" action="#skin-quiz" autocomplete="off" data-quiz novalidate data-endpoint="<?php echo esc_url( rest_url( 'pousta/v1/quiz' ) ); ?>">
		<p><?php esc_html_e( 'این انتخاب‌ها راهنمای خرید هستند و تشخیص پزشکی نیستند. پاسخ‌ها ذخیره نمی‌شوند؛ در صورت انتخاب لینک فروشگاه، فیلترهای عمومی در نشانی نمایش داده می‌شوند.', 'pousta' ); ?></p>
		<p data-quiz-progress aria-live="polite"><?php esc_html_e( 'مرحله ۱ از ۳', 'pousta' ); ?></p>
		<fieldset data-quiz-stage="1"><legend><?php esc_html_e( 'حدود دو ساعت بعد از شست‌وشو، پوست شما معمولاً چه احساسی دارد؟', 'pousta' ); ?></legend>
			<?php
			foreach ( array(
				'dry'         => 'خشک یا کشیده',
				'oily'        => 'براق در بیشتر صورت',
				'normal'      => 'معمولاً متعادل',
				'combination' => 'پیشانی و بینی چرب و گونه‌ها متعادل یا خشک',
				'unknown'     => 'مطمئن نیستم',
			) as $value => $label ) :
				?>
				<label><input type="radio" name="skin" value="<?php echo esc_attr( $value ); ?>" <?php checked( $value, 'unknown' ); ?>> <?php echo esc_html( $label ); ?></label>
			<?php endforeach; ?>
			<button type="button" data-quiz-next><?php esc_html_e( 'مرحله بعد', 'pousta' ); ?></button>
		</fieldset>
		<fieldset data-quiz-stage="2" hidden><legend><?php esc_html_e( 'اولویت اصلی شما در مراقبت روزانه چیست؟', 'pousta' ); ?></legend>
			<?php
			foreach ( array(
				'hydration'  => 'آبرسانی و مراقبت از سد پوستی',
				'oil'        => 'کنترل چربی و ظاهر منافذ',
				'brightness' => 'شفافیت و محافظت در برابر آفتاب',
			) as $value => $label ) :
				?>
				<label><input type="radio" name="preference" value="<?php echo esc_attr( $value ); ?>" required> <?php echo esc_html( $label ); ?></label>
			<?php endforeach; ?>
			<label for="pousta-quiz-budget"><?php esc_html_e( 'حداکثر قیمت هر محصول (اختیاری)', 'pousta' ); ?> <?php echo function_exists( 'get_woocommerce_currency_symbol' ) ? wp_kses_post( get_woocommerce_currency_symbol() ) : ''; ?><input id="pousta-quiz-budget" name="budget" type="number" min="0" max="9999999999" step="0.01" inputmode="decimal"></label>
			<button type="button" data-quiz-back><?php esc_html_e( 'بازگشت', 'pousta' ); ?></button> <button type="submit"><?php esc_html_e( 'مشاهده پیشنهادها', 'pousta' ); ?></button>
		</fieldset>
		<div data-quiz-stage="3" hidden><h3 tabindex="-1"><?php esc_html_e( 'نتیجه انتخاب شما', 'pousta' ); ?></h3><p data-quiz-summary></p><p><?php esc_html_e( 'پیشنهادها بر اساس انتخاب شما و مشخصات ثبت‌شدهٔ محصولات هستند؛ تشخیص پزشکی محسوب نمی‌شوند.', 'pousta' ); ?></p><div data-quiz-result aria-live="polite"></div><a data-quiz-catalog href="<?php echo esc_url( pousta_wc_page_url( 'shop' ) ); ?>"><?php esc_html_e( 'مشاهده محصولات فروشگاه', 'pousta' ); ?></a><p><?php esc_html_e( 'در صورت انتخاب، پاسخ‌ها فقط در همین صفحه به روتین منتقل می‌شوند.', 'pousta' ); ?></p><button type="button" data-routine-from-quiz data-drawer="pousta-routine" aria-controls="pousta-routine" aria-expanded="false"><?php esc_html_e( 'بررسی روتین', 'pousta' ); ?></button> <button type="button" data-quiz-back><?php esc_html_e( 'بازگشت', 'pousta' ); ?></button> <button type="button" data-quiz-restart><?php esc_html_e( 'شروع دوباره', 'pousta' ); ?></button></div>
		<noscript><p><?php esc_html_e( 'برای استفاده از آزمون، جاوااسکریپت لازم است.', 'pousta' ); ?></p></noscript>
	</form>
	<?php
}

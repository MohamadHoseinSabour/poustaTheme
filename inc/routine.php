<?php
/** Native, non-diagnostic routine discovery and cart integration.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

/** Canonical ordered basic slots for each daily period. */
function pousta_routine_slots() {
	return array(
		'am' => array( 'cleanser', 'moisturizer', 'sunscreen' ),
		'pm' => array( 'cleanser', 'moisturizer' ),
	);
}

/** Validate bounded, transient preferences.
 *
 * @param mixed $skin Selected skin.
 * @param mixed $concern Selected preference.
 * @param mixed $time Selected period.
 * @param mixed $budget Maximum price string or null.
 * @return bool Validity.
 */
function pousta_routine_valid_preferences( $skin, $concern, $time, $budget ) {
	return is_string( $skin ) && in_array( $skin, array( 'unknown', 'dry', 'oily', 'normal', 'combination' ), true )
		&& is_string( $concern ) && array_key_exists( $concern, pousta_quiz_concerns() )
		&& is_string( $time ) && in_array( $time, array( 'am', 'pm', 'both' ), true )
		&& ( null === $budget || ( is_string( $budget ) && 1 === preg_match( '/^\d{1,10}(?:\.\d{1,2})?$/D', $budget ) ) );
}

/** Get bounded, real candidates for one required slot.
 *
 * @param string     $skin Skin slug.
 * @param string     $preference Care preference.
 * @param string     $time Period.
 * @param string     $step Slot.
 * @param float|null $budget Maximum price.
 * @return array Ranked candidate data.
 */
function pousta_routine_candidates( $skin, $preference, $time, $step, $budget = null ) {
	$slots = pousta_routine_slots();
	if ( ! isset( $slots[ $time ] ) || ! in_array( $step, $slots[ $time ], true ) || ! array_key_exists( $preference, pousta_quiz_concerns() ) ) {
		return array();
	}
	$query  = new WP_Query(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'no_found_rows'  => true,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Bounded query on an explicit required slot.
			'tax_query'      => array(
				array(
					'taxonomy' => 'pa_routine-step',
					'field'    => 'slug',
					'terms'    => array( $step ),
				),
			),
		)
	);
	$ranked = array();
	foreach ( $query->posts as $id ) {
		$product = wc_get_product( $id );
		if ( ! $product instanceof WC_Product || ! in_array( $product->get_type(), array( 'simple', 'variable' ), true ) || ! pousta_quiz_routine_slot( $product, $skin, $step, $time, $budget ) ) {
			continue;
		}
		$data     = pousta_recommend_dimensions( $product );
		$ranked[] = array(
			'product' => $product,
			'score'   => count( array_intersect( pousta_quiz_concerns()[ $preference ], $data['concern'] ) ),
		);
	}
	usort( $ranked, 'pousta_recommend_compare' );
	return array_slice( $ranked, 0, 4 );
}

/** Shape one purchasable variation without guessing its price or stock.
 *
 * @param WC_Product_Variation $variation Child variation.
 * @param float|null           $budget Optional maximum.
 * @return array|null Public choice or null.
 */
function pousta_routine_variation( $variation, $budget ) {
	$price = $variation->get_price();
	if ( ! $variation->variation_is_visible() || ! $variation->is_purchasable() || 'instock' !== $variation->get_stock_status() || ! $variation->is_in_stock() || '' === $price || ( null !== $budget && (float) $price > $budget ) ) {
		return null;
	}
	$attributes = $variation->get_variation_attributes();
	if ( ! $attributes ) {
		return null;
	}
	return array(
		'id'         => $variation->get_id(),
		'attributes' => $attributes,
		'label'      => wp_strip_all_tags( wc_get_formatted_variation( $variation, true, false, true ) ),
		'price'      => (float) $price,
		'price_text' => wp_specialchars_decode( wp_strip_all_tags( wc_price( (float) $price ) ), ENT_QUOTES ),
		'max'        => $variation->get_max_purchase_quantity() < 0 ? 20 : min( 20, $variation->get_max_purchase_quantity() ),
	);
}

/** Expand real wildcard variation options, with a strict cap for the MVP.
 *
 * @param WC_Product_Variable $product Variable parent.
 * @param array               $choice Valid variation choice.
 * @return array Explicit selectable combinations.
 */
function pousta_routine_expand_variation( $product, $choice ) {
	$all_options = $product->get_variation_attributes();
	$expanded    = array( $choice );
	foreach ( $choice['attributes'] as $key => $value ) {
		if ( '' !== $value ) {
			continue;
		}
		$name = 0 === strpos( $key, 'attribute_' ) ? substr( $key, 10 ) : '';
		if ( ! $name || empty( $all_options[ $name ] ) || count( $all_options[ $name ] ) * count( $expanded ) > 40 ) {
			return array();
		}
		$next = array();
		foreach ( $expanded as $entry ) {
			foreach ( $all_options[ $name ] as $option ) {
				$combination                       = $entry;
				$combination['attributes'][ $key ] = taxonomy_exists( $name ) ? sanitize_title( $option ) : $option;
				$combination['label']              = trim( $entry['label'] . ' ' . wc_attribute_label( $name, $product ) . ': ' . $option );
				$next[]                            = $combination;
			}
		}
		$expanded = $next;
	}
	return $expanded;
}

/** Format one eligible product with native image, URL, price and available children.
 *
 * @param array      $candidate Ranked candidate.
 * @param float|null $budget Optional maximum.
 * @return array|null Public item or null.
 */
function pousta_routine_item( $candidate, $budget ) {
	$product = $candidate['product'];
	$choices = array();
	if ( $product instanceof WC_Product_Variable ) {
		foreach ( array_slice( $product->get_children(), 0, 40 ) as $id ) {
			$variation = wc_get_product( $id );
			$choice    = $variation instanceof WC_Product_Variation ? pousta_routine_variation( $variation, $budget ) : null;
			if ( $choice ) {
				$choices = array_merge( $choices, pousta_routine_expand_variation( $product, $choice ) );
				if ( count( $choices ) >= 40 ) {
					$choices = array_slice( $choices, 0, 40 );
					break;
				}
			}
		}
		if ( ! $choices ) {
			return null;
		}
	} else {
		$choices[] = array(
			'id'         => 0,
			'attributes' => array(),
			'label'      => '',
			'price'      => (float) $product->get_price(),
			'price_text' => wp_specialchars_decode( wp_strip_all_tags( wc_price( $product->get_price() ) ), ENT_QUOTES ),
			'max'        => $product->get_max_purchase_quantity() < 0 ? 20 : min( 20, $product->get_max_purchase_quantity() ),
		);
	}
	$image = wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_thumbnail' );
	if ( ! $image || ! pousta_local_media_url( $image ) ) {
		$image = '';
	}
	return array(
		'id'      => $product->get_id(),
		'name'    => $product->get_name(),
		'url'     => get_permalink( $product->get_id() ),
		'image'   => $image,
		'reason'  => $candidate['score'] ? 'مرحله، زمان، سازگاری پوست و نیاز انتخابی در مشخصات محصول ثبت شده‌اند.' : 'مرحله، زمان و سازگاری پوست در مشخصات محصول ثبت شده‌اند؛ نیاز انتخابی برچسب نخورده است.',
		'choices' => $choices,
		'max'     => $product->is_sold_individually() ? 1 : 20,
	);
}

/** Register a public read-only POST route; results contain no private data. */
function pousta_routine_register_route() {
	pousta_discovery_route( '/routine', 'pousta_routine_results' );
}
add_action( 'rest_api_init', 'pousta_routine_register_route' );

/** Load the shared routine interface wherever the navigation is rendered. */
function pousta_routine_assets() {
	$version = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'pousta-routine', get_template_directory_uri() . '/assets/css/routine.css', array( 'pousta-shell' ), $version );
	wp_enqueue_script(
		'pousta-routine',
		get_template_directory_uri() . '/assets/js/routine.js',
		array( 'pousta-drawers' ),
		$version,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
}
add_action( 'wp_enqueue_scripts', 'pousta_routine_assets' );

/** Render the one shared routine builder inside the existing drawer. */
function pousta_routine_view() {
	?>
	<form data-routine method="post" action="#pousta-routine" autocomplete="off" data-endpoint="<?php echo esc_url( rest_url( 'pousta/v1/routine' ) ); ?>" data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-cart="<?php echo esc_url( pousta_wc_page_url( 'cart' ) ); ?>" data-currency="<?php echo esc_attr( function_exists( 'get_woocommerce_currency_symbol' ) ? wp_specialchars_decode( wp_strip_all_tags( get_woocommerce_currency_symbol() ), ENT_QUOTES ) : '' ); ?>" data-decimals="<?php echo esc_attr( function_exists( 'wc_get_price_decimals' ) ? wc_get_price_decimals() : 0 ); ?>" data-format="<?php echo esc_attr( function_exists( 'get_woocommerce_price_format' ) ? wp_specialchars_decode( wp_strip_all_tags( get_woocommerce_price_format() ), ENT_QUOTES ) : '%1$s%2$s' ); ?>" data-thousand="<?php echo esc_attr( function_exists( 'wc_get_price_thousand_separator' ) ? wc_get_price_thousand_separator() : ',' ); ?>" data-decimal="<?php echo esc_attr( function_exists( 'wc_get_price_decimal_separator' ) ? wc_get_price_decimal_separator() : '.' ); ?>">
		<p class="routine-intro"><?php esc_html_e( 'پیشنهادها بر پایه مشخصات ثبت‌شدهٔ محصولات هستند و تشخیص پزشکی نیستند. انتخاب‌ها ذخیره نمی‌شوند.', 'pousta' ); ?></p>
		<div class="routine-preferences">
		<label><?php esc_html_e( 'نوع پوست', 'pousta' ); ?><select name="skin"><option value="unknown"><?php esc_html_e( 'مطمئن نیستم', 'pousta' ); ?></option><option value="dry"><?php esc_html_e( 'خشک', 'pousta' ); ?></option><option value="oily"><?php esc_html_e( 'چرب', 'pousta' ); ?></option><option value="normal"><?php esc_html_e( 'معمولی', 'pousta' ); ?></option><option value="combination"><?php esc_html_e( 'مختلط', 'pousta' ); ?></option></select></label>
		<label><?php esc_html_e( 'اولویت مراقبت', 'pousta' ); ?><select name="concern"><option value="hydration"><?php esc_html_e( 'آبرسانی و سد پوستی', 'pousta' ); ?></option><option value="oil"><?php esc_html_e( 'کنترل چربی و ظاهر منافذ', 'pousta' ); ?></option><option value="brightness"><?php esc_html_e( 'شفافیت و محافظت آفتاب', 'pousta' ); ?></option></select></label>
		<label><?php esc_html_e( 'زمان استفاده', 'pousta' ); ?><select name="time"><option value="both"><?php esc_html_e( 'صبح و شب', 'pousta' ); ?></option><option value="am"><?php esc_html_e( 'صبح', 'pousta' ); ?></option><option value="pm"><?php esc_html_e( 'شب', 'pousta' ); ?></option></select></label>
		<label><?php esc_html_e( 'حداکثر قیمت هر محصول (اختیاری)', 'pousta' ); ?> <?php echo function_exists( 'get_woocommerce_currency_symbol' ) ? wp_kses_post( get_woocommerce_currency_symbol() ) : ''; ?><input name="budget" type="number" min="0" max="9999999999" step="0.01" inputmode="decimal"></label>
		</div>
		<button class="routine-submit" type="submit"><?php esc_html_e( 'مشاهده پیشنهادهای روتین', 'pousta' ); ?></button>
		<div data-routine-results aria-live="polite"></div>
	</form>
	<?php
}

/** Return slot suggestions without persisting preferences.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response Response.
 */
function pousta_routine_results( $request ) {
	$skin = $request->get_param( 'skin' );
	if ( ! is_string( $skin ) ) {
		return new WP_REST_Response( array( 'message' => 'انتخاب پوست معتبر نیست.' ), 400 );
	}
	$concern = $request->get_param( 'concern' );
	$time    = $request->get_param( 'time' );
	$budget  = $request->get_param( 'budget' );
	if ( ! function_exists( 'wc_get_product' ) || ! pousta_routine_valid_preferences( $skin, $concern, $time, $budget ) ) {
		return new WP_REST_Response( array( 'message' => 'انتخاب‌ها معتبر نیستند.' ), 400 );
	}
	$maximum = null === $budget ? null : (float) $budget;
	$result  = array();
	foreach ( pousta_routine_slots() as $period => $slots ) {
		if ( 'both' !== $time && $time !== $period ) {
			continue;
		}
		foreach ( $slots as $slot ) {
			$items = array();
			foreach ( pousta_routine_candidates( $skin, $concern, $period, $slot, $maximum ) as $candidate ) {
				$item = pousta_routine_item( $candidate, $maximum );
				if ( $item ) {
					if ( 'unknown' === $skin ) {
						$item['reason'] = 'این محصول صراحتاً مناسب همهٔ انواع پوست برچسب خورده و مرحله و زمان آن ثبت شده است.';
					}
					$items[] = $item;
				}
			}
			$result[] = array(
				'period' => $period,
				'slot'   => $slot,
				'items'  => $items,
			);
		}
	}
	$response = new WP_REST_Response( array( 'slots' => $result ) );
	$response->header( 'Cache-Control', 'no-store, private' );
	return $response;
}

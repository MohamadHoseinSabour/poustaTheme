<?php
/** Bounded non-medical product discovery rules, version 1.
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;

/** Return terms as stable slugs for a product and known taxonomy.
 *
 * @param int    $id Product ID.
 * @param string $taxonomy Approved taxonomy.
 * @return string[] Term slugs.
 */
function pousta_recommend_terms( $id, $taxonomy ) {
	$terms = get_the_terms( $id, $taxonomy );
	return is_array( $terms ) ? array_values( wp_list_pluck( $terms, 'slug' ) ) : array();
}

/** Explicit suitability matches; empty metadata is unknown, not universal.
 *
 * @param string[] $left Source skin slugs.
 * @param string[] $right Candidate skin slugs.
 * @return bool Whether an explicit match exists.
 */
function pousta_recommend_skin_match( $left, $right ) {
	if ( ! $left || ! $right ) {
		return false;
	}
	return in_array( 'suitable-all', $left, true ) || in_array( 'suitable-all', $right, true ) || (bool) array_intersect( $left, $right );
}

/** Rank similarities; null denotes an ineligible or meaningless match.
 *
 * @param array $source Source dimensions.
 * @param array $candidate Candidate dimensions.
 * @return array|null Score and reasons.
 */
function pousta_recommend_score( $source, $candidate ) {
	$skin = pousta_recommend_skin_match( $source['skin'], $candidate['skin'] );
	if ( $source['skin'] && $candidate['skin'] && ! $skin ) {
		return null;
	}
	$category   = (bool) array_intersect( $source['category'], $candidate['category'] );
	$concern    = count( array_unique( array_intersect( $source['concern'], $candidate['concern'] ) ) );
	$ingredient = count( array_unique( array_intersect( $source['ingredient'], $candidate['ingredient'] ) ) );
	if ( ! $category && ! $concern && ! $ingredient ) {
		return null;
	}
	$reasons = array();
	if ( $category ) {
		$reasons[] = 'دسته‌بندی مشترک'; }
	if ( $skin ) {
		$reasons[] = 'نوع پوست مشترک'; }
	if ( $concern ) {
		$reasons[] = 'نیاز پوست مشترک'; }
	if ( $ingredient ) {
		$reasons[] = 'ویژگی ترکیبات مشترک'; }
	return array(
		'score'   => ( $category ? 4 : 0 ) + ( $skin ? 3 : 0 ) + min( 4, 2 * $concern ) + min( 2, $ingredient ),
		'reasons' => $reasons,
	);
}

/** Decide whether two explicitly tagged products can fill different basic steps.
 *
 * @param array  $source Source dimensions.
 * @param array  $candidate Candidate dimensions.
 * @param string $time Optional selected time am/pm.
 * @return bool Whether the basic discovery rule matches.
 */
function pousta_recommend_routine_match( $source, $candidate, $time = '' ) {
	$basic = array( 'cleanser', 'moisturizer', 'sunscreen' );
	$left  = array_values( array_intersect( $basic, $source['step'] ) );
	$right = array_values( array_intersect( $basic, $candidate['step'] ) );
	if ( count( $left ) !== 1 || count( $right ) !== 1 || $left[0] === $right[0] || ! pousta_recommend_skin_match( $source['skin'], $candidate['skin'] ) ) {
		return false;
	}
	if ( $source['concern'] && ! array_intersect( $source['concern'], $candidate['concern'] ) ) {
		return false;
	}
	foreach ( array( 'am', 'pm' ) as $part ) {
		if ( $time && $time !== $part ) {
			continue; }
		if ( 'pm' === $part && ( 'sunscreen' === $left[0] || 'sunscreen' === $right[0] ) ) {
			continue; }
		$source_time    = in_array( $part, $source['time'], true ) || in_array( 'both', $source['time'], true );
		$candidate_time = in_array( $part, $candidate['time'], true ) || in_array( 'both', $candidate['time'], true );
		if ( $source_time && $candidate_time ) {
			return true; }
	}
	return false;
}

/** Extract supported dimensions from native WC product data.
 *
 * @param WC_Product $product Product.
 * @return array Dimensions.
 */
function pousta_recommend_dimensions( $product ) {
	$id = $product->get_id();
	return array(
		'category'   => $product->get_category_ids(),
		'skin'       => pousta_recommend_terms( $id, 'pa_skin-type' ),
		'concern'    => pousta_recommend_terms( $id, 'pa_skin-concern' ),
		'ingredient' => pousta_recommend_terms( $id, 'pa_active-ingredient' ),
		'step'       => pousta_recommend_terms( $id, 'pa_routine-step' ),
		'time'       => pousta_recommend_terms( $id, 'pa_time-of-use' ),
	);
}

/** Check public catalog eligibility, including a bounded variable-product check.
 *
 * @param WC_Product $product Product.
 * @param float|null $budget Optional maximum price in native shop units.
 * @return bool Eligibility.
 */
function pousta_recommend_eligible( $product, $budget = null ) {
	if ( 'publish' !== $product->get_status() || ! in_array( $product->get_catalog_visibility(), array( 'visible', 'catalog' ), true ) || '' !== get_post_field( 'post_password', $product->get_id() ) || $product->is_type( 'variation' ) || 'instock' !== $product->get_stock_status() || ! $product->is_in_stock() || ! $product->is_purchasable() ) {
		return false;
	}
	if ( $product->is_type( 'variable' ) ) {
		foreach ( array_slice( $product->get_children(), 0, 40 ) as $child_id ) {
			$child = wc_get_product( $child_id );
			if ( $child instanceof WC_Product_Variation && $child->variation_is_visible() && $child->is_purchasable() && 'instock' === $child->get_stock_status() && $child->is_in_stock() && ( null === $budget || (float) $child->get_price() <= $budget ) ) {
				return true;
			}
		}
		return false;
	}
	return null === $budget || ( '' !== $product->get_price() && (float) $product->get_price() <= $budget );
}

/** Compare ranked products by score, then stable product ID.
 *
 * @param array $a First ranked item.
 * @param array $b Second ranked item.
 * @return int Sort order.
 */
function pousta_recommend_compare( $a, $b ) {
	return $a['score'] === $b['score'] ? $a['product']->get_id() <=> $b['product']->get_id() : $b['score'] <=> $a['score'];
}

/** Deterministic bounded selection reusable by later features.
 *
 * @param mixed  $source Source product.
 * @param string $mode related or complementary.
 * @param array  $options Optional exclude IDs, time and max_price.
 * @return array[] Candidate product, score and reasons.
 */
function pousta_recommend_products( $source, $mode = 'related', $options = array() ) {
	if ( ! function_exists( 'wc_get_products' ) || ! $source instanceof WC_Product || ! in_array( $mode, array( 'related', 'complementary' ), true ) ) {
		return array();
	}
	if ( isset( $options['time'] ) && ! in_array( $options['time'], array( '', 'am', 'pm' ), true ) ) {
		return array();
	}
	if ( isset( $options['max_price'] ) && ( ! is_numeric( $options['max_price'] ) || ! is_finite( (float) $options['max_price'] ) || (float) $options['max_price'] < 0 || (float) $options['max_price'] > 1000000000000 ) ) {
		return array();
	}
	$exclude   = isset( $options['exclude'] ) && is_array( $options['exclude'] ) ? array_map( 'absint', array_slice( $options['exclude'], 0, 100 ) ) : array();
	$exclude[] = $source->get_id();
	$time      = isset( $options['time'] ) && in_array( $options['time'], array( 'am', 'pm' ), true ) ? $options['time'] : '';
	$budget    = isset( $options['max_price'] ) ? (float) $options['max_price'] : null;
	$products  = wc_get_products(
		array(
			'limit'   => 100,
			'status'  => 'publish',
			'orderby' => 'ID',
			'order'   => 'ASC',
			'exclude' => $exclude,
			'return'  => 'objects',
		)
	);
	$ids       = array();
	foreach ( $products as $product ) {
		if ( $product instanceof WC_Product ) {
			$ids[] = $product->get_id(); }
	}
	if ( $ids ) {
		update_object_term_cache( $ids, 'product' ); }
	$source_data = pousta_recommend_dimensions( $source );
	$results     = array();
	foreach ( $products as $product ) {
		if ( ! $product instanceof WC_Product || in_array( $product->get_id(), $exclude, true ) || ! pousta_recommend_eligible( $product, $budget ) ) {
			continue; }
		$data = pousta_recommend_dimensions( $product );
		$rank = pousta_recommend_score( $source_data, $data );
		if ( 'complementary' === $mode ) {
			if ( ! pousta_recommend_routine_match( $source_data, $data, $time ) ) {
				continue; }
			$rank = $rank ? $rank : array(
				'score'   => 3,
				'reasons' => array(),
			);
			array_unshift( $rank['reasons'], 'مرحله متفاوت و زمان استفاده مشترک' );
		}
		if ( ! $rank ) {
			continue; }
		$results[] = array(
			'product' => $product,
			'score'   => $rank['score'],
			'reasons' => $rank['reasons'],
		);
	}
	usort( $results, 'pousta_recommend_compare' );
	return array_slice( $results, 0, 4 );
}

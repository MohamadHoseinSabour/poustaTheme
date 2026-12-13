<?php
/** Run with wp eval-file on the private development installation only. */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) || 'local-development' !== getenv( 'POUSTA_DEMO_ALLOW' ) ) {
	throw new RuntimeException( 'Explicit local WP-CLI test authorization required.' );
}

$created = array();
$checks  = 0;
$check   = static function ( $condition, $message ) use ( &$checks ) {
	++$checks;
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
};
$make = static function ( $skin, $concern, $step, $time, $price = '100' ) use ( &$created ) {
	$product = new WC_Product_Simple();
	$product->set_name( 'Pousta P11 disposable rule fixture' );
	$product->set_status( 'publish' );
	$product->set_regular_price( $price );
	$product->set_stock_status( 'instock' );
	$id = $product->save();
	$created[] = $id;
	foreach ( array( 'pa_skin-type' => $skin, 'pa_skin-concern' => $concern, 'pa_routine-step' => $step, 'pa_time-of-use' => $time ) as $tax => $terms ) {
		wp_set_object_terms( $id, $terms, $tax );
	}
	return wc_get_product( $id );
};
try {
	$first = $make( array( 'dry' ), array( 'hydration' ), array( 'cleanser' ), array( 'both' ) );
	$second = $make( array( 'dry' ), array( 'hydration' ), array( 'cleanser' ), array( 'both' ) );
	$skin_fixtures = array();
	foreach ( array( 'dry', 'oily', 'normal', 'combination' ) as $skin_slug ) {
		$skin_fixtures[ $skin_slug ] = $make( array( $skin_slug ), array( 'oil-control' ), array( 'cleanser' ), array( 'both' ), '0.01' );
	}
	$bright = $make( array( 'dry' ), array( 'brightness' ), array( 'moisturizer' ), array( 'am' ), '0.01' );
	$all = $make( array( 'suitable-all' ), array( 'hydration' ), array( 'moisturizer' ), array( 'am' ) );
	$wrong = $make( array( 'oily' ), array( 'hydration' ), array( 'cleanser' ), array( 'both' ) );
	$unknown = $make( array(), array( 'hydration' ), array( 'cleanser' ), array( 'both' ) );
	$hidden = $make( array( 'dry' ), array( 'hydration' ), array( 'cleanser' ), array( 'both' ) );
	$hidden->set_catalog_visibility( 'hidden' );
	$hidden->save();
	$out = $make( array( 'dry' ), array( 'hydration' ), array( 'cleanser' ), array( 'both' ) );
	$out->set_stock_status( 'outofstock' );
	$out->save();
	$draft = $make( array( 'dry' ), array( 'hydration' ), array( 'cleanser' ), array( 'both' ) );
	$draft->set_status( 'draft' );
	$draft->save();
	$private = $make( array( 'dry' ), array( 'hydration' ), array( 'cleanser' ), array( 'both' ) );
	$private->set_status( 'private' );
	$private->save();
	$protected = $make( array( 'dry' ), array( 'hydration' ), array( 'cleanser' ), array( 'both' ) );
	wp_update_post( array( 'ID' => $protected->get_id(), 'post_password' => 'p11-disposable-password' ) );
	$no_price = $make( array( 'dry' ), array( 'hydration' ), array( 'cleanser' ), array( 'both' ), '' );
	$variable = new WC_Product_Variable();
	$variable->set_name( 'Pousta P11 disposable rule fixture' );
	$variable->set_status( 'publish' );
	$attr = new WC_Product_Attribute();
	$attr->set_name( 'format' );
	$attr->set_options( array( 'first', 'second' ) );
	$attr->set_variation( true );
	$variable->set_attributes( array( $attr ) );
	$variable_id = $variable->save();
	$created[] = $variable_id;
	$variation = new WC_Product_Variation();
	$variation->set_parent_id( $variable_id );
	$variation->set_attributes( array( 'format' => 'first' ) );
	$variation->set_regular_price( '150' );
	$variation->set_stock_status( 'instock' );
	$variation_id = $variation->save();
	$created[] = $variation_id;
	WC_Product_Variable::sync( $variable_id );
	$variable = wc_get_product( $variable_id );
	$check( pousta_quiz_routine_slot( $first, 'dry', 'cleanser', 'am', 100 ), 'matching slot rejected' );
	$check( ! pousta_quiz_routine_slot( $first, 'dry', 'cleanser', 'am', 99 ), 'budget exceeded' );
	$check( pousta_quiz_routine_slot( $all, 'dry', 'moisturizer', 'am' ), 'all-skin rejected' );
	$check( ! pousta_quiz_routine_slot( $all, 'dry', 'moisturizer', 'pm' ), 'time mismatch accepted' );
	$check( ! pousta_quiz_routine_slot( $wrong, 'dry', 'cleanser', 'am' ), 'skin mismatch accepted' );
	$check( ! pousta_quiz_routine_slot( $unknown, 'dry', 'cleanser', 'am' ), 'unknown skin accepted' );
	$check( ! pousta_quiz_routine_slot( $hidden, 'dry', 'cleanser', 'am' ), 'hidden product accepted' );
	$check( ! pousta_quiz_routine_slot( $out, 'dry', 'cleanser', 'am' ), 'out of stock accepted' );
	$check( ! pousta_recommend_eligible( $draft ) && ! pousta_recommend_eligible( $private ) && ! pousta_recommend_eligible( $protected ) && ! pousta_recommend_eligible( $no_price ), 'non-public or non-purchasable product accepted' );
	$check( pousta_recommend_eligible( $variable, 150 ) && ! pousta_recommend_eligible( $variable, 149 ), 'variable budget incorrect' );
	$check( pousta_quiz_price_available( $variable, 150 ) && ! pousta_quiz_price_available( $variable, 149 ), 'variable advertised price or budget incorrect' );
	$cheap = new WC_Product_Variation();
	$cheap->set_parent_id( $variable_id );
	$cheap->set_attributes( array( 'format' => 'second' ) );
	$cheap->set_regular_price( '100' );
	$cheap->set_stock_status( 'outofstock' );
	$created[] = $cheap->save();
	WC_Product_Variable::sync( $variable_id );
	$variable = wc_get_product( $variable_id );
	$check( (float) $variable->get_variation_price( 'min', false ) !== 100.0 || ! pousta_quiz_price_available( $variable ), 'unavailable cheaper advertised variation accepted' );
	$variation->set_stock_status( 'outofstock' );
	$variation->save();
	WC_Product_Variable::sync( $variable_id );
	$check( ! pousta_recommend_eligible( wc_get_product( $variable_id ) ), 'unavailable variation accepted' );
	$check( ! pousta_quiz_price_available( wc_get_product( $variable_id ) ), 'unavailable advertised price accepted' );
	$check( ! pousta_quiz_routine_slot( $first, 'dry', 'sunscreen', 'pm' ), 'pm sunscreen accepted' );
	foreach ( $skin_fixtures as $skin_slug => $fixture ) {
		$ids = array_map( static function ( $p ) { return $p->get_id(); }, pousta_quiz_products( $skin_slug, 'oil', 0.01 ) );
		$check( in_array( $fixture->get_id(), $ids, true ), 'explicit skin mapping failed: ' . $skin_slug );
	}
	$bright_ids = array_map( static function ( $p ) { return $p->get_id(); }, pousta_quiz_products( 'dry', 'brightness', 0.01 ) );
	$check( in_array( $bright->get_id(), $bright_ids, true ), 'brightness metadata mapping failed' );
	$check( pousta_recommend_compare( array( 'product' => $first, 'score' => 3 ), array( 'product' => $second, 'score' => 3 ) ) < 0, 'stable ID tie-break incorrect' );
	$check( array() === pousta_quiz_products( 'invalid', 'oil' ), 'invalid skin accepted' );
	$check( array() === pousta_quiz_products( 'dry', 'invalid' ), 'invalid preference accepted' );
	$check( array() === pousta_quiz_products( 'dry', 'hydration', -1 ), 'invalid budget accepted' );
	$one = array_map( static function ( $p ) { return $p->get_id(); }, pousta_quiz_products( 'dry', 'hydration' ) );
	$two = array_map( static function ( $p ) { return $p->get_id(); }, pousta_quiz_products( 'dry', 'hydration' ) );
	$check( $one === $two, 'ranking unstable' );
	$check( ! in_array( $wrong->get_id(), $one, true ) && ! in_array( $hidden->get_id(), $one, true ) && ! in_array( $out->get_id(), $one, true ), 'ineligible product returned' );
	echo "P11 rule checks passed: $checks\n";
} finally {
	foreach ( $created as $id ) {
		wp_delete_post( $id, true );
	}
}

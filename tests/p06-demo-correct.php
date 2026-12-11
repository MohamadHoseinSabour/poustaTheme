<?php
/** Explicit P06 local-only correction of P05-owned hypothetical demo data. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) || 'local-development' !== getenv( 'POUSTA_DEMO_ALLOW' ) ) { throw new Exception( 'Authorized local WP-CLI only.' ); }
function pousta_p06_demo_id( $key, $type = 'product' ) {
	$ids = get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'numberposts' => 2, 'fields' => 'ids', 'meta_key' => '_pousta_demo_key', 'meta_value' => $key ) );
	if ( count( $ids ) !== 1 ) { throw new Exception( 'Expected unique demo key: ' . $key ); }
	return (int) $ids[0];
}
function pousta_p06_term_id( $taxonomy, $slug ) {
	$term = get_term_by( 'slug', $slug, $taxonomy );
	if ( ! $term ) { throw new Exception( 'Missing canonical or previous term: ' . $slug ); }
	return (int) $term->term_id;
}
function pousta_p06_replace_attribute( &$attributes, $taxonomy, $expected, $replacement ) {
	if ( ! isset( $attributes[ $taxonomy ] ) ) { return false; }
	$old = $attributes[ $taxonomy ];
	$expected_id = pousta_p06_term_id( $taxonomy, $expected );
	$options = array_map( 'intval', $old->get_options() ); sort( $options );
	if ( $options !== array( $expected_id ) || $old->get_variation() ) { return false; }
	if ( '' === $replacement ) { unset( $attributes[ $taxonomy ] ); return true; }
	$a = new WC_Product_Attribute(); $a->set_id( wc_attribute_taxonomy_id_by_name( $taxonomy ) ); $a->set_name( $taxonomy ); $a->set_options( array( pousta_p06_term_id( $taxonomy, $replacement ) ) ); $a->set_visible( true ); $a->set_variation( false ); $attributes[ $taxonomy ] = $a; return true;
}
$changed=array();
for ( $n=1; $n<=12; $n++ ) {
	$id=pousta_p06_demo_id( 'product-'.$n ); $p=wc_get_product($id); if ( ! $p ) { throw new Exception( 'Missing product' ); }
	$expected_category=$n<=3?'sunscreen':($n<=6?'cleansers':($n<=9?'serums':'moisturizers')); $term=get_term_by('slug',$expected_category,'product_cat'); if(!$term || !in_array((int)$term->term_id,$p->get_category_ids(),true)){continue;}
	if ( get_post_meta($id,'_pousta_p06_routine_reviewed',true) ) { continue; }
	$attrs=$p->get_attributes(); $old_step=$n%2?'pousta-demo-cleanse':'pousta-demo-care'; $old_time=$n%2?'pousta-demo-morning':'pousta-demo-evening';
	$step=$n<=3?'sunscreen':($n<=6?'cleanser':($n<=9?'':'moisturizer')); $time=$n<=3?'am':($n<=6?'both':($n<=9?'':'both'));
	$updated=array(); if (pousta_p06_replace_attribute($attrs,'pa_routine-step',$old_step,$step)) {$updated[]='step';} if (pousta_p06_replace_attribute($attrs,'pa_time-of-use',$old_time,$time)) {$updated[]='time';}
	if (5===$n && pousta_p06_replace_attribute($attrs,'pa_skin-concern','oil-control','hydration')) {$updated[]='sample concern';}
	if (10===$n && pousta_p06_replace_attribute($attrs,'pa_skin-type','oily','dry')) {$updated[]='sample skin';}
	if($updated){$p->set_attributes($attrs);$p->save();update_post_meta($id,'_pousta_p06_routine_reviewed','1');$changed[$id]=$updated;}
}
$gallery=array(pousta_p06_demo_id('media-p05-apply','attachment'),pousta_p06_demo_id('media-p05-set','attachment'));
$details=array(1=>array('media-p05-bag','نمونهٔ نمایشی ضدآفتاب؛ تصاویر مفهومی‌اند و بسته‌بندی واقعی کالا نیستند.'),10=>array('media-p05-open','نمونهٔ نمایشی مرطوب‌کننده؛ تصاویر و مشخصات صرفاً برای آزمون فروشگاه هستند.'));
$detail_changed=array();
foreach($details as $n=>$detail){$id=pousta_p06_demo_id('product-'.$n);$p=wc_get_product($id);$dirty=false;if(!$p->get_gallery_image_ids() && (int)$p->get_image_id()===pousta_p06_demo_id($detail[0],'attachment')){$p->set_gallery_image_ids($gallery);$dirty=true;}$old_short='نمونه توسعه؛ قابل سفارش واقعی نیست.';$old_full='این محصول و قیمت آن صرفاً داده نمایشی برای توسعه است. تصویر، مفهومی است و بسته‌بندی واقعی کالا را نشان نمی‌دهد.';if($p->get_short_description()===$old_short && $p->get_description()===$old_full){$p->set_short_description($detail[1]);$p->set_description($detail[1].' این اطلاعات فرضی‌اند و به محصول واقعی یا ادعای اثربخشی اشاره ندارند.');$dirty=true;}if($dirty){$p->save();$detail_changed[]=$id;}}
$variation_changed=array();
foreach(array('variation-1-0'=>'media-p05-apply','variation-1-1'=>'media-p05-set') as $key=>$media){$id=pousta_p06_demo_id($key,'product_variation');$v=wc_get_product($id);if($v instanceof WC_Product_Variation && $v->get_parent_id()===pousta_p06_demo_id('product-1') && 0===(int)$v->get_image_id('edit')){$v->set_image_id(pousta_p06_demo_id($media,'attachment'));$v->save();$variation_changed[]=$id;}}
echo wp_json_encode(array('classifications'=>$changed,'details'=>$detail_changed,'variation_images'=>$variation_changed),JSON_UNESCAPED_UNICODE).PHP_EOL;

<?php
/** Canonical reusable product card; pass a WC_Product or product ID in $args['product'].
 *
 * @package Pousta
 */

defined( 'ABSPATH' ) || exit;
if ( ! function_exists( 'wc_get_product' ) || empty( $args['product'] ) ) {
	return; }
$pousta_product = $args['product'] instanceof WC_Product ? $args['product'] : wc_get_product( $args['product'] );
if ( ! $pousta_product || $pousta_product->is_type( 'variation' ) || ! pousta_is_public_product( $pousta_product->get_id() ) ) {
	return; }
$pousta_product_id  = $pousta_product->get_id();
$pousta_product_url = get_permalink( $pousta_product_id );
$pousta_image       = (int) $pousta_product->get_image_id();
$pousta_brands      = get_the_terms( $pousta_product_id, 'product_brand' );
$pousta_title_tag   = isset( $args['heading_level'] ) && 3 === (int) $args['heading_level'] ? 'h3' : 'h2';
?>
<article class="pousta-card<?php echo $pousta_product->is_type( 'simple' ) && $pousta_product->is_purchasable() && $pousta_product->is_in_stock() ? ' pousta-card--simple' : ''; ?>">
	<div class="card-media">
		<a href="<?php echo esc_url( $pousta_product_url ); ?>" class="card-image" aria-label="<?php echo esc_attr( $pousta_product->get_name() ); ?>">
			<?php
			if ( $pousta_image && wp_attachment_is_image( $pousta_image ) ) :
				echo wp_get_attachment_image( $pousta_image, 'woocommerce_thumbnail' ); else :
					?>
				<span class="card-no-image"><?php esc_html_e( 'تصویر محصول موجود نیست', 'pousta' ); ?></span><?php endif; ?>
		</a>
		<?php
		if ( $pousta_product->is_on_sale() ) :
			?>
			<span class="card-sale"><?php esc_html_e( 'تخفیف', 'pousta' ); ?></span><?php endif; ?>
		<button class="card-wish" type="button" data-wishlist-toggle="<?php echo esc_attr( $pousta_product_id ); ?>" aria-pressed="false" aria-label="<?php esc_attr_e( 'افزودن به علاقه‌مندی‌ها', 'pousta' ); ?>" disabled><?php pousta_icon( 'heart' ); ?></button>
	</div>
	<?php
	if ( $pousta_image && ( is_front_page() || ( function_exists( 'is_product' ) && is_product() ) ) ) {
		pousta_credit_images( $pousta_image );
	} elseif ( $pousta_image && ! ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) ) {
		pousta_media_credit( $pousta_image );
	}
	?>
	<div class="card-copy">
		<?php
		if ( is_array( $pousta_brands ) && ! empty( $pousta_brands ) ) :
			?>
			<span class="card-brand"><?php echo esc_html( $pousta_brands[0]->name ); ?></span><?php endif; ?>
		<?php printf( '<%1$s><a href="%2$s">%3$s</a></%1$s>', esc_attr( $pousta_title_tag ), esc_url( $pousta_product_url ), esc_html( $pousta_product->get_name() ) ); ?>
		<?php if ( $pousta_product->get_rating_count() > 0 && function_exists( 'wc_get_rating_html' ) ) : ?>
			<?php echo wp_kses_post( wc_get_rating_html( $pousta_product->get_average_rating(), $pousta_product->get_rating_count() ) ); ?>
		<?php endif; ?>
		<?php
		if ( ! $pousta_product->is_in_stock() ) :
			?>
			<span class="card-unavailable"><?php esc_html_e( 'ناموجود', 'pousta' ); ?></span><?php endif; ?>
	</div>
	<div class="card-bottom"><div class="card-price"><?php echo wp_kses_post( $pousta_product->get_price_html() ); ?></div>
		<?php if ( $pousta_product->is_type( 'simple' ) && $pousta_product->is_purchasable() && $pousta_product->is_in_stock() ) : ?>
			<a class="card-add" href="<?php echo esc_url( $pousta_product->add_to_cart_url() ); ?>" aria-label="<?php echo esc_attr( sprintf( 'افزودن %s به سبد خرید', $pousta_product->get_name() ) ); ?>"><?php pousta_icon( 'plus' ); ?></a>
		<?php elseif ( $pousta_product->is_type( 'variable' ) && $pousta_product->is_purchasable() && $pousta_product->is_in_stock() ) : ?>
			<a class="card-options" href="<?php echo esc_url( $pousta_product_url ); ?>"><?php esc_html_e( 'انتخاب گزینه', 'pousta' ); ?></a>
			<?php
		else :
			?>
			<a class="card-options" href="<?php echo esc_url( $pousta_product_url ); ?>"><?php esc_html_e( 'مشاهده', 'pousta' ); ?></a><?php endif; ?>
	</div>
</article>

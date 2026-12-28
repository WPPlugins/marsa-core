<?php
/** Follow the existing WooCommerce product form. No alternate cart endpoint. */
namespace Marsa\Shop;
defined( 'ABSPATH' ) || exit;

function sticky_product() {
	if ( ! is_product() || 'marsa' !== get_template() || 'yes' !== get_option( 'marsa_shop_sticky_buy', 'yes' ) ) { return false; }
	$item = wc_get_product( get_queried_object_id() );
	return $item && $item->is_type( array( 'simple', 'variable' ) ) && $item->is_purchasable()
		&& $item->is_in_stock() && ! post_password_required( $item->get_id() ) ? $item : false;
}

add_action( 'wp_enqueue_scripts', static function() {
	if ( ! sticky_product() ) { return; }
	wp_enqueue_script( 'marsa-sticky-buy', MARSA_CORE_URL . 'assets/sticky-buy.js', array( 'jquery' ), '1.0.0-buy1', true );
	wp_enqueue_style( 'marsa-sticky-buy', MARSA_CORE_URL . 'assets/sticky-buy.css', array(), '1.0.0-buy1' );
}, 32 );

add_action( 'wp_footer', static function() {
	$product = sticky_product();
	if ( ! $product || ! did_action( 'woocommerce_before_add_to_cart_form' ) ) { return; }
	?>
	<aside class="marsa-buy" hidden data-product="<?php echo absint( $product->get_id() ); ?>" aria-label="<?php esc_attr_e( 'Product purchase', 'marsa-core' ); ?>">
		<div class="marsa-buy-wrap">
			<?php echo wp_kses_post( $product->get_image( 'thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) ) ); ?>
			<div class="marsa-buy-text">
				<strong><?php echo esc_html( $product->get_name() ); ?></strong>
				<div class="marsa-buy-meta">
					<span class="marsa-buy-price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
					<span class="marsa-buy-qty" hidden></span>
				</div>
				<span class="marsa-buy-variant"></span>
			</div>
			<button type="button" class="marsa-buy-go" data-select="<?php esc_attr_e( 'Choose options', 'marsa-core' ); ?>" data-add="<?php echo esc_attr( $product->single_add_to_cart_text() ); ?>">
				<span></span>
			</button>
		</div>
	</aside>
	<?php
}, 12 );

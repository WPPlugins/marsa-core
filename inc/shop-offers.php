<?php
/** Storefront indicators derived from the current WooCommerce cart and sale dates. */
namespace Marsa\Shop;

defined( 'ABSPATH' ) || exit;

function sale_timer() {
    global $product;
    if ( 'yes' !== get_option( 'marsa_shop_sale_timer', 'yes' ) || ! public_product( $product )
        || ! $product->is_type( 'simple' ) || ! $product->is_on_sale() || ! $product->is_in_stock() ) {
        return;
    }
    $end = $product->get_date_on_sale_to();
    if ( ! $end || $end->getTimestamp() <= time() ) {
        return;
    }
    wp_enqueue_script( 'marsa-offer-clock', MARSA_CORE_URL . 'assets/offers.js', array(), '1.0.0', true );
    $date = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $end->getTimestamp() );
    ?>
    <div class="marsa-sale-time" data-marsa-end="<?php echo esc_attr( $end->getTimestamp() ); ?>" data-days="<?php esc_attr_e( 'days', 'marsa-core' ); ?>">
        <span><?php esc_html_e( 'Offer ends', 'marsa-core' ); ?></span>
        <time datetime="<?php echo esc_attr( $end->format( DATE_ATOM ) ); ?>"><?php echo esc_html( $date ); ?></time>
        <strong role="timer" aria-live="off"></strong>
    </div>
    <?php
}
add_action( 'woocommerce_single_product_summary', __NAMESPACE__ . '\\sale_timer', 12 );

function shipping_target( $cart, $methods, $rates ) {
    $goal = null;
    foreach ( $rates as $rate ) {
        if ( 'free_shipping' === $rate->get_method_id() ) {
            return array( 'earned' => true );
        }
    }
    foreach ( $methods as $method ) {
        if ( 'free_shipping' !== $method->id || 'yes' !== $method->enabled
            || ! in_array( $method->requires, array( 'min_amount', 'either' ), true ) ) {
            continue;
        }
        $minimum = (float) $method->min_amount;
        $subtotal = (float) $cart->get_displayed_subtotal();
        if ( 'no' === $method->ignore_discounts ) {
            $subtotal -= $cart->get_discount_total();
            if ( $cart->display_prices_including_tax() ) {
                $subtotal -= $cart->get_discount_tax();
            }
        }
        $subtotal = max( 0, round( $subtotal, wc_get_price_decimals() ) );
        $remaining = round( $minimum - $subtotal, wc_get_price_decimals() );
        if ( $remaining > 0 && ( ! $goal || $remaining < $goal['remaining'] ) ) {
            $goal = array( 'earned' => false, 'remaining' => $remaining, 'percent' => min( 99, floor( 100 * $subtotal / $minimum ) ) );
        }
    }
    return $goal;
}

function shipping_progress() {
    if ( 'yes' !== get_option( 'marsa_shop_shipping_goal', 'yes' ) || ! WC()->cart || ! WC()->cart->needs_shipping() ) {
        return;
    }
    $packages = WC()->shipping()->get_packages();
    if ( 1 !== count( $packages ) ) {
        return;
    }
    $package = reset( $packages );
    if ( empty( $package['destination']['country'] ) || ! isset( $package['rates'] ) ) {
        return;
    }
    $zone = \WC_Shipping_Zones::get_zone_matching_package( $package );
    $goal = shipping_target( WC()->cart, $zone->get_shipping_methods( true ), $package['rates'] );
    if ( ! $goal ) {
        return;
    }
    echo '<div class="marsa-shipping-progress" role="status">';
    if ( $goal['earned'] ) {
        esc_html_e( 'Free shipping is available for this destination.', 'marsa-core' );
    } else {
        /* translators: %s is the amount left to qualify. */
        printf( esc_html__( 'Add %s to reach the free shipping minimum.', 'marsa-core' ), wp_kses_post( wc_price( $goal['remaining'] ) ) );
        printf( '<progress max="100" value="%d" aria-label="%s"></progress>', absint( $goal['percent'] ), esc_attr__( 'Free shipping progress', 'marsa-core' ) );
    }
    echo '</div>';
}
add_action( 'woocommerce_proceed_to_checkout', __NAMESPACE__ . '\\shipping_progress', 5 );
add_action( 'woocommerce_widget_shopping_cart_before_buttons', __NAMESPACE__ . '\\shipping_progress' );
add_action( 'woocommerce_review_order_after_shipping', static function () {
    ob_start();
    shipping_progress();
    $html = ob_get_clean();
    if ( $html ) {
        echo '<tr><td colspan="2">' . wp_kses( $html, marsa_core_allowed_html() ) . '</td></tr>';
    }
} );
add_shortcode( 'marsa_shipping_progress', static function () {
    ob_start();
    shipping_progress();
    return wp_kses( (string) ob_get_clean(), marsa_core_allowed_html() );
} );
add_action( 'wp_enqueue_scripts', static function () {
    if ( is_product() || is_cart() || is_checkout() || is_active_widget( false, false, 'woocommerce_widget_cart' ) || has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'marsa_shipping_progress' ) ) {
        wp_enqueue_style( 'marsa-offers', MARSA_CORE_URL . 'assets/offers.css', array(), '1.0.0' );
    }
} );

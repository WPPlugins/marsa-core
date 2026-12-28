<?php
defined('ABSPATH') || exit;

// Keep the legacy WooCommerce option if the standalone extension was configured.
// A new Marsa site uses the normal WooCommerce cart until the merchant opts in.
function marsa_core_direct_checkout_enabled() {
    return 'yes' === get_option('riwaqo_direct_checkout', 'no');
}

add_filter('woocommerce_product_settings', static function ($settings) {
    $position = count($settings);
    foreach ($settings as $index => $setting) {
        if ('woocommerce_enable_ajax_add_to_cart' === ($setting['id'] ?? '')) {
            $position = $index + 1;
            break;
        }
    }
    $control = array(
        'id' => 'riwaqo_direct_checkout',
        'title' => __('Direct checkout','marsa-core'),
        'desc' => __('Go to checkout after adding a product with a classic WooCommerce button.','marsa-core'),
        'type' => 'checkbox',
        'default' => 'no',
    );
    array_splice($settings, $position, 0, array($control));
    return $settings;
});
add_filter('woocommerce_add_to_cart_redirect', static function ($url, $product = null) {
    return $product && marsa_core_direct_checkout_enabled() ? wc_get_checkout_url() : $url;
}, 10, 2);
add_filter('woocommerce_loop_add_to_cart_args', static function ($args) {
    if (marsa_core_direct_checkout_enabled() && isset($args['class'])) {
        $args['class'] = implode(' ', array_diff(explode(' ', $args['class']), array('ajax_add_to_cart')));
    }
    return $args;
});

// Use the native checkout calculation state during overlapping address edits.
add_action( 'wp_enqueue_scripts', static function () {
    if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_wc_endpoint_url() ) {
        return;
    }
    wp_enqueue_script( 'marsa-checkout-address', MARSA_CORE_URL . 'assets/checkout-address.js', array(), '1.0.0-address2', true );
} );

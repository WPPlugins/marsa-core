<?php
/** Optional shopping tools for WooCommerce catalogs. */
namespace Marsa\Shop;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/shop-offers.php';
require_once __DIR__ . '/product-studio.php';
require_once __DIR__ . '/live-catalog.php';
require_once __DIR__ . '/sticky-buy.php';
require_once __DIR__ . '/service.php';

function labels() {
    return array(
        'quick' => __( 'Quick view', 'marsa-core' ),
        'saved' => __( 'Wishlist', 'marsa-core' ),
        'compare' => __( 'Compare', 'marsa-core' ),
        'recent' => __( 'Recently viewed', 'marsa-core' ),
    );
}

function enabled() {
    return array_filter( labels(), static function ( $key ) {
        return 'yes' === get_option( 'marsa_shop_' . $key, 'yes' );
    }, ARRAY_FILTER_USE_KEY );
}

add_filter( 'woocommerce_product_settings', static function ( $settings ) {
    $settings[] = array( 'type' => 'title', 'title' => __( 'Marsa shopping tools', 'marsa-core' ), 'id' => 'marsa_tools' );
    $options = labels() + array(
        'live_catalog' => __( 'Update the Marsa catalog without reloading the page', 'marsa-core' ),
        'sticky_buy' => __( 'Sticky add to cart on Marsa product pages', 'marsa-core' ),
        'sale_timer' => __( 'Scheduled sale countdown', 'marsa-core' ),
        'shipping_goal' => __( 'Free shipping progress', 'marsa-core' ),
    );
    foreach ( $options as $key => $title ) {
        $settings[] = array( 'type' => 'checkbox', 'title' => $title, 'id' => 'marsa_shop_' . $key, 'default' => 'yes' );
    }
    $settings[] = array( 'type' => 'sectionend', 'id' => 'marsa_tools' );
    return $settings;
}, 20 );

function public_product( $product ) {
    return $product instanceof \WC_Product && 'publish' === $product->get_status()
        && 'product' === get_post_type( $product->get_id() )
        && ! get_post_field( 'post_password', $product->get_id() )
        && in_array( $product->get_catalog_visibility(), array( 'catalog', 'visible' ), true )
        && $product->is_visible();
}

function assets() {
    if ( wp_script_is( 'marsa-shopping', 'enqueued' ) || ! enabled() ) {
        return;
    }
    $current = is_product() ? wc_get_product( get_queried_object_id() ) : false;
    wp_enqueue_style( 'marsa-shopping', MARSA_CORE_URL . 'assets/shopping.css', array(), '1.0.0-shop2' );
    wp_enqueue_script( 'marsa-shopping', MARSA_CORE_URL . 'assets/shopping.js', array(), '1.0.0-shop2', true );
    wp_localize_script( 'marsa-shopping', 'marsaShopping', array(
        'endpoint' => \WC_AJAX::get_endpoint( 'marsa_catalog' ),
        'key' => 'marsa:' . home_url( '/' ) . ':',
        'viewed' => public_product( $current ) ? $current->get_id() : 0,
        'tools' => enabled(),
        'close' => __( 'Close', 'marsa-core' ),
        'remove' => __( 'Remove', 'marsa-core' ),
        'view' => __( 'View product', 'marsa-core' ),
        'clear' => __( 'Clear list', 'marsa-core' ),
        'empty' => __( 'No products in this list yet.', 'marsa-core' ),
        'savedLimit' => __( 'You can save up to 24 products. Remove one to add another.', 'marsa-core' ),
        'limit' => __( 'Compare up to four products. Remove one to add another.', 'marsa-core' ),
        'loading' => __( 'Loading products…', 'marsa-core' ),
        'retry' => __( 'Try again', 'marsa-core' ),
        'error' => __( 'Could not load products.', 'marsa-core' ),
        'unavailable' => __( 'This product is no longer available.', 'marsa-core' ),
        'stock' => __( 'Availability', 'marsa-core' ),
        'price' => __( 'Price', 'marsa-core' ),
        'product' => __( 'Product', 'marsa-core' ),
        'added' => __( 'Added to list', 'marsa-core' ),
        'removed' => __( 'Removed from list', 'marsa-core' ),
        'device' => __( 'Lists are saved in this browser.', 'marsa-core' ),
        'temporary' => __( 'Storage is unavailable. Lists last until you leave this page.', 'marsa-core' ),
    ) );
}

add_action( 'wp_enqueue_scripts', static function () {
    if ( is_woocommerce() || is_page_template( array( 'templates/collection.php', 'templates/studio.php', 'templates/project.php' ) )
        || has_block( 'woocommerce/product-collection' ) || is_front_page() || has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'marsa_shop_tools' ) ) {
        assets();
    }
}, 25 );

function toolbar() {
    $tools = enabled();
    unset( $tools['quick'] );
    if ( ! $tools ) {
        return '';
    }
    assets();
    $html = '<div class="marsa-list-bar" hidden>';
    foreach ( $tools as $key => $title ) {
        $html .= '<button type="button" data-marsa-open="' . esc_attr( $key ) . '">' . esc_html( $title ) . ' <span>0</span></button>';
    }
    return $html . '</div>';
}
add_shortcode( 'marsa_shop_tools', static function () {
    return wp_kses( toolbar(), marsa_core_allowed_html() );
} );
add_action( 'marsa_archive_tools', __NAMESPACE__ . '\\print_toolbar' );
function print_toolbar() {
    if ( did_action( 'marsa_archive_tools' ) && in_array( current_action(), array( 'woocommerce_before_shop_loop', 'woocommerce_no_products_found' ), true ) ) { return; }
    echo wp_kses( toolbar(), marsa_core_allowed_html() );
}
add_action( 'woocommerce_before_shop_loop', __NAMESPACE__ . '\\print_toolbar', 14 );
add_action( 'woocommerce_no_products_found', __NAMESPACE__ . '\\print_toolbar', 15 );
add_action( 'woocommerce_before_single_product', __NAMESPACE__ . '\\print_toolbar', 15 );

function product_tools( $item, $single = false ) {
    $tools = enabled();
    unset( $tools['recent'] );
    if ( $single ) {
        unset( $tools['quick'] );
    }
    if ( ! $tools || ! public_product( $item ) ) {
        return '';
    }
    assets();
    $html = '<div class="marsa-item-tools" data-marsa-id="' . absint( $item->get_id() ) . '" hidden>';
    foreach ( $tools as $key => $title ) {
        $title = 'saved' === $key ? __( 'Save product', 'marsa-core' ) : $title;
        $html .= sprintf( '<button type="button" data-marsa-action="%s" title="%s" aria-label="%s"></button>',
            esc_attr( $key ), esc_attr( $title ), esc_attr( $title . ' · ' . $item->get_name() ) );
    }
    return $html . '</div>';
}

add_filter( 'woocommerce_loop_add_to_cart_link', static function ( $link, $item ) {
    return $link . wp_kses( product_tools( $item ), marsa_core_allowed_html() );
}, 99, 2 );

add_filter( 'render_block_woocommerce/product-button', static function ( $html, $block, $instance ) {
    if ( ! empty( $instance->context['postId'] ) && false === strpos( $html, 'marsa-item-tools' ) ) {
        $html .= wp_kses( product_tools( wc_get_product( $instance->context['postId'] ) ), marsa_core_allowed_html() );
    }
    return $html;
}, 20, 3 );

add_action( 'woocommerce_single_product_summary', static function () {
    global $product;
    echo wp_kses( product_tools( $product, true ), marsa_core_allowed_html() );
}, 32 );

function product_data( $item ) {
    $attributes = array();
    foreach ( $item->get_attributes() as $attribute ) {
        if ( $attribute->get_visible() ) {
            $name = $attribute->get_name();
            $attributes[ wc_attribute_label( $name, $item ) ] = $item->get_attribute( $name );
        }
    }
    $status = wc_get_stock_html( $item );
    if ( '' === $status ) {
        $status = $item->is_in_stock() ? __( 'In stock', 'marsa-core' ) : __( 'Out of stock', 'marsa-core' );
    }
    $image = wp_get_attachment_image_url( $item->get_image_id(), 'woocommerce_single' );
    $description = $item->get_short_description() ?: $item->get_description();
    $data = array(
        'id' => $item->get_id(),
        'name' => $item->get_name(),
        'description' => wp_trim_words( wp_strip_all_tags( strip_shortcodes( $description ) ), 42 ),
        'url' => esc_url_raw( $item->get_permalink() ),
        'image' => esc_url_raw( $image ?: wc_placeholder_img_src() ),
        'price' => wp_kses_post( $item->get_price_html() ),
        'stock' => trim( wp_strip_all_tags( $status ) ),
        'attributes' => $attributes,
    );
    if ( $item->is_type( 'simple' ) && $item->is_in_stock() && $item->is_purchasable() ) {
        $data['buy'] = esc_url_raw( add_query_arg( 'add-to-cart', $item->get_id(), $item->get_permalink() ) );
        $data['label'] = $item->add_to_cart_text();
    }
    return $data;
}

// Public, read-only catalog query. Never read private, hidden or protected product data.
add_action( 'wc_ajax_marsa_catalog', static function () {
    nocache_headers();
    $raw = marsa_core_view_arg( 'ids' );
    if ( ! enabled() || ! preg_match( '/^[1-9][0-9]{0,15}(,[1-9][0-9]{0,15}){0,23}$/D', $raw ) ) {
        wp_send_json_error( null, 400 );
    }
    $items = array();
    foreach ( array_unique( explode( ',', $raw ) ) as $id ) {
        if ( 'product' !== get_post_type( $id ) ) {
            continue;
        }
        $product = wc_get_product( $id );
        if ( public_product( $product ) ) {
            $items[] = product_data( $product );
        }
    }
    wp_send_json_success( $items );
} );

add_action( 'init', static function () {
    wp_register_style( 'marsa-catalog', MARSA_CORE_URL . 'assets/catalog.css', array(), '1.0.0-pair1' );
    wp_register_script( 'marsa-catalog', MARSA_CORE_URL . 'assets/catalog.js', array(), '1.0.0-pair1', true );
} );
add_action( 'elementor/widgets/register', static function ( $manager ) {
    require_once MARSA_CORE_DIR . 'inc/catalog-widget.php';
    $manager->register( new Catalog_Widget() );
    $manager->register( new Category_Widget() );
} );

require_once __DIR__.'/merchant.php';

// Visual preset choices belong to the editor panel only.
add_action( 'elementor/editor/after_enqueue_scripts', static function() {
    wp_enqueue_script( 'marsa-buy-picker', MARSA_CORE_URL.'assets/buy-picker.js', [], '1.0.0', true );
} );
add_action( 'elementor/editor/after_enqueue_styles', static function() {
    wp_enqueue_style( 'marsa-buy-picker', MARSA_CORE_URL.'assets/buy-picker.css', [], '1.0.0' );
} );

require_once __DIR__.'/kits.php';

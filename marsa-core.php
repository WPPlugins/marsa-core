<?php

/**
 * Plugin Name: Marsa Core – Forms, Entries & Elementor Widgets
 * Description: Visual forms, private submission inbox and Elementor form widgets for service websites and shops.
 * Version: 1.0.0
 * Author: Hossam Hamed
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * Text Domain: marsa-core
 * Domain Path: /languages
 */
defined('ABSPATH') || exit;


define('MARSA_CORE_DIR', plugin_dir_path(__FILE__));
define('MARSA_CORE_URL', plugin_dir_url(__FILE__));

require_once MARSA_CORE_DIR . 'inc/support.php';

/** Orders are read and written through WooCommerce's own objects, so both order storage modes and both checkouts work. */
add_action('before_woocommerce_init', static function () {
    if (class_exists('Automattic\\WooCommerce\\Utilities\\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__, true);
    }
});

/** Only for read-only UI state. Actions must use their own capability and nonce checks. */
function marsa_core_view_arg( $key, $fallback = '' ) {
    $allowed = array( 'post', 'doc', 'entry', 'page', 'saved', 'marsa_saved', 'marsa_wait', 'marsa_logic_error',
        'elementor-preview', 'preview', 'customize_changeset_uuid', 'ids', 'paged', 'stage', 'owner',
        'match', 'days', 'form_id', 'until', 'from_date', 'to_date', 'find', 'star', 'state' );
    if ( ! in_array( $key, $allowed, true ) ) {
        return $fallback;
    }
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only, allowlisted display filters must work with bookmarked URLs.
    return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : $fallback;
}

function marsa_core_json_input( $text ) {
    if ( ! is_string( $text ) || strlen( $text ) > 2 * MB_IN_BYTES || preg_match( '/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $text ) ) {
        return '';
    }
    return wp_check_invalid_utf8( $text );
}

function marsa_core_text($value, $limit = 250) {
    return is_scalar($value) ? mb_substr(sanitize_text_field((string) $value), 0, $limit) : '';
}

function marsa_core_has_embed($kind) {
    if (!is_singular()) {
        return false;
    }
    $content = (string) get_post_field('post_content', get_queried_object_id());
    return has_shortcode($content, 'marsa_' . $kind) || has_shortcode($content, 'riwaqo_' . $kind)
        || has_block('marsa-core/' . $kind, $content) || has_block('riwaqo-elements/' . $kind, $content);
}

add_action('plugins_loaded', static function () {
    // Both active plugins share one set of input handlers and a single entries table.
    $legacy = defined('RQEL_DIR') && function_exists('rqel_embed');
    require_once MARSA_CORE_DIR . 'inc/compatibility.php';
    marsa_core_public_embeds($legacy);
    if (class_exists('WooCommerce')) {
        require_once MARSA_CORE_DIR . 'inc/shopping.php';
    }
    if (!function_exists('riwaqo_direct_checkout_settings')) {
        require_once MARSA_CORE_DIR . 'inc/checkout.php';
    } else {
        // Preserve the old extension's implicit opt-in when transitioning from it.
        add_option('riwaqo_direct_checkout', 'yes', '', false);
    }
    require_once MARSA_CORE_DIR . 'inc/pages/load.php';
    if ($legacy) {
        // One dismissible reminder, only on the screen where the switch is made.
        add_action('admin_notices', static function () {
            $screen = get_current_screen();
            if ($screen && 'plugins' === $screen->id && current_user_can('deactivate_plugins')) {
                echo '<div class="notice notice-info is-dismissible"><p>' . esc_html__('Deactivate Riwaqo Elements to finish switching to Marsa Core. Existing forms and submissions stay in place.', 'marsa-core') . '</p></div>';
            }
        });
        return;
    }
    require_once MARSA_CORE_DIR . 'inc/hub.php';
    require_once MARSA_CORE_DIR . 'inc/library.php';
    if (marsa_core_module('motion')) { require_once MARSA_CORE_DIR . 'inc/motion.php'; }
    foreach (array('fields', 'store', 'builder', 'display', 'submit', 'guard', 'inbox', 'integrations', 'sections', 'section-editor', 'form-tools', 'studio', 'flow', 'drafts', 'data', 'connect', 'suite', 'atelier', 'creative', 'operations', 'agency', 'start', 'privacy', 'menu') as $module) {
        require_once MARSA_CORE_DIR . 'inc/' . $module . '.php';
    }
    add_action('init', 'marsa_core_register_forms');
}, 5);

function marsa_core_register_forms() {
    register_post_type('rqel_form', array(
        'labels' => array( 'menu_name' => __('Marsa Core','marsa-core'), 'all_items' => __('Forms','marsa-core'), 'name' => __('Marsa Forms','marsa-core'), 'singular_name' => __('Form','marsa-core'), 'add_new_item' => __('Create form','marsa-core'), 'edit_item' => __('Edit form','marsa-core') ),
        'public' => false, 'show_ui' => true, 'menu_icon' => 'dashicons-feedback', 'supports' => array( 'title' ),
        'capabilities' => array_fill_keys(array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts' ), 'manage_options'),
        'map_meta_cap' => false, 'rewrite' => false, 'query_var' => false,
    ));
    if (get_option('marsa_flow_schema') !== '2') {
        marsa_core_install();
    }
}
require_once __DIR__ . '/inc/demo-product.php';

<?php
/** Render only the saved shop document assigned to an imported product. */
defined('ABSPATH') || exit;

function marsa_demo_product_template() {
    if (!is_singular('product') || !did_action('elementor/loaded') || post_password_required()) return 0;
    $post_id=get_queried_object_id();
    $id=absint(get_post_meta($post_id,'_marsa_product_guide',true));
    if (!$id || get_post_type($id)!=='elementor_library' || get_post_status($id)!=='publish' || post_password_required($id)) return 0;
    if ('product-guide'!==get_post_meta($id,'_marsa_demo_document',true)) return 0;
    return $id;
}
add_action('wp_enqueue_scripts',static function(){
    if(marsa_demo_product_template()){
        wp_enqueue_style('marsa-pieces');
        wp_enqueue_script('marsa-chapters');
        wp_enqueue_style('marsa-studio-elements');
        wp_enqueue_script('marsa-studio-elements');
    }
},40);
add_action('woocommerce_after_single_product_summary', static function(){
    static $rendering=false;
    global $product;
    if($rendering || !($product instanceof WC_Product) || $product->get_id()!==get_queried_object_id())return;
    $id=marsa_demo_product_template();
    if(!$id)return;
    $rendering=true;
    try{
        $content=\Elementor\Plugin::$instance->frontend->get_builder_content_for_display($id,true);
        if($content)echo '<div class="marsa-product-guide">'.$content.'</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor document.
    }finally{$rendering=false;}
},11);

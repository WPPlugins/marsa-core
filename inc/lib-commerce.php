<?php
defined('ABSPATH') || exit;
if(!isset($this)||!$this instanceof Marsa_Library_Widget||!function_exists('wc_get_product'))return;
// Keep template temporaries isolated from the parent render method.
(function () use ( $s, $key, $uid, $count, $editor, $text, $copy ) {
if('shopsearch'===$key){
    get_product_search_form();return;
}
if('filters'===$key){ ?>
    <form action="<?php echo esc_url(wc_get_page_permalink('shop')); ?>" method="get">
    <?php if(!get_option('permalink_structure')): ?><input type="hidden" name="post_type" value="product"><?php endif; ?>
    <?php wp_dropdown_categories(array('taxonomy'=>'product_cat','name'=>'product_cat','id'=>$uid,'value_field'=>'slug','show_option_all'=>__('All','marsa-core'),'option_none_value'=>'','hierarchical'=>true)); ?>
    <label><?php $text(__('Minimum','marsa-core')); ?><input type="number" name="min_price" min="0" step="any"></label>
    <label><?php $text(__('Maximum','marsa-core')); ?><input type="number" name="max_price" min="0" step="any"></label>
    <button><?php $text(__('Filter','marsa-core')); ?></button></form>
<?php return; }
if('cart'===$key){
    if(function_exists('render_block') && WP_Block_Type_Registry::get_instance()->is_registered('woocommerce/mini-cart')){
        echo render_block(array('blockName'=>'woocommerce/mini-cart','attrs'=>array(),'innerBlocks'=>array(),'innerHTML'=>'','innerContent'=>array())); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce renders its own registered mini-cart block and interactivity attributes.
    }else{echo '<a href="'.esc_url(wc_get_cart_url()).'">'.esc_html(__('Cart','marsa-core')).'</a>';}
    return;
}
if('recent'===$key){
    if(isset(\Marsa\Shop\enabled()['recent'])){
        echo '<div class="ml-grid" data-recent="'.esc_attr('marsa:'.home_url('/').':recent').'" data-max="'.absint($count).'" data-url="'.esc_url(WC_AJAX::get_endpoint('marsa_catalog')).'"><span>'.esc_html(__('No recently viewed products.','marsa-core')).'</span></div>';
    }elseif($editor)$text(__('Enable recently viewed products under Elements & modules.','marsa-core'));
    return;
}
$id=absint($s['ml_product']??0) ?: get_the_ID();
$item='product'===get_post_type($id)?wc_get_product($id):false;
if(!\Marsa\Shop\public_product($item)){if($editor)$text(__('Choose a published product.','marsa-core'));return;}
switch($key){
 case 'price':echo '<div class="price">'.wp_kses_post($item->get_price_html()).'</div>';break;
 case 'productname':echo '<a href="'.esc_url($item->get_permalink()).'">'.esc_html($item->get_name()).'</a>';break;
 case 'inventory':echo wp_kses_post(wc_get_stock_html($item)?:esc_html(($item->is_in_stock()?__('In stock','marsa-core'):__('Out of stock','marsa-core'))));break;
 case 'description':$copy(strip_shortcodes($item->get_description()?:$item->get_short_description()));break;
 case 'specs':wc_display_product_attributes($item);break;
 case 'rating':
    $rating=$item->get_average_rating();echo wp_kses_post(wc_get_rating_html($rating,$item->get_rating_count()));echo '<span>'.esc_html($rating).' / 5 ('.absint($item->get_rating_count()).')</span>';break;
 case 'badges':
    if($item->is_on_sale())echo '<b>'.esc_html(__('Sale','marsa-core')).'</b>';
    if($item->is_featured())echo '<b>'.esc_html(__('Featured','marsa-core')).'</b>';
    if(!$item->is_in_stock())echo '<b>'.esc_html(__('Out of stock','marsa-core')).'</b>';
    break;
 case 'pictures':
    $photos=array_unique(array_filter(array_merge(array($item->get_image_id()),$item->get_gallery_image_ids())));
    echo wp_kses_post( $item->get_image('large',array('class'=>'ml-primary')) );
    if(count($photos)>1){
        echo '<div class="ml-grid">';
        foreach($photos as $photo)echo '<button type="button" data-large="'.esc_url(wp_get_attachment_image_url($photo,'large')).'" aria-label="'.esc_attr($item->get_name().' '.(1+array_search($photo,$photos,true))).'">'.wp_get_attachment_image($photo,'thumbnail').'</button>';
        echo '</div>';
    }break;
 case 'buy':
    // WooCommerce's template reads the current loop product from the global context.
    $had_product = array_key_exists( 'product', $GLOBALS );
    $previous = $GLOBALS['product'] ?? null;
    try {
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce loop variable.
        $GLOBALS['product'] = $item;
        woocommerce_template_loop_add_to_cart();
    } finally {
        if ( $had_product ) {
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Restore caller's loop context.
            $GLOBALS['product'] = $previous;
        } else {
            unset( $GLOBALS['product'] );
        }
    }
    break;
 case 'similar':
    echo '<div class="ml-grid">';
    foreach(wc_get_related_products($id,$count) as $rel){
        $other=wc_get_product($rel);if(!\Marsa\Shop\public_product($other))continue;
        echo '<a href="'.esc_url($other->get_permalink()).'">'.wp_kses_post( $other->get_image() ).esc_html($other->get_name()).'</a>';
    }echo '</div>';break;
}
})();

<?php
/** Merchant-authored product notes and optional customer enquiries. */
namespace Marsa\Service;
defined('ABSPATH')||exit;
use function Marsa\Desk\tr;
use function Marsa\Shop\public_product;
const META='_marsa_service_notes';
add_filter('woocommerce_product_data_tabs',static function($tabs){
    $tabs['marsa_support']=['label'=>tr(__('Marsa · Service','marsa-core'),'مرسى · خدمة العميل'),'target'=>'marsa_support_panel','priority'=>69,'class'=>[]];
    return $tabs;
});
function labels(){
    return ['delivery'=>tr(__('Delivery estimate (text)','marsa-core'),'موعد التسليم المتوقع (نص)'),'returns'=>tr(__('Returns policy','marsa-core'),'سياسة الإرجاع'),'care'=>tr(__('Care & warranty','marsa-core'),'العناية والضمان'),'question'=>tr(__('Common question','marsa-core'),'سؤال شائع'),'answer'=>tr(__('Answer','marsa-core'),'الإجابة')];
}
add_action('woocommerce_product_data_panels',static function(){
    global $post;
    if(!$post||!current_user_can('edit_post',$post->ID))return;
    $data=(array)get_post_meta($post->ID,META,true);
    echo '<div class="panel woocommerce_options_panel hidden" id="marsa_support_panel">';
    wp_nonce_field('marsa_support_'.$post->ID,'marsa_support_nonce',false);
    foreach(labels() as $key=>$label)woocommerce_wp_textarea_input(['id'=>'marsa_support_'.$key,'label'=>$label,'value'=>$data[$key]??'']);
    $forms=['0'=>tr(__('Off','marsa-core'),'متوقف')];
    foreach(marsa_core_available_forms() as $ref=>$label)if(0===strpos($ref,'native/'))$forms[absint(substr($ref,7))]=$label;
    if(current_user_can('manage_options'))woocommerce_wp_select(['id'=>'marsa_support_form','label'=>tr(__('Enquiry form','marsa-core'),'نموذج استفسار'),'options'=>$forms,'value'=>$data['form']??0]);
    foreach(['spin'=>tr(__('360° viewer using gallery order','marsa-core'),'عرض ٣٦٠° بترتيب صور المعرض'),'accessories'=>tr(__('Suggest linked cross-sells','marsa-core'),'اقتراح المنتجات المكملة المرتبطة'),'gift'=>tr(__('Allow a gift message on product page','marsa-core'),'السماح برسالة هدية في صفحة المنتج')] as $key=>$label)woocommerce_wp_checkbox(['id'=>'marsa_support_'.$key,'label'=>$label,'value'=>!empty($data[$key])?'yes':'no']);
    echo '<input type="hidden" name="marsa_support_complete" value="1"></div>';
});
add_action('woocommerce_admin_process_product_object',static function($product){
    $id=$product->get_id();
    if(!current_user_can('edit_post',$id)||empty($_POST['marsa_support_complete'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['marsa_support_nonce']??'')),'marsa_support_'.$id))return;
    $data=(array)$product->get_meta(META);
    foreach(labels() as $key=>$label)$data[$key]=mb_substr(sanitize_textarea_field(wp_unslash($_POST['marsa_support_'.$key]??'')),0,1500);
    foreach(['spin','gift','accessories'] as $key)$data[$key]=!empty($_POST['marsa_support_'.$key]);
    if(current_user_can('manage_options')){
        $form=absint($_POST['marsa_support_form']??0);
        $data['form']=$form&&'rqel_form'===get_post_type($form)&&'publish'===get_post_status($form)?$form:0;
    }
    $product->update_meta_data(META,$data);
});
function current_product(){
    global $product;
    return is_product()&&public_product($product)&&$product->get_id()===get_queried_object_id()?$product:false;
}
add_action('wp_enqueue_scripts',static function(){
    if(!is_product()||!get_post_meta(get_queried_object_id(),META,true))return;
    wp_enqueue_style('marsa-service',MARSA_CORE_URL.'assets/service.css',[],'1.0.0');
    wp_enqueue_script('marsa-service',MARSA_CORE_URL.'assets/service.js',[],'1.0.0',true);
    if(!empty(get_post_meta(get_queried_object_id(),META,true)['form'])){
        wp_enqueue_style('rqel-front');wp_enqueue_script('rqel-front');
    }
},35);
add_action('woocommerce_before_add_to_cart_button',static function(){
    $p=current_product();
    if(!$p||empty($p->get_meta(META)['gift'])||!$p->is_type(['simple','variable']))return;
    echo '<label class="msvc-gift">'.esc_html(tr(__('Gift note (optional)','marsa-core'),'رسالة الهدية (اختياري)')).'<textarea rows="2" maxlength="180" name="marsa_gift"></textarea></label>';
    wp_nonce_field('marsa_gift_'.$p->get_id(),'marsa_gift_nonce',false);
});
add_filter('woocommerce_add_cart_item_data',static function($data,$id){
    if(empty($_POST['marsa_gift'])||!is_string($_POST['marsa_gift'])||empty(get_post_meta($id,META,true)['gift'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['marsa_gift_nonce']??'')),'marsa_gift_'.$id))return $data;
    $note=mb_substr(sanitize_text_field(wp_unslash($_POST['marsa_gift'])),0,180);
    if($note!=='')$data['marsa_gift']=$note;
    return $data;
},10,2);
add_filter('woocommerce_get_item_data',static function($data,$line){
    if(!empty($line['marsa_gift']))$data[]=['key'=>tr(__('Gift note','marsa-core'),'رسالة الهدية'),'value'=>esc_html($line['marsa_gift'])];
    return $data;
},10,2);
add_action('woocommerce_checkout_create_order_line_item',static function($item,$key,$line){
    if(!empty($line['marsa_gift']))$item->add_meta_data(tr(__('Gift note','marsa-core'),'رسالة الهدية'),sanitize_text_field($line['marsa_gift']),true);
},10,3);
add_action('woocommerce_single_product_summary',static function(){
    $p=current_product();if(!$p)return;
    $data=(array)$p->get_meta(META);
    if(!$data)return;
    echo '<div class="msvc">';
    if(!empty($data['delivery']))echo '<p class="msvc-time">'.esc_html($data['delivery']).'</p>';
    foreach(['returns','care','answer'] as $k){
        $title='answer'===$k?($data['question']??''):labels()[$k];
        if($title&&!empty($data[$k]))echo '<details><summary>'.esc_html($title).'</summary><p>'.nl2br(esc_html($data[$k])).'</p></details>';
    }
    if(!empty($data['form'])&&'publish'===get_post_status($data['form'])&&'rqel_form'===get_post_type($data['form'])){
        echo '<details><summary>'.esc_html(tr(__('Ask about this product','marsa-core'),'اسأل عن المنتج')).'</summary>'.wp_kses(marsa_core_available_form('native/'.$data['form']),marsa_core_allowed_html()).'</details>';
    }
    if(!empty($data['spin'])){
        $frames=[];
        foreach(array_slice($p->get_gallery_image_ids(),0,60) as $id){
            $src=wp_get_attachment_image_url($id,'large');if($src)$frames[]=esc_url_raw($src);
        }
        if(count($frames)>=3){
            echo '<details data-msvc-spin="'.esc_attr(wp_json_encode($frames)).'"><summary>'.esc_html(tr(__('Rotate product','marsa-core'),'عرض المنتج من كل الزوايا')).'</summary><img loading="lazy" alt="'.esc_attr($p->get_name()).'" src="'.esc_url($frames[0]).'"><input type="range" aria-label="'.esc_attr(tr(__('Viewing angle','marsa-core'),'زاوية العرض')).'" min="0" max="'.absint(count($frames)-1).'" value="0"></details>';
        }
    }
    echo '</div>';
},39);
add_action('woocommerce_after_single_product_summary',static function(){
    $p=current_product();if(!$p||empty($p->get_meta(META)['accessories']))return;
    $html='';
    foreach(array_slice($p->get_cross_sell_ids(),0,4) as $id){
        $other=wc_get_product($id);
        if(!public_product($other)||!$other->is_in_stock()||$id===$p->get_id())continue;
        $html.='<a href="'.esc_url($other->get_permalink()).'">'.wp_kses_post($other->get_image('woocommerce_thumbnail')).'<span>'.esc_html($other->get_name()).'</span>'.wp_kses_post($other->get_price_html()).'</a>';
    }
    if($html)echo '<section class="msvc-related"><h2>'.esc_html(tr(__('Complete the set','marsa-core'),'أكمل المجموعة')).'</h2><div>'.wp_kses_post($html).'</div></section>';
},8);

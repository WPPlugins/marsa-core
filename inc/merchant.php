<?php
/** Per-product offers use WooCommerce's own cart, stock checks and checkout. */
namespace Marsa\Merchant;
defined('ABSPATH')||exit;
use function Marsa\Desk\tr;
use function Marsa\Service\current_product;
use function Marsa\Shop\public_product;

const KEY='_marsa_selling';
function flags(){
    return ['pairs'=>tr(__('Offer simple cross-sells in the product form','marsa-core'),'عرض المنتجات البسيطة المرتبطة مع المنتج'),
    'guest'=>tr(__('Guest alerts · simple products, verified email, Sodium','marsa-core'),'تنبيهات للزوار · منتجات بسيطة وتأكيد البريد وSodium'),
    'alerts'=>tr(__('Stock alerts for members','marsa-core'),'تنبيه الأعضاء عند توافر المخزون'),
    'reserve'=>tr(__('Mark WooCommerce backorders as preorders','marsa-core'),'إبراز الطلب المؤجل كحجز مسبق'),
    'engrave'=>tr(__('Optional personalization line','marsa-core'),'نص تخصيص اختياري')];
}
function texts(){
    return ['badge'=>tr(__('Badge','marsa-core'),'شارة'),'wa'=>tr(__('WhatsApp with country code','marsa-core'),'واتساب بكود الدولة'),
        'min'=>tr(__('Minimum quantity for discount','marsa-core'),'بداية خصم الكميات'),'off'=>tr(__('Discount % per line (max 80)','marsa-core'),'نسبة خصم البند حتى ٨٠٪'),
        'date'=>tr(__('Expected release date','marsa-core'),'تاريخ التوفر المتوقع')];
}
add_filter('woocommerce_product_data_tabs',static function($tabs){
    $tabs['marsa_selling']=['label'=>tr(__('Marsa · Offers','marsa-core'),'مرسى · العروض'),'target'=>'marsa_selling','priority'=>68,'class'=>['show_if_simple','show_if_variable']];
    return $tabs;
});
add_action('woocommerce_product_data_panels',static function(){
    global $post;
    if(!$post||!current_user_can('edit_post',$post->ID))return;
    $v=(array)get_post_meta($post->ID,KEY,true);
    echo '<div class="panel woocommerce_options_panel hidden" id="marsa_selling">';
    wp_nonce_field('marsa_offer_'.$post->ID,'marsa_offer_nonce',false);
    foreach(texts() as $k=>$txt)woocommerce_wp_text_input(['id'=>'marsa_offer_'.$k,'type'=>['date'=>'date','min'=>'number','off'=>'number'][$k]??'text','label'=>$txt,'value'=>$v[$k]??'']);
    foreach(flags() as $k=>$txt)woocommerce_wp_checkbox(['id'=>'marsa_offer_'.$k,'label'=>$txt,'value'=>!empty($v[$k])?'yes':'no']);
    echo '<p>'.esc_html(tr(__('Tiers use the current price per cart line, before coupons. Disable other pricing rules for these items. Preorders require backorders enabled in Inventory and use standard payment.','marsa-core'),'يُحسب الخصم على سعر البند قبل الكوبونات. تجنّب قواعد تسعير أخرى لنفس المنتج. فعّل الطلب المؤجل في المخزون للحجز المسبق، والدفع عادي.')).'</p></div>';
});
add_action('woocommerce_admin_process_product_object',static function($p){
    if(!current_user_can('edit_post',$p->get_id())||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['marsa_offer_nonce']??'')),'marsa_offer_'.$p->get_id()))return;
    $data=[];
    foreach(flags() as $k=>$txt)if(!empty($_POST['marsa_offer_'.$k]))$data[$k]=true;
    foreach(texts() as $k=>$txt){
        $v=sanitize_text_field(wp_unslash($_POST['marsa_offer_'.$k]??''));
        if($k==='date'&&!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v))continue;
        if($k==='wa'&&!preg_match('/^[1-9]\d{6,14}$/D',$v))continue;
        if($k==='off')$v=min(80,max(0,(int)$v));
        if($k==='min')$v=max(0,(int)$v);
        if($v)$data[$k]=mb_substr((string)$v,0,45);
    }
    if($data)$p->update_meta_data(KEY,$data);else $p->delete_meta_data(KEY);
});
function eligible($p){
    return public_product($p)&&$p->is_type('simple')&&$p->is_in_stock()&&$p->is_purchasable()&&!$p->is_sold_individually();
}
function mark(){
    global $product;
    if(!$product instanceof \WC_Product)return;
    $v=(array)$product->get_meta(KEY);
    if(!empty($v['badge']))echo '<span class="mxo-badge">'.esc_html($v['badge']).'</span>';
}
add_action('woocommerce_before_shop_loop_item_title',__NAMESPACE__.'\\mark',12);
add_action('woocommerce_single_product_summary',__NAMESPACE__.'\\mark',4);
add_action('woocommerce_single_product_summary',static function(){
    $p=current_product();if(!$p)return;
    $v=(array)$p->get_meta(KEY);
    if(!empty($v['wa']))echo '<p><a class="mxo-contact" href="'.esc_url('https://wa.me/'.$v['wa'].'?text='.rawurlencode($p->get_name().' '.get_permalink($p->get_id()))).'">'.esc_html(tr(__('Order via WhatsApp','marsa-core'),'اطلب عبر واتساب')).' ↗</a></p>';
    if(!empty($v['min'])&&!empty($v['off'])){
        /* translators: 1: minimum quantity, 2: discount percentage. */
        $tier=tr(__('%1$d+ units per line · %2$d%% off','marsa-core'),'من %1$d قطع في نفس البند · خصم %2$d٪');
        echo '<p class="mxo-tier">'.esc_html(sprintf($tier,$v['min'],$v['off'])).'</p>';
    }
    if(!empty($v['reserve'])&&$p->backorders_allowed()&&$p->is_on_backorder(1))
        echo '<p class="mxo-tier">'.esc_html(tr(__('Preorder · payment at checkout · expected ','marsa-core'),'حجز مسبق · الدفع عند الطلب · التوفر المتوقع ').preorder_date($p,1)).'</p>';
    if(empty($v['alerts'])||$p->is_in_stock()||!is_user_logged_in())return;
    $id=$p->get_id();$on=get_user_meta(get_current_user_id(),'_marsa_watch_'.$id,true);
    echo '<form action="'.esc_url(admin_url('admin-post.php')).'" method="post"><input type="hidden" name="action" value="marsa_watch"><input type="hidden" name="pid" value="'.absint($id).'">';
    wp_nonce_field('marsa_watch_'.$id,'marsa_watch_nonce',false);
    echo '<button class="button" name="mode" value="'.($on?'stop':'start').'">'.esc_html($on?tr(__('Cancel stock notification','marsa-core'),'إلغاء تنبيه التوفر'):tr(__('Email my account once on restock','marsa-core'),'أرسل تنبيه توفر واحدًا لبريد حسابي')).'</button></form>';
},24);
add_action('admin_post_marsa_watch',static function(){
    $id=absint($_POST['pid']??0);check_admin_referer('marsa_watch_'.$id,'marsa_watch_nonce');$p=wc_get_product($id);
    if(!$p||$p->get_status()!=='publish'||post_password_required($id))wp_die('404');
    $user=get_current_user_id();$key='_marsa_watch_'.$id;
    if((sanitize_text_field( wp_unslash( $_POST['mode']??'' ) ))==='start'&&!empty($p->get_meta(KEY)['alerts'])&&!$p->is_in_stock())update_user_meta($user,$key,1);
    else delete_user_meta($user,$key);
    wp_safe_redirect(get_permalink($id));exit;
});
add_action('woocommerce_product_set_stock_status',static function($id,$stock){
    if($stock==='instock'&&!empty(get_post_meta($id,KEY,true)['alerts'])&&!wp_next_scheduled('marsa_stock_batch',[$id]))wp_schedule_single_event(time()+10,'marsa_stock_batch',[$id]);
},10,2);
add_action('marsa_stock_batch',static function($id){
    $p=wc_get_product($id);if(!public_product($p)||!$p->is_in_stock()||empty($p->get_meta(KEY)['alerts']))return;
    $key='_marsa_watch_'.$id;
    // One bounded cron batch. Only the product-specific watch key is queried.
    $users = get_users( [
        'number' => 26, 'fields' => [ 'ID', 'user_email' ], 'count_total' => false,
        // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- A single product key, no count or pagination, in a 26-user background batch only.
        'meta_query' => [ [ 'key' => $key, 'value' => '1', 'compare' => '=' ] ],
    ] );
    foreach(array_slice($users,0,25) as $u){
        if(!delete_user_meta($u->ID,$key,1))continue;
        if(!wp_mail($u->user_email,tr(__('Back in stock','marsa-core'),'متاح الآن'),$p->get_name()."\n".get_permalink($id)))update_user_meta($u->ID,$key,1);
    }
    if(count($users)>25)wp_schedule_single_event(time()+660,'marsa_stock_batch',[$id]);
});
add_action('woocommerce_before_add_to_cart_button',static function(){
    $p=current_product();if(!$p||!$p->is_type(['simple','variable']))return;
    $v=(array)$p->get_meta(KEY);
    if(empty($v['pairs'])&&empty($v['engrave']))return;
    wp_nonce_field('marsa_pack_'.$p->get_id(),'marsa_pack_nonce',false);
    echo '<div class="mxo-pack">';
    if(!empty($v['engrave']))echo '<label>'.esc_html(tr(__('Personalize your item','marsa-core'),'خصّص المنتج')).'<input name="marsa_engrave" maxlength="64" type="text"></label>';
    if(!empty($v['pairs'])){
        foreach(array_slice($p->get_cross_sell_ids(),0,4) as $id){
            $other=wc_get_product($id);if(!eligible($other)||$id===$p->get_id())continue;
            echo '<label><input type="checkbox" name="marsa_pair[]" value="'.absint($id).'">'.esc_html(tr(__('Add one · ','marsa-core'),'أضف قطعة واحدة · ').$other->get_name()).' '.wp_kses_post($other->get_price_html()).'</label>';
        }
    }
    echo '</div>';
});
add_filter('woocommerce_add_cart_item_data',static function($data,$id){
    $nonce = isset( $_POST['marsa_pack_nonce'] ) && is_string( $_POST['marsa_pack_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['marsa_pack_nonce'] ) ) : '';
    $valid = $nonce && wp_verify_nonce( $nonce, 'marsa_pack_' . $id );
    if($valid&&!empty(get_post_meta($id,KEY,true)['engrave'])&&!empty($_POST['marsa_engrave'])&&is_string($_POST['marsa_engrave']))
        $data['marsa_engrave']=mb_substr(sanitize_text_field(wp_unslash($_POST['marsa_engrave'])),0,64);
    return $data;
},12,2);
add_filter('woocommerce_get_item_data',static function($data,$line){
    if(!empty($line['marsa_engrave']))$data[]=['key'=>tr(__('Personalization','marsa-core'),'التخصيص'),'value'=>esc_html($line['marsa_engrave'])];
    return $data;
},12,2);
add_action('woocommerce_checkout_create_order_line_item',static function($item,$key,$line){
    if(!empty($line['marsa_engrave']))$item->add_meta_data(tr(__('Personalization','marsa-core'),'التخصيص'),sanitize_text_field($line['marsa_engrave']),true);
},12,3);
add_action('woocommerce_add_to_cart',static function($key,$id){
    $nonce = isset( $_POST['marsa_pack_nonce'] ) && is_string( $_POST['marsa_pack_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['marsa_pack_nonce'] ) ) : '';
    $valid = $nonce && wp_verify_nonce( $nonce, 'marsa_pack_' . $id );
    static $busy=false;
    if($busy||empty($_POST['marsa_pair'])||!$valid||empty(get_post_meta($id,KEY,true)['pairs']))return;
    $busy=true;
    try{
        $p=wc_get_product($id);
        $requested = is_array( $_POST['marsa_pair'] ) ? wp_parse_id_list( wp_unslash( $_POST['marsa_pair'] ) ) : [];
        $ids = array_intersect( array_slice( $p->get_cross_sell_ids(), 0, 4 ), $requested );
        foreach(array_unique($ids) as $other){
            if($id===$other||!eligible(wc_get_product($other)))continue;
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Consume WooCommerce's existing third-party filter, preserving compatibility.
            if(apply_filters('woocommerce_add_to_cart_validation',true,$other,1))WC()->cart->add_to_cart($other,1);
        }
    }finally{$busy=false;}
},9,2);
add_action('woocommerce_before_calculate_totals',static function($cart){
    if(is_admin()&&!wp_doing_ajax())return;
    foreach($cart->get_cart() as $line){
        $id=$line['product_id'];$v=(array)get_post_meta($id,KEY,true);
        if(empty($v['min'])||empty($v['off'])||!$line['data']->is_type(['simple','variation']))continue;
        $fresh=wc_get_product($line['variation_id']?:$id);
        if(!$fresh||$fresh->get_price()==='')continue;
        $factor=$line['quantity']>=(int)$v['min']?1-min(80,max(0,(int)$v['off']))/100:1;
        $line['data']->set_price(wc_format_decimal((float)$fresh->get_price()*$factor,wc_get_price_decimals()));
    }
},12);
add_filter('woocommerce_product_settings',static function($settings){
    $settings[]=['type'=>'title','title'=>tr(__('Marsa · Catalog and checkout','marsa-core'),'مرسى · المتجر والدفع'),'id'=>'marsa_catalog_flow'];
    $settings[]=['type'=>'select','title'=>tr(__('Marsa pagination','marsa-core'),'التصفح في مرسى'),'id'=>'marsa_more','default'=>'links','options'=>['links'=>tr(__('Page links','marsa-core'),'صفحات'),'button'=>tr(__('Load more','marsa-core'),'تحميل المزيد'),'auto'=>tr(__('Auto, then button','marsa-core'),'تلقائي ثم زر')]];
    $settings[]=['type'=>'number','title'=>tr(__('Classic checkout offer · simple product ID','marsa-core'),'منتج إضافي للدفع التقليدي · معرّف منتج بسيط'),'id'=>'marsa_bump','default'=>'0'];
    foreach(['company'=>tr(__('Hide optional billing company','marsa-core'),'إخفاء الشركة إذا كانت اختيارية'),'phone'=>tr(__('Require billing phone','marsa-core'),'جعل الهاتف إلزاميًا')] as $k=>$title)
        $settings[]=['type'=>'checkbox','title'=>$title.' · '.tr(__('Classic checkout','marsa-core'),'الدفع التقليدي'),'id'=>'marsa_classic_'.$k,'default'=>'no'];
    $settings[]=['type'=>'textarea','title'=>tr(__('Message after successful payment','marsa-core'),'رسالة بعد تأكيد الدفع'),'id'=>'marsa_receipt'];
    $settings[]=['type'=>'sectionend','id'=>'marsa_catalog_flow'];return $settings;
});
add_filter('woocommerce_checkout_fields',static function($fields){
    if(get_option('marsa_classic_company')==='yes'&&empty($fields['billing']['billing_company']['required']))unset($fields['billing']['billing_company']);
    if(get_option('marsa_classic_phone')==='yes'&&isset($fields['billing']['billing_phone']))$fields['billing']['billing_phone']['required']=true;
    return $fields;
});
add_action('woocommerce_before_checkout_form',static function(){
    $id=absint(get_option('marsa_bump'));if(!$id||!WC()->cart)return;
    $p=wc_get_product($id);if(!eligible($p))return;
    foreach(WC()->cart->get_cart() as $line)if($line['product_id']===$id)return;
    echo '<form method="post" action="'.esc_url(wc_get_checkout_url()).'" class="woocommerce-info"><button class="button" type="submit" name="add-to-cart" value="'.absint($id).'">'.esc_html(tr(__('Add to order','marsa-core'),'أضف للطلب')).'</button>'.esc_html($p->get_name()).' '.wp_kses_post($p->get_price_html()).'</form>';
},28);
add_action('woocommerce_thankyou',static function($id){
    $order=wc_get_order($id);$text=get_option('marsa_receipt','');
    if($order&&$order->is_paid()&&$text)echo '<p class="woocommerce-info">'.nl2br(esc_html($text)).'</p>';
});
add_action('wp_enqueue_scripts',static function(){
    if(!is_shop()&&!is_product_taxonomy()&&!is_product())return;
    wp_register_style('marsa-offers-extras',false,[],'1.0.0');wp_enqueue_style('marsa-offers-extras');
    wp_add_inline_style('marsa-offers-extras','.mxo-badge,.mxo-contact{display:inline-flex;align-items:center;padding:5px 12px;border-radius:30px;color:white;background:var(--rq-ink,#173e36);font-size:.85rem}.mxo-tier{padding:12px 18px;border-inline-start:3px solid currentColor}.mxo-pack{width:100%;flex:1 0 100%;display:grid;gap:12px;margin-block:14px}.mxo-pack label{display:flex;gap:12px;align-items:center;flex-wrap:wrap}.mxo-pack input[type=text]{min-width:0;max-width:100%;flex:auto}.cart:has(.mxo-pack){flex-wrap:wrap}.mxo-pager{text-align:center;padding:20px}');
    $mode=get_option('marsa_more','links');
    if(!is_product()&&in_array($mode,['button','auto'],true)&&get_template()==='marsa'){
        wp_enqueue_script('marsa-more',MARSA_CORE_URL.'assets/more.js',[],'1.0.0',true);
        wp_localize_script('marsa-more','marsaMore',['auto'=>$mode==='auto','label'=>tr(__('Load more products','marsa-core'),'عرض منتجات أكثر'),'error'=>tr(__('Open the next page','marsa-core'),'افتح الصفحة التالية')]);
    }
});
require_once __DIR__.'/order-fields.php';

require_once __DIR__.'/guest-alerts.php';

function preorder_date($p,$qty){
    if(!$p instanceof \WC_Product || !$p->backorders_allowed() || !$p->is_on_backorder($qty))return '';
    $meta=$p->is_type('variation')?get_post_meta($p->get_parent_id(),KEY,true):$p->get_meta(KEY);
    if(empty($meta['reserve']))return '';
    $date=$meta['date']??'';
    return \Marsa\OrderFields\valid_day($date)&&$date>=current_time('Y-m-d')?$date:tr(__('To be confirmed','marsa-core'),'يُحدّد لاحقًا');
}
add_filter('woocommerce_get_item_data',static function($items,$line){
    $date=preorder_date($line['data']??null,$line['quantity']??1);
    if($date)$items[]=['key'=>tr(__('Preorder · expected availability','marsa-core'),'حجز مسبق · التوفر المتوقع'),'value'=>$date];
    return $items;
},25,2);
add_action('woocommerce_checkout_create_order_line_item',static function($item,$key,$line){
    $date=preorder_date($line['data']??null,$line['quantity']??1);
    if($date)$item->add_meta_data(tr(__('Preorder · expected availability','marsa-core'),'حجز مسبق · التوفر المتوقع'),$date,true);
},15,3);

// Keep the visible action in the accessible name, including localized WooCommerce labels.
add_filter('woocommerce_loop_add_to_cart_args',static function($args,$product){
    if(get_template()!=='marsa'||!$product instanceof \WC_Product || !$product->is_type('variable'))return $args;
    $name=$args['attributes']['aria-label']??'';
    $label=trim(wp_strip_all_tags($product->add_to_cart_text()));
    if($name&&$label!==''&&strpos($name,$label)===false)$args['attributes']['aria-label']=$label.' — '.$name;
    return $args;
},99,2);

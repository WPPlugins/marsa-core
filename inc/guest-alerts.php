<?php
/** One-time guest stock notices. A link alone never changes subscription state. */
namespace Marsa\Alerts;
defined('ABSPATH')||exit;
use function Marsa\Desk\tr;
use function Marsa\Shop\public_product;

function enabled($p){
    return function_exists('sodium_crypto_secretbox')&&function_exists('sodium_crypto_secretbox_open')&&public_product($p)&&$p->is_type('simple')&&!empty($p->get_meta(\Marsa\Merchant\KEY)['guest']);
}
function name($id,$ref){return 'marsa_guest_'.absint($id).'_'.$ref;}
function salt($id){return hash_hmac('sha256','marsa_guest:'.$id,wp_salt('auth'),true);}
function expire($id,$ref){
    $key=name($id,$ref);$row=get_option($key);
    if($row&&$row['end']<=time())delete_option($key);
}
add_action('marsa_guest_expire',__NAMESPACE__.'\\expire',10,2);
function notify_url($id,$ref,$token,$mode){
    return add_query_arg(['action'=>'marsa_stock_confirm','pid'=>$id,'ref'=>$ref,'token'=>$token,'mode'=>$mode],admin_url('admin-post.php'));
}
function subscribe($p,$email){
    if(!enabled($p)||$p->is_in_stock()||!is_email($email))return false;
    $id=$p->get_id();$salt=salt($id);
    $ref=hash_hmac('sha256',strtolower($email),$salt);
    $key=name($id,$ref);
    expire($id,$ref);
    if(get_option($key))return false;
    $token=bin2hex(random_bytes(24));$nonce=random_bytes(24);
    $row=['email'=>base64_encode($nonce.sodium_crypto_secretbox($email,$nonce,$salt)),'token'=>hash('sha256',$token),'end'=>time()+DAY_IN_SECONDS,'active'=>false];
    if(!add_option($key,$row,'',false))return false;
    if(!wp_schedule_single_event($row['end']+1,'marsa_guest_expire',[$id,$ref,$row['token'],(int)$row['active']])&&!wp_next_scheduled('marsa_guest_expire',[$id,$ref,$row['token'],(int)$row['active']])){
        delete_option($key);return false;
    }
    $message=$p->get_name()."\n".tr(__('Confirm within 24 hours to receive one stock alert. The watch expires after 30 days.','marsa-core'),'أكّد خلال ٢٤ ساعة لاستلام إشعار واحد عند التوفر. ينتهي خلال ٣٠ يومًا.')."\n".notify_url($id,$ref,$token,'yes')."\n\n".tr(__('Cancel','marsa-core'),'إلغاء')."\n".notify_url($id,$ref,$token,'no');
    if(!wp_mail($email,tr(__('Confirm your stock alert','marsa-core'),'تأكيد تنبيه المخزون'),$message)){delete_option($key);return false;}
    return true;
}
function change($id,$ref,$token,$yes){
    if(!preg_match('/^[a-f0-9]{64}$/D',$ref)||!preg_match('/^[a-f0-9]{48}$/D',$token))return false;
    $key=name($id,$ref);$row=get_option($key);
    if(!$row||$row['end']<=time()||!hash_equals($row['token'],hash('sha256',$token)))return false;
    if(!$yes)return delete_option($key);
    $p=wc_get_product($id);
    if(!enabled($p)||$row['active'])return false;
    $row['end']=time()+30*DAY_IN_SECONDS;$row['active']=true;
    if(!wp_schedule_single_event($row['end']+1,'marsa_guest_expire',[$id,$ref,$row['token'],(int)$row['active']]))return false;
    if(!update_option($key,$row,false))return false;
    if($p->is_in_stock())wp_schedule_single_event(time()+5,'marsa_guest_send',[$id,1]);
    return true;
}
add_action('woocommerce_single_product_summary',static function(){
    $p=\Marsa\Service\current_product();
    if(is_user_logged_in()||!enabled($p)||$p->is_in_stock())return;
    if(( null !== marsa_core_view_arg( 'marsa_wait', null ) ))echo '<p role="status">'.esc_html(tr(__('Check your inbox for a confirmation if eligible.','marsa-core'),'راجع بريدك للتأكيد إذا كان الطلب مؤهلًا.')).'</p>';
    wp_enqueue_script('marsa-fresh');
    echo '<form class="marsa-wait" data-key-endpoint="'.esc_url(admin_url('admin-ajax.php')).'" action="'.esc_url(admin_url('admin-post.php')).'" method="post"><input type="hidden" name="action" value="marsa_guest_signup"><input type="hidden" name="pid" value="'.absint($p->get_id()).'">';
    wp_nonce_field('marsa_guest_'.$p->get_id(),'marsa_nonce',false);
    echo '<p><label>'.esc_html(tr(__('Email for a stock alert','marsa-core'),'البريد لاستلام تنبيه التوفر')).'<input type="email" autocomplete="email" name="email" required maxlength="254"></label></p><p><label><input type="checkbox" required name="consent" value="1"> '.esc_html(tr(__('Send a confirmation and one stock alert within 30 days.','marsa-core'),'أوافق على رسالة تأكيد وتنبيه توفر واحد خلال ٣٠ يومًا.')).'</label></p><button type="submit" class="button">'.esc_html(tr(__('Notify me','marsa-core'),'أبلغني عند التوفر')).'</button></form>';
},26);
function signup(){
    $id=absint($_POST['pid']??0);check_admin_referer('marsa_guest_'.$id,'marsa_nonce');
    $p=wc_get_product($id);
    if(!enabled($p)||empty($_POST['consent'])||is_user_logged_in())wp_die('403','',['response'=>403]);
    $rate='marsa_alert_'.md5(wp_hash(sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR']??'' ) )));
    $n=(int)get_transient($rate);
    if($n<5){
        set_transient($rate,$n+1,HOUR_IN_SECONDS);
        subscribe($p,sanitize_email(wp_unslash($_POST['email']??'')));
    }
    wp_safe_redirect(add_query_arg('marsa_wait',1,get_permalink($id)));exit;
}
add_action('admin_post_nopriv_marsa_guest_signup',__NAMESPACE__.'\\signup');
function confirm(){
    nocache_headers();header('Referrer-Policy: no-referrer');header('X-Robots-Tag: noindex, nofollow');
    $id=absint($_GET['pid']??0);$ref=sanitize_key($_GET['ref']??'');$token=sanitize_key($_GET['token']??'');$yes=(sanitize_text_field( wp_unslash( $_GET['mode']??'' ) ))==='yes';
    $nonce='marsa_alert_'.$ref.'_'.(int)$yes;
    if('POST'===(sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD']??'' ) ))){
        check_admin_referer($nonce,'marsa_alert_nonce');
        $success=change($id,$ref,$token,$yes);
        wp_die(esc_html($success?tr(__('Your preference was saved.','marsa-core'),'تم حفظ اختيارك.'):tr(__('This link has expired or was already used.','marsa-core'),'انتهت صلاحية الرابط أو استُخدم بالفعل.')),'',['response'=>200]);
    }
    $text=$yes?tr(__('Confirm one stock alert','marsa-core'),'تأكيد تنبيه التوفر'):tr(__('Cancel this alert','marsa-core'),'إلغاء التنبيه');
    $form='<h1>'.esc_html($text).'</h1><form method="post">'.wp_nonce_field($nonce,'marsa_alert_nonce',false,false).'<p><button type="submit" class="button button-large">'.esc_html($text).'</button></p></form>';
    wp_die(wp_kses($form,marsa_core_allowed_html()),esc_html($text),['response'=>200]);
}
(static function () {
foreach(['admin_post_','admin_post_nopriv_'] as $prefix)add_action($prefix.'marsa_stock_confirm',__NAMESPACE__.'\\confirm');
})();
add_action('woocommerce_product_set_stock_status',static function($id,$status){
    if($status==='instock'&&!empty(get_post_meta($id,\Marsa\Merchant\KEY,true)['guest']))wp_schedule_single_event(time()+12,'marsa_guest_send',[$id,1]);
},12,2);
function send($id,$attempt=1,$cursor=''){
    global $wpdb;
    $p=wc_get_product($id);if(!enabled($p)||!$p->is_in_stock())return;
    $prefix=$wpdb->esc_like(name($id,'')).'%';
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Options API cannot page by prefix. Read the current subscription batch so cancelled alerts are excluded.
    $keys=$wpdb->get_col($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s AND option_name > %s ORDER BY option_name LIMIT 20",$prefix,$cursor));
    $retry=false;
    foreach($keys as $key){
        $row=get_option($key);
        if(empty($row['active'])||$row['end']<=time())continue;
        $bytes=base64_decode($row['email'],true);
        if(!$bytes||strlen($bytes)<41)continue;
        $to=sodium_crypto_secretbox_open(substr($bytes,24),substr($bytes,0,24),salt($id));
        if(!$to||!is_email($to)||!delete_option($key))continue;
        if(!wp_mail($to,tr(__('Back in stock','marsa-core'),'متاح الآن'),$p->get_name()."\n".get_permalink($id))&&$attempt<3){
            add_option($key,$row,'',false);$retry=true;
        }
    }
    if(count($keys)===20)wp_schedule_single_event(time()+45,'marsa_guest_send',[$id,$attempt,end($keys)]);
    if($retry)wp_schedule_single_event(time()+660,'marsa_guest_send',[$id,$attempt+1,$cursor]);
}
add_action('marsa_guest_send',__NAMESPACE__.'\\send',10,3);

add_filter('wp_privacy_personal_data_erasers',static function($list){
    $list['marsa-stock']=['eraser_friendly_name'=>tr(__('Guest stock alerts','marsa-core'),'تنبيهات المخزون للزوار'),'callback'=>__NAMESPACE__.'\\erase'];
    return $list;
});
function erase($email,$page=1){
    global $wpdb;
    $limit=100;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Live privacy erasure cursor over option keys. Previously deleted subscriptions must not be reused.
    $names=$wpdb->get_col($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_name LIMIT %d OFFSET %d",$wpdb->esc_like('marsa_guest_').'%',$limit,(max(1,(int)$page)-1)*$limit));
    $removed=false;
    foreach($names as $n){
        if(!preg_match('/^marsa_guest_(\d+)_([a-f0-9]{64})$/D',$n,$m)||!hash_equals($m[2],hash_hmac('sha256',strtolower($email),salt($m[1]))))continue;
        if(delete_option($n))$removed=true;
    }
    if($removed&&count($names)===$limit){
        // Continue the current range after deletion so an offset shift cannot skip records.
        $again=erase($email,$page);
        $again['items_removed']=true;
        return $again;
    }
    return ['items_removed'=>$removed,'items_retained'=>false,'messages'=>[],'done'=>count($names)<$limit];
}

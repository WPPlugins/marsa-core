<?php
defined('ABSPATH') || exit;

function marsa_core_draft_key($form,$src){
    return '_marsa_draft_'.get_current_blog_id().'_'.absint($form).'_'.absint($src);
}
function marsa_core_draft_capable(){
    return is_user_logged_in() && is_ssl() && marsa_core_module('sync') && function_exists('sodium_crypto_secretbox') && function_exists('sodium_crypto_secretbox_open');
}
function marsa_core_account_buttons($id,$src){
    if(!marsa_core_draft_capable())return;
    $keys=marsa_core_flow($id)['sync'];
    if(!$keys)return;
    $labels=array_intersect_key(marsa_core_flow_fields($id,'sync'),array_flip($keys));
    ?>
    <div class="marsa-account" hidden data-keys="<?php echo esc_attr(wp_json_encode($keys)); ?>" data-auth="<?php echo esc_attr(wp_create_nonce('marsa_draft_'.$id.'_'.$src)); ?>" data-error="<?php echo esc_attr(__('Draft unavailable or expired.','marsa-core')); ?>">
        <small><?php echo esc_html(__('On your account for 24 hours','marsa-core').' · '.implode('، ',$labels)); ?></small>
        <?php foreach(array('save'=>__('Save for other devices','marsa-core'),'load'=>__('Restore from account','marsa-core'),'clear'=>__('Delete from account','marsa-core')) as $key=>$title): ?>
            <button type="button" data-cloud="<?php echo esc_attr($key); ?>"><?php echo esc_html($title); ?></button>
        <?php endforeach; ?>
        <span role="status"></span>
    </div>
    <?php
}
function marsa_core_draft_secret($uid,$key){
    return hash_hmac('sha256',$uid.'|'.$key,wp_salt('auth'),true);
}
function marsa_core_draft_read($uid,$key){
    $row=get_user_meta($uid,$key,true);
    if(!$row || empty($row['cipher']) || !function_exists('sodium_crypto_secretbox_open'))return null;
    if(($row['expiry']??0)<=time()){delete_user_meta($uid,$key,$row);return null;}
    $raw=base64_decode($row['cipher'],true);
    if(!$raw || strlen($raw)<40)return null;
    $decoded=sodium_crypto_secretbox_open(substr($raw,24),substr($raw,0,24),marsa_core_draft_secret($uid,$key));
    return $decoded?json_decode($decoded,true):null;
}
add_action('marsa_expire_draft',static function($uid,$key,$expiry){
    if(strpos($key,'_marsa_draft_'.get_current_blog_id().'_')!==0)return;
    $row=get_user_meta($uid,$key,true);
    if(($row['expiry']??0)===$expiry && $expiry<=time())delete_user_meta($uid,$key,$row);
},10,3);
add_action('wp_ajax_marsa_draft',static function(){
    $uid=get_current_user_id();
    $form=absint($_POST['form_id']??0);
    $src=absint($_POST['src']??0);
    if(!marsa_core_draft_capable() || 'POST'!==(sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD']??'' ) )) || 'rqel_form'!==get_post_type($form) || 'publish'!==get_post_status($form) || !check_ajax_referer('marsa_draft_'.$form.'_'.$src,'auth',false))wp_send_json_error(null,403);
    $keys=marsa_core_flow($form)['sync'];
    $key=marsa_core_draft_key($form,$src);
    $mode=sanitize_key($_POST['mode']??'');
    if('clear'===$mode){
        delete_user_meta($uid,$key);
        wp_send_json_success(array('message'=>__('Draft deleted.','marsa-core')));
    }
    $revision=marsa_core_revision(marsa_core_fields($form));
    if(!$keys || $revision!==(sanitize_text_field( wp_unslash( $_POST['revision']??'' ) )))wp_send_json_error(null,409);
    $hash=hash('sha256',$revision.wp_json_encode($keys));
    if('load'===$mode){
        $row=marsa_core_draft_read($uid,$key);
        if(!$row || $hash!==$row['hash'])wp_send_json_error(null,404);
        wp_send_json_success(array('message'=>__('Draft restored. Review your answers before submitting.','marsa-core'),'answers'=>$row['answers'],'step'=>$row['step']));
    }
    $raw=( isset( $_POST['answers'] ) && is_string( $_POST['answers'] ) ? filter_var( wp_unslash( $_POST['answers'] ), FILTER_CALLBACK, [ 'options' => 'marsa_core_json_input' ] ) : '' );
    if('save'!==$mode || !is_string($raw) || strlen($raw)>24000)wp_send_json_error(null,400);
    $values=json_decode($raw,true,4);
    if(!is_array($values))wp_send_json_error(null,400);
    $answers=array();
    foreach($keys as $field){
        if(!isset($values[$field]) || !is_array($values[$field]))continue;
        $answers[$field]=array();
        foreach(array_slice($values[$field],0,60) as $v){
            if(is_string($v))$answers[$field][]=mb_substr(sanitize_textarea_field($v),0,4000);
        }
    }
    $nonce=random_bytes(24);
    $blob=wp_json_encode(array('hash'=>$hash,'answers'=>$answers,'step'=>absint($_POST['step']??0)),JSON_UNESCAPED_UNICODE);
    $row=array('expiry'=>time()+DAY_IN_SECONDS,'cipher'=>base64_encode($nonce.sodium_crypto_secretbox($blob,$nonce,marsa_core_draft_secret($uid,$key))));
    if(!wp_next_scheduled('marsa_expire_draft',array($uid,$key,$row['expiry'])) && !wp_schedule_single_event($row['expiry'],'marsa_expire_draft',array($uid,$key,$row['expiry'])))wp_send_json_error(null,503);
    if(!update_user_meta($uid,$key,$row))wp_send_json_error(null,500);
    wp_send_json_success(array('message'=>__('Draft saved to your account.','marsa-core')));
});

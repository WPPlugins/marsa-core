<?php
defined('ABSPATH') || exit;

function marsa_core_flow_fields($id,$scope){
    $basic=explode(' ','text textarea number integer currency quantity date time datetime-local month week color select multi checks radio yesno range rating nps item imagechoice company job country');
    if('send'===$scope)$basic=array_merge($basic,explode(' ','name email emailconfirm phone address url calc total consent terms'));
    $fields=array();
    foreach(marsa_core_fields($id) as $field){
        if(in_array($field['type'],$basic,true))$fields[$field['id']]=$field['label'];
    }
    return $fields;
}
function marsa_core_flow($id){
    $data=(array)get_post_meta($id,'_marsa_flow',true);
    $out=array('url'=>$data['url']??'', 'secret'=>$data['secret']??'');
    foreach(array('sync','send') as $scope){
        $out[$scope]=array_values(array_intersect(array_keys(marsa_core_flow_fields($id,$scope)),(array)($data[$scope]??array())));
    }
    return $out;
}
add_action('add_meta_boxes_rqel_form',static function(){
    add_meta_box('marsa-flow',__('Account drafts and webhooks','marsa-core'),'marsa_core_flow_ui','rqel_form','normal','low');
});
function marsa_core_flow_ui($post){
    marsa_core_manager();
    $flow=marsa_core_flow($post->ID);
    wp_nonce_field('marsa_flow_'.$post->ID,'marsa_flow_nonce',false);
    echo '<p>'.esc_html(__('Save the form first to refresh this list. Select only fields safe to retain or share. Each feature requires its module under Elements & modules.','marsa-core')).'</p>';
    foreach(array('sync'=>__('Account drafts','marsa-core'),'send'=>__('Outgoing webhooks','marsa-core')) as $scope=>$label){
        echo '<fieldset style="padding:14px;margin-block:12px;border:1px solid #ccd0d4"><legend><strong>'.esc_html($label).'</strong></legend>';
        echo '<p>'.esc_html(('sync'===$scope?__('Logged-in visitors can save these answers for 24 hours over HTTPS. Leave empty to disable.','marsa-core'):__('Use a trusted HTTPS endpoint. Only checked answers are sent. Clear the URL to stop delivery.','marsa-core'))).'</p>';
        if('send'===$scope){
            echo '<label>HTTPS <input class="large-text" type="url" dir="ltr" name="marsa_flow_url" value="'.esc_attr($flow['url']).'"></label>';
            if($flow['secret']){
                echo '<details><summary>'.esc_html(__('Signing key','marsa-core')).'</summary><code dir="ltr">'.esc_html($flow['secret']).'</code></details>';
                echo '<label><input type="checkbox" name="marsa_flow_rotate" value="1">'.esc_html(__('Rotate signing key','marsa-core')).'</label><br>';
            }
        }
        foreach(marsa_core_flow_fields($post->ID,$scope) as $key=>$title){
            echo '<label style="display:inline-block;margin:8px"><input type="checkbox" name="marsa_flow_'.esc_attr($scope).'[]" value="'.esc_attr($key).'" '.checked(in_array($key,$flow[$scope],true),true,false).'>'.esc_html($title).' <code>'.esc_html($key).'</code></label>';
        }
        echo '</fieldset>';
    }
    echo '<input type="hidden" name="marsa_flow_complete" value="1">';
}
add_action('save_post_rqel_form',static function($id){
    if(empty($_POST['marsa_flow_complete']) || !current_user_can('manage_options') || wp_is_post_revision($id) || wp_is_post_autosave($id) || !wp_verify_nonce(marsa_core_text(sanitize_text_field( wp_unslash($_POST['marsa_flow_nonce']??'') )),'marsa_flow_'.$id))return;
    $old=marsa_core_flow($id);
    $url=esc_url_raw(marsa_core_text(sanitize_text_field( wp_unslash($_POST['marsa_flow_url']??'') ),1024),array('https'));
    $parts=wp_parse_url($url);
    if('https'!==($parts['scheme']??'') || empty($parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment']) || 443!==(int)($parts['port']??443))$url='';
    $flow=array('url'=>$url,'secret'=>$url?(($url!==$old['url']||empty($old['secret'])||!empty($_POST['marsa_flow_rotate']))?wp_generate_password(48,false,false):$old['secret']):'');
    foreach(array('sync','send') as $scope){
        $selected=array_filter(map_deep((array)wp_unslash($_POST['marsa_flow_'.$scope]??array()),'sanitize_text_field'),'is_string');
        $flow[$scope]=array_values(array_intersect(array_keys(marsa_core_flow_fields($id,$scope)),$selected));
    }
    update_post_meta($id,'_marsa_flow',wp_slash($flow));
},40);

function marsa_core_hook_hash($config,$id){
    return hash_hmac('sha256',wp_json_encode(array($config['url'],$config['send'],marsa_core_revision(marsa_core_fields($id)))),$config['secret']);
}
function marsa_core_after_entry($entry,$form,$source){
    do_action("marsa_native_entry_saved",$entry,$form);
    if(is_user_logged_in())delete_user_meta(get_current_user_id(),marsa_core_draft_key($form,$source));
    if(!marsa_core_module('delivery'))return;
    $cfg=marsa_core_flow($form);
    if(!$cfg['url'] || !$cfg['secret'] || !$cfg['send'])return;
    \Marsa_Core_Entries::update( array('hook_state'=>'queued'),array('id'=>$entry));
    if(!wp_schedule_single_event(time()+5,'marsa_send_hook',array($entry,marsa_core_hook_hash($cfg,$form),1))){
        \Marsa_Core_Entries::update( array('hook_state'=>'failed'),array('id'=>$entry));
    }
}
add_action('marsa_send_hook',static function($id,$fingerprint,$attempt){
    $row=marsa_core_entry($id);
    if(!$row || $attempt<1 || $attempt>3)return;
    $cfg=marsa_core_flow($row['form_id']);
    $selected=array_intersect_key((array)json_decode($row['answers'],true),array_flip($cfg['send']));
    $enabled=marsa_core_module('delivery') && $cfg['url'] && $cfg['secret'] && $selected && 'spam'!==$row['state'] && 'publish'===get_post_status($row['form_id']) && hash_equals(marsa_core_hook_hash($cfg,$row['form_id']),$fingerprint);
    $where=array('id'=>$id,'hook_state'=>'queued','hook_tries'=>$attempt-1);
    if(!$enabled){\Marsa_Core_Entries::update( array('hook_state'=>'skipped'),$where);return;}
    if(1!==\Marsa_Core_Entries::update( array('hook_state'=>'sending','hook_tries'=>$attempt),$where))return;
    $event=hash('sha256',home_url('/').'|'.$id.'|'.$row['created_at']);
    $body=wp_json_encode(array('event'=>'submission.created','id'=>$event,'entry'=>(int)$id,'form'=>(int)$row['form_id'],'utc'=>$row['created_at'],'fields'=>$selected),JSON_UNESCAPED_UNICODE);
    $stamp=(string)time();
    $headers=array('Content-Type'=>'application/json','X-Marsa-Timestamp'=>$stamp,'X-Marsa-Signature'=>hash_hmac('sha256',$stamp.'.'.$body,$cfg['secret']),'Idempotency-Key'=>$event);
    $code=0;
    try{
        $response=wp_safe_remote_post($cfg['url'],array('headers'=>$headers,'body'=>$body,'timeout'=>8,'redirection'=>0,'sslverify'=>true,'limit_response_size'=>2048,'cookies'=>array()));
        $code=(int)wp_remote_retrieve_response_code($response);
    } catch(Throwable $error){$code=0;}
    $state=$code>=200 && $code<300?'delivered':'failed';
    if('failed'===$state && $attempt<3 && (0===$code || 408===$code || 429===$code || $code>=500)){
        if(wp_schedule_single_event(time()+(1===$attempt?60:300),'marsa_send_hook',array($id,$fingerprint,$attempt+1)))$state='queued';
    }
    \Marsa_Core_Entries::update( array('hook_state'=>$state),array('id'=>$id,'hook_state'=>'sending'));
},10,3);

<?php
/** Explicit, per-form destinations. No credentials in exported form data or scheduled arguments. */
namespace Marsa\Connect;
defined('ABSPATH') || exit;
function t($text,$ar){return \Marsa\Desk\tr($text,$ar);}
function channels(){return ['sheets'=>'Google Sheets','telegram'=>'Telegram','mailchimp'=>'Mailchimp','hubspot'=>'HubSpot','whatsapp'=>'WhatsApp Cloud'];}
function cfg($id){return (array)get_post_meta($id,'_marsa_routes',true);}
function clean($val){return is_string($val)?sanitize_text_field(wp_unslash($val)):'';}
function token($id,$channel){
    $key='MARSA_'.strtoupper($channel).'_TOKEN';
    if(defined($key))return (string)constant($key);
    $value=get_post_meta($id,'_marsa_private_'.$channel,true);
    if(!$value || !function_exists('sodium_crypto_secretbox_open'))return '';
    $bin=base64_decode($value,true);
    if(!$bin || strlen($bin)<41)return '';
    return (string)sodium_crypto_secretbox_open(substr($bin,24),substr($bin,0,24),hash('sha256',wp_salt('auth').$id.$channel,true));
}
function protect($id,$channel,$value){
    if(!function_exists('sodium_crypto_secretbox'))return;
    $nonce=random_bytes(24);
    update_post_meta($id,'_marsa_private_'.$channel,base64_encode($nonce.sodium_crypto_secretbox($value,$nonce,hash('sha256',wp_salt('auth').$id.$channel,true))));
}
function select($id,$types,$key,$value,$title){
    echo '<p><label>'.esc_html($title).' <select name="route['.esc_attr($key).']"><option value="">—</option>';
    foreach(marsa_core_fields($id) as $f)if(in_array($f['type'],$types,true))echo '<option '.selected($value,$f['id'],false).' value="'.esc_attr($f['id']).'">'.esc_html($f['label']).'</option>';
    echo '</select></label></p>';
}
add_action('add_meta_boxes_rqel_form',static function(){
    add_meta_box('marsa-connect',t(__('Connections','marsa-core'),'ربط الخدمات'),__NAMESPACE__.'\\panel','rqel_form','normal','high');
});
function panel($post){
    if(!current_user_can('manage_options'))return;
    $id=$post->ID;$routes=cfg($id);
    wp_nonce_field('marsa_routes_'.$id,'marsa_routes_nonce',false);
    echo '<p>'.esc_html(t(__('Optional. Save fields first. Enable Outgoing webhooks under Elements & modules. Only future entries are processed.','marsa-core'),'اختياري. احفظ الحقول أولًا وفعّل الإرسال الخارجي من «العناصر والوحدات». الربط للطلبات القادمة فقط.')).'</p>';
    if(!function_exists('sodium_crypto_secretbox'))echo '<p>'.esc_html(t(__('No Sodium. Configure tokens via wp-config.php only.','marsa-core'),'تشفير Sodium غير متاح. استخدم ثوابت wp-config.php للمفاتيح.')).'</p>';
    foreach(channels() as $key=>$name){
        $r=$routes[$key]??[];$status=get_post_meta($id,'_marsa_last_'.$key,true);
        echo '<details style="padding:15px;border:1px solid #dce4e2;border-radius:10px;margin:8px 0"><summary style="cursor:pointer"><strong>'.esc_html($name).'</strong> '.(!empty($r['on'])?'●':'').' '.esc_html($status).'</summary>';
        echo '<p><label><input type="checkbox" name="route['.esc_attr($key).'][on]" value="1" '.checked(!empty($r['on']),true,false).'> '.esc_html(t(__('Enable delivery to this service','marsa-core'),'السماح بإرسال البيانات لهذه الخدمة')).'</label></p>';
        if('sheets'===$key){
            echo '<p>'.esc_html(t(__('1. Paste a private spreadsheet link and save. 2. Copy the generated script into a new private Apps Script project. Run prepareMarsa, authorize, deploy as Web App (execute as you, access Anyone). 3. Paste the /exec URL here, enable and save. Keep the script secret.','marsa-core'),'١. الصق رابط شيت خاص واحفظ. ٢. انسخ الكود الناتج في مشروع Apps Script خاص جديد، شغّل prepareMarsa وامنح الإذن ثم انشر كتطبيق ويب يعمل بحسابك بوصول Anyone. ٣. الصق رابط /exec وفعّل الربط واحفظ. حافظ على سرية الكود.')).'</p>';
            if(!empty($r['book'])&&!empty($r['secret'])){
                $code=str_replace(['__BOOK__','__SECRET__','__FORM__'],[$r['book'],$r['secret'],$id],file_get_contents(MARSA_CORE_DIR.'assets/sheets.gs'));
                echo '<textarea readonly dir="ltr" rows="5" class="large-text" aria-label="Google Apps Script">'.esc_textarea($code).'</textarea><p><label><input type="checkbox" name="route[sheets][rotate]"> '.esc_html(t(__('Rotate key and redeploy','marsa-core'),'تغيير المفتاح وإعادة النشر')).'</label></p>';
            }
            $inputs=['book'=>'Google Sheets URL','url'=>'Web App /exec URL'];
        }else{
            $inputs=['telegram'=>['chat'=>'Chat ID'],'mailchimp'=>['list'=>'Audience ID'],'hubspot'=>[],'whatsapp'=>['version'=>'Graph API version (vNN.0)','sender'=>'Phone number ID','to'=>'Team phone + country code','template'=>'Approved template (no variables)','locale'=>'Template language (ar, en_US…)']][$key];
            echo '<label>Token <input dir="ltr" class="large-text" type="password" autocomplete="new-password" placeholder="'.esc_attr(token($id,$key)?'••••••••':'MARSA_'.strtoupper($key).'_TOKEN').'" name="route['.esc_attr($key).'][token]"></label><label><input type="checkbox" name="route['.esc_attr($key).'][forget]"> '.esc_html(t(__('Forget saved token','marsa-core'),'مسح المفتاح المحفوظ')).'</label>';
        }
        foreach($inputs as $k=>$title){
            $value=$r[$k]??'';
            if($k==='book'&&$value)$value='https://docs.google.com/spreadsheets/d/'.$value.'/edit';
            echo '<p><label>'.esc_html($title).'<input type="text" dir="ltr" class="large-text" value="'.esc_attr($value).'" name="route['.esc_attr($key).']['.esc_attr($k).']"></label></p>';
        }
        if(in_array($key,['sheets','telegram'],true)){
            echo '<p>'.esc_html(t(__('Choose fields to send. Do not include sensitive information.','marsa-core'),'اختر الحقول المسموح بإرسالها. تجنّب البيانات الحساسة.')).'</p>';
            foreach(marsa_core_flow_fields($id,'send') as $k=>$title)echo '<label style="display:inline-block;margin:6px"><input type="checkbox" name="route['.esc_attr($key).'][fields][]" value="'.esc_attr($k).'" '.checked(in_array($k,$r['fields']??[],true),true,false).'>'.esc_html($title).'</label>';
        }elseif('whatsapp'===$key){
            echo '<p>'.esc_html(t(__('Team notification only. Requires recipient opt-in. Charges may apply.','marsa-core'),'إشعار للفريق بقالب ثابت فقط. يلزم موافقة المستلم وقد تطبق رسوم.')).'</p>';
        }else{
            select($id,['email'],$key.'][email',$r['email']??'',t(__('Email only','marsa-core'),'البريد فقط'));
            select($id,['consent'],$key.'][consent',$r['consent']??'',t(__('Required opt-in','marsa-core'),'حقل الموافقة الصريحة'));
        }
        if($key==='sheets')echo '<p><label><input type="checkbox" name="route[sheets][test]"> '.esc_html(t(__('Check connection on save, without inserting a row','marsa-core'),'اختبار الاتصال عند الحفظ بدون إضافة صف')).'</label></p>';
        echo '</details>';
    }
    echo '<input type="hidden" name="marsa_routes_complete" value="1">';
}
function status($id,$key,$msg){update_post_meta($id,'_marsa_last_'.$key,gmdate('Y-m-d H:i').' UTC · '.$msg);}
function valid($id,$key,$r){
    if('sheets'===$key)return !empty($r['fields'])&&!empty($r['book'])&&!empty($r['secret'])&&preg_match('~^https://script\.google\.com/macros/s/[a-zA-Z0-9_-]+/exec$~D',$r['url']??'');
    $token=token($id,$key);
    if(!$token || preg_match('/[\x00-\x20]/',$token))return false;
    if('telegram'===$key)return !empty($r['fields'])&&preg_match('/^\d+:[\w-]+$/D',$token)&&preg_match('/^-?\d+$/D',$r['chat']);
    if('whatsapp'===$key)return preg_match('/^v\d+\.0$/D',$r['version'])&&preg_match('/^\d{5,24}$/D',$r['sender'])&&preg_match('/^[1-9]\d{6,14}$/D',$r['to'])&&preg_match('/^[a-z0-9_]+$/D',$r['template'])&&preg_match('/^[a-z]{2,3}(_[A-Z]{2})?$/D',$r['locale']);
    $types=array_column(marsa_core_fields($id),'type','id');
    return 'email'===($types[$r['email']]??'') && 'consent'===($types[$r['consent']]??'') &&
        ('hubspot'===$key || ('mailchimp'===$key && preg_match('/-us\d+$/D',$token)&&preg_match('/^[a-zA-Z0-9]+$/D',$r['list'])));
}
add_action('save_post_rqel_form',static function($id){
    if(empty($_POST['marsa_routes_complete'])||!current_user_can('manage_options')||wp_is_post_autosave($id)||wp_is_post_revision($id)||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['marsa_routes_nonce']??'')),'marsa_routes_'.$id))return;
    $old=cfg($id);$config=[];
    foreach(channels() as $key=>$title){
        $v=map_deep( (array) wp_unslash( $_POST['route'][$key] ?? [] ), 'sanitize_text_field' );
        $r=[];
        if('sheets'===$key){
            preg_match('~^https://docs\.google\.com/spreadsheets/d/([\w-]{15,})~',sanitize_text_field($v['book']??''),$match);
            $r['book']=$match[1]??'';
            $r['url']=sanitize_text_field($v['url']??'');
            $r['secret']=$r['book']?((!empty($v['rotate'])||($old[$key]['book']??'')!==$r['book'])?wp_generate_password(48,false,false):($old[$key]['secret']??'')):'';
        }else{
            if(!empty($v['forget']))delete_post_meta($id,'_marsa_private_'.$key);
            elseif(!empty($v['token']))protect($id,$key,sanitize_text_field($v['token']));
            foreach(['chat','email','consent','list','version','sender','to','template','locale'] as $field)$r[$field]=sanitize_text_field($v[$field]??'');
        }
        $r['fields']=array_values(array_intersect(array_keys(marsa_core_flow_fields($id,'send')),array_filter((array)($v['fields']??[]),'is_string')));
        $r['on']=!empty($v['on'])&&valid($id,$key,$r);
        if(!empty($v['on'])&&!$r['on'])status($id,$key,t(__('Incomplete settings. Delivery off.','marsa-core'),'الإعدادات ناقصة. الإرسال متوقف.'));
        elseif(!$r['on'])delete_post_meta($id,'_marsa_last_'.$key);
        elseif('sheets'===$key&&!empty($v['test'])&&marsa_core_module('delivery')){
            $result=dispatch($id,$key,$r,['form'=>$id,'id'=>hash('sha256',wp_generate_uuid4()),'test'=>true]);
            status($id,$key,$result===1?t(__('Test passed','marsa-core'),'نجح الاختبار'):t(__('Check deployment and key','marsa-core'),'راجع النشر والمفتاح'));
        }elseif(($old[$key]??[])!==$r)status($id,$key,t(__('Ready, not tested','marsa-core'),'جاهز ولم يُختبر'));
        $config[$key]=$r;
    }
    update_post_meta($id,'_marsa_routes',wp_slash($config));
},55);
function fingerprint($id,$key,$r){
    return hash_hmac('sha256',wp_json_encode([$r,token($id,$key),marsa_core_revision(marsa_core_fields($id)),home_url()]),wp_salt());
}
add_action('marsa_native_entry_saved',static function($entry,$id){
    if(!marsa_core_module('delivery'))return;
    foreach(cfg($id) as $key=>$r)if(!empty($r['on'])&&valid($id,$key,$r)){
        $queued=wp_schedule_single_event(time()+5,'marsa_route_send',[$entry,$key,fingerprint($id,$key,$r),1]);
        status($id,$key,$queued?'Queued':'Scheduling failed');
    }
},10,2);
add_action('marsa_route_send',static function($entry,$key,$hash,$attempt){
    $row=marsa_core_entry($entry);
    if(!$row||'spam'===$row['state']||!marsa_core_module('delivery')||!isset(channels()[$key]))return;
    $id=(int)$row['form_id'];$r=cfg($id)[$key]??[];
    if(empty($r['on'])||'publish'!==get_post_status($id)||!hash_equals(fingerprint($id,$key,$r),$hash)||!valid($id,$key,$r))return;
    $answers=(array)json_decode($row['answers'],true);$fields=[];
    if(in_array($key,['mailchimp','hubspot'],true)){
        if(empty($answers[$r['consent']]['value'])||empty($answers[$r['email']]['value'])||!is_email($answers[$r['email']]['value']))return;
        $fields['email']=$answers[$r['email']]['value'];
    }elseif('whatsapp'!==$key){
        foreach($r['fields'] as $k)if(isset($answers[$k]['value']))$fields[$k]=(string)$answers[$k]['value'];
        if(!$fields)return;
    }
    $data=['form'=>$id,'entry'=>(int)$entry,'utc'=>$row['created_at'],'fields'=>$fields,'id'=>hash('sha256',home_url().'|'.$entry.'|'.$row['created_at'])];
    $ok=dispatch($id,$key,$r,$data);
    if(0===$ok && $attempt<3 && wp_schedule_single_event(time()+($attempt===1?90:360),'marsa_route_send',[$entry,$key,$hash,$attempt+1]))$label='Retry queued';
    else $label=1===$ok?'Accepted':'Failed';
    \Marsa\Operations\log_delivery($entry,$id,$key,$hash,$attempt,$label);
    status($id,$key,$label.' #'.absint($entry));
},10,4);
/** 1 accepted; 0 temporary failure eligible for retry; -1 terminal or ambiguous. */
function dispatch($id,$key,$r,$data){
    $headers=['Content-Type'=>'application/json'];$method='POST';$secret=token($id,$key);
    switch($key){
        case 'sheets':
            $url=$r['url'];$stamp=time();$json=wp_json_encode($data,JSON_UNESCAPED_UNICODE);
            $payload=['time'=>$stamp,'body'=>$json,'sig'=>hash_hmac('sha256',$stamp.'.'.$json,$r['secret'])];break;
        case 'telegram':
            $url='https://api.telegram.org/bot'.$secret.'/sendMessage';
            $message='Marsa #'.$data['entry'];
            foreach($data['fields'] as $k=>$v)$message.="\n".$k.' · '.$v;
            $payload=['chat_id'=>$r['chat'],'text'=>mb_substr($message,0,3500),'link_preview_options'=>['is_disabled'=>true]];break;
        case 'mailchimp':
            $email=strtolower($data['fields']['email']);$dc=substr(strrchr($secret,'-'),1);
            $url='https://'.$dc.'.api.mailchimp.com/3.0/lists/'.$r['list'].'/members/'.md5($email);
            $method='PUT';$headers['Authorization']='Basic '.base64_encode('marsa:'.$secret);
            $payload=['email_address'=>$email,'status_if_new'=>'pending'];break;
        case 'hubspot':
            $url='https://api.hubapi.com/crm/v3/objects/contacts';
            $headers['Authorization']='Bearer '.$secret;$payload=['properties'=>['email'=>$data['fields']['email']]];break;
        case 'whatsapp':
            $url='https://graph.facebook.com/'.$r['version'].'/'.$r['sender'].'/messages';
            $headers['Authorization']='Bearer '.$secret;$payload=['messaging_product'=>'whatsapp','to'=>$r['to'],'type'=>'template','template'=>['name'=>$r['template'],'language'=>['code'=>$r['locale']]]];break;
        default:return -1;
    }
    try{
        $args=['method'=>$method,'timeout'=>15,'redirection'=>0,'limit_response_size'=>8192,'headers'=>$headers,'body'=>wp_json_encode($payload),'cookies'=>[]];
        $res=wp_safe_remote_request($url,$args);
        $code=(int)wp_remote_retrieve_response_code($res);
        if('sheets'===$key && in_array($code,[302,303],true)){
            $target=wp_remote_retrieve_header($res,'location');
            if(!is_string($target)||!preg_match('~^https://script\.googleusercontent\.com/macros/echo\?~D',$target))return -1;
            $res=wp_safe_remote_get($target,['timeout'=>10,'redirection'=>0,'limit_response_size'=>2048]);
            $code=(int)wp_remote_retrieve_response_code($res);
        }
        if($code===429 || (($code===0||$code>=500)&&in_array($key,['sheets','mailchimp','hubspot'],true)))return 0;
        if($code<200||$code>=300)return -1;
        $body=json_decode(wp_remote_retrieve_body($res),true);
        if('sheets'===$key)return !empty($body['ok'])&&($body['id']??'')===$data['id']?1:-1;
        if('telegram'===$key)return !empty($body['ok'])?1:-1;
        if('whatsapp'===$key)return !empty($body['messages'][0]['id'])?1:-1;
        return !empty($body['id'])?1:-1;
    }catch(\Throwable $e){return -1;}
}

/** Manager notifications contain no form answers. */
function format_notice($id,$entry,$subject,$url){
    $style=(array)get_post_meta($id,'_marsa_notice',true);
    $tokens=['{form}'=>get_the_title($id),'{entry}'=>(string)$entry,'{site}'=>get_bloginfo('name')];
    if(!empty($style['subject']))$subject=sanitize_text_field(strtr($style['subject'],$tokens));
    $body=!empty($style['text'])?strtr($style['text'],$tokens):$subject;
    return [$subject,$body."\n\n".$url];
}
add_action('add_meta_boxes_rqel_form',static function(){
    add_meta_box('marsa-notice',t(__('Email notification','marsa-core'),'قالب إشعار البريد'),static function($post){
        if(!current_user_can('manage_options'))return;
        $v=(array)get_post_meta($post->ID,'_marsa_notice',true);
        wp_nonce_field('marsa_notice_'.$post->ID,'marsa_notice_nonce',false);
        echo '<p>'.esc_html(t(__('For configured recipients. The private entry link is appended.','marsa-core'),'للمستلمين المحددين في النموذج. يُرفق رابط الطلب الخاص تلقائيًا.')).'</p>';
        echo '<code dir="ltr">{form} · {entry} · {site}</code><p><label>'.esc_html(t(__('Subject','marsa-core'),'الموضوع')).'<input name="marsa_notice_subject" class="large-text" maxlength="160" value="'.esc_attr($v['subject']??'').'"></label></p><label>'.esc_html(t(__('Plain text','marsa-core'),'نص الرسالة')).'<textarea name="marsa_notice_text" class="large-text" rows="5" maxlength="1600">'.esc_textarea($v['text']??'').'</textarea></label>';
    },'rqel_form','normal','low');
});
add_action('save_post_rqel_form',static function($id){
    if(!current_user_can('manage_options')||wp_is_post_autosave($id)||wp_is_post_revision($id)||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['marsa_notice_nonce']??'')),'marsa_notice_'.$id))return;
    update_post_meta($id,'_marsa_notice',wp_slash(['subject'=>mb_substr(sanitize_text_field(wp_unslash($_POST['marsa_notice_subject']??'')),0,160),'text'=>mb_substr(sanitize_textarea_field(wp_unslash($_POST['marsa_notice_text']??'')),0,1600)]));
});
add_action('admin_enqueue_scripts',static function($hook){
    if(!current_user_can('manage_options')||empty(marsa_core_view_arg( 'entry' ))||(marsa_core_view_arg( 'page' ))!=='rqel-inbox')return;
    wp_enqueue_style('marsa-print',MARSA_CORE_URL.'assets/print.css',[],'1.0.0','print');
    wp_enqueue_script('marsa-print',MARSA_CORE_URL.'assets/print.js',[],'1.0.0',true);
    wp_localize_script('marsa-print','marsaPrint',['label'=>t(__('Print or save as PDF','marsa-core'),'طباعة أو حفظ PDF')]);
});

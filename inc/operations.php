<?php
namespace Marsa\Operations;
defined('ABSPATH')||exit;
use function Marsa\Desk\tr;

require_once __DIR__.'/receipt.php';
function options($id){
    return (array)get_post_meta($id,'_marsa_operation',true)+['ask'=>false,'pdf'=>false,'calendar'=>'','start'=>9,'end'=>17,'minutes'=>30,'brand'=>'#193d37','html'=>false,'staff'=>[]];
}
function datetime_fields($id){
    $out=[''=>tr(__('Off','marsa-core'),'متوقف')];
    foreach(marsa_core_fields($id) as $field)if($field['type']==='datetime-local')$out[$field['id']]=$field['label'];
    return $out;
}
add_action('add_meta_boxes_rqel_form',static function(){
    add_meta_box('marsa_operations',tr(__('Marsa · Workflow','marsa-core'),'مرسى · إجراءات النموذج'),__NAMESPACE__.'\\panel','rqel_form','normal','low');
});
function panel($post){
    if(!current_user_can('manage_options'))return;
    $v=options($post->ID);wp_nonce_field('marsa_ops_'.$post->ID,'marsa_ops_nonce',false);
    foreach(['ask'=>tr(__('One question per screen for forms without manual steps','marsa-core'),'سؤال لكل شاشة عند عدم وجود خطوات يدوية'),'pdf'=>tr(__('Build PDF acknowledgment in browser on success without redirect','marsa-core'),'توليد إيصال PDF في المتصفح بعد النجاح دون إعادة توجيه'),'html'=>tr(__('Branded notification email','marsa-core'),'قالب إشعار ملون')] as $k=>$title)
        echo '<p><label><input type="checkbox" name="marsa_ops_'.esc_attr($k).'" '.checked($v[$k],true,false).'> '.esc_html($title).'</label></p>';
    echo '<label>'.esc_html(tr(__('Email accent','marsa-core'),'لون البريد')).' <input type="color" name="marsa_ops_brand" value="'.esc_attr($v['brand']).'"></label>';
    echo '<div id="mop-sample" style="max-width:540px;margin:1rem 0;background:white;padding:18px;border:1px solid #ddd;border-top:5px solid '.esc_attr($v['brand']).'"><b></b><p style="white-space:pre-line"></p><span style="color:'.esc_attr($v['brand']).'">'.esc_html(tr(__('View submission','marsa-core'),'عرض الرد')).' ↗</span></div>';
    echo '<h3>'.esc_html(tr(__('One appointment per slot per form','marsa-core'),'موعد واحد لكل فترة في النموذج')).'</h3><p>'.esc_html(tr(__('Select one saved date and time field. Up to 90 days, subject to availability. Site time zone','marsa-core'),'اختر حقل تاريخ ووقت محفوظًا. خلال ٩٠ يومًا حسب الإتاحة بتوقيت الموقع')).' · '.esc_html(wp_timezone_string()).'</p><select name="marsa_ops_calendar">';
    foreach(datetime_fields($post->ID) as $id=>$name)echo '<option value="'.esc_attr($id).'" '.selected($v['calendar'],$id,false).'>'.esc_html($name).'</option>';
    echo '</select>';
    foreach(['start'=>tr(__('Start hour','marsa-core'),'ساعة البداية'),'end'=>tr(__('End hour','marsa-core'),'ساعة النهاية')] as $k=>$name)
        echo '<label> '.esc_html($name).' <input type="number" style="width:74px" name="marsa_ops_'.esc_attr($k).'" min="0" max="24" value="'.absint($v[$k]).'"></label>';
    echo '<label> '.esc_html(tr(__('Minutes','marsa-core'),'دقائق')).' <select name="marsa_ops_minutes">';
    foreach([15,30,60] as $n)echo '<option '.selected($v['minutes'],absint( $n ),false).'>'.absint( $n ).'</option>';
    echo '</select></label>';
    echo '<details><summary>'.esc_html(tr(__('Read-only team access to text answers via Tools','marsa-core'),'صلاحية قراءة الردود النصية من أدوات')).'</summary><p>'.esc_html(tr(__('Selected site editors can read the last 100 non-spam entries including personal answers. No file access.','marsa-core'),'يمكن للمحررين المحددين قراءة آخر ١٠٠ رد غير مزعج مع البيانات الشخصية بدون الملفات.')).'</p>';
    foreach(get_users(['capability'=>'edit_others_posts','number'=>100]) as $u){
        if(user_can($u,'manage_options'))continue;
        echo '<label><input type="checkbox" name="marsa_ops_staff[]" value="'.absint($u->ID).'" '.checked(in_array($u->ID,$v['staff'],true),true,false).'>'.esc_html($u->display_name).'</label> ';
    }
    echo '</details><input type="hidden" name="marsa_ops_done" value="1">';
}
add_action('admin_enqueue_scripts',static function(){
    $screen=get_current_screen();if($screen&&$screen->post_type==='rqel_form'&&$screen->base==='post')
        wp_enqueue_script('marsa-mail-sample',MARSA_CORE_URL.'assets/mail-preview.js',[],'1.0.0-f8',true);
});
add_action('save_post_rqel_form',static function($id){
    if(empty($_POST['marsa_ops_done'])||!current_user_can('manage_options')||wp_is_post_revision($id)||wp_is_post_autosave($id)||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['marsa_ops_nonce']??'')),'marsa_ops_'.$id))return;
    $v=options($id);
    foreach(['pdf','ask','html'] as $k)$v[$k]=!empty($_POST['marsa_ops_'.$k]);
    $v['brand']=sanitize_hex_color(wp_unslash($_POST['marsa_ops_brand']??''))?:'#193d37';
    $v['start']=min(23,absint($_POST['marsa_ops_start']??9));$v['end']=max($v['start']+1,min(24,absint($_POST['marsa_ops_end']??17)));
    $m=absint($_POST['marsa_ops_minutes']??30);$v['minutes']=in_array($m,[15,30,60],true)?$m:30;
    $field=sanitize_key($_POST['marsa_ops_calendar']??'');$v['calendar']=isset(datetime_fields($id)[$field])?$field:'';
    $v['staff']=array_values(array_filter(array_map('absint',(array)($_POST['marsa_ops_staff']??[])),static function($uid){return user_can($uid,'edit_others_posts');}));
    update_post_meta($id,'_marsa_operation',$v);
},120);
function calendar_check($id,$answers){
    $v=options($id);$field=$v['calendar'];
    if(!$field)return '';
    $value=$answers[$field]['value']??'';
    $date=\DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$value,wp_timezone());
    if(!$date||!\Marsa\Receipt\available($id,$date)||$date->format('Y-m-d\TH:i')!==$value||$date->getTimestamp()<=time()||$date->getTimestamp()>time()+90*DAY_IN_SECONDS||
        (int)$date->format('G')<$v['start']||(int)$date->format('G')>=$v['end']||(int)$date->format('i')%$v['minutes']!==0)
        return marsa_core_error(tr(__('Select an available time within the listed hours.','marsa-core'),'اختر موعدًا مستقبليًا ضمن الساعات المحددة.'),422,$field);
    return hash('sha256','appointment|'.$id.'|'.$value);
}
function letter($id,$subject,$text,$url){
    $v=options($id);$c=esc_attr($v['brand']);
    return '<div dir="'.(is_rtl()?'rtl':'ltr').'" style="font:16px/1.8 Arial,sans-serif;background:#f5f7fa;padding:30px"><div style="max-width:540px;margin:auto;background:white;color:#1b2626;padding:24px;border-top:6px solid '.$c.'"><small>'.esc_html(get_bloginfo('name')).'</small><h2>'.esc_html($subject).'</h2><p>'.nl2br(esc_html(str_replace($url,'',$text))).'</p><a style="color:'.$c.'" href="'.esc_url($url).'">'.esc_html(tr(__('View submission','marsa-core'),'عرض الرد')).' ↗</a></div></div>';
}
function staff_forms(){
    if(!current_user_can('edit_others_posts')||current_user_can('manage_options'))return [];
    return array_filter(get_posts(['post_type'=>'rqel_form','numberposts'=>-1,'post_status'=>'publish','fields'=>'ids']),static function($id){
        return in_array(get_current_user_id(),options($id)['staff'],true);
    });
}
add_action('admin_menu',static function(){
    if(staff_forms())add_management_page('Marsa','Marsa','edit_others_posts','marsa-read',__NAMESPACE__.'\\staff');
});
function staff(){
    echo '<div class="wrap"><h1>'.esc_html(tr(__('Assigned forms','marsa-core'),'النماذج المسندة إليّ')).'</h1>';
    foreach(staff_forms() as $id){
        echo '<h2>'.esc_html(get_the_title($id)).'</h2>';
        $rows = \Marsa_Core_Entries::staff_page( $id );
        foreach($rows as $r){
            echo '<details><summary>#'.absint($r->id).' · '.esc_html($r->created_at).' UTC</summary>';
            foreach((array)json_decode($r->answers,true) as $a)
                if(!in_array($a['type']??'',['hidden','image','file','signature'],true))echo '<p><b>'.esc_html($a['label']??'').'</b> '.esc_html($a['value']??'').'</p>';
            echo '</details>';
        }
    }
    echo '</div>';
}
function delivery_history($form){
    $rows=get_post_meta($form,'_marsa_delivery_log',true);
    if(!is_array($rows))return [];
    return array_values(array_filter($rows,static function($row){
        return is_array($row)&&isset($row['entry'],$row['key'],$row['utc'],$row['attempt'],$row['label'],$row['hash']);
    }));
}
function log_delivery($entry,$form,$key,$hash,$attempt,$label){
    $rows=delivery_history($form);
    array_unshift($rows,compact('entry','key','hash','attempt','label')+['utc'=>gmdate('Y-m-d H:i:s')]);
    update_post_meta($form,'_marsa_delivery_log',array_slice($rows,0,100));
}
// Releasing a booked slot must still work after the owner changes opening hours.
function booked_key($form,$answers){
    $field=options($form)['calendar'];
    $time=$answers[$field]['value']??'';
    if(!$field||!is_string($time)||!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D',$time))return '';
    return hash('sha256','appointment|'.$form.'|'.$time);
}
function actions($entry){
    if(!current_user_can('manage_options'))return;
    $id=(int)$entry['id'];$form=(int)$entry['form_id'];
    $v=options($form);
    $buttons=[];
    if($v['calendar']&&($slot=booked_key($form,json_decode($entry['answers'],true)))&&!is_wp_error($slot)){
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Read the live reservation key before offering to release it. Never cache a booking lock.
        if($slot===$wpdb->get_var($wpdb->prepare("SELECT request_key FROM %i WHERE id=%d",marsa_core_table(),$id)))$buttons['release']=tr(__('Release time slot and retain entry','marsa-core'),'إتاحة الموعد مجددًا مع الاحتفاظ بالرد');
    }
    $seen=[];
    foreach(delivery_history($form) as $r){
        if((int)$r['entry']!==$id)continue;
        $k=$r['key'];
        echo '<p dir="ltr">'.esc_html($r['utc'].' UTC · '.$k.' · #'.$r['attempt'].' · '.$r['label']).'</p>';
        if(!isset($seen[$k])&&$r['label']==='Failed')$buttons[$k]=tr(__('Retry · ','marsa-core'),'إعادة محاولة · ').$k;
        $seen[$k]=true;
    }
    foreach($buttons as $op=>$title){
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="marsa_recover"><input type="hidden" name="eid" value="'.absint( $id ).'"><input type="hidden" name="op" value="'.esc_attr($op).'">';
        wp_nonce_field('marsa_recover_'.$id.'_'.$op,'marsa_recover_nonce',false);
        echo '<label><input type="checkbox" name="confirm" required> '.esc_html(tr(__('Confirm. Check previous delivery first.','marsa-core'),'تأكيد الإجراء بعد مراجعة الإرسال السابق.')).'</label> <button class="button">'.esc_html($title).'</button></form>';
    }
}
add_action('admin_post_marsa_recover',static function(){
    if(!current_user_can('manage_options')||empty($_POST['confirm']))wp_die('403');
    $id=absint($_POST['eid']??0);$op=sanitize_key($_POST['op']??'');
    check_admin_referer('marsa_recover_'.$id.'_'.$op,'marsa_recover_nonce');
    $e=marsa_core_entry($id);if(!$e)wp_die('404');
    $form=(int)$e['form_id'];
    if('release'===$op){
        $slot=booked_key($form,json_decode($e['answers'],true));
        if($slot&&!is_wp_error($slot))\Marsa_Core_Entries::update( ['request_key'=>hash('sha256',wp_generate_uuid4())],['id'=>$id,'request_key'=>$slot]);
    }elseif(isset(\Marsa\Connect\channels()[$op])&&marsa_core_module('delivery')&&$e['state']!=='spam'){
        foreach(delivery_history($form) as $row){
            if((int)$row['entry']!==$id||$row['key']!==$op)continue;
            if($row['label']==='Failed'){
                $args=[$id,$op,$row['hash'],1];
                if(!wp_next_scheduled('marsa_route_send',$args)&&wp_schedule_single_event(time()+5,'marsa_route_send',$args))
                    log_delivery($id,$form,$op,$row['hash'],0,'Queued');
            }
            break;
        }
    }
    wp_safe_redirect(marsa_core_inbox_url(['entry'=>$id]));exit;
});

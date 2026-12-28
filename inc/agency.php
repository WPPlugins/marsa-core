<?php
/** Opt-in client workspace and document protections. No roles or capabilities are granted. */
namespace Marsa\Agency;
defined('ABSPATH')||exit;
use function Marsa\Desk\tr;
const CONFIG='marsa_agency';
const LOCKS='marsa_agency_locks';
const PREFIX='edit.php?post_type=rqel_form&page=marsa-agency';
function options(){
    return (array)get_option(CONFIG,[])+['name'=>'','logo'=>0,'intro'=>'','support'=>'','users'=>[],'links'=>[],'compact'=>false,'label'=>false];
}
function client($uid=0){
    $id=$uid?:get_current_user_id();
    if(!$id||!in_array((int)$id,options()['users'],true))return false;
    $u=get_userdata($id);
    return $u&&empty($u->allcaps['manage_options'])&&(!is_multisite()||!is_super_admin($id));
}
function name(){
    $s=options();
    return $s['name']?:tr(__('Client workspace','marsa-core'),'لوحة العميل');
}
function branded(){
    $s=options();
    return $s['label']&&$s['name']!==''&&client();
}
function document_types(){return array_values(array_filter(['page','post','elementor_library'],'post_type_exists'));}
function lock($id){
    $id=wp_is_post_revision($id)?:$id;
    return get_option(LOCKS,[])[$id]??[];
}
function elements($id){
    $data=json_decode((string)get_post_meta($id,'_elementor_data',true),true);
    return is_array($data)?$data:[];
}
function choices($id){
    $rows=[];
    foreach(elements($id) as $n=>$node){
        if(empty($node['id'])||!is_string($node['id'])||!preg_match('/^[a-zA-Z0-9_-]+$/D',$node['id']))continue;
        $title=$node['settings']['_title']??($node['widgetType']??($node['elType']??''));
        $rows[$node['id']]=sprintf('%02d · %s',count($rows)+1,sanitize_text_field($title));
    }
    return $rows;
}
function setting_url($id=0){
    $path=admin_url(PREFIX);
    return $id?add_query_arg('doc',absint($id),$path):$path;
}
function styles(){
    wp_enqueue_style('marsa-agency',MARSA_CORE_URL.'assets/agency.css',[],'1.0.0');
}
add_action('admin_menu',static function(){
    if(current_user_can('manage_options')){
        $title=tr(__('Agency and clients','marsa-core'),'الوكالة والعملاء');
        $hook=add_submenu_page('edit.php?post_type=rqel_form',$title,$title,'manage_options','marsa-agency',__NAMESPACE__.'\\admin');
        add_action('load-'.$hook,static function(){
            styles();
            wp_enqueue_media();
            wp_enqueue_script('marsa-agency',MARSA_CORE_URL.'assets/agency.js',[],'1.0.0',true);
        });
    }
    if(!client())return;
    $title=esc_html(name());
    $hook=add_menu_page($title,$title,'read','marsa-workspace',__NAMESPACE__.'\\portal','dashicons-layout');
    add_action('load-'.$hook,__NAMESPACE__.'\\styles');
    if(options()['compact']){
        foreach(['edit-comments.php','tools.php','elementor','elementor-home','edit.php?post_type=elementor_library'] as $page)remove_menu_page($page);
    }
},999);
add_action('wp_dashboard_setup',static function(){
    if(!client())return;
    wp_add_dashboard_widget('marsa_workspace',esc_html(name()),__NAMESPACE__.'\\brief');
});
function brief(){
    echo '<p>'.esc_html(options()['intro']).'</p><a class="button button-primary" href="'.esc_url(admin_url('admin.php?page=marsa-workspace')).'">'.esc_html(tr(__('Open workspace','marsa-core'),'فتح لوحة العميل')).'</a>';
}
function heading($text){
    echo '<div class="ma-head">';
    if(options()['logo'])echo wp_get_attachment_image(options()['logo'],'thumbnail',false,['class'=>'ma-mark','alt'=>'']);
    echo '<div><h1>'.esc_html($text).'</h1><p>'.esc_html(get_bloginfo('name')).'</p></div></div>';
}
function portal(){
    if(!client()||!current_user_can('read'))wp_die('403');
    $s=options();
    echo '<div class="wrap ma-wrap">';
    heading(name());
    echo '<div class="ma-panel ma-intro"><p>'.nl2br(esc_html($s['intro'])).'</p><div class="ma-links"><a class="button button-primary" href="'.esc_url(home_url('/')).'">'.esc_html(tr(__('Visit website','marsa-core'),'عرض الموقع')).'</a>';
    if($s['support'])echo '<a class="button" target="_blank" rel="noopener noreferrer" href="'.esc_url($s['support']).'">'.esc_html(tr(__('Contact support','marsa-core'),'تواصل مع الدعم')).' ↗</a>';
    if(current_user_can('upload_files'))echo '<a class="button" href="'.esc_url(admin_url('upload.php')).'">'.esc_html(tr(__('Media library','marsa-core'),'الوسائط')).'</a>';
    if(current_user_can('edit_products'))echo '<a class="button" href="'.esc_url(admin_url('edit.php?post_type=product')).'">'.esc_html(tr(__('Products','marsa-core'),'المنتجات')).'</a>';
    echo '</div></div><div class="ma-grid">';
    foreach($s['links'] as $id){
        $post=get_post($id);
        if(!$post||!in_array($post->post_type,document_types(),true)||!current_user_can('read_post',$id)||$post->post_status!=='publish')continue;
        $edit=current_user_can('edit_post',$id);
        if($post->post_type==='elementor_library'&&!$edit)continue;
        echo '<article class="ma-panel"><small>'.esc_html(get_post_type_object($post->post_type)->labels->singular_name).'</small><h2>'.esc_html($post->post_title).'</h2>';
        $lock=lock($id);
        if(!$edit)echo '<p>'.esc_html(tr(__('View only','marsa-core'),'للعرض فقط')).'</p>';
        elseif(!empty($lock['ids'])){
            echo '<p>'.esc_html(tr(__('Protected sections','marsa-core'),'أقسام محمية')).'</p><ul>';
            foreach(array_intersect_key(choices($id),array_flip($lock['ids'])) as $title)echo '<li>'.esc_html($title).'</li>';
            echo '</ul>';
        }
        echo '<div class="ma-links">';
        if($post->post_type!=='elementor_library')echo '<a href="'.esc_url(get_permalink($id)).'">'.esc_html(tr(__('View','marsa-core'),'عرض')).'</a>';
        if($edit){
            $el=did_action('elementor/loaded')&&'builder'===get_post_meta($id,'_elementor_edit_mode',true);
            $url=$el?admin_url('post.php?post='.$id.'&action=elementor'):get_edit_post_link($id);
            echo '<a href="'.esc_url($url).'">'.esc_html($el?tr(__('Edit in Elementor','marsa-core'),'تحرير في Elementor'):tr(__('Edit','marsa-core'),'تحرير')).' ↗</a>';
        }
        echo '</div></article>';
    }
    echo '</div></div>';
}
function begin_form($mode){
    echo '<form class="ma-panel" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="marsa_agency_save"><input type="hidden" name="view" value="'.esc_attr($mode).'">';
    wp_nonce_field('marsa_agency_'.$mode);
}
function end_form(){
    echo '<input type="hidden" name="complete" value="1">';
    submit_button(tr(__('Save changes','marsa-core'),'حفظ التغييرات'));echo '</form>';
}
function admin(){
    if(!current_user_can('manage_options'))wp_die('403');
    $s=options();$locks=get_option(LOCKS,[]);
    $doc=absint(marsa_core_view_arg( 'doc' ));
    $docs=get_posts(['post_type'=>document_types(),'post_status'=>'publish','numberposts'=>-1,'fields'=>'ids','orderby'=>'title','order'=>'ASC','suppress_filters'=>false,'no_found_rows'=>true]);
    $titles=[];
    foreach($docs as $id)if(current_user_can('edit_post',$id))$titles[$id]=get_the_title($id).' · #'.$id;
    if(!isset($titles[$doc]))$doc=0;
    echo '<div class="wrap ma-wrap">';heading(tr(__('Agency and clients','marsa-core'),'الوكالة والعملاء'));
    if(( null !== marsa_core_view_arg( 'saved', null ) ))echo '<div class="notice notice-success"><p>'.esc_html(tr(__('Settings saved.','marsa-core'),'تم الحفظ.')).'</p></div>';
    echo '<p>'.esc_html(tr(__('This workspace grants no new permissions. Administrators keep their usual access. Only selected users are affected.','marsa-core'),'تخص هذه اللوحة الحسابات المحددة فقط. لا تمنح صلاحيات جديدة، ويحتفظ المديرون بصلاحياتهم.')).'</p><div class="ma-settings">';
    begin_form('profile');
    echo '<h2>'.esc_html(tr(__('Client identity','marsa-core'),'هوية لوحة العميل')).'</h2>';
    foreach(['name'=>tr(__('Agency name','marsa-core'),'اسم الوكالة'),'support'=>tr(__('Support link (HTTPS)','marsa-core'),'رابط الدعم (HTTPS)')] as $k=>$caption)
        echo '<label>'.esc_html($caption).'<input type="'.($k==='support'?'url':'text').'" name="'.esc_attr($k).'" value="'.esc_attr($s[$k]).'"></label>';
    echo '<label>'.esc_html(tr(__('Welcome message','marsa-core'),'رسالة الترحيب')).'<textarea rows="3" maxlength="750" name="intro">'.esc_textarea($s['intro']).'</textarea></label>';
    echo '<div class="ma-links"><input type="hidden" name="logo" value="'.absint($s['logo']).'"><img id="ma-logo" alt="" '.($s['logo']?'src="'.esc_url(wp_get_attachment_image_url($s['logo'],'thumbnail')).'"':'hidden').'><button type="button" class="button" id="ma-pick">'.esc_html(tr(__('Choose logo','marsa-core'),'اختيار شعار')).'</button><button type="button" class="button-link" id="ma-clear">'.esc_html(tr(__('Remove','marsa-core'),'إزالة')).'</button></div>';
    foreach(['label'=>tr(__('Use agency name for the Elementor widget group and widget titles','marsa-core'),'استخدام اسم الوكالة لمجموعة Elementor وعناوين العناصر'),'compact'=>tr(__('Hide menu shortcuts for comments, tools and templates. This only changes navigation.','marsa-core'),'إخفاء اختصارات التعليقات والأدوات والقوالب. يؤثر ذلك على التنقّل فقط.')] as $k=>$caption)
        echo '<label><input type="checkbox" name="'.esc_attr($k).'" value="1" '.checked($s[$k],true,false).'> '.esc_html($caption).'</label>';
    echo '<h2>'.esc_html(tr(__('Client accounts','marsa-core'),'حسابات العملاء')).'</h2><div class="ma-scroll">';
    $users=get_users(['fields'=>['ID','display_name'],'role__not_in'=>['administrator','customer','subscriber'],'orderby'=>'display_name']);
    if(!$users)echo '<p>'.esc_html(tr(__('Choose staff accounts after adding a contributor, author, editor or shop manager in Users.','marsa-core'),'يمكنك تحديد حسابات العمل بعد إضافة مساهم أو كاتب أو محرر أو مدير متجر من المستخدمين.')).'</p>';
    foreach($users as $u)if(!user_can($u->ID,'manage_options')&&user_can($u->ID,'read'))
        echo '<label><input type="checkbox" name="users[]" value="'.absint($u->ID).'" '.checked(in_array((int)$u->ID,$s['users'],true),true,false).'> '.esc_html($u->display_name).' · #'.absint($u->ID).'</label>';
    echo '</div><h2>'.esc_html(tr(__('Client shortcuts','marsa-core'),'اختصارات العميل')).'</h2>';
    echo '<input type="search" class="ma-filter" aria-label="'.esc_attr(tr(__('Find a document','marsa-core'),'ابحث عن مستند')).'" placeholder="'.esc_attr(tr(__('Filter by name or ID','marsa-core'),'بحث بالاسم أو الرقم')).'"><div class="ma-scroll">';
    foreach($titles as $id=>$title)echo '<label><input type="checkbox" name="links[]" value="'.absint($id).'" '.checked(in_array($id,$s['links'],true),true,false).'> '.esc_html($title).'</label>';
    echo '</div>';end_form();
    echo '<div><div class="ma-panel"><h2>'.esc_html(tr(__('Editing restrictions','marsa-core'),'قيود التحرير')).'</h2><p>'.esc_html(tr(__('Choose a published page, post or saved template. These restrictions apply to every client selected here.','marsa-core'),'اختر صفحة أو مقالًا أو قالبًا محفوظًا ومنشورًا. تسري القيود على كل العملاء المحددين هنا.')).'</p>';
    echo '<form method="get" action="'.esc_url(admin_url('edit.php')).'"><input type="hidden" name="post_type" value="rqel_form"><input type="hidden" name="page" value="marsa-agency"><select aria-label="'.esc_attr(tr(__('Document','marsa-core'),'المستند')).'" name="doc"><option value="">—</option>';
    foreach($titles as $id=>$title)echo '<option value="'.absint($id).'" '.selected($doc,$id,false).'>'.esc_html($title).'</option>';
    echo '</select> <button class="button">'.esc_html(tr(__('Inspect','marsa-core'),'عرض الأقسام')).'</button></form></div>';
    if($doc){
        begin_form('locks');
        echo '<input type="hidden" name="doc" value="'.absint($doc).'"><h2>'.esc_html($titles[$doc]).'</h2>';
        $rule=$locks[$doc]??[];
        echo '<label><input type="checkbox" name="whole" value="1" '.checked(!empty($rule['whole']),true,false).'> '.esc_html(tr(__('Lock editing and deletion of this document','marsa-core'),'منع تعديل المستند بالكامل وحذفه')).'</label>';
        $rows=choices($doc);
        if($rows){
            echo '<p>'.esc_html(tr(__('Or protect selected top-level Elementor sections. Their content and position are retained on save.','marsa-core'),'أو اختر أقسام Elementor الرئيسية لحماية محتواها وموضعها عند الحفظ.')).'</p><div class="ma-scroll">';
            foreach($rows as $uid=>$title)echo '<label><input type="checkbox" name="ids[]" value="'.esc_attr($uid).'" '.checked(in_array($uid,$rule['ids']??[],true),true,false).'> '.esc_html($title).'</label>';
            echo '</div>';
        }
        end_form();
    }
    echo '<div class="ma-panel"><h2>'.esc_html(tr(__('Protected documents','marsa-core'),'المستندات المحمية')).'</h2>';
    foreach($locks as $id=>$rule)if(isset($titles[$id]))echo '<p><a href="'.esc_url(setting_url($id)).'">'.esc_html($titles[$id]).'</a> · '.esc_html($rule['whole']?tr(__('Document','marsa-core'),'المستند'):count($rule['ids']).' '.tr(__('sections','marsa-core'),'أقسام')).'</p>';
    if(!$locks)echo '<p>'.esc_html(tr(__('No restrictions yet.','marsa-core'),'لم تُضف قيود بعد.')).'</p>';
    echo '</div></div></div></div>';
}
function profile($data){
    $s=['users'=>[],'links'=>[],'name'=>mb_substr(sanitize_text_field($data['name']??''),0,60),'intro'=>mb_substr(sanitize_textarea_field($data['intro']??''),0,750),'logo'=>0,'support'=>'','compact'=>!empty($data['compact']),'label'=>!empty($data['label'])];
    $logo=absint($data['logo']??0);
    if($logo&&current_user_can('edit_post',$logo)&&wp_attachment_is_image($logo))$s['logo']=$logo;
    $url=is_string($data['support']??null)?esc_url_raw($data['support'],['https']):'';
    if($url&&wp_parse_url($url,PHP_URL_SCHEME)==='https'&&wp_parse_url($url,PHP_URL_HOST))$s['support']=$url;
    foreach(wp_parse_id_list((array)($data['users']??[])) as $uid){
        $u=get_userdata($uid);
        if(!$u||!is_user_member_of_blog($uid)||!user_can($uid,'read')||user_can($uid,'manage_options')||array_intersect(['administrator','subscriber','customer'],$u->roles))continue;
        $s['users'][]=$uid;
    }
    foreach(wp_parse_id_list((array)($data['links']??[])) as $id)
        if(in_array(get_post_type($id),document_types(),true)&&get_post_status($id)==='publish'&&current_user_can('edit_post',$id))$s['links'][]=$id;
    return $s;
}
add_action('admin_post_marsa_agency_save',static function(){
    if(!current_user_can('manage_options'))wp_die('403');
    $which=isset($_POST['view'])&&'locks'===sanitize_key(wp_unslash($_POST['view']))?'locks':'profile';
    check_admin_referer('marsa_agency_'.$which);
    if(empty($_POST['complete']))wp_die(esc_html(tr(__('Incomplete form','marsa-core'),'النموذج غير مكتمل')));
    $doc=0;
    if($which==='profile'){
        update_option(CONFIG,profile([
            'name'=>sanitize_text_field(wp_unslash($_POST['name']??'')),
            'intro'=>sanitize_textarea_field(wp_unslash($_POST['intro']??'')),
            'support'=>sanitize_url(wp_unslash($_POST['support']??''),['https']),
            'logo'=>absint($_POST['logo']??0),
            'compact'=>!empty($_POST['compact']),'label'=>!empty($_POST['label']),
            'users'=>array_map('absint',(array)($_POST['users']??[])),
            'links'=>array_map('absint',(array)($_POST['links']??[])),
        ]),false);
    }else{
        $doc=absint($_POST['doc']??0);
        if(!current_user_can('edit_post',$doc)||!in_array(get_post_type($doc),document_types(),true)||get_post_status($doc)!=='publish')wp_die('403');
        $rules=get_option(LOCKS,[]);
        $uids=array_values(array_intersect(array_map('strval',array_keys(choices($doc))),array_filter(map_deep((array)wp_unslash($_POST['ids']??[]),'sanitize_text_field'),'is_string')));
        if(!empty($_POST['whole'])||$uids)$rules[$doc]=['whole'=>!empty($_POST['whole']),'ids'=>$uids];
        else unset($rules[$doc]);
        update_option(LOCKS,$rules,false);
    }
    wp_safe_redirect(add_query_arg('saved',1,setting_url($doc)));exit;
});
add_action('deleted_post',static function($id){
    $locks=get_option(LOCKS,[]);
    if(isset($locks[$id])){unset($locks[$id]);update_option(LOCKS,$locks,false);}
});
add_filter('map_meta_cap',static function($caps,$cap,$uid,$args){
    if(!in_array($cap,['edit_post','delete_post','edit_page','delete_page'],true)||empty($args[0])||!$uid||!client($uid))return $caps;
    $rule=lock(absint($args[0]));
    if(!empty($rule['whole'])||(!empty($rule['ids'])&&strpos($cap,'delete_')===0))return ['do_not_allow'];
    return $caps;
},20,4);
function strip_protected($nodes,$blocked){
    $result=[];
    foreach($nodes as $node){
        if(!is_array($node)||isset($blocked[$node['id']??'']))continue;
        if(!empty($node['elements'])&&is_array($node['elements']))$node['elements']=strip_protected($node['elements'],$blocked);
        $result[]=$node;
    }
    return $result;
}
function preserve($id,$incoming){
    $rule=lock($id);
    if(!$rule)return $incoming;
    $before=elements($id);
    if(!empty($rule['whole']))return $before;
    $keep=[];
    foreach($before as $i=>$node)if(in_array($node['id']??'', $rule['ids'],true))$keep[$i]=$node;
    if(!$keep)return $incoming;
    $output=strip_protected($incoming,array_fill_keys(array_column($keep,'id'),true));
    foreach($keep as $i=>$node)array_splice($output,min($i,count($output)),0,[$node]);
    return $output;
}
add_filter('elementor/document/save/data',static function($data,$document){
    if(!client()||!isset($data['elements'])||!is_array($data['elements']))return $data;
    $data['elements']=preserve($document->get_main_id(),$data['elements']);
    return $data;
},100,2);
add_filter('delete_post_metadata',static function($result,$id,$key,$value,$all){
    if(!$all&&$key==='_elementor_data'&&$id&&client()&&lock($id)&&!wp_is_post_revision($id))return false;
    return $result;
},10,5);
add_action('admin_notices',static function(){
    if(!client()||empty(marsa_core_view_arg( 'post' )))return;
    $id=absint(marsa_core_view_arg( 'post' ));
    if(!current_user_can('edit_post',$id)||empty(lock($id)['ids']))return;
    echo '<div class="notice notice-info"><p>'.esc_html(tr(__('Protected Elementor sections are retained on save. See your workspace for details.','marsa-core'),'تُحفظ أقسام Elementor المحمية دون تغيير. راجع لوحة العميل للتفاصيل.')).'</p></div>';
});
add_action('elementor/preview/enqueue_styles',static function(){
    if(!client()||empty(marsa_core_view_arg( 'elementor-preview' )))return;
    $id=absint(marsa_core_view_arg( 'elementor-preview' ));
    if(!current_user_can('edit_post',$id))return;
    $rule=lock($id);
    if(empty($rule['ids']))return;
    wp_register_style('marsa-lock-overview',false,[],'1.0.0');
    wp_enqueue_style('marsa-lock-overview');
    $css='';
    foreach($rule['ids'] as $uid){
        if(!preg_match('/^[a-zA-Z0-9_-]+$/D',$uid))continue;
        $selector='.elementor[data-elementor-id="'.$id.'"] .elementor-element[data-id="'.$uid.'"]';
        $css.=$selector.'{outline:2px dashed #bf7826;outline-offset:-3px}'.$selector.'::after{content:"'.tr(__('Protected section','marsa-core'),'قسم محمي').'";position:absolute;inset-block-start:10px;inset-inline-start:12px;padding:6px 10px;background:#473319;color:#fff;font:600 12px/1.6 sans-serif;z-index:9;border-radius:7px;pointer-events:none}';
    }
    wp_add_inline_style('marsa-lock-overview',$css);
});

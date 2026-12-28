<?php
defined('ABSPATH') || exit;

function marsa_core_stages(){
    return array('new'=>__('New lead','marsa-core'),'contacted'=>__('Contacted','marsa-core'),'qualified'=>__('Qualified','marsa-core'),'won'=>__('Won','marsa-core'),'lost'=>__('Lost','marsa-core'));
}
function marsa_core_data_link($page){
    return admin_url('edit.php?post_type=rqel_form&page=marsa-'.$page);
}
add_action('admin_menu',static function(){
    foreach(array('leads'=>__('Leads','marsa-core'),'data'=>__('Data and privacy','marsa-core')) as $key=>$label){
        if('leads'===$key&&!marsa_core_module('crm'))continue;
        // This screen opens the settings tabs, so the menu names the group.
        add_submenu_page('edit.php?post_type=rqel_form',$label,'data'===$key?__('Settings','marsa-core'):$label,'manage_options','marsa-'.$key,'marsa_core_'.$key);
    }
});
function marsa_core_admin_list(){
    $items=array(0=>__('Unassigned','marsa-core'));
    foreach(get_users(array('role'=>'administrator','fields'=>array('ID','display_name'))) as $user)$items[$user->ID]=$user->display_name;
    return $items;
}
function marsa_core_lead_select($key,$items,$value,$label){
    echo '<select aria-label="'.esc_attr($label).'" name="'.esc_attr($key).'">';
    foreach($items as $id=>$title)echo '<option value="'.esc_attr($id).'" '.selected($id,$value,false).'>'.esc_html($title).'</option>';
    echo '</select>';
}
add_action('admin_post_marsa_lead',static function(){
    marsa_core_manager();
    $id=absint($_POST['entry']??0);
    check_admin_referer('marsa_lead_'.$id,'marsa_lead_nonce_'.$id);
    $stage=sanitize_key($_POST['stage']??'');
    $owner=absint($_POST['owner']??0);
    if(!marsa_core_module('crm') || !isset(marsa_core_stages()[$stage],marsa_core_admin_list()[$owner]))wp_die(esc_html(__('Invalid settings','marsa-core')));
    \Marsa_Core_Entries::update( array('lead_stage'=>$stage,'lead_owner'=>$owner),array('id'=>$id));
    wp_safe_redirect(wp_get_referer()?:marsa_core_data_link('leads'));
    exit;
});
function marsa_core_leads(){
    marsa_core_manager();
    $stages=marsa_core_stages();
    $users=marsa_core_admin_list();
    $page=max(1,absint(marsa_core_view_arg( 'paged', 1 )));
    $stage=sanitize_key(marsa_core_view_arg( 'stage' ));
    $owner=( null !== marsa_core_view_arg( 'owner', null ) ) && ''!==marsa_core_view_arg( 'owner' )?absint(marsa_core_view_arg( 'owner' )):'';
    $query=marsa_core_text(marsa_core_view_arg( 'match' ),80);
    $stage = isset( $stages[ $stage ] ) ? $stage : '';
    [ $total, $counts, $rows ] = Marsa_Core_Entries::leads( $stage, $owner, $query, ( $page - 1 ) * 15 );
    $url=marsa_core_data_link('leads');
    ?>
    <div class="wrap marsa-leads">
    <h1><?php echo esc_html(__('Leads','marsa-core')); ?></h1>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:12px;margin-block:18px">
        <?php foreach($stages as $key=>$title): ?>
        <a style="border-radius:13px;background:<?php echo $key===$stage?'#10384a;color:white':'white;color:#145b5b'; ?>;padding:18px;text-decoration:none" href="<?php echo esc_url(add_query_arg('stage',$key,$url)); ?>"><?php echo esc_html($title); ?><strong style="display:block;font-size:26px;line-height:1.7"><?php echo absint($counts[$key]->amount??0); ?></strong></a>
        <?php endforeach; ?>
    </div>
    <form method="get" style="margin-bottom:16px">
        <input type="hidden" name="post_type" value="rqel_form"><input type="hidden" name="page" value="marsa-leads">
        <input name="match" type="search" placeholder="<?php echo esc_attr(__('Search','marsa-core')); ?>" value="<?php echo esc_attr($query); ?>">
        <?php marsa_core_lead_select('stage',array(''=>__('All stages','marsa-core'))+$stages,$stage,__('Stage','marsa-core'));
        marsa_core_lead_select('owner',array(''=>__('All owners','marsa-core'))+$users,$owner,__('Owner','marsa-core')); ?>
        <button class="button"><?php echo esc_html(__('Filter','marsa-core')); ?></button>
        <a class="button" href="<?php echo esc_url($url); ?>"><?php echo esc_html(__('Reset','marsa-core')); ?></a>
        <span><?php echo esc_html(number_format_i18n($total)); ?></span>
    </form>
    <?php if(!$rows)echo '<p>'.esc_html(__('No leads found.','marsa-core')).'</p>';
    foreach($rows as $row):
        $title='';
        foreach((array)json_decode($row->answers,true) as $a){
            if(in_array($a['type']??'',array('name','company','text'),true)&&!empty($a['value'])){$title=marsa_core_text($a['value'],52);break;}
        }
        $states=array('delivered'=>__('Delivered','marsa-core'),'failed'=>__('Failed','marsa-core'),'queued'=>__('Queued','marsa-core'),'skipped'=>__('Skipped','marsa-core'),'sending'=>__('Sending','marsa-core'),''=>__('Off','marsa-core'));
        ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;background:white;padding:16px;margin-bottom:6px;border-radius:10px">
            <input type="hidden" name="action" value="marsa_lead"><input type="hidden" name="entry" value="<?php echo absint($row->id); ?>">
            <?php wp_nonce_field('marsa_lead_'.$row->id,'marsa_lead_nonce_'.$row->id,false); ?>
            <div style="flex:1 1 185px;overflow-wrap:anywhere"><a href="<?php echo esc_url(marsa_core_inbox_url(array('entry'=>$row->id))); ?>"><strong><?php echo esc_html('#'.$row->id.' · '.($title?:$row->form_title)); ?></strong></a><br><?php echo esc_html($row->form_title.' · '.get_date_from_gmt($row->created_at,'Y-m-d H:i')); ?></div>
            <span>Webhook · <?php echo esc_html(($states[$row->hook_state]??__('Off','marsa-core')).' ('.$row->hook_tries.')'); ?></span>
            <?php marsa_core_lead_select('stage',$stages,$row->lead_stage,__('Stage','marsa-core'));marsa_core_lead_select('owner',$users,$row->lead_owner,__('Owner','marsa-core')); ?>
            <button class="button button-primary"><?php echo esc_html(__('Save','marsa-core')); ?></button>
        </form>
    <?php endforeach;
    echo wp_kses_post(paginate_links(array('base'=>add_query_arg('paged','%#%'),'format'=>'','current'=>$page,'total'=>ceil($total/15))));
    echo '</div>';
}
add_action('admin_post_marsa_retention',static function(){
    marsa_core_manager();
    check_admin_referer('marsa_retention');
    $days=min(3650,absint($_POST['days']??0));
    if($days && empty($_POST['confirm']))wp_die(esc_html(__('Confirm automatic deletion.','marsa-core')));
    update_option('marsa_retention',$days,false);
    wp_clear_scheduled_hook('marsa_purge');
    if($days)wp_schedule_event(time()+DAY_IN_SECONDS,'daily','marsa_purge');
    wp_safe_redirect(marsa_core_data_link('data'));
    exit;
});
add_action('marsa_purge',static function(){
    $days=absint(get_option('marsa_retention',0));
    if(!$days)return;
    $cutoff=gmdate('Y-m-d H:i:s',time()-$days*DAY_IN_SECONDS);
    Marsa_Core_Entries::purge( $cutoff );
});
function marsa_core_data(){
    marsa_core_manager();
    ?>
    <div class="wrap"><h1><?php echo esc_html(__('Data and privacy','marsa-core')); ?></h1>
    <?php if(null!==marsa_core_view_arg('saved',null)): ?><div class="notice notice-success"><p><?php echo esc_html(__('Settings saved.','marsa-core')); ?></p></div><?php endif; ?>
    <div class="card" style="max-width:720px">
        <p><?php echo esc_html(__('Privacy tools use exact matches in email fields and account email for drafts. Inspect entries without an email manually. External copies are separate.','marsa-core')); ?></p>
        <?php foreach(array('options-privacy.php?tab=policyguide'=>__('Suggested privacy policy text','marsa-core'),'export-personal-data.php'=>__('Export personal data','marsa-core'),'erase-personal-data.php'=>__('Erase personal data','marsa-core')) as $page=>$name)echo '<a class="button" href="'.esc_url(admin_url($page)).'">'.esc_html($name).'</a> '; ?>
        <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
            <?php wp_nonce_field('marsa_retention'); ?>
            <input type="hidden" name="action" value="marsa_retention">
            <h2><?php echo esc_html(__('Entry retention','marsa-core')); ?></h2>
            <label><?php echo esc_html(__('Days to keep entries. Zero disables automatic deletion.','marsa-core')); ?> <input type="number" required min="0" max="3650" name="days" value="<?php echo absint(get_option('marsa_retention',0)); ?>"></label>
            <p><label><input type="checkbox" name="confirm" value="1"><?php echo esc_html(__('Permanently delete older entries, including files and notes, up to 100 per daily run.','marsa-core')); ?></label></p>
            <?php submit_button(); ?>
        </form>
    </div>
    <?php marsa_core_leftovers_card(); ?>
    </div>
    <?php
}

function marsa_core_privacy_run($email,$page,$erase){
    global $wpdb;
    $table=marsa_core_table();
    $export=array();
    $removed=false;
    $retained=false;
    $name=__('Marsa Forms','marsa-core');
    $add=static function($key,$data)use(&$export,$name){
        $export[]=array('group_id'=>'marsa-forms','group_label'=>$name,'item_id'=>'marsa-'.$key,'data'=>$data);
    };
    $page=max(1,absint($page));
    $user=get_user_by('email',$email);
    if(1===$page && $user){
        $prefix='_marsa_draft_'.get_current_blog_id().'_';
        foreach(array_keys(get_user_meta($user->ID)) as $key){
            if(0!==strpos($key,$prefix))continue;
            if($erase){
                if(delete_user_meta($user->ID,$key))$removed=true;else $retained=true;
            }else{
                $draft=marsa_core_draft_read($user->ID,$key);
                if(!$draft)continue;
                $data=array();
                foreach($draft['answers'] as $id=>$values)$data[]=array('name'=>$id,'value'=>esc_html(implode(', ',$values)));
                if($data)$add($key,$data);
            }
        }
    }
    $cursor='marsa_priv_'.wp_hash(strtolower($email));
    $after=$erase&&$page>1?absint(get_transient($cursor)):0;
    $offset=$erase?0:($page-1)*50;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- The privacy eraser must read the latest private responses using its current cursor. Never persist an export in cache.
    $rows=$wpdb->get_results($wpdb->prepare("SELECT id,created_at,answers,form_title FROM %i WHERE id>%d AND LOWER(search_text) LIKE %s ORDER BY id ASC LIMIT 50 OFFSET %d",$table,$after,'%'.$wpdb->esc_like(strtolower($email)).'%',$offset));
    foreach($rows as $row){
        $after=$row->id;
        $answers=(array)json_decode($row->answers,true);
        $match=false;
        foreach($answers as $a){
            if(in_array($a['type']??'',array('email','emailconfirm'),true) && !strcasecmp($email,trim($a['value']??''))){$match=true;break;}
        }
        if(!$match)continue;
        if($erase){
            if(Marsa_Core_Entries::remove( $row->id ))$removed=true;else $retained=true;
        }else{
            $data=array(array('name'=>$row->form_title,'value'=>esc_html($row->created_at.' UTC')));
            foreach($answers as $answer)$data[]=array('name'=>esc_html($answer['label']),'value'=>esc_html((string)$answer['value']));
            $add($row->id,$data);
        }
    }
    $done=count($rows)<50;
    if(!$erase)return array('data'=>$export,'done'=>$done);
    if($done)delete_transient($cursor);else set_transient($cursor,$after,HOUR_IN_SECONDS);
    return array('items_removed'=>$removed,'items_retained'=>$retained,'messages'=>array(),'done'=>$done);
}
(static function () {
foreach(array('exporters'=>false,'erasers'=>true) as $kind=>$erase){
    add_filter('wp_privacy_personal_data_'.$kind,static function($providers)use($erase){
        $providers['marsa-core']=array(($erase?'eraser':'exporter').'_friendly_name'=>__('Marsa Forms','marsa-core'),'callback'=>static function($email,$page=1)use($erase){
            return marsa_core_privacy_run($email,$page,$erase);
        });
        return $providers;
    });
}
})();

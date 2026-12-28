<?php
/** Brand settings, frontend checks and conditional Elementor locations. */
namespace Marsa\Desk;
defined('ABSPATH') || exit;
function views(){
    return ['front'=>tr(__('Homepage','marsa-core'),'الرئيسية'),'posts'=>tr(__('Blog','marsa-core'),'المدونة'),'post'=>tr(__('Post','marsa-core'),'مقال'),'page'=>tr(__('Pages','marsa-core'),'الصفحات'),'product'=>tr(__('Single product','marsa-core'),'صفحة المنتج'),'product_cat'=>tr(__('Product category','marsa-core'),'تصنيف المنتجات'),'shop'=>tr(__('Store','marsa-core'),'المتجر'),'cart'=>tr(__('Cart','marsa-core'),'السلة'),'checkout'=>tr(__('Checkout','marsa-core'),'الدفع'),'account'=>tr(__('Account','marsa-core'),'الحساب'),'author'=>tr(__('Author','marsa-core'),'الكاتب'),'search'=>tr(__('Search','marsa-core'),'البحث'),'404'=>tr(__('Error 404','marsa-core'),'صفحة الخطأ'),'archive'=>tr(__('Other archives','marsa-core'),'باقي الأرشيفات')]+array_map(static function($post){return $post->labels->singular_name;},get_post_types(['public'=>true,'_builtin'=>false],'objects'));
}
function context(){
    if(is_front_page())return 'front';
    if(is_home())return 'posts';
    if(is_404())return '404';
    if(is_search())return 'search';
    if(is_author())return 'author';
    if(function_exists('is_shop')){
        if(is_product_category())return 'product_cat';
        if(is_shop())return 'shop';
        if(is_checkout())return 'checkout';
        if(is_cart())return 'cart';
        if(is_account_page())return 'account';
    }
    return is_singular()?get_post_type(get_queried_object_id()):'archive';
}
add_filter('body_class',static function($classes){
    $s=settings();
    if($s['active'] && 'quiet'===$s['motion'])$classes[]='marsa-quiet';
    return $classes;
});
function allowed($id){
    return $id&&get_post_type($id)==='elementor_library'&&get_post_status($id)==='publish'&&!get_post_field('post_password',$id);
}
require_once __DIR__.'/placements.php';
function template_id($slot){
    $rules=get_option('marsa_desk_rules',[]);
    if(!empty($rules['_priority'])){
        $matched=priority_template($rules['_priority'],$slot);
        if($matched)return $matched;
    }
    $row=$rules[context()]??[];
    $device=$row['device']??'all';
    if(('mobile'===$device&&!wp_is_mobile())||('desktop'===$device&&wp_is_mobile()))return 0;
    $audience=$row['audience']??'all';
    if(($audience==='guest'&&is_user_logged_in())||($audience==='member'&&!is_user_logged_in()))return 0;
    if(!empty($row['ids'])&&!in_array((int)get_queried_object_id(),$row['ids'],true))return 0;
    if(!empty($row['except'])&&in_array((int)get_queried_object_id(),$row['except'],true))return 0;
    if(!empty($row['terms'])){
        $matches=is_category()||is_tax()||is_tag()?in_array((int)get_queried_object_id(),$row['terms'],true):
            (is_singular()&&has_term($row['terms'],is_singular('product')?'product_cat':'category',get_queried_object_id()));
        if(!$matches)return 0;
    }
    $id=absint($row[$slot]??0);
    return allowed($id)?$id:0;
}
add_filter('marsa_location_candidates',static function($ids,$slot){
    $id=template_id($slot);
    if($id&&!(is_page()&&get_post_meta(get_queried_object_id(),'_riwaqo_'.$slot,true)))array_unshift($ids,$id);
    return $ids;
},10,2);
function close_layout(){
    if(get_template()!=='marsa')return;
    if(isset($GLOBALS['marsa_desk_tail'])){
        $tail=$GLOBALS['marsa_desk_tail'];
        unset($GLOBALS['marsa_desk_tail']);
        echo $tail; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Published Elementor template.
    }
    output('after');
}
add_action('marsa_after_layout',__NAMESPACE__.'\\close_layout');
add_action('woocommerce_after_main_content',__NAMESPACE__.'\\close_layout',9);
function output($slot){
    static $busy=false;
    if($busy||!did_action('elementor/loaded')||is_admin()||is_feed()||is_embed()||( null !== marsa_core_view_arg( 'elementor-preview', null ) ))return false;
    $id=template_id($slot);
    if(!$id||is_singular('elementor_library')||(is_singular()&&post_password_required()))return false;
    $busy=true;
    try{
        $html=\Elementor\Plugin::$instance->frontend->get_builder_content_for_display($id,true);
        if(!trim((string)$html))return false;
        $marker='<div data-marsa-native-area="1"></div>';
        if($slot==='intro'&&substr_count($html,$marker)===1&&!isset($GLOBALS['marsa_desk_tail'])){
            [$html,$GLOBALS['marsa_desk_tail']]=explode($marker,$html,2);
        }
        if($slot!=='intro')$html=str_replace($marker,'',$html);
        echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor published template.
        return true;
    }finally{$busy=false;}
}
add_filter('marsa_render_location',static function($done,$slot){
    if($done||get_template()!=='marsa')return $done;
    if(in_array($slot,['archive','error','single'],true)){
        $used=output('intro');
        if($used&&!isset($GLOBALS['marsa_desk_tail'])&&$slot==='error'&&!empty(get_option('marsa_desk_rules',[])['404']['mode']))return true;
    }
    return false;
},10,2);
add_action('marsa_before_full_content',static function(){
    output('intro');
});
add_action('woocommerce_before_main_content',static function(){
    if(get_template()==='marsa'&&(is_shop()||is_product()||is_product_category()))output('intro');
},11);
function defaults(){
    return ['fast_start'=>false,'page_fx'=>false,'lean'=>false,'eco'=>false,'scale'=>54,'small'=>32,'cta'=>13,'shadow'=>'none','sync'=>false,'fluid'=>false,'arfont'=>'inherit','enfont'=>'inherit','agency'=>'','active'=>0,'ink'=>'#103d36','accent'=>'#c4ed9a','paper'=>'#f7f9f4','radius'=>14,'base'=>16,'fonts'=>'inherit','motion'=>'normal','gap'=>18];
}
function settings(){return (array)get_option('marsa_desk_style',[])+defaults();}
function fonts(){return ['inherit'=>tr(__('Theme default','marsa-core'),'خط القالب'),'alex'=>'Alexandria','classic'=>tr(__('Editorial · system serif','marsa-core'),'تحريري · خط الجهاز'),'local'=>tr(__('Thmanyah · installed locally only','marsa-core'),'ثمانية · المثبّت على الجهاز فقط')];}
function save_style($v){
    $data=defaults();$data['active']=!empty($v['active']);
    foreach(['ink','accent','paper'] as $key)$data[$key]=sanitize_hex_color($v[$key]??'')?:$data[$key];
    foreach(['radius'=>[0,42],'base'=>[14,22],'gap'=>[4,40]] as $key=>$bounds)$data[$key]=min($bounds[1],max($bounds[0],absint($v[$key]??$data[$key])));
    if(isset(fonts()[$v['fonts']??'']))$data['fonts']=$v['fonts'];
    $data['motion']=!empty($v['quiet'])?'quiet':'normal';
    foreach(['scale'=>[35,90],'small'=>[22,44],'cta'=>[6,24]] as $k=>$range)
        $data[$k]=min($range[1],max($range[0],absint($v[$k]??$data[$k])));
    $data['small']=min($data['small'],$data['scale']);
    $data['fast_start']=!empty($v['fast_start']);$data['page_fx']=!empty($v['page_fx'])&&empty($v['quiet']);$data['lean']=!empty($v['lean']);$data['eco']=!empty($v['eco']);$data['sync']=!empty($v['sync']);$data['fluid']=!empty($v['fluid']);
    $data['agency']=mb_substr(sanitize_text_field($v['agency']??''),0,40);
    if(in_array($v['shadow']??'',['none','soft','bold'],true))$data['shadow']=$v['shadow'];
    foreach(['arfont','enfont'] as $k)if(isset(fonts()[$v[$k]??'']))$data[$k]=$v[$k];
    return $data;
}
(static function () {
foreach(['ink','accent','paper','base_size'] as $key){
    add_filter('theme_mod_marsa_'.$key,static function($current)use($key){
        $s=settings();
        if(!$s['active']||is_admin()||is_customize_preview()||!did_action('wp'))return $current;
        return $s['base_size'===$key?'base':$key];
    },30);
}
})();
add_action('wp_enqueue_scripts',static function(){
    $s=settings();
    if(!$s['active']||is_customize_preview())return;
    $ink=$s['ink'];$paper=$s['paper'];$accent=$s['accent'];
    $radius=(int)$s['radius'];$gap=(int)$s['gap'];$size=(int)$s['base'];
    $css="body{--md-ink:$ink;--md-paper:$paper;--md-accent:$accent;--md-radius:{$radius}px;--md-gap:{$gap}px;--rq-ink:$ink;--rq-paper:$paper;--rq-accent:$accent;--rq-base:{$size}px}
    body :is(.rqel-form,.mp-wrap,.woocommerce,.mxa,.rq-header) :is(button.button,.mp-action.art-fill,input:not([type=checkbox],[type=radio]),textarea,select,.button,.mp-action.mp-fill){border-radius:var(--md-radius)}
    body :is(.mpa-section .mp-wrap .mp-action,.mpa-section .mp-wrap img.art-soft){border-radius:var(--md-radius)}
    body .mpa-section.mpa-hero{background-color:$ink!important}
    body .mpa-section.mpa-hero .mp-wrap :is(.mp-title,.mp-copy,.mp-badge){color:".(function_exists('marsa_contrast')?marsa_contrast($ink):'#ffffff')."!important}
    body .mpa-hero .mp-wrap .mp-action{background:$accent!important;color:".(function_exists('marsa_contrast')?marsa_contrast($accent):'#111111')."!important;padding:12px 20px}
    body .mpa-hero .mp-wrap .mp-badge.mp-fill{background:$accent!important;color:".(function_exists('marsa_contrast')?marsa_contrast($accent):'#111111')."!important}
    body .mpa-hero .scene-index .mp-wrap .mp-action.mp-under{background:transparent!important;color:".(function_exists('marsa_contrast')?marsa_contrast($ink):'#ffffff')."!important;padding-inline:0}
    body .rqel-form :is(button[type=submit],input[type=submit]){background:$ink;color:".(function_exists('marsa_contrast')?marsa_contrast($ink):'#fff')."}";
    if('inherit'!==$s['fonts']){
        $head=['local'=>'"thmanyah serif display",Georgia,serif','classic'=>'Georgia,serif','alex'=>'Alexandria,sans-serif'][$s['fonts']];
        $text='local'===$s['fonts']?'"thmanyah serif text",Alexandria,serif':'Alexandria,sans-serif';
        $css.="body,body :is(.mp-copy,.rqel-form,.mxa,.woocommerce){font-family:$text!important}body :is(h1,h2,h3,h4,h5,h6,.mp-title,.mxa-title){font-family:$head!important}";
    }
    $shadow=['none'=>'none','soft'=>'0 9px 24px #1018270e','bold'=>'0 16px 42px #10182720'][$s['shadow']];
    $py=(int)$s['cta'];
    $css.="body{--marsa-button-y:{$py}px;--marsa-card-shadow:$shadow}
    body .mp-wrap .mp-action.mp-fill,body .rqel-form button[type=submit]{padding-block:var(--marsa-button-y)}
    body :is(.mx-card,.mpa-card,.marsa-product-feed li.product){box-shadow:var(--marsa-card-shadow);border-radius:var(--md-radius)}";
    if($s['sync'])$css.="body[class] .elementor{--e-global-color-primary:$ink;--e-global-color-accent:$accent;--e-global-color-secondary:$ink}";
    if($s['fluid']){
        $min=(int)$s['small'];$max=(int)$s['scale'];
        $rate=round(($max-$min)/9,4);$offset=round($min-3.6*$rate,3);
        $css.="body{--marsa-display:clamp({$min}px,calc({$offset}px + {$rate}vw),{$max}px)}
        body :is(.entry-title,.mp-wrap h1.mp-title){font-size:var(--marsa-display)!important;line-height:1.28}
        body :is(.mp-wrap h2.mp-title,.mxa-title){font-size:clamp(22px,calc(var(--marsa-display) * .7),54px)!important;line-height:1.36}";
    }
    $faces=['alex'=>'Alexandria,sans-serif','classic'=>'Georgia,Alexandria,serif','local'=>'"thmanyah serif display",Alexandria,serif'];
    foreach(['ar','en'] as $lang)if(isset($faces[$s[$lang.'font']])){
        $face=$faces[$s[$lang.'font']];
        $css.="html:lang($lang) body :is(.rq-header,.entry-title,.mxa,.rqel-form),body .mpa-$lang .mp-wrap .mp-part{font-family:$face!important}";
    }
    if($s['eco']){
        wp_enqueue_script('marsa-adaptive',MARSA_CORE_URL.'assets/adaptive.js',[],'1.0.0',false);
        $css.='html.marsa-lite body :is(.mxa,.mpa-section,.mpa-section *,.mp-wrap,.mp-wrap *,[data-marsa-motion]){animation:none!important;transition:none!important;backdrop-filter:none!important;box-shadow:none!important}';
    }
    if('quiet'===$s['motion'])$css.='body :is(.mxa,.mpa-section,[data-marsa-motion]),body :is(.mxa,.mpa-section,[data-marsa-motion]) *{transition:none!important;animation:none!important}';
    wp_register_style('marsa-desk-tokens',false,[],'1.0.0');wp_enqueue_style('marsa-desk-tokens');wp_add_inline_style('marsa-desk-tokens',$css);
},100);
add_action('admin_menu',static function(){
    $hook=add_submenu_page('edit.php?post_type=rqel_form','Marsa Desk','Marsa Desk','manage_options','marsa-desk',__NAMESPACE__.'\\page',0);
    add_action('load-'.$hook,static function(){
        wp_enqueue_style('marsa-desk',MARSA_CORE_URL.'assets/desk.css',[],'1.0.0-setup1');
        wp_enqueue_script('marsa-desk',MARSA_CORE_URL.'assets/desk.js',[],'1.0.0-setup1',true);
    });
});
add_action('admin_post_marsa_desk_save',static function(){
    if(!current_user_can('manage_options'))wp_die('403');
    check_admin_referer('marsa_desk_save');
    $tab=sanitize_key($_POST['tab']??'');$prev=['style'=>settings(),'rules'=>get_option('marsa_desk_rules',[])];
    if($tab==='rules'&&!empty($_POST['complete'])){
        $rules=[];
        foreach(views() as $view=>$name)foreach(['header','intro','footer','after','summary'] as $slot){
            $id=absint($_POST['rule'][$view][$slot]??0);
            if(allowed($id))$rules[$view][$slot]=$id;
        }
        foreach($rules as $key=>$unused){
            $scope=map_deep( (array) wp_unslash($_POST['scope'][$key]??[]), 'sanitize_text_field' );
            if(!empty($scope['mode'])&&$key==='404')$rules[$key]['mode']=true;
            if(in_array($scope['device']??'', ['mobile','desktop'],true))$rules[$key]['device']=$scope['device'];
            if(in_array($scope['audience']??'',['member','guest'],true))$rules[$key]['audience']=$scope['audience'];
            foreach(['ids','except','terms'] as $k){
                $list=array_values(array_unique(array_filter(array_map('absint',preg_split('/[,،\s]+/u',substr((string)($scope[$k]??''),0,450))))));
                if($list)$rules[$key][$k]=$list;
            }
        }
        $rules['_priority']=priorities_clean(map_deep( (array) wp_unslash($_POST['marsa_place']??[]), 'sanitize_text_field' ));
        update_option('marsa_desk_rules',$rules,false);
    }elseif($tab==='style'){
        $style=[];
        foreach(array_keys(defaults()+['quiet'=>'']) as $key)if(isset($_POST[$key]))$style[$key]=sanitize_text_field(wp_unslash($_POST[$key]));
        update_option('marsa_desk_style',save_style($style),false);
    }elseif($tab==='restore'&&isset($_POST['revision'])){
        $history=get_option('marsa_desk_history',[]);
        $wanted=sanitize_key(wp_unslash($_POST['revision']));
        if(!isset($history[$wanted]))wp_die(esc_html(tr(__('Revision expired. Refresh and retry.','marsa-core'),'انتهت صلاحية النسخة. أعد تحميل الصفحة.')));
        $saved=$history[$wanted];
        foreach(['style','rules'] as $key)update_option('marsa_desk_'.$key,$saved[$key],false);
    }elseif($tab==='restore'&&($saved=get_option('marsa_desk_previous'))){
        foreach(['style','rules'] as $key)update_option('marsa_desk_'.$key,$saved[$key],false);
    }else wp_die('Invalid request');
    $history=get_option('marsa_desk_history',[]);
    $id=wp_generate_uuid4();
    $history=[$id=>$prev+['at'=>time(),'user'=>get_current_user_id(),'section'=>$tab]]+$history;
    update_option('marsa_desk_history',array_slice($history,0,12,true),false);
    update_option('marsa_desk_previous',$prev,false);
    wp_safe_redirect(admin_url('edit.php?post_type=rqel_form&page=marsa-desk&saved=1#'.$tab));exit;
});
function start($tab){
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="marsa_desk_save"><input type="hidden" name="tab" value="'.esc_attr($tab).'">';
    wp_nonce_field('marsa_desk_save');
}
function endform($text){
    echo '<input type="hidden" name="complete" value="1"><button class="md-primary">'.esc_html($text).'</button></form>';
}
function page(){
    if(!current_user_can('manage_options'))return;
    $s=settings();$rtl=is_rtl();
    $tabs=['home'=>['dashboard',__('Overview','marsa-core'),'نظرة عامة'],'style'=>['art',__('Brand kit','marsa-core'),'هوية الموقع'],'rules'=>['layout',__('Templates','marsa-core'),'قوالب العرض'],'inspect'=>['visibility',__('Inspect a page','marsa-core'),'فحص الصفحات'],'restore'=>['backup',__('History','marsa-core'),'استعادة الإعدادات']];
    $links=[
        ['tools.php?page=marsa-starter-sites','images-alt2',__('Starter sites','marsa-core'),'المواقع الجاهزة','26'],
        ['tools.php?page=marsa-section-library','screenoptions',__('Section library','marsa-core'),'مكتبة الأقسام',''],
        ['edit.php?post_type=rqel_form&page=marsa-studio','admin-settings',__('Elements & modules','marsa-core'),'العناصر والوحدات',count(marsa_core_dashboard_choices()['widgets'])],
        ['customize.php?autofocus[section]=marsa_native_header','align-wide',__('Header','marsa-core'),'تصميم الهيدر',''],
        ['customize.php?autofocus[section]=marsa_native_footer','align-full-width',__('Footer','marsa-core'),'تصميم الفوتر',''],
        ['edit.php?post_type=page','admin-page',__('Pages','marsa-core'),'صفحات الموقع',wp_count_posts('page')->publish],
        ['edit.php?post_type=rqel_form','feedback',__('Forms & integrations','marsa-core'),'النماذج والربط',wp_count_posts('rqel_form')->publish],
        ['edit.php?post_type=rqel_form&page=rqel-inbox','email',__('Inbox','marsa-core'),'الطلبات',''],
        ['edit.php?post_type=product','cart',__('Products','marsa-core'),'المنتجات',class_exists('WooCommerce')?wp_count_posts('product')->publish:0],
        ['themes.php?page=marsa-handoff','yes-alt',__('Client handoff','marsa-core'),'تسليم الموقع',''],
        ['site-health.php','heart',__('Site health','marsa-core'),'صحة الموقع',''],
        ['edit.php?post_type=rqel_form&page=marsa-data','privacy',__('Data & privacy','marsa-core'),'البيانات والخصوصية','']
    ];
    $docs=did_action('elementor/loaded')?get_posts(['post_type'=>'elementor_library','numberposts'=>-1,'post_status'=>'publish','has_password'=>false,'orderby'=>'title','order'=>'ASC']):[];
    ?>
    <div id="mdesk" class="wrap" dir="<?php echo $rtl?'rtl':'ltr'; ?>">
      <header><h1 dir="auto"><?php echo esc_html($s['agency']?:'marsa'); ?><span>✳</span> <small>DESK</small></h1>
      <button type="button" data-client aria-pressed="false"><?php label(__('Simple view','marsa-core'),'عرض مبسّط'); ?></button>
      <button type="button" data-night aria-label="<?php label(__('Dark mode','marsa-core'),'الوضع الداكن'); ?>" aria-pressed="false"><i class="dashicons dashicons-lightbulb"></i></button>
      <a target="_blank" rel="noopener" href="<?php echo esc_url(home_url('/')); ?>"><?php label(__('View site','marsa-core'),'فتح الموقع'); ?> ↗</a></header>
      <nav><?php foreach($tabs as $id=>$tab)echo '<a href="#'.esc_attr($id).'"><i class="dashicons dashicons-'.esc_attr($tab[0]).'"></i> '.esc_html(tr($tab[1],$tab[2])).'</a>'; ?></nav>
      <?php if(( null !== marsa_core_view_arg( 'saved', null ) ))echo '<p role="status">✓ '.esc_html(tr(__('Settings saved','marsa-core'),'تم حفظ الإعدادات')).'</p>'; ?>
      <section id="home">
        <div class="md-hero"><div><small>MARSA / 1.0.0</small><h2><?php echo esc_html(get_bloginfo('name')); ?></h2>
        <p><?php label(__('Start with a layout or refine your site identity.','marsa-core'),'ابدأ بتصميم جاهز أو اضبط هوية موقعك.'); ?></p>
        <a href="#style" class="md-primary"><?php label(__('Edit brand','marsa-core'),'تعديل الهوية'); ?> ↗</a>
        <a href="<?php echo esc_url(admin_url('edit.php?post_type=rqel_form&page=marsa-start')); ?>" class="md-primary"><?php label(__('Create your first form','marsa-core'),'أنشئ أول نموذج'); ?> ↗</a></div><div class="md-shape" aria-hidden="true"></div></div>
        <?php
        $has_sites = defined( 'Marsa\StarterSites\DIRECTORY' );
        $has_builder = did_action( 'elementor/loaded' );
        $has_shop = class_exists( 'WooCommerce' );
        $tasks = [
            [tr(__('Service website','marsa-core'),'موقع خدمي'), tr(__('Choose a starting point, then adapt your brand and contact form.','marsa-core'),'اختر نقطة البداية، ثم خصّص الهوية ونموذج التواصل.'), [
                [$has_sites ? tr(__('Browse starter sites','marsa-core'),'تصفّح المواقع الجاهزة') : tr(__('Create a page','marsa-core'),'إنشاء صفحة'), $has_sites ? 'tools.php?page=marsa-starter-sites' : 'post-new.php?post_type=page'],
                [tr(__('Set colors and type','marsa-core'),'ضبط الألوان والخطوط'), '#style'],
                [tr(__('Build a contact form','marsa-core'),'إنشاء نموذج تواصل'),'edit.php?post_type=rqel_form&page=marsa-start'],
                [tr(__('Review your homepage','marsa-core'),'مراجعة الصفحة الرئيسية'),'options-reading.php'],
            ]],
            [tr(__('Online store','marsa-core'),'متجر إلكتروني'), $has_shop ? tr(__('Prepare a product, review checkout and run a test order.','marsa-core'),'جهّز منتجًا وراجع إعدادات الدفع، ثم نفّذ طلبًا تجريبيًا.') : tr(__('Activate WooCommerce to enable store setup.','marsa-core'),'فعّل WooCommerce ليظهر إعداد المتجر.'), $has_shop ? [
                [tr(__('Add a product','marsa-core'),'إضافة منتج'),'post-new.php?post_type=product'],
                [tr(__('Configure shipping','marsa-core'),'ضبط الشحن'),'admin.php?page=wc-settings&tab=shipping'],
                [tr(__('Review payment methods','marsa-core'),'مراجعة وسائل الدفع'),'admin.php?page=wc-settings&tab=checkout'],
                [tr(__('Verify a test order','marsa-core'),'مراجعة طلب تجريبي'),class_exists('Automattic\WooCommerce\Utilities\OrderUtil') && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ? 'admin.php?page=wc-orders' : 'edit.php?post_type=shop_order'],
            ] : [[tr(__('Manage plugins','marsa-core'),'إدارة الإضافات'),'plugins.php']]],
        ];
        ?>
        <details class="md-launch">
            <summary><?php label(__('Guided setup','marsa-core'),'دليل الإعداد السريع'); ?></summary>
            <div class="md-launch-inner">
                <p><?php label(__('Choose your goal. Each step opens its own settings. Nothing is imported or published automatically.','marsa-core'),'اختر نوع موقعك. كل خطوة تفتح إعداداتها من غير استيراد أو نشر تلقائي.'); ?></p>
                <ul class="md-dependencies">
                <?php foreach (['Elementor'=>$has_builder,'WooCommerce'=>$has_shop,'Marsa Starter Sites'=>$has_sites] as $title=>$enabled) : ?>
                    <li><?php echo esc_html( $title ); ?> · <?php echo esc_html( $enabled ? tr(__('Active','marsa-core'),'مفعّل') : tr(__('Inactive','marsa-core'),'غير مفعّل') ); ?></li>
                <?php endforeach; ?>
                </ul>
                <div class="md-goals">
                <?php foreach ( $tasks as $task ) : ?>
                    <div><h3><?php echo esc_html($task[0]); ?></h3><p><?php echo esc_html($task[1]); ?></p>
                    <ol><?php foreach($task[2] as $step) : ?>
                        <li><a href="<?php echo esc_url( '#' === $step[1][0] ? $step[1] : admin_url( $step[1] ) ); ?>"><?php echo esc_html($step[0]); ?></a></li>
                    <?php endforeach; ?></ol></div>
                <?php endforeach; ?>
                </div>
            </div>
        </details>
        <div class="md-find"><input type="search" placeholder="<?php label(__('Search tools','marsa-core'),'ابحث عن أداة'); ?>"><button type="button" data-saved aria-pressed="false">★ <?php label(__('Saved','marsa-core'),'المفضلة'); ?></button></div>
        <div class="md-grid">
        <?php foreach($links as $i=>$link){
            if(($i<2&&!defined('Marsa\\StarterSites\\DIRECTORY'))||(in_array($i,[3,4,9],true)&&get_template()!=='marsa')||($i===8&&!class_exists('WooCommerce')))continue;
            $name=tr($link[2],$link[3]);
            echo '<article data-name="'.esc_attr($link[2].' '.$link[3]).'" data-id="'.absint($i).'"><a href="'.esc_url(admin_url($link[0])).'"><i class="dashicons dashicons-'.esc_attr($link[1]).'"></i><b>'.esc_html($name).'</b><small>'.esc_html($link[4]).'</small></a><button type="button" aria-label="'.esc_attr($name).'" aria-pressed="false">★</button></article>';
        } ?>
        </div><p id="md-empty" hidden><?php label(__('No matching tools','marsa-core'),'لا توجد أدوات مطابقة'); ?></p>
      </section>
      <section id="style"><h2><?php label(__('One brand, across your site','marsa-core'),'هوية واحدة لموقعك'); ?></h2>
      <p><?php label(__('Optional override for theme colors, Marsa heroes, controls and forms. Turn off to recover individual styling. Local fonts are never downloaded.','marsa-core'),'تخصيص اختياري لألوان القالب وافتتاحيات مرسى وعناصر التحكم والنماذج. أوقفه للعودة للتنسيقات الأصلية. الخط المحلي يحتاج تثبيتًا على جهاز الزائر.'); ?></p>
      <?php start('style'); ?>
      <div class="md-duo"><div>
      <label><input name="active" type="checkbox" <?php checked($s['active']); ?>> <?php label(__('Use these overrides','marsa-core'),'تطبيق الهوية الموحّدة'); ?></label>
      <div class="md-palettes"><?php foreach(['103d36-c4ed9a-f7f9f4','25183e-e5c8ff-f9f6ff','502319-ffc58a-fff6e8','112e54-a6ddff-edf7fa','242424-efdfaf-f9f8f4'] as $palette){
          echo '<button type="button" data-colors="'.esc_attr($palette).'" aria-label="'.esc_attr($palette).'">';
          foreach(explode('-',$palette) as $hex)echo '<i style="background:#'.esc_attr($hex).'"></i>';
          echo '</button>';
      }?></div>
      <?php foreach(['ink'=>tr(__('Primary','marsa-core'),'اللون الأساسي'),'accent'=>tr(__('Accent','marsa-core'),'اللون المساعد'),'paper'=>tr(__('Background','marsa-core'),'الخلفية')] as $key=>$name)echo '<label>'.esc_html($name).' <input type="color" name="'.esc_attr($key).'" value="'.esc_attr($s[$key]).'"></label>'; ?>
      <label><?php label(__('Fonts','marsa-core'),'الخطوط'); ?><select name="fonts"><?php foreach(fonts() as $key=>$name)echo '<option value="'.esc_attr($key).'" '.selected($s['fonts'],$key,false).'>'.esc_html($name).'</option>'; ?></select></label>
      <?php foreach(['radius'=>[0,42,tr(__('Corners','marsa-core'),'الحواف')],'gap'=>[4,40,tr(__('Card spacing','marsa-core'),'تباعد البطاقات')],'base'=>[14,22,tr(__('Base size','marsa-core'),'حجم النص')]] as $key=>$spec)echo '<label>'.esc_html($spec[2]).'<input type="range" name="'.esc_attr($key).'" min="'.absint($spec[0]).'" max="'.absint($spec[1]).'" value="'.absint($s[$key]).'"><output></output></label>'; ?>
      <label><input type="checkbox" name="quiet" <?php checked($s['motion'],'quiet'); ?>> <?php label(__('Limit Marsa animations','marsa-core'),'تقليل حركات مرسى'); ?></label>
      </div><div id="md-sample"><small>01 &nbsp; / &nbsp; <?php echo esc_html($s["agency"]?:"MARSA"); ?></small><b><?php label(__('A place for your next idea','marsa-core'),'مساحة لفكرتك القادمة'); ?></b><span><?php label(__('Shape your site, one detail at a time.','marsa-core'),'اختر الألوان والخطوط وشاهد النتيجة هنا.'); ?></span><strong><?php label(__('Discover more','marsa-core'),'اكتشف المزيد'); ?> ↗</strong></div></div>
      <details><summary><?php label(__('Type scale, language and components','marsa-core'),'الأحجام واللغات والمكونات'); ?></summary><div class="md-grid">
      <?php foreach(['arfont'=>tr(__('Arabic','marsa-core'),'العربية'),'enfont'=>tr(__('English','marsa-core'),'الإنجليزية'),'shadow'=>tr(__('Card shadow','marsa-core'),'ظل البطاقات')] as $k=>$title){
          echo '<label>'.esc_html($title).'<select name="'.esc_attr($k).'">';
          foreach(('shadow'===$k?['none'=>tr(__('Off','marsa-core'),'بدون'),'soft'=>tr(__('Soft','marsa-core'),'خفيف'),'bold'=>tr(__('Deep','marsa-core'),'عميق')]:fonts()) as $v=>$txt)echo '<option value="'.esc_attr($v).'" '.selected($s[$k],$v,false).'>'.esc_html($txt).'</option>';
          echo '</select></label>';
      }
      foreach(['scale'=>[35,90,tr(__('Desktop heading','marsa-core'),'عنوان الكمبيوتر')],'small'=>[22,44,tr(__('Phone heading','marsa-core'),'عنوان الهاتف')],'cta'=>[6,24,tr(__('Button padding','marsa-core'),'حشو الأزرار')]] as $k=>$spec)
        echo '<label>'.esc_html($spec[2]).'<input type="range" min="'.esc_attr( $spec[0] ).'" max="'.esc_attr( $spec[1] ).'" name="'.esc_attr($k).'" value="'.absint($s[$k]).'"><output></output></label>';
      foreach(['fast_start'=>tr(__('Fast start for guests on compatible demo pages. Move jQuery to the footer when possible, skip remote Elementor fonts, and trim shop CSS on content pages. Test your header, cart and custom scripts.','marsa-core'),'تسريع أول عرض للزوار في صفحات الديمو المتوافقة. ينقل jQuery للفوتر عند الإمكان ويوقف خطوط Elementor الخارجية ويخفف أنماط المتجر في الصفحات الخدمية. اختبر الهيدر والسلة والسكربتات المخصصة.'),'page_fx'=>tr(__('Page transitions in compatible browsers','marsa-core'),'انتقالات الصفحات في المتصفحات الداعمة'),'lean'=>tr(__('Skip the block library stylesheet on block-free starter pages (check header and footer)','marsa-core'),'تجاوز ملف أنماط الكتل في صفحات الديمو الخالية من الكتل (راجع الهيدر والفوتر)'),'eco'=>tr(__('Light mode on slower devices','marsa-core'),'تقليل الحركة على الأجهزة الأضعف'),'fluid'=>tr(__('Fluid headings','marsa-core'),'عناوين مرنة'),'sync'=>tr(__('Override Elementor primary and accent variables','marsa-core'),'تطبيق الألوان على متغيرات Elementor')] as $k=>$txt)
        echo '<label><input type="checkbox" name="'.esc_attr($k).'" '.checked($s[$k],true,false).'>'.esc_html($txt).'</label>'; ?>
      <label><?php label(__('Agency label in Desk','marsa-core'),'اسم الوكالة في اللوحة'); ?><input name="agency" maxlength="40" value="<?php echo esc_attr($s['agency']); ?>"></label>
      </div></details>
      <p><button type="button" class="button" id="ms-export">↓ <?php label(__('Save preset','marsa-core'),'تصدير الهوية'); ?></button>
      <button type="button" class="button" id="ms-upload">↑ <?php label(__('Open preset','marsa-core'),'معاينة ملف هوية'); ?></button>
      <input id="ms-file" hidden type="file" accept=".json"><span role="status" id="ms-feedback"></span></p>
      <?php endform(tr(__('Save brand','marsa-core') ,'حفظ الهوية')); ?></section>
      <section id="rules"><h2><?php label(__('Display conditions','marsa-core'),'شروط عرض القوالب'); ?></h2>
        <p><?php label(__('Choose published Elementor templates. Insert the Native page area widget once in an intro template to wrap the page, or leave it out to prepend the template. Page overrides and Pro locations take priority.','marsa-core'),'اختر قوالب Elementor المنشورة. ضع عنصر «مساحة المحتوى الأصلي» مرة واحدة في قالب المقدمة لتصميم ما قبل المحتوى وما بعده. بدونه تظهر المقدمة أعلى الصفحة. إعداد الصفحة الخاص وقوالب Pro لها الأولوية.'); ?></p>
        <?php if(!$docs){label(__('Publish a saved Elementor template first.','marsa-core'),'انشر قالبًا محفوظًا في Elementor أولًا.');}else{
            start('rules');$rules=get_option('marsa_desk_rules',[]);priorities_ui($docs,$rules['_priority']??[]);
            foreach(views() as $key=>$name){
                echo '<details><summary>'.esc_html($name).(!empty($rules[$key])?' ●':'').'</summary><div class="md-grid">';
                foreach(['header'=>tr(__('Header','marsa-core'),'الهيدر'),'intro'=>tr(__('Intro','marsa-core'),'المقدمة'),'footer'=>tr(__('Footer','marsa-core'),'الفوتر'),'after'=>tr(__('After content','marsa-core'),'بعد المحتوى'),'summary'=>tr(__('Product summary','marsa-core'),'ملخص المنتج')] as $slot=>$title){
                    if('summary'===$slot&&$key!=='product')continue;
                    echo '<label>'.esc_html($title).'<select name="rule['.esc_attr($key).']['.esc_attr($slot).']"><option value="0">'.esc_html(tr(__('Default','marsa-core'),'تلقائي')).'</option>';
                    foreach($docs as $doc)echo '<option value="'.absint($doc->ID).'" '.selected($rules[$key][$slot]??0,$doc->ID,false).'>'.esc_html($doc->post_title).'</option>';
                    echo '</select></label>';
                }
                if($key==='404')echo '<label><input type="checkbox" name="scope[404][mode]" '.checked(!empty($rules[$key]['mode']),true,false).'>'.esc_html(tr(__('Replace 404 body','marsa-core'),'استبدال محتوى 404')).'</label>';
                echo '<label>'.esc_html(tr(__('Server device · vary page cache','marsa-core'),'الجهاز · افصل الكاش حسب الجهاز')).'<select name="scope['.esc_attr($key).'][device]">';
                foreach(['all'=>tr(__('All devices','marsa-core'),'كل الأجهزة'),'mobile'=>tr(__('Mobile and tablet','marsa-core'),'هاتف وتابلت'),'desktop'=>tr(__('Desktop','marsa-core'),'كمبيوتر')] as $v=>$name)
                    echo '<option value="'.esc_attr($v).'" '.selected($rules[$key]['device']??'all',$v,false).'>'.esc_html($name).'</option>';
                echo '</select></label>';
                echo '<label>'.esc_html(tr(__('Audience','marsa-core'),'الجمهور')).'<select name="scope['.esc_attr($key).'][audience]">';
                foreach(['all'=>tr(__('Everyone','marsa-core'),'الجميع'),'guest'=>tr(__('Guests','marsa-core'),'الزوار'),'member'=>tr(__('Logged in','marsa-core'),'المسجلون')] as $val=>$name)
                    echo '<option value="'.esc_attr($val).'" '.selected($rules[$key]['audience']??'all',$val,false).'>'.esc_html($name).'</option>';
                echo '</select></label>';
                foreach(['ids'=>tr(__('Include object IDs','marsa-core'),'معرّفات للتضمين'),'except'=>tr(__('Exclude object IDs','marsa-core'),'معرّفات للاستثناء'),'terms'=>tr(__('Category IDs','marsa-core'),'معرّفات التصنيفات')] as $field=>$name)
                    echo '<label>'.esc_html($name).'<input type="text" dir="ltr" placeholder="12, 50" name="scope['.esc_attr($key).']['.esc_attr($field).']" value="'.esc_attr(implode(', ',$rules[$key][$field]??[])).'"></label>';
                echo '</div></details>';
            }
            endform(tr(__('Save conditions','marsa-core'),'حفظ الشروط'));
        } ?>
      </section>
      <section id="inspect"><h2><?php label(__('Inspect published pages','marsa-core'),'مراجعة الصفحات المنشورة'); ?></h2>
        <p><?php label(__('Public view, no form submission. Check H1, missing media, sample email, empty links and missing image descriptions.','marsa-core'),'يفحص العرض العام دون إرسال نماذج. يراجع العناوين والصور والبريد التجريبي والروابط الفارغة ووصف الصور.'); ?></p>
        <select id="md-url"><?php foreach(get_pages(['post_status'=>'publish']) as $page)if(!$page->post_password)echo '<option data-page="'.absint($page->ID).'" value="'.esc_url(get_permalink($page)).'">'.esc_html($page->post_title).'</option>'; ?></select>
        <button type="button" id="md-scan" class="md-primary"><?php label(__('Inspect','marsa-core'),'افحص الصفحة'); ?></button>
        <div id="md-vitals" aria-live="polite" hidden></div>
        <div id="md-doctor"><h3><?php label(__('Performance Center','marsa-core'),'مركز الأداء'); ?></h3>
        <p><?php label(__('Open the page, choose Design Doctor and review measured transfers, layout shifts and font use. Lightweight mode is under Brand kit.','marsa-core'),'افتح الصفحة واختر فاحص التصميم لمراجعة أحجام الملفات وتغيّر التخطيط والخطوط. وضع الأداء موجود في هوية الموقع.'); ?></p>
        <button type="button" id="md-open-page" class="button"><?php label(__('Open measured preview','marsa-core'),'فتح معاينة القياس'); ?> ↗</button><p><?php label(__('Inspect the rendered site as a signed-in user. Open a page and select Design Doctor in the admin bar.','marsa-core'),'افتح أي صفحة من الواجهة وأنت مسجّل كمدير ثم اختر فاحص التصميم من شريط الإدارة.'); ?></p></div>
        <div id="md-results" role="status"></div>
      </section>
      <section id="restore"><h2><?php label(__('Design history','marsa-core'),'سجل التصميم'); ?></h2>
        <p><?php label(__('Restore the brand and template rules from before a change. The latest 12 changes are kept. Pages and orders stay intact.','marsa-core'),'استعد الهوية وشروط القوالب كما كانتا قبل التعديل. يحتفظ السجل بآخر ١٢ تغييرًا. تظل الصفحات والطلبات كما هي.'); ?></p>
        <?php
        if(get_option('marsa_desk_previous')){start('restore');endform(tr(__('Restore previous settings','marsa-core'),'استعادة الإعدادات السابقة'));}
        $history=get_option('marsa_desk_history',[]);
        if($history){
            $names=['style'=>tr(__('Brand','marsa-core'),'الهوية'),'rules'=>tr(__('Conditions','marsa-core'),'الشروط'),'restore'=>tr(__('Restore','marsa-core'),'استعادة')];
            foreach($history as $uuid=>$rev){
                $author=get_userdata($rev['user']);
                echo '<details class="md-revision"><summary>'.esc_html(wp_date('Y-m-d H:i:s',$rev['at']).' · '.($author?$author->display_name:tr(__('Former user','marsa-core'),'مستخدم سابق')).' · '.$names[$rev['section']]).'</summary>';
                foreach(['ink','accent','paper'] as $key){
                    $color=sanitize_hex_color($rev['style'][$key]);
                    echo '<code><span style="color:'.esc_attr($color).'">●</span> '.esc_html($color).'</code> ';
                }
                echo '<p>'.esc_html(tr(__('Text size','marsa-core'),'حجم الخط').' '.(int)$rev['style']['base'].'px · '.tr(__('Radius','marsa-core'),'الزوايا').' '.(int)$rev['style']['radius'].'px · '.tr(__('Rules','marsa-core'),'الشروط').' '.count($rev['rules'])).'</p>';
                start('restore');
                echo '<input type="hidden" name="revision" value="'.esc_attr($uuid).'">';
                endform(tr(__('Restore this version','marsa-core'),'استعادة هذه النسخة'));
                echo '</details>';
            }
        }else label(__('Saved changes will appear here.','marsa-core'),'ستظهر التعديلات المحفوظة هنا.');
        ?>
      </section>
    </div>
    <?php
}

add_action('admin_bar_menu',static function($bar){
    if(is_admin()||!current_user_can('manage_options')||!is_admin_bar_showing())return;
    $bar->add_node(['id'=>'marsa-doctor','title'=>esc_html(tr(__('Design Doctor','marsa-core'),'فاحص التصميم')),'href'=>'#marsa-doctor']);
},95);
add_action('wp_enqueue_scripts',static function(){
    if(!current_user_can('manage_options')||!is_admin_bar_showing()||is_customize_preview()||( null !== marsa_core_view_arg( 'elementor-preview', null ) ))return;
    wp_enqueue_script('marsa-doctor',MARSA_CORE_URL.'assets/doctor.js',[],'1.0.0-setup1',true);
});

/** Replace only core summary fragments represented in the chosen template.
 * The native cart form, inventory and extension callbacks remain in place.
 */
add_action('woocommerce_single_product_summary',static function(){
    if(get_template()!=='marsa'||!is_product()||!template_id('summary')||post_password_required())return;
    static $running=false;
    if($running)return;
    $running=true;
    ob_start();
    try{$rendered=output('summary');$html=ob_get_contents();}
    finally{ob_end_clean();$running=false;}
    if(!$rendered)return;
    $parts=['headline'=>['woocommerce_template_single_title',5],'amount'=>['woocommerce_template_single_price',10],
        'stars'=>['woocommerce_template_single_rating',10],'excerpt'=>['woocommerce_template_single_excerpt',20],
        'meta'=>['woocommerce_template_single_meta',40]];
    foreach($parts as $key=>$part){
        $tag='<div data-marsa-product="'.$key.'"></div>';
        if(strpos($html,$tag)===false)continue;
        ob_start();call_user_func($part[0]);$body=ob_get_clean();
        remove_action('woocommerce_single_product_summary',$part[0],$part[1]);
        $at=strpos($html,$tag);
        $html=substr($html,0,$at).$body.str_replace($tag,'',substr($html,$at+strlen($tag)));
        add_action('woocommerce_after_single_product_summary',static function()use($part){
            add_action('woocommerce_single_product_summary',$part[0],$part[1]);
        },1);
    }
    echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Published template rendered by Elementor or WooCommerce. Filtering would break embedded widgets.
},2);

/** Constrained on-page repairs. Never save submitted CSS or arbitrary selectors. */
function remedy_css(){
    return [
        'touch'=>'body main .mp-wrap .mp-action,body main .mxa :is(button,.mx-link),body main .rqel-form button{min-width:44px!important;min-height:44px!important;display:inline-flex;align-items:center;justify-content:center}',
        'wrap'=>'body main .mpa-section :is(.e-con,.elementor-widget,.mp-wrap,.mx-card){min-width:0!important;max-width:100%!important}body main .mpa-section :is(.mp-title,.mp-copy,.mx-name,.mp-action){overflow-wrap:anywhere!important;white-space:normal!important}',
        'read'=>'body main .mpa-section :is(.mp-copy,.mx-body){line-height:1.85!important;font-size:clamp(15px,1.1vw,19px)!important}'
    ];
}
add_action('wp_enqueue_scripts',static function(){
    if(!is_singular()||is_customize_preview()||( null !== marsa_core_view_arg( 'elementor-preview', null ) ))return;
    $id=get_queried_object_id();
    $used=(array)get_post_meta($id,'_marsa_page_repairs',true);
    $css=implode('',array_intersect_key(remedy_css(),array_flip(array_filter($used,'is_string'))));
    if($css){
        wp_register_style('marsa-page-repairs',false,[],'1.0.0');
        wp_enqueue_style('marsa-page-repairs');wp_add_inline_style('marsa-page-repairs',$css);
    }
    if(wp_script_is('marsa-doctor','enqueued')&&current_user_can('edit_post',$id)){
        wp_localize_script('marsa-doctor','marsaRemedy',[
            'url'=>admin_url('admin-ajax.php'),'id'=>$id,'nonce'=>wp_create_nonce('marsa_repair_'.$id),
            'css'=>remedy_css(),'on'=>array_values(array_intersect(array_keys(remedy_css()),$used))
        ]);
    }
},150);
add_action('wp_ajax_marsa_repair',static function(){
    $id=absint($_POST['id']??0);
    check_ajax_referer('marsa_repair_'.$id,'nonce');
    if(!current_user_can('manage_options')||!current_user_can('edit_post',$id)||!is_post_publicly_viewable($id))wp_send_json_error(null,403);
    $on=array_values(array_intersect(array_keys(remedy_css()),array_filter(map_deep((array)wp_unslash($_POST['on']??[]),'sanitize_key'),'is_string')));
    if(!$on)delete_post_meta($id,'_marsa_page_repairs');
    else update_post_meta($id,'_marsa_page_repairs',$on);
    wp_send_json_success();
});
add_action('admin_menu',static function(){
    $agency=settings()['agency'];
    if(!$agency)return;
    global $menu;
    foreach($menu as $k=>$item)if(($item[2]??'')==='edit.php?post_type=rqel_form')$menu[$k][0]=esc_html($agency);
},100);

// A local attachment flagged by the author, with the same responsive candidates as the image.
add_filter('wp_preload_resources',static function($links){
    if(!is_singular()||is_admin()||post_password_required()||( null !== marsa_core_view_arg( 'elementor-preview', null ) ))return $links;
    $raw=get_post_meta(get_queried_object_id(),'_elementor_data',true);
    if(!is_string($raw)||strpos($raw,'marsa-piece-image')===false||strlen($raw)>2000000)return $links;
    $find=static function($tree)use(&$find){
        foreach((array)$tree as $node){
            if(($node['widgetType']??'')==='marsa-piece-image'&&!empty($node['settings']['priority'])&&!empty($node['settings']['image']['id']))return absint($node['settings']['image']['id']);
            if(!empty($node['elements'])&&($id=$find($node['elements'])))return $id;
        }
        return 0;
    };
    $id=$find(json_decode($raw,true));
    $url=$id?wp_get_attachment_image_url($id,'full'):false;
    if(!$url||wp_parse_url($url,PHP_URL_HOST)!==wp_parse_url(home_url(),PHP_URL_HOST))return $links;
    $asset=['as'=>'image','href'=>$url,'fetchpriority'=>'high'];
    if($src=wp_get_attachment_image_srcset($id,'full')){
        $asset['imagesrcset']=$src;
        $asset['imagesizes']=wp_get_attachment_image_sizes($id,'full');
    }
    $links[]=$asset;
    return $links;
});
add_action('wp_enqueue_scripts',static function(){
    if(!is_page()||!settings()['lean']||( null !== marsa_core_view_arg( 'elementor-preview', null ) )||is_customize_preview())return;
    $id=get_queried_object_id();
    if(!get_post_meta($id,'_marsa_starter_key',true)||get_post_meta($id,'_elementor_edit_mode',true)!=='builder'||!did_action('elementor/loaded')||post_password_required())return;
    // The stored post content can be a Gutenberg fallback. Only allow known Elementor compositions.
    $raw=get_post_meta($id,'_elementor_data',true);
    if(!is_string($raw)||!preg_match_all('/"widgetType"\s*:\s*"([^"]+)"/',$raw,$m))return;
    foreach($m[1] as $type)if(!preg_match('/^marsa-(piece-(image|badge|title|copy|action|faq|brand)|at-(split|spot|directory|rail|perspective|matrix|milestones|showcase|story|stack|ticker|steps|hero)|studio-marquee|products)$/D',$type))return;
    if(function_exists('is_woocommerce')&&(is_woocommerce()||is_checkout()||is_cart()||is_account_page()))return;
    wp_dequeue_style('wp-block-library');
},100);

require_once __DIR__.'/fast-start.php';

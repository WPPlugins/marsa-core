<?php
/** Optional front-end optimizations for native Marsa starter compositions. */
namespace Marsa\Desk;
defined('ABSPATH') || exit;

function starter_assets($document, &$shop, $depth=0){
    if($depth>24||!is_array($document))return false;
    foreach($document as $node){
        if(!is_array($node))return false;
        $settings=$node['settings']??[];
        if(!is_array($settings)||!empty($settings['__dynamic__'])||!empty($settings['background_video_link'])||!empty($settings['background_slideshow_gallery']))return false;
        if(($node['elType']??'')==='widget'){
            $widget=$node['widgetType']??'';
            if(!is_string($widget)||!preg_match('/^marsa-(piece-(image|badge|title|copy|action|faq|brand)|at-(split|spot|directory|rail|perspective|matrix|milestones|showcase|story|stack|ticker|steps|hero)|x-(wayfinder|directory|emblem|jump|trail|utilities)|studio-marquee|products)$/D',$widget))return false;
            // Utilities render native links, SVG icons and a search form. Only a product grid needs shop CSS.
            if($widget==='marsa-products')$shop=true;
        }elseif(($node['elType']??'')!=='container')return false;
        if(!empty($node['elements'])&&!starter_assets($node['elements'],$shop,$depth+1))return false;
    }
    return true;
}

function starter_scope(){
    if(!is_page()||is_admin()||is_user_logged_in()||is_preview()||is_customize_preview()||is_feed()||is_embed()||
       ( null !== marsa_core_view_arg( 'elementor-preview', null ) )||( null !== marsa_core_view_arg( 'preview', null ) )||( null !== marsa_core_view_arg( 'customize_changeset_uuid', null ) )||
       wp_doing_ajax()||get_template()!=='marsa'||!function_exists('marsa_template_id')||!did_action('elementor/loaded')||
       defined('ELEMENTOR_PRO_VERSION')||sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) !== 'GET')return 'excluded';
    if(function_exists('is_woocommerce')&&(is_woocommerce()||is_checkout()||is_cart()||is_account_page()))return 'excluded';
    $page=get_queried_object_id();
    if(!apply_filters('marsa_fast_start_allowed',true,$page))return 'excluded';
    $docs=[$page,marsa_template_id('header'),marsa_template_id('footer')];
    foreach(['intro','heading','after'] as $slot){
        $id=template_id($slot);
        if($id)$docs[]=$id;
    }
    $shop=is_active_sidebar('riwaqo-footer') || (function_exists('wc_get_page_id') && is_page(wc_get_page_id('shop')));
    foreach(array_unique($docs) as $id){
        if(!$id||get_post_status($id)!=='publish'||get_post_field('post_password',$id)!==''||
           !get_post_meta($id,'_marsa_starter_key',true)||get_post_meta($id,'_elementor_edit_mode',true)!=='builder')return 'custom';
        $raw=get_post_meta($id,'_elementor_data',true);
        if(!is_string($raw)||strlen($raw)>2000000||strpos($raw,'"widgetType"')===false)return 'custom';
        // Preserve native commerce styles for embedded content added after import.
        if(preg_match('/\[(?:woocommerce|product|add_to_cart|sale_products|best_selling_products|recent_products|featured_products|top_rated_products)|<!--\s*wp:woocommerce\//i',$raw))$shop=true;
        if(!starter_assets(json_decode($raw,true,100),$shop))return 'custom';
    }
    return $shop?'catalog':'content';
}

function optimize_starter(){
    if(!settings()['fast_start'])return;
    $scope=starter_scope();
    if(!in_array($scope,['content','catalog'],true))return;
    add_action('wp_enqueue_scripts',__NAMESPACE__.'\\register_starter_styles',999);
    add_filter('wp_preload_resources',__NAMESPACE__.'\\starter_font',20);
    add_filter('wp_content_img_tag',__NAMESPACE__.'\\starter_image_priority',99);
    // Use the dependency resolver. A head script requiring jQuery still pulls it into the head.
    $scripts=wp_scripts();
    foreach(['jquery-core','jquery-migrate','jquery','wc-jquery-blockui','wc-js-cookie','wc-add-to-cart','woocommerce'] as $handle){
        if(isset($scripts->registered[$handle]))$scripts->add_data($handle,'group',1);
    }
    // Do not remove WooCommerce scripts, order attribution or any registered dependencies.
    if($scope==='content'&&apply_filters('marsa_fast_start_trim_wc',true,get_queried_object_id())){
        foreach(['woocommerce-layout','woocommerce-smallscreen','woocommerce-general'] as $handle)wp_dequeue_style($handle);
    }
    add_filter('elementor/frontend/print_google_fonts','__return_false',100);
    add_action('wp_head',static function()use($scope){
        echo '<meta name="marsa-fast-start" content="'.esc_attr($scope).'">'."\n";
    },2);
    remove_action('wp_head','print_emoji_detection_script',7);
    remove_action('wp_print_styles','print_emoji_styles');
    remove_action('wp_enqueue_scripts','wp_enqueue_emoji_styles');
    wp_dequeue_style('wp-emoji-styles');
}
add_action('wp_enqueue_scripts',__NAMESPACE__.'\\optimize_starter',105);

// Elementor discovers header widgets during rendering. Queue their styles before the first paint.
add_action('wp_enqueue_scripts',static function(){
    if(is_admin()||is_feed()||is_embed()||get_template()!=='marsa'||!function_exists('marsa_template_id')||
       !wp_style_is('marsa-frame','registered')||( null !== marsa_core_view_arg( 'elementor-preview', null ) )||is_customize_preview())return;
    $id=marsa_template_id('header');
    if(!$id)return;
    $raw=get_post_meta($id,'_elementor_data',true);
    if(is_string($raw)&&preg_match('/"widgetType"\s*:\s*"marsa-x-(emblem|wayfinder|utilities|directory|trail|jump)"/',$raw)){
        wp_enqueue_style('marsa-frame');
    }
},110);

// Let WordPress inline small, known local sheets within its own byte limit.
// Never resolve an arbitrary stylesheet URL to a filesystem path.
function register_starter_styles() {
    $styles = wp_styles();
    $groups = [
        [get_parent_theme_file_uri('assets'),get_parent_theme_file_path('assets'),[
            'design-system'=>'design-system.css','chrome'=>'chrome.css','launch'=>'launch.css',
            'builders'=>'builders.css','font'=>'fonts/alexandria.css',
        ]],
        [MARSA_CORE_URL.'assets',MARSA_CORE_DIR.'assets',[
            'studio-elements'=>'elements.css','atelier'=>'atelier.css','shopping'=>'shopping.css','frame'=>'frame.css',
        ]],
    ];
    foreach ($groups as [$url,$dir,$files]) {
        foreach ($files as $key=>$file) {
            $handle = 'marsa-'.$key;
            if (!isset($styles->registered[$handle]) || $styles->registered[$handle]->src !== $url.'/'.$file) continue;
            if (is_readable($dir.'/'.$file)) wp_style_add_data($handle,'path',$dir.'/'.$file);
        }
    }
}

// Preload one local subset only when the site and Marsa agree on Alexandria.
function starter_font($links){
    $lang=strtolower(substr(get_bloginfo('language'),0,2));
    $options=settings();
    if(!in_array($lang,['ar','en'],true) || !wp_style_is('marsa-font','enqueued') ||
        'alexandria'!==get_theme_mod('marsa_font_'.$lang,'alexandria') ||
        !in_array($options[$lang.'font'],['inherit','alex'],true) ||
        !in_array($options['fonts'],['inherit','alex'],true))return $links;
    $sheet=wp_styles()->registered['marsa-font']??null;
    // The theme prints an empty handle when the font rules are part of its combined stylesheet.
    if(!$sheet || !in_array($sheet->src,[false,get_parent_theme_file_uri('assets/fonts/alexandria.css')],true))return $links;
    $path='assets/fonts/'.($lang==='ar'?'arabic':'latin').'.woff2';
    $url=get_parent_theme_file_uri($path);
    if(!is_readable(get_parent_theme_file_path($path)))return $links;
    foreach([PHP_URL_HOST,PHP_URL_SCHEME,PHP_URL_PORT] as $part){
        if(wp_parse_url($url,$part)!==wp_parse_url(home_url(),$part))return $links;
    }
    $links[]=['href'=>$url,'as'=>'font','type'=>'font/woff2','crossorigin'=>'anonymous'];
    return $links;
}

// Some Elementor versions repeat the loading or priority attribute on native image tags.
// Only remove the known duplicate prefix. Keep the original attributes and every other image.
function starter_image_priority($html){
    $lazy='<img loading="lazy"';
    if(strpos($html,$lazy)===0 && strpos($html,' loading="lazy"',strlen($lazy))!==false){
        return '<img'.substr($html,strlen($lazy));
    }
    $prefix='<img fetchpriority="high"';
    if(strpos($html,$prefix)!==0 || strpos($html,' loading="eager"')===false)return $html;
    if(strpos($html,' fetchpriority="high"',strlen($prefix))!==false){
        return '<img'.substr($html,strlen($prefix));
    }
    return $html;
}

// A migration or partial cache purge may leave a valid CSS record but no local file.
// Ask Elementor to rebuild only the missing sheet it is about to enqueue.
add_action('elementor/css-file/before_enqueue',static function($file){
    if(!($file instanceof \Elementor\Core\Files\CSS\Post) || !did_action('wp') ||
        is_admin() || is_user_logged_in() || !is_page() || !settings()['fast_start'] ||
        'internal'===get_option('elementor_css_print_method') || 'file'!==$file->get_meta('status'))return;
    $id=absint($file->get_post_id());
    if(!$id || ($id!==(int)get_option('elementor_active_kit') && !get_post_meta($id,'_marsa_starter_key',true)))return;
    $uploads=wp_get_upload_dir();
    if(!empty($uploads['error']) || empty($uploads['basedir']) ||
        wp_parse_url($uploads['baseurl'],PHP_URL_HOST)!==wp_parse_url(home_url(),PHP_URL_HOST))return;
    $path=wp_normalize_path($file->get_path());
    $expected=wp_normalize_path(trailingslashit($uploads['basedir']).'elementor/css/post-'.$id.'.css');
    if($path!==$expected || file_exists($path) || is_link($path))return;
    $dir=dirname($path);
    while(!is_dir($dir) && $dir!==dirname($dir))$dir=dirname($dir);
    if(!wp_is_writable($dir) || !in_array(starter_scope(),['content','catalog'],true))return;
    if(!apply_filters('marsa_fast_start_recover_css',true,$id))return;
    static $attempted=[];
    if(isset($attempted[$id]))return;
    $attempted[$id]=true;
    $file->update();
}, 5);

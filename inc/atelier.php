<?php
namespace Marsa\Atelier;
defined('ABSPATH')||exit;
use function Marsa\Desk\tr;
function catalog(){
    $map=[
      'native'=>tr(__('Native page area','marsa-core'),'مساحة المحتوى الأصلي'),
      'hero'=>tr(__('Hero stories','marsa-core'),'سلايدر الواجهات'),'stack'=>tr(__('Sticky cards','marsa-core'),'بطاقات متراكبة'),'rail'=>tr(__('Horizontal gallery','marsa-core'),'معرض أفقي'),'story'=>tr(__('Scroll chapters','marsa-core'),'فصول متتابعة'),'spot'=>tr(__('Spotlight cards','marsa-core'),'بطاقات مضيئة'),'perspective'=>tr(__('Perspective gallery','marsa-core'),'معرض المنظور'),'showcase'=>tr(__('Interactive showcase','marsa-core'),'معرض تفاعلي'),'split'=>tr(__('Split screen','marsa-core'),'شاشة منقسمة'),'directory'=>tr(__('Service finder','marsa-core'),'دليل الخدمات'),'calc'=>tr(__('Cost estimator','marsa-core'),'حاسبة التكلفة'),'branches'=>tr(__('Branch directory','marsa-core'),'دليل الفروع'),'people'=>tr(__('Team profiles','marsa-core'),'ملفات الفريق'),'success'=>tr(__('Success stories','marsa-core'),'قصص النجاح'),'certificates'=>tr(__('Certificates','marsa-core'),'الشهادات'),'milestones'=>tr(__('Company history','marsa-core'),'تاريخ الشركة'),'steps'=>tr(__('Progress steps','marsa-core'),'خطوات التقدّم'),'quote'=>tr(__('Quote request','marsa-core'),'طلب عرض سعر'),'downloads'=>tr(__('File index','marsa-core'),'فهرس الملفات'),'matrix'=>tr(__('Service comparison','marsa-core'),'مقارنة الخدمات'),'outline'=>tr(__('Outline heading','marsa-core'),'عنوان مفرغ'),'mask'=>tr(__('Image type','marsa-core'),'نص بصورة'),'gradient'=>tr(__('Animated gradient','marsa-core'),'تدرج متحرك'),'reveal'=>tr(__('Image wipe','marsa-core'),'كشف الصور'),'ticker'=>tr(__('Vertical headlines','marsa-core'),'عناوين رأسية'),
      'current'=>tr(__('Current page title','marsa-core'),'عنوان الصفحة الحالية'),'summary'=>tr(__('Current excerpt','marsa-core'),'مقتطف الصفحة'),'cover'=>tr(__('Featured cover','marsa-core'),'الغلاف البارز'),'readtime'=>tr(__('Reading time','marsa-core'),'وقت القراءة'),'updated'=>tr(__('Last update','marsa-core'),'آخر تحديث'),'taxonomy'=>tr(__('Current terms','marsa-core'),'تصنيفات المحتوى'),'siblings'=>tr(__('Sibling pages','marsa-core'),'صفحات من نفس القسم'),'children'=>tr(__('Child pages','marsa-core'),'صفحات فرعية'),'postlist'=>tr(__('Editorial list','marsa-core'),'فهرس المقالات'),'archive'=>tr(__('Archive heading','marsa-core'),'عنوان الأرشيف'),'search'=>tr(__('Search heading','marsa-core'),'عنوان البحث'),'author'=>tr(__('More by this author','marsa-core'),'المزيد للكاتب'),'site'=>tr(__('Site identity','marsa-core'),'هوية الموقع'),'menu'=>tr(__('Menu cards','marsa-core'),'بطاقات القائمة'),'field'=>tr(__('Public custom field','marsa-core'),'حقل عام مخصص')
    ];
    if(class_exists('WooCommerce'))$map+=[
      'fragment'=>tr(__('Product summary part','marsa-core'),'جزء من ملخص المنتج'),'sku'=>tr(__('SKU with copy','marsa-core'),'نسخ رمز المنتج'),'discount'=>tr(__('Calculated savings','marsa-core'),'قيمة التوفير'),'cross'=>tr(__('Cart recommendations','marsa-core'),'مقترحات السلة'),'upsell'=>tr(__('Upgrades','marsa-core'),'خيارات الترقية'),'dimensions'=>tr(__('Product dimensions','marsa-core'),'أبعاد المنتج'),'weight'=>tr(__('Shipping weight','marsa-core'),'وزن الشحن'),'tax'=>tr(__('Product categories','marsa-core'),'تصنيفات هذا المنتج'),'swatches'=>tr(__('Variation reference','marsa-core'),'خيارات المنتج'),'summarycart'=>tr(__('Cart totals link','marsa-core'),'ملخص السلة'),'reviewslink'=>tr(__('Review shortcut','marsa-core'),'رابط التقييمات'),'saleend'=>tr(__('Sale end date','marsa-core'),'تاريخ انتهاء الخصم')
    ];
    return $map;
}
function family($k){
    if(in_array($k,explode(' ','native current summary cover readtime updated taxonomy siblings children postlist archive search author site menu field'),true))return 'context';
    if(in_array($k,explode(' ','fragment sku discount cross upsell dimensions weight tax swatches summarycart reviewslink saleend'),true))return 'store';
    return 'visual';
}
add_action('init',static function(){
    wp_register_style('marsa-atelier',MARSA_CORE_URL.'assets/atelier.css',[],'1.0.0-2');
    wp_register_script('marsa-atelier',MARSA_CORE_URL.'assets/atelier.js',[],'1.0.0-1',true);
});
add_action('elementor/widgets/register',static function($manager){
    require_once __DIR__.'/atelier-widget.php';
    foreach(catalog() as $k=>$name)$manager->register(new Element([],null,$k));
});
function dynamic_value($k,$s){
    $id=is_singular()?get_queried_object_id():0;
    $limit=min(24,max(1,absint($s['limit']??5)));
    if($id&&post_password_required($id))return '';
    $link=static function($url,$label){return '<a class="mx-link" href="'.esc_url($url).'">'.esc_html($label).'</a>';};
    $links=static function($posts)use($link,$id,$limit){
        $posts = array_slice( wp_list_filter( $posts, [ 'ID' => $id ], 'NOT' ), 0, $limit );
        $html='';
        foreach($posts as $post)if(get_post_status($post)==='publish'&&!post_password_required($post)&&is_post_publicly_viewable($post))$html.=$link(get_permalink($post),get_the_title($post));
        return $html;
    };
    switch($k){
        case 'site':return get_custom_logo().$link(home_url('/'),get_bloginfo('name')).'<p>'.esc_html(get_bloginfo('description')).'</p>';
        case 'menu':
            $items=wp_get_nav_menu_items(absint($s['nav']??0))?:[];$html='';
            foreach(array_slice($items,0,$limit) as $item)$html.=$link($item->url,$item->title);
            return $html;
        case 'archive':return is_archive()?esc_html(wp_strip_all_tags(get_the_archive_title())):'';
        case 'search':return is_search()?esc_html(get_search_query(false)).' · '.absint($GLOBALS['wp_query']->found_posts):'';
        case 'postlist':return $links(get_posts(['numberposts'=>$limit,'post_status'=>'publish','has_password'=>false,'category'=>absint($s['cat']??0)]));
        case 'cross':
            if(!WC()->cart)return '';
            $out='';
            foreach(array_slice(WC()->cart->get_cross_sells(),0,$limit) as $pid){$p=wc_get_product($pid);if($p&&$p->is_visible())$out.=$link($p->get_permalink(),$p->get_name());}
            return $out;
        case 'summarycart':return WC()->cart?$link(wc_get_cart_url(),WC()->cart->get_cart_contents_count().' · '.html_entity_decode(wp_strip_all_tags(WC()->cart->get_cart_total()),ENT_QUOTES,'UTF-8')):'';
    }
    if(!$id || !is_post_publicly_viewable($id))return '';
    switch($k){
        case 'current':return esc_html(get_the_title($id));
        case 'summary':return esc_html(get_post_field('post_excerpt',$id));
        case 'cover':return get_the_post_thumbnail($id,'large');
        case 'readtime':
            $content=wp_strip_all_tags(strip_shortcodes(get_post_field('post_content',$id)));
            return max(1,ceil(count(preg_split('/\s+/u',$content,-1,PREG_SPLIT_NO_EMPTY))/max(50,absint($s['speed']??210)))).' '.esc_html(tr(__('min','marsa-core'),'دقيقة'));
        case 'updated':return esc_html(get_the_modified_date('', $id));
        case 'taxonomy':return wp_kses_post(get_the_term_list($id,'category','',' · ')?:'');
        case 'children':case 'siblings':
            if(!is_post_type_hierarchical(get_post_type($id)))return '';
            return $links(get_posts(['post_type'=>get_post_type($id),'post_parent'=>'children'===$k?$id:wp_get_post_parent_id($id),'numberposts'=>$limit+1,'orderby'=>'menu_order title','order'=>'ASC','has_password'=>false]));
        case 'author':return $links(get_posts(['author'=>get_post_field('post_author',$id),'numberposts'=>$limit+1,'has_password'=>false]));
        case 'field':
            $key=sanitize_key($s['key']??'');
            if(!in_array($key,(array)apply_filters('marsa_public_display_fields',[]),true)||is_protected_meta($key,'post'))return '';
            $v=get_post_meta($id,$key,true);return is_scalar($v)?esc_html($v):'';
    }
    if(!is_singular('product')||!function_exists('wc_get_product'))return '';
    $p=wc_get_product($id);
    if(!$p)return '';
    switch($k){
        case 'sku':return $p->get_sku()?'<button type="button" data-mx-copy="'.esc_attr($p->get_sku()).'">'.esc_html($p->get_sku()).' ⧉</button>':'';
        case 'discount':return $p->is_type('simple')&&$p->is_on_sale()?wp_kses_post(wc_price(wc_get_price_to_display($p,['price'=>$p->get_regular_price()])-wc_get_price_to_display($p))):'';
        case 'dimensions':return $p->has_dimensions()?esc_html(wc_format_dimensions($p->get_dimensions(false))):'';
        case 'weight':return $p->has_weight()?esc_html(wc_format_weight($p->get_weight())):'';
        case 'reviewslink':return comments_open($id)?$link('#reviews',tr(__('Reviews','marsa-core'),'التقييمات').' · '.$p->get_review_count()):'';
        case 'tax':return wp_kses_post(wc_get_product_category_list($id,' · '));
        case 'saleend':return $p->is_on_sale()&&$p->get_date_on_sale_to()?esc_html(wc_format_datetime($p->get_date_on_sale_to())):'';
        case 'swatches':
            if(!$p->is_type('variable'))return '';
            $html='';
            foreach($p->get_variation_attributes() as $key=>$values)$html.='<p><b>'.esc_html(wc_attribute_label($key,$p)).'</b> · '.esc_html($p->get_attribute($key)).'</p>';
            return $html;
        case 'upsell':
            $html='';
            foreach(array_slice($p->get_upsell_ids(),0,$limit) as $pid){$v=wc_get_product($pid);if($v&&$v->is_visible())$html.=$link($v->get_permalink(),$v->get_name());}
            return $html;
    }
    return '';
}

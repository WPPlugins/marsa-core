<?php
/** Editable, independent widgets for site-wide templates. */
namespace Marsa\Creative;
defined('ABSPATH') || exit;
use Elementor\Controls_Manager as C;
use function Marsa\Desk\tr;

class Frame extends \Elementor\Widget_Base {
    private $part;
    public function __construct($data=[],$args=null,$part=''){
        $this->part=$part?:substr($data['widgetType']??'',8);
        parent::__construct($data,$args);
    }
    public function get_name(){return 'marsa-x-'.$this->part;}
    public function get_title(){return marsa_core_widget_brand() . ' · '.components()[$this->part];}
    public function get_categories(){return ['marsa-elements'];}
    public function get_icon(){return ['emblem'=>'eicon-site-logo','wayfinder'=>'eicon-nav-menu','jump'=>'eicon-button','directory'=>'eicon-icon-list','utilities'=>'eicon-search','trail'=>'eicon-product-breadcrumbs'][$this->part];}
    public function show_in_panel(){return marsa_core_in_panel($this->get_name());}
    public function get_style_depends(){return ['marsa-frame'];}
    public function get_script_depends(){return in_array($this->part,['wayfinder','utilities','trail'],true)?['marsa-frame']:[];}
    protected function is_dynamic_content():bool{return true;}
    protected function register_controls(){
        $k=$this->part;
        $this->start_controls_section('mf_content',['label'=>$this->get_title()]);
        $text=['type'=>C::TEXT,'dynamic'=>['active'=>true]];
        $this->add_control('caption',$text+['label'=>tr(__('Label','marsa-core'),'العنوان')]);
        if($k==='emblem'){
            $this->add_control('source',['label'=>tr(__('Logo','marsa-core'),'الشعار'),'type'=>C::SELECT,'default'=>'site','options'=>['site'=>tr(__('Site identity','marsa-core'),'هوية الموقع'),'image'=>tr(__('Custom media','marsa-core'),'صورة مخصصة'),'name'=>tr(__('Name only','marsa-core'),'الاسم فقط')]]);
            $this->add_control('image',['label'=>tr(__('Image','marsa-core'),'الصورة'),'type'=>C::MEDIA,'condition'=>['source'=>'image']]);
            $this->add_control('with_name',['label'=>tr(__('Also show name','marsa-core'),'إظهار الاسم أيضًا'),'type'=>C::SWITCHER]);
        }
        if($k==='wayfinder'){
            $menus=[0=>tr(__('Primary location','marsa-core'),'المكان الرئيسي')];
            foreach(wp_get_nav_menus() as $menu)$menus[$menu->term_id]=$menu->name;
            $this->add_control('navigation',['type'=>C::SELECT2,'options'=>$menus,'label'=>tr(__('Menu','marsa-core'),'القائمة'),'default'=>0]);
            $this->add_control('limit',['type'=>C::NUMBER,'label'=>tr(__('Visible links on desktop','marsa-core'),'الروابط الظاهرة على الكمبيوتر'),'min'=>0,'max'=>10,'default'=>4]);
            $this->add_control('marker',['type'=>C::SELECT,'options'=>['line'=>tr(__('Underline','marsa-core'),'خط سفلي'),'tab'=>tr(__('Tab','marsa-core'),'تبويب'),'dot'=>tr(__('Dot','marsa-core'),'نقطة')],'label'=>tr(__('Current link','marsa-core'),'الرابط الحالي'),'default'=>'line']);
        }
        if($k==='jump'){
            $this->add_control('link',['label'=>tr(__('Destination','marsa-core'),'الرابط'),'type'=>C::URL,'dynamic'=>['active'=>true]]);
            $this->add_control('icon',['type'=>C::ICONS,'label'=>tr(__('Custom icon','marsa-core'),'أيقونة مخصصة')]);
            $this->add_control('arrow',['type'=>C::SWITCHER,'label'=>tr(__('Default arrow','marsa-core'),'السهم الافتراضي'),'default'=>'yes']);
        }
        if($k==='directory'){
            $r=new \Elementor\Repeater();
            $r->add_control('name',$text+['label'=>tr(__('Link text','marsa-core'),'نص الرابط')]);
            $r->add_control('url',['type'=>C::URL,'label'=>tr(__('Link or leave blank for text','marsa-core'),'رابط أو اتركه فارغًا لعرض نص')]);
            $this->add_control('links',['type'=>C::REPEATER,'label'=>tr(__('Items','marsa-core'),'العناصر'),'fields'=>$r->get_controls(),'title_field'=>'{{{ name }}}']);
            $this->add_control('row',['type'=>C::SWITCHER,'label'=>tr(__('Horizontal','marsa-core'),'أفقي')]);
        }
        if($k==='utilities'){
            foreach(['find'=>tr(__('Search','marsa-core'),'بحث'),'cart'=>tr(__('WooCommerce cart','marsa-core'),'سلة ووكميرس'),'account'=>tr(__('WooCommerce account','marsa-core'),'حساب ووكميرس')] as $id=>$label)
                $this->add_control($id,['label'=>$label,'type'=>C::SWITCHER,'default'=>$id==='account'?'':'yes']);
        }
        if($k==='trail')$this->add_control('contents',['type'=>C::TEXT,'label'=>tr(__('Section menu label (optional)','marsa-core'),'عنوان قائمة أقسام الصفحة (اختياري)')]);
        if($k==='trail')$this->add_control('home',['type'=>C::TEXT,'label'=>tr(__('Home link','marsa-core'),'رابط الرئيسية'),'default'=>tr(__('Home','marsa-core'),'الرئيسية')]);
        $this->end_controls_section();
        $this->start_controls_section('mf_look',['label'=>tr(__('Appearance','marsa-core'),'المظهر'),'tab'=>C::TAB_STYLE]);
        $sel='{{WRAPPER}} .mrf';
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(),['name'=>'mf_type','selector'=>$sel]);
        if($k==='directory')$this->add_group_control(\Elementor\Group_Control_Typography::get_type(),['name'=>'mf_label','selector'=>$sel.' strong']);
        foreach(['ink'=>tr(__('Text','marsa-core'),'النص'),'paper'=>tr(__('Background','marsa-core'),'الخلفية'),'over'=>tr(__('Hover text','marsa-core'),'النص عند التحويم'),'wash'=>tr(__('Hover background','marsa-core'),'خلفية التحويم'),'active'=>tr(__('Active text','marsa-core'),'النص النشط')] as $id=>$label)
            $this->add_control('mf_'.$id,['type'=>C::COLOR,'label'=>$label,'selectors'=>[$sel=>'--mf-'.$id.':{{VALUE}};']]);
        $dims=['gap'=>[60,tr(__('Gap','marsa-core'),'الفاصل')],'round'=>[120,tr(__('Radius','marsa-core'),'الزوايا')]];
        if($k==='emblem')$dims['width']=[360,tr(__('Logo width','marsa-core'),'عرض الشعار')];
        foreach($dims as $id=>$v)$this->add_responsive_control('mf_'.$id,['type'=>C::SLIDER,'label'=>$v[1],'range'=>['px'=>['min'=>0,'max'=>$v[0]]],'selectors'=>[$sel=>'--mf-'.$id.':{{SIZE}}px;']]);
        $this->end_controls_section();
    }
    private function url($key,$url,$name){
        if(empty($url['url'])){echo '<span dir="auto">'.esc_html($name).'</span>';return;}
        $this->add_link_attributes($key,array_intersect_key($url,array_flip(['url','is_external','nofollow'])));
        { echo '<a '; $this->print_render_attribute_string($key); echo '><bdi>'.esc_html($name).'</bdi></a>'; }
    }
    private function wayfinder($s,$title){
        $id=absint($s['navigation']??0)?:absint(get_nav_menu_locations()['primary']??0);
        $items=$id?wp_get_nav_menu_items($id):[];
        if(!$items){if(current_user_can('edit_theme_options'))echo esc_html(tr(__('Choose a menu','marsa-core'),'اختر قائمة'));return;}
        $title=$title?:tr(__('Menu','marsa-core'),'القائمة');
        $limit=min(10,absint($s['limit']??4));
        $mode=sanitize_key($s['marker']??'line');
        echo '<nav class="mrf mrf-menu mrf-'.esc_attr($mode).'" aria-label="'.esc_attr($title).'"><div class="mrf-wide">';
        $all='';$shown=0;
        foreach($items as $item){
            $current=($item->type==='post_type'&&is_singular()&&(int)$item->object_id===get_queried_object_id())||
                ($item->type==='taxonomy'&&is_archive()&&(int)$item->object_id===get_queried_object_id());
            $link='<a href="'.esc_url($item->url).'"'.($current?' aria-current="page"':'').($item->target==='_blank'?' target="_blank" rel="noopener"':'').'>'.esc_html($item->title).'</a>';
            if(!$item->menu_item_parent&&$shown<$limit){echo wp_kses_post($link);$shown++;}
            $all.='<li'.($item->menu_item_parent?' class="mrf-sub"':'').'>'.$link.'</li>';
        }
        echo '</div><details class="mrf-fly'.($shown===count($items)?' mrf-compact':'').'"><summary aria-label="'.esc_attr($title).'"><i></i><i></i><i></i></summary><ul class="mrf-drop">'.wp_kses_post($all).'</ul></details></nav>';
    }
    protected function render(){
        $s=$this->get_settings_for_display();
        $title=$s['caption']??'';
        switch($this->part){
            case 'emblem':
                $id=$s['source']==='site'?get_theme_mod('custom_logo'):($s['source']==='image'?absint($s['image']['id']??0):0);
                $title=$title?:get_bloginfo('name');
                $img=$id?wp_get_attachment_image($id,'medium',false,['class'=>'custom-logo','alt'=>$title,'loading'=>'eager']):'';
                echo '<a class="mrf mrf-brand" aria-label="'.esc_attr($title).'" href="'.esc_url(home_url('/')).'">'.wp_kses_post($img).(!$img||!empty($s['with_name'])?esc_html($title):'').'</a>';
                break;
            case 'wayfinder':$this->wayfinder($s,$title);break;
            case 'jump':
                $link=!empty($s['link']['url']);
                if($link)$this->add_link_attributes('go',array_intersect_key($s['link'],array_flip(['url','is_external','nofollow'])));
                if($link){echo '<a ';$this->print_render_attribute_string('go');}else{echo '<span';} echo ' class="mrf mrf-go">'.esc_html($title?:tr(__('Explore','marsa-core'),'استكشف'));
                if(!empty($s['icon']['value']))\Elementor\Icons_Manager::render_icon($s['icon'],['aria-hidden'=>'true']);
                elseif(!empty($s['arrow']))echo '<span aria-hidden="true">↗</span>';
                echo $link?'</a>':'</span>';
                break;
            case 'directory':
                echo '<div class="mrf mrf-links'.(!empty($s['row'])?' mrf-row':'').'">';
                if($title!=='')echo '<strong>'.esc_html($title).'</strong>';
                foreach($s['links']??[] as $i=>$v)if(!empty($v['name']))$this->url('row'.$i,$v['url']??[],$v['name']);
                echo '</div>';break;
            case 'utilities':
                echo '<div class="mrf mrf-tools">';
                if(!empty($s['find'])){
                    $search=$title?:tr(__('Search','marsa-core'),'بحث');
                    echo '<details class="mrf-fly"><summary aria-label="'.esc_attr($search).'"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="10" cy="10" r="7"/><path d="M15 15L22 22"/></svg></summary><form class="mrf-drop" role="search" action="'.esc_url(home_url('/')).'"><input type="search" name="s" aria-label="'.esc_attr($search).'" required><button>'.esc_html($search).'</button></form></details>';
                }
                if(!empty($s['account'])&&function_exists('wc_get_page_permalink'))echo '<a href="'.esc_url(wc_get_page_permalink('myaccount')).'" aria-label="'.esc_attr(tr(__('Account','marsa-core'),'الحساب')).'"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 22a8 8 0 0116 0"/></svg></a>';
                if(!empty($s['cart'])&&function_exists('wc_get_cart_url'))echo '<a href="'.esc_url(wc_get_cart_url()).'" aria-label="'.esc_attr(tr(__('Cart','marsa-core'),'السلة')).'"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 7H20L21 21H3ZM8 9V6a4 4 0 018 0V9"/></svg></a>';
                echo '</div>';break;
            case 'trail':
                if(is_front_page())break;
                echo '<nav class="mrf mrf-path" data-index="'.esc_attr($s['contents']??'').'" aria-label="'.esc_attr($title?:tr(__('Breadcrumb','marsa-core'),'مسار الصفحة')).'"><a href="'.esc_url(home_url('/')).'">'.esc_html($s['home']).'</a>';
                if(is_singular())foreach(array_reverse(get_post_ancestors(get_queried_object_id())) as $id)if(is_post_publicly_viewable($id)&&!post_password_required($id))
                    echo '<a href="'.esc_url(get_permalink($id)).'">'.esc_html(get_the_title($id)).'</a>';
                if(function_exists('is_product')&&is_product()){
                    // Follow the first assigned category down from its top level, as the WooCommerce breadcrumb does.
                    $terms=get_the_terms(get_queried_object_id(),'product_cat');
                    if(is_array($terms)&&$terms)foreach(array_merge(array_reverse(get_ancestors($terms[0]->term_id,'product_cat','taxonomy')),[$terms[0]->term_id]) as $id){
                        $term=get_term($id,'product_cat');$link=$term instanceof \WP_Term?get_term_link($term):'';
                        if($link&&!is_wp_error($link)&&(int)get_option('default_product_cat')!==(int)$id)echo '<a href="'.esc_url($link).'">'.esc_html($term->name).'</a>';
                    }
                }
                if(is_singular())$name=get_the_title(get_queried_object_id());
                elseif(function_exists('is_shop')&&is_shop()&&!is_search())$name=woocommerce_page_title(false);
                elseif(is_category()||is_tag()||is_tax())$name=single_term_title('',false);
                elseif(is_home())$name=single_post_title('',false);
                else $name='';
                if(!$name)$name=wp_get_document_title();
                echo '<span aria-current="page">'.esc_html(wp_specialchars_decode($name)).'</span></nav>';break;
        }
    }
}

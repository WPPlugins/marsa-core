<?php
defined('ABSPATH') || exit;
use Elementor\Controls_Manager as ML;

class Marsa_Library_Widget extends \Elementor\Widget_Base {
    private $key;
    private $spec;
    public function __construct($data=array(),$args=null,$key='') {
        $key = $key ?: preg_replace('/^marsa-lib-/', '', $data['widgetType'] ?? '');
        $library = marsa_core_library();
        $this->key = isset($library[$key]) ? $key : 'rich';
        $this->spec = $library[$this->key];
        parent::__construct($data,$args);
    }
    public function get_name(){ return 'marsa-lib-'.$this->key; }
    public function get_title(){ return marsa_core_widget_brand().' · '.$this->spec[0]; }
    public function get_icon(){ return $this->spec[2]; }
    public function get_categories(){ return array('marsa-elements'); }
    public function show_in_panel(){ return marsa_core_in_panel($this->get_name()); }
    public function get_style_depends(){ return array('marsa-library'); }
    public function get_script_depends(){
        return in_array($this->key,array('reveal','alert','counter','coupon','switch','hero','gallery','movies','zoom','top','reading','feed','rail','story','pictures','recent'),true) ? array('marsa-library') : array();
    }
    private function field($key){
        $labels=array('name'=>__('Title','marsa-core'),'body'=>__('Description','marsa-core'),'icon'=>__('Icon','marsa-core'),'link'=>__('Link','marsa-core'),'photo'=>__('Image','marsa-core'),'image'=>__('Image','marsa-core'),'audio'=>__('Audio file','marsa-core'),'movie'=>__('Video from media library','marsa-core'),'copy'=>__('Content','marsa-core'),'alternate'=>__('Second content','marsa-core'),'first'=>__('First option','marsa-core'),'second'=>__('Second option','marsa-core'),'phone'=>__('Phone','marsa-core'),'email'=>__('Email','marsa-core'),'address'=>__('Address','marsa-core'),'home'=>__('Home','marsa-core'),'shape'=>__('Shape','marsa-core'),'amount'=>__('Percentage','marsa-core'),'number'=>__('Number','marsa-core'),'suffix'=>__('Suffix','marsa-core'),'code'=>__('Coupon code','marsa-core'),'stage'=>__('Status','marsa-core'),'device'=>__('Device','marsa-core'),'menu'=>__('Menu','marsa-core'),'anchor'=>__('Section ID','marsa-core'),'category'=>__('Category','marsa-core'),'count'=>__('Items','marsa-core'),'source'=>__('Post type','marsa-core'),'order'=>__('Order by','marsa-core'),'placeholder'=>'Placeholder','product'=>__('Product ID or current product','marsa-core'));
        $c=array('label'=>$labels[$key],'type'=>ML::TEXT);
        switch($key){
            case 'icon':return array_merge($c,array('type'=>ML::ICONS,'default'=>array('value'=>'fas fa-check','library'=>'fa-solid')));
            case 'link':return array_merge($c,array('type'=>ML::URL,'options'=>array('url','nofollow','is_external')));
            case 'image':case 'photo':case 'movie':case 'audio':return array_merge($c,array('type'=>ML::MEDIA,'media_types'=>array('movie'===$key?'video':('audio'===$key?'audio':'image'))));
            case 'first':case 'second':$c['default']=$c['label'];break;
            case 'home':$c['default']=__('Home','marsa-core');break;
            case 'copy':case 'alternate':$c['type']=ML::WYSIWYG;break;
            case 'body':$c['type']=ML::TEXTAREA;break;
            case 'count':case 'product':case 'number':case 'amount':
                return array_merge($c,array('type'=>ML::NUMBER,'min'=>'count'===$key?1:0,'max'=>array('count'=>24,'product'=>2147483647,'number'=>999999999,'amount'=>100)[$key],'default'=>array('count'=>6,'product'=>0,'number'=>150,'amount'=>75)[$key]));
            case 'source':case 'order':case 'device':case 'stage':case 'shape':case 'menu':case 'category':
                $opts=array('device'=>array('phone'=>__('Phone','marsa-core'),'desktop'=>__('Desktop','marsa-core')),'stage'=>array('done'=>__('Completed','marsa-core'),'now'=>__('In progress','marsa-core'),'later'=>__('Upcoming','marsa-core')),'shape'=>array('wave'=>__('Wave','marsa-core'),'angle'=>__('Angle','marsa-core'),'curve'=>__('Curve','marsa-core')),'order'=>array('date'=>__('Date','marsa-core'),'title'=>__('Title','marsa-core'),'modified'=>__('Last modified','marsa-core'),'comment_count'=>__('Comments','marsa-core')));
                $values=$opts[$key]??array();
                if('source'===$key){
                    foreach(get_post_types(array('public'=>true),'objects') as $type){
                        if(!in_array($type->name,array('attachment','product'),true) && is_post_type_viewable($type))$values[$type->name]=$type->labels->name;
                    }
                }
                if('category'===$key || 'menu'===$key){
                    $values=array('0'=>('menu'===$key?__('Choose a menu','marsa-core'):__('All','marsa-core')));
                    $terms='menu'===$key?wp_get_nav_menus():get_categories(array('hide_empty'=>false,'number'=>250));
                    foreach($terms as $term)$values[$term->term_id]=$term->name;
                }
                return array_merge($c,array('type'=>ML::SELECT,'options'=>$values,'default'=>(string)array_key_first($values)));
            default:if(in_array($key,array('home','first','second'),true))$c['default']=$c['label'];
        }
        $c['dynamic']=array('active'=>true);
        return $c;
    }
    protected function register_controls(){
        $this->start_controls_section('ml_content',array('label'=>$this->get_title()));
        $this->add_control('headline',array('label'=>__('Title','marsa-core'),'type'=>ML::TEXT,'dynamic'=>array('active'=>true),'default'=>$this->spec[0]));
        $keys=$this->spec[3];
        if(false!==strpos($keys,',')){
            $row=new \Elementor\Repeater();
            foreach(explode(',',$keys) as $key)$row->add_control('ml_'.$key,$this->field($key));
            $this->add_control('entries',array('type'=>ML::REPEATER,'label'=>__('Items','marsa-core'),'fields'=>$row->get_controls(),'title_field'=>'{{{ ml_name }}}','default'=>array(array('ml_name'=>__('First option','marsa-core')),array('ml_name'=>__('Second option','marsa-core')))));
        }elseif('none'!==$keys){
            foreach(explode(' ',$keys) as $key)$this->add_control('ml_'.$key,$this->field($key));
        }
        $this->add_control('variant',array('label'=>__('Design','marsa-core'),'type'=>ML::SELECT,'options'=>array('plain'=>__('Minimal','marsa-core'),'panel'=>__('Panel','marsa-core'),'bold'=>__('High contrast','marsa-core'),'folio'=>__('Editorial','marsa-core'),'air'=>__('Raised cards','marsa-core'),'rule'=>__('Dividers','marsa-core')),'default'=>'plain'));
        $this->end_controls_section();
        $this->start_controls_section('ml_style',array('label'=>__('Design','marsa-core'),'tab'=>ML::TAB_STYLE));
        foreach(array('ink'=>__('Text color','marsa-core'),'paper'=>__('Background color','marsa-core'),'accent'=>__('Accent color','marsa-core')) as $id=>$name){
            $this->add_control('tone_'.$id,array('type'=>ML::COLOR,'label'=>$name,'selectors'=>array('{{WRAPPER}} .mlb'=>'--ml-'.$id.':{{VALUE}};')));
        }
        foreach(array('round'=>__('Corner radius','marsa-core'),'gap'=>__('Spacing','marsa-core')) as $id=>$name){
            $this->add_responsive_control('design_'.$id,array('type'=>ML::SLIDER,'label'=>$name,'range'=>array('px'=>array('min'=>0,'max'=>90)),'selectors'=>array('{{WRAPPER}} .mlb'=>'--ml-'.$id.':{{SIZE}}px;')));
        }
        if(in_array($this->key,array('feed','loop','related','similar','recent','icons','bento','trust','masonry','gallery','terms','rail','pictures'),true)){
            $this->add_responsive_control('grid_columns',array('type'=>ML::NUMBER,'label'=>__('Columns','marsa-core'),'min'=>1,'max'=>6,'default'=>3,'tablet_default'=>2,'mobile_default'=>1,'selectors'=>array('{{WRAPPER}} .mlb'=>'--ml-cols:{{VALUE}};')));
        }
        $this->add_responsive_control('align_content',array('type'=>ML::SELECT,'label'=>__('Alignment','marsa-core'),'options'=>array('start'=>__('Start','marsa-core'),'center'=>__('Center','marsa-core'),'end'=>__('End','marsa-core')),'selectors'=>array('{{WRAPPER}} .mlb'=>'text-align:{{VALUE}};')));
        foreach(array('title'=>' .ml-title','body'=>'') as $type=>$suffix){
            $this->add_group_control(\Elementor\Group_Control_Typography::get_type(),array('name'=>'lib_'.$type,'label'=>('title'===$type?__('Title','marsa-core'):__('Content','marsa-core')),'selector'=>'{{WRAPPER}} .mlb'.$suffix));
        }
        $this->add_responsive_control('part_inset',array('type'=>ML::DIMENSIONS,'label'=>__('Inside spacing','marsa-core'),'selectors'=>array('{{WRAPPER}} .mlb'=>'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};')));
        $this->add_responsive_control('part_title_gap',array('type'=>ML::SLIDER,'label'=>__('Title spacing','marsa-core'),'selectors'=>array('{{WRAPPER}} .mlb .ml-title'=>'margin-block-end:{{SIZE}}px;')));
        $this->add_control('part_title_color',array('type'=>ML::COLOR,'label'=>__('Title color','marsa-core'),'selectors'=>array('{{WRAPPER}} .mlb .ml-title'=>'color:{{VALUE}};')));
        if (false!==strpos($keys,',') || in_array($this->key,array('feed','loop','related','recent','similar','terms'),true)) {
            $cards='{{WRAPPER}} .mlb :is(.ml-tile,.ml-grid>li,.ml-list>li,.ml-grid>a)';
            $this->add_control('part_surface',array('type'=>ML::COLOR,'label'=>__('Card surface','marsa-core'),'selectors'=>array($cards=>'background-color:{{VALUE}};')));
            $this->add_responsive_control('part_spacing',array('type'=>ML::DIMENSIONS,'label'=>__('Card padding','marsa-core'),'selectors'=>array($cards=>'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};')));
            $this->add_group_control(\Elementor\Group_Control_Border::get_type(),array('name'=>'part_border','selector'=>$cards));
            $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(),array('name'=>'part_depth','selector'=>$cards));
            $this->add_group_control(\Elementor\Group_Control_Typography::get_type(),array('name'=>'part_name','label'=>__('Card heading','marsa-core'),'selector'=>$cards.' strong'));
        }
        $this->end_controls_section();
    }
    private function image($image,$size='large'){
        $id=absint($image['id']??0);
        if($id && wp_attachment_is_image($id))echo wp_get_attachment_image($id,$size,false,array('class'=>'ml-photo'));
        elseif(!empty($image['url']))echo '<img loading="lazy" class="ml-photo" alt="" src="'.esc_url($image['url']).'">';
    }
    private function icon($row){
        if(!empty($row['ml_icon']['value']))\Elementor\Icons_Manager::render_icon($row['ml_icon'],array('aria-hidden'=>'true'));
    }
    private function link($row,$name,$key){
        $link=$row['ml_link']??array();
        if(empty($link['url'])||!esc_url($link['url'])){echo '<span>'.esc_html($name).'</span>';return;}
        $this->add_link_attributes($key,array_intersect_key($link,array_flip(array('url','is_external','nofollow'))));
        if(!empty($link['is_external']))$this->add_render_attribute($key,'rel','noopener');
        { echo '<a '; $this->print_render_attribute_string($key); echo '>'.esc_html($name).'</a>'; }
    }
    protected function render(){
        $s=$this->get_settings_for_display();
        $key=$this->key;
        $t=$s['headline']??'';
        $variant=in_array($s['variant']??'',array('plain','panel','bold','folio','air','rule'),true)?$s['variant']:'plain';
        $items=array_values(array_filter(array_slice((array)($s['entries']??array()),0,100),'is_array'));
        $uid=wp_unique_id('ml-'.sanitize_key($this->get_id()).'-');
        $count=min(24,max(1,absint($s['ml_count']??6)));
        $editor=\Elementor\Plugin::$instance->editor->is_edit_mode();
        $text=static function($name){ echo esc_html($name); };
        $copy=static function($value){ echo wp_kses_post(wpautop((string)$value)); };
        $nav=static function() use($text){
            echo '<div class="ml-nav" hidden><button type="button" data-dir="-1">';$text(__('Previous','marsa-core'));echo '</button><output></output><button type="button" data-dir="1">';$text(__('Next','marsa-core'));echo '</button></div>';
        };
        $file=array('commerce'=>'commerce','dynamic'=>'dynamic','media'=>'media')[$this->spec[1]]??'content';
        echo '<div class="mlb ml-'.esc_attr($key).' ml-v-'.esc_attr($variant).'" data-ml="'.esc_attr($key).'">';
        if($t && !in_array($key,array('sticky','float','top','reading','alert','divider','coupon','banner','contact','hero'),true)) echo '<h2 class="ml-title">'.esc_html($t).'</h2>';
        require __DIR__.'/lib-'.$file.'.php';
        echo '</div>';
    }
}

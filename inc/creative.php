<?php
namespace Marsa\Creative;
defined('ABSPATH')||exit;
use Elementor\Controls_Manager as C;
use function Marsa\Desk\tr;
function frame_components(){
    return [
        'emblem'=>tr(__('Site logo and wordmark','marsa-core'),'شعار واسم الموقع'),'wayfinder'=>tr(__('Responsive navigation','marsa-core'),'قائمة تنقّل متجاوبة'),
        'jump'=>tr(__('Action and arrow','marsa-core'),'زر مع سهم'),'directory'=>tr(__('Link column','marsa-core'),'عمود روابط'),
        'utilities'=>tr(__('Search and cart','marsa-core'),'البحث والسلة'),'trail'=>tr(__('Page breadcrumb','marsa-core'),'مسار الصفحة')
    ];
}
function components(){
    $labels=frame_components()+[
        'pins'=>tr(__('Interactive hotspots','marsa-core'),'نقاط تفاعلية'),'map'=>tr(__('Map with markers','marsa-core'),'خريطة تفاعلية'),'near'=>tr(__('Nearest branch','marsa-core'),'أقرب فرع'),
        'panels'=>tr(__('Template tabs','marsa-core'),'تبويبات القوالب'),'toggle'=>tr(__('Content switcher','marsa-core'),'تبديل المحتوى'),'mega'=>tr(__('Template menu','marsa-core'),'قائمة القوالب الموسعة'),
        'popup'=>tr(__('Conditional popup','marsa-core'),'نافذة مشروطة'),'stories'=>tr(__('Video stories','marsa-core'),'قصص الفيديو'),'pdf'=>tr(__('PDF reader','marsa-core'),'قارئ المستندات'),
        'estimate'=>tr(__('Tiered estimate','marsa-core'),'حاسبة الشرائح'),'booking'=>tr(__('Appointment request','marsa-core'),'طلب موعد'),
        'compare'=>tr(__('Before and after','marsa-core'),'قبل وبعد'),'loop'=>tr(__('Filtered post grid','marsa-core'),'شبكة المقالات المفلترة')
    ];
    return $labels;
}
add_action('init',static function(){
    wp_register_style('marsa-frame',MARSA_CORE_URL.'assets/frame.css',[],'1.0.0-pair3');
    wp_register_script('marsa-frame',MARSA_CORE_URL.'assets/frame.js',[],'1.0.0-pair2',true);
    wp_register_style('marsa-interact',MARSA_CORE_URL.'assets/interact.css',[],'1.0.0-pair2');
    wp_register_script('marsa-interact',MARSA_CORE_URL.'assets/interact.js',[],'1.0.0-pair2',true);
});
add_action('elementor/widgets/register',static function($m){
    require_once __DIR__.'/interactive.php';
    require_once __DIR__.'/frame.php';
    foreach(components() as $id=>$title)$m->register(isset(frame_components()[$id])?new Frame([],null,$id):new Interactive([],null,$id));
});
/** Use the common stack for consistent controls without modifying saved widget data. */
add_action('elementor/element/common/_section_style/after_section_end',static function($el){
    $root='{{WRAPPER}}';
    $el->start_controls_section('marsa_inspector',['label'=>tr(__('Marsa · Finishing','marsa-core'),'مرسى · اللمسات النهائية'),'tab'=>C::TAB_STYLE]);
    $el->add_control('marsa_skin',['label'=>tr(__('Preset','marsa-core'),'نمط جاهز'),'type'=>C::SELECT,'prefix_class'=>'marsa-finish-','options'=>[''=>'—','sheet'=>tr(__('Sheet','marsa-core'),'ورقي'),'frame'=>tr(__('Framed','marsa-core'),'بإطار'),'lift'=>tr(__('Elevated','marsa-core'),'بارز'),'glass'=>tr(__('Frosted','marsa-core'),'زجاجي')]]);
    $el->add_responsive_control('marsa_inset',['type'=>C::DIMENSIONS,'label'=>tr(__('Inner padding','marsa-core'),'الحشو الداخلي'),'size_units'=>['px','em','%'],'selectors'=>[$root=>'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
    $el->add_responsive_control('marsa_surface_radius',['type'=>C::SLIDER,'label'=>tr(__('Corner radius','marsa-core'),'استدارة الحواف'),'range'=>['px'=>['min'=>0,'max'=>90]],'selectors'=>[$root=>'border-radius:{{SIZE}}{{UNIT}};']]);
    foreach(['head'=>['h1,h2,h3,h4,h5,h6,summary',tr(__('Titles','marsa-core'),'العناوين')],'copy'=>['p,label,li',tr(__('Body','marsa-core'),'النص')],'action'=>['button,.button,.mp-action,.mx-link',tr(__('Actions','marsa-core'),'الأزرار')]] as $key=>$info)
        $el->add_group_control(\Elementor\Group_Control_Typography::get_type(),['name'=>'marsa_ty_'.$key,'label'=>$info[1],'selector'=>$root.' :is('.$info[0].')']);
    $el->start_controls_tabs('marsa_states');
    foreach(['rest'=>['',tr(__('Normal','marsa-core'),'عادي')],'hover'=>[':is(:hover,:focus-within)',tr(__('Hover','marsa-core'),'تحويم')],'active'=>[':is(:active,[aria-current=true],.active)',tr(__('Active','marsa-core'),'نشط')]] as $k=>$spec){
        $selector=$root.$spec[0];
        $el->start_controls_tab('marsa_state_'.$k,['label'=>$spec[1]]);
        $el->add_control('marsa_'.$k.'_ink',['type'=>C::COLOR,'label'=>tr(__('Text','marsa-core'),'النص'),'selectors'=>[$selector.' :is(.mp-part,h1,h2,h3,h4,p,label,summary,.mx-body,.mx-name)'=>'color:{{VALUE}};']]);
        $el->add_control('marsa_'.$k.'_action',['type'=>C::COLOR,'label'=>tr(__('Button surface','marsa-core'),'خلفية الزر'),'selectors'=>[$root.' :is(.mp-action,button,.button,.mx-link,.mxi-btn)'.($k==='active'?':is(:active,[aria-selected=true],[aria-pressed=true])':$spec[0])=>'background-color:{{VALUE}};']]);
        $el->add_group_control(\Elementor\Group_Control_Background::get_type(),['name'=>'marsa_bg_'.$k,'types'=>['classic','gradient'],'selector'=>$selector]);
        $el->add_group_control(\Elementor\Group_Control_Border::get_type(),['name'=>'marsa_stroke_'.$k,'selector'=>$selector]);
        $el->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(),['name'=>'marsa_shade_'.$k,'selector'=>$selector]);
        $el->end_controls_tab();
    }
    $el->end_controls_tabs();
    $el->add_control('marsa_image_tint',['type'=>C::COLOR,'label'=>tr(__('Image overlay','marsa-core'),'لون فوق الصورة'),'selectors'=>[$root.' :is(.mp-image,.mxi-board)'=>'position:relative;', $root.' :is(.mp-image,.mxi-board)::after'=>'content:"";position:absolute;inset:0;pointer-events:none;background:{{VALUE}};border-radius:inherit;']]);
    $el->end_controls_section();
},20);
add_action('elementor/frontend/after_enqueue_styles',static function(){
    wp_register_style('marsa-finishes',false,[],'1.0.0');
    wp_enqueue_style('marsa-finishes');
    wp_add_inline_style('marsa-finishes','.elementor .marsa-finish-sheet{background:var(--md-paper,#f4f6f6);padding:22px;border-radius:16px}.elementor .marsa-finish-frame{padding:16px;border:1px solid color-mix(in srgb,currentColor 25%,transparent);border-radius:12px}.elementor .marsa-finish-lift{padding:22px;border-radius:18px;box-shadow:0 9px 36px #12352a17}.elementor .marsa-finish-glass{background:#ffffff38;border:1px solid #ffffff66;backdrop-filter:blur(15px);padding:20px;border-radius:20px}');
});
require_once __DIR__.'/shelf.php';

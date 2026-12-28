<?php
namespace Marsa\Desk;
use Elementor\Controls_Manager as C;
defined('ABSPATH')||exit;
class Nested extends \Elementor\Widget_Base{
    public function get_name(){return 'marsa-nested';}
    public function get_title(){return marsa_core_widget_brand().' · '.tr(__('Reusable template','marsa-core'),'قالب متداخل');}
    public function get_icon(){return 'eicon-library-open';}
    public function get_categories(){return ['marsa-elements'];}
    public function show_in_panel(){return marsa_core_in_panel($this->get_name());}
    protected function is_dynamic_content():bool{return true;}
    protected function register_controls(){
        $docs=[0=>tr(__('Choose a public template','marsa-core'),'اختر قالبًا منشورًا')];
        if(is_admin()||current_user_can('edit_posts')){
            foreach(get_posts(['post_type'=>'elementor_library','post_status'=>'publish','has_password'=>false,'numberposts'=>-1]) as $p)$docs[$p->ID]=$p->post_title.' #'.$p->ID;
        }
        $this->start_controls_section('section_nested',['label'=>tr(__('Template','marsa-core'),'القالب')]);
        foreach(['main'=>tr(__('Default','marsa-core'),'تلقائي'),'mobile'=>tr(__('Phone and tablet','marsa-core'),'هاتف وتابلت'),'member'=>tr(__('Logged in','marsa-core'),'للمسجلين')] as $k=>$label)
            $this->add_control('pick_'.$k,['type'=>C::SELECT2,'label'=>$label,'options'=>$docs,'default'=>'0']);
        $this->add_control('hint',['type'=>C::RAW_HTML,'raw'=>esc_html(tr(__('Member takes priority over mobile. Use public designs only. Vary caches by device and session.','marsa-core'),'الأولوية للمسجل ثم الهاتف ثم القالب التلقائي. استخدم تصاميم عامة وافصل الكاش حسب الجهاز والجلسة.'))]);
        $this->end_controls_section();
        $this->start_controls_section('nest_style',['label'=>tr(__('Frame','marsa-core'),'الإطار'),'tab'=>C::TAB_STYLE]);
        $target='{{WRAPPER}} > .elementor-widget-container';
        $this->add_responsive_control('nest_pad',['label'=>tr(__('Padding','marsa-core'),'مسافات داخلية'),'type'=>C::DIMENSIONS,'selectors'=>[$target=>'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        foreach([\Elementor\Group_Control_Background::class,\Elementor\Group_Control_Border::class,\Elementor\Group_Control_Box_Shadow::class] as $i=>$group)$this->add_group_control($group::get_type(),['name'=>'nest_'.$i,'selector'=>$target]);
        $this->end_controls_section();
    }
    protected function render(){
        static $stack=[];
        $s=$this->get_settings_for_display();
        $picks=[is_user_logged_in()?($s['pick_member']??0):0,wp_is_mobile()?($s['pick_mobile']??0):0,$s['pick_main']??0];
        foreach(array_map('absint',$picks) as $id){
            if(!allowed($id)||isset($stack[$id])||count($stack)>=3||get_the_ID()===$id)continue;
            $stack[$id]=true;
            try{
                $content=\Elementor\Plugin::$instance->frontend->get_builder_content_for_display($id,true);
                if(trim((string)$content)!==''){echo $content;return;} // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Published template rendered by Elementor or WooCommerce. Filtering would break embedded widgets.
            }finally{unset($stack[$id]);}
        }
        if(\Elementor\Plugin::$instance->editor->is_edit_mode())echo esc_html(tr(__('Select a published template without a circular dependency.','marsa-core'),'اختر قالبًا منشورًا بلا تداخل دائري.'));
    }
}

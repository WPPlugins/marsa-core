<?php

defined('ABSPATH') || exit;
class Marsa_Core_Form_Widget extends \Elementor\Widget_Base
{
    public function get_script_depends()
    {
        return array('rqel-front');
    }
    public function get_style_depends()
    {
        return array('rqel-front');
    }
    public function show_in_panel() { return marsa_core_in_panel( $this->get_name() ); }
    public function get_name()
    {
        return 'marsa-form';
    }
    public function get_title()
    {
        return marsa_core_form_title();
    }
    public function get_icon()
    {
        return 'eicon-form-horizontal';
    }
    public function get_categories()
    {
        return array('marsa-elements');
    }
    protected function register_controls()
    {
        $this->start_controls_section('form_settings', array('label' => __('Form','marsa-core')));
        $this->add_control('form', array('type' => \Elementor\Controls_Manager::SELECT2,'label' => __('Choose a form','marsa-core'),'options' => marsa_core_form_choices(),'label_block' => true));
        $this->end_controls_section();
        $this->start_controls_section('appearance', array('label' => __('Field style','marsa-core'),'tab' => \Elementor\Controls_Manager::TAB_STYLE));
        $this->add_control('ink', array('type' => \Elementor\Controls_Manager::COLOR,'label' => __('Text and button color','marsa-core'),'selectors' => array('{{WRAPPER}} .rqel-form' => '--rf-ink: {{VALUE}};')));
        $this->add_control('surface', array('type' => \Elementor\Controls_Manager::COLOR,'label' => __('Field background','marsa-core'),'selectors' => array('{{WRAPPER}} .rqel-form' => '--rf-tint: {{VALUE}};')));
        $this->add_responsive_control('gap', array('type' => \Elementor\Controls_Manager::SLIDER,'label' => __('Field spacing','marsa-core'),'size_units' => array('px','em'),'selectors' => array('{{WRAPPER}} .rqel-grid' => 'gap: {{SIZE}}{{UNIT}};')));
        $this->end_controls_section();
    }
    protected function render()
    {
        $html = marsa_core_embed($this->get_settings_for_display('form'));
        if (!$html && \Elementor\Plugin::$instance->editor->is_edit_mode()) {
            echo '<p>'.esc_html(__('Choose a form','marsa-core')).'</p>';
            return;
        }
        echo wp_kses($html, marsa_core_allowed_html());
    }
}

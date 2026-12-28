<?php

defined('ABSPATH') || exit;
use Elementor\Controls_Manager;

class Marsa_Core_Section_Widget extends \Elementor\Widget_Base
{
    protected $kind;
    public function __construct($data = array(), $args = null, $kind = '')
    {
        $derived = preg_replace('/^(?:marsa|riwaqo)-section-/', '', $data['widgetType'] ?? '');
        $this->kind = $kind ?: ($derived ?: ($args['rqel_kind'] ?? 'faq'));
        parent::__construct($data, $args);
    }
    public function get_script_depends()
    {
        return array('rqel-sections');
    }
    public function get_style_depends()
    {
        return array('rqel-sections');
    }
    public function show_in_panel() { return marsa_core_in_panel( $this->get_name() ); }
    public function get_name()
    {
        return 'marsa-section-'.$this->kind;
    }
    public function get_title()
    {
        return marsa_core_widget_brand().' · '.marsa_core_section_types()[$this->kind][0];
    }
    public function get_categories()
    {
        return array('marsa-elements');
    }
    public function get_icon()
    {
        return array('cta' => 'eicon-call-to-action','beforeafter' => 'eicon-image-before-after','faq' => 'eicon-accordion','reviews' => 'eicon-testimonial-carousel','services' => 'eicon-icon-box','steps' => 'eicon-time-line','team' => 'eicon-person','pricing' => 'eicon-price-table','logos' => 'eicon-logo','metrics' => 'eicon-counter','projects' => 'eicon-gallery-grid')[$this->kind];
    }
    protected function register_controls()
    {
        $spec = marsa_core_section_types()[$this->kind];
        $local = array('source' => 'custom');
        $this->start_controls_section('section_content', array('label' => __('Section content','marsa-core')));
        $this->add_control('source', array('type' => Controls_Manager::SELECT,'label' => __('Content source','marsa-core'),'options' => array('custom' => __('Edit here','marsa-core'),'saved' => __('Section library','marsa-core')),'default' => 'custom'));
        $this->add_control('saved_section', array('type' => Controls_Manager::SELECT2,'label' => __('Choose a section','marsa-core'),'options' => marsa_core_section_choices($this->kind),'condition' => array('source' => 'saved'),'label_block' => true));
        $this->add_control('heading', array('type' => Controls_Manager::TEXT,'label' => __('Section heading','marsa-core'),'condition' => $local));
        $this->add_control('intro', array('type' => Controls_Manager::TEXTAREA,'label' => __('Introduction','marsa-core'),'condition' => $local));
        $this->add_control('layout', array('type' => Controls_Manager::SELECT,'label' => __('Layout','marsa-core'),'options' => $spec[2],'default' => array_key_first($spec[2]),'condition' => $local));
        if ('reviews' === $this->kind) {
            $this->add_control('autoplay', array('type' => Controls_Manager::SWITCHER,'label' => __('Play slides automatically','marsa-core'),'condition' => $local));
        }
        if ('faq' === $this->kind) {
            foreach (array('search' => __('Show question search','marsa-core'),'topics' => __('Show topic filter','marsa-core')) as $k => $l) {
                $this->add_control($k, array('type' => Controls_Manager::SWITCHER,'label' => $l,'default' => 'yes','condition' => $local));
            }
        }
        $rep = new \Elementor\Repeater();
        foreach ($spec[3] as $k => $label) {
            $type = array('body' => Controls_Manager::TEXTAREA,'image' => Controls_Manager::MEDIA,'after_image' => Controls_Manager::MEDIA,'url' => Controls_Manager::URL)[$k] ?? Controls_Manager::TEXT;
            $options = array('type' => $type,'label' => $label,'label_block' => true);
            if ('number' === $k && 'reviews' === $this->kind) {
                $options['type'] = Controls_Manager::NUMBER;
                $options['min'] = 1;
                $options['max'] = 5;
            }
            $rep->add_control($k, $options);
        }
        $this->add_control('items', array('type' => Controls_Manager::REPEATER,'label' => $spec[1],'fields' => $rep->get_controls(),'title_field' => '{{{ title }}}','condition' => $local));
        $this->end_controls_section();
        $this->start_controls_section('section_design', array('label' => __('Appearance','marsa-core'),'tab' => Controls_Manager::TAB_STYLE));
        foreach (array('ink' => array(__('Text color','marsa-core'),'--rqs-ink'),'tint' => array(__('Surface color','marsa-core'),'--rqs-tint'),'accent' => array(__('Accent color','marsa-core'),'--rqs-accent')) as $key => $v) {
            $this->add_control($key, array('type' => Controls_Manager::COLOR,'label' => $v[0],'selectors' => array('{{WRAPPER}} .rqs' => $v[1].': {{VALUE}};')));
        }
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), array('name' => 'heading_typography', 'label' => __('Heading typography','marsa-core'), 'selector' => '{{WRAPPER}} .rqs-header h2'));
        $this->add_responsive_control('gap', array('type' => Controls_Manager::SLIDER,'label' => __('Item spacing','marsa-core'),'size_units' => array('px','em'),'selectors' => array('{{WRAPPER}} .rqs' => '--rqs-gap: {{SIZE}}{{UNIT}};')));
        $this->end_controls_section();
    }
    protected function render()
    {
        $s = $this->get_settings_for_display();
        $html = 'saved' === ($s['source'] ?? 'custom') ? marsa_core_saved_section(absint($s['saved_section'] ?? 0), $this->kind) : marsa_core_section_render($this->kind, $s, $s['items'] ?? array());
        if (!$html && \Elementor\Plugin::$instance->editor->is_edit_mode()) {
            echo '<p>'.esc_html(__('Add items or choose a saved section.','marsa-core')).'</p>';
            return;
        }
        echo wp_kses($html, marsa_core_allowed_html());
    }
}

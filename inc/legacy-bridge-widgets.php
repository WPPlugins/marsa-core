<?php
defined('ABSPATH') || exit;

class Marsa_Core_Transition_Form_Widget extends RQEL_Form_Widget {
    public function get_name() { return 'marsa-form'; }
    public function get_title() { return marsa_core_form_title(); }
}

class Marsa_Core_Transition_Section_Widget extends RQEL_Section_Widget {
    private $marsa_kind;

    public function __construct($data = array(), $args = null, $kind = '') {
        $saved_type = $data['widgetType'] ?? '';
        $this->marsa_kind = $kind ?: (substr($saved_type, strlen('marsa-section-')) ?: 'faq');
        parent::__construct($data, $args, $this->marsa_kind);
    }

    public function get_name() { return 'marsa-section-' . $this->marsa_kind; }
    public function get_title() { return marsa_core_widget_brand() . ' · ' . rqel_t(rqel_section_types()[$this->marsa_kind][0]); }
}

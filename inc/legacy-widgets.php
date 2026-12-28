<?php
defined('ABSPATH') || exit;

class Marsa_Core_Legacy_Form_Widget extends Marsa_Core_Form_Widget {
    public function get_name() { return 'riwaqo-form'; }
    public function show_in_panel() { return false; }
}

class Marsa_Core_Legacy_Section_Widget extends Marsa_Core_Section_Widget {
    public function get_name() { return 'riwaqo-section-' . $this->kind; }
    public function show_in_panel() { return false; }
}

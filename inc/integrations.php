<?php

defined('ABSPATH') || exit;
function marsa_core_register_assets()
{
    wp_register_style('rqel-front', MARSA_CORE_URL.'assets/forms.css', array(), '1.0.0-form10');
    wp_register_script('rqel-front', MARSA_CORE_URL.'assets/forms.js', array(), '1.0.0-form10', true);
    wp_register_style('rqel-sections', MARSA_CORE_URL.'assets/sections.css', array(), '1.0.0-marsa1');
    wp_register_script('rqel-sections', MARSA_CORE_URL.'assets/sections.js', array(), '1.0.0-marsa1', true);
}
add_action('init', 'marsa_core_register_assets');
add_action('enqueue_block_assets', function () {
    if (is_admin()) {
        wp_enqueue_style('rqel-front');
        wp_enqueue_style('rqel-sections');
    }
});
function marsa_core_form_choices()
{
    $choices = array();
    $posts = get_posts(array('post_type' => 'rqel_form','post_status' => 'publish','posts_per_page' => -1,'orderby' => 'title','order' => 'ASC'));
    foreach ($posts as $form) {
        $choices['native/'.$form->ID] = $form->post_title;
    }
    if (shortcode_exists('fluentform') && class_exists('\FluentForm\App\Models\Form')) {
        $forms = \FluentForm\App\Models\Form::where('status', 'published')->orderBy('title', 'ASC')->get(array('id','title'));
        foreach ($forms as $form) {
            $choices['fluent/'.$form->id] = 'Fluent Forms · '.$form->title;
        }
    }
    return $choices;
}
function marsa_core_embed($choice)
{
    $pair = explode('/', (string)$choice, 2);
    $id = absint($pair[1] ?? 0);
    if (!$id) {
        return '';
    }
    if ('native' === $pair[0]) {
        return marsa_core_render($id, is_singular() ? get_queried_object_id() : 0);
    }
    if ('fluent' === $pair[0] && shortcode_exists('fluentform') && class_exists('\FluentForm\App\Models\Form') && \FluentForm\App\Models\Form::where('id', $id)->where('status', 'published')->first()) {
        return '<div class="rqel-provider">'.do_shortcode('[fluentform id="'.$id.'"]').'</div>';
    }
    return '';
}
add_action('elementor/elements/categories_registered', function ($manager) {
    $manager->add_category('marsa-elements', array('title' => marsa_core_widget_brand(),'icon' => 'fa fa-plug'));
});

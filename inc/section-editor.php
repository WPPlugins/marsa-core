<?php

defined('ABSPATH') || exit;
add_action('add_meta_boxes_rqel_section', function () {
    add_meta_box('rqel-section-editor', __('Section content','marsa-core'), 'marsa_core_section_editor', 'rqel_section', 'normal', 'high');
});
add_action('admin_enqueue_scripts', function () {
    $s = get_current_screen();
    if (!$s || 'rqel_section' !== $s->post_type || 'post' !== $s->base) {
        return;
    }
    wp_enqueue_media();
    wp_enqueue_style('rqel-admin', MARSA_CORE_URL.'assets/admin.css', array(), '1.0.0');
    wp_enqueue_script('rqel-section-editor', MARSA_CORE_URL.'assets/section-editor.js', array('media-editor'), '1.0.0-f8', true);
});
function marsa_core_section_editor($post)
{
    wp_nonce_field('rqel_section_save', 'rqel_section_nonce');
    list($kind, $config, $items) = marsa_core_section_data($post->ID);
    $specs = marsa_core_section_types();
    $dictionary = array();
    foreach ($specs as $key => $def) {
        $dictionary[$key] = array($def[0],$def[1],$def[2],$def[3]);
    }
    $labels = array('Select image'=>__('Select image','marsa-core'),'Clear image'=>__('Clear image','marsa-core'),'Add item'=>__('Add item','marsa-core'),'Remove'=>__('Remove','marsa-core'),'Move up'=>__('Move up','marsa-core'),'Move down'=>__('Move down','marsa-core'),'Item'=>__('Item','marsa-core'),'Choose a section'=>__('Choose a section','marsa-core'));
    $data = array('specs' => $dictionary,'items' => $items,'layout' => $config['layout'],'labels' => $labels);
    echo '<div class="rqel-section-controls"><label>'.esc_html(__('Section type','marsa-core')).'<select name="rqel_kind" id="rqel-kind">';
    foreach ($specs as $key => $def) {
        echo '<option value="'.esc_attr($key).'" '.selected($kind, $key, false).'>'.esc_html($def[0]).'</option>';
    }echo '</select></label>';
    echo '<label>'.esc_html(__('Layout','marsa-core')).'<select name="rqel_cfg[layout]" id="rqel-layout"></select></label>';
    echo '<label>'.esc_html(__('Section heading','marsa-core')).'<input name="rqel_cfg[heading]" value="'.esc_attr($config['heading']).'"></label><label>'.esc_html(__('Introduction','marsa-core')).'<textarea rows="2" name="rqel_cfg[intro]">'.esc_textarea($config['intro']).'</textarea></label>';
    foreach (array('search' => __('Show question search','marsa-core'),'topics' => __('Show topic filter','marsa-core'),'autoplay' => __('Play slides automatically','marsa-core')) as $key => $label) {
        echo '<label data-setting="'.esc_attr($key).'"><input type="checkbox" name="rqel_cfg['.esc_attr($key).']" value="1" '.checked(!empty($config[$key]), true, false).'> '.esc_html($label).'</label>';
    }echo '</div>';
    echo '<div class="rqel-section-items" id="rqel-section-items"></div><p><button type="button" class="button" id="rqel-add-item">'.esc_html(__('Add item','marsa-core')).'</button></p><input type="hidden" name="rqel_items" id="rqel-items-json" value="'.esc_attr(wp_json_encode($items)).'"><p><code>[marsa_section id="'.absint($post->ID).'"]</code></p>';
    wp_add_inline_script('rqel-section-editor', 'window.marsaCoreSectionEditor=' . wp_json_encode($data, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ';', 'before');
}
add_action('save_post_rqel_section', function ($id) {
    if (wp_is_post_autosave($id) || wp_is_post_revision($id) || !current_user_can('manage_options') || !isset($_POST['rqel_section_nonce'],$_POST['rqel_items']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['rqel_section_nonce'])), 'rqel_section_save')) {
        return;
    }
    $type = sanitize_key(wp_unslash($_POST['rqel_kind'] ?? ''));
    $spec = marsa_core_section_types()[$type] ?? null;
    $rows = json_decode(( isset( $_POST['rqel_items'] ) && is_string( $_POST['rqel_items'] ) ? filter_var( wp_unslash( $_POST['rqel_items'] ), FILTER_CALLBACK, [ 'options' => 'marsa_core_json_input' ] ) : '' ), true);
    if (!$spec || !is_array($rows)) {
        return;
    }
    $config = map_deep( (array) wp_unslash($_POST['rqel_cfg'] ?? array()), 'sanitize_textarea_field' );
    $clean = array('heading' => marsa_core_text($config['heading'] ?? ''),'intro' => mb_substr(sanitize_textarea_field($config['intro'] ?? ''), 0, 1500),'layout' => isset($spec[2][$config['layout'] ?? '']) ? $config['layout'] : array_key_first($spec[2]),'autoplay' => !empty($config['autoplay']),'search' => !empty($config['search']),'topics' => !empty($config['topics']));
    update_post_meta($id, '_rqel_kind', $type);
    update_post_meta($id, '_rqel_section_settings', wp_slash($clean));
    update_post_meta($id, '_rqel_items', wp_slash(marsa_core_section_items($type, $rows)));
});


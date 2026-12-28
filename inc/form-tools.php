<?php
defined('ABSPATH') || exit;

/** Portable form definitions contain design and field data only. */
function marsa_core_form_definition($id) {
    $post = get_post($id);
    if (!$post || 'rqel_form' !== $post->post_type) {
        return new WP_Error('marsa_form_missing', __('Form not found.','marsa-core'));
    }
    $settings = marsa_core_settings($id);
    $settings = array_intersect_key($settings, array_flip(['button','success','unit','drafts','skin','progress']));
    $fields = marsa_core_fields($id);
    return array('format' => 'marsa-form', 'version' => array_column($fields, 'logic') ? 2 : 1, 'title' => $post->post_title, 'settings' => $settings, 'fields' => $fields);
}

function marsa_core_create_form_draft($definition) {
    if (!is_array($definition) || 'marsa-form' !== ($definition['format'] ?? '') || !in_array($definition['version'] ?? 0, [1,2], true)
        || !is_array($definition['fields'] ?? null) || count($definition['fields']) > 100) {
        return new WP_Error('marsa_form_format', __('Choose a valid Marsa form definition.','marsa-core'));
    }
    foreach ($definition['fields'] as $field) {
        if (!is_array($field) || !isset($field['id'], $field['type']) || array_filter(array_diff_key($field, ['logic'=>1]), static function ($v) { return !is_scalar($v); })) {
            return new WP_Error('marsa_form_field', __('The file contains invalid fields.','marsa-core'));
        }
    }
    $fields = marsa_core_schema($definition['fields']);
    if (in_array(false, array_column($fields, 'logic'), true) || count($fields) !== count($definition['fields'])) {
        return new WP_Error('marsa_form_fields', __('The file contains invalid fields.','marsa-core'));
    }
    $input = is_array($definition['settings'] ?? null) ? $definition['settings'] : array();
    $settings = array(
        'button' => marsa_core_text($input['button'] ?? '') ?: __('Send request','marsa-core'),
        'success' => marsa_core_text($input['success'] ?? '', 700) ?: __('Your request has been received.','marsa-core'),
        'unit' => marsa_core_text($input['unit'] ?? '', 10),
        'drafts' => !empty($input['drafts']),
        'skin' => in_array($input['skin'] ?? '', array('outline', 'filled', 'line'), true) ? $input['skin'] : 'outline',
        'progress' => in_array($input['progress'] ?? '', ['bar','segments','text'], true) ? $input['progress'] : 'bar',
        'notify' => '',
    );
    return wp_insert_post(wp_slash(array(
        'post_type' => 'rqel_form', 'post_status' => 'draft',
        'post_title' => marsa_core_text($definition['title'] ?? '') ?: __('Form','marsa-core'),
        'meta_input' => array('_rqel_fields' => $fields, '_rqel_settings' => $settings),
    )), true);
}

add_action('add_meta_boxes_rqel_form', static function () {
    add_meta_box('marsa-form-tools', __('Form tools','marsa-core'), 'marsa_core_form_tools_box', 'rqel_form', 'side');
});
function marsa_core_form_tools_box($post) {
    if ('auto-draft' === $post->post_status) {
        echo '<p>' . esc_html(__('Save your draft to copy or export it.','marsa-core')) . '</p>';
        return;
    }
    $url = wp_nonce_url(add_query_arg(array('action' => 'marsa_export_form', 'form_id' => $post->ID), admin_url('admin-post.php')), 'marsa_export_form_' . $post->ID);
    echo '<p><a class="button" href="' . esc_url($url) . '">' . esc_html(__('Export form JSON','marsa-core')) . '</a></p>';
    echo '<p><button type="submit" class="button" form="marsa-copy-saved-form">' . esc_html(__('Duplicate saved form','marsa-core')) . '</button></p>';
}
// Keep copy actions separate from the surrounding post edit form and any unsaved changes.
add_action('admin_footer-post.php', static function () {
    global $post;
    if (!$post instanceof WP_Post || 'rqel_form' !== $post->post_type || !current_user_can('manage_options')) {
        return;
    }
    echo '<form id="marsa-copy-saved-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    echo '<input type="hidden" name="action" value="marsa_copy_form"><input type="hidden" name="form_id" value="' . absint($post->ID) . '">';
    wp_nonce_field('marsa_copy_form_' . $post->ID);
    echo '</form>';
});
add_action('admin_post_marsa_export_form', static function () {
    marsa_core_manager();
    $id = absint($_GET['form_id'] ?? 0);
    check_admin_referer('marsa_export_form_' . $id);
    $data = marsa_core_form_definition($id);
    if (is_wp_error($data)) {
        wp_die(esc_html($data->get_error_message()), '', array('response' => 404));
    }
    nocache_headers();
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="marsa-form-' . $id . '.json"');
    echo wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
});
add_action('admin_post_marsa_copy_form', static function () {
    marsa_core_manager();
    if ('POST' !== (sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ))) {
        wp_die('', '', array('response' => 405));
    }
    $id = absint($_POST['form_id'] ?? 0);
    check_admin_referer('marsa_copy_form_' . $id);
    $data = marsa_core_form_definition($id);
    if (!is_wp_error($data)) {
        $data['title'] .= ' — ' . __('Copy','marsa-core');
        $data = marsa_core_create_form_draft($data);
        if (!is_wp_error($data)) {
            update_post_meta($data, '_rqel_settings', wp_slash(marsa_core_settings($id)));
        }
    }
    marsa_core_open_draft($data);
});

function marsa_core_open_draft($result) {
    if (is_wp_error($result)) {
        wp_die(esc_html($result->get_error_message()), '', array('response' => 400));
    }
    wp_safe_redirect(admin_url('post.php?post=' . absint($result) . '&action=edit'));
    exit;
}
add_action('admin_menu', static function () {
    add_submenu_page('edit.php?post_type=rqel_form', __('Import form','marsa-core'), __('Import form','marsa-core'), 'manage_options', 'marsa-import-form', 'marsa_core_form_import_page');
});
function marsa_core_form_import_page() {
    marsa_core_manager();
    echo '<div class="wrap"><h1>' . esc_html(__('Import form','marsa-core')) . '</h1><p>' . esc_html(__('Import a form definition as a new draft. Set notification recipients before publishing.','marsa-core')) . '</p>';
    echo '<form method="post" enctype="multipart/form-data" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="marsa_import_form">';
    wp_nonce_field('marsa_import_form');
    echo '<label>' . esc_html(__('Form JSON file','marsa-core')) . ' <input type="file" accept=".json,application/json" name="definition" required></label>';
    submit_button(__('Import form','marsa-core'));
    echo '</form></div>';
}
add_action('admin_post_marsa_import_form', static function () {
    marsa_core_manager();
    check_admin_referer('marsa_import_form');
    $path = isset( $_FILES['definition']['tmp_name'] ) && is_string( $_FILES['definition']['tmp_name'] )
        ? filter_var( $_FILES['definition']['tmp_name'], FILTER_VALIDATE_REGEXP, [ 'options' => [ 'regexp' => '/^[^\x00-\x1F]+$/D' ] ] ) : '';
    $status = isset( $_FILES['definition']['error'] ) ? absint( $_FILES['definition']['error'] ) : UPLOAD_ERR_NO_FILE;
    if (!is_string($path) || UPLOAD_ERR_OK !== $status || !is_uploaded_file($path) || filesize($path) > MB_IN_BYTES) {
        wp_die(esc_html(__('Choose a JSON file up to 1 MB.','marsa-core')), '', array('response' => 400));
    }
    marsa_core_open_draft(marsa_core_create_form_draft(json_decode(file_get_contents($path), true, 32)));
});

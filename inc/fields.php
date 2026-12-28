<?php

defined('ABSPATH') || exit;
require_once __DIR__.'/logic.php';
function marsa_core_catalog()
{
    return array(
        __('Contact','marsa-core') => array( 'name' => __('Full name','marsa-core'), 'email' => __('Email','marsa-core'), 'emailconfirm' => __('Email with confirmation','marsa-core'), 'phone' => __('Phone','marsa-core'), 'address' => __('Address','marsa-core'), 'country' => __('Country','marsa-core'), 'url' => __('Website','marsa-core'), 'company' => __('Company','marsa-core'), 'job' => __('Job title','marsa-core') ),
        __('Basic','marsa-core') => array( 'text' => __('Short text','marsa-core'), 'textarea' => __('Long text','marsa-core'), 'number' => __('Number','marsa-core'), 'integer' => __('Whole number','marsa-core'), 'currency' => __('Amount','marsa-core'), 'date' => __('Date','marsa-core'), 'time' => __('Time','marsa-core'), 'datetime-local' => __('Date and time','marsa-core'), 'month' => __('Month','marsa-core'), 'week' => __('Week','marsa-core'), 'daterange' => __('Date interval','marsa-core'), 'timeperiod' => __('Time interval','marsa-core'), 'mask' => __('Formatted text','marsa-core'), 'color' => __('Color','marsa-core'), 'hidden' => __('Hidden value','marsa-core') ),
        __('Choices','marsa-core') => array( 'select' => __('Dropdown','marsa-core'), 'multi' => __('Multiple select','marsa-core'), 'radio' => __('Radio buttons','marsa-core'), 'checks' => __('Checkboxes','marsa-core'), 'imagechoice' => __('Image choice','marsa-core'), 'yesno' => __('Yes or no','marsa-core'), 'chain' => __('Cascading choices','marsa-core'), 'postpick' => __('Published pages','marsa-core'), 'productpick' => __('Catalog products','marsa-core'), 'category' => __('Post categories','marsa-core') ),
        __('Survey','marsa-core') => array( 'rating' => __('Star rating','marsa-core'), 'nps' => __('Net promoter score','marsa-core'), 'range' => __('Range slider','marsa-core'), 'matrix' => __('Survey matrix','marsa-core'), 'multimatrix' => __('Multiple choice matrix','marsa-core'), 'ranking' => __('Rank choices','marsa-core'), 'repeat' => __('Repeatable table','marsa-core'), 'consent' => __('Consent','marsa-core'), 'terms' => __('Terms acceptance','marsa-core') ),
        __('Advanced','marsa-core') => array( 'file' => __('Document upload','marsa-core'), 'image' => __('Image upload','marsa-core'), 'signature' => __('Signature','marsa-core'), 'quantity' => __('Quantity','marsa-core'), 'item' => __('Priced choice','marsa-core'), 'total' => __('Quote total','marsa-core'), 'calc' => __('Calculated number','marsa-core'), 'termspick' => __('Product categories','marsa-core'), 'source' => __('Page or product context','marsa-core') ),
        __('Layout','marsa-core') => array( 'section' => __('Section heading','marsa-core'), 'info' => __('Instructions','marsa-core'), 'divider' => __('Divider','marsa-core'), 'step' => __('Page break','marsa-core') ),
    );
}
function marsa_core_types()
{
    return array_merge(...array_values(marsa_core_catalog()));
}
function marsa_core_lines($str)
{
    $lines = preg_split('/\R/u', is_string($str) ? $str : '');
    return array_values(array_unique(array_filter(array_map(function ($s) {
        return marsa_core_text($s, 350);
    }, array_slice($lines, 0, 100)), 'strlen')));
}
function marsa_core_schema($list)
{
    $fields = array();
    $types = marsa_core_types();
    foreach (array_slice(is_array($list) ? $list : array(), 0, 100) as $input) {
        if (! is_array($input) || ! isset($input['type'], $input['id'])) {
            continue;
        }
        $type = sanitize_key($input['type']);
        $id = sanitize_key($input['id']);
        if (! preg_match('/^f[a-z0-9_]{1,39}$/D', $id) || isset($fields[ $id ]) || ! isset($types[ $type ])) {
            continue;
        }
        $logic = array_key_exists('logic', $input) ? marsa_core_compile_logic($input['logic'], $fields) : [];
        if ([] !== $logic) unset($input['when'], $input['when2']);
        $source = sanitize_key($input['when'] ?? '');
        $when = isset($fields[ $source ]) && in_array($fields[ $source ]['type'], array( 'select','radio','checks','multi','imagechoice','item','consent','terms','yesno' ), true) ? $source : '';
        $second = sanitize_key($input['when2'] ?? '');
        $when2 = $when && isset($fields[$second]) && in_array($fields[$second]['type'], array('select','radio','checks','multi','imagechoice','item','consent','terms','yesno'), true) ? $second : '';
        $fields[ $id ] = array(
            'when2' => $when2, 'equals2' => marsa_core_text($input['equals2'] ?? ''),
            'join' => 'any' === ($input['join'] ?? '') ? 'any' : 'all',
            'compare' => 'ne' === ($input['compare'] ?? '') ? 'ne' : 'eq',
            'compare2' => 'ne' === ($input['compare2'] ?? '') ? 'ne' : 'eq',
            'id' => $id, 'type' => $type, 'label' => marsa_core_text($input['label'] ?? '') ?: $types[ $type ],
            'help' => marsa_core_text($input['help'] ?? '', 1000), 'placeholder' => marsa_core_text($input['placeholder'] ?? ''),
            'options' => implode("\n", marsa_core_lines($input['options'] ?? '')), 'rows' => implode("\n", marsa_core_lines($input['rows'] ?? '')),
            'required' => ! empty($input['required']), 'half' => ! empty($input['half']),
            'when' => $when, 'equals' => marsa_core_text($input['equals'] ?? ''),
            'left' => sanitize_key($input['left'] ?? ''), 'right' => sanitize_key($input['right'] ?? ''), 'operation' => in_array($input['operation'] ?? '', array('add','subtract','multiply','divide'), true) ? $input['operation'] : 'add',
            'qty' => sanitize_key($input['qty'] ?? ''),
            'min' => isset($input['min']) && is_numeric($input['min']) ? (string) floatval($input['min']) : '',
            'max' => isset($input['max']) && is_numeric($input['max']) ? (string) floatval($input['max']) : '',
        );
        if ([] !== $logic) $fields[$id]['logic'] = $logic;
    }
    return array_values($fields);
}
function marsa_core_fields($id)
{
    return marsa_core_schema(get_post_meta($id, '_rqel_fields', true));
}
function marsa_core_source($id)
{
    $post = get_post($id);
    return $id && $post && ! $post->post_password && is_post_publicly_viewable($post) ? $post : null;
}
function marsa_core_specs($field)
{
    $type = $field['type'];
    $options = array();
    if ('country' === $type) {
        $data = json_decode(file_get_contents(MARSA_CORE_DIR . 'assets/countries.json'), true);
        $lang = str_starts_with(determine_locale(), 'ar') ? 1 : 0;
        foreach ($data as $code => $pair) {
            $options[ $code ] = $pair[ $lang ];
        }
        return $options;
    }
    if (in_array($type, array( 'postpick', 'productpick' ), true)) {
        $post_type = 'productpick' === $type ? 'product' : 'page';
        if (! post_type_exists($post_type)) {
            return array();
        }
        $posts = get_posts(array( 'post_type' => $post_type, 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => 100, 'orderby' => 'title', 'order' => 'ASC' ));
        foreach ($posts as $post) {
            if ('product' === $post_type && function_exists('wc_get_product')) {
                $product = wc_get_product($post->ID);
                if (! $product || 'hidden' === $product->get_catalog_visibility()) {
                    continue;
                }
            }
            $options[ $post->ID ] = $post->post_title;
        }
        return $options;
    }
    if ('yesno' === $type) {
        return array('yes' => __('Yes','marsa-core'),'no' => __('No','marsa-core'));
    }
    if (in_array($type, array('category','termspick'), true)) {
        if ('termspick' === $type && !taxonomy_exists('product_cat')) {
            return array();
        }
        foreach (get_categories(array( 'hide_empty' => false, 'number' => 100, 'taxonomy' => 'termspick' === $type ? 'product_cat' : 'category' )) as $cat) {
            $options[ $cat->term_id ] = $cat->name;
        }
        return $options;
    }
    foreach (marsa_core_lines($field['options']) as $line) {
        $parts = explode('|', $line, 2);
        $label = trim($parts[0]);
        if ('' !== $label) {
            $options[ $label ] = $label;
        }
    }
    return $options;
}
function marsa_core_pairs($field)
{
    $result = array();
    foreach (marsa_core_lines($field['options']) as $line) {
        $pair = array_map('trim', array_pad(explode('|', $line, 2), 2, ''));
        if ('' === $pair[0] || '' === $pair[1]) {
            continue;
        }
        if ('chain' === $field['type']) {
            $result[ $pair[0] ][] = $pair[1];
        } elseif ('imagechoice' === $field['type']) {
            $result[ $pair[0] ] = esc_url($pair[1], array( 'https', 'http' ));
        } elseif (is_numeric($pair[1]) && (float) $pair[1] >= 0 && (float) $pair[1] <= 10000000) {
            $result[ $pair[0] ] = round((float) $pair[1], 2);
        }
    }
    return $result;
}
function marsa_core_parts($type)
{
    return 'name' === $type ? array( __('First name','marsa-core'), __('Last name','marsa-core') ) : array( __('Street','marsa-core'), __('City','marsa-core'), __('Region','marsa-core'), __('Postal code','marsa-core'), __('Country','marsa-core') );
}
function marsa_core_settings($id)
{
    return wp_parse_args((array) get_post_meta($id, '_rqel_settings', true), array( 'button' => __('Send request','marsa-core'), 'success' => __('Your request has been received.','marsa-core'), 'drafts' => false, 'notify' => '', 'unit' => '', 'skin' => 'outline' ));
}

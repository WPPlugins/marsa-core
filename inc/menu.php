<?php
/** Six menu entries with tabs. Every screen keeps its own address, so bookmarks still work. */
defined('ABSPATH') || exit;

/** First screen of each group => screens shown as its tabs. */
function marsa_core_menu_groups() {
    $base = 'edit.php?post_type=rqel_form';
    return array(
        $base => array(
            $base => __('Forms', 'marsa-core'),
            'marsa-start' => __('Quick start', 'marsa-core'),
            'marsa-import-form' => __('Import form', 'marsa-core'),
        ),
        'rqel-inbox' => array(
            'rqel-inbox' => __('Submissions', 'marsa-core'),
            'marsa-leads' => __('Leads', 'marsa-core'),
            'marsa-reports' => __('Form reports', 'marsa-core'),
        ),
        'marsa-data' => array(
            'marsa-data' => __('Data and privacy', 'marsa-core'),
            'marsa-protection' => __('Spam protection', 'marsa-core'),
            'marsa-agency' => \Marsa\Desk\tr(__('Agency and clients', 'marsa-core'), 'الوكالة والعملاء'),
        ),
    );
}

function marsa_core_menu_group($slug) {
    foreach (marsa_core_menu_groups() as $first => $tabs) {
        if (isset($tabs[$slug])) {
            return $first;
        }
    }
    return '';
}

function marsa_core_menu_current() {
    $screen = get_current_screen();
    if (!$screen || 'rqel_form' !== $screen->post_type) {
        return '';
    }
    $page = marsa_core_view_arg('page');
    return $page ?: ('edit' === $screen->base ? 'edit.php?post_type=rqel_form' : '');
}

/** The pages stay registered. They are only left out of the printed menu, after WordPress has checked access. */
add_action('admin_head', static function () {
    $parent = 'edit.php?post_type=rqel_form';
    remove_submenu_page($parent, 'post-new.php?post_type=rqel_form');
    foreach (marsa_core_menu_groups() as $first => $tabs) {
        foreach (array_keys($tabs) as $slug) {
            if ($slug !== $first) {
                remove_submenu_page($parent, $slug);
            }
        }
    }
});

/** Keep the group highlighted while one of its tabs is open. */
add_filter('submenu_file', static function ($file) {
    $group = marsa_core_menu_group(marsa_core_menu_current());
    return $group ?: $file;
});

add_action('all_admin_notices', static function () {
    $current = marsa_core_menu_current();
    $group = marsa_core_menu_group($current);
    if (!$group || !current_user_can('manage_options')) {
        return;
    }
    $tabs = marsa_core_menu_groups()[$group];
    if (!marsa_core_module('crm')) {
        unset($tabs['marsa-leads']);
    }
    if (!marsa_core_module('reports')) {
        unset($tabs['marsa-reports']);
    }
    echo '<nav class="nav-tab-wrapper marsa-core-tabs" style="margin:14px 20px 0 2px" aria-label="' . esc_attr($tabs[$group]) . '">';
    foreach ($tabs as $slug => $label) {
        $url = 0 === strpos($slug, 'edit.php') ? $slug : 'edit.php?post_type=rqel_form&page=' . $slug;
        echo '<a class="nav-tab' . ($slug === $current ? ' nav-tab-active' : '') . '" href="' . esc_url(admin_url($url)) . '"' . ($slug === $current ? ' aria-current="page"' : '') . '>' . esc_html($label) . '</a>';
    }
    echo '</nav>';
}, 1);

add_filter('plugin_action_links_' . plugin_basename(MARSA_CORE_DIR . 'marsa-core.php'), static function ($links) {
    if (current_user_can('manage_options')) {
        array_unshift($links, '<a href="' . esc_url(admin_url('edit.php?post_type=rqel_form&page=marsa-start')) . '">' . esc_html__('Quick start', 'marsa-core') . '</a>');
    }
    return $links;
});

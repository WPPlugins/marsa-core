<?php
/** Quick start: one screen that creates a working form and, if wanted, the page around it. */
defined('ABSPATH') || exit;

function marsa_core_start_kinds() {
    return array(
        'contact' => array(__('Contact', 'marsa-core'), __('Name, email and message.', 'marsa-core'), __('Contact us', 'marsa-core'), __('Send us a message and we will get back to you.', 'marsa-core')),
        'quote' => array(__('Request a quote', 'marsa-core'), __('Adds phone, budget and a file for the project brief.', 'marsa-core'), __('Request a quote', 'marsa-core'), __('Tell us about your project and the budget you have in mind.', 'marsa-core')),
        'booking' => array(__('Booking request', 'marsa-core'), __('Adds phone, service and a preferred date and time.', 'marsa-core'), __('Book an appointment', 'marsa-core'), __('Choose a service and a time that suits you. We will confirm by email.', 'marsa-core')),
    );
}

add_action('admin_menu', static function () {
    $title = __('Quick start', 'marsa-core');
    add_submenu_page('edit.php?post_type=rqel_form', $title, $title, 'manage_options', 'marsa-start', 'marsa_core_start_page');
});

add_action('admin_post_marsa_start', static function () {
    marsa_core_manager();
    check_admin_referer('marsa_start');
    $kinds = marsa_core_start_kinds();
    $kind = isset($_POST['kind']) ? sanitize_key(wp_unslash($_POST['kind'])) : '';
    $notify = isset($_POST['notify']) ? implode(', ', marsa_core_recipients(sanitize_text_field(wp_unslash($_POST['notify'])))) : '';
    $place = isset($_POST['place']) ? sanitize_key(wp_unslash($_POST['place'])) : 'draft';
    if (!isset($kinds[$kind])) {
        wp_die(esc_html__('Invalid settings', 'marsa-core'), '', array('response' => 400, 'back_link' => true));
    }
    $form = marsa_core_create_form_draft(array(
        'format' => 'marsa-form', 'version' => 1, 'title' => $kinds[$kind][2], 'fields' => marsa_core_presets()[$kind],
    ));
    if (is_wp_error($form)) {
        wp_die(esc_html($form->get_error_message()), '', array('response' => 400, 'back_link' => true));
    }
    $settings = marsa_core_settings($form);
    $settings['notify'] = $notify;
    update_post_meta($form, '_rqel_settings', wp_slash($settings));
    wp_publish_post($form);
    $page = 0;
    if (in_array($place, array('draft', 'publish'), true) && current_user_can('publish_pages')) {
        $page = wp_insert_post(wp_slash(array(
            'post_type' => 'page', 'post_status' => $place, 'post_title' => $kinds[$kind][2],
            'post_content' => "<!-- wp:paragraph -->\n<p>" . esc_html($kinds[$kind][3]) . "</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:marsa-core/form {\"form\":\"native/" . absint($form) . "\"} /-->",
        )));
    }
    wp_safe_redirect(add_query_arg(array('form_id' => absint($form), 'doc' => absint($page)), admin_url('edit.php?post_type=rqel_form&page=marsa-start')));
    exit;
});

function marsa_core_start_page() {
    marsa_core_manager();
    $form = absint(marsa_core_view_arg('form_id', 0));
    $page = absint(marsa_core_view_arg('doc', 0));
    if ($form && 'rqel_form' === get_post_type($form)) {
        $page = $page && 'page' === get_post_type($page) ? get_post($page) : null;
        ?>
        <div class="wrap"><h1><?php esc_html_e('Your form is ready', 'marsa-core'); ?></h1>
        <div class="card" style="max-width:720px">
            <ol style="line-height:2.1">
                <?php if ($page) : ?>
                    <li><a href="<?php echo esc_url('publish' === $page->post_status ? get_permalink($page) : get_preview_post_link($page)); ?>" target="_blank"><?php esc_html_e('Open the page and send a test request', 'marsa-core'); ?></a></li>
                    <li><a href="<?php echo esc_url(get_edit_post_link($page->ID, 'raw')); ?>"><?php echo 'publish' === $page->post_status ? esc_html__('Edit the page', 'marsa-core') : esc_html__('Edit the page, then publish it', 'marsa-core'); ?></a></li>
                <?php else : ?>
                    <li><?php esc_html_e('Paste this shortcode where the form should appear:', 'marsa-core'); ?> <code>[marsa_form id="<?php echo absint($form); ?>"]</code></li>
                <?php endif; ?>
                <li><a href="<?php echo esc_url(marsa_core_inbox_url()); ?>"><?php esc_html_e('Read the test request in Submissions', 'marsa-core'); ?></a></li>
                <li><a href="<?php echo esc_url(get_edit_post_link($form, 'raw')); ?>"><?php esc_html_e('Change the fields, button or thank-you message', 'marsa-core'); ?></a></li>
            </ol>
        </div></div>
        <?php
        return;
    }
    ?>
    <div class="wrap"><h1><?php esc_html_e('Quick start', 'marsa-core'); ?></h1>
    <div class="card" style="max-width:720px">
        <p><?php esc_html_e('Create a working form and a page for it. You can change everything afterwards.', 'marsa-core'); ?></p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('marsa_start'); ?>
            <input type="hidden" name="action" value="marsa_start">
            <fieldset><legend><strong><?php esc_html_e('What is the form for?', 'marsa-core'); ?></strong></legend>
            <?php foreach (marsa_core_start_kinds() as $key => $kind) : ?>
                <p><label><input type="radio" name="kind" value="<?php echo esc_attr($key); ?>" <?php checked('contact', $key); ?>> <strong><?php echo esc_html($kind[0]); ?></strong><br><span class="description" style="margin-inline-start:26px"><?php echo esc_html($kind[1]); ?></span></label></p>
            <?php endforeach; ?></fieldset>
            <p><label><strong><?php esc_html_e('Email new requests to', 'marsa-core'); ?></strong><br>
                <input type="text" class="regular-text" dir="ltr" name="notify" value="<?php echo esc_attr(get_option('admin_email')); ?>"></label><br>
                <span class="description"><?php esc_html_e('Requests are always saved in Submissions. Leave this empty to skip the email.', 'marsa-core'); ?></span></p>
            <fieldset><legend><strong><?php esc_html_e('Where should it appear?', 'marsa-core'); ?></strong></legend>
                <p><label><input type="radio" name="place" value="draft" checked> <?php esc_html_e('On a new draft page that I will review first', 'marsa-core'); ?></label></p>
                <p><label><input type="radio" name="place" value="publish"> <?php esc_html_e('On a new page, published now', 'marsa-core'); ?></label></p>
                <p><label><input type="radio" name="place" value="none"> <?php esc_html_e('I will place it myself', 'marsa-core'); ?></label></p>
            </fieldset>
            <?php submit_button(__('Create the form', 'marsa-core')); ?>
        </form>
    </div></div>
    <?php
}

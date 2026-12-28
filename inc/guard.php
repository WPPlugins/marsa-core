<?php
/** Form protection: fresh request keys for cached pages, and an optional Cloudflare Turnstile check. */
defined('ABSPATH') || exit;

/**
 * Hand a visitor a current request key when a cached page still carries an expired one.
 * The key only proves that the request comes from this site. Every submission is validated again on arrival.
 */
function marsa_core_fresh_key() {
    nocache_headers();
    // phpcs:disable WordPress.Security.NonceVerification.Missing -- This endpoint issues the nonce. It reads two IDs, changes nothing and returns no private data.
    $form = isset($_POST['form_id']) ? absint($_POST['form_id']) : 0;
    $product = isset($_POST['pid']) ? absint($_POST['pid']) : 0;
    // phpcs:enable WordPress.Security.NonceVerification.Missing
    if ($form && 'rqel_form' === get_post_type($form) && 'publish' === get_post_status($form)) {
        wp_send_json_success(array(
            'nonce' => wp_create_nonce('rqel_submit_' . $form),
            'revision' => marsa_core_revision(marsa_core_fields($form)),
        ));
    }
    if ($product && !is_user_logged_in() && 'product' === get_post_type($product) && 'publish' === get_post_status($product)) {
        wp_send_json_success(array('nonce' => wp_create_nonce('marsa_guest_' . $product)));
    }
    wp_send_json_error(null, 404);
}
add_action('wp_ajax_marsa_form_key', 'marsa_core_fresh_key');
add_action('wp_ajax_nopriv_marsa_form_key', 'marsa_core_fresh_key');

/** The check only works with Cloudflare's own script and verification address. Both are listed in the readme under External services. */
const MARSA_CORE_TURNSTILE_API = 'https://challenges.cloudflare.com/turnstile/v0/'; // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- An optional service that cannot be hosted locally.

/** Site and secret keys. Nothing is requested from Cloudflare until both exist and the check is switched on. */
function marsa_core_turnstile() {
    $saved = (array) get_option('marsa_turnstile', array());
    $config = array(
        'on' => !empty($saved['on']),
        'site' => defined('MARSA_TURNSTILE_SITE_KEY') ? (string) constant('MARSA_TURNSTILE_SITE_KEY') : (string) ($saved['site'] ?? ''),
        'secret' => defined('MARSA_TURNSTILE_SECRET_KEY') ? (string) constant('MARSA_TURNSTILE_SECRET_KEY') : (string) ($saved['secret'] ?? ''),
    );
    $config['ready'] = $config['on'] && '' !== $config['site'] && '' !== $config['secret'];
    return $config;
}

function marsa_core_turnstile_box() {
    $config = marsa_core_turnstile();
    if (!$config['ready'] || null !== marsa_core_view_arg('elementor-preview', null) || (defined('REST_REQUEST') && REST_REQUEST)) {
        return;
    }
    // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Cloudflare serves one current version of its widget.
    wp_enqueue_script('marsa-turnstile', MARSA_CORE_TURNSTILE_API . 'api.js?render=explicit', array(), null, array('strategy' => 'defer', 'in_footer' => true));
    echo '<div class="marsa-turnstile" data-key="' . esc_attr($config['site']) . '"></div>';
}

/** @return true|WP_Error */
function marsa_core_turnstile_check($token) {
    $config = marsa_core_turnstile();
    if (!$config['ready']) {
        return true;
    }
    if ('' === $token || strlen($token) > 2048) {
        return marsa_core_error(__('Complete the security check, then send the form again.', 'marsa-core'), 403);
    }
    $response = wp_remote_post(MARSA_CORE_TURNSTILE_API . 'siteverify', array(
        'timeout' => 8,
        'body' => array('secret' => $config['secret'], 'response' => $token),
    ));
    if (is_wp_error($response) || 500 <= (int) wp_remote_retrieve_response_code($response)) {
        // An outage at the service should not cost the site a real enquiry. The honeypot and rate limit still apply.
        return true;
    }
    $data = json_decode(wp_remote_retrieve_body($response), true);
    if (is_array($data) && !empty($data['success'])) {
        return true;
    }
    if (is_array($data) && array_intersect(array('missing-input-secret', 'invalid-input-secret'), (array) ($data['error-codes'] ?? array()))) {
        update_option('marsa_turnstile_notice', time(), false);
        return marsa_core_error(__('The security check is not set up correctly on this site. Please contact the site owner.', 'marsa-core'), 503);
    }
    return marsa_core_error(__('The security check expired or failed. Try again.', 'marsa-core'), 403);
}

add_action('admin_menu', static function () {
    $title = __('Spam protection', 'marsa-core');
    add_submenu_page('edit.php?post_type=rqel_form', $title, $title, 'manage_options', 'marsa-protection', 'marsa_core_protection_page');
});

add_action('admin_post_marsa_protection', static function () {
    marsa_core_manager();
    check_admin_referer('marsa_protection');
    $old = (array) get_option('marsa_turnstile', array());
    $site = isset($_POST['site']) ? sanitize_text_field(wp_unslash($_POST['site'])) : '';
    $secret = isset($_POST['secret']) ? sanitize_text_field(wp_unslash($_POST['secret'])) : '';
    $keep = '' === $secret && empty($_POST['forget']);
    update_option('marsa_turnstile', array(
        'on' => !empty($_POST['on']),
        'site' => preg_match('/^[\w.-]{1,100}$/D', $site) ? $site : '',
        'secret' => $keep ? (string) ($old['secret'] ?? '') : (preg_match('/^[\w.-]{1,100}$/D', $secret) ? $secret : ''),
    ), false);
    delete_option('marsa_turnstile_notice');
    wp_safe_redirect(admin_url('edit.php?post_type=rqel_form&page=marsa-protection&saved=1'));
    exit;
});

function marsa_core_protection_page() {
    marsa_core_manager();
    $config = marsa_core_turnstile();
    $locked = defined('MARSA_TURNSTILE_SECRET_KEY');
    ?>
    <div class="wrap"><h1><?php esc_html_e('Spam protection', 'marsa-core'); ?></h1>
    <?php if (null !== marsa_core_view_arg('saved', null)) : ?><div class="notice notice-success"><p><?php esc_html_e('Settings saved.', 'marsa-core'); ?></p></div><?php endif; ?>
    <?php if (get_option('marsa_turnstile_notice')) : ?><div class="notice notice-error"><p><?php esc_html_e('Cloudflare rejected the secret key. Copy both keys again from the same widget.', 'marsa-core'); ?></p></div><?php endif; ?>
    <?php if ($config['on'] && !$config['ready']) : ?><div class="notice notice-warning"><p><?php esc_html_e('The check stays off until both keys are saved.', 'marsa-core'); ?></p></div><?php endif; ?>
    <div class="card" style="max-width:720px">
        <h2><?php esc_html_e('Always on', 'marsa-core'); ?></h2>
        <p><?php esc_html_e('Every form has a hidden trap field, a request key that renews itself on cached pages, and a limit of 30 attempts a minute for each visitor and form.', 'marsa-core'); ?></p>
    </div>
    <div class="card" style="max-width:720px">
        <h2>Cloudflare Turnstile</h2>
        <p><?php esc_html_e('Optional. Most visitors see nothing. Some are asked to tick a box. When it is on, pages with a form load a script from Cloudflare, and Cloudflare receives the visitor\'s IP address and browser details. Mention this in your privacy policy.', 'marsa-core'); ?></p>
        <p><?php esc_html_e('To get free keys, open Turnstile in your Cloudflare account, add a widget for this domain and copy both keys here. The plugin readme links to the terms and privacy policy.', 'marsa-core'); ?></p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('marsa_protection'); ?>
            <input type="hidden" name="action" value="marsa_protection">
            <p><label><input type="checkbox" name="on" value="1" <?php checked($config['on']); ?>> <?php esc_html_e('Check every Marsa form with Turnstile', 'marsa-core'); ?></label></p>
            <p><label><?php esc_html_e('Site key', 'marsa-core'); ?><br><input type="text" class="regular-text" dir="ltr" name="site" autocomplete="off" value="<?php echo esc_attr($config['site']); ?>" <?php disabled(defined('MARSA_TURNSTILE_SITE_KEY')); ?>></label></p>
            <p><label><?php esc_html_e('Secret key', 'marsa-core'); ?><br><input type="password" class="regular-text" dir="ltr" name="secret" autocomplete="new-password" placeholder="<?php echo '' !== $config['secret'] ? '••••••••' : ''; ?>" <?php disabled($locked); ?>></label></p>
            <?php if ('' !== $config['secret'] && !$locked) : ?><p><label><input type="checkbox" name="forget" value="1"> <?php esc_html_e('Delete the saved secret key', 'marsa-core'); ?></label></p><?php endif; ?>
            <?php submit_button(); ?>
        </form>
    </div></div>
    <?php
}

/** Stock alert forms post without a script. Renew their key just before sending when a page cache made it stale. */
add_action('wp_enqueue_scripts', static function () {
    if (!is_user_logged_in() && function_exists('is_product') && is_product()) {
        wp_register_script('marsa-fresh', MARSA_CORE_URL . 'assets/fresh.js', array(), '1.0.0', true);
    }
});

<?php
/** Suggested privacy policy wording and the owner's choice about data left behind after deletion. */
defined('ABSPATH') || exit;

add_action('admin_init', static function () {
    if (!function_exists('wp_add_privacy_policy_content')) {
        return;
    }
    $days = absint(get_option('marsa_retention', 0));
    $text = array(
        __('When you send a form on this site, we store the answers and files you submit, the time, and the page you sent them from. We use them to answer your request.', 'marsa-core'),
        /* translators: %s: number of days. */
        $days ? sprintf(__('We delete these entries automatically. Days we keep them: %s.', 'marsa-core'), number_format_i18n($days))
            : __('We keep these entries until we delete them. [Add how long you keep them.]', 'marsa-core'),
        __('To limit spam, we keep a scrambled code made from your IP address for up to one hour. We do not store the address itself.', 'marsa-core'),
        __('If you save a form draft, your answers stay in your browser tab for up to 24 hours. If you save it to your account, they stay on this site until the draft expires.', 'marsa-core'),
    );
    if (marsa_core_turnstile()['ready']) {
        $text[] = __('Our forms use Cloudflare Turnstile to tell people from automated programs. Cloudflare receives your IP address and technical details about your browser. Its privacy policy explains how the data is used.', 'marsa-core');
    }
    if (marsa_core_module('delivery')) {
        $text[] = __('[If you connected Google Sheets, Telegram, WhatsApp, Mailchimp, HubSpot or your own webhook to a form, say which answers you send there and why.]', 'marsa-core');
    }
    if (class_exists('WooCommerce')) {
        $text[] = __('Wishlist, comparison and recently viewed products are kept in your browser. If you ask for a stock alert, we keep your email address until the alert is sent or expires after 30 days.', 'marsa-core');
    }
    wp_add_privacy_policy_content('Marsa Core', '<p>' . implode('</p><p>', array_map('esc_html', $text)) . '</p>');
}, 20);

add_action('admin_post_marsa_leftovers', static function () {
    marsa_core_manager();
    check_admin_referer('marsa_leftovers');
    if (empty($_POST['remove'])) {
        delete_option('marsa_delete_everything');
    } else {
        update_option('marsa_delete_everything', 'yes', false);
    }
    wp_safe_redirect(admin_url('edit.php?post_type=rqel_form&page=marsa-data&saved=1'));
    exit;
});

function marsa_core_leftovers_card() {
    ?>
    <div class="card" style="max-width:720px">
        <h2><?php esc_html_e('When Marsa Core is deleted', 'marsa-core'); ?></h2>
        <p><?php esc_html_e('Your forms, entries and settings stay in the database, so nothing is lost if you install the plugin again.', 'marsa-core'); ?></p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('marsa_leftovers'); ?>
            <input type="hidden" name="action" value="marsa_leftovers">
            <p><label><input type="checkbox" name="remove" value="1" <?php checked('yes', get_option('marsa_delete_everything')); ?>> <?php esc_html_e('Delete all forms, entries, files, sections and Marsa Core settings together with the plugin. This cannot be undone.', 'marsa-core'); ?></label></p>
            <p class="description"><?php esc_html_e('This applies when you choose Delete on the Plugins screen, not when you deactivate. Pages, products and orders are not touched.', 'marsa-core'); ?></p>
            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}

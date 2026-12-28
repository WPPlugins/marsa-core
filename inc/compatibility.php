<?php
defined('ABSPATH') || exit;

/**
 * Keep existing post IDs, submission IDs and editor documents in place. During
 * a side-by-side switch the older plugin remains the single submission handler.
 */
function marsa_core_public_embeds($legacy) {
    add_action('init', static function () use ($legacy) {
        global $shortcode_tags;
        foreach (array('form', 'section') as $kind) {
            if (isset($shortcode_tags['riwaqo_' . $kind])) {
                add_shortcode('marsa_' . $kind, $shortcode_tags['riwaqo_' . $kind]);
            }

            $is_form = 'form' === $kind;
            $legacy_script = $is_form ? 'rqel-block' : 'rqel-section-block';
            $script = 'marsa-core-' . $kind . '-block';
            $deps = array('wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render');
            if ($legacy) {
                // Load the legacy editor definition first; never register an editor block twice.
                $deps[] = $legacy_script;
            }
            wp_register_script($script, MARSA_CORE_URL . 'assets/' . ($is_form ? 'block.js' : 'section-block.js'), $deps, '1.0.0-marsa1', true);
            $renderer = $is_form
                ? ($legacy ? 'rqel_embed' : 'marsa_core_embed')
                : ($legacy ? 'rqel_saved_section' : 'marsa_core_saved_section');
            $settings = array(
                'api_version' => 3,
                'title' => $is_form ? marsa_core_form_title() : __('Marsa Section','marsa-core'),
                'category' => $is_form ? 'widgets' : 'design',
                'editor_script' => $script,
                'attributes' => array($kind => $is_form ? array('type' => 'string', 'default' => '') : array('type' => 'integer', 'default' => 0)),
                'render_callback' => static function ($attributes) use ($renderer, $kind, $is_form) {
                    $html = $renderer($is_form ? sanitize_text_field($attributes[$kind] ?? '') : absint($attributes[$kind] ?? 0));
                    return wp_kses((string) $html, marsa_core_allowed_html());
                },
            );
            register_block_type('marsa-core/' . $kind, $settings);
            if (!$legacy) {
                $settings['supports'] = array('inserter' => false);
                register_block_type('riwaqo-elements/' . $kind, $settings);
            }
        }
    }, 20);

    add_action('enqueue_block_editor_assets', static function () use ($legacy) {
        $forms = $legacy ? rqel_form_choices() : marsa_core_form_choices();
        $sections = $legacy ? rqel_section_choices() : marsa_core_section_choices();
        wp_localize_script('marsa-core-form-block', 'marsaCoreFormBlock', array('title' => marsa_core_form_title(), 'choose' => __('Choose a form','marsa-core'), 'forms' => $forms));
        wp_localize_script('marsa-core-section-block', 'marsaCoreSectionBlock', array('title' => __('Marsa Section','marsa-core'), 'choose' => __('Choose a section','marsa-core'), 'items' => $sections));
    });

    add_action('elementor/widgets/register', static function ($manager) use ($legacy) {
        if ($legacy) {
            require_once MARSA_CORE_DIR . 'inc/legacy-bridge-widgets.php';
            $manager->register(new Marsa_Core_Transition_Form_Widget());
            foreach (array_keys(rqel_section_types()) as $kind) {
                $manager->register(new Marsa_Core_Transition_Section_Widget(array(), null, $kind));
            }
            return;
        }
        require_once MARSA_CORE_DIR . 'inc/widget.php';
        require_once MARSA_CORE_DIR . 'inc/section-widget.php';
        require_once MARSA_CORE_DIR . 'inc/legacy-widgets.php';
        $manager->register(new Marsa_Core_Form_Widget());
        $manager->register(new Marsa_Core_Legacy_Form_Widget());
        foreach (array_keys(marsa_core_section_types()) as $kind) {
            $manager->register(new Marsa_Core_Section_Widget(array(), null, $kind));
            $manager->register(new Marsa_Core_Legacy_Section_Widget(array(), null, $kind));
        }
    }, 20);
}

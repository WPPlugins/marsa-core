<?php
defined('ABSPATH') || exit;
add_action('add_meta_boxes_rqel_form', function () {
    add_meta_box('marsa_core_builder', __('Field studio','marsa-core'), 'marsa_core_builder', 'rqel_form', 'normal', 'high');
    add_meta_box('marsa_core_delivery', __('Delivery and appearance','marsa-core'), 'marsa_core_delivery', 'rqel_form', 'side');
});
function marsa_core_presets()
{
    $name = array( 'type' => 'name', 'id' => 'fname', 'label' => __('Full name','marsa-core'), 'required' => true );
    $email = array( 'type' => 'email', 'id' => 'femail', 'label' => __('Email','marsa-core'), 'required' => true );
    $message = array( 'type' => 'textarea', 'id' => 'fmessage', 'label' => __('Message','marsa-core'), 'required' => true );
    $source = array( 'type' => 'source', 'id' => 'fsource', 'label' => __('Page or product context','marsa-core') );
    $phone = array( 'type' => 'phone', 'id' => 'fphone', 'label' => __('Phone','marsa-core') );
    $when = array('type' => 'datetime-local', 'id' => 'fwhen', 'label' => __('Preferred date and time','marsa-core'), 'required' => true);
    $service = array('type' => 'text', 'id' => 'fservice', 'label' => __('Requested service','marsa-core'), 'required' => true);
    $terms = array('type' => 'consent', 'id' => 'foptin', 'label' => __('I agree to receive the newsletter.','marsa-core'), 'required' => true);
    return marsa_core_logic_presets($email,$phone) + array(
        'contact' => array( $name, $email, $message ),
        'quote' => array( $name, $email, $phone, array( 'type' => 'currency','id' => 'fbudget','label' => __('Budget','marsa-core') ), $message, array('type' => 'file','id' => 'fbrief','label' => __('Project brief','marsa-core')), $source ),
        'product' => array( $name, $email, array('type' => 'quantity','id' => 'fquantity','label' => __('Quantity','marsa-core')), $message, $source ),
        'booking' => array($name, $email, $phone, $service, $when, $message),
        'appointment' => array($name, $email, $phone, $when, $message),
        'application' => array($name, $email, array('type' => 'text', 'id' => 'frole', 'label' => __('Position','marsa-core'), 'required' => true), array('type' => 'file', 'id' => 'fresume', 'label' => __('Résumé','marsa-core'), 'required' => true), $message),
        'feedback' => array(array('type' => 'rating', 'id' => 'frating', 'label' => __('Star rating','marsa-core'), 'required' => true), $message, $email),
        'newsletter' => array($email, $terms),
        'consultation' => array($name, $email, $service, $phone, $message),
        'lead' => array($name, $email, array('type' => 'step', 'id' => 'fstep', 'label' => __('Project details','marsa-core')), $service, $message),
        'survey' => array( array('type' => 'nps','id' => 'fscore','label' => __('How likely are you to recommend us?','marsa-core'),'required' => true), $message ),
    );
}
function marsa_core_builder($post)
{
    wp_nonce_field('rqel_builder_save', 'rqel_builder_nonce');
    $fields = marsa_core_fields($post->ID);
    $groups = array();
    foreach (marsa_core_catalog() as $group => $types) {
        $groups[ $group ] = $types;
    }
    $labels = array( 'Match rules'=>__('Match rules','marsa-core'),'All rules'=>__('All rules','marsa-core'),'Any rule'=>__('Any rule','marsa-core'),'Comparison'=>__('Comparison','marsa-core'),'Equals'=>__('Equals','marsa-core'),'Does not equal'=>__('Does not equal','marsa-core'),'Second field'=>__('Second field','marsa-core'),'Second value'=>__('Second value','marsa-core'),'Second comparison'=>__('Second comparison','marsa-core'),'Add field'=>__('Add field','marsa-core'),'Field label'=>__('Field label','marsa-core'),'Help text'=>__('Help text','marsa-core'),'Placeholder or default'=>__('Placeholder or default','marsa-core'),'Required'=>__('Required','marsa-core'),'Half width'=>__('Half width','marsa-core'),'Move up'=>__('Move up','marsa-core'),'Move down'=>__('Move down','marsa-core'),'Duplicate'=>__('Duplicate','marsa-core'),'Remove'=>__('Remove','marsa-core'),'Options, one per line'=>__('Options, one per line','marsa-core'),'Rows or column headings, one per line'=>__('Rows or column headings, one per line','marsa-core'),'Minimum'=>__('Minimum','marsa-core'),'Maximum'=>__('Maximum','marsa-core'),'Show when'=>__('Show when','marsa-core'),'Always visible'=>__('Always visible','marsa-core'),'Matches value'=>__('Matches value','marsa-core'),'Quantity field'=>__('Quantity field','marsa-core'),'One unit'=>__('One unit','marsa-core'),'Label | image URL'=>__('Label | image URL','marsa-core'),'Group | option'=>__('Group | option','marsa-core'),'Item | unit price'=>__('Item | unit price','marsa-core'),'Add choices first'=>__('Add choices first','marsa-core'),'Choose a field'=>__('Choose a field','marsa-core'),'Replace current fields with this template?'=>__('Replace current fields with this template?','marsa-core'),'First option'=>__('First option','marsa-core'),'Second option'=>__('Second option','marsa-core'),'Question'=>__('Question','marsa-core'),'Item'=>__('Item','marsa-core'),'Select an earlier choice field'=>__('Select an earlier choice field','marsa-core'),'Use 1 for checked consent'=>__('Use 1 for checked consent','marsa-core'),'Keep at least one input field.'=>__('Keep at least one input field.','marsa-core'),'First number'=>__('First number','marsa-core'),'Second number'=>__('Second number','marsa-core'),'Operation'=>__('Operation','marsa-core'),'Add'=>__('Add','marsa-core'),'Subtract'=>__('Subtract','marsa-core'),'Multiply'=>__('Multiply','marsa-core'),'Divide'=>__('Divide','marsa-core'),'Use # for a digit, A for a letter'=>__('Use # for a digit, A for a letter','marsa-core'),'Enter a choice value, yes/no, or 1 for consent'=>__('Enter a choice value, yes/no, or 1 for consent','marsa-core') );
    $labels = array_merge($labels, ['Conditional logic'=>__('Conditional logic','marsa-core'), 'Add condition'=>__('Add condition','marsa-core'), 'Add alternative group'=>__('Add alternative group','marsa-core'), 'Any group can match. Each group supports up to eight conditions.'=>__('Any group can match. Each group supports up to eight conditions.','marsa-core'), 'Apply when'=>__('Apply when','marsa-core'), 'All conditions'=>__('All conditions','marsa-core'), 'Any condition'=>__('Any condition','marsa-core'), 'Condition source'=>__('Condition source','marsa-core'), 'Remove condition'=>__('Remove condition','marsa-core'), 'Remove group'=>__('Remove group','marsa-core'), 'OR'=>__('OR','marsa-core'), 'Group'=>__('Group','marsa-core'), 'Value'=>__('Value','marsa-core'), 'Contains'=>__('Contains','marsa-core'), 'Starts with'=>__('Starts with','marsa-core'), 'Ends with'=>__('Ends with','marsa-core'), 'Greater than'=>__('Greater than','marsa-core'), 'At least'=>__('At least','marsa-core'), 'Less than'=>__('Less than','marsa-core'), 'At most'=>__('At most','marsa-core'), 'After'=>__('After','marsa-core'), 'On or after'=>__('On or after','marsa-core'), 'Before'=>__('Before','marsa-core'), 'On or before'=>__('On or before','marsa-core'), 'Is empty'=>__('Is empty','marsa-core'), 'Has a value'=>__('Has a value','marsa-core'), 'Missing field'=>__('Missing field','marsa-core'), 'Missing option'=>__('Missing option','marsa-core'), 'No conditions'=>__('No conditions','marsa-core'), 'Checked'=>__('Checked','marsa-core'), 'Yes'=>__('Yes','marsa-core'), 'No'=>__('No','marsa-core'), 'Conditions'=>__('Conditions','marsa-core'), 'Review the marked conditions before saving. Use an earlier field and a valid value.'=>__('Review the marked conditions before saving. Use an earlier field and a valid value.','marsa-core'), 'The fields and delivery rules could not be saved. Review the conditions and try again.'=>__('The fields and delivery rules could not be saved. Review the conditions and try again.','marsa-core'), 'First matching group wins. Remove all conditions to disable this route.'=>__('First matching group wins. Remove all conditions to disable this route.','marsa-core'), 'Confirmation for this route'=>__('Confirmation for this route','marsa-core'), 'Add a supported field first.'=>__('Add a supported field first.','marsa-core'), 'Choose an option'=>__('Choose an option','marsa-core'), 'Project planner'=>__('Project planner','marsa-core'), 'Project type'=>__('Project type','marsa-core'), 'Online store'=>__('Online store','marsa-core'), 'Service website'=>__('Service website','marsa-core'), 'Urgent delivery'=>__('Urgent delivery','marsa-core'), 'Launch date'=>__('Launch date','marsa-core'), 'Project scope'=>__('Project scope','marsa-core'), 'Number of products'=>__('Number of products','marsa-core'), 'Project requirements'=>__('Project requirements','marsa-core'), 'How can we contact you?'=>__('How can we contact you?','marsa-core'), 'Priority project details'=>__('Priority project details','marsa-core'), 'Order volume'=>__('Order volume','marsa-core'), 'Wholesale enquiry'=>__('Wholesale enquiry','marsa-core'), 'Customer type'=>__('Customer type','marsa-core'), 'Business'=>__('Business','marsa-core'), 'Individual'=>__('Individual','marsa-core'), 'Trade name'=>__('Trade name','marsa-core'), 'Extra details'=>__('Extra details','marsa-core'), 'Training request'=>__('Training request','marsa-core'), 'Participants'=>__('Participants','marsa-core'), 'Training format'=>__('Training format','marsa-core'), 'On site'=>__('On site','marsa-core'), 'Remote'=>__('Remote','marsa-core'), 'Training location'=>__('Training location','marsa-core'), 'Group requirements'=>__('Group requirements','marsa-core')]);
    $data = array( 'logicTypes'=>marsa_core_logic_types(), 'catalog' => $groups, 'fields' => $fields, 'templates' => marsa_core_presets(), 'strings' => $labels );
    ?>
	<div id="rqel-builder" class="rqel-workbench">
		<aside><label for="rqel-search"><strong><?php echo esc_html(__('Field library','marsa-core')); ?></strong></label><input id="rqel-search" type="search" placeholder="<?php echo esc_attr(__('Find a field','marsa-core')); ?>"><div id="rqel-palette"></div></aside>
		<section><div class="rqel-template"><label for="rqel-template"><?php echo esc_html(__('Start with a template','marsa-core')); ?></label> <select id="rqel-template"><option value="">—</option><?php foreach (array('planner'=>__('Project planner','marsa-core'),'trade'=>__('Wholesale enquiry','marsa-core'),'training'=>__('Training request','marsa-core'),'contact' => __('Contact','marsa-core'),'quote' => __('Request a quote','marsa-core'),'product' => __('Product enquiry','marsa-core'),'survey' => __('Survey','marsa-core'),'booking' => __('Booking request','marsa-core'),'appointment' => __('Appointment request','marsa-core'),'application' => __('Job application','marsa-core'),'feedback' => __('Customer feedback','marsa-core'),'newsletter' => __('Newsletter','marsa-core'),'consultation' => __('Consultation request','marsa-core'),'lead' => __('Multi-step enquiry','marsa-core')) as $key => $label) {
		    echo '<option value="'.esc_attr($key).'">'.esc_html($label).'</option>';
		} ?></select></div><div id="rqel-canvas"></div></section>
	</div>
	<input type="hidden" name="rqel_schema_json" id="rqel-schema" value="<?php echo esc_attr(wp_json_encode($fields)); ?>">
	<?php
    // The builder script prints in the footer, after this box has rendered.
    wp_add_inline_script('rqel-builder', 'window.marsaCoreBuilder=' . wp_json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';', 'before');
}
function marsa_core_delivery($post)
{
    $settings = marsa_core_settings($post->ID);
    foreach (array( 'button' => __('Submit button','marsa-core'), 'success' => __('Confirmation message','marsa-core'), 'notify' => __('Notification email (optional)','marsa-core'), 'unit' => __('Quote currency label','marsa-core') ) as $key => $label) {
        echo '<p><label>'.esc_html($label).'<input class="widefat" type="'.('notify' === $key ? 'email' : 'text').'" name="rqel_setting['.esc_attr($key).']" value="'.esc_attr($settings[$key]).'"></label></p>';
    }
    echo '<label>'.esc_html(__('Field style','marsa-core')).' <select name="rqel_setting[skin]">';
    foreach (array('outline' => __('Outline','marsa-core'),'filled' => __('Soft fill','marsa-core'),'line' => __('Underline','marsa-core')) as $key => $label) {
        echo '<option value="'.esc_attr($key).'" '.selected($settings['skin'], $key, false).'>'.esc_html($label).'</option>';
    }
    echo '</select></label><p><code>[marsa_form id="'.absint($post->ID).'"]</code></p>';
    echo '<p><label><input type="checkbox" name="rqel_setting[drafts]" value="1" '.checked(!empty($settings['drafts']), true, false).'> '.esc_html(__('Allow manual drafts in this tab','marsa-core')).'</label></p>';
    echo '<p><label>'.esc_html(__('Step indicator','marsa-core')).' <select name="rqel_setting[progress]">';
    foreach (['bar'=>__('Progress bar','marsa-core'),'segments'=>__('Segments','marsa-core'),'text'=>__('Text only','marsa-core')] as $key=>$label) {
        echo '<option value="'.esc_attr($key).'" '.selected($settings['progress'] ?? 'bar', $key, false).'>'.esc_html($label).'</option>';
    }
    echo '</select></label></p>';
    $rules = array_merge(array($settings['route'] ?? array()), (array) ($settings['more_routes'] ?? array()));
    $pages = get_pages(array('post_status'=>'publish','sort_column'=>'post_title'));
    ?>
    <fieldset class="ms-routing">
        <legend><strong><?php echo esc_html(__('Conditional delivery','marsa-core')); ?></strong></legend>
        <p><?php echo esc_html(__('First matching group wins. Remove all conditions to disable this route.','marsa-core')); ?></p>
        <?php for ($i=0;$i<5;$i++) :
            $route = (array) ($rules[$i] ?? array());
            $prefix = $i ? 'rqel_setting[more_routes]['.($i-1).']' : 'rqel_setting[route]'; ?>
            <details>
                <?php
                $groups = $route['logic'] ?? [];
                if (!$groups && !empty($route['field'])) {
                    $groups = [['mode'=>'all','rules'=>[['source'=>$route['field'],'op'=>'eq','value'=>$route['value'] ?? '']]]];
                }
                ?>
                <summary><?php echo esc_html(__('Rule','marsa-core').' '.($i+1)); ?> <span></span></summary>
                <input type="hidden" data-ms-logic name="<?php echo esc_attr($prefix.'[logic_json]'); ?>" value="<?php echo esc_attr(wp_json_encode($groups)); ?>">
                <div class="ms-route-editor"></div>
                <p><label><?php echo esc_html(__('Confirmation for this route','marsa-core')); ?><textarea rows="3" maxlength="700" class="widefat" name="<?php echo esc_attr($prefix.'[message]'); ?>"><?php echo esc_textarea($route['message'] ?? ''); ?></textarea></label></p>
                <p><label><?php echo esc_html(__('Alternative notification email','marsa-core')); ?><input type="email" multiple class="widefat" name="<?php echo esc_attr($prefix.'[mail]'); ?>" value="<?php echo esc_attr($route['mail'] ?? ''); ?>"></label>
                    <small><?php echo esc_html(__('Up to three recipients, separated by commas.','marsa-core')); ?></small>
                </p>
                <p><label><?php echo esc_html(__('Thank-you page','marsa-core')); ?>
                    <select class="widefat" name="<?php echo esc_attr($prefix.'[page]'); ?>">
                        <option value="0">—</option>
                        <?php foreach ($pages as $page) :
                            if ($page->post_password) { continue; } ?>
                            <option value="<?php echo absint($page->ID); ?>" <?php selected($route['page'] ?? 0, $page->ID); ?>><?php echo esc_html($page->post_title.' #'.$page->ID); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label></p>
            </details>
        <?php endfor; ?>

    </fieldset>
    <?php
    if ('publish' === $post->post_status) {
        $url = wp_nonce_url(admin_url('admin-post.php?action=rqel_preview&form_id='.absint($post->ID)), 'rqel_preview');
        echo '<a class="button" target="_blank" rel="noopener" href="'.esc_url($url).'">'.esc_html(__('Preview saved form','marsa-core')).'</a>';
    }
}
add_action('save_post_rqel_form', function ($id) {
    if (wp_is_post_revision($id) || wp_is_post_autosave($id) || ! current_user_can('manage_options') || ! isset($_POST['rqel_builder_nonce'], $_POST['rqel_schema_json']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['rqel_builder_nonce'])), 'rqel_builder_save')) {
        return;
    }
    $fields = json_decode(( isset( $_POST['rqel_schema_json'] ) && is_string( $_POST['rqel_schema_json'] ) ? filter_var( wp_unslash( $_POST['rqel_schema_json'] ), FILTER_CALLBACK, [ 'options' => 'marsa_core_json_input' ] ) : '' ), true);
    if (! is_array($fields)) {
        return;
    }
    $schema = marsa_core_schema($fields);
    $invalid = static function () {
        add_filter('redirect_post_location', static function($url) {
            return add_query_arg('marsa_logic_error', 1, $url);
        });
    };
    if (count($fields)!==count($schema) || in_array(false, array_column($schema,'logic'), true)) return $invalid();
    // Structured options include multiline messages and route arrays. Validate each field below.
    if ( isset( $_POST['rqel_setting'] ) && ! is_array( $_POST['rqel_setting'] ) ) {
        return $invalid();
    }
    $input = isset( $_POST['rqel_setting'] ) ? map_deep( wp_unslash( $_POST['rqel_setting'] ), 'sanitize_textarea_field' ) : array();
    $settings = array( 'drafts' => !empty($input['drafts']), 'button' => marsa_core_text($input['button'] ?? '') ?: __('Send request','marsa-core'), 'success' => marsa_core_text($input['success'] ?? '', 700) ?: __('Your request has been received.','marsa-core'), 'notify' => sanitize_email($input['notify'] ?? ''), 'unit' => marsa_core_text($input['unit'] ?? '', 10), 'skin' => in_array($input['skin'] ?? '', array('outline','filled','line'), true) ? $input['skin'] : 'outline' );
    $settings['progress'] = in_array($input['progress'] ?? '', ['bar','segments','text'], true) ? $input['progress'] : 'bar';
    $indexed = array_column($schema, null, 'id');
    $more = (array) ($input['more_routes'] ?? array());
    for ($i=0;$i<5;$i++) {
        $route = (array) ($i ? ($more[$i-1] ?? array()) : ($input['route'] ?? array()));
        $key = sanitize_key($route['field'] ?? '');
        $value = marsa_core_text($route['value'] ?? '');
        $rule = array();
        if (isset($route['logic_json'])) {
            $groups = is_string($route['logic_json']) ? marsa_core_compile_logic(json_decode($route['logic_json'], true), $indexed) : false;
            if (false === $groups) return $invalid();
            $message = marsa_core_text($route['message'] ?? '',700);
            $recipients = marsa_core_recipients($route['mail'] ?? '');
            $page_id = absint($route['page'] ?? 0);
            if ($groups && ($recipients || $page_id || '' !== $message)) {
                $rule = ['logic'=>$groups,'mail'=>implode(', ', $recipients),'page'=>$page_id,'message'=>$message];
            }
        } elseif ('' !== $value && isset($indexed[$key]) && in_array($indexed[$key]['type'], array('select','radio','multi','checks','imagechoice','item','yesno'), true)) {
            $recipients = marsa_core_recipients($route['mail'] ?? '');
            $page_id = absint($route['page'] ?? 0);
            if ($recipients || $page_id) {
                $rule = array('field'=>$key, 'value'=>$value, 'mail'=>implode(', ', $recipients), 'page'=>$page_id);
            }
        }
        if ($i) { $settings['more_routes'][] = $rule; }
        elseif ($rule) { $settings['route'] = $rule; }
    }
    update_post_meta($id, '_rqel_fields', wp_slash($schema));
    update_post_meta($id, '_rqel_settings', wp_slash($settings));
});
add_action('admin_enqueue_scripts', function () {
    $s = get_current_screen();
    if ($s && 'rqel_form' === $s->post_type) {
        wp_enqueue_style('rqel-admin', MARSA_CORE_URL.'assets/admin.css', array(), '1.0.0-f7');
        if ('post' === $s->base) {
            wp_enqueue_script('rqel-builder', MARSA_CORE_URL.'assets/builder.js', array(), '1.0.0-f8', true);
        }
    }
});

add_action('admin_notices', static function() {
    if (( null !== marsa_core_view_arg( 'marsa_logic_error', null ) ) && 'rqel_form' === get_current_screen()->post_type && current_user_can('manage_options')) {
        echo '<div class="notice notice-error"><p>'.esc_html(__('The fields and delivery rules could not be saved. Review the conditions and try again.','marsa-core')).'</p></div>';
    }
});

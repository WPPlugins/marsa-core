<?php

defined('ABSPATH') || exit;
function marsa_core_front_assets()
{
    wp_enqueue_style('rqel-front', MARSA_CORE_URL.'assets/forms.css', array(), '1.0.0-form10');
    wp_enqueue_script('rqel-front', MARSA_CORE_URL.'assets/forms.js', array(), '1.0.0-form10', true);
}
add_action('wp_enqueue_scripts', function () {
    if (marsa_core_has_embed('form')) {
        marsa_core_front_assets();
    }
});
function marsa_core_context_key($form, $source)
{
    return wp_hash('rqel-context-'.$form.'-'.$source);
}
function marsa_core_revision($fields)
{
    return substr(hash('sha256', wp_json_encode($fields)), 0, 20);
}
function marsa_core_options_html($options, $empty = true)
{
    if ($empty) {
        echo '<option value="">'.esc_html(__('Choose an option','marsa-core')).'</option>';
    }
    foreach ($options as $value => $label) {
        echo '<option value="'.esc_attr($value).'">'.esc_html($label).'</option>';
    }
}
function marsa_core_field_html($f, $prefix, $settings)
{
    $t = $f['type'];
    $key = $f['id'];
    $id = $prefix.'-'.$key;
    $name = 'values['.$key.']';
    if ('hidden' === $t || 'source' === $t) {
        return;
    }
    if ('section' === $t || 'info' === $t || 'divider' === $t) {
        echo '<div class="rqel-wide">';
        if ('divider' === $t) {
            echo '<hr>';
        } else {
            echo 'section' === $t ? '<h3>'.esc_html($f['label']).'</h3>' : '<strong>'.esc_html($f['label']).'</strong>';
        }
        if ($f['help']) {
            echo '<p>'.esc_html($f['help']).'</p>';
        } echo '</div>';
        return;
    }
    $required = $f['required'] ? ' required' : '';
    $described = $f['help'] ? ' aria-describedby="'.esc_attr($id.'-help').'"' : '';
    $attrs = ' id="'.esc_attr($id).'" name="'.esc_attr($name).'"'.$required.$described;
    $placeholder = ' placeholder="'.esc_attr($f['placeholder']).'"';
    $multi = in_array($t, array('name','address','radio','checks','imagechoice','rating','nps','chain','matrix','ranking','repeat','signature','daterange','timeperiod','emailconfirm','multimatrix','yesno'), true);
    echo '<div class="rqel-field '.($f['half'] ? 'rqel-half' : 'rqel-wide').'" data-key="'.esc_attr($key).'" data-type="'.esc_attr($t).'"';
    marsa_core_rule_attributes($f);
    echo ' data-required="'.($required ? '1' : '0').'">';
    if ($multi) { echo '<fieldset'; if ($f['help']) echo ' aria-describedby="'.esc_attr($id.'-help').'"'; echo '><legend>'; } else { echo '<label for="'.esc_attr($id).'">'; }
    echo esc_html($f['label']);
    if ($required) {
        echo ' <span aria-hidden="true">∗</span><span class="rqel-sr">'.esc_html(__('Required','marsa-core')).'</span>';
    }
    echo $multi ? '</legend>' : '</label>';
    if ($f['help']) {
        echo '<p class="rqel-hint" id="'.esc_attr($id.'-help').'">'.esc_html($f['help']).'</p>';
    }
    if ('textarea' === $t) {
        echo '<textarea'.$attrs.$placeholder.' rows="4" maxlength="8000"></textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Composite attribute literals. IDs, values, hints and constraints escaped individually above.
    } elseif (in_array($t, array('daterange','timeperiod','emailconfirm'), true)) {
        $parts = 'emailconfirm' === $t ? array(__('Email','marsa-core'),__('Confirm email','marsa-core')) : array(__('From','marsa-core'),__('To','marsa-core'));
        $htmltype = 'emailconfirm' === $t ? 'email' : ('daterange' === $t ? 'date' : 'time');
        echo '<div class="rqel-parts">';
        foreach ($parts as $i => $part) {
            echo '<label>'.esc_html($part).'<input type="'.esc_attr($htmltype).'" name="'.esc_attr($name.'['.$i.']').'"'.esc_attr($required).'></label>';
        }echo '</div>';
    } elseif (in_array($t, array('name','address'), true)) {
        echo '<div class="rqel-parts">';
        foreach (marsa_core_parts($t) as $i => $part) {
            // The remaining address details are optional for countries that do not use them.
            $need = $f['required'] && ('name' === $t || $i < 2) ? ' required' : '';
            $auto = 'name' === $t ? array('given-name','family-name') : array('street-address','address-level2','address-level1','postal-code','country-name');
            echo '<label>'.esc_html($part).'<input name="'.esc_attr($name.'['.$i.']').'" autocomplete="'.esc_attr($auto[$i]).'" maxlength="250"'.esc_attr($need).'></label>';
        }
        echo '</div>';
    } elseif (in_array($t, array('select','multi','country','postpick','productpick','category','termspick','item'), true)) {
        $options = marsa_core_specs($f);
        if ('multi' === $t) {
            $attrs = ' id="'.esc_attr($id).'" name="'.esc_attr($name.'[]').'" multiple size="4"'.$required.$described;
        }
        if ('item' === $t) {
            $prices = marsa_core_pairs($f);
            $options = array();
            foreach ($prices as $label => $price) {
                $options[$label] = $label.' · '.number_format_i18n($price, 2).' '.$settings['unit'];
            }
            $attrs .= ' data-prices="'.esc_attr(wp_json_encode($prices)).'" data-qty="'.esc_attr($f['qty']).'"';
        }
        echo '<select'.$attrs.'>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Composite attribute literals. IDs, values, hints and constraints escaped individually above.
        marsa_core_options_html($options, 'multi' !== $t);
        echo '</select>';
    } elseif (in_array($t, array('radio','checks','imagechoice','rating','nps','yesno'), true)) {
        $options = marsa_core_specs($f);
        $imgs = array();
        if ('rating' === $t || 'nps' === $t) {
            $scale = 'rating' === $t ? range(1, 5) : range(0, 10);
            $options = array_combine($scale, $scale);
        }
        if ('imagechoice' === $t) {
            $imgs = marsa_core_pairs($f);
        }
        echo '<div class="rqel-choices">';
        foreach ($options as $val => $label) {
            echo '<label><input type="'.('checks' === $t ? 'checkbox' : 'radio').'" name="'.esc_attr($name.('checks' === $t ? '[]' : '')).'" value="'.esc_attr($val).'"'.('checks' === $t ? '' : esc_attr($required)).'>';
            if (!empty($imgs[$val])) {
                echo '<img loading="lazy" alt="" src="'.esc_url($imgs[$val]).'">';
            }
            echo '<span>'.esc_html($label).('rating' === $t ? ' ★' : '').'</span></label>';
        }echo '</div>';
    } elseif ('chain' === $t) {
        $groups = marsa_core_pairs($f);
        echo '<div class="rqel-parts"><label>'.esc_html(__('Group','marsa-core')).'<select data-chain-parent name="'.esc_attr($name.'[0]').'"'.esc_attr($required).'>';
        marsa_core_options_html(array_combine(array_keys($groups), array_keys($groups)));
        echo '</select></label>';
        echo '<label>'.esc_html(__('Option','marsa-core')).'<select data-chain-child name="'.esc_attr($name.'[1]').'"'.esc_attr($required).'>';
        marsa_core_options_html(array());
        foreach ($groups as $group => $choices) {
            echo '<optgroup label="'.esc_attr($group).'">';
            marsa_core_options_html(array_combine($choices, $choices), false);
            echo '</optgroup>';
        }echo '</select></label></div>';
    } elseif (in_array($t, array('matrix','multimatrix','ranking'), true)) {
        $items = 'ranking' !== $t ? marsa_core_lines($f['rows']) : array_values(marsa_core_specs($f));
        $options = marsa_core_specs($f);
        if ('ranking' === $t && $items) {
            $ranks = range(1, count($items));
            $options = array_combine($ranks, $ranks);
        }
        echo '<div class="rqel-parts">';
        foreach ($items as $i => $row) {
            echo '<label>'.esc_html($row).'<select name="'.esc_attr($name.'['.$i.']'.('multimatrix' === $t ? '[]' : '')).'"'.('multimatrix' === $t ? ' multiple' : '').esc_attr($required).'>';
            marsa_core_options_html($options, 'multimatrix' !== $t);
            echo '</select></label>';
        }echo '</div>';
    } elseif ('repeat' === $t) {
        echo '<div data-repeat-list><div class="rqel-parts" data-repeat-row>';
        foreach (array_slice(marsa_core_lines($f['rows']), 0, 8) as $i => $col) {
            echo '<label>'.esc_html($col).'<input name="'.esc_attr($name.'[0]['.$i.']').'" maxlength="250"></label>';
        }
        echo '<button type="button" data-remove-row>'.esc_html(__('Remove row','marsa-core')).'</button></div></div><button type="button" data-add-row>'.esc_html(__('Add row','marsa-core')).'</button>';
    } elseif ('signature' === $t) {
        echo '<label>'.esc_html(__('Type your signature or draw below','marsa-core')).'<input maxlength="180" name="'.esc_attr($name.'[typed]').'"></label><canvas class="rqel-sign" aria-label="'.esc_attr(__('Draw signature','marsa-core')).'" width="600" height="180"></canvas><input type="hidden" name="'.esc_attr($name.'[strokes]').'"><button type="button" data-clear-sign>'.esc_html(__('Clear drawing','marsa-core')).'</button>';
    } elseif ('file' === $t || 'image' === $t) {
        echo '<input type="file" id="'.esc_attr($id).'" name="rqfile_'.esc_attr($key).'[]" multiple accept="'.('image' === $t ? 'image/jpeg,image/png,image/webp' : 'application/pdf,text/plain,image/jpeg,image/png,image/webp').'"'.esc_attr($required).$described.'><small>'.esc_html(__('Up to 3 files per field, 2 MB total per submission.','marsa-core')).'</small>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Composite attribute literals. IDs, values, hints and constraints escaped individually above.
    } elseif (in_array($t, array('consent','terms'), true)) {
        echo '<input type="checkbox" value="1"'.$attrs.'>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Composite attribute literals. IDs, values, hints and constraints escaped individually above.
    } elseif ('calc' === $t) {
        echo '<output id="'.esc_attr($id).'" data-operation="'.esc_attr($f['operation']).'" data-left="'.esc_attr($f['left']).'" data-right="'.esc_attr($f['right']).'">—</output>';
    } elseif ('total' === $t) {
        echo '<output id="'.esc_attr($id).'" data-total="'.esc_attr($settings['unit']).'">0 '.esc_html($settings['unit']).'</output>';
    } else {
        $types = array('mask' => 'text','phone' => 'tel','company' => 'text','job' => 'text','integer' => 'number','quantity' => 'number','currency' => 'number');
        $htmltype = $types[$t] ?? $t;
        $extra = '';
        if (in_array($t, array('number','range','integer','currency','quantity'), true)) {
            $min = $f['min'];
            $max = $f['max'];
            if ('quantity' === $t && ('' === $min || (float)$min < 1)) {
                $min = '1';
            }
            if ('range' === $t) {
                $min = '' === $min ? '0' : $min;
                $max = '' === $max ? '100' : $max;
            }
            if ('' !== $min) {
                $extra .= ' min="'.esc_attr($min).'"';
            }if ('' !== $max) {
                $extra .= ' max="'.esc_attr($max).'"';
            }
            $extra .= ' step="'.(in_array($t, array('quantity','integer','range'), true) ? '1' : ('currency' === $t ? '0.01' : 'any')).'"';
        }
        $auto = array('email' => 'email','phone' => 'tel','company' => 'organization','job' => 'organization-title','url' => 'url');
        if (isset($auto[$t])) {
            $extra .= ' autocomplete="'.esc_attr($auto[$t]).'"';
        }
        echo '<input type="'.esc_attr($htmltype).'"'.$attrs.$placeholder.$extra.'>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Composite attribute literals. IDs, values, hints and constraints escaped individually above.
        if ('range' === $t) {
            echo '<output data-range></output>';
        }
    }
    if ($multi) {
        echo '</fieldset>';
    }echo '</div>';
}
function marsa_core_render($id, $source_id = 0)
{
    if ('rqel_form' !== get_post_type($id) || 'publish' !== get_post_status($id)) {
        return '';
    }
    $fields = marsa_core_fields($id);
    if (!$fields) {
        return '';
    }
    $settings = marsa_core_settings($id);
    $prefix = wp_unique_id('rqel-');
    $source = marsa_core_source($source_id);
    $source_id = $source ? $source->ID : 0;
    marsa_core_front_assets();
    ob_start();
    if (did_action('wp_head') && !wp_style_is('rqel-front', 'done')) {
        wp_print_styles('rqel-front');
    }
    $ops=\Marsa\Operations\options($id);
    if($ops['pdf'])wp_enqueue_script('marsa-receipt',MARSA_CORE_URL.'assets/receipt.js',[],'1.0.0',true);
    $ask=$ops['ask']&&!in_array('step',array_column($fields,'type'),true);
    $steps = array(array('title' => '','fields' => array()));
    foreach ($fields as $field) {
        if ('step' === $field['type']) {
            $steps[] = array('rule'=>$field,'title' => $field['label'],'fields' => array());
        } else {
            $question=!in_array($field['type'],['section','divider','info','hidden','source','calc','total'],true);
            if($ask&&$question&&!empty($started))$steps[]=['title'=>'','fields'=>[],'question'=>$field['id']];
            if($question)$started=true;
            $steps[count($steps) - 1]['fields'][] = $field;
        }
    }
    // Only expose the presence of a default notification, never a recipient list.
    $review = current_user_can('manage_options') && is_admin_bar_showing() && !marsa_core_recipients($settings['notify'] ?? '');
    echo '<form novalidate '.($review ? 'data-marsa-review-mail="1" ' : '').'data-pdf="'.($ops['pdf']?'1':'0').'" class="marsa-form rqel-form rqel-'.esc_attr($settings['skin']).'" aria-label="'.esc_attr(get_the_title($id)).'" enctype="multipart/form-data" method="post" action="'.esc_url(admin_url('admin-post.php')).'" data-endpoint="'.esc_url(admin_url('admin-ajax.php')).'" data-error="'.esc_attr(__('Please check the highlighted fields.','marsa-core')).'" data-network="'.esc_attr(__('Could not confirm delivery. Retry this submission.','marsa-core')).'">';
    foreach (array('action' => 'rqel_submit','form_id' => $id,'src' => $source_id,'context' => marsa_core_context_key($id, $source_id),'revision' => marsa_core_revision($fields),'token' => wp_generate_uuid4(),'nonce' => wp_create_nonce('rqel_submit_'.$id)) as $key => $value) {
        echo '<input type="hidden" name="'.esc_attr($key).'" value="'.esc_attr($value).'">';
    }
    echo '<div class="rqel-trap" aria-hidden="true"><label>Leave empty<input name="rqel_website_confirm" tabindex="-1" autocomplete="off"></label></div>';
    if($ops['calendar']){
        /* translators: 1: opening hour, 2: closing hour, 3: slot length in minutes, 4: site timezone. */
        $hours=__('Next 90 days · %1$02d:00 to %2$02d:00 · every %3$d min · %4$s','marsa-core');
        $hours=\Marsa\Desk\tr($hours,'خلال ٩٠ يومًا · من %1$02d:00 إلى %2$02d:00 · كل %3$d دقيقة · %4$s');
        echo '<p class="rqel-times">'.esc_html(sprintf($hours,$ops['start'],$ops['end'],$ops['minutes'],wp_timezone_string())).'</p>';
    }
    if($ops['calendar']){
        global $wp_locale;
        $limits=\Marsa\Receipt\config($id);
        $days=array_map(static function($n)use($wp_locale){return $wp_locale->get_weekday($n%7);},$limits['days']);
        $info=$days?[implode(' · ',$days)]:[\Marsa\Desk\tr(__('No booking days available','marsa-core'),'لا توجد أيام متاحة')];
        if($limits['pause']>=0)$info[]=\Marsa\Desk\tr(__('Break at ','marsa-core'),'استراحة الساعة ').$limits['pause'].':00';
        if($limits['lead'])$info[]=\Marsa\Desk\tr(__('Minimum notice (hours) ','marsa-core'),'الحد الأدنى بالساعات ').$limits['lead'];
        if($limits['blocked'])$info[]=\Marsa\Desk\tr(__('Closed ','marsa-core'),'مغلق في ').implode('، ',$limits['blocked']);
        echo '<p class="rqel-hint">'.esc_html(implode(' · ',$info)).'</p>';
    }
    foreach ($steps as $i => $step) {
        echo '<div data-step="'.absint($i).'"';
        if(!empty($step['question']))echo ' data-question="'.esc_attr($step['question']).'"';
        if (isset($step['rule'])) marsa_core_rule_attributes($step['rule']);
        echo '>';
        if (count($steps) > 1) {
            $style = in_array($settings['progress'] ?? '', ['bar','segments','text'], true) ? $settings['progress'] : 'bar';
            echo '<div class="rqel-progress" data-style="'.esc_attr($style).'"><small>'.esc_html(__('Step','marsa-core')).' <bdi dir="ltr">'.absint($i+1).' / '.absint(count($steps)).'</bdi></small>';
            if ('text' !== $style) echo '<span class="ms-progress-track" aria-hidden="true"></span>';
            echo '</div>';
        }
        if ($step['title']) {
            echo '<h3>'.esc_html($step['title']).'</h3>';
        }
        echo '<div class="rqel-grid">';
        foreach ($step['fields'] as $f) {
            marsa_core_field_html($f, $prefix, $settings);
        }echo '</div>';
        echo '<div class="rqel-actions">';
        if ($i) {
            echo '<button type="button" data-prev hidden>'.esc_html(__('Previous','marsa-core')).'</button>';
        }
        if ($i < count($steps) - 1) {
            echo '<button type="button" data-next hidden>'.esc_html(__('Next','marsa-core')).'</button>';
        } else {
            echo '<button type="submit">'.esc_html($settings['button']).'</button>';
        }echo '</div></div>';
    }
    if (!empty($settings['drafts'])) {
        ?>
        <div class="marsa-drafts" hidden data-saved="<?php echo esc_attr(__('Draft saved in this tab.','marsa-core')); ?>" data-fail="<?php echo esc_attr(__('Draft unavailable in this browser.','marsa-core')); ?>" data-removed="<?php echo esc_attr(__('Draft deleted.','marsa-core')); ?>" data-loaded="<?php echo esc_attr(__('Draft restored. Review your answers before submitting.','marsa-core')); ?>">
            <small><?php echo esc_html(__('Save basic answers in this tab for up to 24 hours. Avoid shared devices. Files, signatures and consent are excluded.','marsa-core')); ?></small>
            <?php foreach (array('save'=>__('Save draft','marsa-core'),'load'=>__('Resume draft','marsa-core'),'clear'=>__('Delete draft','marsa-core')) as $key=>$title) : ?>
                <button type="button" data-draft="<?php echo esc_attr($key); ?>"><?php echo esc_html($title); ?></button>
            <?php endforeach; ?>
            <span role="status"></span>
        </div>
        <?php
    }
    marsa_core_account_buttons($id,$source_id);
    marsa_core_turnstile_box();
    echo '<input type="hidden" name="rqel_complete" value="1"><div class="rqel-feedback" role="status" tabindex="-1"></div></form>';
    return ob_get_clean();
}
add_shortcode('riwaqo_form', function ($attrs) {
    $attrs = shortcode_atts(array('id' => 0), $attrs);
    return wp_kses(marsa_core_render(absint($attrs['id']), is_singular() ? get_queried_object_id() : 0), marsa_core_allowed_html());
});
add_action('admin_post_rqel_preview', function () {
    if (!current_user_can('manage_options')) {
        wp_die('', 403);
    }check_admin_referer('rqel_preview');
    $form = absint($_GET['form_id'] ?? 0);
    marsa_core_front_assets();
    echo '<!doctype html><html ';
    language_attributes();
    echo '><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    wp_head();
    echo '</head><body><main style="max-width:760px;margin:3rem auto;padding:1rem"><h1>'.esc_html(get_the_title($form)).'</h1>';
    echo wp_kses(marsa_core_render($form), marsa_core_allowed_html());
    echo '</main>';
    wp_footer();
    echo '</body></html>';
    exit;
});

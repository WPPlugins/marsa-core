<?php

defined('ABSPATH') || exit;

function marsa_core_recipients($raw)
{
    $recipients = array();
    foreach (explode(',', marsa_core_text($raw, 800)) as $address) {
        $email = trim($address);
        if (is_email($email)) { $recipients[strtolower($email)] = $email; }
        if (count($recipients) >= 3) { break; }
    }
    return array_values($recipients);
}

/** The page script answers this code by asking for a fresh key and sending once more. */
function marsa_core_expired()
{
    return new WP_Error('marsa_expired', __('This form has changed or expired. Reload the page and try again.','marsa-core'), array('status' => 409, 'field' => ''));
}

function marsa_core_accept($request, $uploaded = array())
{
    global $wpdb;
    $id = absint($request['form_id'] ?? 0);
    if (! $id || 'rqel_form' !== get_post_type($id) || 'publish' !== get_post_status($id)) {
        return marsa_core_error(__('This form is unavailable.','marsa-core'), 404);
    }
    $fields = marsa_core_fields($id);
    if (! wp_verify_nonce(marsa_core_text($request['nonce'] ?? ''), 'rqel_submit_'.$id)) {
        return marsa_core_expired();
    }
    if (! $fields || marsa_core_text($request['revision'] ?? '') !== marsa_core_revision($fields)) {
        return marsa_core_error(__('This form has changed or expired. Reload the page and try again.','marsa-core'), 409);
    }
    if ('1' !== ($request['rqel_complete'] ?? '')) {
        return marsa_core_error(__('The form was incomplete. Reduce the upload or row count and retry.','marsa-core'), 413);
    }
    $key = marsa_core_text($request['token'] ?? '');
    $src = absint($request['src'] ?? 0);
    if (! wp_is_uuid($key, 4) || ! hash_equals(marsa_core_context_key($id, $src), marsa_core_text($request['context'] ?? '')) || ! empty($request['rqel_website_confirm'])) {
        return marsa_core_error(__('Unable to accept this submission.','marsa-core'), 400);
    }
    $rate_key = 'rqelf_'.md5(wp_hash($id.'|'.(sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ))));
    $attempts = (int) get_transient($rate_key);
    if ($attempts >= 30) {
        return marsa_core_error(__('Too many attempts. Try again in a minute.','marsa-core'), 429);
    }
    set_transient($rate_key, $attempts + 1, MINUTE_IN_SECONDS);
    $values = $request['values'] ?? array();
    $values = is_array($values) ? $values : array();
    $source = marsa_core_source($src);
    $source_url = $source ? get_permalink($source) : '';
    $context = $source ? get_the_title($source).' — '.$source_url : '';
    if ($source && 'product' === $source->post_type && function_exists('wc_get_product')) {
        $product = wc_get_product($src);
        if ($product && $product->get_sku()) {
            $context .= ' · SKU '.$product->get_sku();
        }
    }
    $numeric = array();
    $files = $answers = $conditions = $quantities = $items = $totals = array();
    $bytes = 0;
    $settings = marsa_core_settings($id);
    $step_visible = true;
    foreach ($fields as $f) {
        $type = $f['type'];
        $k = $f['id'];
        if ('step' === $type) { $step_visible = marsa_core_matches_rules($f, $conditions); continue; }
        if (!$step_visible || in_array($type, array('section','info','divider'), true)) {
            continue;
        }
        if (!marsa_core_matches_rules($f, $conditions)) {
            continue;
        }
        $input = $values[ $k ] ?? '';
        if ('source' === $type) {
            $answer = $context;
        } elseif ('calc' === $type) {
            $a = $numeric[$f['left']] ?? null;
            $b = $numeric[$f['right']] ?? null;
            $answer = '';
            if (null !== $a && null !== $b && !('divide' === $f['operation'] && 0.0 === $b)) {
                switch ($f['operation']) {
                    case 'multiply':$n = $a * $b;
                        break;
                    case 'divide':$n = $a / $b;
                        break;
                    case 'subtract':$n = $a - $b;
                        break;
                    default:$n = $a + $b;
                }
                if (is_finite($n)) {
                    $answer = (string)round($n, 4);
                }
            }
        } elseif ('total' === $type) {
            $totals[] = $k;
            $answer = '';
        } else {
            $answer = marsa_core_answer($f, $input, $files, $bytes, $uploaded);
        }
        if (is_wp_error($answer)) {
            return $answer;
        }
        if ('item' === $type && '' !== $answer) {
            $items[] = array( marsa_core_pairs($f)[$answer], $f['qty'] );
        }
        if (in_array($type, array('number','integer','range','quantity','currency','rating','nps','calc'), true) && is_numeric($answer)) {
            $numeric[$k] = (float)$answer;
        }
        if ('quantity' === $type && '' !== $answer) {
            $quantities[$k] = (int)$answer;
        }
        if (in_array($type, array('select','multi','radio','checks','imagechoice','item','terms','consent','yesno'), true)) {
            $multiple = in_array($type, array('multi','checks'), true);
            $selected = $multiple ? (is_array($input) ? $input : array()) : (is_scalar($input) ? array(trim((string)$input)) : array());
            $conditions[$k] = array_values(array_filter(array_map('strval', $selected), 'strlen'));
        } elseif (marsa_core_logic_kind($type)) {
            $conditions[$k] = '' === (string)$answer ? [] : [(string)$answer];
        }
        $answers[$k] = array( 'label' => $f['label'], 'type' => $type, 'value' => $answer );
    }
    $cents = 0;
    foreach ($items as $item) {
        $cents += round($item[0] * 100) * ($item[1] ? ($quantities[$item[1]] ?? 0) : 1);
    }
    foreach ($totals as $key_id) {
        $answers[$key_id]['value'] = trim(number_format($cents / 100, 2, '.', '').' '.$settings['unit']);
    }
    if (! $answers) {
        return marsa_core_error(__('This form is unavailable.','marsa-core'));
    }
    // A Turnstile answer works once, so spend it only after every field is valid.
    $human = marsa_core_turnstile_check((string) ($request['turnstile'] ?? ''));
    if (is_wp_error($human)) {
        return $human;
    }
    // Route only on validated visible inputs, after all field checks passed.
    $routes = array_merge(array($settings['route'] ?? array()), (array) ($settings['more_routes'] ?? array()));
    $redirect = '';
    $recipients = marsa_core_recipients($settings['notify']);
    foreach ($routes as $route) {
        if (array_key_exists('logic', $route)) {
            $groups = marsa_core_compile_logic($route['logic'], array_column($fields, null, 'id'));
            if (!$groups || !marsa_core_matches_rules(['logic'=>$groups], $conditions)) continue;
        } elseif (empty($route['field']) || !isset($route['value']) || !in_array($route['value'], $conditions[$route['field']] ?? array(), true)) { continue; }
        if (isset($route['message']) && '' !== $route['message']) $settings['success'] = $route['message'];
        $override = marsa_core_recipients($route['mail'] ?? '');
        if ($override) { $recipients = $override; }
        $page_id = absint($route['page'] ?? 0);
        if ($page_id && 'page' === get_post_type($page_id) && 'publish' === get_post_status($page_id) && !get_post_field('post_password', $page_id)) {
            $redirect = wp_validate_redirect(get_permalink($page_id), '');
        }
        break;
    }
    $snapshot = wp_json_encode($answers, JSON_UNESCAPED_UNICODE);
    $attachments = wp_json_encode($files);
    $digest = hash('sha256', $snapshot.'|'.$attachments.'|'.$source_url);
    $table = marsa_core_table();
    $request_key = hash('sha256', $id.'|'.$key);
    $slot=\Marsa\Operations\calendar_check($id,$answers);
    if(is_wp_error($slot))return $slot;
    if($slot){
        // Keep one transaction per form and slot, even if two visitors submit concurrently.
        $request_key=$slot;
        $digest=hash('sha256',$key.'|'.$digest);
    }
    $find = function () use ($wpdb, $table, $request_key) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Check the unique idempotency key again on insert contention. A cached miss can duplicate downstream side effects.
        return $wpdb->get_row($wpdb->prepare("SELECT id,digest FROM %i WHERE request_key=%s", $table, $request_key));
    };
    $previous = $find();
    if (! $previous) {
        if($slot)$old_errors=$wpdb->suppress_errors();
        $ok = Marsa_Core_Entries::insert( array(
            'form_id' => $id, 'form_title' => get_the_title($id), 'created_at' => current_time('mysql', true),
            'request_key' => $request_key, 'digest' => $digest, 'source_url' => $source_url,
            'answers' => $snapshot, 'attachments' => $attachments, 'search_text' => implode("\n", array_column($answers, 'value')), 'note' => '',
            'mail_state' => $recipients ? 'pending' : 'off',
        ));
        if($slot)$wpdb->suppress_errors($old_errors);
        if (! $ok) {
            $previous = $find();
            if (!$previous) {
                return marsa_core_error(__('Saving failed. Please retry your request.','marsa-core'), 503);
            }
        } else {
            $entry_id = (int) $wpdb->insert_id;
            marsa_core_after_entry($entry_id,$id,$src);
            if ($recipients) {
                $url = admin_url('edit.php?post_type=rqel_form&page=rqel-inbox&entry='.$entry_id);
                $subject = __('New submission','marsa-core').' #'.$entry_id.' · '.get_the_title($id);
                [$subject,$message]=\Marsa\Connect\format_notice($id,$entry_id,$subject,$url);
                $headers=[];
                if(\Marsa\Operations\options($id)['html']){
                    $message=\Marsa\Operations\letter($id,$subject,$message,$url);
                    $headers=['Content-Type: text/html; charset=UTF-8'];
                }
                $attachment=\Marsa\Receipt\document($entry_id,true);
                $sent = true;
                foreach ($recipients as $recipient) {
                    try {
                        if (!\Marsa\Receipt\notify($recipient, $subject, $message,$headers,$entry_id,$attachment)) { $sent = false; }
                    } catch (Throwable $exception) {
                        $sent = false;
                    }
                }
                \Marsa_Core_Entries::update( array('mail_state' => $sent ? 'accepted' : 'failed'), array('id' => $entry_id));
            }
        }
    }
    if ($previous && ! hash_equals((string)$previous->digest, $digest)) {
        if($slot)return marsa_core_error(\Marsa\Desk\tr(__('This time is taken. Choose another slot.','marsa-core'),'الوقت محجوز. اختر موعدًا آخر.'),409,\Marsa\Operations\options($id)['calendar']);
        return marsa_core_error(__('This submission was already received with different values. Refresh to start a new request.','marsa-core'), 409);
    }
    return array( 'message' => $settings['success'], 'redirect' => $redirect, 'receipt' => $previous ? (int)$previous->id : $entry_id );
}
function marsa_core_submit_request()
{
    if ('POST' !== (sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ))) {
        wp_die(esc_html(__('Use the form to send a request.','marsa-core')), '', array('response' => 405));
    }
    $form_id = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0;
    $nonce = isset( $_POST['nonce'] ) && is_string( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
    if ( ! $form_id || ! wp_verify_nonce( $nonce, 'rqel_submit_' . $form_id ) ) {
        $result = marsa_core_expired();
    } else {
        // The schema validates answers. marsa_core_attach validates upload provenance, MIME, size and contents.
        $request = array( 'form_id' => $form_id, 'nonce' => $nonce );
        foreach ( array( 'revision', 'rqel_complete', 'token', 'src', 'context', 'rqel_website_confirm' ) as $key ) {
            $request[ $key ] = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
        }
        $request['turnstile'] = isset( $_POST['cf-turnstile-response'] ) ? sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ) ) : '';
        $request['values'] = isset( $_POST['values'] ) ? map_deep( (array) wp_unslash( $_POST['values'] ), 'sanitize_textarea_field' ) : array();
        $result = marsa_core_accept( $request, $_FILES );
    }
    $error = is_wp_error($result);
    if (wp_doing_ajax()) {
        if ($error) {
            $data = $result->get_error_data();
            wp_send_json_error(array('message' => $result->get_error_message(),'field' => $data['field'], 'code' => 'marsa_expired' === $result->get_error_code() ? 'expired' : ''), $data['status']);
        }
        wp_send_json_success($result);
    }
    if (!$error && !empty($result['redirect']) && wp_safe_redirect($result['redirect'], 303)) { exit; }
    $status = $error ? $result->get_error_data()['status'] : 200;
    wp_die(esc_html($error ? $result->get_error_message() : $result['message']), esc_html(__('Form','marsa-core')), array('response' => absint($status),'back_link' => true));
}
foreach (array('wp_ajax_','wp_ajax_nopriv_','admin_post_','admin_post_nopriv_') as $marsa_core_prefix) {
    add_action($marsa_core_prefix.'rqel_submit','marsa_core_submit_request');
}

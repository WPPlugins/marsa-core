<?php

defined('ABSPATH') || exit;
if (marsa_core_module('reports')) { require_once __DIR__ . '/reports.php'; }
function marsa_core_inbox_url($args = array())
{
    return add_query_arg($args, admin_url('edit.php?post_type=rqel_form&page=rqel-inbox'));
}
add_action('admin_menu', function () {
    add_submenu_page('edit.php?post_type=rqel_form', __('Submissions','marsa-core'), __('Submissions','marsa-core'), 'manage_options', 'rqel-inbox', 'marsa_core_inbox');
});
function marsa_core_manager()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html(__('Access denied.','marsa-core')), '', array('response' => 403));
    }
}
function marsa_core_statuses()
{
    return array('unread' => __('Unread','marsa-core'),'read' => __('Read','marsa-core'),'archived' => __('Archived','marsa-core'),'spam' => __('Spam','marsa-core'));
}
function marsa_core_filter_date($value)
{
    if (!is_string($value) || '' === $value) {
        return '';
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, wp_timezone());
    return $date && $date->format('Y-m-d') === $value ? $value : '';
}
function marsa_core_filters($input)
{
    $state = marsa_core_text($input['state'] ?? '');
    return array(
        'from_date' => marsa_core_filter_date($input['from_date'] ?? ''),
        'to_date' => marsa_core_filter_date($input['to_date'] ?? ''),
        'form_id' => absint($input['form_id'] ?? 0),'state' => isset(marsa_core_statuses()[$state]) ? $state : '','star' => empty($input['star']) ? 0 : 1,'find' => marsa_core_text($input['find'] ?? '', 150));
}
function marsa_core_view_filters()
{
    $input = array();
    foreach ( array( 'from_date', 'to_date', 'form_id', 'state', 'star', 'find' ) as $key ) {
        $input[ $key ] = marsa_core_view_arg( $key );
    }
    return marsa_core_filters( $input );
}
function marsa_core_inbox()
{
    marsa_core_manager();
    $id = absint( marsa_core_view_arg( 'entry' ) );
    if ($id) {
        marsa_core_detail($id);
        return;
    }
    $f = marsa_core_view_filters();

    $page = max(1, absint( marsa_core_view_arg( 'paged', 1 ) ));
    $totals = Marsa_Core_Entries::counts( $f );
    $count = array_sum(wp_list_pluck((array) $totals, 'total'));
    $page = min($page, max(1, (int)ceil($count / 25)));
    $entries = Marsa_Core_Entries::inbox( $f, ( $page - 1 ) * 25 );
    echo '<div class="wrap"><h1>'.esc_html(__('Submissions','marsa-core')).' <small>('.absint($count).')</small></h1><form class="rqel-filters" method="get">';
    echo '<input type="hidden" name="page" value="rqel-inbox"><input type="hidden" name="post_type" value="rqel_form"><label>'.esc_html(__('Form','marsa-core')).' <select name="form_id"><option value="">'.esc_html(__('All forms','marsa-core')).'</option>';
    $forms = Marsa_Core_Entries::forms();
    foreach ($forms as $form) {
        echo '<option value="'.absint($form->form_id).'" '.selected($f['form_id'], $form->form_id, false).'>'.esc_html($form->title).'</option>';
    }
    echo '</select></label><label>'.esc_html(__('Status','marsa-core')).' <select name="state"><option value="">'.esc_html(__('All','marsa-core')).'</option>';
    foreach (marsa_core_statuses() as $k => $s) {
        echo '<option value="'.esc_attr($k).'" '.selected($k, $f['state'], false).'>'.esc_html($s).'</option>';
    }
    echo '</select></label>';
    foreach (array('from_date' => __('From date','marsa-core'),'to_date' => __('Through date','marsa-core')) as $field => $label) {
        printf('<label>%s <input type="date" name="%s" value="%s"></label>',esc_html($label),esc_attr($field),esc_attr($f[$field]));
    }
    echo '<label><input type="checkbox" name="star" value="1" '.checked(1, $f['star'], false).'>'.esc_html(__('Starred','marsa-core')).'</label><input type="search" name="find" aria-label="'.esc_attr(__('Search entries','marsa-core')).'" placeholder="'.esc_attr(__('Search entries','marsa-core')).'" value="'.esc_attr($f['find']).'"><button class="button">'.esc_html(__('Filter','marsa-core')).'</button></form>';
    echo '<p>';
    foreach (marsa_core_statuses() as $state => $label) {
        echo '<strong>'.esc_html($label).'</strong> '.absint($totals[$state]->total ?? 0).' &nbsp; ';
    }
    echo '</p><p>';
    foreach (array('xlsx' => __('Export filtered Excel','marsa-core'), 'csv' => __('Export filtered CSV','marsa-core'), 'json' => __('Export filtered JSON','marsa-core')) as $format => $label) {
        $url = add_query_arg($f + array('action' => 'rqel_export', 'format' => $format), admin_url('admin-post.php'));
        echo '<a class="button" href="'.esc_url(wp_nonce_url($url, 'rqel_export')).'">'.esc_html($label).'</a> ';
    }
    echo '</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
    wp_nonce_field('marsa_entries_bulk');
    echo '<input type="hidden" name="action" value="marsa_entries_bulk">';
    foreach ($f + array('paged' => $page) as $key => $value) {
        printf('<input type="hidden" name="%s" value="%s">',esc_attr($key),esc_attr($value));
    }
    echo '<p><label>'.esc_html(__('Set selected entries to','marsa-core')).' <select name="target_state" required><option value="">—</option>';
    foreach (marsa_core_statuses() as $state => $label) {
        echo '<option value="'.esc_attr($state).'">'.esc_html($label).'</option>';
    }
    echo '</select></label> <button class="button">'.esc_html(__('Apply','marsa-core')).'</button></p>';
    echo '<table class="widefat striped rqel-entries"><thead><tr><td class="manage-column check-column"><input type="checkbox" aria-label="'.esc_attr(__('Select all on this page','marsa-core')).'"></td>';
    foreach (array(__('Submission','marsa-core'),__('Form','marsa-core'),__('Submitted','marsa-core'),__('Status','marsa-core')) as $s) {
        echo '<th>'.esc_html($s).'</th>';
    }echo '</tr></thead><tbody>';
    foreach ($entries as $e) {
        echo '<tr><th scope="row" class="check-column"><input type="checkbox" name="entries[]" value="'.absint($e->id).'" aria-label="'.esc_attr(__('Submission','marsa-core').' #'.$e->id).'"></th><td><a href="'.esc_url(marsa_core_inbox_url(array('entry' => $e->id))).'">'.($e->starred ? '★ ' : '').'#'.absint($e->id).'</a><br>'.esc_html(mb_substr(str_replace("\n", ' · ', $e->search_text), 0, 78)).'</td><td>'.esc_html($e->form_title).'</td><td>'.esc_html(get_date_from_gmt($e->created_at, 'Y-m-d H:i')).'</td><td>'.esc_html((marsa_core_statuses()[$e->state] ?? __('Unread','marsa-core'))).'</td></tr>';
    }
    if (!$entries) {
        echo '<tr><td colspan="5">'.esc_html(__('No matching submissions.','marsa-core')).'</td></tr>';
    }
    echo '</tbody></table></form><p>';
    if ($page > 1) {
        echo '<a class="button" href="'.esc_url(marsa_core_inbox_url($f + array('paged' => $page - 1))).'">'.esc_html(__('Previous','marsa-core')).'</a> ';
    }
    if ($page * 25 < $count) {
        echo '<a class="button" href="'.esc_url(marsa_core_inbox_url($f + array('paged' => $page + 1))).'">'.esc_html(__('Next','marsa-core')).'</a>';
    }echo '</p></div>';
}
function marsa_core_detail($id)
{
    $e = marsa_core_entry($id);
    if (!$e) {
        wp_die('', '', array('response' => 404));
    }
    $answers = (array) json_decode($e['answers'], true);
    $files = array();
    foreach ($answers as $a) {
        if (in_array($a['type']??'', array('file','image','signature'), true) && '' !== $a['value']) {
            $files = json_decode(marsa_core_entry($id, true)['attachments'], true);
            break;
        }
    }
    echo '<div class="wrap rqel-entry"><p><a href="'.esc_url(marsa_core_inbox_url()).'">'.esc_html(__('All submissions','marsa-core')).'</a></p><h1>'.esc_html($e['form_title']).' · #'.absint($id).'</h1><p>'.esc_html(get_date_from_gmt($e['created_at'], 'Y-m-d H:i')).'</p>';
    if ($e['source_url']) {
        echo '<p><a href="'.esc_url($e['source_url']).'">'.esc_html(__('Source page','marsa-core')).'</a></p>';
    }
    echo '<dl>';
    foreach ($answers as $k => $a) {
        echo '<dt>'.esc_html($a['label']??$k).'</dt><dd>'.esc_html($a['value']??'');
        foreach ($files[$k] ?? array() as $index => $file) {
            if (isset($file['drawing'])) {
                echo '<br><svg class="rqel-private-sign" viewBox="0 0 600 180" role="img" aria-label="'.esc_attr(__('Drawn signature','marsa-core')).'">';
                foreach ($file['drawing'] as $path) {
                    $points = array_map(function ($p) {
                        return (int)$p[0].','.(int)$p[1];
                    }, $path);
                    echo '<polyline fill="none" stroke="currentColor" stroke-width="3" points="'.esc_attr(implode(' ', $points)).'"/>';
                }echo '</svg>';
            } else {
                $url = wp_nonce_url(add_query_arg(array('action' => 'rqel_download','entry' => $id,'field' => $k,'index' => $index), admin_url('admin-post.php')), 'rqel_download_'.$id);
                echo '<br><a href="'.esc_url($url).'">'.esc_html(__('Download','marsa-core').' · '.$file['name']).'</a>';
            }
        }echo '</dd>';
    }echo '</dl><p>'.esc_html(__('Email notification','marsa-core')).' · '.esc_html((array('off' => __('Off','marsa-core'),'pending' => __('Pending','marsa-core'),'accepted' => __('Accepted by mail transport','marsa-core'),'failed' => __('Delivery failed','marsa-core'))[$e['mail_state']] ?? __('Off','marsa-core'))).'</p>';
    \Marsa\Receipt\link($e);
    \Marsa\Operations\actions($e);
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="rqel_update"><input type="hidden" name="entry" value="'.absint($id).'">';
    wp_nonce_field('rqel_update_'.$id);
    echo '<p><label>'.esc_html(__('Status','marsa-core')).' <select name="state">';
    foreach (marsa_core_statuses() as $k => $s) {
        echo '<option value="'.esc_attr($k).'" '.selected($e['state'], $k, false).'>'.esc_html($s).'</option>';
    }echo '</select></label> <label><input type="checkbox" name="star" value="1" '.checked($e['starred'], 1, false).'>'.esc_html(__('Starred','marsa-core')).'</label></p>';
    echo '<label>'.esc_html(__('Internal note','marsa-core')).'<textarea rows="4" class="widefat" name="note">'.esc_textarea($e['note']).'</textarea></label>';
    submit_button(__('Save changes','marsa-core'));
    echo '</form>';
    echo '<details><summary>'.esc_html(__('Delete submission','marsa-core')).'</summary><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="rqel_delete"><input type="hidden" name="entry" value="'.absint($id).'">';
    wp_nonce_field('rqel_delete_'.$id);
    echo '<label><input type="checkbox" name="confirm" required value="1">'.esc_html(__('Permanently delete this entry and its attachments.','marsa-core')).'</label> <button class="button">'.esc_html(__('Delete submission','marsa-core')).'</button></form></details></div>';
}
add_action('admin_post_rqel_update', function () {
    marsa_core_manager();
    $id = absint($_POST['entry'] ?? 0);
    check_admin_referer('rqel_update_'.$id);
    $state = sanitize_key(wp_unslash($_POST['state'] ?? ''));
    if (isset(marsa_core_statuses()[$state])) {
        \Marsa_Core_Entries::update( array('state' => $state,'starred' => empty($_POST['star']) ? 0 : 1,'note' => mb_substr(sanitize_textarea_field(wp_unslash($_POST['note'] ?? '')), 0, 8000)), array('id' => $id));
    }
    wp_safe_redirect(marsa_core_inbox_url(array('entry' => $id)));
    exit;
});
add_action('admin_post_rqel_delete', function () {
    marsa_core_manager();
    $id = absint($_POST['entry'] ?? 0);
    check_admin_referer('rqel_delete_'.$id);
    if ('1' === (sanitize_text_field( wp_unslash( $_POST['confirm'] ?? '' ) ))) {
        Marsa_Core_Entries::remove( $id );
    }
    wp_safe_redirect(marsa_core_inbox_url());
    exit;
});
add_action('admin_post_rqel_download', function () {
    marsa_core_manager();
    $id = absint($_GET['entry'] ?? 0);
    check_admin_referer('rqel_download_'.$id);
    $field = sanitize_key(wp_unslash($_GET['field'] ?? ''));
    $index = absint($_GET['index'] ?? 0);
    $row = marsa_core_entry($id, true);
    $file = json_decode($row['attachments'] ?? '[]', true)[$field][$index] ?? null;
    if (!isset($file['data'])) {
        wp_die('', '', array('response' => 404));
    }
    nocache_headers();
    header('X-Content-Type-Options: nosniff');
    header('Content-Type: application/octet-stream');
    header("Content-Disposition: attachment; filename*=UTF-8''".rawurlencode($file['name']));
    echo base64_decode($file['data']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Private attachment bytes served as a download after capability and nonce checks.
    exit;
});
function marsa_core_csv_cell($text)
{
    $text = (string)$text;
    return preg_match('/^[\s\x{FEFF}]*[=+@\-]|^[\t\r\n]/u', $text) ? "'".$text : $text;
}
add_action('admin_post_rqel_export', function () {
    marsa_core_manager();
    check_admin_referer('rqel_export');
    $filter = marsa_core_view_filters();
    $ceiling = (int) Marsa_Core_Entries::ceiling( $filter );
    if ('json' === (sanitize_text_field( wp_unslash( $_GET['format'] ?? '' ) ))) {
        nocache_headers();
        header('X-Content-Type-Options: nosniff');
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="marsa-entries.json"');
        echo '[';
        $cursor = 0;
        do {
            $rows = Marsa_Core_Entries::export_rows( $filter, $cursor, $ceiling );
            foreach ($rows as $row) {
                $row->answers = json_decode($row->answers, true);
                $row->created_at = str_replace(' ', 'T', $row->created_at).'Z';
                echo $cursor ? ',' : '';
                echo wp_json_encode($row, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
                $cursor = (int)$row->id;
            }
        } while (count($rows) === 100);
        echo ']';
        exit;
    }
    $excel = 'xlsx' === (sanitize_text_field( wp_unslash( $_GET['format'] ?? '' ) ));
    if ($excel) { require_once __DIR__ . '/workbook.php'; }
    $columns = array();
    $titles = array();
    $out = null;
    for ($pass = 0;$pass < 2;$pass++) {
        if (1 === $pass) {
            nocache_headers();
            $heading = array_merge(array(__('Submission','marsa-core'),__('Form','marsa-core'),__('Submitted','marsa-core'),__('Status','marsa-core'),__('Source page','marsa-core')), array_values($titles));
            if ($excel) {
                if (count($heading)>16384) { wp_die(esc_html(__('Too many columns. Select one form or use CSV.','marsa-core'))); }
                $out = new Marsa_Core_Workbook();
                $out->row($heading);
            } else {
                header('Content-Type: text/csv; charset=UTF-8');
                header('Content-Disposition: attachment; filename="marsa-entries.csv"');
                $out = fopen('php://output', 'wb');
                fwrite($out, "\xEF\xBB\xBF"); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- PHP temporary or response stream only, never a filesystem path.
                fputcsv($out,array_map('marsa_core_csv_cell',$heading),',','"','');
            }
        }
        $cursor = 0;
        do {
            $rows = Marsa_Core_Entries::export_rows( $filter, $cursor, $ceiling );
            foreach ($rows as $r) {
                $cursor = (int)$r->id;
                $values = array();
                foreach (json_decode($r->answers, true) as $key => $a) {
                    $col = $r->form_id.'/'.$key;
                    if (0 === $pass && !isset($columns[$col])) {
                        $columns[$col] = true;
                        $titles[$col] = $a['label'].' ['.$col.']';
                    }
                    $values[$col] = $a['value'];
                }
                if (1 === $pass) {
                    $cells = array($r->id,$r->form_title,get_date_from_gmt($r->created_at, 'Y-m-d H:i:s'),$r->state,$r->source_url);
                    foreach ($columns as $col => $_) {
                        $cells[] = $values[$col] ?? '';
                    }
                    if ($excel) { $out->row($cells); }
                    else { fputcsv($out,array_map('marsa_core_csv_cell',$cells),',','"',''); }
                }
            }
        } while (count($rows) === 100);
    }
    if ($excel) { $out->download(); } else { fclose($out); } // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- PHP temporary or response stream only, never a filesystem path.
    exit;
});


add_action('admin_post_marsa_entries_bulk', static function () {
    marsa_core_manager();
    check_admin_referer('marsa_entries_bulk');
    $input = array();
    foreach (array('from_date', 'to_date', 'form_id', 'state', 'star', 'find') as $key) {
        $input[$key] = isset($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : '';
    }
    $filters = marsa_core_filters($input);
    $state = isset($_POST['target_state']) ? sanitize_key(wp_unslash($_POST['target_state'])) : '';
    $paged = isset($_POST['paged']) ? max(1, absint($_POST['paged'])) : 1;
    $ids = isset($_POST['entries']) ? array_slice(array_filter(array_map('absint', (array) wp_unslash($_POST['entries']))), 0, 25) : array();
    if ($ids && isset(marsa_core_statuses()[$state])) {
        $result = Marsa_Core_Entries::bulk( $filters, $state, $ids );
        if (false === $result) {
            wp_die(esc_html(__('Could not update submissions.','marsa-core')));
        }
    }
    wp_safe_redirect(marsa_core_inbox_url($filters + array('paged' => $paged)));
    exit;
});

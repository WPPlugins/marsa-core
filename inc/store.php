<?php

defined('ABSPATH') || exit;
require_once __DIR__ . '/entry-store.php';
function marsa_core_table()
{
    global $wpdb;
    return $wpdb->prefix.'rqel_entries';
}
function marsa_core_install()
{
    global $wpdb;
    require_once ABSPATH.'wp-admin/includes/upgrade.php';
    $table = marsa_core_table();
    $collation = $wpdb->get_charset_collate();
    dbDelta("CREATE TABLE $table (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		form_id bigint(20) unsigned NOT NULL,
		form_title varchar(255) NOT NULL,
		created_at datetime NOT NULL,
		state varchar(12) NOT NULL DEFAULT 'unread',
		starred tinyint(1) NOT NULL DEFAULT 0,
		request_key varchar(64) NOT NULL,
		digest varchar(64) NOT NULL,
		source_url text NOT NULL,
		answers longtext NOT NULL,
		attachments longtext NOT NULL,
		search_text longtext NOT NULL,
		note text NOT NULL,
		mail_state varchar(12) NOT NULL DEFAULT '',
		lead_stage varchar(16) NOT NULL DEFAULT 'new',
		lead_owner bigint(20) unsigned NOT NULL DEFAULT 0,
		hook_state varchar(16) NOT NULL DEFAULT '',
		hook_tries int(10) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		UNIQUE KEY request_key (request_key),
		KEY form_time (form_id,created_at),
		KEY state (state)
	) $collation;");
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Inspect actual columns immediately after dbDelta, persist the checked schema version in options.
    $columns = $wpdb->get_col( $wpdb->prepare( 'SHOW COLUMNS FROM %i', $table ) );
    if ( in_array( 'id', $columns, true ) ) {
        update_option( 'rqel_schema', '1', false );
        if ( ! array_diff( [ 'lead_stage', 'lead_owner', 'hook_state', 'hook_tries' ], $columns ) ) {
            update_option( 'marsa_flow_schema', '2', false );
        }
    }
}
function marsa_core_entry( $id, $files = false ) {
    return Marsa_Core_Entries::entry( absint( $id ), $files );
}
function marsa_core_attach($field, &$files, &$bytes, $uploaded)
{
    $key = 'rqfile_'.$field['id'];
    $uploads = $uploaded[ $key ] ?? array();
    if ( $uploads && ( ! is_array( $uploads ) || ! is_array( $uploads['name'] ?? null )
        || ! is_array( $uploads['tmp_name'] ?? null ) || ! is_array( $uploads['error'] ?? null ) ) ) {
        return false;
    }
    $names = $uploads['name'] ?? array();
    $names = is_array($names) ? $names : array();
    if (count($names) > 3) {
        return false;
    }
    $labels = array();
    $allowed = array('jpg|jpeg' => 'image/jpeg','png' => 'image/png','webp' => 'image/webp');
    if ('file' === $field['type']) {
        $allowed += array('pdf' => 'application/pdf','txt' => 'text/plain');
    }
    foreach ($names as $i => $original) {
        $error = (int)($uploads['error'][$i] ?? UPLOAD_ERR_NO_FILE);
        if (UPLOAD_ERR_NO_FILE === $error) {
            continue;
        }
        $tmp = $uploads['tmp_name'][$i] ?? '';
        if (UPLOAD_ERR_OK !== $error || !is_string($tmp) || !is_uploaded_file($tmp) || !is_string($original)) {
            return false;
        }
        $size = filesize($tmp);
        $bytes += $size;
        if ($size < 1 || $bytes > 2 * MB_IN_BYTES) {
            return false;
        }
        $name = sanitize_file_name(wp_basename($original));
        $type = wp_check_filetype($name, $allowed)['type'];
        if (!$type) {
            return false;
        }
        $content = file_get_contents($tmp);
        if (false === $content) {
            return false;
        }
        if (0 === strpos($type, 'image/') && wp_get_image_mime($tmp) !== $type) {
            return false;
        }
        if ('application/pdf' === $type && 0 !== strpos($content, '%PDF-')) {
            return false;
        }
        if ('text/plain' === $type && (false !== strpos($content, "\0") || !preg_match('//u', $content))) {
            return false;
        }
        $files[$field['id']][] = array('name' => $name,'mime' => $type,'data' => base64_encode($content));
        $labels[] = $name;
    }
    return implode("\n", $labels);
}
function marsa_core_error($message, $status = 422, $field = '')
{
    return new WP_Error('rqel_invalid', $message, array('status' => $status,'field' => $field));
}
function marsa_core_answer($f, $input, &$files, &$bytes, $uploaded = array())
{
    $type = $f['type'];
    $raw = is_scalar($input) ? trim((string)$input) : '';
    $out = marsa_core_text($raw, 1000);
    $list = is_array($input) ? $input : array();
    $error = marsa_core_error(__('Check this field. Please enter a valid value.','marsa-core'), 422, $f['id']);
    if (in_array($type, array('file','image'), true)) {
        $out = marsa_core_attach($f, $files, $bytes, $uploaded);
        if (false === $out) {
            return marsa_core_error(__('Check the file type, file count and upload size.','marsa-core'), 422, $f['id']);
        }
    } elseif (in_array($type, array('emailconfirm','daterange','timeperiod'), true)) {
        $a = marsa_core_text($list[0] ?? '');
        $b = marsa_core_text($list[1] ?? '');
        if ('' !== $a || '' !== $b) {
            if ('emailconfirm' === $type) {
                if (!is_email($a) || 0 !== strcasecmp($a, $b)) {
                    return $error;
                }$out = $a;
            } else {
                $fmt = 'daterange' === $type ? 'Y-m-d' : 'H:i';
                foreach (array($a,$b) as $v) {
                    $date = DateTimeImmutable::createFromFormat('!'.$fmt, $v);
                    if (!$date || $date->format($fmt) !== $v) {
                        return $error;
                    }
                }if ($b < $a) {
                    return $error;
                }$out = $a.' — '.$b;
            }
        }
    } elseif ('multimatrix' === $type) {
        $opts = marsa_core_specs($f);
        $lines = array();
        foreach (marsa_core_lines($f['rows']) as $i => $row) {
            $vals = $list[$i] ?? array();
            if (!is_array($vals) || ($f['required'] && !$vals)) {
                return $error;
            }
            foreach ($vals as $v) {
                if (!is_scalar($v) || !array_key_exists($v, $opts)) {
                    return $error;
                }
            }
            if ($vals) {
                $lines[] = $row.' — '.implode(', ', array_unique($vals));
            }
        }$out = implode("\n", $lines);
    } elseif ('hidden' === $type) {
        $out = $f['placeholder'];
    } elseif ('textarea' === $type) {
        $out = mb_substr(sanitize_textarea_field($raw), 0, 8000);
    } elseif (in_array($type, array('name','address','matrix','ranking','repeat','chain','signature'), true)) {
        $lines = array();
        if (in_array($type, array('name','address'), true)) {
            foreach (marsa_core_parts($type) as $i => $label) {
                $v = marsa_core_text($list[$i] ?? '');
                if ($f['required'] && ('name' === $type || $i < 2) && '' === $v) {
                    return $error;
                }
                if ('' !== $v) {
                    $lines[] = $label.' — '.$v;
                }
            }
        } elseif ('chain' === $type) {
            $parent = marsa_core_text($list[0] ?? '');
            $child = marsa_core_text($list[1] ?? '');
            $groups = marsa_core_pairs($f);
            if ('' !== $parent || '' !== $child) {
                if (!isset($groups[$parent]) || !in_array($child, $groups[$parent], true)) {
                    return $error;
                }$lines[] = $parent.' / '.$child;
            }
        } elseif ('matrix' === $type || 'ranking' === $type) {
            $rows = 'matrix' === $type ? marsa_core_lines($f['rows']) : array_values(marsa_core_specs($f));
            $opts = marsa_core_specs($f);
            $used = array();
            foreach ($rows as $i => $row) {
                $v = marsa_core_text($list[$i] ?? '');
                if ('' === $v) {
                    if ($f['required']) {
                        return $error;
                    }continue;
                }
                if ('matrix' === $type && !array_key_exists($v, $opts)) {
                    return $error;
                }
                if ('ranking' === $type && (!ctype_digit($v) || (string)(int)$v !== $v || (int)$v < 1 || (int)$v > count($rows) || isset($used[$v]))) {
                    return $error;
                }
                $used[$v] = true;
                $lines[] = $row.' — '.$v;
            }
        } elseif ('repeat' === $type) {
            if (count($list) > 20) {
                return $error;
            }
            $cols = array_slice(marsa_core_lines($f['rows']), 0, 8);
            foreach ($list as $row) {
                $parts = array();
                if (!is_array($row)) {
                    return $error;
                }
                foreach ($cols as $i => $col) {
                    $v = marsa_core_text($row[$i] ?? '');
                    if ('' !== $v) {
                        $parts[] = $col.' — '.$v;
                    }
                }
                if ($parts) {
                    $lines[] = implode(' / ', $parts);
                }
            }
        } else {
            $typed = marsa_core_text($list['typed'] ?? '', 180);
            $strokes = $list['strokes'] ?? '';
            if (!is_string($strokes) || strlen($strokes) > 80000) {
                return $error;
            }
            if ('' !== $strokes) {
                $paths = json_decode($strokes, true);
                if (!is_array($paths) || count($paths) > 80) {
                    return $error;
                }
                $valid = array();
                $count = 0;
                foreach ($paths as $path) {
                    if (!is_array($path)) {
                        return $error;
                    }$points = array();
                    foreach ($path as $pair) {
                        if (++$count > 4000 || !is_array($pair) || count($pair) !== 2 || !isset($pair[0],$pair[1]) || !is_numeric($pair[0]) || !is_numeric($pair[1]) || $pair[0] < 0 || $pair[0] > 600 || $pair[1] < 0 || $pair[1] > 180) {
                            return $error;
                        }$points[] = array((int)$pair[0],(int)$pair[1]);
                    }
                    if (count($points) > 1) {
                        $valid[] = $points;
                    }
                }
                if ($valid) {
                    $files[$f['id']][] = array('drawing' => $valid);
                    $lines[] = __('Drawn signature','marsa-core');
                }
            }
            if ('' !== $typed) {
                $lines[] = $typed;
            }
        }
        $out = implode("\n", $lines);
    } elseif (in_array($type, array('select','radio','multi','checks','country','postpick','productpick','category','termspick','imagechoice','yesno','item'), true)) {
        $opts = marsa_core_specs($f);
        if ('item' === $type) {
            $opts = array_combine(array_keys(marsa_core_pairs($f)), array_keys(marsa_core_pairs($f)));
        }
        $vals = in_array($type, array('multi','checks'), true) ? $list : ('' === $raw ? array() : array($raw));
        if (count($vals) > 100) {
            return $error;
        }$labels = array();
        foreach ($vals as $v) {
            if (!is_scalar($v) || !array_key_exists($v, $opts)) {
                return $error;
            }$labels[] = $opts[$v];
        }
        $out = implode("\n", array_unique($labels));
    } elseif ('consent' === $type || 'terms' === $type) {
        if ('' !== $raw && '1' !== $raw) {
            return $error;
        }$out = '1' === $raw ? __('Accepted','marsa-core') : '';
    } elseif ('' !== $raw) {
        switch ($type) {
            case 'mask':
                if ($f['placeholder']) {
                    $bits = preg_split('//u', $f['placeholder'], -1, PREG_SPLIT_NO_EMPTY);
                    $pattern = '';
                    foreach ($bits as $bit) {
                        $pattern .= '#' === $bit ? '\p{Nd}' : ('A' === $bit ? '\p{L}' : preg_quote($bit, '/'));
                    }if (!preg_match('/^'.$pattern.'$/uD', $raw)) {
                        return $error;
                    }
                }break;
            case 'email': if (!is_email($raw)) {
                return $error;
            }$out = sanitize_email($raw);
                break;
            case 'phone': if (!preg_match('/^\+?[\p{Nd}() .\-]{5,30}$/u', $raw)) {
                return $error;
            }break;
            case 'url': if (!filter_var($raw, FILTER_VALIDATE_URL) || !in_array(strtolower((string)wp_parse_url($raw, PHP_URL_SCHEME)), array('http','https'), true)) {
                return $error;
            }$out = esc_url_raw($raw);
                break;
            case 'number':case 'integer':case 'currency':case 'quantity':case 'range':case 'rating':case 'nps':
                if (!is_numeric($raw) || !is_finite((float)$raw) || abs((float)$raw) > 1000000000) {
                    return $error;
                }
                $min = $f['min'];
                $max = $f['max'];
                if ('rating' === $type) {
                    $min = 1;
                    $max = 5;
                }if ('nps' === $type) {
                    $min = 0;
                    $max = 10;
                }
                if ('range' === $type) {
                    $min = '' === $min ? 0 : $min;
                    $max = '' === $max ? 100 : $max;
                }
                if ('quantity' === $type) {
                    $min = max(1, (float)$min);
                }
                if (('' !== $min && (float)$raw < (float)$min) || ('' !== $max && (float)$raw > (float)$max)) {
                    return $error;
                }
                if (in_array($type, array('quantity','integer','rating','nps','range'), true) && floor((float)$raw) !== (float)$raw) {
                    return $error;
                }
                if ('currency' === $type && abs(round((float)$raw, 2) - (float)$raw) > 1e-8) {
                    return $error;
                }
                break;
            case 'color': if (!preg_match('/^#[a-f0-9]{6}$/iD', $raw)) {
                return $error;
            }break;
            case 'date':case 'time':case 'datetime-local':case 'month':
                $fmt = array('date' => 'Y-m-d','time' => 'H:i','datetime-local' => 'Y-m-d\TH:i','month' => 'Y-m')[$type];
                $date = DateTimeImmutable::createFromFormat('!'.$fmt, $raw);
                if (!$date || $date->format($fmt) !== $raw) {
                    return $error;
                }break;
            case 'week':
                if (!preg_match('/^(\d{4})-W(\d{2})$/D', $raw, $m) || (new DateTimeImmutable())->setISODate((int)$m[1], (int)$m[2])->format('o-\WW') !== $raw) {
                    return $error;
                }break;
        }
    }
    if ($f['required'] && '' === (string)$out) {
        return marsa_core_error(__('This field is required.','marsa-core'),422,$f['id']);
    }
    return $out;
}

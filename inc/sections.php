<?php

defined('ABSPATH') || exit;

/** Each section describes the controls shared by the library and Elementor. */
function marsa_core_section_types()
{
    return array(
        'faq' => array(__('FAQ','marsa-core'),__('Questions','marsa-core'),array('accordion' => __('Accordion','marsa-core'),'panels' => __('Panels','marsa-core'),'columns' => __('Two columns','marsa-core')),array('title' => __('Question','marsa-core'),'body' => __('Answer','marsa-core'),'tag' => __('Topic','marsa-core'))),
        'reviews' => array(__('Customer reviews','marsa-core'),__('Reviews','marsa-core'),array('cards' => __('Review cards','marsa-core'),'spotlight' => __('Spotlight','marsa-core'),'editorial' => __('Editorial','marsa-core')),array('title' => __('Customer name','marsa-core'),'body' => __('Review text','marsa-core'),'subtitle' => __('Role or company','marsa-core'),'number' => __('Rating from 1 to 5','marsa-core'),'image' => __('Customer photo','marsa-core'))),
        'services' => array(__('Service cards','marsa-core'),__('Services','marsa-core'),array('tiles' => __('Tiles','marsa-core'),'rows' => __('List','marsa-core')),array('title' => __('Service name','marsa-core'),'body' => __('Description','marsa-core'),'image' => __('Cover image','marsa-core'),'tag' => __('Category label','marsa-core'),'url' => __('Link','marsa-core'),'cta' => __('Link text','marsa-core'))),
        'steps' => array(__('Process timeline','marsa-core'),__('Steps','marsa-core'),array('timeline' => __('Timeline','marsa-core'),'tiles' => __('Tiles','marsa-core')),array('title' => __('Step title','marsa-core'),'body' => __('Description','marsa-core'),'tag' => __('Duration','marsa-core'))),
        'team' => array(__('Team members','marsa-core'),__('Members','marsa-core'),array('tiles' => __('Portrait cards','marsa-core'),'rows' => __('List','marsa-core')),array('title' => __('Member name','marsa-core'),'subtitle' => __('Role or company','marsa-core'),'body' => __('Biography','marsa-core'),'image' => __('Portrait','marsa-core'),'url' => __('Profile link','marsa-core'),'cta' => __('Link text','marsa-core'))),
        'pricing' => array(__('Pricing plans','marsa-core'),__('Plans','marsa-core'),array('tiles' => __('Pricing cards','marsa-core'),'rows' => __('List','marsa-core')),array('title' => __('Plan name','marsa-core'),'subtitle' => __('Billing period','marsa-core'),'number' => __('Display price','marsa-core'),'tag' => __('Plan label','marsa-core'),'body' => __('Features, one per line','marsa-core'),'url' => __('Link','marsa-core'),'cta' => __('Button label','marsa-core'))),
        'logos' => array(__('Client logos','marsa-core'),__('Clients','marsa-core'),array('tiles' => __('Logo wall','marsa-core'),'rail' => __('Logo strip','marsa-core')),array('title' => __('Client name','marsa-core'),'image' => __('Logo','marsa-core'),'url' => __('Client website','marsa-core'))),
        'metrics' => array(__('Key figures','marsa-core'),__('Figures','marsa-core'),array('tiles' => __('Metric cards','marsa-core'),'band' => __('Horizontal band','marsa-core')),array('title' => __('Metric label','marsa-core'),'number' => __('Display value','marsa-core'),'body' => __('Supporting detail','marsa-core'))),
        'cta' => array(__('Call to action','marsa-core'),__('Calls to action','marsa-core'),array('split' => __('Split banner','marsa-core'),'banner' => __('Banner','marsa-core')),array('title' => __('Headline','marsa-core'),'body' => __('Description','marsa-core'),'tag' => __('Category label','marsa-core'),'image' => __('Cover image','marsa-core'),'url' => __('Link','marsa-core'),'cta' => __('Button label','marsa-core'))),
        'beforeafter' => array(__('Before and after','marsa-core'),__('Comparisons','marsa-core'),array('reveal' => __('Image reveal','marsa-core'),'side' => __('Side by side','marsa-core')),array('title' => __('Project name','marsa-core'),'body' => __('Description','marsa-core'),'image' => __('Before image','marsa-core'),'after_image' => __('After image','marsa-core'))),
        'projects' => array(__('Project showcase','marsa-core'),__('Projects','marsa-core'),array('tiles' => __('Project cards','marsa-core'),'feature' => __('Featured project','marsa-core')),array('title' => __('Project name','marsa-core'),'tag' => __('Project category','marsa-core'),'body' => __('Project summary','marsa-core'),'image' => __('Cover image','marsa-core'),'url' => __('Case study link','marsa-core'),'cta' => __('Link text','marsa-core'))),
    );
}
function marsa_core_section_choices($type = '')
{
    $options = array();
    foreach (get_posts(array('post_type' => 'rqel_section','post_status' => 'publish','posts_per_page' => -1,'orderby' => 'title','order' => 'ASC')) as $p) {
        if (!$type || $type === get_post_meta($p->ID, '_rqel_kind', true)) {
            $options[$p->ID] = $p->post_title;
        }
    }
    return $options;
}
function marsa_core_section_items($type, $items)
{
    $spec = marsa_core_section_types()[$type] ?? null;
    if (!$spec) {
        return array();
    }
    $out = array();
    foreach (array_slice(is_array($items) ? $items : array(), 0, 60) as $item) {
        if (!is_array($item)) {
            continue;
        }$row = array();
        foreach ($spec[3] as $key => $label) {
            $v = $item[$key] ?? '';
            if (in_array($key, array('image','after_image'), true)) {
                $row[$key] = absint(is_array($v) ? ($v['id'] ?? 0) : $v);
            } elseif ('url' === $key) {
                $value = is_array($v) ? ($v['url'] ?? '') : $v;
                $row[$key] = is_string($value) ? esc_url_raw($value, array('https','http','mailto','tel')) : '';
            } elseif ('body' === $key) {
                $row[$key] = is_string($v) ? mb_substr(sanitize_textarea_field($v), 0, 4000) : '';
            } elseif ('number' === $key && 'reviews' === $type) {
                $row[$key] = in_array((string)$v, array('1','2','3','4','5'), true) ? (string)$v : '';
            } else {
                $row[$key] = marsa_core_text($v, 350);
            }
        }
        if ('' !== $row['title']) {
            $out[] = $row;
        }
    }
    return $out;
}
add_action('init', function () {
    register_post_type('rqel_section', array('public' => false,'show_ui' => true,'show_in_menu' => 'edit.php?post_type=rqel_form','supports' => array('title'),'rewrite' => false,'query_var' => false,
        'labels' => array('name' => __('Saved sections','marsa-core'),'singular_name' => __('Section','marsa-core'),'add_new_item' => __('Create section','marsa-core'),'edit_item' => __('Edit section','marsa-core')),
        'capabilities' => (array)get_post_type_object('rqel_form')->cap,'map_meta_cap' => false,
    ));
}, 12);
function marsa_core_section_data($id)
{
    $kind = get_post_meta($id, '_rqel_kind', true) ?: 'faq';
    $config = wp_parse_args((array)get_post_meta($id, '_rqel_section_settings', true), array('heading' => '','intro' => '','layout' => '','autoplay' => false,'search' => true,'topics' => true));
    return array($kind,$config,(array)get_post_meta($id, '_rqel_items', true));
}
function marsa_core_saved_section($id, $type = '')
{
    if (!$id || 'rqel_section' !== get_post_type($id) || 'publish' !== get_post_status($id)) {
        return '';
    }
    list($kind, $settings, $rows) = marsa_core_section_data($id);
    return $type && $type !== $kind ? '' : marsa_core_section_render($kind, $settings, $rows);
}
add_shortcode('riwaqo_section', function ($a) {
    $a = shortcode_atts(array('id' => 0), $a);
    return wp_kses(marsa_core_saved_section(absint($a['id'])), marsa_core_allowed_html());
});
function marsa_core_section_assets()
{
    wp_enqueue_style('rqel-sections', MARSA_CORE_URL.'assets/sections.css', array(), '1.0.0-marsa1');
    wp_enqueue_script('rqel-sections', MARSA_CORE_URL.'assets/sections.js', array(), '1.0.0-marsa1', true);
}
add_action('wp_enqueue_scripts', function () {
    if (marsa_core_has_embed('section')) {
        marsa_core_section_assets();
    }
});
function marsa_core_section_img($id, $size = 'medium', $decorative = false)
{
    if (!$id || !wp_attachment_is_image($id)) {
        return '';
    }
    return wp_get_attachment_image($id, $size, false, $decorative ? array('alt' => '') : array());
}
function marsa_core_section_link($row)
{
    if (empty($row['url'])) {
        return '';
    }
    return '<a class="rqs-link" href="'.esc_url($row['url']).'">'.esc_html($row['cta'] ?: $row['title']).'<span aria-hidden="true"> ↗</span></a>';
}
function marsa_core_section_render($type, $config, $rows)
{
    $spec = marsa_core_section_types()[$type] ?? null;
    if (!$spec) {
        return '';
    }
    $rows = marsa_core_section_items($type, $rows);
    if (!$rows) {
        return '';
    }
    $config = wp_parse_args($config, array('heading' => '','intro' => '','layout' => '','autoplay' => false,'search' => true,'topics' => true));
    $layout = isset($spec[2][$config['layout']]) ? $config['layout'] : array_key_first($spec[2]);
    $id = wp_unique_id('rqel-s-');
    marsa_core_section_assets();
    ob_start();
    if (did_action('wp_head') && !wp_style_is('rqel-sections', 'done')) {
        wp_print_styles('rqel-sections');
    }
    $heading = marsa_core_text($config['heading']);
    $intro = sanitize_textarea_field($config['intro']);
    echo '<section class="marsa-section rqs rqs-'.esc_attr($type).' rqs-'.esc_attr($layout).'" aria-label="'.esc_attr($heading ?: $spec[0]).'" data-rqs="'.esc_attr($type).'" data-auto="'.(!empty($config['autoplay']) ? '1' : '0').'">';
    if ($heading || $intro) {
        echo '<header class="rqs-header">';
        if ($heading) {
            echo '<h2>'.esc_html($heading).'</h2>';
        }if ($intro) {
            echo '<p>'.nl2br(esc_html($intro)).'</p>';
        }echo '</header>';
    }
    if ('faq' === $type) {
        $topics = array_unique(array_filter(array_column($rows, 'tag'), 'strlen'));
        if (!empty($config['search']) || (!empty($config['topics']) && $topics)) {
            echo '<div class="rqs-filters" hidden>';
            if (!empty($config['search'])) {
                echo '<label>'.esc_html(__('Search questions','marsa-core')).'<input type="search" placeholder="'.esc_attr(__('Search by keyword','marsa-core')).'"></label>';
            }
            if (!empty($config['topics']) && $topics) {
                echo '<label>'.esc_html(__('Topic','marsa-core')).'<select><option value="">'.esc_html(__('All topics','marsa-core')).'</option>';
                foreach ($topics as $t) {
                    echo '<option>'.esc_html($t).'</option>';
                }echo '</select></label>';
            }
            echo '</div>';
        }
        echo '<div class="rqs-faq-list">';
        foreach ($rows as $row) {
            echo '<details data-topic="'.esc_attr($row['tag']).'"><summary>'.esc_html($row['title']).'</summary><div>'.wp_kses_post( wpautop(esc_html($row['body'])) ).'</div></details>';
        }
        echo '</div><p class="rqs-empty" hidden>'.esc_html(__('No matching questions.','marsa-core')).'</p><span class="rqs-sr" role="status" data-faq-status data-label="'.esc_attr(__('Matching questions','marsa-core')).'"></span>';
    } elseif ('reviews' === $type) {
        echo '<div class="rqs-track" id="'.esc_attr($id).'" tabindex="0" role="group" aria-label="'.esc_attr(__('Customer reviews','marsa-core')).'">';
        foreach ($rows as $row) {
            echo '<figure class="rqs-review">';
            if ($row['number']) {
                /* translators: %d: rating value. */
                echo '<div class="rqs-stars" role="img" aria-label="'.esc_attr(sprintf(__('%d out of 5 stars','marsa-core'), (int)$row['number'])).'"><span aria-hidden="true">'.esc_html(str_repeat('★', (int)$row['number']).str_repeat('☆', 5 - (int)$row['number'])).'</span></div>';
            }
            echo '<blockquote>'.wp_kses_post( wpautop(esc_html($row['body'])) ).'</blockquote><figcaption>'.wp_kses_post( marsa_core_section_img($row['image'], 'thumbnail', true) ).'<span><strong>'.esc_html($row['title']).'</strong>';
            if ($row['subtitle']) {
                echo '<small>'.esc_html($row['subtitle']).'</small>';
            }echo '</span></figcaption></figure>';
        }
        echo '</div>';
        if (count($rows) > 1) {
            echo '<div class="rqs-nav" hidden><button type="button" data-back aria-controls="'.esc_attr($id).'" aria-label="'.esc_attr(__('Previous review','marsa-core')).'"><span aria-hidden="true">←</span></button><span data-position aria-live="off"></span><button type="button" data-forward aria-controls="'.esc_attr($id).'" aria-label="'.esc_attr(__('Next review','marsa-core')).'"><span aria-hidden="true">→</span></button>';
            if ($config['autoplay']) {
                echo '<button type="button" data-play data-pause="'.esc_attr(__('Pause slideshow','marsa-core')).'" data-resume="'.esc_attr(__('Play slideshow','marsa-core')).'">'.esc_html(__('Play slideshow','marsa-core')).'</button>';
            }echo '</div>';
        }
    } else {
        $tag = 'steps' === $type ? 'ol' : 'ul';
        echo '<'.tag_escape( $tag ).' class="rqs-list">';
        foreach ($rows as $i => $row) {
            echo '<li class="rqs-card">';
            if ('beforeafter' === $type) {
                $before = marsa_core_section_img($row['image'], 'large');
                $after = marsa_core_section_img($row['after_image'], 'large');
                echo '<div class="rqs-compare">';
                foreach (array(__('Before','marsa-core') => $before,__('After','marsa-core') => $after) as $state => $markup) {
                    if ($markup) {
                        echo '<figure>'.wp_kses_post($markup).'<figcaption>'.esc_html($state).'</figcaption></figure>';
                    }
                }
                echo '</div>';
                if ('reveal' === $layout && $before && $after) {
                    echo '<label hidden class="rqs-scrubber">'.esc_html(__('Reveal the after image','marsa-core')).'<input type="range" min="0" max="100" value="50"></label>';
                }
                echo '<div class="rqs-card-copy"><h3>'.esc_html($row['title']).'</h3>'.wp_kses_post( wpautop(esc_html($row['body'])) ).'</div>';
            } elseif ('logos' === $type) {
                echo $row['url'] ? '<a href="'.esc_url($row['url']).'">' : '<span>';
                $img = marsa_core_section_img($row['image'], 'medium', true);
                echo wp_kses_post($img).'<strong'.($img ? ' class="rqs-sr"' : '').'>'.esc_html($row['title']).'</strong>';
                echo $row['url'] ? '</a>' : '</span>';
            } else {
                if (!empty($row['image'])) {
                    echo '<div class="rqs-image">'.wp_kses_post( marsa_core_section_img($row['image'], 'large', true) ).'</div>';
                }
                echo '<div class="rqs-card-copy">';
                if ('steps' === $type) {
                    echo '<span class="rqs-step">'.esc_html(number_format_i18n($i + 1)).'</span>';
                }
                if (!empty($row['tag'])) {
                    echo '<small class="rqs-tag">'.esc_html($row['tag']).'</small>';
                }
                if ('metrics' === $type) {
                    echo '<strong class="rqs-figure">'.esc_html($row['number']).'</strong>';
                }
                echo '<h3>'.esc_html($row['title']).'</h3>';
                if ('pricing' === $type) {
                    echo '<strong class="rqs-price">'.esc_html($row['number']).'</strong>';
                }
                if (!empty($row['subtitle'])) {
                    echo '<small class="rqs-sub">'.esc_html($row['subtitle']).'</small>';
                }
                if (!empty($row['body'])) {
                    if ('pricing' === $type) {
                        echo '<ul class="rqs-inclusions">';
                        foreach (marsa_core_lines($row['body']) as $line) {
                            echo '<li>'.esc_html($line).'</li>';
                        }echo '</ul>';
                    } else {
                        echo wp_kses_post( wpautop(esc_html($row['body'])) );
                    }
                }
                if (isset($row['cta'])) {
                    echo wp_kses_post( marsa_core_section_link($row) );
                }
                echo '</div>';
            }
            echo '</li>';
        }echo '</'.tag_escape( $tag ).'>';
    }
    echo '</section>';
    return ob_get_clean();
}

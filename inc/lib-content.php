<?php
defined('ABSPATH') || exit;
if(!isset($this) || !$this instanceof Marsa_Library_Widget)return;
// Keep template temporaries isolated from the parent render method.
(function () use ( $s, $key, $t, $items, $uid, $editor, $text, $copy ) {
switch($key):
case 'rich':
case 'reveal':
    echo '<div class="ml-copy">'; $copy($s['ml_copy']??'');echo '</div>';break;
case 'banner': ?>
    <div class="ml-backdrop"><?php $this->image($s['ml_image']??array()); ?><div><h2 class="ml-title"><?php echo esc_html($t); ?></h2>
    <?php $copy($s['ml_copy']??'');if(!empty($s['ml_link']['url']))$this->link($s,__('View details','marsa-core'),'more'); ?></div></div>
<?php break;
case 'actions':case 'social':case 'anchors': ?>
    <nav class="ml-flex" aria-label="<?php echo esc_attr($t); ?>"><?php foreach($items as $i=>$item):
        if('anchors'===$key){$item['ml_link']=array('url'=>'#'.ltrim(sanitize_text_field($item['ml_anchor']??''),'#'));} ?>
        <span><?php $this->icon($item);$this->link($item,$item['ml_name']??'','action'.$i); ?></span>
    <?php endforeach; ?></nav>
<?php break;
case 'icons':case 'trust':case 'checklist':case 'map': ?>
    <ul class="<?php echo in_array($key,array('icons','trust'),true)?'ml-grid':'ml-list'; ?>">
    <?php foreach($items as $i=>$item): ?>
        <li><?php
        if('checklist'===$key)echo '<span aria-hidden="true">✓</span>';
        if('icons'===$key)$this->icon($item);
        if('trust'===$key)$this->image($item['ml_photo']??array(),'medium');
        if('map'===$key){$stage=$item['ml_stage']??'later';echo '<small class="ml-status-'.esc_attr(sanitize_key($stage)).'">'.esc_html((array('now'=>__('In progress','marsa-core'),'done'=>__('Completed','marsa-core'),'later'=>__('Upcoming','marsa-core'))[$stage]??__('Upcoming','marsa-core'))).'</small>';}
        echo '<div><strong>'; $this->link($item,$item['ml_name']??'','feature'.$i);echo '</strong>';
        if(!empty($item['ml_body']))echo '<p>'.esc_html($item['ml_body']).'</p>'; ?></div></li>
    <?php endforeach; ?></ul>
<?php break;
case 'contact':
    echo '<address><strong class="ml-title">'.esc_html($t).'</strong>';
    if(!empty($s['ml_phone']))echo '<a dir="ltr" href="tel:'.esc_attr(preg_replace('/[^0-9+]/','',$s['ml_phone'])).'">'.esc_html($s['ml_phone']).'</a>';
    if(is_email($s['ml_email']??''))echo '<a href="'.esc_url('mailto:'.$s['ml_email']).'">'.esc_html($s['ml_email']).'</a>';
    echo esc_html($s['ml_address']??'').'</address>';break;
case 'crumbs':
    echo '<nav aria-label="'.esc_attr($t).'"><a href="'.esc_url(home_url('/')).'">'.esc_html($s['ml_home']??'').'</a>';
    foreach(array_reverse(get_post_ancestors(get_the_ID())) as $ancestor)if('publish'===get_post_status($ancestor) && !get_post_field('post_password',$ancestor))echo ' / <a href="'.esc_url(get_permalink($ancestor)).'">'.esc_html(get_the_title($ancestor)).'</a>';
    echo ' / <span aria-current="page">'.esc_html(get_the_title()).'</span></nav>';break;
case 'divider':
    $path=array('wave'=>'M0 30 Q 150 0 300 30 T600 30 T900 30 T1200 30 V60 H0Z','angle'=>'M0 0 L600 55 L1200 0 V60 H0Z','curve'=>'M0 55 Q600 -52 1200 55 V60 H0Z'); ?>
    <svg viewBox="0 0 1200 60" preserveAspectRatio="none" aria-hidden="true"><path fill="currentColor" d="<?php echo esc_attr($path[$s['ml_shape']??'wave']??$path['wave']); ?>"/></svg>
<?php break;
case 'alert': ?>
    <aside><div><strong><?php $this->link($s,$t,'alert'); ?></strong><?php $copy($s['ml_copy']??''); ?></div><button type="button" aria-label="<?php echo esc_attr(__('Close','marsa-core')); ?>">×</button></aside>
<?php break;
case 'ring':$percent=min(100,absint($s['ml_amount']??0)); ?>
    <div role="meter" aria-label="<?php echo esc_attr($t); ?>" aria-valuenow="<?php echo (int)$percent; ?>" aria-valuemin="0" aria-valuemax="100" style="--fill:<?php echo (int)$percent; ?>%"><b><?php echo (int)$percent; ?>%</b></div>
<?php break;
case 'counter':echo '<b data-number="'.absint($s['ml_number']??0).'">'.esc_html(number_format_i18n(absint($s['ml_number']??0))).'</b> '.esc_html($s['ml_suffix']??'');break;
case 'coupon': ?>
    <div class="ml-flex"><strong><?php $this->link($s,$t,'offer'); ?></strong><code dir="ltr"><?php echo esc_html($s['ml_code']??''); ?></code><button type="button" data-done="<?php echo esc_attr(__('Copied','marsa-core')); ?>"><?php $text(__('Copy','marsa-core')); ?></button></div>
<?php break;
case 'switch': ?>
    <div class="ml-flex" hidden><?php foreach(array('first','second') as $part): ?><button type="button"><?php echo esc_html($s['ml_'.$part]??''); ?></button><?php endforeach; ?></div>
    <?php foreach(array('copy','alternate') as $part): ?><div data-panel><?php $copy($s['ml_'.$part]??''); ?></div><?php endforeach; ?>
<?php break;
case 'mega':
    if(!empty($s['ml_menu'])&&wp_get_nav_menu_object(absint($s['ml_menu'])))wp_nav_menu(array('menu'=>absint($s['ml_menu']),'container'=>'nav','menu_class'=>'ml-menu','menu_id'=>$uid,'fallback_cb'=>false,'depth'=>3));
    elseif($editor)$text(__('Choose a menu','marsa-core'));
    break;
case 'sticky':$this->link($s,$t,'sticky');break;
case 'float':$phone=preg_replace('/(?!^)[+]|[^+0-9]/','',$s['ml_phone']??'');if($phone)echo '<a class="ml-float" href="tel:'.esc_attr($phone).'">'.esc_html($t).'</a>';elseif($editor)$text(__('Phone','marsa-core'));break;
case 'top':echo '<button type="button">↑ '.esc_html($t).'</button>';break;
case 'reading':echo '<progress max="100" value="0" aria-label="'.esc_attr($t).'"></progress>';break;
case 'pager':
    echo '<nav class="ml-flex">';previous_post_link('%link','← %title');next_post_link('%link','%title →');echo '</nav>';break;
endswitch;
})();

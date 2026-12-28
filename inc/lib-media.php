<?php
defined('ABSPATH') || exit;
if(!isset($this) || !$this instanceof Marsa_Library_Widget)return;
// Keep template temporaries isolated from the parent render method.
(function () use ( $s, $key, $t, $items, $uid, $text, $nav ) {
if('device'===$key || 'zoom'===$key): ?>
    <div class="ml-frame" data-frame="<?php echo esc_attr($s['ml_device']??'zoom'); ?>"><?php $this->image($s['ml_image']??array(),'full'); ?></div>
    <?php if('zoom'===$key): ?><button type="button" aria-pressed="false"><?php $text(__('Zoom','marsa-core')); ?></button><?php endif; ?>
<?php elseif('movies'===$key):
    foreach($items as $i=>$item){
        $id=absint($item['ml_movie']['id']??0);
        if(!$id||0!==strpos((string)get_post_mime_type($id),'video/'))continue;
        echo '<details><summary>'.esc_html($item['ml_name']??'').'</summary><video controls playsinline preload="none" src="'.esc_url(wp_get_attachment_url($id)).'"></video></details>';
    }
else:
    $grid=in_array($key,array('bento','gallery'),true)?'ml-grid':'ml-track'; ?>
    <div class="<?php echo esc_attr($grid); ?>">
    <?php foreach($items as $i=>$item):
        $name=$item['ml_name']??'';
        $photo=$item['ml_photo']??array();
        $body=$item['ml_body']??'';
        if('fold'===$key): ?>
            <details name="<?php echo esc_attr($uid); ?>" <?php if(!$i)echo 'open'; ?>><summary><?php echo esc_html($name); ?></summary><?php $this->image($photo); ?><p><?php echo esc_html($body); ?></p></details>
        <?php elseif('gallery'===$key):
            $url=wp_get_attachment_image_url(absint($photo['id']??0),'full')?:($photo['url']??''); ?>
            <a href="<?php echo esc_url($url); ?>" aria-label="<?php echo esc_attr($name); ?>"><?php $this->image($photo); ?><span><?php echo esc_html($name); ?></span></a>
        <?php else: ?>
            <div class="ml-tile"><?php $this->image($photo); ?><div>
                <strong><?php $this->link($item,$name,'tile'.$i); ?></strong>
                <?php if($body): ?><p><?php echo esc_html($body); ?></p><?php endif; ?>
            </div></div>
        <?php endif; ?>
    <?php endforeach; ?>
    </div>
    <?php if('gallery'===$key): ?><dialog aria-label="<?php echo esc_attr($t); ?>"><button type="button" aria-label="<?php echo esc_attr(__('Close','marsa-core')); ?>">×</button><figure><figcaption></figcaption></figure></dialog>
    <?php elseif(count($items)>1 && in_array($key,array('hero','story'),true)):$nav();endif;
endif;
})();

<?php
/** Template scoped to a single design widget. */
defined( 'ABSPATH' ) || exit;
if ( ! isset( $this ) || ! $this instanceof Marsa_Core_Design_Widget ) { return; }
// Keep template temporaries isolated from the parent render method.
(function () use ( $s, $k, $heading, $rows, $label, $editor ) {
?>
<div class="mdk md-<?php echo esc_attr( $k ); ?>" data-mdk="<?php echo esc_attr( $k ); ?>">
<?php if ( 'headline' === $k ) :
    $tag = in_array( $s['tag'] ?? '', array('h1','h2','h3','h4'), true ) ? $s['tag'] : 'h2';
    if ( ! empty( $s['kicker'] ) ) { echo '<small class="md-body">' . esc_html( $s['kicker'] ) . '</small>'; }
    echo '<' . tag_escape( $tag ) . ' class="md-title">' . esc_html( $heading );
    if ( ! empty( $s['focus_word'] ) ) { echo ' <mark data-mark="' . esc_attr( $s['marker'] ?? 'stroke' ) . '">' . esc_html( $s['focus_word'] ) . '</mark>'; }
    echo '</' . tag_escape( $tag ) . '>';
elseif ( 'magnet' === $k ) : ?>
    <div data-force="<?php echo absint( min(22,absint($s['force'] ?? 8)) ); ?>" class="md-title">
    <?php if ( empty($s['link']['url']) && $editor ) { echo '<span class="md-link">' . esc_html( $heading ) . '</span>'; }
    else { $this->link( $s['link'] ?? array(), $heading, 'button' ); } ?>
    </div>
<?php elseif ( 'timer' === $k ) :
    $deadline = 0;
    if ( ! empty( $s['deadline'] ) && is_string( $s['deadline'] ) ) {
        $date = DateTimeImmutable::createFromFormat( '!Y-m-d H:i', substr( $s['deadline'],0,16 ), wp_timezone() );
        if ( $date ) { $deadline = $date->getTimestamp(); }
    } ?>
    <?php if ( $deadline ) : ?>
        <div class="md-timer-row" data-until="<?php echo (int) $deadline; ?>">
            <div><strong class="md-title"><?php echo esc_html( $heading ); ?></strong><time datetime="<?php echo esc_attr( wp_date('c',$deadline) ); ?>"><?php echo esc_html( wp_date( get_option('date_format').' · '.get_option('time_format'), $deadline ) ); ?></time></div>
            <div role="timer" hidden><?php foreach ( array(__('Days','marsa-core'),__('Hours','marsa-core'),__('Minutes','marsa-core'),__('Seconds','marsa-core')) as $unit ) : ?><span><b>00</b><?php $label($unit); ?></span><?php endforeach; ?></div>
            <div role="status" hidden><?php echo esc_html( $s['done'] ?? '' ); ?></div>
        </div>
    <?php elseif ( $editor ) : $label( __('Choose a date to start the timer.','marsa-core') ); endif; ?>
<?php elseif ( 'video' === $k ) :
    $media = absint( $s['movie']['id'] ?? 0 );
    $src = $media && 0 === strpos( (string) get_post_mime_type( $media ), 'video/' ) ? wp_get_attachment_url( $media ) : '';
    if ( $src ) : ?>
        <button type="button" data-show aria-haspopup="dialog"><?php $this->photo( $s['cover'] ?? array() ); ?><span aria-hidden="true">▶</span><strong class="md-title"><?php echo esc_html($heading); ?></strong></button>
        <dialog aria-label="<?php echo esc_attr( $heading ); ?>"><button type="button" data-hide aria-label="<?php echo esc_attr(__('Close','marsa-core')); ?>">×</button><video controls playsinline preload="none" src="<?php echo esc_url( $src ); ?>"></video></dialog>
    <?php elseif ( $editor ) : $label( __('Choose a video from your media library.','marsa-core') ); endif; ?>
<?php elseif ( 'contents' === $k ) : ?>
    <nav data-depth="<?php echo esc_attr( $s['depth'] ?? 'both' ); ?>" aria-label="<?php echo esc_attr( $heading ); ?>" <?php if ( ! $editor ) { echo 'hidden'; } ?>>
        <strong class="md-title"><?php echo esc_html( $heading ); ?></strong><ol></ol>
    </nav>
<?php else : ?>
    <?php if ( $heading ) : ?><h2 class="md-title"><?php echo esc_html( $heading ); ?></h2><?php endif; ?>
    <?php if ( 'works' === $k || 'billing' === $k ) :
        $filters = array( 'a'=>$s['first'] ?? '', 'b'=>$s['second'] ?? '' );
        if ( 'works' === $k ) {
            $filters = array( '*'=>__('All','marsa-core') );
            foreach ( $rows as $row ) {
                $category = trim( (string) ($row['category'] ?? '') );
                if ( '' !== $category ) { $filters['f'.md5($category)] = $category; }
            }
        }
        if ( count( $filters ) > 1 ) : ?>
            <div class="md-filters" hidden><?php foreach ( $filters as $value=>$text ) : ?><button type="button" aria-pressed="<?php echo array_key_first($filters)===$value ? 'true' : 'false'; ?>" data-choice="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $text ); ?></button><?php endforeach; ?></div>
        <?php endif;
    endif; ?>
    <?php if ( in_array( $k, array('works','flip','billing'), true ) ) : ?>
        <div class="md-grid">
        <?php foreach ( $rows as $i=>$row ) :
            $name = $row['name'] ?? '';
            $cat = trim( (string) ($row['category'] ?? '') );
            ?>
            <article data-category="<?php echo esc_attr( 'f'.md5($cat) ); ?>">
                <?php if ( 'flip' === $k ) : ?>
                    <details><summary><?php $this->photo( $row['photo'] ?? array() ); ?><strong><?php echo esc_html( $name ); ?></strong></summary>
                <?php else : ?>
                    <?php $this->photo( $row['photo'] ?? array() ); ?>
                    <?php if ( $cat ) : ?><small><?php echo esc_html( $cat ); ?></small><?php endif; ?>
                    <strong><?php echo esc_html( $name ); ?></strong>
                    <?php if ( 'billing' === $k ) : foreach ( array('a'=>'first','b'=>'second') as $value=>$name_key ) : ?>
                        <div data-rate="<?php echo esc_attr($value); ?>"><b><?php echo esc_html($row[$value] ?? ''); ?></b> <small><?php echo esc_html($s[$name_key] ?? ''); ?></small></div>
                    <?php endforeach; endif; ?>
                <?php endif; ?>
                <?php if ( ! empty( $row['body'] ) ) : ?><p class="md-body"><?php echo esc_html($row['body']); ?></p><?php endif; ?>
                <?php $this->link( $row['link'] ?? array(), __('View details','marsa-core'), 'row'.$i ); ?>
                <?php if ( 'flip' === $k ) : ?></details><?php endif; ?>
            </article>
        <?php endforeach; ?>
        </div>
    <?php elseif ( 'quotes' === $k && $rows ) : ?>
        <div aria-live="polite">
            <?php foreach ( $rows as $row ) : ?>
                <figure>
                    <?php $this->photo( $row['photo'] ?? array() ); ?>
                    <div><span class="md-stars"><?php echo esc_html( str_repeat('★',min(5,absint($row['amount'] ?? 0))) ); ?></span>
                    <blockquote class="md-body"><?php echo esc_html($row['body'] ?? ''); ?></blockquote><figcaption><?php echo esc_html($row['name'] ?? ''); ?></figcaption></div>
                </figure>
            <?php endforeach; ?>
        </div>
        <?php if ( count($rows)>1 ) : ?><div class="md-arrows" hidden><button type="button" data-dir="-1" aria-label="<?php echo esc_attr(__('Previous','marsa-core')); ?>">←</button><output></output><button type="button" data-dir="1" aria-label="<?php echo esc_attr(__('Next','marsa-core')); ?>">→</button></div><?php endif; ?>
    <?php elseif ( 'hours' === $k ) : ?>
        <dl><?php foreach ( $rows as $row ) : ?><div <?php if ( 'day'.wp_date('w')===($row['day'] ?? '') ) { echo 'aria-current="date"'; } ?>><dt><?php echo esc_html($row['name'] ?? ''); ?></dt><dd class="md-body"><bdi><?php echo esc_html( !empty($row['times']) ? $row['times'] : __('Closed','marsa-core') ); ?></bdi></dd></div><?php endforeach; ?></dl>
    <?php elseif ( 'compare' === $k ) : ?>
        <table aria-label="<?php echo esc_attr($heading); ?>"><thead><tr><th scope="col"><?php $label(__('Feature','marsa-core')); ?></th><th scope="col"><?php echo esc_html($s['first'] ?? ''); ?></th><th scope="col"><?php echo esc_html($s['second'] ?? ''); ?></th></tr></thead>
        <tbody class="md-body"><?php foreach ( $rows as $row ) : ?><tr><th scope="row"><?php echo esc_html($row['name'] ?? ''); ?></th><td><?php echo esc_html($row['a'] ?? ''); ?></td><td><?php echo esc_html($row['b'] ?? ''); ?></td></tr><?php endforeach; ?></tbody></table>
    <?php elseif ( 'progress' === $k ) : ?>
        <?php foreach ( $rows as $row ) : $value = min(100,absint($row['amount'] ?? 0)); ?>
            <label class="md-body"><?php echo esc_html($row['name'] ?? ''); ?><b><?php echo (int)$value; ?>%</b><progress value="<?php echo (int)$value; ?>" max="100"></progress></label>
        <?php endforeach; ?>
    <?php endif; ?>
<?php endif; ?>
</div>
<?php
})();

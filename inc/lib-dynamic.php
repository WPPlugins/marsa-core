<?php
defined('ABSPATH') || exit;
if(!isset($this) || !$this instanceof Marsa_Library_Widget)return;
// Keep template temporaries isolated from the parent render method.
(function () use ( $s, $key, $t, $items, $uid, $count, $editor, $text, $nav ) {
if('share'===$key){
    $url=rawurlencode(get_permalink());
    foreach(array('WhatsApp'=>'https://wa.me/?text='.$url,'Facebook'=>'https://www.facebook.com/sharer/sharer.php?u='.$url,'LinkedIn'=>'https://www.linkedin.com/sharing/share-offsite/?url='.$url) as $name=>$href)echo '<a target="_blank" rel="noopener noreferrer" href="'.esc_url($href).'">'.esc_html($name).'</a> ';
}elseif('downloads'===$key){
    foreach($items as $i=>$row){echo '<p>↓ ';$this->link($row,$row['ml_name']??'','doc'.$i);echo ' <small>'.esc_html($row['ml_body']??'').'</small></p>';}
}elseif('comments'===$key){
    foreach(get_comments(array('number'=>$count,'status'=>'approve','post_status'=>'publish','post_type'=>'post','type'=>'comment')) as $comment){
        if('publish'!==get_post_status($comment->comment_post_ID) || get_post_field('post_password',$comment->comment_post_ID))continue;
        echo '<blockquote><a href="'.esc_url(get_comment_link($comment)).'">'.esc_html(wp_trim_words(wp_strip_all_tags($comment->comment_content),25)).'</a></blockquote>';
    }
}elseif('audio'===$key){
    $id=absint($s['ml_audio']['id']??0);
    if($id && 0===strpos((string)get_post_mime_type($id),'audio/'))echo '<audio controls preload="none" src="'.esc_url(wp_get_attachment_url($id)).'"></audio>';
    elseif($editor)$text(__('Audio file','marsa-core'));
}elseif('login'===$key){
    if(is_user_logged_in())echo '<a href="'.esc_url(wp_logout_url(home_url('/'))).'">'.esc_html(__('Log out','marsa-core')).'</a>';
    else wp_login_form(array('form_id'=>$uid,'id_username'=>$uid.'user','id_password'=>$uid.'pass','id_remember'=>$uid.'remember','id_submit'=>$uid.'submit'));
}elseif('search'===$key){ ?>
    <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>"><input aria-label="<?php echo esc_attr($t); ?>" type="search" name="s" placeholder="<?php echo esc_attr($s['ml_placeholder']??''); ?>" value="<?php echo esc_attr(get_search_query(false)); ?>"><button><?php $text(__('Search','marsa-core')); ?></button></form>
<?php }elseif('archive'===$key){
    echo '<ul>';wp_get_archives(array('type'=>'monthly','limit'=>$count,'show_post_count'=>true));echo '</ul>';
}elseif('tags'===$key){
    wp_tag_cloud(array('number'=>$count,'smallest'=>13,'largest'=>25,'unit'=>'px'));
}elseif('details'===$key){
    echo '<div class="ml-flex"><time datetime="'.esc_attr(get_the_date('c')).'">'.esc_html(get_the_date()).'</time><span>'.esc_html(get_the_author()).'</span><span>'.absint(get_comments_number()).' ';$text(__('Comments','marsa-core'));echo '</span></div>';
}elseif('author'===$key){
    $author=(int)get_post_field('post_author',get_the_ID());
    echo '<div class="ml-flex">'.get_avatar($author,76).'<a href="'.esc_url(get_author_posts_url($author)).'">'.esc_html(get_the_author_meta('display_name',$author)).'</a></div><p>'.esc_html(get_the_author_meta('description',$author)).'</p>';
}elseif('terms'===$key){
    echo '<div class="ml-grid">';
    foreach(get_categories(array('number'=>$count,'orderby'=>'count','order'=>'DESC')) as $term)echo '<a href="'.esc_url(get_category_link($term->term_id)).'">'.esc_html($term->name).' <b>'.absint($term->count).'</b></a>';
    echo '</div>';
}else{
    $args=array('post_type'=>'post','posts_per_page'=>$count,'post_status'=>'publish','ignore_sticky_posts'=>true,'has_password'=>false,'no_found_rows'=>true);
    if(!empty($s['ml_category']))$args['cat']=absint($s['ml_category']);
    if('loop'===$key){
        $type=get_post_type_object(sanitize_key($s['ml_source']??'post'));
        if($type && $type->public && is_post_type_viewable($type) && !in_array($type->name,array('product','attachment'),true))$args['post_type']=$type->name;
        $args['orderby']=in_array($s['ml_order']??'',array('date','modified','title','comment_count'),true)?$s['ml_order']:'date';
        if('title'===$args['orderby'])$args['order']='ASC';
    }
    if('related'===$key){
        $args['posts_per_page'] = $count + 1;
        $cats=wp_get_post_categories(get_the_ID());
        if(!empty($cats)&&!is_wp_error($cats))$args['category__in']=$cats;
    }
    if('feed'===$key){
        $args['posts_per_page']=max($count,48);
    }
    $posts=get_posts($args);
    if ( 'related' === $key ) {
        $posts = array_slice( wp_list_filter( $posts, [ 'ID' => get_the_ID() ], 'NOT' ), 0, $count );
    }
    $tags=array();
    $list=array();
    foreach($posts as $p){
        $codes=array();
        if('feed'===$key)foreach(get_the_category($p->ID) as $c){$codes[]=$c->term_id;$tags[$c->term_id]=$c->name;}
        $list[$p->ID]=implode(' ',$codes);
    }
    if(!$posts){$text(__('No matching posts.','marsa-core'));return;}
    if('feed'===$key){echo '<div class="ml-flex" hidden><button type="button" data-cat="0">';$text(__('All','marsa-core'));echo '</button>';foreach($tags as $term_id=>$name)echo '<button type="button" data-cat="'.absint($term_id).'">'.esc_html($name).'</button>';echo '</div>';}
    echo '<div class="'.('rail'===$key?'ml-track':'ml-grid').'" data-count="'.absint($count).'">';
    foreach($posts as $p){
        echo '<a class="ml-tile" href="'.esc_url(get_permalink($p)).'" data-terms="'.esc_attr($list[$p->ID]).'">'.get_the_post_thumbnail($p,'medium_large',array('class'=>'ml-photo')).'<div><small>'.esc_html(get_the_date('',$p)).'</small><strong>'.esc_html(get_the_title($p)).'</strong>';
        if('magazine'===$key||'loop'===$key)echo '<p>'.esc_html(wp_trim_words(wp_strip_all_tags(strip_shortcodes($p->post_excerpt?:$p->post_content)),20)).'</p>';
        echo '</div></a>';
    }
    echo '</div>';
    if('rail'===$key)$nav();
    if('feed'===$key){echo '<button type="button" data-more hidden>';$text(__('Load more','marsa-core'));echo '</button>';}
}
})();

<?php
/** Editor-only Marsa sections and style shelf. Content changes go through Elementor's history. */
namespace Marsa\Shelf;
defined('ABSPATH')||exit;
add_action('elementor/editor/after_enqueue_scripts',static function(){
    if(!current_user_can('edit_posts')||\Marsa\Agency\client())return;
    $id=absint(marsa_core_view_arg( 'post' ));
    if(!$id||!current_user_can('edit_post',$id))return;
    $templates=[];
    if(marsa_core_in_panel('marsa-nested')){
        $docs=get_posts(['post_type'=>'elementor_library','post_status'=>'publish','has_password'=>false,'numberposts'=>151]);
        foreach($docs as $doc){
            if ( $doc->ID === $id ) continue;
            if ( count( $templates ) >= 150 ) break;
            if(current_user_can('edit_post',$doc->ID)&&get_post_meta($doc->ID,'_elementor_data',true))$templates[]=['id'=>$doc->ID,'title'=>wp_strip_all_tags(get_the_title($doc))];
        }
    }
    wp_enqueue_style('marsa-shelf',MARSA_CORE_URL.'assets/shelf.css',[],'1.0.0-shelf2');
    wp_enqueue_script('marsa-shelf',MARSA_CORE_URL.'assets/shelf.js',['elementor-editor'],'1.0.0-shelf2',true);
    $settings=['ar'=>substr(get_user_locale(),0,2)==='ar','templates'=>$templates,'site'=>get_current_blog_id(),'user'=>get_current_user_id(),'hidden'=>array_values((array)get_option('marsa_panel_hidden',[])),'shop'=>class_exists('WooCommerce')];
    wp_localize_script('marsa-shelf','marsaShelf',$settings);
});

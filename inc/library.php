<?php
/** The registry is shared by the dashboard, editor and frontend. */
defined( 'ABSPATH' ) || exit;
function marsa_core_library() {
    $items = array(
        'rich' => array( __('Rich text with highlights','marsa-core'), 'content', 'eicon-text-editor', 'copy' ),
        'reveal' => array( __('Text reveal','marsa-core'), 'content', 'eicon-animation-text', 'copy' ),
        'icons' => array( __('Icon features','marsa-core'), 'content', 'eicon-icon-box', 'name,icon,body,link' ),
        'banner' => array( __('Image banner','marsa-core'), 'content', 'eicon-image-box', 'image copy link' ),
        'actions' => array( __('Button group','marsa-core'), 'content', 'eicon-button', 'name,link,icon' ),
        'checklist' => array( __('Checklist','marsa-core'), 'content', 'eicon-check-circle', 'name,body' ),
        'contact' => array( __('Contact information','marsa-core'), 'content', 'eicon-call-to-action', 'phone email address' ),
        'social' => array( __('Social profiles','marsa-core'), 'content', 'eicon-social-icons', 'name,icon,link' ),
        'crumbs' => array( __('Breadcrumbs','marsa-core'), 'content', 'eicon-breadcrumbs', 'home' ),
        'divider' => array( __('Shape divider','marsa-core'), 'content', 'eicon-divider-shape', 'shape' ),
        'alert' => array( __('Dismissible notice','marsa-core'), 'content', 'eicon-alert', 'copy link' ),
        'trust' => array( __('Trust badges','marsa-core'), 'content', 'eicon-verified', 'name,photo,link' ),
        'ring' => array( __('Circular progress','marsa-core'), 'content', 'eicon-skill-bar', 'amount' ),
        'counter' => array( __('Animated counter','marsa-core'), 'content', 'eicon-counter', 'number suffix' ),
        'coupon' => array( __('Copy coupon','marsa-core'), 'content', 'eicon-barcode', 'code link' ),
        'switch' => array( __('Content switcher','marsa-core'), 'content', 'eicon-switch', 'first copy second alternate' ),
        'map' => array( __('Project roadmap','marsa-core'), 'content', 'eicon-time-line', 'name,body,stage' ),
        'hero' => array( __('Hero slider','marsa-core'), 'media', 'eicon-slides', 'name,body,photo,link' ),
        'gallery' => array( __('Lightbox gallery','marsa-core'), 'media', 'eicon-gallery-grid', 'name,photo' ),
        'movies' => array( __('Video playlist','marsa-core'), 'media', 'eicon-video-camera', 'name,movie' ),
        'masonry' => array( __('Masonry photos','marsa-core'), 'media', 'eicon-gallery-masonry', 'name,photo,link' ),
        'fold' => array( __('Image accordion','marsa-core'), 'media', 'eicon-accordion', 'name,photo,body' ),
        'device' => array( __('Device mockup','marsa-core'), 'media', 'eicon-device-desktop', 'device image' ),
        'story' => array( __('Horizontal stories','marsa-core'), 'media', 'eicon-slider-push', 'name,photo,body,link' ),
        'bento' => array( __('Bento grid','marsa-core'), 'media', 'eicon-inner-section', 'name,body,photo,link' ),
        'zoom' => array( __('Image magnifier','marsa-core'), 'media', 'eicon-zoom-in', 'image' ),
        'mega' => array( __('Mega menu','marsa-core'), 'navigation', 'eicon-nav-menu', 'menu' ),
        'anchors' => array( __('Section navigation','marsa-core'), 'navigation', 'eicon-anchor', 'name,anchor' ),
        'sticky' => array( __('Sticky action bar','marsa-core'), 'navigation', 'eicon-call-to-action', 'link' ),
        'float' => array( __('Floating contact','marsa-core'), 'navigation', 'eicon-chat', 'phone' ),
        'top' => array( __('Back to top','marsa-core'), 'navigation', 'eicon-arrow-up', 'none' ),
        'reading' => array( __('Reading progress','marsa-core'), 'navigation', 'eicon-progress-tracker', 'none' ),
        'pager' => array( __('Previous and next post','marsa-core'), 'navigation', 'eicon-post-navigation', 'none' ),
        'feed' => array( __('Filterable posts with load more','marsa-core'), 'dynamic', 'eicon-posts-grid', 'count category' ),
        'rail' => array( __('Post carousel','marsa-core'), 'dynamic', 'eicon-posts-carousel', 'count category' ),
        'magazine' => array( __('Magazine grid','marsa-core'), 'dynamic', 'eicon-post-list', 'count category' ),
        'related' => array( __('Related posts','marsa-core'), 'dynamic', 'eicon-post-list', 'count' ),
        'author' => array( __('Author profile','marsa-core'), 'dynamic', 'eicon-person', 'none' ),
        'terms' => array( __('Category directory','marsa-core'), 'dynamic', 'eicon-folder', 'count' ),
        'loop' => array( __('Custom query grid','marsa-core'), 'dynamic', 'eicon-loop-builder', 'source order count' ),
        'search' => array( __('Site search','marsa-core'), 'dynamic', 'eicon-search', 'placeholder' ),
        'login' => array( __('Account login','marsa-core'), 'dynamic', 'eicon-lock-user', 'none' ),
        'archive' => array( __('Monthly archives','marsa-core'), 'dynamic', 'eicon-calendar', 'count' ),
        'tags' => array( __('Tag cloud','marsa-core'), 'dynamic', 'eicon-tags', 'count' ),
        'details' => array( __('Post metadata','marsa-core'), 'dynamic', 'eicon-post-info', 'none' ),
        'share' => array( __('Share this page','marsa-core'), 'dynamic', 'eicon-share', 'none' ),
        'downloads' => array( __('Download library','marsa-core'), 'dynamic', 'eicon-download-button', 'name,body,link' ),
        'comments' => array( __('Latest comments','marsa-core'), 'dynamic', 'eicon-comments', 'count' ),
        'audio' => array( __('Audio player','marsa-core'), 'dynamic', 'eicon-headphones', 'audio' ),
        'shopsearch' => array( __('Product search','marsa-core'), 'commerce', 'eicon-site-search', 'placeholder' ),
        'filters' => array( __('Catalog filters','marsa-core'), 'commerce', 'eicon-filter', 'none' ),
        'price' => array( __('Product price','marsa-core'), 'commerce', 'eicon-price-table', 'product' ),
        'productname' => array( __('Product title','marsa-core'), 'commerce', 'eicon-product-title', 'product' ),
        'inventory' => array( __('Stock availability','marsa-core'), 'commerce', 'eicon-product-stock', 'product' ),
        'pictures' => array( __('Product thumbnails','marsa-core'), 'commerce', 'eicon-product-images', 'product' ),
        'description' => array( __('Product description','marsa-core'), 'commerce', 'eicon-product-description', 'product' ),
        'buy' => array( __('Add to cart','marsa-core'), 'commerce', 'eicon-product-add-to-cart', 'product' ),
        'badges' => array( __('Sale and featured badges','marsa-core'), 'commerce', 'eicon-product-meta', 'product' ),
        'rating' => array( __('Product rating','marsa-core'), 'commerce', 'eicon-product-rating', 'product' ),
        'similar' => array( __('Related products','marsa-core'), 'commerce', 'eicon-products', 'product count' ),
        'recent' => array( __('Recently viewed products','marsa-core'), 'commerce', 'eicon-products', 'count' ),
        'cart' => array( __('Mini cart','marsa-core'), 'commerce', 'eicon-cart', 'none' ),
        'specs' => array( __('Product attributes','marsa-core'), 'commerce', 'eicon-product-info', 'product' ),
    );
    return class_exists( 'WooCommerce' ) ? $items : array_filter( $items, static function ( $spec ) { return 'commerce' !== $spec[1]; } );
}
add_action( 'init', static function () {
    wp_register_style( 'marsa-library', MARSA_CORE_URL . 'assets/library.css', array(), '1.0.0-lib-art' );
    wp_register_script( 'marsa-library', MARSA_CORE_URL . 'assets/library.js', array(), '1.0.0-lib-art', true );
} );
add_action( 'elementor/widgets/register', static function ( $manager ) {
    if (!marsa_core_module('library')) { return; }
    require_once __DIR__ . '/library-widget.php';
    foreach ( marsa_core_library() as $key=>$spec ) {
        $manager->register( new Marsa_Library_Widget( array(), null, $key ) );
    }
} );

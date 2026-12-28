<?php
/** Native WooCommerce products and categories in Elementor Free. */
namespace Marsa\Shop;

use Elementor\Controls_Manager as Controls;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

require_once __DIR__.'/catalog-purchase.php';
class Catalog_Widget extends Widget_Base {
    use Catalog_Purchase;
    public function show_in_panel() { return ! function_exists( 'marsa_core_in_panel' ) || marsa_core_in_panel( $this->get_name() ); }
    public function get_name() { return 'marsa-products'; }
    public function get_title() { if (marsa_core_branded()) return marsa_core_widget_brand().' · '.\Marsa\Desk\tr(__('Products','marsa-core'),'المنتجات'); return __( 'Marsa products', 'marsa-core' ); }
    public function get_icon() { return 'eicon-products'; }
    public function get_categories() { return array( 'marsa-elements' ); }
    public function get_style_depends() { return array( 'marsa-catalog' ); }
    public function get_script_depends() { return array( 'marsa-catalog' ); }

    private function card_presets() {
        return array( 'inherit' => __( 'Use store settings', 'marsa-core' ) ) + array(
		'classic' => __( 'Classic card', 'marsa-core' ),
		'frame' => __( 'Fine border', 'marsa-core' ),
		'arch' => __( 'Gallery arch', 'marsa-core' ),
		'paper' => __( 'Raised paper', 'marsa-core' ),
		'tint' => __( 'Tinted panel', 'marsa-core' ),
		'ink' => __( 'Dark caption', 'marsa-core' ),
		'portrait' => __( 'Fashion portrait', 'marsa-core' ),
		'print' => __( 'Editorial rule', 'marsa-core' ),
		'circle' => __( 'Circular image', 'marsa-core' ),
		'offset' => __( 'Offset shadow', 'marsa-core' ),
		'ticket' => __( 'Ticket divider', 'marsa-core' ),
		'stripe' => __( 'Accent stripe', 'marsa-core' ),
        'gallery' => __( 'Inset gallery', 'marsa-core' ),
        'capsule' => __( 'Capsule', 'marsa-core' ),
        'journal' => __( 'Journal', 'marsa-core' ),
        'cut' => __( 'Cut corners', 'marsa-core' ),
        'halo' => __( 'Halo', 'marsa-core' ),
        'receipt' => __( 'Receipt', 'marsa-core' ),
        'atelier' => __( 'Atelier', 'marsa-core' ),
        'plinth' => __( 'Plinth', 'marsa-core' ),
	);
    }

    private function cart_presets() {
        return array( 'inherit' => __( 'Use store settings', 'marsa-core' ) ) + array(
		'solid' => __( 'Filled button', 'marsa-core' ),
		'outline' => __( 'Outline button', 'marsa-core' ),
		'arrow' => __( 'Text and arrow', 'marsa-core' ),
		'icon' => __( 'Shopping bag icon', 'marsa-core' ),
		'wide' => __( 'Full width bar', 'marsa-core' ),
		'bag' => __( 'Bag and text', 'marsa-core' ),
		'soft' => __( 'Tinted capsule', 'marsa-core' ),
		'plus' => __( 'Square plus', 'marsa-core' ),
        'split' => __( 'Split icon bar', 'marsa-core' ),
        'ticket' => __( 'Ticket', 'marsa-core' ),
        'float' => __( 'Raised circle', 'marsa-core' ),
        'editorial' => __( 'Editorial underline', 'marsa-core' ),
	);
    }

    private function design_controls() {
        $products = 'marsa-products' === $this->get_name();
        $item = '{{WRAPPER}} .marsa-product-feed .woocommerce ul.products li.product';
        $button = $item . ' > a.button';
        $title = $item . ' :is(.woocommerce-loop-product__title,.woocommerce-loop-category__title)';
        $this->start_controls_section( 'marsa_card_style', array(
            'label' => __( 'Card design', 'marsa-core' ), 'tab' => Controls::TAB_STYLE,
        ) );
        $this->add_control( 'card_preset', array(
            'label' => __( 'Card style', 'marsa-core' ), 'type' => Controls::SELECT,
            'options' => $this->card_presets(), 'default' => 'inherit', 'render_type' => 'template',
        ) );
        if ( $products ) {
            $parts = [
                'photo'=>[__('Image','marsa-core'),'img'],
                'name'=>[__('Product name','marsa-core'),'.woocommerce-loop-product__title'],
                'rating'=>[__('Rating','marsa-core'),'.star-rating'],
                'price'=>[__('Price','marsa-core'),'.price'],
            ];
            $track=$item.' > a.woocommerce-LoopProduct-link';
            $this->add_control('compose_card',['label'=>__('Arrange card parts','marsa-core'),'type'=>Controls::SWITCHER,'selectors'=>[$track=>'display:flex;flex-direction:column;align-items:inherit;']]);
            foreach ($parts as $id=>$part) {
                $selector=$track.' > '.$part[1];
                $this->add_responsive_control('place_'.$id,['label'=>$part[0].' · '.__('Order','marsa-core'),'type'=>Controls::NUMBER,'min'=>0,'max'=>10,'condition'=>['compose_card'=>'yes'],'selectors'=>[$selector=>'order:{{VALUE}};']]);
                if($id!=='name')$this->add_responsive_control('hide_'.$id,['label'=>__('Hide','marsa-core').' · '.$part[0],'type'=>Controls::SWITCHER,'condition'=>['compose_card'=>'yes'],'selectors'=>[$selector=>'display:none!important;']]);
            }
            $this->add_responsive_control('hide_sale',['label'=>__('Hide sale label','marsa-core'),'type'=>Controls::SWITCHER,'selectors'=>[$item.' .onsale'=>'display:none!important;']]);
            $this->add_responsive_control('hide_cart',['label'=>__('Hide purchase button','marsa-core'),'type'=>Controls::SWITCHER,'selectors'=>[$button=>'display:none!important;', $item.' > .mf-qty'=>'display:none!important;', $item.' > .mf-confirm'=>'display:none!important;']]);
            $this->add_responsive_control('action_position',['label'=>__('Button position','marsa-core'),'type'=>Controls::SELECT,'options'=>['0'=>__('After details','marsa-core'),'-1'=>__('Above details','marsa-core')],'selectors'=>[$button=>'order:{{VALUE}};', $item.' > .mf-qty'=>'order:{{VALUE}};', $item.' > .mf-confirm'=>'order:{{VALUE}};']]);
        }
        $this->add_control( 'card_hover', array(
            'label' => __( 'Hover effect', 'marsa-core' ), 'type' => Controls::SELECT, 'default' => 'none',
            'options' => array( 'none' => __( 'None', 'marsa-core' ), 'lift' => __( 'Lift', 'marsa-core' ),
                'shadow' => __( 'Shadow', 'marsa-core' ), 'zoom' => __( 'Enlarge image', 'marsa-core' ) ),
        ) );
        $this->add_responsive_control( 'text_align', array(
            'label' => __( 'Text alignment', 'marsa-core' ), 'type' => Controls::SELECT,
            'options' => array( 'start' => __( 'Start', 'marsa-core' ), 'center' => __( 'Center', 'marsa-core' ), 'end' => __( 'End', 'marsa-core' ) ),
            'selectors' => array( $item => 'text-align:{{VALUE}};align-items:{{VALUE}};' ),
        ) );
        $this->color_setting( 'surface', __( 'Card background', 'marsa-core' ), $item, 'background-color' );
        $this->color_setting( 'name_color', __( 'Title color', 'marsa-core' ), $title, 'color' );
        $this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array( 'name' => 'name_font', 'label' => __( 'Title typography', 'marsa-core' ), 'selector' => $title ) );
        if ( $products ) {
            $this->color_setting( 'amount_color', __( 'Price color', 'marsa-core' ), $item . ' .price', 'color' );
            $this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array( 'name' => 'amount_font', 'label' => __( 'Price typography', 'marsa-core' ), 'selector' => $item . ' .price' ) );
        }
        $this->box_settings( 'tile', $item );
        $this->end_controls_section();
        if ( $products ) {
            $this->start_controls_section( 'marsa_action_style', array( 'label' => __( 'Add to cart button', 'marsa-core' ), 'tab' => Controls::TAB_STYLE ) );
            $this->add_control( 'action_preset', array(
                'label' => __( 'Button style', 'marsa-core' ), 'type' => Controls::SELECT,
                'options' => $this->cart_presets(), 'default' => 'inherit', 'render_type' => 'template',
            ) );
            $this->purchase_controls( $item, $button );
            $this->add_control( 'action_icon', array(
                'label' => __( 'Purchase icon', 'marsa-core' ), 'type' => Controls::SELECT, 'default' => 'auto',
                'options' => array( 'auto' => __( 'Automatic', 'marsa-core' ), 'bag' => __( 'Shopping bag', 'marsa-core' ), 'cart' => __( 'Cart', 'marsa-core' ), 'plus' => __( 'Plus', 'marsa-core' ) ),
            ) );
            $this->add_responsive_control( 'icon_size', array(
                'type' => Controls::SLIDER, 'label' => __( 'Icon size', 'marsa-core' ),
                'range' => array( 'px' => array( 'min' => 12, 'max' => 32 ) ), 'selectors' => array( $button => '--ms-icon-size:{{SIZE}}px;' ),
            ) );
            $this->color_setting( 'action_ink', __( 'Text and icon', 'marsa-core' ), $button, 'color' );
            $this->color_setting( 'action_bg', __( 'Button background', 'marsa-core' ), $button, 'background-color' );
            $this->color_setting( 'action_hover_ink', __( 'Hover text and icon', 'marsa-core' ), $button . ':is(:hover,:focus-visible)', 'color' );
            $this->color_setting( 'action_hover_bg', __( 'Hover background', 'marsa-core' ), $button . ':is(:hover,:focus-visible)', 'background-color' );
            $this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array( 'name' => 'button_font', 'selector' => $button ) );
            $this->box_settings( 'action', $button );
            $this->end_controls_section();
            $this->detail_controls( $item );
        }
        $this->start_controls_section( 'marsa_carousel', array( 'label' => __( 'Carousel controls', 'marsa-core' ), 'tab' => Controls::TAB_STYLE, 'condition' => array( 'layout' => 'rail' ) ) );
        $this->add_control( 'step_mode', array(
            'type' => Controls::SELECT, 'label' => __( 'Move by', 'marsa-core' ), 'default' => 'item',
            'options' => array( 'item' => __( 'One item', 'marsa-core' ), 'page' => __( 'Visible items', 'marsa-core' ) ),
        ) );
        $this->add_control( 'loop_edges', array( 'type' => Controls::SWITCHER, 'label' => __( 'Wrap at the ends', 'marsa-core' ) ) );
        $this->add_control( 'auto_play', array( 'type' => Controls::SWITCHER, 'label' => __( 'Autoplay', 'marsa-core' ) ) );
        $this->add_control( 'delay', array( 'type' => Controls::NUMBER, 'label' => __( 'Seconds between slides', 'marsa-core' ), 'min' => 3, 'max' => 30, 'default' => 5, 'condition' => array( 'auto_play' => 'yes' ) ) );
        $this->color_setting( 'arrows_color', __( 'Navigation color', 'marsa-core' ), '{{WRAPPER}} .marsa-feed-nav button', 'color' );
        $this->end_controls_section();
    }

    private function color_setting( $id, $label, $selector, $property ) {
        $this->add_control( $id, array( 'type' => Controls::COLOR, 'label' => $label, 'selectors' => array( $selector => $property . ':{{VALUE}};' ) ) );
    }

    private function box_settings( $prefix, $selector ) {
        $this->add_responsive_control( $prefix . '_inset', array(
            'type' => Controls::DIMENSIONS, 'label' => __( 'Padding', 'marsa-core' ),
            'selectors' => array( $selector => 'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
        ) );
        $this->add_responsive_control( $prefix . '_round', array(
            'type' => Controls::SLIDER, 'label' => __( 'Corner radius', 'marsa-core' ),
            'selectors' => array( $selector => 'border-radius:{{SIZE}}px;' ),
        ) );
        $this->add_group_control( \Elementor\Group_Control_Border::get_type(), array( 'name' => $prefix . '_border', 'selector' => $selector ) );
        $this->add_group_control( \Elementor\Group_Control_Box_Shadow::get_type(), array( 'name' => $prefix . '_shadow', 'selector' => $selector ) );
    }

    protected function register_controls() {
        $this->start_controls_section( 'marsa_feed', array( 'label' => $this->get_title() ) );
        $this->add_control( 'heading', array( 'label' => __( 'Section heading', 'marsa-core' ), 'type' => Controls::TEXT ) );
        $this->add_control( 'layout', array(
            'label' => __( 'Layout', 'marsa-core' ), 'type' => Controls::SELECT, 'default' => 'grid',
            'options' => array( 'grid' => __( 'Grid', 'marsa-core' ), 'rail' => __( 'Carousel', 'marsa-core' ) ),
        ) );
        $terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'fields' => 'id=>name' ) );
        $this->add_control( 'categories', array(
            'label' => __( 'Product categories', 'marsa-core' ), 'type' => Controls::SELECT2, 'multiple' => true,
            'options' => is_wp_error( $terms ) ? array() : $terms, 'label_block' => true, 'default' => array(),
        ) );
        if ( 'marsa-products' === $this->get_name() ) {
            $this->add_control( 'feed', array(
                'label' => __( 'Product selection', 'marsa-core' ), 'type' => Controls::SELECT, 'default' => 'latest',
                'options' => array(
                    'picks' => \Marsa\Desk\tr( __( 'Select products by name', 'marsa-core' ), 'اختيار المنتجات بالاسم' ),
                    'numbers' => \Marsa\Desk\tr( __( 'Product IDs', 'marsa-core' ), 'تحديد بالأرقام' ),
                    'latest' => __( 'Latest products', 'marsa-core' ), 'sale' => __( 'On sale', 'marsa-core' ),
                    'featured' => __( 'Featured products', 'marsa-core' ), 'best' => __( 'Best sellers', 'marsa-core' ),
                ),
            ) );
        }
        if ( 'marsa-products' === $this->get_name() ) {
            static $choices;
            if ( ! isset( $choices ) && ( is_admin() || \Elementor\Plugin::$instance->editor->is_edit_mode() ) ) {
                $choices = array();
                $available = get_posts( array( 'post_type'=>'product', 'post_status'=>'publish', 'numberposts'=>500, 'update_post_meta_cache'=>false, 'update_post_term_cache'=>false, 'suppress_filters'=>false ) );
                foreach ( $available as $product ) {
                    $choices[$product->ID] = wp_strip_all_tags( $product->post_title ) . ' · #' . $product->ID;
                }
            }
            $this->add_control( 'picked', array(
                'type'=>Controls::SELECT2, 'label_block'=>true, 'multiple'=>true, 'default'=>array(), 'options'=>$choices ?? array(),
                'label'=>\Marsa\Desk\tr( __( 'Selected products', 'marsa-core' ), 'المنتجات المختارة' ),
                'description'=>\Marsa\Desk\tr( __( 'Search the 500 latest products. Choose Product IDs for older items.', 'marsa-core' ), 'ابحث ضمن آخر ٥٠٠ منتج. للمنتجات الأقدم اختَر تحديد بالأرقام.' ),
                'condition'=>array('feed'=>'picks'),
            ) );
            $this->add_control( 'pick_ids', array( 'label'=>__( 'Product IDs, in display order', 'marsa-core' ), 'type'=>Controls::TEXTAREA, 'condition'=>array('feed'=>'numbers'), 'description'=>__( 'Separate with commas. Only visible catalog products appear.', 'marsa-core' ) ) );
        }
        if('marsa-products'===$this->get_name()){
            $this->add_control('batch',['type'=>Controls::SELECT,'label'=>\Marsa\Desk\tr(__('Products per reveal','marsa-core'),'المنتجات في كل دفعة'),'condition'=>['layout'=>'grid'],'default'=>'-1','options'=>[-1=>\Marsa\Desk\tr(__('Auto on starter pages','marsa-core'),'تلقائي في الديموهات'),0=>\Marsa\Desk\tr(__('Show all','marsa-core'),'عرض الكل'),4=>'4',6=>'6',8=>'8',9=>'9',12=>'12',16=>'16',20=>'20',24=>'24']]);
            $this->add_control('batch_label',['type'=>Controls::TEXT,'label'=>\Marsa\Desk\tr(__('More button','marsa-core'),'نص زر المزيد'),'condition'=>['layout'=>'grid','batch!'=>'0']]);
        }
        $this->add_control( 'limit', array( 'label' => __( 'Maximum items', 'marsa-core' ), 'type' => Controls::NUMBER, 'min' => 1, 'max' => 60, 'default' => 8 ) );
        $this->add_responsive_control( 'columns', array(
            'label' => __( 'Columns', 'marsa-core' ), 'type' => Controls::NUMBER, 'min' => 1, 'max' => 6,
            'default' => 4, 'tablet_default' => 3, 'mobile_default' => 2,
            'selectors' => array( '{{WRAPPER}} .marsa-product-feed' => '--marsa-columns: {{VALUE}};' ),
        ) );
        $this->end_controls_section();
        $this->start_controls_section( 'feed_style', array( 'label' => __( 'Style', 'marsa-core' ), 'tab' => Controls::TAB_STYLE ) );
        $this->add_control( 'heading_color', array(
            'label' => __( 'Heading color', 'marsa-core' ), 'type' => Controls::COLOR,
            'selectors' => array( '{{WRAPPER}} .marsa-feed-header h2' => 'color:{{VALUE}};' ),
        ) );
        $this->add_responsive_control( 'space', array(
            'label' => __( 'Spacing', 'marsa-core' ), 'type' => Controls::SLIDER,
            'range' => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
            'selectors' => array( '{{WRAPPER}} .marsa-product-feed' => '--marsa-gap:{{SIZE}}px;' ),
        ) );
        $this->add_responsive_control( 'radius', array(
            'label' => __( 'Image radius', 'marsa-core' ), 'type' => Controls::SLIDER,
            'range' => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
            'selectors' => array( '{{WRAPPER}} .marsa-product-feed .woocommerce ul.products li.product>a:first-child>img' => 'border-radius:{{SIZE}}px;' ),
        ) );
        $this->end_controls_section();
        $this->design_controls();
    }

    protected function products_html( $settings, $categories, $limit ) {
        $args = array( 'limit' => $limit, 'orderby' => 'date', 'category' => implode( ',', $categories ) );
        switch ( $settings['feed'] ?? 'latest' ) {
            case 'picks':
            case 'numbers':
                $ids = wp_parse_id_list( 'picks' === $settings['feed'] ? (array)($settings['picked']??array()) : str_replace( '،', ',', $settings['pick_ids'] ?? '' ) );
                $ids = array_filter( array_slice( $ids, 0, 60 ) );
                if ( ! $ids ) { return ''; }
                $args['ids'] = implode( ',', $ids );
                $args['orderby'] = 'post__in';
                break;
            case 'sale': $args['on_sale'] = 'true'; break;
            case 'featured': $args['visibility'] = 'featured'; break;
            case 'best': $args['best_selling'] = 'true'; break;
        }
        return $this->scoped_products( $args, $settings );
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $categories = array_filter( array_map( 'absint', (array) ( $settings['categories'] ?? array() ) ) );
        $limit = max( 1, min( 60, (int) ( $settings['limit'] ?? 8 ) ) );
        $list = $this->products_html( $settings, $categories, $limit );
        if ( ! trim( $list ) ) {
            if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
                echo esc_html__( 'No items match the selected filters.', 'marsa-core' );
            }
            return;
        }
        $card = $settings['card_preset'] ?? 'inherit';
        $action = $settings['action_preset'] ?? 'inherit';
        if ( 'inherit' === $card ) {
            $card = get_theme_mod( 'marsa_card_style', 'classic' );
        }
        if ( 'inherit' === $action ) {
            $action = get_theme_mod( 'marsa_buy', get_theme_mod( 'marsa_cart', 'solid' ) );
        }
        $card = is_string( $card ) && isset( $this->card_presets()[ $card ] ) ? $card : 'classic';
        $action = is_string( $action ) && isset( $this->cart_presets()[ $action ] ) ? $action : 'solid';
        list($tablet_buy,$mobile_buy)=$this->buy_overrides($settings,$action);
        $icon = in_array( $settings['action_icon'] ?? '', array( 'bag', 'cart', 'plus' ), true ) ? $settings['action_icon'] : 'auto';
        $hover = in_array( $settings['card_hover'] ?? '', array( 'lift', 'shadow', 'zoom' ), true ) ? $settings['card_hover'] : 'none';
        $auto = 'yes' === ( $settings['auto_play'] ?? '' ) && ! \Elementor\Plugin::$instance->editor->is_edit_mode();
        $rail = 'rail' === ( $settings['layout'] ?? '' );
        ?>
        <section data-batch="<?php echo (int)($settings['batch']??-1); ?>" data-more="<?php echo esc_attr($settings['batch_label']??''); ?>" data-card="<?php echo esc_attr( $card ); ?>" data-buy="<?php echo esc_attr( $action ); ?>"
            data-buy-desktop="<?php echo esc_attr($action); ?>" data-buy-tablet="<?php echo esc_attr($tablet_buy); ?>" data-buy-mobile="<?php echo esc_attr($mobile_buy); ?>"
            data-icon="<?php echo esc_attr( $icon ); ?>" data-effect="<?php echo esc_attr( $hover ); ?>"
            data-skip="<?php echo 'page' === ( $settings['step_mode'] ?? '' ) ? 'page' : 'item'; ?>"
            data-loop="<?php echo 'yes' === ( $settings['loop_edges'] ?? '' ) ? '1' : '0'; ?>"
            data-delay="<?php echo $auto ? absint( max( 3, min( 30, (int) ( $settings['delay'] ?? 5 ) ) ) ) : 0; ?>"
            class="marsa-product-feed <?php echo $rail ? 'marsa-feed-rail' : 'marsa-feed-grid'; ?>">
            <div class="marsa-feed-header">
                <?php if ( ! empty( $settings['heading'] ) ) : ?><h2><?php echo esc_html( $settings['heading'] ); ?></h2><?php endif; ?>
                <?php if ( $rail ) : ?>
                    <div class="marsa-feed-nav" hidden>
                        <?php if ( $auto ) : ?>
                        <button type="button" data-cycle data-play="<?php esc_attr_e( 'Play slides', 'marsa-core' ); ?>" data-pause="<?php esc_attr_e( 'Pause slides', 'marsa-core' ); ?>" hidden></button>
                        <?php endif; ?>
                        <button type="button" aria-label="<?php esc_attr_e( 'Previous items', 'marsa-core' ); ?>" data-step="-1">‹</button>
                        <button type="button" aria-label="<?php esc_attr_e( 'Next items', 'marsa-core' ); ?>" data-step="1">›</button>
                    </div>
                <?php endif; ?>
            </div>
            <?php echo $list; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce template output. ?>
        </section>
        <?php
    }
}

class Category_Widget extends Catalog_Widget {
    public function get_name() { return 'marsa-product-categories'; }
    public function get_title() { if (marsa_core_branded()) return marsa_core_widget_brand().' · '.\Marsa\Desk\tr(__('Product categories','marsa-core'),'تصنيفات المنتجات'); return __( 'Marsa product categories', 'marsa-core' ); }
    public function get_icon() { return 'eicon-product-categories'; }
    protected function products_html( $settings, $categories, $limit ) {
        return \WC_Shortcodes::product_categories( array( 'ids' => implode( ',', $categories ), 'limit' => $limit, 'hide_empty' => 1 ) );
    }
}

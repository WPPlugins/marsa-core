<?php
/** Dynamic bundle contents, registered only with WooCommerce and Elementor. */
namespace Marsa\Kits;

use Elementor\Controls_Manager as C;
use Elementor\Group_Control_Typography as Type;

defined( 'ABSPATH' ) || exit;

class Kit_Widget extends \Elementor\Widget_Base {
    public function get_name() { return 'marsa-bundle'; }
    public function get_title() { return marsa_core_widget_brand().' · '.__( 'Bundle contents', 'marsa-core' ); }
    public function get_icon() { return 'eicon-product-related'; }
    public function get_categories() { return [ 'marsa-elements' ]; }
    public function get_style_depends() { return [ 'marsa-kit' ]; }
    public function show_in_panel() { return marsa_core_in_panel( $this->get_name() ); }
    protected function is_dynamic_content(): bool { return true; }

    protected function register_controls() {
        $this->start_controls_section( 'kit_source', [ 'label'=>__( 'Bundle contents', 'marsa-core' ) ] );
        $this->add_control( 'kit_product', [
            'type'=>C::NUMBER, 'min'=>1, 'step'=>1,
            'label'=>__( 'Bundle product ID', 'marsa-core' ),
            'description'=>__( 'Leave empty for the current product. Enter a published bundle ID to feature it on any page.', 'marsa-core' ),
        ] );
        $this->add_control( 'kit_heading', [
            'type'=>C::TEXT, 'label'=>__( 'Heading', 'marsa-core' ), 'dynamic'=>[ 'active'=>true ],
            'default'=>__( 'Bundle contents', 'marsa-core' ),
        ] );
        $this->add_control( 'kit_layout', [
            'type'=>C::SELECT, 'default'=>'list', 'label'=>__( 'Layout', 'marsa-core' ),
            'options'=>[
                'list'=>__( 'Image rows', 'marsa-core' ),
                'grid'=>__( 'Product tiles', 'marsa-core' ),
                'compact'=>__( 'Compact list', 'marsa-core' ),
            ],
        ] );
        $this->add_responsive_control( 'kit_columns', [
            'type'=>C::SELECT, 'default'=>'2', 'mobile_default'=>'1',
            'label'=>__( 'Columns', 'marsa-core' ), 'condition'=>[ 'kit_layout'=>'grid' ],
            'options'=>[ '1'=>'1', '2'=>'2', '3'=>'3', '4'=>'4' ],
            'selectors'=>[ '{{WRAPPER}} .mk-grid'=>'--mk-cols:{{VALUE}};' ],
        ] );
        foreach ( [
            'kit_images'=>__( 'Component photos', 'marsa-core' ),
            'kit_links'=>__( 'Link to visible products', 'marsa-core' ),
            'kit_total'=>__( 'Total unit count', 'marsa-core' ),
        ] as $key=>$label ) {
            $this->add_control( $key, [
                'type'=>C::SWITCHER, 'label'=>$label, 'default'=>'yes', 'return_value'=>'yes',
                'condition'=>'kit_images' === $key ? [ 'kit_layout!'=>'compact' ] : [],
            ] );
        }
        $this->end_controls_section();
        $box = '{{WRAPPER}} .mk-box';
        $this->start_controls_section( 'kit_card', [ 'label'=>__( 'Card design', 'marsa-core' ), 'tab'=>C::TAB_STYLE ] );
        $this->add_group_control( \Elementor\Group_Control_Background::get_type(), [ 'name'=>'kit_bg', 'types'=>[ 'classic','gradient' ], 'selector'=>$box ] );
        $this->add_group_control( \Elementor\Group_Control_Border::get_type(), [ 'name'=>'kit_edge', 'selector'=>$box ] );
        $this->add_group_control( \Elementor\Group_Control_Box_Shadow::get_type(), [ 'name'=>'kit_shadow', 'selector'=>$box ] );
        $this->add_responsive_control( 'kit_radius', [
            'type'=>C::SLIDER, 'label'=>__( 'Radius', 'marsa-core' ),
            'selectors'=>[ $box=>'border-radius:{{SIZE}}{{UNIT}};' ],
        ] );
        $this->add_responsive_control( 'kit_padding', [
            'type'=>C::DIMENSIONS, 'label'=>__( 'Padding', 'marsa-core' ),
            'selectors'=>[ $box.' ul li'=>'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
        ] );
        $this->end_controls_section();
        foreach ( [
            'label'=>[ __( 'Heading', 'marsa-core' ), '.mk-heading strong' ],
            'count'=>[ __( 'Total unit count', 'marsa-core' ), '.mk-heading span' ],
            'title'=>[ __( 'Component', 'marsa-core' ), 'ul li :is(a,span)' ],
            'units'=>[ __( 'Units', 'marsa-core' ), 'ul li bdi' ],
        ] as $key=>$field ) {
            $target = $box.' '.$field[1];
            $this->start_controls_section( 'kit_'.$key.'_style', [ 'label'=>$field[0], 'tab'=>C::TAB_STYLE ] );
            $this->add_group_control( Type::get_type(), [ 'name'=>'kit_'.$key.'_type', 'selector'=>$target ] );
            $this->add_control( 'kit_'.$key.'_color', [ 'type'=>C::COLOR, 'label'=>__( 'Color', 'marsa-core' ), 'selectors'=>[ $target=>'color:{{VALUE}};' ] ] );
            if ( 'title' === $key ) {
                $this->add_control( 'kit_hover', [ 'type'=>C::COLOR, 'label'=>__( 'Hover', 'marsa-core' ), 'selectors'=>[ $box.' ul li a:is(:hover,:focus-visible)'=>'color:{{VALUE}};' ] ] );
            }
            if ( in_array( $key, [ 'label','units' ], true ) ) {
                $bg = 'label' === $key ? $box.' .mk-heading' : $target;
                $this->add_control( 'kit_'.$key.'_bg', [ 'type'=>C::COLOR, 'label'=>__( 'Background', 'marsa-core' ), 'selectors'=>[ $bg=>'background-color:{{VALUE}};' ] ] );
            }
            $this->end_controls_section();
        }
    }

    protected function render() {
        $s = $this->get_settings_for_display();
        $id = absint( $s['kit_product'] ?? 0 );
        if ( ! $id && is_singular( 'product' ) ) $id = get_queried_object_id();
        $p = $id ? wc_get_product( $id ) : false;
        if ( $p && render_box( $p, $s ) ) return;
        if ( \Elementor\Plugin::instance()->editor->is_edit_mode() ) {
            echo '<p>'.esc_html__( 'Select a published bundle to preview its components.', 'marsa-core' ).'</p>';
        }
    }
}

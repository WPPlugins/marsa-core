<?php
/** Optional per-feed purchase tools. Keep WooCommerce in charge of the transaction. */
namespace Marsa\Shop;

use Elementor\Controls_Manager as Controls;
defined( 'ABSPATH' ) || exit;

trait Catalog_Purchase {
    private function purchase_controls( $item, $button ) {
        $presets = $this->cart_presets();
        unset( $presets['inherit'] );
        $grid='<details class="mf-picker"><summary>'.esc_html__( 'Choose visually', 'marsa-core' ).'</summary><div>';
        foreach ( $presets as $style=>$caption ) {
            $grid.='<button type="button" data-mf-style="'.esc_attr($style).'" aria-pressed="false"><b aria-hidden="true">'.esc_html__( 'Add to cart', 'marsa-core' ).'</b><small>'.esc_html($caption).'</small></button>';
        }
        $this->add_control( 'marsa_buy_preview', [
            'type'=>Controls::RAW_HTML, 'raw'=>$grid.'</div></details>', 'separator'=>'none',
        ] );
        $this->add_control( 'buy_tablet', [
            'label' => __( 'Tablet button', 'marsa-core' ), 'type' => Controls::SELECT, 'default'=>'',
            'options' => [ ''=>__( 'Match desktop', 'marsa-core' ) ] + $presets,
        ] );
        $this->add_control( 'buy_mobile', [
            'label' => __( 'Mobile button', 'marsa-core' ), 'type' => Controls::SELECT, 'default'=>'',
            'options' => [ ''=>__( 'Match tablet', 'marsa-core' ) ] + $presets,
        ] );
        $this->add_control( 'buy_text', [
            'label'=>__( 'Simple product button text', 'marsa-core' ), 'type'=>Controls::TEXT,
            'placeholder'=>__( 'Use WooCommerce text', 'marsa-core' ), 'label_block'=>true,
            'dynamic'=>[ 'active'=>true ],
        ] );
        $this->add_control( 'buy_confirm', [
            'label'=>__( 'Show added quantity after AJAX', 'marsa-core' ), 'type'=>Controls::SWITCHER,
        ] );
        $this->add_responsive_control( 'buy_min_height', [
            'type'=>Controls::SLIDER, 'label'=>__( 'Minimum button height', 'marsa-core' ),
            'range'=>[ 'px'=>[ 'min'=>44, 'max'=>88 ] ], 'selectors'=>[ $button=>'min-height:{{SIZE}}px;' ],
        ] );
        $this->color_setting( 'buy_active', __( 'Pressed background', 'marsa-core' ), $button.':active', 'background-color' );
        $this->color_setting( 'buy_added', __( 'Added background', 'marsa-core' ), $button.'.added', 'background-color' );
        $this->color_setting( 'buy_added_text', __( 'Added text and icon', 'marsa-core' ), $button.'.added', 'color' );
    }

    private function detail_controls( $item ) {
        $this->start_controls_section( 'marsa_feed_order', [
            'label'=>__( 'Quantity and merchandising', 'marsa-core' ), 'tab'=>Controls::TAB_STYLE,
        ] );
        $this->add_control( 'buy_quantity', [
            'label'=>__( 'Quantity selector', 'marsa-core' ), 'type'=>Controls::SELECT, 'default'=>'',
            'options'=>[ ''=>__( 'Off', 'marsa-core' ), 'pill'=>__( 'Rounded stepper', 'marsa-core' ), 'line'=>__( 'Minimal underline', 'marsa-core' ), 'box'=>__( 'Separate keys', 'marsa-core' ) ],
            'description'=>__( 'Only for simple products with whole-unit quantities. Variations keep their own options.', 'marsa-core' ),
        ] );
        $this->add_responsive_control( 'buy_qty_hide', [
            'label'=>__( 'Hide quantity selector', 'marsa-core' ), 'type'=>Controls::SWITCHER,
            'condition'=>[ 'buy_quantity!'=>'' ], 'selectors'=>[ $item.' > .mf-qty'=>'display:none!important;' ],
        ] );
        $this->color_setting( 'qty_ink', __( 'Quantity controls', 'marsa-core' ), $item.' .mf-qty', 'color' );
        $this->color_setting( 'qty_fill', __( 'Quantity surface', 'marsa-core' ), $item.' .mf-qty', 'background-color' );
        $this->add_control( 'buy_percent', [
            'label'=>__( 'Show percent instead of Sale', 'marsa-core' ), 'type'=>Controls::SWITCHER,
            'description'=>__( 'Uses the current sale price of simple products. Excludes coupons and cart discounts.', 'marsa-core' ),
        ] );
        $this->color_setting( 'percent_ink', __( 'Discount text', 'marsa-core' ), $item.' .onsale.mf-percent', 'color' );
        $this->color_setting( 'percent_fill', __( 'Discount background', 'marsa-core' ), $item.' .onsale.mf-percent', 'background-color' );
        $this->add_control( 'buy_stock', [
            'label'=>__( 'Show availability', 'marsa-core' ), 'type'=>Controls::SWITCHER,
        ] );
        $this->color_setting( 'stock_ink', __( 'Availability text', 'marsa-core' ), $item.' .mf-stock', 'color' );
        $this->add_group_control( \Elementor\Group_Control_Typography::get_type(), [ 'name'=>'stock_font', 'selector'=>$item.' .mf-stock' ] );
        $this->end_controls_section();
    }

    private function buy_overrides( $settings, $desktop ) {
        $valid=$this->cart_presets();
        unset( $valid['inherit'] );
        $pick=static function( $key, $fallback ) use ( $settings, $valid ) {
            $value=$settings[$key]??'';
            return is_string($value) && isset($valid[$value]) ? $value : $fallback;
        };
        $tablet=$pick('buy_tablet',$desktop);
        return [ $tablet, $pick('buy_mobile',$tablet) ];
    }

    private static function can_order_here( $p ) {
        return $p instanceof \WC_Product && $p->is_type('simple') && $p->is_purchasable()
            && $p->is_in_stock() && !post_password_required($p->get_id());
    }

    private static function quantity_bar( $p, $kind ) {
        if ( !in_array($kind,['pill','line','box'],true) || $p->is_sold_individually() ) return '';
        $min=$p->get_min_purchase_quantity();
        $max=$p->get_max_purchase_quantity();
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Consume WooCommerce's existing third-party filter, preserving compatibility.
        $step=method_exists($p,'get_purchase_quantity_step') ? $p->get_purchase_quantity_step() : apply_filters('woocommerce_quantity_input_step',1,$p);
        foreach ([$min,$max,$step] as $n) {
            if (!is_numeric($n) || (float)(int)$n!==(float)$n) return '';
        }
        if ( $min<1 || $step<1 || ($max>=0 && $max<$min+$step) ) return '';
        $name=$p->get_name();
        return sprintf(
            '<div class="mf-qty mf-qty-%1$s" hidden role="group" aria-label="%2$s"><button type="button" data-mf-delta="-1" aria-label="%3$s">−</button><input type="number" inputmode="numeric" autocomplete="off" min="%4$d" step="%5$d" value="%4$d"%6$s aria-label="%2$s"><button type="button" data-mf-delta="1" aria-label="%7$s">+</button></div>',
            esc_attr($kind), esc_attr( __( 'Quantity', 'marsa-core' ).' · '.$name ),
            esc_attr( __( 'Decrease quantity', 'marsa-core' ).' · '.$name ), (int)$min, (int)$step,
            $max>0?' max="'.absint($max).'"':'',
            esc_attr( __( 'Increase quantity', 'marsa-core' ).' · '.$name )
        );
    }

    private function scoped_products( $args, $s ) {
        $custom=mb_substr( sanitize_text_field( (string)($s['buy_text']??'') ), 0, 72 );
        $kind=$s['buy_quantity']??'';
        $confirm='yes'===($s['buy_confirm']??'');
        $label=static function( $text, $p ) use ( $custom ) {
            return self::can_order_here($p) ? $custom : $text;
        };
        $accessible=static function($args,$p) use ($custom) {
            if (self::can_order_here($p)) $args['attributes']['aria-label']=$custom.' · '.$p->get_name();
            return $args;
        };
        $controls=static function( $html, $p ) use ( $kind, $confirm ) {
            if ( !self::can_order_here($p) || false===strpos($html,'add_to_cart_button') ) return $html;
            $note=$confirm ? '<span hidden class="mf-confirm" role="status" aria-live="polite" data-label="'.esc_attr__( 'Added to cart', 'marsa-core' ).'"></span>' : '';
            return self::quantity_bar($p,$kind).$html.$note;
        };
        $sale=static function( $html, $post, $p ) {
            if ( !$html || !$p instanceof \WC_Product || !$p->is_type('simple') || !$p->is_on_sale() ) return $html;
            $regular=(float)$p->get_regular_price();
            $price=$p->get_price();
            if ( !is_numeric($price) || $regular<=0 || $price<0 || $price>=$regular ) return $html;
            $percent=(int)floor(100*($regular-$price)/$regular+0.000001);
            if ($percent<1) return $html;
            return '<span class="onsale mf-percent" dir="ltr">−'.absint($percent).'%</span>';
        };
        $stock=static function() {
            global $product;
            if (!$product instanceof \WC_Product || !$product->is_type('simple') || post_password_required($product->get_id())) return;
            $state=!$product->is_in_stock()?'out':($product->is_on_backorder(1)?'wait':'ready');
            $labels=['out'=>__( 'Out of stock', 'marsa-core' ),'wait'=>__( 'Available on backorder', 'marsa-core' ),'ready'=>__( 'In stock', 'marsa-core' )];
            echo '<span class="mf-stock mf-stock-'.esc_attr($state).'">'.esc_html($labels[$state]).'</span>';
        };
        // A second feed or a native archive on the same page keeps its own settings.
        $hooks=[];
        if (''!==$custom) $hooks[]=['woocommerce_product_add_to_cart_text',$label,2];
        if (''!==$custom) $hooks[]=['woocommerce_loop_add_to_cart_args',$accessible,2];
        if ($kind || $confirm) $hooks[]=['woocommerce_loop_add_to_cart_link',$controls,2];
        if ('yes'===($s['buy_percent']??'')) $hooks[]=['woocommerce_sale_flash',$sale,3];
        if ('yes'===($s['buy_stock']??'')) $hooks[]=['woocommerce_after_shop_loop_item_title',$stock,0];
        foreach ($hooks as $hook) add_filter($hook[0],$hook[1],35,$hook[2]);
        try {
            return \WC_Shortcodes::products($args);
        } finally {
            foreach ($hooks as $hook) remove_filter($hook[0],$hook[1],35);
        }
    }
}

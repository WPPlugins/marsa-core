<?php
/**
 * Fixed-price kits. The parent owns price, tax class and parcel dimensions.
 * Components are normal stock-managed products, never extra paid cart rows.
 */
namespace Marsa\Kits;

defined( 'ABSPATH' ) || exit;

const RECIPE = '_marsa_kit_v1';
const GROUP  = '_marsa_kit_group';
const PART   = '_marsa_kit_part';
const MAX_ROWS = 12;

function recipe( $id ) {
    $values = get_post_meta( $id, RECIPE, true );
    return is_array( $values ) ? $values : [];
}

/** Re-read server products, never trust a submitted title, price or inventory. */
function component( $id ) {
    if ( ! $id || recipe( $id ) || 'publish' !== get_post_status( $id ) || get_post_field( 'post_password', $id ) ) return false;
    $p = wc_get_product( $id );
    if ( ! $p || ! $p->is_type( 'simple' ) || ! $p->managing_stock() || $p->backorders_allowed()
        || $p->is_sold_individually() || $p->is_downloadable() || ! $p->is_purchasable() ) return false;
    return $p;
}

function rows_for_save( $parent, $rows ) {
    if ( ! $parent->is_type( 'simple' ) || $parent->is_downloadable() || $parent->backorders_allowed() || ! is_array( $rows ) || count( $rows ) > MAX_ROWS ) return false;
    $parts = [];
    foreach ( $rows as $row ) {
        if ( ! is_array( $row ) || ! isset( $row['id'] ) || '' === $row['id'] ) continue;
        if ( ! is_scalar( $row['id'] ) || ! is_scalar( $row['qty'] ?? null )
            || ! preg_match( '/^[1-9][0-9]*$/D', (string) $row['id'] )
            || ! preg_match( '/^[1-9][0-9]{0,2}$/D', (string) $row['qty'] ) ) return false;
        $id = (int) $row['id'];
        if ( isset( $parts[$id] ) || $id === $parent->get_id() ) return false;
        $part = component( $id );
        if ( ! $part || ( $parent->is_virtual() && ! $part->is_virtual() ) ) return false;
        $parts[$id] = (int) $row['qty'];
    }
    return count( $parts ) >= 2 ? $parts : false;
}

function panel_row( $id, $qty, $index ) {
    $p = $id ? wc_get_product( $id ) : false;
    $name = 'marsa_kit_rows['.$index.']';
    ?>
    <div class="mk-row">
        <label><span><?php esc_html_e( 'Component', 'marsa-core' ); ?></span>
        <select class="wc-product-search" style="width:100%" name="<?php echo esc_attr( $name.'[id]' ); ?>" data-action="woocommerce_json_search_products" data-allow_clear="true" data-placeholder="<?php esc_attr_e( 'Find a product', 'marsa-core' ); ?>">
            <?php if ( $id ) : ?><option value="<?php echo absint( $id ); ?>" selected><?php echo esc_html( $p ? wp_strip_all_tags( $p->get_formatted_name() ) : '#'.$id ); ?></option><?php endif; ?>
        </select></label>
        <label><span><?php esc_html_e( 'Units', 'marsa-core' ); ?></span><input type="number" min="1" step="1" max="999" name="<?php echo esc_attr( $name.'[qty]' ); ?>" value="<?php echo absint( $qty ); ?>"></label>
        <button type="button" class="button mk-remove" aria-label="<?php esc_attr_e( 'Remove component', 'marsa-core' ); ?>">×</button>
    </div>
    <?php
}

add_filter( 'woocommerce_product_data_tabs', static function( $tabs ) {
    $tabs['marsa_kit'] = [ 'label'=>__( 'Marsa · Bundle', 'marsa-core' ), 'target'=>'mk-panel', 'priority'=>69, 'class'=>['show_if_simple'] ];
    return $tabs;
} );
add_action( 'admin_enqueue_scripts', static function( $hook ) {
    if ( ! in_array( $hook, ['post.php','post-new.php'], true ) || 'product' !== get_post_type() ) return;
    wp_enqueue_style( 'marsa-kit-ui', MARSA_CORE_URL.'assets/kits.css', [], '1.0.0' );
    wp_enqueue_script( 'marsa-kit-ui', MARSA_CORE_URL.'assets/kits.js', ['jquery'], '1.0.0', true );
} );
add_action( 'woocommerce_product_data_panels', static function() {
    global $post;
    if ( ! $post || ! current_user_can( 'edit_post', $post->ID ) ) return;
    $parts = recipe( $post->ID );
    ?>
    <div id="mk-panel" class="panel woocommerce_options_panel hidden">
      <?php wp_nonce_field( 'marsa_kit_'.$post->ID, 'marsa_kit_nonce', false ); ?>
      <div class="mk-intro">
        <label><input type="checkbox" name="marsa_kit_on" value="yes" <?php checked( (bool) $parts ); ?>> <?php esc_html_e( 'Sell as one bundle', 'marsa-core' ); ?></label>
        <div><?php esc_html_e( 'Set the bundle price, tax and shipping on this product. Leave its stock management off to use component availability alone. Enable it for an extra limit.', 'marsa-core' ); ?></div>
      </div>
      <div class="mk-setup" data-count="<?php echo absint( max( 2, count( $parts ) ) ); ?>" data-max="<?php echo absint( MAX_ROWS ); ?>">
        <div class="mk-help"><?php esc_html_e( 'Choose 2–12 distinct, published simple products with stock tracking. No backorders, downloads, single-unit restrictions or nested bundles. Saving with the box unchecked removes the configuration.', 'marsa-core' ); ?></div>
        <div class="mk-rows">
          <?php $i=0; foreach ( $parts as $id=>$qty ) panel_row( $id, $qty, $i++ ); while ( $i<2 ) panel_row( 0, 1, $i++ ); ?>
        </div>
        <div class="mk-actions"><button class="button mk-add" type="button"><?php esc_html_e( '+ Add component', 'marsa-core' ); ?></button>
        <output aria-live="polite"></output></div>
        <template><?php panel_row( 0, 1, 'ROWINDEX' ); ?></template>
      </div>
    </div>
    <?php
} );
add_action( 'woocommerce_admin_process_product_object', static function( $p ) {
    if ( ! current_user_can( 'edit_post', $p->get_id() ) || ! isset( $_POST['marsa_kit_nonce'] )
        || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['marsa_kit_nonce'] ) ), 'marsa_kit_'.$p->get_id() ) ) return;
    if ( empty( $_POST['marsa_kit_on'] ) ) {
        $p->delete_meta_data( RECIPE );
        return;
    }
    $rows = rows_for_save( $p, map_deep( (array) wp_unslash( $_POST['marsa_kit_rows'] ?? [] ), 'sanitize_text_field' ) );
    if ( ! $rows ) {
        \WC_Admin_Meta_Boxes::add_error( __( 'The bundle was not saved. Check component eligibility and units. Existing components were preserved. A new bundle stays in draft.', 'marsa-core' ) );
        if ( ! recipe( $p->get_id() ) ) $p->set_status( 'draft' );
        return;
    }
    $p->update_meta_data( RECIPE, $rows );
} );

/** Component capacity is derived on read so a separate purchase immediately counts. */
function capacity( $parent, $parts ) {
    if ( ! $parent->is_type('simple') || $parent->is_downloadable() || $parent->backorders_allowed() || count($parts)<2 || count($parts)>MAX_ROWS ) return 0;
    $limit = PHP_INT_MAX;
    foreach ( $parts as $id=>$qty ) {
        $part = component( $id );
        if ( ! $part || $qty<1 || $qty>999 || ! $part->is_in_stock() || ( $parent->is_virtual() && ! $part->is_virtual() ) ) return 0;
        $limit = min( $limit, intdiv( max( 0, (int) $part->get_stock_quantity() ), (int) $qty ) );
    }
    return $limit;
}

add_filter( 'woocommerce_product_is_in_stock', static function( $available, $p ) {
    if ( ! $available || ! $p->get_id() ) return $available;
    $parts = recipe( $p->get_id() );
    return ! $parts || capacity( $p, $parts ) > 0;
}, 20, 2 );
add_filter( 'woocommerce_quantity_input_max', static function( $max, $p ) {
    if ( ! $p || ! $p->get_id() ) return $max;
    $parts = recipe( $p->get_id() );
    if ( ! $parts ) return $max;
    $limit = capacity( $p, $parts );
    return is_numeric( $max ) && $max>=0 ? min( $max, $limit ) : $limit;
}, 20, 2 );

function contents_label( $parts ) {
    $names = [];
    foreach ( $parts as $id=>$qty ) {
        $p=component( $id );
        if ( $p ) $names[] = $qty.' × '.wp_strip_all_tags( $p->get_name() );
    }
    return implode( ' · ', $names );
}

add_action( 'wp_enqueue_scripts', static function() {
    wp_register_style( 'marsa-kit', MARSA_CORE_URL.'assets/kits.css', [], '1.0.0' );
    if ( is_product() && recipe( get_queried_object_id() ) ) wp_enqueue_style( 'marsa-kit' );
}, 5 );

add_action( 'elementor/widgets/register', static function( $manager ) {
    require_once __DIR__.'/kit-widget.php';
    $manager->register( new Kit_Widget() );
} );

add_action( 'woocommerce_single_product_summary', static function() {
    global $product;
    if ( $product instanceof \WC_Product ) render_box( $product, [], true );
}, 27 );

/** Keep the native summary as a fallback when no widget rendered in the template. */
function render_box( $product, $settings = [], $native = false ) {
    static $placed = [];
    $id = $product->get_id();
    if ( $native && isset( $placed[$id] ) ) return false;
    $parts = recipe( $id );
    if ( ! $parts || 'publish' !== $product->get_status() || post_password_required( $id ) ) return false;
    $items = [];
    foreach ( $parts as $part_id=>$qty ) {
        $part = component( $part_id );
        if ( ! $part ) return false;
        $items[$part_id] = $part;
    }
    if ( ! $native && doing_action( 'woocommerce_single_product_summary' ) ) $placed[$id] = true;
    $heading = trim( (string) ( $settings['kit_heading'] ?? '' ) );
    if ( '' === $heading ) $heading = __( 'Bundle contents', 'marsa-core' );
    $layout = $settings['kit_layout'] ?? 'list';
    if ( ! in_array( $layout, [ 'grid', 'compact' ], true ) ) $layout = 'list';
    $images = 'yes' === ( $settings['kit_images'] ?? 'yes' ) && 'compact' !== $layout;
    $links = 'yes' === ( $settings['kit_links'] ?? 'yes' );
    ?>
    <section class="mk-box mk-<?php echo esc_attr( $layout ); ?><?php echo $images ? '' : ' mk-text'; ?>" aria-label="<?php echo esc_attr( $heading ); ?>">
        <div class="mk-heading"><strong><?php echo esc_html( $heading ); ?></strong>
          <?php if ( 'yes' === ( $settings['kit_total'] ?? 'yes' ) ) : ?>
          <span><?php echo esc_html( sprintf( 
		/* translators: %s: Number of units in the bundle. */
		__( 'Units per bundle · %d', 'marsa-core' ), array_sum( $parts ) ) ); ?></span>
          <?php endif; ?>
        </div>
        <ul>
        <?php foreach ( $items as $part_id=>$part ) : ?>
          <li>
          <?php if ( $images ) echo wp_kses_post( $part->get_image( 'woocommerce_thumbnail', ['alt'=>'','loading'=>'lazy'] ) ); ?>
          <?php if ( $links && $part->is_visible() ) : ?><a href="<?php echo esc_url( $part->get_permalink() ); ?>"><?php echo esc_html( $part->get_name() ); ?></a>
          <?php else : ?><span><?php echo esc_html( $part->get_name() ); ?></span><?php endif; ?>
          <bdi>× <?php echo absint( $parts[$part_id] ); ?></bdi></li>
        <?php endforeach; ?>
        </ul>
    </section>
    <?php
    return true;
}

add_filter( 'woocommerce_cart_item_data_to_validate', static function( $data, $p ) {
    $parts = recipe( $p->get_id() );
    if ( $parts ) $data['marsa_kit']=$parts;
    return $data;
}, 10, 2 );

add_filter( 'woocommerce_get_item_data', static function( $data, $line ) {
    $parts = recipe( $line['product_id'] );
    if ( $parts ) $data[] = ['key'=>__( 'Bundle contents', 'marsa-core' ),'value'=>esc_html( contents_label( $parts ) )];
    return $data;
}, 15, 2 );

/** Check demand across every kit and standalone line, including the pending edit. */
function cart_error( $cart, $add_id=0, $quantity=0, $replace=null ) {
    $lines = [];
    if ( $cart ) {
        foreach ( $cart->get_cart_contents() as $key=>$line ) {
            $n = $replace === $key ? $quantity : $line['quantity'];
            if ( $n>0 ) $lines[] = [ (int) $line['product_id'], $n ];
        }
    }
    if ( $add_id && $quantity>0 ) $lines[] = [ (int)$add_id, $quantity ];
    $needed = $direct = [];
    foreach ( $lines as list($id,$n) ) {
        $parts = recipe( $id );
        if ( ! $parts ) {
            $direct[$id] = ($direct[$id]??0) + $n;
            continue;
        }
        $parent = wc_get_product( $id );
        if ( ! $parent || $n != (int) $n || capacity($parent,$parts) < $n ) {
            return __( 'There are not enough components for this bundle quantity. Reduce it or remove the bundle.', 'marsa-core' );
        }
        foreach ( $parts as $part_id=>$units ) $needed[$part_id] = ($needed[$part_id]??0) + $n*$units;
    }
    foreach ( $needed as $id=>$n ) {
        $p = component( $id );
        if ( ! $p || ! $p->has_enough_stock( $n + ($direct[$id]??0) ) ) {
            return __( 'Bundles and individual items share stock. Reduce the quantities in your cart.', 'marsa-core' );
        }
    }
    return '';
}
function check( $message ) {
    if ( ! $message ) return true;
    if ( ! wc_has_notice( $message, 'error' ) ) wc_add_notice( $message, 'error' );
    return false;
}
add_filter( 'woocommerce_add_to_cart_validation', static function( $ok,$id,$qty,$variation=0,$attributes=[],$data=[] ) {
    if ( ! $ok || ! empty( $data['marsa_skip_component'] ) ) return false;
    return check( cart_error( WC()->cart, $id, $qty ) );
}, 35, 6 );
add_filter( 'woocommerce_update_cart_validation', static function( $ok,$key,$line,$qty ) {
    return $ok && ( $qty<=0 || check( cart_error( WC()->cart, 0, $qty, $key ) ) );
}, 35, 4 );
add_action( 'woocommerce_check_cart_items', static function() {
    check( cart_error( WC()->cart ) );
}, 15 );
add_action( 'woocommerce_store_api_cart_errors', static function( $errors, $cart ) {
    $message = cart_error( $cart );
    if ( $message ) $errors->add( 'marsa_kit_stock', $message );
}, 10, 2 );

/** Classic checkout and the Store API both call WC_Checkout::create_order_line_items().
 * Mark each group independently, even if the same kit is personalised twice. */
add_action( 'woocommerce_checkout_create_order_line_item', static function( $parent,$key,$line,$order ) {
    $parts = recipe( $line['product_id'] );
    if ( ! $parts ) return;
    $product = $line['data'];
    $quantity = $line['quantity'];
    if ( $quantity<1 || (int)$quantity!=$quantity
        || capacity( $product, $parts ) < $quantity
        || ( ! empty($line['data_hash']) && wc_get_cart_item_data_hash( $product ) !== $line['data_hash'] ) ) {
        throw new \Exception( esc_html__( 'The bundle has changed. Please review your cart.', 'marsa-core' ) );
    }
    $issue = cart_error( WC()->cart );
    if ( $issue ) throw new \Exception( esc_html( $issue ) );
    $token = wp_generate_uuid4();
    $parent->add_meta_data( GROUP, $token, true );
    $parent->add_meta_data( RECIPE, $parts, true );
    $parent->add_meta_data( __( 'Bundle contents', 'marsa-core' ), contents_label($parts), true );
    foreach ( $parts as $id=>$qty ) {
        $p=component($id);
        if ( ! $p ) throw new \Exception( esc_html__( 'The bundle has changed. Please review your cart.', 'marsa-core' ) );
        $child = new \WC_Order_Item_Product();
        $child->set_product($p);
        $child->set_name( $p->get_name().' · '.sprintf( 
		/* translators: %s: Parent product name. */
		__( 'Included in %s', 'marsa-core' ), $product->get_name() ) );
        $child->set_quantity( $qty*$quantity );
        $child->set_subtotal(0);
        $child->set_total(0);
        $child->set_taxes(['subtotal'=>[],'total'=>[]]);
        $child->add_meta_data( GROUP, $token, true );
        $child->add_meta_data( PART, (int) $qty, true );
        $order->add_item( $child );
    }
}, 30, 4 );

// Preserve stock lines for fulfilment while presenting the contents on the parent.
add_filter( 'woocommerce_order_item_visible', static function( $visible,$item ) {
    return $visible && ! $item->get_meta( PART );
}, 20, 2 );
add_filter( 'woocommerce_order_again_cart_item_data', static function( $data,$item ) {
    if ( $item->get_meta( PART ) ) $data['marsa_skip_component']=true;
    return $data;
}, 20, 2 );
add_filter( 'woocommerce_hidden_order_itemmeta', static function( $keys ) {
    return array_merge( $keys,[ RECIPE, GROUP, PART ] );
} );

/** Refund a whole number of packs. A money-only refund leaves stock unchanged.
 * The original order, not today's product definition, is the source of quantities. */
add_action( 'woocommerce_create_refund', static function( $refund,$args ) {
    if ( empty( $args['line_items'] ) ) return;
    $order=wc_get_order( $args['order_id'] );
    if ( ! $order ) return;
    $parents=$children=$auto=[];
    $previous = null;
    $fail=static function() {
        throw new \Exception( esc_html__( 'Refund whole bundle quantities on the bundle row. Leave component quantities empty or enter their exact matching quantities.', 'marsa-core' ) );
    };
    foreach ( $order->get_items() as $id=>$item ) {
        $key = $item->get_meta( GROUP );
        if ( ! $key ) continue;
        // WooCommerce may already have persisted this refund before firing the hook.
        if ( null === $previous ) {
            $previous = [];
            foreach ( $order->get_refunds() as $prior ) {
                if ( $prior->get_id() === $refund->get_id() ) continue;
                foreach ( $prior->get_items() as $credit ) {
                    $original = (int) $credit->get_meta( '_refunded_item_id' );
                    $previous[$original] = ( $previous[$original] ?? 0 ) + abs( $credit->get_quantity() );
                }
            }
        }
        $row = $args['line_items'][$id] ?? [];
        $qty = $row['qty'] ?? 0;
        if ( '' === $qty ) $qty = 0;
        if ( ! is_numeric($qty) || $qty < 0 || (int)$qty != $qty ) $fail();
        if ( $qty && $qty > $item->get_quantity()-( $previous[$id] ?? 0 ) ) $fail();
        if ( $item->get_meta(PART) ) {
            if ( !empty($row['refund_total']) && (float)$row['refund_total']!=0 ) $fail();
            $children[$id]=$item;
        } else {
            $parents[$key]=(int)$qty;
        }
    }
    foreach ( $children as $id=>$item ) {
        $count = ($parents[$item->get_meta(GROUP)]??0) * (int)$item->get_meta(PART);
        $explicit = (int)($args['line_items'][$id]['qty']??0);
        if ( $explicit && $explicit!==$count ) $fail();
        if ( ! $count || $explicit ) continue;
        if ( $count > $item->get_quantity()-( $previous[$id] ?? 0 ) ) $fail();
        $credit=new \WC_Order_Item_Product();
        $credit->set_product_id( $item->get_product_id() );
        $credit->set_name( $item->get_name() );
        $credit->set_quantity( -$count );
        $credit->set_subtotal(0);
        $credit->set_total(0);
        $credit->add_meta_data('_refunded_item_id',$id,true);
        $credit->add_meta_data(PART,$item->get_meta(PART),true);
        $refund->add_item($credit);
        $auto[$id]=$count;
    }
    if ( $auto ) $refund->add_meta_data('_marsa_kit_refund',$auto,true);
}, 20, 2 );

add_filter( 'woocommerce_order_is_partially_refunded', static function( $partial,$order_id,$refund_id ) {
    if ( ! $partial ) return $partial;
    $refund=wc_get_order($refund_id);
    if ( ! $refund || ! $refund->get_meta('_marsa_kit_refund') ) return $partial;
    $order=wc_get_order($order_id);
    return ! $order || $order->get_remaining_refund_amount()>0 || $order->get_remaining_refund_items()>0;
}, 20, 3 );

add_action( 'woocommerce_refund_created', static function( $refund_id,$args ) {
    if ( empty($args['restock_items']) ) return;
    $refund=wc_get_order($refund_id);
    if ( ! $refund || $refund->get_meta('_marsa_kit_restocked') ) return;
    $auto=$refund->get_meta('_marsa_kit_refund');
    if ( ! $auto || ! is_array($auto) ) return;
    $order=wc_get_order($refund->get_parent_id());
    if ( ! $order ) return;
    $rows=[];
    foreach ( $order->get_items() as $id=>$item ) {
        if ( !isset($auto[$id]) || !$item->get_meta(PART) ) continue;
        $qty=min( (int)$auto[$id], (int)$item->get_meta('_reduced_stock') );
        if ( $qty > 0 ) $rows[$id]=['qty'=>$qty];
    }
    if ( $rows ) wc_restock_refunded_items( $order,$rows );
    $refund->update_meta_data('_marsa_kit_restocked','yes');
    $refund->save_meta_data();
}, 20, 2 );

<?php
/** WooCommerce owns display, validation, persistence and customer-facing output. */
namespace Marsa\OrderFields;
defined('ABSPATH')||exit;
use function Marsa\Desk\tr;

function targets(){
    return ['classic'=>tr(__('Classic','marsa-core'),'الدفع التقليدي'),'blocks'=>tr(__('Checkout block','marsa-core'),'كتلة الدفع'),'both'=>tr(__('Both checkouts','marsa-core'),'كلاهما')];
}
function supports_date(){
    return defined('WC_VERSION') && version_compare(WC_VERSION,'11.2','>=') &&
        class_exists('Automattic\\WooCommerce\\Blocks\\Domain\\Services\\CheckoutFieldTypes\\DateFieldType');
}
function valid_day($date){
    if(!is_string($date)||!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$date,$m))return false;
    return checkdate((int)$m[2],(int)$m[3],(int)$m[1]);
}
function block_fields(){
    $fields=[];
    foreach(get_option(OPTION,[]) as $key=>$data){
        if(strpos($key,'marsa_order_')!==0||!in_array($data['target']??'classic',['both','blocks'],true))continue;
        $fields[$key]=$data;
    }
    uasort($fields,static function($a,$b){return ($a['priority']??120)<=>($b['priority']??120);});
    return $fields;
}
function block_id($key){return 'marsa/'.str_replace('_','-',substr($key,6));}
function block_value($config,$value){
    if($value===null||$value===''||$value===false)return empty($config['required']);
    if(!is_scalar($value))return false;
    switch($config['type']){
        case 'email':return strlen((string)$value)<=180 && (bool)is_email($value);
        case 'tel':return preg_match_all('/\p{Nd}/u',(string)$value)>=5 && (bool)preg_match('/^\+?[\p{Nd}(). \-]{5,30}$/uD',(string)$value);
        case 'number':return (bool)preg_match('/^-?[0-9]{1,12}(?:\.[0-9]{1,4})?$/D',(string)$value);
        case 'select':return isset($config['options'][(string)$value])&&$value!=='';
        case 'checkbox':return in_array($value,[true,1,'1'],true)||empty($config['required']);
        case 'date':return valid_day($value);
        default:
            $clean=trim(sanitize_text_field((string)$value));
            return (empty($config['required'])||$clean!=='')&&mb_strlen($clean)<=($config['type']==='textarea'?1000:180);
    }
}
function register_blocks(){
    if(!function_exists('woocommerce_register_additional_checkout_field'))return;
    foreach(block_fields() as $key=>$field){
        $type=$field['type'];
        if(in_array($type,['email','tel','number','textarea'],true)||($type==='date'&&!supports_date()))$type='text';
        $label=$field['label'];
        if($field['type']==='date'&&$type==='text')$label.=' (YYYY-MM-DD)';
        $args=[
            'id'=>block_id($key),'label'=>$label,'type'=>$type,'location'=>'order',
            'required'=>!empty($field['required']),
            'show_in_order_confirmation'=>!empty($field['confirm']),
            'validate_callback'=>static function($value)use($field){
                if(block_value($field,$value))return true;
                return new \WP_Error('marsa_order_field',tr(__('Review this field','marsa-core'),'راجع هذا الحقل').' · '.$field['label']);
            }
        ];
        if($type==='select'){
            $args['options']=[];
            foreach($field['options'] as $value=>$text)if($value!=='')$args['options'][]=['value'=>$value,'label'=>$text];
            if(!empty($field['placeholder']))$args['placeholder']=$field['placeholder'];
        }
        woocommerce_register_additional_checkout_field($args);
    }
}
add_action('woocommerce_init',__NAMESPACE__.'\\register_blocks',20);
function summary_panel(){
    $checkout=wc_get_page_id('checkout');
    $is_block=$checkout>0&&has_block('woocommerce/checkout',$checkout);
    $ready=function_exists('woocommerce_register_additional_checkout_field');
    $enabled=block_fields();
    echo '<div class="mof-status"><strong>'.esc_html(tr(__('Checkout page','marsa-core'),'صفحة الدفع')).'</strong> ';
    echo esc_html($is_block?tr(__('Checkout block detected','marsa-core'),'تم اكتشاف كتلة الدفع'):tr(__('No checkout block detected in the assigned page content','marsa-core'),'لم نكتشف كتلة دفع في محتوى الصفحة المحددة'));
    echo '<p>'.esc_html(tr(__('Fields configured for blocks','marsa-core'),'الحقول المحددة للكتلة')).' · '.count($enabled).'</p>';
    if(!$ready)echo '<p>'.esc_html(tr(__('Additional fields API unavailable. Update WooCommerce before enabling blocks.','marsa-core'),'حدّث WooCommerce قبل تفعيل حقول الكتلة.')).'</p>';
    echo '<p>'.esc_html(tr(__('Block fields use the Order Information area. Long text becomes a single line. Width and standard field overrides apply only to classic checkout. Order fields are not billing profile fields.','marsa-core'),'تظهر حقول الكتلة في منطقة معلومات الطلب. النص الطويل يظهر كسطر واحد. يقتصر العرض وتعديل الحقول الأساسية على الدفع التقليدي. تُحفظ الإجابات مع الطلب.')).'</p>';
    if(!supports_date())echo '<p>'.esc_html(tr(__('Dates in blocks use YYYY-MM-DD text on this version.','marsa-core'),'التاريخ في الكتلة يُدخل كنص YYYY-MM-DD في هذا الإصدار.')).'</p>';
    if($checkout>0&&current_user_can('edit_post',$checkout))echo '<a class="button" href="'.esc_url(get_edit_post_link($checkout)).'">'.esc_html(tr(__('Edit checkout page','marsa-core'),'تعديل صفحة الدفع')).'</a>';
    echo '</div>';
}

function express($block){
    if(($block['blockName']??'')!=='woocommerce/checkout-fields-block'||empty($block['innerBlocks']))return $block;
    $name='woocommerce/checkout-express-payment-block';
    if(in_array($name,array_column($block['innerBlocks'],'blockName'),true))return $block;
    $position=array_search(null,$block['innerContent'],true);
    if(false===$position||!\WP_Block_Type_Registry::get_instance()->is_registered($name))return $block;
    $child=parse_blocks('<!-- wp:woocommerce/checkout-express-payment-block --><div class="wp-block-woocommerce-checkout-express-payment-block"></div><!-- /wp:woocommerce/checkout-express-payment-block -->')[0];
    array_unshift($block['innerBlocks'],$child);
    array_splice($block['innerContent'],$position,0,[null]);
    return $block;
}
add_filter('render_block_data',static function($block){
    if(($block['blockName']??'')!=='woocommerce/checkout-fields-block'||is_admin()||!is_checkout()||is_order_received_page()||'yes'!==get_option('marsa_express'))return $block;
    return express($block);
},12);

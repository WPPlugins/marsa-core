<?php
/** Classic checkout and optional Store API fields. */
namespace Marsa\OrderFields;
defined('ABSPATH')||exit;
use function Marsa\Desk\tr;
const OPTION='marsa_checkout_layout';
const EXTRA_KEY='_marsa_extra_answers';
require_once __DIR__.'/order-blocks.php';
function native(){
    $out=[];
    foreach(['billing'=>tr(__('Billing','marsa-core'),'الفاتورة'),'shipping'=>tr(__('Shipping','marsa-core'),'الشحن')] as $prefix=>$section){
        $names=['first_name'=>tr(__('First name','marsa-core'),'الاسم الأول'),'last_name'=>tr(__('Last name','marsa-core'),'اسم العائلة'),'company'=>tr(__('Company','marsa-core'),'الشركة'),'country'=>tr(__('Country','marsa-core'),'الدولة'),'address_1'=>tr(__('Address','marsa-core'),'العنوان'),'address_2'=>tr(__('Address 2','marsa-core'),'تفاصيل العنوان'),'city'=>tr(__('City','marsa-core'),'المدينة'),'state'=>tr(__('State','marsa-core'),'المحافظة'),'postcode'=>tr(__('Postcode','marsa-core'),'الرمز البريدي'),'phone'=>tr(__('Phone','marsa-core'),'الهاتف')];
        if($prefix==='billing')$names['email']=tr(__('Email','marsa-core'),'البريد الإلكتروني');
        foreach($names as $key=>$label)$out[$prefix.'_'.$key]=$section.' · '.$label;
    }
    $out['order_comments']=tr(__('Order notes','marsa-core'),'ملاحظات الطلب');
    return $out;
}
function types(){
    return ['email'=>tr(__('Email','marsa-core'),'بريد إلكتروني'),'tel'=>tr(__('Telephone','marsa-core'),'هاتف'),'number'=>tr(__('Number','marsa-core'),'رقم'),'text'=>tr(__('Short text','marsa-core'),'نص قصير'),'textarea'=>tr(__('Long text','marsa-core'),'نص طويل'),'date'=>tr(__('Date','marsa-core'),'تاريخ'),'select'=>tr(__('Dropdown','marsa-core'),'قائمة اختيار'),'checkbox'=>tr(__('Checkbox','marsa-core'),'مربع اختيار')];
}
function widths(){
    return [''=>tr(__('Default','marsa-core'),'الافتراضي'),'wide'=>tr(__('Full','marsa-core'),'كامل'),'first'=>tr(__('First half','marsa-core'),'النصف الأول'),'last'=>tr(__('Second half','marsa-core'),'النصف الثاني')];
}
function schema(){
    $fields=native();
    for($i=1;$i<=12;$i++)$fields['marsa_order_'.$i]=tr(__('Additional field','marsa-core'),'حقل إضافي').' '.$i;
    return $fields;
}
function clean($items){
    $output=[];
    foreach(schema() as $key=>$unused){
        $row=$items[$key]??null;
        if(!is_array($row)||empty($row['enabled']))continue;
        $field=[];
        foreach(['label','placeholder'] as $name){
            $v=mb_substr(sanitize_text_field($row[$name]??''),0,100);
            if($v!=='')$field[$name]=$v;
        }
        if(!empty($row['required']))$field['required']=true;
        if(is_scalar($row['priority']??null)&&is_numeric($row['priority']))$field['priority']=min(999,max(1,(int)$row['priority']));
        if(!empty($row['width'])&&in_array($row['width'],['wide','first','last'],true))$field['width']=$row['width'];
        if(strpos($key,'marsa_order_')===0){
            $field['target']=in_array($row['target']??'',array_keys(targets()),true)?$row['target']:'classic';
            if($field['target']!=='classic'&&!function_exists('woocommerce_register_additional_checkout_field'))
                return new \WP_Error('unavailable',tr(__('Update WooCommerce first.','marsa-core'),'حدّث WooCommerce أولًا.'));
            if(!empty($row['confirm']))$field['confirm']=true;
            if(empty($field['label']))return new \WP_Error('label',tr(__('Enter a label for each active additional field.','marsa-core'),'أدخل عنوانًا لكل حقل إضافي مفعّل.'));
            $field['type']=in_array($row['type']??'',array_keys(types()),true)?$row['type']:'text';
            if($field['type']==='select'){
                $choices=preg_split('/\R/u',sanitize_textarea_field($row['choices']??''));
                $options=[''=>tr(__('Select','marsa-core'),'اختر')];
                foreach(array_slice($choices,0,40) as $line){
                    $v=mb_substr(trim($line),0,90);
                    if($v!=='')$options['v'.substr(hash('sha256',$v),0,12)]=$v;
                }
                if(count($options)<3)return new \WP_Error('choices',tr(__('Each active dropdown needs two distinct choices.','marsa-core'),'أدخل خيارين مختلفين على الأقل لكل قائمة مفعلة.'));
                $field['options']=$options;
            }
        }
        $output[$key]=$field;
    }
    return $output;
}
function editor(){
    if(!current_user_can('manage_woocommerce'))return;
    $saved=get_option(OPTION,[]);
    $fields=schema();$native=native();
    $select=static function($name,$options,$value,$label){
        echo '<label>'.esc_html($label).'<select name="'.esc_attr($name).'">';
        foreach($options as $v=>$t)echo '<option value="'.esc_attr($v).'" '.selected($value,$v,false).'>'.esc_html($t).'</option>';
        echo '</select></label>';
    };
    echo '<div class="wrap mf-orders"><h1>'.esc_html(tr(__('Marsa · Checkout fields','marsa-core'),'مرسى · حقول الدفع')).'</h1>';
    if(( null !== marsa_core_view_arg( 'marsa_saved', null ) ))echo '<div class="notice notice-success"><p>'.esc_html(tr(__('Settings saved.','marsa-core'),'تم الحفظ.')).'</p></div>';
    summary_panel();
    echo '<p>'.esc_html(tr(__('Activate selected overrides. Lower priority numbers appear first in their group. Country and gateway requirements still apply. Do not collect payment credentials.','marsa-core'),'فعّل الحقول المطلوبة للتعديل. يظهر الرقم الأقل أولًا داخل المجموعة. تظل متطلبات البلد وبوابة الدفع سارية. لا تجمع بيانات البطاقات.')).'</p>';
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="marsa_checkout_layout">';
    wp_nonce_field(OPTION);
    echo '<p><label><input type="checkbox" name="marsa_express" value="yes" '.checked('yes',get_option('marsa_express'),false).'> '.esc_html(tr(__('Restore a missing WooCommerce Express Checkout block on the storefront. Requires an active compatible gateway.','marsa-core'),'إظهار كتلة الدفع السريع المفقودة في واجهة الدفع بالكتل. تتطلب بوابة متوافقة مفعّلة.')).'</label></p>';
    foreach([true,false] as $extra){
        echo '<h2>'.esc_html($extra?tr(__('Additional order information','marsa-core'),'معلومات إضافية للطلب'):tr(__('Standard fields','marsa-core'),'الحقول الأساسية')).'</h2><div class="mf-order-grid">';
        foreach($fields as $key=>$caption){
            if($extra===isset($native[$key]))continue;
            $s=$saved[$key]??[];$n='layout['.$key.']';
            echo '<details><summary>'.esc_html($caption).(isset($saved[$key])?' ● '.esc_html($s['label']??''):'').'</summary><div>';
            foreach(['enabled'=>tr(__('Enable','marsa-core'),'تفعيل'),'required'=>tr(__('Require a value','marsa-core'),'إلزامي')] as $prop=>$text)
                echo '<label><input type="checkbox" name="'.esc_attr($n.'['.$prop.']').'" value="1" '.checked($prop==='enabled'?isset($saved[$key]):!empty($s[$prop]),true,false).'> '.esc_html($text).'</label>';
            foreach(['label'=>tr(__('Label','marsa-core'),'العنوان'),'placeholder'=>tr(__('Hint','marsa-core'),'نص توضيحي'),'priority'=>tr(__('Priority','marsa-core'),'الترتيب')] as $prop=>$text)
                echo '<label>'.esc_html($text).'<input type="'.($prop==='priority'?'number" min="1" max="999':'text" maxlength="100').'" name="'.esc_attr($n.'['.$prop.']').'" value="'.esc_attr($s[$prop]??'').'"></label>';
            $select($n.'[width]',widths(),$s['width']??'',tr(__('Width','marsa-core'),'العرض'));
            if($extra){
                $select($n.'[target]',targets(),$s['target']??'classic',tr(__('Display in','marsa-core'),'مكان العرض'));
                echo '<label><input type="checkbox" name="'.esc_attr($n.'[confirm]').'" value="1" '.checked(!empty($s['confirm']),true,false).'> '.esc_html(tr(__('Show in block order confirmation','marsa-core'),'عرض في تأكيد طلب الكتلة')).'</label>';
                $select($n.'[type]',types(),$s['type']??'text',tr(__('Field type','marsa-core'),'نوع الحقل'));
                echo '<label>'.esc_html(tr(__('Dropdown choices, one per line','marsa-core'),'خيارات القائمة، كل خيار في سطر')).'<textarea rows="4" name="'.esc_attr($n.'[choices]').'">'.esc_textarea(implode("\n",array_slice($s['options']??[],1))).'</textarea></label>';
            }
            echo '</div></details>';
        }
        echo '</div>';
    }
    echo '<input type="hidden" name="complete" value="1">';
    submit_button();echo '</form></div>';
}
add_action('admin_menu',static function(){
    $hook=add_submenu_page('woocommerce',tr(__('Checkout fields','marsa-core'),'حقول الدفع'),tr(__('Marsa · Checkout fields','marsa-core'),'مرسى · حقول الدفع'),'manage_woocommerce','marsa-checkout-fields',__NAMESPACE__.'\\editor');
    if($hook)add_action('load-'.$hook,static function(){wp_enqueue_style('marsa-order-fields',MARSA_CORE_URL.'assets/order-fields.css',[],'1.0.0-blocks');});
},90);
add_action('admin_post_marsa_checkout_layout',static function(){
    if(!current_user_can('manage_woocommerce'))wp_die('403');
    check_admin_referer(OPTION);
    if(empty($_POST['complete']))wp_die(esc_html(tr(__('Incomplete request.','marsa-core'),'لم تصل كل البيانات.')));
    $clean=clean(map_deep( (array) wp_unslash($_POST['layout']??[]), 'sanitize_textarea_field' ));
    if(is_wp_error($clean))wp_die(esc_html($clean->get_error_message()),'',['back_link'=>true]);
    update_option(OPTION,$clean,false);
    update_option('marsa_express',empty($_POST['marsa_express'])?'no':'yes',false);
    wp_safe_redirect(admin_url('admin.php?page=marsa-checkout-fields&marsa_saved=1'));exit;
});
add_filter('woocommerce_checkout_fields',static function($fields){
    foreach(get_option(OPTION,[]) as $key=>$data){
        if(($data['target']??'')==='blocks')continue;
        unset($data['target'],$data['confirm']);
        $extra=strpos($key,'marsa_order_')===0;
        $group=$extra?'order':explode('_',$key)[0];
        if(!$extra&&!isset($fields[$group][$key]))continue;
        if($extra){
            $fields[$group][$key]=['class'=>['form-row-wide'],'priority'=>120+(int)substr($key,-1),'required'=>false];
            if(isset($data['options']))$data['options']['']=tr(__('Select','marsa-core'),'اختر');
            if(in_array($data['type'],['text','textarea'],true))$data['maxlength']=($data['type']==='text'?180:1000);
        }
        if(isset($data['width'])){
            $classes=array_diff((array)($fields[$group][$key]['class']??[]),['form-row-first','form-row-last','form-row-wide']);
            $classes[]='form-row-'.$data['width'];$data['class']=array_values($classes);unset($data['width']);
        }
        $fields[$group][$key]=array_replace($fields[$group][$key],$data);
    }
    return $fields;
},50);
function answers($data){
    $result=[];
    foreach(get_option(OPTION,[]) as $key=>$field){
        if(strpos($key,'marsa_order_')!==0||($field['target']??'')==='blocks')continue;
        $value=$data[$key]??'';
        if(!is_scalar($value))return new \WP_Error($key,tr(__('Invalid value','marsa-core'),'قيمة غير صالحة').' · '.$field['label']);
        $type=$field['type'];
        $value=trim((string)$value);
        if($value==='')continue; // WooCommerce validates required fields.
        if(in_array($type,['email','tel','number'],true)&&!block_value($field,$value))return new \WP_Error($key,tr(__('Check this field','marsa-core'),'راجع الحقل').' · '.$field['label']);
        if($type==='date')$value=valid_day($value)?$value:'';
        elseif($type==='select')$value=$field['options'][$value]??'';
        elseif($type==='checkbox')$value=$value==='1'?tr(__('Yes','marsa-core'),'نعم'):'';
        else $value=$type==='textarea'?sanitize_textarea_field($value):sanitize_text_field($value);
        if($value===''||mb_strlen($value)>($type==='textarea'?1000:180))return new \WP_Error($key,tr(__('Check this field','marsa-core'),'راجع الحقل').' · '.$field['label']);
        $result[$key]=['label'=>$field['label'],'value'=>$value];
    }
    return $result;
}
add_action('woocommerce_after_checkout_validation',static function($data,$errors){
    $answer=answers($data);
    if(is_wp_error($answer))$errors->add($answer->get_error_code(),esc_html($answer->get_error_message()));
},20,2);
add_action('woocommerce_checkout_create_order',static function($order,$data){
    $result=answers($data);
    if(is_wp_error($result))throw new \Exception(esc_html($result->get_error_message()));
    if($result)$order->update_meta_data(EXTRA_KEY,$result);
    else $order->delete_meta_data(EXTRA_KEY);
},20,2);
add_action('woocommerce_admin_order_data_after_billing_address',static function($order){
    if(!current_user_can('edit_shop_order',$order->get_id())&&!current_user_can('manage_woocommerce'))return;
    foreach((array)$order->get_meta(EXTRA_KEY) as $row)if(isset($row['label'],$row['value']))
        echo '<p><strong>'.esc_html($row['label']).'</strong><br>'.nl2br(esc_html($row['value'])).'</p>';
});

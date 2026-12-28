<?php
namespace Marsa\Desk;
defined('ABSPATH')||exit;

function slots(){
    return [
        'header'=>tr(__('Header','marsa-core'),'الهيدر'),'intro'=>tr(__('Intro','marsa-core'),'المقدمة'),'after'=>tr(__('After content','marsa-core'),'بعد المحتوى'),'footer'=>tr(__('Footer','marsa-core'),'الفوتر'),
        'summary'=>tr(__('Product summary','marsa-core'),'ملخص المنتج'),'heading'=>tr(__('After page heading','marsa-core'),'بعد عنوان الصفحة'),
        'loop'=>tr(__('Before product grid','marsa-core'),'قبل شبكة المنتجات'),'buy'=>tr(__('Before add to cart','marsa-core'),'قبل نموذج الشراء'),
        'product_end'=>tr(__('After product summary','marsa-core'),'بعد ملخص المنتج'),'cart_top'=>tr(__('Above classic cart','marsa-core'),'أعلى السلة التقليدية'),
        'pay_top'=>tr(__('Before classic checkout','marsa-core'),'قبل نموذج الدفع التقليدي'),'thanks'=>tr(__('Order received','marsa-core'),'استلام الطلب'),
        'dashboard'=>tr(__('Account dashboard','marsa-core'),'لوحة حساب العميل')
    ];
}
function priorities_ui($docs,$items){
    $templates=[0=>tr(__('Unused','marsa-core'),'غير مستخدم')];
    foreach($docs as $doc)$templates[$doc->ID]=$doc->post_title.' #'.$doc->ID;
    echo '<h3>'.esc_html(tr(__('Priority templates','marsa-core'),'القوالب ذات الأولوية')).'</h3><p>'.esc_html(tr(__('First match per location wins before the defaults below. Dates follow site time. Separate page caches by audience and device.','marsa-core'),'تُطبّق أول قاعدة مطابقة لكل موضع قبل الإعدادات العامة أدناه. التواريخ بتوقيت الموقع. افصل الكاش حسب الجهاز والزوار.')).'</p>';
    for($i=0;$i<10;$i++){
        $r=$items[$i]??[];$key='marsa_place['.$i.']';
        echo '<details><summary>'.esc_html(($i+1).' · '.($templates[$r['id']??0]??'').'   '.(slots()[$r['slot']??'']??'')).'</summary><div class="md-grid">';
        $options=[
            'id'=>[tr(__('Template','marsa-core'),'القالب'),$templates],
            'view'=>[tr(__('Page type','marsa-core'),'نوع الصفحة'),['all'=>tr(__('All','marsa-core'),'الكل')]+views()],
            'slot'=>[tr(__('Location','marsa-core'),'الموضع'),slots()],
            'audience'=>[tr(__('Audience','marsa-core'),'الجمهور'),['all'=>tr(__('All','marsa-core'),'الكل'),'guest'=>tr(__('Guests','marsa-core'),'زائر'),'member'=>tr(__('Members','marsa-core'),'مسجل')]],
            'device'=>[tr(__('Device','marsa-core'),'الجهاز'),['all'=>tr(__('All','marsa-core'),'الكل'),'mobile'=>tr(__('Phone and tablet','marsa-core'),'هاتف وتابلت'),'desktop'=>tr(__('Desktop','marsa-core'),'كمبيوتر')]],
            'lang'=>[tr(__('Language','marsa-core'),'اللغة'),['all'=>tr(__('All','marsa-core'),'الكل'),'ar'=>'العربية','en'=>'English']]
        ];
        foreach($options as $field=>[$title,$options_list]){
            echo '<label>'.esc_html($title).'<select name="'.esc_attr($key.'['.$field.']').'">';
            foreach($options_list as $value=>$text)echo '<option value="'.esc_attr($value).'" '.selected($r[$field]??'',(string)$value,false).'>'.esc_html($text).'</option>';
            echo '</select></label>';
        }
        foreach(['ids'=>tr(__('Include IDs','marsa-core'),'تضمين أرقام'),'except'=>tr(__('Exclude IDs','marsa-core'),'استبعاد أرقام'),'terms'=>tr(__('Category IDs','marsa-core'),'أرقام التصنيفات'),'from'=>tr(__('From','marsa-core'),'من تاريخ'),'until'=>tr(__('Through','marsa-core'),'حتى تاريخ')] as $field=>$title){
            $date=in_array($field,['from','until'],true);
            echo '<label>'.esc_html($title).'<input type="'.($date?'date':'text').'" name="'.esc_attr($key.'['.$field.']').'" value="'.esc_attr($date?($r[$field]??''):implode(',',$r[$field]??[])).'"></label>';
        }
        echo '</div></details>';
    }
    echo '<h3>'.esc_html(tr(__('Default layouts','marsa-core'),'التخطيطات الافتراضية')).'</h3>';
}
function priorities_clean($raw){
    $rows=[];
    foreach(array_slice((array)$raw,0,10,true) as $i=>$r){
        if(!is_array($r)||!allowed(absint($r['id']??0))||!isset(slots()[$r['slot']??'']))continue;
        $row=['id'=>absint($r['id']),'slot'=>$r['slot']];
        foreach(['view'=>array_merge(['all'],array_keys(views())),'audience'=>['all','guest','member'],'device'=>['all','mobile','desktop'],'lang'=>['all','ar','en']] as $field=>$values){
            if(!in_array($r[$field]??'all',$values,true))continue 2;
            $row[$field]=$r[$field]??'all';
        }
        foreach(['from','until'] as $field){
            $s=$r[$field]??'';
            if($s && (!is_string($s)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$s)||gmdate('Y-m-d',strtotime($s.' UTC'))!==$s))continue 2;
            $row[$field]=$s;
        }
        foreach(['ids','except','terms'] as $field){
            $s=trim((string)($r[$field]??''));
            $row[$field]=array_values(array_filter(array_map('absint',preg_split('/[,،\s]+/u',substr($s,0,450)))));
            if($s!==''&&!$row[$field])continue 2;
        }
        $rows[(int)$i]=$row;
    }
    return $rows;
}
function priority_template($rows,$slot){
    $today=current_time('Y-m-d');$view=context();$lang=substr(get_locale(),0,2);
    foreach($rows as $row){
        if(($row['slot']??'')!==$slot||!allowed($row['id']??0))continue;
        if(!in_array($row['view'],['all',$view],true)||!in_array($row['lang'],['all',$lang],true))continue;
        if(($row['from']&&$row['from']>$today)||($row['until']&&$row['until']<$today))continue;
        if(!in_array($row['audience'],['all',is_user_logged_in()?'member':'guest'],true)||!in_array($row['device'],['all',wp_is_mobile()?'mobile':'desktop'],true))continue;
        $id=(int)get_queried_object_id();
        if(($row['ids']&&!in_array($id,$row['ids'],true))||in_array($id,$row['except'],true))continue;
        if($row['terms']&&!(is_singular()?has_term($row['terms'],is_singular('product')?'product_cat':'category',$id):((is_tax()||is_category()||is_tag())&&in_array($id,$row['terms'],true))))continue;
        return $row['id'];
    }
    return 0;
}
(static function () {
foreach(['marsa_after_page_heading'=>'heading','woocommerce_before_shop_loop'=>'loop','woocommerce_before_add_to_cart_form'=>'buy','woocommerce_after_single_product_summary'=>'product_end','woocommerce_before_cart'=>'cart_top','woocommerce_before_checkout_form'=>'pay_top','woocommerce_thankyou'=>'thanks','woocommerce_account_dashboard'=>'dashboard'] as $hook=>$position){
    add_action($hook,static function()use($position){if(get_template()==='marsa')output($position);},7,0);
}
})();
add_action('elementor/widgets/register',static function($manager){
    require_once __DIR__.'/nested.php';
    $manager->register(new Nested());
});

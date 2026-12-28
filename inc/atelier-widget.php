<?php
namespace Marsa\Atelier;
defined('ABSPATH')||exit;
use Elementor\Controls_Manager as C;
use function Marsa\Desk\tr;
class Element extends \Elementor\Widget_Base{
    private $kind;
    public function __construct($data=[],$args=null,$kind=''){
        $this->kind=$kind?:substr($data['widgetType']??'',9);
        parent::__construct($data,$args);
    }
    public function get_name(){return 'marsa-at-'.$this->kind;}
    public function get_title(){return marsa_core_widget_brand() . ' · '.(catalog()[$this->kind]??'');}
    public function get_icon(){return ['visual'=>'eicon-gallery-grid','store'=>'eicon-woocommerce','context'=>'eicon-database'][family($this->kind)];}
    public function get_categories(){return ['marsa-elements'];}
    public function get_style_depends(){return ['marsa-atelier'];}
    public function get_script_depends(){return ['marsa-atelier'];}
    public function show_in_panel(){return marsa_core_in_panel($this->get_name());}
    protected function is_dynamic_content():bool{return true;}
    protected function register_controls(){
        $k=$this->kind;$visual=family($k)==='visual';
        $this->start_controls_section('mx_content',['label'=>$this->get_title()]);
        if($k==='fragment'){
            $this->add_control('part',['type'=>C::SELECT,'label'=>tr(__('WooCommerce section','marsa-core'),'جزء ووكومرس'),'options'=>['headline'=>tr(__('Product title','marsa-core'),'عنوان المنتج'),'amount'=>tr(__('Price','marsa-core'),'السعر'),'stars'=>tr(__('Rating','marsa-core'),'التقييم'),'excerpt'=>tr(__('Short description','marsa-core'),'وصف قصير'),'meta'=>tr(__('Metadata','marsa-core'),'بيانات المنتج')],'default'=>'headline']);
            $this->end_controls_section();return;
        }
        if($k==='native'){
            $this->add_control('guide',['type'=>C::RAW_HTML,'raw'=>esc_html(tr(__('Use once in a Marsa Desk intro template. The current page or shop is inserted here.','marsa-core'),'ضعه مرة واحدة في قالب المقدمة داخل Marsa Desk لعرض محتوى الصفحة أو المتجر في هذا الموضع.'))]);
            $this->end_controls_section();return;
        }
        $this->add_control('title',['type'=>C::TEXT,'label'=>tr(__('Heading','marsa-core'),'العنوان'),'dynamic'=>['active'=>true],'default'=>$visual?catalog()[$k]:'']);
        if($visual){
            $single=in_array($k,['outline','mask','gradient','reveal'],true);
            if($single){
                $this->add_control('picture',['type'=>C::MEDIA,'label'=>tr(__('Image','marsa-core'),'الصورة'),'dynamic'=>['active'=>true]]);
                $this->add_control('caption',['type'=>C::TEXTAREA,'label'=>tr(__('Caption','marsa-core'),'التعليق'),'dynamic'=>['active'=>true]]);
            }else{
                $row=new \Elementor\Repeater();
                $row->add_control('name',['label'=>tr(__('Title','marsa-core'),'العنوان'),'type'=>C::TEXT,'dynamic'=>['active'=>true]]);
                $row->add_control('tag',['label'=>tr(__('Category / label','marsa-core'),'التصنيف أو الشارة'),'type'=>C::TEXT]);
                $row->add_control('body',['label'=>tr(__('Description','marsa-core'),'الوصف'),'type'=>C::TEXTAREA,'dynamic'=>['active'=>true]]);
                if($k==='calc')$row->add_control('amount',['label'=>tr(__('Unit price','marsa-core'),'سعر الوحدة'),'type'=>C::NUMBER,'min'=>0,'step'=>0.01,'default'=>100]);
                else $row->add_control('picture',['label'=>tr(__('Image','marsa-core'),'الصورة'),'type'=>C::MEDIA,'dynamic'=>['active'=>true]]);
                $row->add_control('cta',['label'=>tr(__('Button label','marsa-core'),'نص الزر'),'type'=>C::TEXT]);
                $row->add_control('link',['label'=>tr(__('Link','marsa-core'),'الرابط'),'type'=>C::URL,'dynamic'=>['active'=>true]]);
                $samples=[];
                foreach([tr(__('Discover','marsa-core'),'اكتشف'),tr(__('Plan','marsa-core'),'خطط'),tr(__('Launch','marsa-core'),'انطلق')] as $i=>$value)$samples[]=['name'=>$value,'tag'=>'0'.($i+1),'amount'=>100+50*$i];
                $this->add_control('items',['type'=>C::REPEATER,'label'=>tr(__('Items','marsa-core'),'العناصر'),'fields'=>$row->get_controls(),'title_field'=>'{{{ name }}}','default'=>$samples]);
                if($k==='calc')$this->add_control('currency',['type'=>C::TEXT,'label'=>tr(__('Currency','marsa-core'),'العملة'),'default'=>'EGP']);
                if($k==='quote'){
                    $opts=[];
                    foreach(marsa_core_form_choices() as $ref=>$title)if(strpos($ref,'native/')===0)$opts[$ref]=$title;
                    $this->add_control('request_form',['type'=>C::SELECT,'label'=>tr(__('Request form','marsa-core'),'نموذج الطلب'),'options'=>[''=>'—']+$opts]);
                }
            }
        }else{
            if(in_array($k,['siblings','children','postlist','author','menu','cross','upsell'],true))$this->add_control('limit',['type'=>C::NUMBER,'min'=>1,'max'=>24,'label'=>tr(__('Limit','marsa-core'),'العدد'),'default'=>5]);
            if($k==='readtime')$this->add_control('speed',['type'=>C::NUMBER,'label'=>tr(__('Words per minute','marsa-core'),'كلمة في الدقيقة'),'default'=>210]);
            if($k==='menu'||$k==='postlist'){
                $opts=['0'=>'—'];foreach($k==='menu'?wp_get_nav_menus():get_categories() as $term)$opts[$term->term_id]=$term->name;
                $this->add_control($k==='menu'?'nav':'cat',['type'=>C::SELECT2,'label'=>tr(__('Source','marsa-core'),'المصدر'),'options'=>$opts]);
            }
            if($k==='field')$this->add_control('key',['type'=>C::SELECT,'label'=>tr(__('Allowed key','marsa-core'),'الحقل المسموح'),'options'=>array_combine((array)apply_filters('marsa_public_display_fields',[]),(array)apply_filters('marsa_public_display_fields',[]))?:[]]);
            $this->add_control('fallback',['type'=>C::TEXT,'label'=>tr(__('Empty state (blank hides)','marsa-core'),'النص البديل أو اتركه فارغًا للإخفاء')]);
        }
        $this->end_controls_section();
        $this->start_controls_section('mx_design',['label'=>tr(__('Appearance','marsa-core'),'المظهر'),'tab'=>C::TAB_STYLE]);
        $this->add_control('skin',['type'=>C::SELECT,'label'=>tr(__('Preset','marsa-core'),'نمط التصميم'),'options'=>['clean'=>tr(__('Simple','marsa-core'),'بسيط'),'paper'=>tr(__('Paper','marsa-core'),'ورقي'),'solid'=>tr(__('Solid','marsa-core'),'داكن'),'line'=>tr(__('Outline','marsa-core'),'حدود')],'default'=>'paper']);
        $base='{{WRAPPER}} .mxa';
        foreach(['ink'=>tr(__('Text','marsa-core'),'النص'),'paper'=>tr(__('Surface','marsa-core'),'الخلفية'),'accent'=>tr(__('Highlight','marsa-core'),'التمييز'),'hover'=>tr(__('Hover','marsa-core'),'المرور')] as $key=>$name)$this->add_control($key,['type'=>C::COLOR,'label'=>$name,'selectors'=>[$base=>'--mx-'.$key.':{{VALUE}};']]);
        foreach(['title'=>['.mxa-title',tr(__('Heading','marsa-core'),'العنوان')],'name'=>['.mx-name',tr(__('Item title','marsa-core'),'عنوان العنصر')],'body'=>['.mx-body',tr(__('Description','marsa-core'),'الوصف')],'tag'=>['.mx-tag',tr(__('Label','marsa-core'),'الشارة')],'link'=>['.mx-link',tr(__('Links','marsa-core'),'الروابط')]] as $key=>$item){
            $sel=$base.' '.$item[0];
            $this->add_group_control(\Elementor\Group_Control_Typography::get_type(),['name'=>'mx_'.$key,'label'=>$item[1],'selector'=>$sel]);
            $this->add_control('tone_'.$key,['label'=>$item[1],'type'=>C::COLOR,'selectors'=>[$sel=>'color:{{VALUE}};']]);
        }
        $this->add_responsive_control('align',['type'=>C::SELECT,'label'=>tr(__('Align','marsa-core'),'المحاذاة'),'options'=>['start'=>__('Start','marsa-core'),'center'=>__('Center','marsa-core'),'end'=>__('End','marsa-core')],'selectors'=>[$base=>'text-align:{{VALUE}};']]);
        foreach(['gap'=>[tr(__('Gap','marsa-core'),'المسافات'),80],'radius'=>[tr(__('Radius','marsa-core'),'الحواف'),120],'height'=>[tr(__('Image height','marsa-core'),'ارتفاع الصورة'),720],'inset'=>[tr(__('Padding','marsa-core'),'الهوامش الداخلية'),100]] as $key=>$item)$this->add_responsive_control($key,['type'=>C::SLIDER,'label'=>$item[0],'range'=>['px'=>['min'=>0,'max'=>$item[1]]],'selectors'=>[$base=>'--mx-'.$key.':{{SIZE}}px;']]);
        $this->add_responsive_control('columns',['type'=>C::NUMBER,'label'=>tr(__('Grid columns','marsa-core'),'أعمدة الشبكة'),'min'=>1,'max'=>6,'selectors'=>[$base=>'--mx-cols:{{VALUE}};']]);
        $this->add_group_control(\Elementor\Group_Control_Border::get_type(),['name'=>'mx_frame','selector'=>$base.' .mx-card']);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(),['name'=>'mx_shadow','selector'=>$base.' .mx-card']);
        $this->end_controls_section();
    }
    protected function render(){
        $k=$this->kind;$s=$this->get_settings_for_display();$value='';
        if('fragment'===$k){
            if(\Elementor\Plugin::$instance->editor->is_edit_mode())echo '<div class="mx-placeholder">'.esc_html($this->get_title().' · '.($s['part']??'headline')).'</div>';
            else echo '<div data-marsa-product="'.esc_attr($s['part']??'headline').'"></div>';
            return;
        }
        if('native'===$k){
            if(\Elementor\Plugin::$instance->editor->is_edit_mode())echo '<div class="mx-placeholder">'.esc_html($this->get_title()).'</div>';
            else echo '<div data-marsa-native-area="1"></div>';
            return;
        }
        if('visual'!==family($k)){
            $value=dynamic_value($k,$s);
            if($value==='')$value=esc_html($s['fallback']??'');
            if($value===''&&!\Elementor\Plugin::$instance->editor->is_edit_mode())return;
            if($value==='')$value=esc_html($this->get_title());
        }
        $id='mx-'.$this->get_id().'-'.wp_unique_id();
        echo '<section class="mxa mx-'.esc_attr($k).' mx-'.esc_attr($s['skin']??'paper').'" data-mxa="'.esc_attr($k).'">';
        if(!empty($s['title']))echo '<h2 class="mxa-title">'.esc_html($s['title']).'</h2>';
        if(wp_kses_post( $value )!==''){echo '<div class="mx-card mx-body">'.wp_kses_post( $value ).'</div></section>';return;}
        if(!empty($s['picture']['url'])){
            $image=esc_url($s['picture']['url']);
            if($k==='mask')echo '<span class="mx-mask-src" hidden data-mask="'.esc_url($image).'"></span>';
            else echo '<img class="mx-cover" src="'.esc_url($image).'" loading="lazy" alt="'.esc_attr($s['caption']??'').'">';
        }
        if(!empty($s['caption']))echo '<p class="mx-body">'.esc_html($s['caption']).'</p>';
        $rows=$s['items']??[];
        if($rows){
            if(in_array($k,['branches','directory','downloads'],true))echo '<input type="search" class="mx-search" aria-label="'.esc_attr(tr(__('Search','marsa-core'),'بحث')).'" placeholder="'.esc_attr(tr(__('Search…','marsa-core'),'بحث…')).'">';
            if(in_array($k,['showcase','hero','ticker','story'],true)){
                echo '<div class="mx-nav" hidden>';
                foreach($rows as $i=>$row)echo '<button type="button" aria-controls="'.esc_attr($id.'-'.$i).'">'.esc_html($row['name']??($i+1)).'</button>';
                echo '</div>';
            }
            echo '<div class="mx-list">';
            foreach($rows as $i=>$row){
                $name=$row['name']??'';$tag=$row['tag']??'';$pic=$row['picture']['url']??'';
                echo '<article class="mx-card elementor-repeater-item-'.esc_attr($row['_id']??'').'" id="'.esc_attr($id.'-'.$i).'">';
                if($pic)echo '<img class="mx-cover" src="'.esc_url($pic).'" alt="'.esc_attr($name).'" loading="lazy">';
                echo '<div class="mx-info">';
                if($tag!=='')echo '<span class="mx-tag">'.esc_html($tag).'</span>';
                echo '<h3 class="mx-name">'.esc_html($name).'</h3>';
                if($k==='people'||$k==='success')echo '<details><summary>'.esc_html(tr(__('Details','marsa-core'),'التفاصيل')).'</summary>';
                if(!empty($row['body']))echo '<p class="mx-body">'.nl2br(esc_html($row['body'])).'</p>';
                if($k==='people'||$k==='success')echo '</details>';
                if($k==='steps')echo '<label><input type="checkbox"> '.esc_html(tr(__('Done','marsa-core'),'تم')).'</label>';
                if($k==='calc'){
                    $price=max(0,(float)($row['amount']??0));
                    echo '<label>'.esc_html($price.' '.($s['currency']??'')).' × <input type="number" step="1" min="0" max="100000" value="0" aria-label="'.esc_attr($name).'" data-amount="'.esc_attr($price).'"></label>';
                }
                if(!empty($row['link']['url'])){
                    $this->add_link_attributes('mx_'.$i,$row['link']);$this->add_render_attribute('mx_'.$i,'class','mx-link');
                    { echo '<a '; $this->print_render_attribute_string('mx_'.$i); echo '>'.esc_html(($row['cta']??'')?:$name).' ↗︎</a>'; }
                }
                echo '</div></article>';
            }
            echo '</div><output aria-live="polite"></output>';
            if('quote'===$k&&!empty($s['request_form']))echo wp_kses(marsa_core_embed($s['request_form']),marsa_core_allowed_html());
            if('calc'===$k)echo '<span class="mx-unit">'.esc_html($s['currency']??'').'</span>';
        }
        echo '</section>';
    }
}

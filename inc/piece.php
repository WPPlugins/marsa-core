<?php
defined( 'ABSPATH' ) || exit;
use Elementor\Controls_Manager as MP;
class Marsa_Piece extends \Elementor\Widget_Base {
    private $kind;
    public function __construct( $data = array(), $args = null, $kind = '' ) {
        $key = $kind ?: preg_replace( '/^marsa-piece-/', '', $data['widgetType'] ?? '' );
        $this->kind = isset( marsa_piece_types()[ $key ] ) ? $key : 'title';
        parent::__construct( $data, $args );
    }
    public function get_name() { return 'marsa-piece-' . $this->kind; }
    public function get_title() { return marsa_core_widget_brand() . ' · ' . marsa_piece_types()[ $this->kind ]; }
    public function get_categories() { return array( 'marsa-elements' ); }
    public function show_in_panel() { return marsa_core_in_panel( $this->get_name() ); }
    public function get_script_depends() { return array( 'marsa-chapters' ); }
    public function get_style_depends() { return array( 'marsa-pieces' ); }
    public function get_icon() {
        return 'eicon-' . array( 'title'=>'heading','copy'=>'text','image'=>'image','brand'=>'site-logo','action'=>'button','badge'=>'icon-box','faq'=>'accordion' )[ $this->kind ];
    }
    private function t( $text, $ar ) { return \Marsa\Desk\tr( $text, $ar ); }
    private function select( $id, $name, $options, $default ) {
        $this->add_control( $id, array('type'=>MP::SELECT,'label'=>$name,'options'=>$options,'default'=>$default) );
    }
    private function slider( $key, $label, $min, $max, $selectors ) {
        $this->add_responsive_control( $key, array( 'type'=>MP::SLIDER, 'label'=>$label, 'range'=>array('px'=>array('min'=>$min,'max'=>$max)), 'selectors'=>$selectors ) );
    }
    protected function is_dynamic_content():bool{return true;}
    private function fields($k){
        $t=[$this,'t'];
        $this->start_controls_section('mp_connect',['label'=>$t(__('Dynamic sources','marsa-core'),'مصادر المحتوى')]);
        $manual=[''=>$t(__('Use manual content','marsa-core'),'استخدم المحتوى المكتوب')];
        if(in_array($k,['image','brand'],true)){
            $this->select('mp_source',$t(__('Image source','marsa-core'),'مصدر الصورة'),$manual+['thumbnail'=>$t(__('Featured image','marsa-core'),'الصورة البارزة'),'logo'=>$t(__('Site logo','marsa-core'),'شعار الموقع')],'');
        }else{
            $this->select('mp_source',$t(__('Text source','marsa-core'),'مصدر النص'),$manual+['site'=>$t(__('Site title','marsa-core'),'اسم الموقع'),'tagline'=>$t(__('Site description','marsa-core'),'وصف الموقع'),'title'=>$t(__('Current title','marsa-core'),'عنوان الصفحة'),'summary'=>$t(__('Manual excerpt','marsa-core'),'المقتطف المكتوب'),'author'=>$t(__('Author','marsa-core'),'الكاتب'),'date'=>$t(__('Publication date','marsa-core'),'تاريخ النشر'),'category'=>$t(__('First category','marsa-core'),'أول تصنيف'),'price'=>$t(__('Product price','marsa-core'),'سعر المنتج')],'');
            foreach(['before'=>[__('Prefix','marsa-core'),'نص قبله'],'after'=>[__('Suffix','marsa-core'),'نص بعده']] as $edge=>$title)$this->add_control('mp_'.$edge,['type'=>MP::TEXT,'label'=>$t(...$title),'condition'=>['mp_source!'=>'']]);
        }
        if(in_array($k,['title','action','image','brand'],true))$this->select('mp_destination',$t(__('Link source','marsa-core'),'مصدر الرابط'),$manual+['home'=>$t(__('Homepage','marsa-core'),'الرئيسية'),'current'=>$t(__('Current post','marsa-core'),'المقال الحالي'),'shop'=>$t(__('Shop','marsa-core'),'المتجر'),'cart'=>$t(__('Cart','marsa-core'),'السلة'),'account'=>$t(__('Customer account','marsa-core'),'حساب العميل')],'');
        $this->add_control('mp_note',['type'=>MP::RAW_HTML,'raw'=>esc_html($t(__('Unavailable data falls back to your manual fields.','marsa-core'),'عند غياب البيانات يظهر المحتوى اليدوي.'))]);
        $this->end_controls_section();
    }
    private function resolve($s){
        $id=(int)get_queried_object_id();
        if(!is_singular()||get_post_status($id)!=='publish'||post_password_required($id)||!is_post_publicly_viewable($id))$id=0;
        $value='';$attachment=0;
        switch($s['mp_source']??''){
            case 'site':$value=get_bloginfo('name');break;
            case 'tagline':$value=get_bloginfo('description');break;
            case 'logo':$attachment=absint(get_theme_mod('custom_logo'));break;
            case 'thumbnail':if($id)$attachment=get_post_thumbnail_id($id);break;
            case 'title':if($id)$value=get_the_title($id);break;
            case 'summary':if($id)$value=get_post_field('post_excerpt',$id,'raw');break;
            case 'date':if($id)$value=get_the_date('',$id);break;
            case 'author':if($id)$value=get_the_author_meta('display_name',(int)get_post_field('post_author',$id));break;
            case 'category':
                if($id){$terms=get_the_terms($id,get_post_type($id)==='product'?'product_cat':'category');if(is_array($terms)&&$terms)$value=$terms[0]->name;}
                break;
            case 'price':
                if($id&&get_post_type($id)==='product'&&function_exists('wc_get_product')&&($product=wc_get_product($id)))$value=$product->get_price_html();
                break;
        }
        if($attachment&&wp_attachment_is_image($attachment)){
            $s['image']=['id'=>$attachment,'url'=>wp_get_attachment_url($attachment)];
            $s['alt']=get_post_meta($attachment,'_wp_attachment_image_alt',true)?:($s['alt']??'');
        }
        if(is_string($value)&&trim($value)!=='')$s['text']=($s['mp_before']??'').html_entity_decode(wp_strip_all_tags($value),ENT_QUOTES|ENT_HTML5,'UTF-8').($s['mp_after']??'');
        $route=$s['mp_destination']??'';
        $target=$route==='home'?home_url('/'):(($route==='current'&&$id)?get_permalink($id):'');
        if(function_exists('wc_get_page_id')&&in_array($route,['shop','cart','account'],true)){
            $ref=wc_get_page_id($route==='account'?'myaccount':$route);
            if($ref>0&&get_post_status($ref)==='publish')$target=get_permalink($ref);
        }
        if($target)$s['link']=['url'=>$target];
        return $s;
    }
    private function fine_style($k){
        $t=[$this,'t'];$selector='{{WRAPPER}} .mp-wrap .mp-part';
        $this->start_controls_section('mp_fine',['label'=>$t(__('Details and states','marsa-core'),'التفاصيل والحالات'),'tab'=>MP::TAB_STYLE]);
        $this->add_responsive_control('mp_width',['type'=>MP::SLIDER,'label'=>$t(__('Maximum width','marsa-core'),'أقصى عرض'),'size_units'=>['%','px','em'],'range'=>['%'=>['min'=>5,'max'=>100],'px'=>['min'=>30,'max'=>1400],'em'=>['min'=>1,'max'=>90]],'selectors'=>[$selector=>'max-width:min(100%,{{SIZE}}{{UNIT}});']]);
        if(in_array($k,['action','badge'],true)){
            $this->slider('mp_icon_size',$t(__('Icon size','marsa-core'),'حجم الأيقونة'),8,90,[$selector.' .mp-mark'=>'width:{{SIZE}}px;height:{{SIZE}}px;']);
            $this->slider('mp_icon_gap',$t(__('Icon spacing','marsa-core'),'مسافة الأيقونة'),0,80,[$selector=>'gap:{{SIZE}}px;']);
            $this->add_control('mp_swap',['label'=>$t(__('Reverse icon position','marsa-core'),'عكس موضع الأيقونة'),'type'=>MP::SWITCHER,'selectors'=>[$selector=>'flex-direction:row-reverse;']]);
            $this->add_responsive_control('mp_stretch',['type'=>MP::SWITCHER,'label'=>$t(__('Stretch to fill','marsa-core'),'ملء العرض'),'selectors'=>[$selector=>'width:100%;']]);
        }
        if(in_array($k,['image','brand'],true)){
            $this->add_control('mp_filter',['label'=>$t(__('Image treatment','marsa-core'),'معالجة الصورة'),'type'=>MP::SELECT,'options'=>[''=>'—','grayscale(1)'=>$t(__('Monochrome','marsa-core'),'أبيض وأسود'),'sepia(.34)'=>$t(__('Warm','marsa-core'),'دافئ'),'contrast(1.16)'=>$t(__('Contrast','marsa-core'),'تباين')],'selectors'=>[$selector.' img'=>'filter:{{VALUE}};']]);
        }
        $this->start_controls_tabs('mp_states');
        foreach(['rest'=>['',__('Normal','marsa-core'),'عادي'],'over'=>[':is(:hover,:focus-visible,:focus-within)',__('Hover','marsa-core'),'تحويم'],'down'=>[':is(:active,[open],[aria-current=page])',__('Active','marsa-core'),'نشط']] as $key=>[$suffix,$en,$ar]){
            $this->start_controls_tab('mp_state_'.$key,['label'=>$t($en,$ar)]);
            $target=$selector.$suffix;
            if(!in_array($k,['image','brand'],true)){
                $this->add_control('mp_state_color_'.$key,['type'=>MP::COLOR,'label'=>$t(__('Text','marsa-core'),'النص'),'selectors'=>[$target=>'color:{{VALUE}};']]);
                $this->add_group_control(\Elementor\Group_Control_Background::get_type(),['name'=>'mp_fill_'.$key,'types'=>['classic','gradient'],'selector'=>$target]);
            }
            $this->add_control('mp_edge_'.$key,['type'=>MP::COLOR,'label'=>$t(__('Border color','marsa-core'),'لون الإطار'),'selectors'=>[$target=>'border-color:{{VALUE}};']]);
            $this->slider('mp_alpha_'.$key,$t(__('Opacity %','marsa-core'),'العتامة %'),10,100,[$target=>'opacity:calc({{SIZE}} / 100);']);
            $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(),['name'=>'mp_depth_'.$key,'selector'=>$target]);
            $this->end_controls_tab();
        }
        $this->end_controls_tabs();$this->end_controls_section();
    }
    protected function register_controls() {
        $k = $this->kind;
        $media = in_array( $k, array('brand','image'), true );
        $this->start_controls_section( 'piece_content', array( 'label'=>$this->get_title() ) );
        if ( $media ) {
            $this->add_control('image', array('type'=>MP::MEDIA, 'label'=>$this->t(__('Choose image','marsa-core'),'اختر الصورة')));
            $this->add_control('alt', array('type'=>MP::TEXT,'label'=>$this->t(__('Alternative text','marsa-core'),'النص البديل'),'label_block'=>true));
            if ( 'image' === $k ) {
                $this->select('shape',$this->t(__('Frame','marsa-core'),'الإطار'),array('flat'=>$this->t(__('Straight','marsa-core'),'مستقيم'),'arch'=>$this->t(__('Arch','marsa-core'),'قوس'),'oval'=>$this->t(__('Oval','marsa-core'),'بيضاوي'),'corner'=>$this->t(__('Corner','marsa-core'),'ركن دائري'),'soft'=>$this->t(__('Soft','marsa-core'),'ناعم')),'flat');
                $this->select('fit',$this->t(__('Fit','marsa-core'),'ملاءمة الصورة'),array('cover'=>$this->t(__('Crop','marsa-core'),'قصّ'),'contain'=>$this->t(__('Show full image','marsa-core'),'الصورة كاملة')),'cover');
            }
        } else {
            $this->add_control('text',array('type'=>'copy'===$k?MP::TEXTAREA:MP::TEXT,'label'=>'faq'===$k?$this->t(__('Question','marsa-core'),'السؤال'):$this->t(__('Text','marsa-core'),'النص'),'label_block'=>true,'default'=>marsa_piece_types()[$k],'dynamic'=>array('active'=>true)));
            if ('title'===$k) {
                $this->select('tag',$this->t(__('HTML tag','marsa-core'),'وسم العنوان'),array_combine(array('h1','h2','h3','h4','h5','h6'),array('H1','H2','H3','H4','H5','H6')),'h2');
            }
            if ('faq'===$k) {
                $this->add_control('answer',array('type'=>MP::TEXTAREA,'label'=>$this->t(__('Answer','marsa-core'),'الإجابة'),'default'=>$this->t(__('Your answer','marsa-core'),'اكتب إجابتك')));
                $this->add_control('open',array('type'=>MP::SWITCHER,'label'=>$this->t(__('Open initially','marsa-core'),'مفتوح عند التحميل')));
            }
            if ('action'===$k || 'badge'===$k) {
                $this->select('symbol',$this->t(__('Symbol','marsa-core'),'الرمز'),array('none'=>'—','arrow'=>'↗','dot'=>'●','sun'=>'✳','plus'=>'+','check'=>'✓','order'=>'◫','star'=>'✦','pin'=>'⌖','custom'=>$this->t(__('Icon library','marsa-core'),'مكتبة الأيقونات')),'action'===$k?'arrow':'dot');
                $this->add_control('custom_icon',array('type'=>MP::ICONS,'label'=>$this->t(__('Icon','marsa-core'),'الأيقونة'),'condition'=>array('symbol'=>'custom')));
                $this->select('finish',$this->t(__('Appearance','marsa-core'),'الشكل'),array('fill'=>$this->t(__('Solid','marsa-core'),'ممتلئ'),'line'=>$this->t(__('Outline','marsa-core'),'حد خارجي'),'plain'=>$this->t(__('Plain','marsa-core'),'بسيط'),'under'=>$this->t(__('Underline','marsa-core'),'خط سفلي')),'action'===$k?'fill':'plain');
            }
        }
        if (in_array($k,array('title','brand','action','image'),true)) {
            $this->add_control('link',array('type'=>MP::URL,'label'=>$this->t(__('Destination','marsa-core'),'الرابط'),'options'=>array('url','is_external','nofollow'),'dynamic'=>array('active'=>true)));
        }
        if('image'===$k)$this->add_control('priority',['type'=>MP::SWITCHER,'label'=>$this->t(__('Load above the fold','marsa-core'),'تحميل مبكر لصورة الواجهة')]);
        $this->end_controls_section();
        $this->fields($k);
        $this->start_controls_section('piece_style',array('label'=>$this->t(__('Appearance','marsa-core'),'المظهر'),'tab'=>MP::TAB_STYLE));
        $base='{{WRAPPER}} .mp-part';
        $this->add_responsive_control('align',array('type'=>MP::CHOOSE,'label'=>$this->t(__('Alignment','marsa-core'),'المحاذاة'),'options'=>array('left'=>array('title'=>'Left','icon'=>'eicon-text-align-left'),'center'=>array('title'=>__('Center','marsa-core'),'icon'=>'eicon-text-align-center'),'right'=>array('title'=>'Right','icon'=>'eicon-text-align-right')),'selectors'=>array('{{WRAPPER}} .mp-wrap'=>'text-align:{{VALUE}};')));
        if (!$media) {
            $this->add_group_control(\Elementor\Group_Control_Typography::get_type(),array('name'=>'type','selector'=>$base));
            foreach(array('ink'=>array('color',$this->t(__('Text','marsa-core'),'لون النص')),'paint'=>array('background-color',$this->t(__('Background','marsa-core'),'الخلفية')),'mark'=>array('--mp-mark',$this->t(__('Icon','marsa-core'),'لون الأيقونة'))) as $key=>$pair) {
                if ('mark'===$key && !in_array($k,array('badge','action','faq'),true))continue;
                $this->add_control($key,array('type'=>MP::COLOR,'label'=>$pair[1],'selectors'=>array($base=>$pair[0].':{{VALUE}};')));
            }
            if ('faq'===$k) {
                $this->add_group_control(\Elementor\Group_Control_Typography::get_type(),array('name'=>'answer_type','label'=>$this->t(__('Answer','marsa-core'),'الإجابة'),'selector'=>$base.' .mp-answer'));
                $this->add_control('answer_color',array('type'=>MP::COLOR,'label'=>$this->t(__('Answer color','marsa-core'),'لون الإجابة'),'selectors'=>array($base.' .mp-answer'=>'color:{{VALUE}};')));
            }
            if ('action'===$k) {
                foreach (array('color'=>$this->t(__('Text on hover','marsa-core'),'النص عند المرور'),'background-color'=>$this->t(__('Fill on hover','marsa-core'),'الخلفية عند المرور')) as $property=>$label) {
                    $this->add_control('hover_'.str_replace('-','_',$property),array('type'=>MP::COLOR,'label'=>$label,'selectors'=>array($base.':hover'=>$property.':{{VALUE}};')));
                }
            }
        } elseif ('image'===$k) {
            $this->slider('height',$this->t(__('Height','marsa-core'),'الارتفاع'),60,1000,array($base.' img'=>'height:{{SIZE}}px;'));
            foreach(array('x'=>'X','y'=>'Y') as $a=>$label) $this->slider('focus_'.$a,$this->t(__('Focus ','marsa-core'),'نقطة التركيز ').$label,0,100,array($base=>'--mp-'.$a.':{{SIZE}}%;'));
        } else {
            $this->slider('size',$this->t(__('Logo width','marsa-core'),'عرض الشعار'),30,450,array($base=>'width:{{SIZE}}px;'));
        }
        $this->slider('round',$this->t(__('Corners','marsa-core'),'تدوير الحواف'),0,280,array($base=>'border-radius:{{SIZE}}px;'));
        $this->add_responsive_control('inset',array('type'=>MP::DIMENSIONS,'label'=>$this->t(__('Padding','marsa-core'),'المسافات الداخلية'),'selectors'=>array($base=>'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};')));
        $this->add_group_control(\Elementor\Group_Control_Border::get_type(),array('name'=>'frame','selector'=>$base));
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(),array('name'=>'elevation','selector'=>$base));
        $this->end_controls_section();
        $this->fine_style($k);
    }
    protected function render() {
        $s=$this->resolve($this->get_settings_for_display());
        $k=$this->kind;
        $tag='span';
        if('title'===$k)$tag=in_array($s['tag']??'',array('h1','h2','h3','h4','h5','h6'),true)?$s['tag']:'h2';
        if('copy'===$k)$tag='p';
        if('faq'===$k)$tag='details';
        $link=!empty($s['link']['url']) && in_array($k,array('title','image','brand','action'),true);
        if($link)$this->add_link_attributes('go',$s['link']);
        $cls='mp-part mp-'.$k.' mp-'.sanitize_html_class($s['finish']??'base').' mp-'.sanitize_html_class($s['shape']??'flat').' mp-'.sanitize_html_class($s['fit']??'cover');
        echo '<div class="mp-wrap">';
        if ($link && 'title'!==$k) {
            $tag='a';
            $this->add_render_attribute('go','class',$cls);
            { echo '<a '; $this->print_render_attribute_string('go'); echo '>'; }
        } else {
            echo '<'.tag_escape($tag).' class="'.esc_attr($cls).'"'.('faq'===$k&&'yes'===($s['open']??'')?' open':'').'>';
        }
        if ('title'===$k && $link) { echo '<a '; $this->print_render_attribute_string('go'); echo '>'; }
        $text=nl2br(esc_html($s['text']??''));
        if ('image'===$k || 'brand'===$k) {
            $image=$s['image']??array();
            $alt=trim($s['alt']??'');
            if (!empty($image['id']) && wp_attachment_is_image($image['id'])) {
                $attrs=$alt?['alt'=>$alt]:[];
                static $hero_rendered=false;
                if(!empty($s['priority']))$attrs+=['loading'=>'eager','fetchpriority'=>'high'];
                // On a native starter with an explicitly prioritised hero, defer subsequent photos.
                elseif('image'===$k && has_filter('wp_content_img_tag','Marsa\\Desk\\starter_image_priority') &&
                    !empty($hero_rendered))$attrs['loading']='lazy';
                if('image'===$k && !empty($s['priority']))$hero_rendered=true;
                echo wp_get_attachment_image(absint($image['id']),'full',false,$attrs);
            } elseif (!empty($image['url'])) {
                echo '<img src="'.esc_url($image['url']).'" alt="'.esc_attr($alt).'">';
            } elseif (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
                echo '<span class="mp-slot">'.esc_html($this->t(__('Choose image','marsa-core'),'اختر صورة')).'</span>';
            }
        } elseif ('faq'===$k) {
            echo '<summary>'.wp_kses_post($text).'</summary><div class="mp-answer">'.wp_kses_post( nl2br(esc_html($s['answer']??'')) ).'</div>';
        } else {
            if ('badge'!==$k) echo wp_kses_post($text);
            $sym=$s['symbol']??'none';
            if ('custom'===$sym && !empty($s['custom_icon']['value'])) {
                echo '<span class="mp-mark">';
                \Elementor\Icons_Manager::render_icon($s['custom_icon'],array('aria-hidden'=>'true'));
                echo '</span>';
            } elseif (in_array($sym,array('arrow','dot','sun','plus','check','order','star','pin'),true)) {
                $glyph=array('arrow'=>'M4 20 20 4M5 4h15v15','dot'=>'M6 12a6 6 0 1 0 12 0a6 6 0 1 0-12 0','sun'=>'M12 1v22M1 12h22M4 4l16 16M20 4 4 20','plus'=>'M12 3v18M3 12h18','check'=>'m3 12 6 6L21 5','order'=>'M4 7h16l1 14H3zM8 9V6a4 4 0 0 1 8 0v3','star'=>'M12 1Q13 11 23 12Q13 13 12 23Q11 13 1 12Q11 11 12 1Z','pin'=>'M12 22C8 18 4 14 4 10a8 8 0 1 1 16 0c0 4-4 8-8 12ZM9 10a3 3 0 1 0 6 0a3 3 0 1 0-6 0');
                echo '<svg aria-hidden="true" class="mp-mark mp-'.esc_attr($sym).'" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" fill="'.(in_array($sym,array('star','dot'),true)?'currentColor':'none').'"><path d="'.esc_attr($glyph[$sym]).'"/></svg>';
            }
            if ('badge'===$k)echo wp_kses_post($text);
        }
        if('title'===$k && $link)echo '</a>';
        echo '</'.tag_escape($tag).'></div>';
    }
}

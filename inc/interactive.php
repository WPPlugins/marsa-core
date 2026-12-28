<?php
namespace Marsa\Creative;
defined('ABSPATH')||exit;
use Elementor\Controls_Manager as C;
use function Marsa\Desk\tr;
class Interactive extends \Elementor\Widget_Base{
    private $kind;
    public function __construct($data=[],$args=null,$kind=''){
        $this->kind=$kind?:substr($data['widgetType']??'',8);
        parent::__construct($data,$args);
    }
    public function get_name(){return 'marsa-x-'.$this->kind;}
    public function get_title(){return marsa_core_widget_brand() . ' · '.(components()[$this->kind]??'');}
    public function get_categories(){return ['marsa-elements'];}
    public function get_icon(){return ['pdf'=>'eicon-document-file','compare'=>'eicon-image-before-after','stories'=>'eicon-play','loop'=>'eicon-posts-grid','mega'=>'eicon-menu-bar','booking'=>'eicon-calendar','popup'=>'eicon-popup'][$this->kind]??'eicon-nested-tabs';}
    public function show_in_panel(){return marsa_core_in_panel($this->get_name());}
    public function get_style_depends(){return $this->kind==='booking'?['marsa-interact','rqel-front']:['marsa-interact'];}
    public function get_script_depends(){return $this->kind==='booking'?['marsa-interact','rqel-front']:['marsa-interact'];}
    protected function is_dynamic_content():bool{return true;}
    protected function register_controls(){
        $k=$this->kind;
        $this->start_controls_section('parts',['label'=>$this->get_title()]);
        $this->add_control('heading',['label'=>tr(__('Title','marsa-core'),'العنوان'),'type'=>C::TEXT,'dynamic'=>['active'=>true]]);
        if(in_array($k,['pins','map','compare'],true)){
            $this->add_control('base',['type'=>C::MEDIA,'label'=>$k==='compare'?tr(__('Before','marsa-core'),'قبل'):tr(__('Background image','marsa-core'),'صورة الخلفية')]);
            $this->add_control('alt',['type'=>C::TEXT,'label'=>tr(__('Image description','marsa-core'),'وصف الصورة')]);
            if($k==='compare')$this->add_control('after',['type'=>C::MEDIA,'label'=>tr(__('After','marsa-core'),'بعد')]);
        }
        if($k==='pdf')$this->add_control('document',['type'=>C::MEDIA,'media_types'=>['application/pdf'],'label'=>tr(__('Local PDF','marsa-core'),'ملف PDF من المكتبة')]);
        if($k==='booking'){
            $forms=[''=>'—'];foreach(marsa_core_form_choices() as $id=>$title)if(strpos($id,'native/')===0)$forms[$id]=$title;
            $this->add_control('form',['type'=>C::SELECT,'options'=>$forms,'label'=>tr(__('Choose a request form with date and time fields','marsa-core'),'اختر نموذج طلب بحقول تاريخ ووقت')]);
            $this->add_control('notice',['type'=>C::TEXT,'label'=>tr(__('Notice','marsa-core'),'ملاحظة'),'default'=>tr(__('Your request needs confirmation from the team.','marsa-core'),'الموعد يتطلب تأكيدًا من الفريق.')]);
        }
        if($k==='loop'){
            $cats=[0=>tr(__('All categories','marsa-core'),'كل التصنيفات')];foreach(get_categories() as $term)$cats[$term->term_id]=$term->name;
            $this->add_control('category',['label'=>tr(__('Category','marsa-core'),'التصنيف'),'type'=>C::SELECT2,'options'=>$cats]);
            $this->add_control('count',['label'=>tr(__('Limit','marsa-core'),'العدد'),'type'=>C::NUMBER,'default'=>6,'min'=>1,'max'=>24]);
        }
        if(!in_array($k,['pdf','loop','compare','booking'],true)){
            $row=new \Elementor\Repeater();
            $row->add_control('caption',['type'=>C::TEXT,'label'=>tr(__('Label','marsa-core'),'الاسم'),'dynamic'=>['active'=>true]]);
            if($k!=='stories')$row->add_control('detail',['type'=>C::TEXTAREA,'label'=>tr(__('Explanation','marsa-core'),'الشرح'),'dynamic'=>['active'=>true]]);
            if(in_array($k,['panels','toggle','mega','popup'],true)){
                if(in_array($k,['mega','popup'],true))$row->add_control('button',['type'=>C::TEXT,'label'=>tr(__('Link label','marsa-core'),'نص الرابط')]);
                $templates=[0=>'—'];
                foreach(get_posts(['post_type'=>'elementor_library','post_status'=>'publish','has_password'=>false,'numberposts'=>150]) as $doc)$templates[$doc->ID]=$doc->post_title;
                $row->add_control('template',['type'=>C::SELECT2,'label'=>tr(__('Saved template','marsa-core'),'قالب محفوظ'),'options'=>$templates]);
            }
            if(in_array($k,['map','pins','near','mega','popup'],true))$row->add_control('url',['label'=>tr(__('Destination','marsa-core'),'الرابط'),'type'=>C::URL]);
            if($k==='stories'){
                $row->add_control('clip',['type'=>C::MEDIA,'media_types'=>['video'],'label'=>tr(__('Hosted video','marsa-core'),'فيديو محلي')]);
                $row->add_control('poster',['type'=>C::MEDIA,'label'=>tr(__('Cover','marsa-core'),'الغلاف')]);
            }
            if($k==='estimate'){
                $this->add_control('currency',['label'=>tr(__('Currency','marsa-core'),'العملة'),'type'=>C::TEXT]);
                $this->add_control('initial',['label'=>tr(__('Base fee','marsa-core'),'التكلفة الثابتة'),'type'=>C::NUMBER,'min'=>0,'default'=>0]);
            }
            $nums=['estimate'=>['cost'=>[__('Unit price','marsa-core'),'سعر الوحدة',0,999999,100],'min_qty'=>[__('Discount from','marsa-core'),'الخصم من كمية',1,10000,5],'percent'=>[__('Discount %','marsa-core'),'نسبة الخصم',0,100,10]],'near'=>['lat'=>[__('Latitude','marsa-core'),'دائرة العرض',-90,90,0],'lon'=>[__('Longitude','marsa-core'),'خط الطول',-180,180,0]],'pins'=>['x'=>[__('Left %','marsa-core'),'من اليسار',2,98,35],'y'=>[__('Top %','marsa-core'),'من الأعلى',2,98,45]]];
            foreach($nums[$k==='map'?'pins':$k]??[] as $key=>$v)$row->add_control($key,['type'=>C::NUMBER,'label'=>tr($v[0],$v[1]),'min'=>$v[2],'max'=>$v[3],'default'=>$v[4],'step'=>$k==='near'?0.000001:0.01]);
            $this->add_control('rows',['label'=>tr(__('Items','marsa-core'),'العناصر'),'type'=>C::REPEATER,'fields'=>$row->get_controls(),'title_field'=>'{{{caption}}}','default'=>[['caption'=>tr(__('First','marsa-core'),'الأول'),'x'=>35,'y'=>40],['caption'=>tr(__('Second','marsa-core'),'الثاني'),'x'=>68,'y'=>60]]]);
            if($k==='popup'){
                $this->add_control('trigger',['label'=>tr(__('Show on','marsa-core'),'عرض عند'),'type'=>C::SELECT,'default'=>'click','options'=>['click'=>tr(__('Click','marsa-core'),'الضغط'),'delay'=>tr(__('After delay','marsa-core'),'بعد انتظار'),'scroll'=>tr(__('Scroll percentage','marsa-core'),'نسبة التمرير'),'exit'=>tr(__('Pointer leaves at top','marsa-core'),'مغادرة المؤشر لأعلى')]]);
                $this->add_control('seconds',['label'=>tr(__('Delay, seconds','marsa-core'),'الانتظار بالثواني'),'type'=>C::NUMBER,'min'=>1,'max'=>300,'default'=>8]);
                $this->add_control('once',['label'=>tr(__('Auto open once per session','marsa-core'),'فتح تلقائي مرة في الجلسة'),'type'=>C::SWITCHER,'default'=>'yes']);
            }
        }
        $this->end_controls_section();
        $this->presentation($k);
        $this->start_controls_section('presentation',['label'=>tr(__('Layout','marsa-core'),'التخطيط'),'tab'=>C::TAB_STYLE]);
        $this->add_control('skin',['label'=>tr(__('Finish','marsa-core'),'المظهر'),'type'=>C::SELECT,'options'=>['soft'=>tr(__('Soft','marsa-core'),'ناعم'),'line'=>tr(__('Border','marsa-core'),'حدود'),'night'=>tr(__('Dark','marsa-core'),'داكن')],'default'=>'soft']);
        foreach(['ink'=>tr(__('Text','marsa-core'),'النص'),'brand'=>tr(__('Accent','marsa-core'),'التمييز'),'paper'=>tr(__('Panel','marsa-core'),'الخلفية')] as $id=>$label)
            $this->add_control($id,['label'=>$label,'type'=>C::COLOR,'selectors'=>['{{WRAPPER}} .mxi'=>'--mxi-'.$id.':{{VALUE}};']]);
        foreach(['space'=>tr(__('Gap','marsa-core'),'المسافة'),'round'=>tr(__('Radius','marsa-core'),'الاستدارة')] as $id=>$label)
            $this->add_responsive_control($id,['label'=>$label,'type'=>C::SLIDER,'selectors'=>['{{WRAPPER}} .mxi'=>'--mxi-'.$id.':{{SIZE}}px;']]);
        $this->end_controls_section();
    }
    private function presentation($k){
        if(!in_array($k,['mega','popup'],true))return;
        $this->start_controls_section('mx_behaviour',['label'=>tr(__('Opening and placement','marsa-core'),'الفتح والموضع')]);
        if($k==='mega'){
            $this->add_control('mx_open',['type'=>C::SELECT,'label'=>tr(__('Open with','marsa-core'),'طريقة الفتح'),'options'=>['click'=>tr(__('Click','marsa-core'),'ضغط'),'hover'=>tr(__('Hover or click','marsa-core'),'مرور أو ضغط')],'default'=>'click']);
            $this->add_control('mx_place',['type'=>C::SELECT,'label'=>tr(__('Menu layout','marsa-core'),'تنسيق القائمة'),'options'=>['flow'=>tr(__('Inline','marsa-core'),'داخل الصفحة'),'drop'=>tr(__('Drop down','marsa-core'),'منسدلة'),'side'=>tr(__('Side navigation','marsa-core'),'جانبية')],'default'=>'flow']);
            $this->add_control('mx_title',['type'=>C::SWITCHER,'label'=>tr(__('Hide repeated panel title','marsa-core'),'إخفاء عنوان اللوحة المكرر')]);
        }else{
            $this->add_control('mx_place',['type'=>C::SELECT,'label'=>tr(__('Position','marsa-core'),'موضع النافذة'),'default'=>'center','options'=>['center'=>tr(__('Centered','marsa-core'),'منتصف الشاشة'),'end'=>tr(__('Side sheet','marsa-core'),'شريط جانبي'),'bottom'=>tr(__('Bottom sheet','marsa-core'),'أسفل الشاشة')]]);
            $this->add_control('mx_who',['type'=>C::SELECT,'label'=>tr(__('Audience','marsa-core'),'الجمهور'),'default'=>'all','options'=>['all'=>tr(__('Everyone','marsa-core'),'الجميع'),'member'=>tr(__('Members','marsa-core'),'المسجلون'),'guest'=>tr(__('Visitors','marsa-core'),'الزوار')]]);
            $this->add_control('mx_ids',['type'=>C::TEXT,'label'=>tr(__('Show only on page IDs','marsa-core'),'تظهر في الصفحات بالأرقام'),'description'=>tr(__('Comma separated. Empty for all.','marsa-core'),'افصل بفاصلة واتركه فارغًا للجميع.')]);
            $this->add_control('mx_device',['type'=>C::SELECT,'label'=>tr(__('Automatic opening','marsa-core'),'الفتح التلقائي'),'options'=>['all'=>tr(__('All screens','marsa-core'),'كل الشاشات'),'wide'=>tr(__('Over 767 px','marsa-core'),'أكبر من ٧٦٧'),'small'=>tr(__('Up to 767 px','marsa-core'),'حتى ٧٦٧')],'default'=>'all']);
            $this->add_control('mx_percent',['type'=>C::SLIDER,'label'=>tr(__('Page scroll %','marsa-core'),'نسبة التمرير'),'range'=>['px'=>['min'=>5,'max'=>100]],'default'=>['size'=>50],'condition'=>['trigger'=>'scroll']]);
            $this->add_control('mx_outside',['type'=>C::SWITCHER,'label'=>tr(__('Dismiss on backdrop click','marsa-core'),'إغلاق عند الضغط على الخلفية'),'default'=>'yes']);
            $this->add_control('mx_period',['type'=>C::NUMBER,'min'=>0,'max'=>90,'default'=>0,'label'=>tr(__('Wait days before opening automatically again','marsa-core'),'عدد أيام الانتظار قبل إعادة الفتح التلقائي')]);
            $this->add_control('mx_warning',['type'=>C::RAW_HTML,'raw'=>esc_html(tr(__('Use only public templates. Separate page caches by login state.','marsa-core'),'استخدم قوالب عامة فقط. افصل الكاش حسب حالة الدخول.'))]);
        }
        $this->end_controls_section();
        $this->start_controls_section('mx_styles',['label'=>tr(__('Navigation and panels','marsa-core'),'الأزرار واللوحات'),'tab'=>C::TAB_STYLE]);
        $trigger='{{WRAPPER}} .mxi-'.$k.' .mxi-nav>.mxi-btn';$panel='{{WRAPPER}} .mxi-'.$k.' .mxi-list>.mxi-card';
        foreach(['key'=>[$trigger,tr(__('Button','marsa-core'),'الزر')],'title'=>[$panel.'>h3',tr(__('Panel title','marsa-core'),'عنوان اللوحة')],'body'=>[$panel.'>p',tr(__('Details','marsa-core'),'التفاصيل')]] as $name=>[$selector,$label]){
            $this->add_group_control(\Elementor\Group_Control_Typography::get_type(),['name'=>'mx_font_'.$name,'selector'=>$selector,'label'=>$label]);
        }
        $this->add_responsive_control('mx_panel_pad',['type'=>C::DIMENSIONS,'label'=>tr(__('Panel padding','marsa-core'),'حشو اللوحة'),'selectors'=>[$panel=>'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_responsive_control('mx_panel_width',['type'=>C::SLIDER,'label'=>tr(__('Panel width','marsa-core'),'عرض اللوحة'),'range'=>['px'=>['min'=>240,'max'=>1440]],'selectors'=>['{{WRAPPER}} .mxi-'.$k=>'--mx-panel:{{SIZE}}px;']]);
        $this->add_group_control(\Elementor\Group_Control_Border::get_type(),['name'=>'mx_panel_border','selector'=>$panel]);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(),['name'=>'mx_panel_shadow','selector'=>$panel]);
        if($k==='popup')$this->add_control('mx_dim',['type'=>C::COLOR,'label'=>tr(__('Backdrop','marsa-core'),'خلفية النافذة'),'selectors'=>[$panel.'::backdrop'=>'background-color:{{VALUE}};']]);
        $this->start_controls_tabs('mx_states');
        foreach(['base'=>['',tr(__('Normal','marsa-core'),'عادي')],'hover'=>[':is(:hover,:focus-visible)',tr(__('Hover','marsa-core'),'تحويم')],'on'=>['[aria-expanded=true]',tr(__('Active','marsa-core'),'نشط')]] as $name=>[$suffix,$label]){
            $this->start_controls_tab('mx_tab_'.$name,['label'=>$label]);
            $this->add_control('mx_tone_'.$name,['type'=>C::COLOR,'label'=>tr(__('Label','marsa-core'),'النص'),'selectors'=>[$trigger.$suffix=>'color:{{VALUE}};']]);
            $this->add_control('mx_bg_'.$name,['type'=>C::COLOR,'label'=>tr(__('Background','marsa-core'),'الخلفية'),'selectors'=>[$trigger.$suffix=>'background:{{VALUE}};']]);
            $this->end_controls_tab();
        }
        $this->end_controls_tabs();$this->end_controls_section();
    }
    private function media($image,$type='image'){
        $id=absint($image['id']??0);$mime=(string)get_post_mime_type($id);
        if(!$id||get_post_type($id)!=='attachment'||get_post_status($id)!=='inherit'&&get_post_status($id)!=='publish')return '';
        if($type==='pdf'?$mime!=='application/pdf':strpos($mime,$type.'/')!==0)return '';
        return esc_url(wp_get_attachment_url($id));
    }
    private function content($row){
        static $nested=false;
        echo '<p>'.nl2br(esc_html($row['detail']??'')).'</p>';
        $id=absint($row['template']??0);
        if(!$nested&&$id!==get_queried_object_id()&&\Marsa\Desk\allowed($id)){
            $nested=true;
            try{echo \Elementor\Plugin::$instance->frontend->get_builder_content_for_display($id,true);} // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Published template rendered by Elementor or WooCommerce. Filtering would break embedded widgets.
            finally{$nested=false;}
        }
    }
    protected function render(){
        $k=$this->kind;$s=$this->get_settings_for_display();$rows=$s['rows']??[];
        if($k==='popup'&&!\Elementor\Plugin::$instance->editor->is_edit_mode()){
            if(!in_array($s['mx_who']??'all',['all',is_user_logged_in()?'member':'guest'],true))return;
            $ids=trim((string)($s['mx_ids']??''));
            if($ids!==''&&(!is_singular()||!in_array((int)get_queried_object_id(),array_map('absint',preg_split('/[,،\s]+/u',$ids)),true)))return;
        }
        if($k==='toggle')$rows=array_slice($rows,0,2);
        $uid=wp_unique_id('mxi-');$heading=$s['heading']??'';
        echo '<section class="mxi mxi-'.esc_attr($k).' mxi-'.esc_attr($s['skin']??'soft').'" data-mxi="'.esc_attr($k).'" data-open="'.esc_attr($s['mx_open']??'click').'" data-place="'.esc_attr($s['mx_place']??'').'">';
        if($heading!=='')echo '<h2>'.esc_html($heading).'</h2>';
        if($k==='booking'){
            echo '<p>'.esc_html($s['notice']??'').'</p>';
            if(0===strpos($s['form']??'','native/'))echo wp_kses(marsa_core_embed($s['form']),marsa_core_allowed_html());
        }elseif($k==='pdf'){
            $url=$this->media($s['document']??[],'pdf');
            if($url)echo '<iframe loading="lazy" title="'.esc_attr($heading?:'PDF').'" src="'.esc_url($url).'"></iframe><a href="'.esc_url($url).'">'.esc_html(tr(__('Open PDF','marsa-core'),'فتح المستند')).'</a>';
            else echo '<p>'.esc_html(tr(__('Choose a PDF in the media library.','marsa-core'),'اختر ملف PDF من مكتبة الوسائط.')).'</p>';
        }elseif($k==='loop'){
            $posts=get_posts(['post_type'=>'post','numberposts'=>max(1,min(24,absint($s['count']??6))),'has_password'=>false,'cat'=>absint($s['category']??0),'suppress_filters'=>false]);
            echo '<div class="mxi-grid">';
            foreach($posts as $post)echo '<a class="mxi-card" href="'.esc_url(get_permalink($post)).'">'.get_the_post_thumbnail($post->ID,'medium_large').'<small>'.esc_html(get_the_date('',$post)).'</small><h3>'.esc_html(get_the_title($post)).'</h3></a>';
            echo '</div>';
        }elseif($k==='compare'){
            echo '<div class="mxi-board">';
            foreach(['base','after'] as $field)if($u=$this->media($s[$field]??[]))echo '<img class="mxi-'.esc_attr($field).'" loading="lazy" src="'.esc_url($u).'" alt="'.esc_attr(($s['alt']??'').' '.($field==='base'?tr(__('Before','marsa-core'),'قبل'):tr(__('After','marsa-core'),'بعد'))).'">';
            echo '</div><label>'.esc_html(tr(__('Before / After','marsa-core'),'قبل / بعد')).'<input type="range" dir="ltr" min="0" max="100" value="50"></label>';
        }else{
            $pins=in_array($k,['pins','map'],true);
            if($pins){
                echo '<div class="mxi-board">';
                if($src=$this->media($s['base']??[]))echo '<img src="'.esc_url($src).'" loading="lazy" alt="'.esc_attr($s['alt']??'').'">';
            }
            if($k==='near')echo '<button type="button" data-locate>'.esc_html(tr(__('Sort by distance using my location','marsa-core'),'ترتيب حسب المسافة باستخدام موقعي')).'</button><p role="status"></p>';
            if($k==='estimate')echo '<div data-price="'.esc_attr(max(0,(float)($s['initial']??0))).'">';
            if($k==='popup')echo '<div data-screen="'.esc_attr($s['mx_device']??'all').'" data-outside="'.esc_attr($s['mx_outside']??'').'" data-wait="'.absint( min(90,absint($s['mx_period']??0)) ).'" data-percent="'.absint( min(100,absint( max(5,absint($s['mx_percent']['size']??50)) )) ).'" data-trigger="'.esc_attr($s['trigger']??'click').'" data-key="'.esc_attr($this->get_id()).'" data-once="'.esc_attr($s['once']??'').'" data-delay="'.absint( min(300,absint( max(1,absint($s['seconds']??8)) )) ).'">';
            if(!in_array($k,['near','estimate'],true)){
                echo '<div class="mxi-nav">';
                foreach($rows as $i=>$r){
                    $pos=$pins?'left:'.min(98,max(2,(float)($r['x']??50))).'%;top:'.min(98,max(2,(float)($r['y']??50))).'%;':'';
                    echo '<button type="button" class="mxi-btn" data-pick="'.absint($i).'" style="'.esc_attr($pos).'" aria-controls="'.esc_attr($uid.'-'.$i).'" aria-label="'.esc_attr($r['caption']??'').'">';
                    if($k==='stories'&&($src=$this->media($r['poster']??[])))echo '<img alt="" src="'.esc_url($src).'" loading="lazy">';
                    echo esc_html($pins?($i+1):($r['caption']??'')).'</button>';
                }
                echo '</div>';
            }
            if($pins)echo '</div>';
            echo '<div class="mxi-list">';
            foreach($rows as $i=>$r){
                $tag=$k==='popup'?'dialog':'article';
                echo '<'.tag_escape( $tag ).' id="'.esc_attr($uid.'-'.$i).'" class="mxi-card" aria-label="'.esc_attr($r['caption']??'').'" data-pane="'.absint($i).'">';
                if($k==='popup')echo '<button type="button" data-close>'.esc_html(tr(__('Close','marsa-core'),'إغلاق')).' ×</button>';
                if($k!=='mega'||empty($s['mx_title']))echo '<h3>'.esc_html($r['caption']??'').'</h3>';
                if($k==='stories'){
                    if($src=esc_url( $this->media($r['clip']??[],'video') ))echo '<video playsinline preload="none" controls src="'.esc_url($src).'" poster="'.esc_url( $this->media($r['poster']??[]) ).'"></video>';
                }else $this->content($r);
                if($k==='estimate'){
                    echo '<label>'.esc_html(tr(__('Quantity','marsa-core'),'الكمية')).' <input type="number" min="0" max="10000" value="0" data-cost="'.esc_attr(max(0,(float)($r['cost']??0))).'" data-min="'.absint( max(1,absint($r['min_qty']??1)) ).'" data-rate="'.absint( min(100,absint($r['percent']??0)) ).'"></label>';
                }
                if($k==='near')echo '<b data-lat="'.esc_attr((float)($r['lat']??0)).'" data-lon="'.esc_attr((float)($r['lon']??0)).'"></b> ';
                if(!empty($r['url']['url']))echo '<a href="'.esc_url($r['url']['url']).'">'.esc_html(!empty($r['button'])?$r['button']:tr(__('View details','marsa-core'),'عرض التفاصيل')).' ↗</a>';
                echo '</'.tag_escape( $tag ).'>';
            }
            echo '</div>';
            if($k==='estimate')echo '<output aria-live="polite"></output> '.esc_html($s['currency']??'').'</div>';
            if($k==='popup')echo '</div>';
        }
        echo '</section>';
    }
}

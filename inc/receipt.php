<?php
/** A4 text receipts for selected answers. No remote requests or public upload paths. */
namespace Marsa\Receipt;
defined('ABSPATH') || exit;
use function Marsa\Desk\tr;

final class PDF {
    private $glyphs, $shapes, $used=[], $pages=[], $body='', $y=0;
    public function __construct(){
        [ $this->glyphs, $this->shapes ]=json_decode(file_get_contents(MARSA_CORE_DIR.'assets/receipt/glyphs.json'),true);
    }

    private static function codepoint($char) {
        $bytes = array_values(unpack('C*', $char));
        $length = count($bytes);
        if (1 === $length) return $bytes[0];
        if ($length < 2 || $length > 4) return 0xfffd;
        $value = $bytes[0] & (0x7f >> $length);
        for ($i = 1; $i < $length; $i++) {
            $value = ($value << 6) | ($bytes[$i] & 63);
        }
        return $value;
    }
    private static function character($code) {
        return html_entity_decode('&#'.absint($code).';', ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    // Join common Arabic letters before reordering visual runs. Keep numbers, dates and Latin words intact.
    private function visual($s){
        $s=preg_replace('/[\x{064b}-\x{065f}\x{200b}-\x{200f}\x{202a}-\x{202e}]/u','',$s);
        $chars=mb_str_split($s);
        $codes=array_map(static function($c){return self::codepoint($c);},$chars);
        foreach($codes as $i=>$n){
            if(!isset($this->shapes[$n]))continue;
            $shape=$this->shapes[$n];
            $prev=isset($this->shapes[$codes[$i-1]??0]['initial'],$shape['final']);
            $next=isset($this->shapes[$codes[$i+1]??0]['final'],$shape['initial']);
            $chars[$i]=self::character($shape[$prev?($next?'medial':'final'):($next?'initial':'isolated')]??$n);
        }
        $joined=implode('',$chars);
        if(!preg_match('/\p{Arabic}/u',$joined))return $joined;
        $runs=preg_split('/([\p{Latin}\p{N}]+(?:[ .\/:@_+%#-]+[\p{Latin}\p{N}]+)*)/u',$joined,-1,PREG_SPLIT_DELIM_CAPTURE);
        foreach($runs as $i=>$run)if($i%2===0)$runs[$i]=strtr(implode('',array_reverse(mb_str_split($run))),'()[]',')(][');
        return implode('',array_reverse($runs));
    }

    private function encode($text,$size){
        $hex='';$width=0;
        foreach(mb_str_split($this->visual($text)) as $c){
            $cp=self::codepoint($c);
            if(!isset($this->glyphs[$cp]))$cp=63;
            [$gid,$advance]=$this->glyphs[$cp];
            $this->used[$gid]=[$cp,$advance];
            $hex.=sprintf('%04X',$gid);
            $width+=$advance*$size/1000;
        }
        return [$hex,$width];
    }

    private function text($text,$x,$y,$size,$color,$right=false){
        [$hex,$width]=$this->encode($text,$size);
        if($right)$x-=$width;
        $this->body.=sprintf("BT /F %d Tf %s rg %.2F %d Td <%s> Tj ET\n",$size,$color,$x,$y,$hex);
    }
    private function page($id,$created){
        if($this->body)$this->pages[]=$this->body;
        $this->body="0.06 0.23 0.20 rg 0 750 595 92 re f\n0.64 0.86 0.72 rg 40 744 120 6 re f\n";
        $this->text('Marsa   /   #'.$id,40,787,18,'1 1 1');
        $this->text($created.' UTC',555,788,10,'0.86 0.98 0.92',true);
        $this->text((string)(count($this->pages)+1),555,24,10,'0.25 0.36 0.35',true);
        $this->y=709;
    }
    private function lines($text,$size){
        foreach(preg_split('/\R/u',$text) as $para){
            $line='';
            foreach(preg_split('/\s+/u',trim($para)) as $word){
                $next=trim($line.' '.$word);
                if(mb_strlen($next)>100 || $this->encode($next,$size)[1]>506){
                    if($line!=='')yield $line;
                    $line='';
                    foreach(mb_str_split($word,28) as $chunk){
                        if($line!=='')yield $line;
                        $line=$chunk;
                    }
                }else $line=$next;
            }
            if($line!=='')yield $line;
        }
    }
    private function stream($raw,$font=false){
        $bytes=gzcompress($raw,6);
        return '<< /Length '.strlen($bytes).($font?' /Length1 '.strlen($raw):'')." /Filter /FlateDecode >>\nstream\n".$bytes."\nendstream";
    }
    public function make($row,$keys){
        $id=(int)$row['id'];$created=$row['created_at'];
        $answers=(array)json_decode($row['answers'],true);
        $blocks=[[$row['form_title'],16]];
        $len=0;
        foreach($answers as $key=>$a){
            if(!in_array($key,$keys,true)||in_array($a['type'],['file','image','signature','hidden','source'],true)||''===(string)$a['value'])continue;
            $len+=strlen($a['value']);
            if($len>60000)return '';
            $blocks[]=[$a['label'],12];
            $blocks[]=[$a['value'],11];
        }
        if(count($blocks)===1)return '';
        $this->page($id,$created);
        foreach($blocks as [$str,$size]){
            if($size>11)$this->y-=10;
            foreach($this->lines($str,$size) as $line){
                if($this->y<($size>11?84:50))$this->page($id,$created);
                if(count($this->pages)>=40)return '';
                $this->text($line,preg_match('/\p{Arabic}/u',$line)?550:45,$this->y,$size,$size>11?'0.04 0.39 0.30':'0.08 0.13 0.17',(bool)preg_match('/\p{Arabic}/u',$line));
                $this->y-=($size===16?30:20);
            }
        }
        $this->pages[]=$this->body;
        $objects=[1=>'<< /Type /Catalog /Pages 2 0 R >>',2=>''];
        $width='';$map=[];
        foreach($this->used as $gid=>[$cp,$w]){
            $width.=$gid.' ['.$w.'] ';
            $map[]=sprintf('<%04X> <%04X>',$gid,$cp);
        }
        $unicode="/CIDInit /ProcSet findresource begin 12 dict begin begincmap /CIDSystemInfo << /Registry (Adobe) /Ordering (UCS) /Supplement 0 >> def /CMapName /MarsaUCS def /CMapType 2 def 1 begincodespacerange <0000> <FFFF> endcodespacerange\n";
        foreach(array_chunk($map,80) as $part)$unicode.=count($part)." beginbfchar\n".implode("\n",$part)."\nendbfchar\n";
        $objects[3]='<< /Type /Font /Subtype /Type0 /BaseFont /DejaVuSans /Encoding /Identity-H /DescendantFonts [4 0 R] /ToUnicode 7 0 R >>';
        $objects[4]='<< /Type /Font /Subtype /CIDFontType2 /BaseFont /DejaVuSans /CIDSystemInfo << /Registry (Adobe) /Ordering (Identity) /Supplement 0 >> /FontDescriptor 5 0 R /CIDToGIDMap /Identity /W ['.$width.'] >>';
        $objects[5]='<< /Type /FontDescriptor /FontName /DejaVuSans /Flags 32 /FontBBox [-1021 -463 1794 1232] /ItalicAngle 0 /Ascent 928 /Descent -236 /CapHeight 729 /StemV 80 /FontFile2 6 0 R >>';
        $objects[6]=$this->stream(file_get_contents(MARSA_CORE_DIR.'assets/receipt/DejaVuSans.ttf'),true);
        $objects[7]=$this->stream($unicode.'endcmap CMapName currentdict /CMap defineresource pop end end');
        $kids='';
        foreach($this->pages as $body){
            $n=count($objects)+1;
            $kids.="$n 0 R ";
            $objects[$n]='<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F 3 0 R >> >> /Contents '.($n+1).' 0 R >>';
            $objects[$n+1]=$this->stream($body);
        }
        $objects[2]='<< /Type /Pages /Count '.count($this->pages).' /Kids ['.$kids.'] >>';
        $pdf="%PDF-1.5\n%\xe2\xe3\xcf\xd3\n";$count=count($objects)+1;
        $xref="xref\n0 $count\n0000000000 65535 f \n";
        foreach($objects as $n=>$obj){
            $xref.=sprintf("%010d 00000 n \n",strlen($pdf));
            $pdf.="$n 0 obj\n$obj\nendobj\n";
        }
        return $pdf.$xref."trailer\n<< /Root 1 0 R /Size $count >>\nstartxref\n".strlen($pdf)."\n%%EOF\n";
    }
}

function config($id){
    return (array)get_post_meta($id,'_marsa_receipt_options',true)+['keys'=>[],'attach'=>false,'owner'=>0,'hours'=>0,'days'=>range(1,7),'blocked'=>[],'lead'=>0,'pause'=>-1];
}
function selectable($id){
    $out=[];
    foreach(marsa_core_fields($id) as $f)if(!in_array($f['type'],['source','hidden','file','image','signature','section','divider','step','info'],true))$out[$f['id']]=$f['label'];
    return $out;
}
add_action('add_meta_boxes_rqel_form',static function(){
    add_meta_box('marsa-follow',tr(__('Marsa · PDF and follow-up','marsa-core'),'مرسى · المستندات والمتابعة'),__NAMESPACE__.'\\panel','rqel_form','normal','high');
});
function panel($post){
    $id=$post->ID;$v=config($id);wp_nonce_field('marsa_follow_'.$id,'marsa_follow_token',false);
    echo '<p>'.esc_html(tr(__('Save fields first. Only selected answers are included. Recipients of matching rules will receive this private data.','marsa-core'),'احفظ الحقول أولًا. اختر الإجابات المسموح بإدراجها فقط. ستصل البيانات لمستلمي الإشعار حسب قواعد التوجيه.')).'</p>';
    echo '<div style="display:flex;gap:12px;flex-wrap:wrap">';
    foreach(selectable($id) as $key=>$title)echo '<label><input type="checkbox" name="marsa_follow_keys[]" value="'.esc_attr($key).'" '.checked(in_array($key,$v['keys'],true),true,false).'> '.esc_html($title).'</label>';
    echo '</div><p><label><input type="checkbox" name="marsa_follow_attach" '.checked($v['attach'],true,false).'> '.esc_html(tr(__('Attach a PDF to internal notifications via PHPMailer','marsa-core'),'إرفاق PDF بإشعارات الفريق عبر PHPMailer')).'</label></p>';
    echo '<p><label>'.esc_html(tr(__('Assign new leads to','marsa-core'),'إسناد الطلبات الجديدة إلى')).' ';
    marsa_core_lead_select('marsa_follow_owner',marsa_core_admin_list(),$v['owner'],__('Owner','marsa-core'));
    echo '</label> <label>'.esc_html(tr(__('Remind the owner if still new after (hours, zero disables)','marsa-core'),'تذكير المسؤول إذا ظل الطلب جديدًا بعد عدد ساعات، صفر للإيقاف')).' <input name="marsa_follow_hours" type="number" min="0" max="720" value="'.absint($v['hours']).'"></label></p>';
    echo '<h3>'.esc_html(tr(__('Availability for the selected appointment field','marsa-core'),'إتاحة المواعيد لحقل الحجز المحدد')).'</h3>';
    global $wp_locale;
    foreach(range(1,7) as $day)echo '<label><input type="checkbox" name="marsa_follow_days[]" value="'.absint( $day ).'" '.checked(in_array(absint( $day ),$v['days'],true),true,false).'> '.esc_html($wp_locale->get_weekday(absint( $day )%7)).'</label> ';
    echo '<p><label>'.esc_html(tr(__('Minimum notice in hours','marsa-core'),'الحد الأدنى لساعات الحجز المسبق')).' <input type="number" name="marsa_follow_lead" min="0" max="720" value="'.(int)$v['lead'].'"></label> <label>'.esc_html(tr(__('Break hour (−1 disables)','marsa-core'),'ساعة الاستراحة (−1 للإيقاف)')).' <input type="number" name="marsa_follow_pause" min="-1" max="23" value="'.(int)$v['pause'].'"></label></p>';
    echo '<label>'.esc_html(tr(__('Closed dates, one YYYY-MM-DD per line','marsa-core'),'تواريخ الإغلاق، تاريخ YYYY-MM-DD في كل سطر')).'<textarea name="marsa_follow_blocked" class="widefat" rows="3" dir="ltr">'.esc_textarea(implode("\n",$v['blocked'])).'</textarea></label><input type="hidden" name="marsa_follow_save_follow" value="1">';
}
add_action('save_post_rqel_form',static function($id){
    if(empty($_POST['marsa_follow_save_follow'])||!current_user_can('manage_options')||wp_is_post_autosave($id)||wp_is_post_revision($id)||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['marsa_follow_token']??'')),'marsa_follow_'.$id))return;
    $owner=absint($_POST['marsa_follow_owner']??0);
    $days=array_values(array_intersect(range(1,7),array_map('absint',(array)($_POST['marsa_follow_days']??[]))));
    $keys=array_values(array_intersect(array_keys(selectable($id)),array_map('sanitize_key',(array)($_POST['marsa_follow_keys']??[]))));
    $blocked=array_values(array_filter(marsa_core_lines(sanitize_textarea_field( wp_unslash($_POST['marsa_follow_blocked']??'') )),static function($s){return preg_match('/^\d{4}-\d{2}-\d{2}$/D',$s);}));
    update_post_meta($id,'_marsa_receipt_options',['attach'=>$keys&&!empty($_POST['marsa_follow_attach']),'keys'=>$keys,'owner'=>isset(marsa_core_admin_list()[$owner])?$owner:0,'hours'=>min(720,absint($_POST['marsa_follow_hours']??0)),'days'=>$days,'blocked'=>$blocked,'lead'=>min(720,absint($_POST['marsa_follow_lead']??0)),'pause'=>min(23,max(-1,(int)(sanitize_text_field( wp_unslash( $_POST['marsa_follow_pause']??-1 ) ))))]);
},130);
function available($id,$date){
    $v=config($id);
    return in_array((int)$date->format('N'),$v['days'],true)&&!in_array($date->format('Y-m-d'),$v['blocked'],true)
        &&(int)$date->format('H')!==$v['pause']&&$date->getTimestamp()>=time()+$v['lead']*HOUR_IN_SECONDS;
}
function document($entry,$auto=false){
    $row=marsa_core_entry($entry);
    if(!$row||'spam'===$row['state']||!function_exists('gzcompress'))return '';
    $v=config($row['form_id']);
    if(($auto&&!$v['attach'])||!$v['keys'])return '';
    try{return (new PDF())->make($row,$v['keys']);}catch(\Throwable $e){return '';}
}
function notify($to,$subject,$body,$headers,$id,$bytes){
    if(!$bytes)return wp_mail($to,$subject,$body,$headers);
    $attached=false;
    $add=static function($mail)use($id,$bytes,$to,$subject,&$attached){
        $list=$mail->getToAddresses();
        if($attached||$mail->Subject!==$subject||count($list)!==1||0!==strcasecmp($list[0][0],$to)||$mail->getCcAddresses()||$mail->getBccAddresses())return;
        $attached=$mail->addStringAttachment($bytes,'Marsa-'.$id.'.pdf','base64','application/pdf');
    };
    add_action('phpmailer_init',$add,PHP_INT_MAX);
    try{return wp_mail($to,$subject,$body,$headers)&&$attached;}
    finally{remove_action('phpmailer_init',$add,PHP_INT_MAX);}
}
function link($row){
    if(!current_user_can('manage_options')||!config($row['form_id'])['keys'])return;
    $url=wp_nonce_url(admin_url('admin-post.php?action=marsa_answer_pdf&entry='.(int)$row['id']),'marsa_answer_pdf_'.$row['id']);
    echo '<p><a class="button" href="'.esc_url($url).'">'.esc_html(tr(__('Download selected answers · PDF','marsa-core'),'تنزيل الإجابات المحددة · PDF')).'</a></p>';
}
add_action('admin_post_marsa_answer_pdf',static function(){
    marsa_core_manager();$id=absint($_GET['entry']??0);check_admin_referer('marsa_answer_pdf_'.$id);
    $pdf=document($id);
    if(!$pdf)wp_die(esc_html(tr(__('Select non-empty answers within the PDF limits.','marsa-core'),'اختر إجابات غير فارغة ضمن حدود المستند.')));
    nocache_headers();header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="Marsa-'.$id.'.pdf"');echo $pdf;exit; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated PDF bytes with a fixed download content type, not HTML.
});
add_action('marsa_native_entry_saved',static function($entry,$form){
    $v=config($form);
    if(!marsa_core_module('crm')||!$v['owner']||!user_can($v['owner'],'manage_options'))return;
    \Marsa_Core_Entries::update( ['lead_owner'=>$v['owner']],['id'=>$entry,'lead_owner'=>0]);
    if($v['hours'])wp_schedule_single_event(time()+$v['hours']*HOUR_IN_SECONDS,'marsa_lead_due',[(int)$entry]);
},15,2);
add_action('marsa_lead_due',static function($entry){
    global $wpdb;$table=marsa_core_table();
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Scheduled delivery must recheck opt-out, lead ownership and state immediately before sending.
    $row=$wpdb->get_row($wpdb->prepare("SELECT form_id,lead_owner FROM %i WHERE id=%d AND lead_stage='new' AND state NOT IN ('spam','archived')",$table,$entry));
    if(!$row||get_post_status($row->form_id)!=='publish'||!marsa_core_module('crm')||!config($row->form_id)['hours']||!user_can($row->lead_owner,'manage_options'))return;
    $user=get_userdata($row->lead_owner);
    wp_mail($user->user_email,tr(__('Lead awaiting follow-up','marsa-core'),'طلب بانتظار المتابعة').' #'.absint($entry),admin_url('edit.php?post_type=rqel_form&page=rqel-inbox&entry='.absint($entry)));
});

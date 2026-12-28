/* global marsaShelf */
(()=>{
 'use strict';
 const cfg=window.marsaShelf;
 if(!cfg||window.parent!==window||document.getElementById('ms-shelf'))return;
 let ar=!!cfg.ar;
 const t=(a,b)=>ar?b:a;
 const create=(parent,tag,text='',cls='')=>{
  const n=document.createElement(tag);n.textContent=text;if(cls)n.className=cls;parent.append(n);return n;
 };
 const button=(p,text,fn,cls='')=>{
  const b=create(p,'button',text,cls);b.type='button';b.addEventListener('click',fn);return b;
 };
 const panel=create(document.body,'dialog');panel.id='ms-shelf';panel.dir=ar?'rtl':'ltr';panel.setAttribute('aria-labelledby','ms-shelf-title');
 const bar=create(panel,'header'),title=create(bar,'h2',t('Marsa library','مكتبة مرسى'));title.id='ms-shelf-title';
 const close=button(bar,'×',()=>panel.close(),'ms-close');close.setAttribute('aria-label',t('Close','إغلاق'));
 const nav=create(panel,'nav'),content=create(panel,'section'),note=create(panel,'footer');note.setAttribute('role','status');
 const key='marsa-looks-1-'+cfg.site+'-'+cfg.user;
 const palettes=[
  ['Oasis','واحة','#0e3933','#c6edb6','#f0f6ec'],['Ink','حبر','#232330','#ffad91','#faf2ee'],
  ['Sea','بحر','#102c56','#77dfdf','#eef6ff'],['Sand','رمال','#382c25','#ebbf82','#f9f4ea'],
  ['Lilac','ليلك','#34265a','#ebcafa','#f4f1fe'],['Graphite','جرافيت','#1d2329','#bde0e6','#f1f3f6']
 ];
 let palette=0,selected=null,mode='layouts';
 const destinations=['',''];
 let query='',onlyStars=false;
 const starKey=key+'-favorites';
 let favorites=new Set();
 try{
   const saved=JSON.parse(localStorage.getItem(starKey)||'[]');
   if(Array.isArray(saved))favorites=new Set(saved.filter(s=>typeof s==='string').slice(0,50));
 }catch{}

 const unit=size=>({size,unit:'px',sizes:[]});
 const pad=(x,y=x)=>({top:String(y),bottom:String(y),left:String(x),right:String(x),unit:'px',isLinked:x===y});
 const gap=n=>({column:String(n),row:String(n),unit:'px',size:n,isLinked:true});
 const id=()=>Array.from(crypto.getRandomValues(new Uint8Array(4)),v=>v.toString(16).padStart(2,'0')).join('').slice(0,7);
 const widget=(name,settings)=>({id:id(),elType:'widget',widgetType:'marsa-'+name,settings,elements:[],isInner:false});
 const box=(settings,elements)=>({id:id(),elType:'container',settings,elements,isInner:false});
 function sections(){
  const [, ,ink,accent,paper]=palettes[palette];
  const block=(name,els,bg=paper,extra={})=>box({_title:name,content_width:'boxed',boxed_width:unit(1140),background_background:'classic',background_color:bg,padding:pad(44,72),padding_mobile:pad(20,40),flex_gap:gap(22),...extra},els);
  const row=els=>box({content_width:'full',flex_direction:'row',flex_direction_mobile:'column',flex_gap:gap(16),padding:pad(0)},els);
  const col=(els,bg='transparent')=>box({content_width:'full',background_background:'classic',background_color:bg,border_radius:pad(20),flex_gap:gap(15),padding:pad(24),padding_mobile:pad(19)},els);
  const part=(kind,text,more={})=>widget('piece-'+kind,{text,ink,_title:text,...more});
  const heading=(text,size=40,color=ink,tag='h2')=>part('title',text,{tag,ink:color,type_typography:'custom',type_font_size:unit(size),type_font_size_mobile:unit(Math.min(30,size))});
  const copy=(text,color=ink)=>part('copy',text,{ink:color});
  const badge=(text,color=ink)=>part('badge',text,{finish:'plain',symbol:'star',ink:color});
  let nextLink=0;
  const cta=(text,dark=true)=>part('action',text,{link:{url:destinations[nextLink++%2]},ink:dark?'#ffffff':ink,paint:dark?ink:accent,finish:'fill',symbol:'arrow',round:unit(40),_element_width:'auto'});
  const faq=(text,answer,open='')=>part('faq',text,{answer,open,answer_color:ink});
  const services=[
   [t('Brand identity','الهوية البصرية'),t('A wordmark, palette and type system your team can use across channels.','شعار ولوحة ألوان ونظام خطوط يستخدمهم فريقك في كل قنوات التواصل.')],
   [t('Interface design','تصميم الواجهات'),t('We prototype the path from a first visit to a completed order.','نصمم تجربة تفاعلية من أول زيارة لحد إتمام الطلب.')],
   [t('Development','التطوير'),t('Editable WordPress pages with a handover session for your team.','صفحات ووردبريس قابلة للتعديل مع جلسة تدريب لفريقك.')]];
  const steps=[
   [t('Share the brief','أرسل تفاصيل مشروعك'),t('Tell us who you serve and what you want them to do.','عرّفنا بجمهورك والخطوة التي تود أن يتخذها.')],
   [t('Review the concept','راجع التصور'),t('Explore a working prototype on your phone and desktop.','جرّب النموذج التفاعلي على هاتفك والكمبيوتر.')],
   [t('Launch together','أطلق مشروعك'),t('We test the pages with you, then hand over the editing tools.','نختبر الصفحات معك قبل تسليم أدوات التحكم والتحرير.')]];
  const list=[['hero',t('Intro with two actions','واجهة بزرّين'),name=>block(name,[badge(t('Digital design studio','استوديو تصميم رقمي'),accent),heading(t('A clearer path from idea to launch','من أول فكرة إلى إطلاق موقعك'),55,'#ffffff'),copy(t('Design, development and support from one team.','فريق واحد يتولى التخطيط والتصميم والتطوير ودعم موقعك.'),'#ffffff'),row([cta(t('Start a project','ابدأ مشروعك'),false),cta(t('Our work','أعمالنا'),true)])],ink)],
   ['cards',t('Service cards','بطاقات الخدمات'),name=>block(name,[heading(t('What we do','خدماتنا')),row(services.map(([a,b],i)=>col([badge('0'+(i+1)),heading(a,24,ink,'h3'),copy(b)],i===1?accent:'#ffffff')))])],
   ['steps',t('Three-step process','خطوات العمل'),name=>block(name,[heading(t('How it works','كيف نعمل؟')),row(steps.map(([a,b],i)=>col([heading('0'+(i+1),38,ink,'h3'),heading(a,23,ink,'h3'),copy(b)],paper)))],'#ffffff')],
   ['faq',t('Questions and answers','أسئلة وإجابات'),name=>block(name,[row([col([badge(t('Before we start','قبل البداية')),heading(t('Common questions','أسئلة متكررة'))]),col([faq(t('What do I need to prepare?','ماذا أحتاج قبل البدء؟'),t('A short brief, your logo and the services you offer.','نبذة عن نشاطك والشعار وقائمة الخدمات التي تقدمها.'),'yes'),faq(t('Can I edit the content?','هل يمكنني تعديل المحتوى؟'),t('Yes. You can update each title, image and button separately.','نعم، تستطيع تعديل كل عنوان وصورة وزر بشكل مستقل.')),faq(t('Can I add a store later?','هل يمكن إضافة متجر لاحقًا؟'),t('We can add a product catalog and a checkout when you are ready.','يمكننا تجهيز كتالوج المنتجات وصفحة الدفع وقتما تحتاج.'))],'#ffffff')])])],
   ['cta',t('Contact banner','دعوة للتواصل'),name=>block(name,[row([heading(t('What would you like to build?','ما المشروع الذي تخطط له؟'),35),cta(t('Talk to the team','تحدث إلى الفريق'))])],accent,{flex_align_items:'center'})],
   ['offer',t('Two packages','مقارنة باقتين'),name=>block(name,[heading(t('Choose your starting point','اختر الباقة المناسبة')),row([[t('Essentials','الأساسية'),t('A focused landing page and a contact form.','صفحة هبوط ونموذج تواصل.')],[t('Complete site','الموقع المتكامل'),t('A full service catalog with separate inquiry forms.','صفحات تفصيلية للخدمات ونماذج استفسار مستقلة.')]].map(([a,b],i)=>col([heading(a,28,ink,'h3'),copy(b),cta(t('Request a quote','اطلب عرض سعر'))],i?accent:'#fff')))])],
   ['article',t('Dynamic post heading','عنوان مقال ديناميكي'),name=>block(name,[part('badge',t('Journal','المجلة'),{mp_source:'category',finish:'plain'}),part('title',t('Article title','عنوان المقال'),{mp_source:'title',tag:'h2'}),part('copy',t('Article summary','ملخص المقال'),{mp_source:'summary'}),row([part('badge',t('Author','الكاتب'),{mp_source:'author',finish:'plain'}),part('badge',t('Date','التاريخ'),{mp_source:'date',finish:'plain'})])])],
   ['feature',t('Featured story','قصة مصوّرة'),name=>block(name,[row([col([widget('piece-image',{mp_source:'thumbnail',height:unit(330),height_mobile:unit(220),round:unit(24)})]),col([badge(t('Behind the design','خلف التصميم')),heading(t('From sketch to storefront','من المخطط إلى المتجر')),copy(t('Explore how details shape the experience of buying online.','اكتشف كيف تصنع التفاصيل تجربة التسوق عبر الإنترنت.')),cta(t('Explore the project','استكشف المشروع'))])])])],
   ['menu',t('Mega menu','قائمة موسّعة'),name=>block(name,[widget('x-mega',{mx_place:'side',mx_open:'hover',rows:services.map(([caption,detail])=>({_id:id(),caption,detail}))})])],
   ['popup',t('Contact popup','نافذة تواصل'),name=>block(name,[widget('x-popup',{trigger:'click',mx_place:'end',rows:[{_id:id(),caption:t('Contact the studio','تواصل مع الاستوديو'),detail:t('Share the scope of your project to request a proposal.','أرسل نطاق المشروع للحصول على عرض مناسب.')}]})])]];
  if(cfg.shop)list.push(['grid',t('Product collection','مجموعة منتجات'),name=>block(name,[heading(t('Shop the collection','تسوّق المجموعة')),widget('products',{layout:'grid',feed:'latest',columns:4,columns_mobile:2,limit:24,batch:'8'})])],['rail',t('Product carousel','سلايدر المنتجات'),name=>block(name,[heading(t('Latest arrivals','وصل حديثًا')),widget('products',{layout:'rail',feed:'latest',limit:10,columns:4,columns_mobile:2})])]);
  return list;
 }
 const say=msg=>{note.textContent=msg};
 function insert(model){
  const disabled=n=>(n.widgetType&&cfg.hidden.includes(n.widgetType))||(n.elements||[]).some(disabled);
  if(disabled(model))return say(t('Enable the required widgets in Marsa Studio first.','فعّل العناصر المطلوبة في مرسى ستوديو أولًا.'));
  try{
   const container=elementor.getPreviewContainer();
   if(!container||!window.$e)throw Error();
   const before=container.model.get('elements').length;
   $e.run('document/elements/create',{container,model,options:{at:before}});
   if(container.model.get('elements').length<=before)throw Error();
   panel.close();
   setTimeout(()=>elementor.getPreviewView()?.el.querySelector('[data-id="'+model.id+'"]')?.scrollIntoView({block:'start'}),240);
  }catch{say(t('Open a page supporting Elementor containers and try again.','افتح صفحة تدعم حاويات Elementor ثم جرّب مرة أخرى.'))}
 }
 function layouts(){
  const filters=create(content,'div','','ms-options');
  const search=create(filters,'input');search.type='search';search.placeholder=t('Find a section','ابحث عن قسم');search.setAttribute('aria-label',search.placeholder);
  search.value=query;
  const favoriteFilter=button(filters,t('Favorites','المفضلة'),()=>{
    onlyStars=!onlyStars;favoriteFilter.setAttribute('aria-pressed',String(onlyStars));draw();
  },'ms-star-filter');
  favoriteFilter.setAttribute('aria-pressed',String(onlyStars));
  const language=button(filters,ar?'English':'العربية',()=>{ar=!ar;panel.dir=ar?'rtl':'ltr';show('layouts')},'ms-language');
  const paletteBar=create(filters,'div','','ms-colors');
  palettes.forEach(([en,arabic,ink,accent],i)=>{
   const color=button(paletteBar,'',()=>{palette=i;show('layouts')});
   color.title=t(en,arabic);color.setAttribute('aria-label',color.title);color.setAttribute('aria-pressed',String(i===palette));
   color.style.background='linear-gradient(135deg,'+ink+' 50%,'+accent+' 50%)';
  });
  const routes=create(content,'details','','ms-routes');
  create(routes,'summary',t('Button links for new sections (optional)','روابط أزرار القسم الجديد (اختياري)'));
  const line=create(routes,'div','','ms-options');
  const inputs=destinations.map((value,i)=>{
    const input=create(line,'input');input.value=value;input.dir='ltr';input.maxLength=500;
    input.placeholder=t('Link '+(i+1)+' · /contact/',(i===0?'الرابط الأول':'الرابط الثاني')+' · /contact/');
    input.setAttribute('aria-label',input.placeholder);input.oninput=()=>{destinations[i]=input.value.trim();input.setCustomValidity('')};
    return input;
  });
  const count=create(content,'p','','ms-count');
  count.setAttribute('aria-live','polite');
  const grid=create(content,'div','','ms-grid');
  const parts=sections();
  function draw(){
   grid.replaceChildren();
   const [, ,ink,accent,paper]=palettes[palette];grid.style.setProperty('--mi',ink);grid.style.setProperty('--ma',accent);grid.style.setProperty('--mp',paper);
   for(const [slug,name,make] of parts){
    if(!(name+' '+slug).toLowerCase().includes(search.value.toLowerCase().trim()))continue;
    if(onlyStars&&!favorites.has(slug))continue;
    const item=create(grid,'div','','ms-choice');
    const tile=button(item,'',()=>{
      for(const input of inputs){
       if(input.value.trim()&&!/^(?:https?:\/\/[^\s/]+|\/(?!\/)|#[a-z0-9_-]+|mailto:.+@|tel:\+?[0-9])/i.test(input.value.trim())){
        routes.open=true;input.setCustomValidity(t('Use https, a site path, a page anchor, tel or mailto.','استخدم رابط موقع أو مسارًا يبدأ بـ / أو مرساة أو رقمًا أو بريدًا.'));input.reportValidity();return;
       }
      }
      insert(sections().find(item=>item[0]===slug)[2](name));
    },'ms-tile');
    const preview=create(tile,'span','','ms-art ms-'+slug);preview.setAttribute('aria-hidden','true');
    for(let i=0;i<3;i++){const unit=create(preview,'i');create(unit,'b');create(unit,'em');create(unit,'small')}
    create(tile,'span',name+' ＋','ms-caption');
    const pin=button(item,'',()=>{
      if(favorites.has(slug))favorites.delete(slug);else favorites.add(slug);
      try{localStorage.setItem(starKey,JSON.stringify([...favorites]))}
      catch{say(t('Favorites are available for this session only.','المفضلة متاحة لهذه الجلسة فقط.'))}
      if(onlyStars){draw();favoriteFilter.focus()}else refreshPin();
    },'ms-star');
    function refreshPin(){
      const active=favorites.has(slug);
      pin.textContent=active?'★':'☆';
      pin.title=t('Favorite section • ','قسم مفضل • ')+name;
      pin.setAttribute('aria-label',pin.title);
      pin.setAttribute('aria-pressed',String(active));
    }
    refreshPin();
   }
   count.textContent=t('Matching sections','الأقسام المطابقة')+' · '+grid.childElementCount+' / '+parts.length;
   if(!grid.childElementCount){
     const empty=create(grid,'div','','ms-empty');
     create(empty,'p',onlyStars?t('Star a section to keep it here.','اضغط النجمة بجانب القسم لحفظه هنا.'):t('No matching sections','لا توجد أقسام مطابقة'));
     button(empty,t('Show all','عرض الكل'),()=>{query='';onlyStars=false;show('layouts');content.querySelector('input')?.focus()});
   }
  }
  search.oninput=()=>{query=search.value;draw()};draw();
  say(t('Insert at page end. Edit buttons, images and links before publishing.','الإدراج في نهاية الصفحة. راجع أزرار التواصل والصور والروابط قبل النشر.'));
 }
 function saved(){
  const filters=create(content,'div','','ms-options');
  const find=create(filters,'input');find.type='search';find.placeholder=t('Filter templates by title or ID','ابحث باسم القالب أو رقمه');find.setAttribute('aria-label',find.placeholder);
  find.oninput=()=>{for(const item of cards.children)item.hidden=!item.textContent.toLowerCase().includes(find.value.toLowerCase().trim())};
  const cards=create(content,'div','','ms-grid');
  for(const doc of cfg.templates){
   const tile=button(cards,'',()=>insert(box({_title:doc.title,padding:pad(0)},[widget('nested',{pick_main:String(doc.id)})])),'ms-tile');
   create(tile,'span','#'+doc.id,'ms-code');create(tile,'span',doc.title+' ＋','ms-caption');
  }
  if(!cards.childElementCount)create(content,'p',t('Save a section as a published Elementor template first.','احفظ قسمًا كقالب منشور في مكتبة Elementor أولًا.'));
  say(t('Insert a linked template. Editing its source updates every use.','يُدرج قالبًا مرتبطًا. أي تعديل في القالب الأصلي ينعكس على كل استخداماته.'));
 }
 const valid=n=>n?.model?.get('widgetType')?.startsWith('marsa-')&&n?.view?.el?.isConnected;
 const styleKeys=n=>{
  const controls=elementor.getElementControls(n.model);
  const allowed=['color','slider','choose','select','number','dimensions','switcher','font','box_shadow','text_shadow','hidden','select2'];
  return Object.entries(controls).filter(([k,c])=>c.tab==='style'&&allowed.includes(c.type)&&/^[a-zA-Z][\w-]*$/.test(k)&&!['constructor','prototype'].includes(k)).map(([k])=>k)
 };
 function looks(){
  const n=selected;
  if(!valid(n)){create(content,'h3',t('Select a Marsa widget first','اختَر عنصرًا من مرسى أولًا'));say(t('Open the widget in the editor, then return to this tab.','افتح إعدادات العنصر في المحرر ثم ارجع إلى هنا.'));return}
  const type=n.model.get('widgetType');
  const allowed=styleKeys(n);
  const presets=create(content,'div','','ms-options');
  const apply=data=>{
   if(!valid(n)||!Object.keys(data).length)return say(t('Select the widget again.','أعد اختيار العنصر.'));
   $e.run('document/elements/settings',{container:n,settings:data,options:{external:true}});
   panel.close();
  };
  const named=t('Widget','العنصر')+' · '+type;
  create(presets,'strong',named);
  const choice=create(content,'div','','ms-grid');
  palettes.forEach(([en,arabic,ink,accent,paper],i)=>{
    const settings={marsa_skin:['sheet','frame','frame','lift','sheet','lift'][i],marsa_rest_ink:ink,marsa_bg_rest_background:'classic',marsa_bg_rest_color:paper,marsa_surface_radius:unit([24,3,12,28,16,6][i]),marsa_inset:pad(20)};
    if(type.startsWith('marsa-piece-'))Object.assign(settings,{ink,paint:type==='marsa-piece-action'?accent:paper,round:unit(i%2?6:32)});
    if(type.startsWith('marsa-x-'))Object.assign(settings,{ink,brand:ink,paper});
    const data=Object.fromEntries(Object.entries(settings).filter(([k])=>allowed.includes(k)));
    const tile=button(choice,'',()=>apply(data),'ms-tile');
    const chip=create(tile,'span','Aa   ↗','ms-code');chip.style.cssText='color:'+ink+';background:'+paper+';border-inline-start:16px solid '+accent;
    create(tile,'span',t(en,arabic),'ms-caption');
  });
  const store=()=>{try{const s=JSON.parse(localStorage.getItem(key)||'[]');if(Array.isArray(s))return s.slice(0,30)}catch{}return []};
  const write=v=>{try{localStorage.setItem(key,JSON.stringify(v));return true}catch{say(t('Browser storage unavailable','تعذر الحفظ في المتصفح'));return false}};
  const tools=create(content,'div','','ms-options');
  const label=create(tools,'input');label.placeholder=t('Style name','اسم التنسيق');label.maxLength=60;label.setAttribute('aria-label',label.placeholder);
  button(tools,t('Save style','حفظ التنسيق'),()=>{
   const list=store();if(list.length>=30)return say(t('Delete a saved look first.','احذف تنسيقًا قديمًا لإتاحة مساحة.'));
   const values=n.settings.toJSON({removeDefault:true});
   const data=Object.fromEntries(Object.entries(values).filter(([k])=>allowed.includes(k)));
   if(!Object.keys(data).length)return say(t('Change a style option first.','عدل التنسيق أولًا.'));
   if(write([{id:id(),label:label.value.trim()||type,type,data},...list]))show('looks');
  },'ms-primary');
  button(tools,t('Reset styling','استعادة التنسيق الافتراضي'),()=>{
   if(valid(n)&&confirm(t('Reset styling for this widget only?','استعادة التنسيق الافتراضي لهذا العنصر فقط؟'))){$e.run('document/elements/reset-style',{containers:[n]});panel.close()}
  });
  const savedItems=create(content,'div','','ms-items');
  for(const item of store().filter(i=>i&&i.type===type&&i.data)){
   const row=create(savedItems,'div','','ms-options');
   create(row,'strong',item.label);
   button(row,t('Apply','تطبيق'),()=>apply(Object.fromEntries(Object.entries(item.data).filter(([k])=>allowed.includes(k)))),'ms-primary');
   button(row,t('Remove','حذف'),()=>{if(write(store().filter(v=>v.id!==item.id)))show('looks')});
  }
  say(t('This browser stores up to 30 looks. Reuse them on the same widget type.','يحتفظ هذا المتصفح حتى بـ٣٠ تنسيقًا. استخدمها على نفس نوع العنصر.'));
 }
 function show(tab){
  mode=tab;
  close.setAttribute('aria-label',t('Close','إغلاق'));
  content.replaceChildren();nav.replaceChildren();title.textContent=t('Marsa library','مكتبة مرسى');
  for(const [id,label] of [['layouts',t('Sections','الأقسام')],['saved',t('My templates','قوالبي')],['looks',t('Widget styles','تنسيق العناصر')]]){
   const b=button(nav,label,()=>show(id));b.dataset.view=id;b.setAttribute('aria-pressed',String(tab===id));
  }
  try{({layouts,saved,looks})[tab]()}catch{say(t('Select an editable element and retry.','اختر عنصرًا قابلًا للتعديل وأعد المحاولة.'))}
 }
 function openShelf(){
  if(panel.open)return;
  const origin=document.activeElement;
  show(mode);panel.showModal();
  function dismiss(event){
    if(!panel.open||event.key!=='Escape'||event.isComposing)return;
    event.preventDefault();event.stopPropagation();panel.close();
  }
  window.addEventListener('keydown',dismiss,true);
  panel.addEventListener('close',()=>{
    window.removeEventListener('keydown',dismiss,true);
    if(origin?.isConnected)origin.focus({preventScroll:true});
  },{once:true});
 }
 const launcher=button(document.body,t('＋ Marsa library','＋ مكتبة مرسى'),openShelf);launcher.id='ms-shelf-open';launcher.hidden=true;
 function init(){
  if(!window.elementor?.hooks||launcher.dataset.init)return;
  launcher.dataset.init='1';launcher.hidden=false;
  elementor.hooks.addAction('panel/open_editor/widget',(_panel,model,view)=>{selected=view?.getContainer?.()||elementor.getContainer(model.id)});
  elementor.hooks.addAction('panel/open_editor/container',()=>{selected=null});
  const bind=()=>{
   const doc=elementor.getPreviewView?.()?.el.ownerDocument;
   if(doc&&!doc.getElementById('ms-shortcut')){
    const slot=doc.querySelector('.elementor-add-section-inner');
    if(!slot)return;
    const b=button(slot,'M',openShelf,'elementor-add-section-area-button');b.id='ms-shortcut';b.type='button';b.title=launcher.textContent;b.setAttribute('aria-label',b.title);
    b.style.cssText='background:#114c41;color:white;font-weight:700;cursor:pointer';
   }
  };
  elementor.on('preview:loaded',()=>setTimeout(bind,250));setTimeout(bind,600);
 }
 if(window.elementor?.hooks)init();else window.jQuery?.(window).on('elementor:init',init);
})();

(()=>{
 const boot=()=>{
 const toggle=document.querySelector('#wp-admin-bar-marsa-doctor a');if(!toggle)return;
 const ar=document.documentElement.lang.startsWith('ar'),t=(en,arabic)=>ar?arabic:en;
 const host=document.createElement('aside'),shadow=host.attachShadow({mode:'open'});
 const add=(p,tag,text)=>{let x=document.createElement(tag);x.textContent=text;p.append(x);return x};
 host.hidden=true;host.id='marsa-doctor';document.body.append(host);
 add(shadow,'style',':host{position:fixed;z-index:99998;inset:auto 16px 16px auto;width:min(360px,calc(100vw - 32px));max-height:74vh;overflow:auto;background:#f7fbfa;color:#16362f;border-radius:20px;border:1px solid #bfd9d0;padding:18px;box-sizing:border-box;box-shadow:0 12px 50px #10242840;font:14px/1.8 Alexandria,system-ui} :host([hidden]){display:none} h2{font-size:18px;margin:0}button{cursor:pointer;color:inherit;font:inherit;background:white;border-radius:9px;border:1px solid #d6e6e1;padding:7px 12px;margin:4px 2px;text-align:start}article button{display:block;width:100%}button:hover,button:focus{background:#d4f2df}p{margin:9px 0}small{color:#49685e}');
 add(shadow,'h2',t('Design Doctor','فاحص التصميم'));
 const run=add(shadow,'button',t('Scan again','فحص جديد')),close=add(shadow,'button',t('Close','إغلاق')),box=add(shadow,'article','');
 let clear=()=>{};
 const jump=el=>{
  clear();const old=el.style.outline;el.style.outline='3px solid #e55d28';el.scrollIntoView({block:'center'});
  let timer;clear=()=>{clearTimeout(timer);el.style.outline=old};timer=setTimeout(clear,3800);
 };
 let cls=0,windowValue=0,firstShift=0,lastShift=0,lcp=null;const shifted=new Set();
 if(window.PerformanceObserver&&PerformanceObserver.supportedEntryTypes?.includes('layout-shift')){
   new PerformanceObserver(group=>{for(const item of group.getEntries())if(!item.hadRecentInput){
     if(item.startTime-lastShift>=1000||item.startTime-firstShift>=5000||!windowValue){windowValue=0;firstShift=item.startTime}
     lastShift=item.startTime;windowValue+=item.value;cls=Math.max(cls,windowValue);
     for(const src of item.sources||[])if(src.node?.nodeType===1&&shifted.size<20)shifted.add(src.node)
   }}).observe({type:'layout-shift',buffered:true});
 }
 if(window.PerformanceObserver&&PerformanceObserver.supportedEntryTypes?.includes('largest-contentful-paint')){
   new PerformanceObserver(group=>{for(const entry of group.getEntries())lcp=Math.round(entry.startTime)}).observe({type:'largest-contentful-paint',buffered:true});
 }
 const lum=str=>{
  if(!/^rgb\(/.test(str))return null;
  return str.match(/[\d.]+/g).map(n=>+n/255).reduce((v,n,i)=>v+[.2126,.7152,.0722][i]*(n<=.04045?n/12.92:((n+.055)/1.055)**2.4),0)
 };
 function scan(){
  clear();document.querySelector('style[data-preview-repair]')?.remove();const reset=document.getElementById('marsa-page-repairs-inline-css');if(reset)reset.disabled=false;box.replaceChildren();
  const nodes=[...document.querySelectorAll('main *,header.rq-header *,footer.rq-footer *')], issues=new Map(),heads=new Map();
  const warn=(msg,n)=>{if(!issues.has(msg))issues.set(msg,new Set());issues.get(msg).add(n)};
  const viewport=document.documentElement.clientWidth;
  const fonts=new Set(),spacing=new Map();
  const main=document.querySelector('main');
  if(main){
   const titles=main.querySelectorAll('h1');
   if(!titles.length)warn(t('Missing main heading','الصفحة بدون عنوان رئيسي'),main);
   if(titles.length>1)for(const h of titles)warn(t('Review multiple main headings','راجع تعدد العنوان الرئيسي'),h);
  }
  for(const node of shifted)if(node.isConnected&&node.nodeType===1)warn(t('Moved during load','تحرك أثناء التحميل'),node);
  const ids=new Map();let lastHeading=0;
  for(const el of nodes.slice(0,4500)){
   if(el.id){if(ids.has(el.id)){warn(t('Duplicate ID','معرّف مكرر'),el);warn(t('Duplicate ID','معرّف مكرر'),ids.get(el.id))}else ids.set(el.id,el)}
   const r=el.getBoundingClientRect();if(!r.width||!r.height)continue;
   const css=getComputedStyle(el);
   if(css.visibility==='hidden'||el.closest('[aria-hidden=true],.screen-reader-text,dialog:not([open])'))continue;
   if((r.left < -2||r.right>viewport+2)&&document.documentElement.scrollWidth>viewport+2&&r.width>40)warn(t('Possible overflow','تجاوز عرض الشاشة'),el);
   if(el.matches('a,p,button,h1,h2,h3,h4,li,label'))fonts.add(css.fontFamily.split(',')[0].replace(/["']/g,'')+' '+css.fontWeight);
   if(el.matches('.mpa-section'))spacing.set(css.paddingInlineStart,el);
   if(el.matches('h1,h2,h3,h4')){
     if(!heads.has(el.tagName))heads.set(el.tagName,new Map());
     heads.get(el.tagName).set(css.fontSize,el);
   }
   if(el.matches('h1,h2,h3,h4,h5,h6')){
     const level=Number(el.tagName[1]);
     if(lastHeading&&level>lastHeading+1)warn(t('Skipped heading level','تخطّي مستوى عنوان'),el);
     if(!el.textContent.trim()&&!el.getAttribute('aria-label'))warn(t('Empty heading','عنوان فارغ'),el);
     lastHeading=level;
   }
   if(el.matches('input:not([type=hidden],[type=submit],[type=button]),select,textarea')&&!el.labels?.length&&!el.getAttribute('aria-label')&&!el.getAttribute('aria-labelledby'))warn(t('Check field label','راجع تسمية الحقل'),el);
   if(el.matches('img[loading=lazy]')&&r.top>=0&&r.top<innerHeight*.7&&r.width>viewport*.4)warn(t('Review lazy loading above the fold','راجع التحميل المؤجل في أول الشاشة'),el);
   if(el.matches('.mp-action:not(a)'))warn(t('Button without a destination','زر بدون وجهة'),el);
   if(el.matches('form[data-marsa-review-mail]'))warn(t('No default email recipient. Check routing or inbox.','النموذج بلا مستلم بريد افتراضي. راجع التوجيه أو صندوق الطلبات.'),el);
   if(el.matches('a[href^="#"]') && el.hash && el.hash!=='#' && !el.hasAttribute('role') && !el.hasAttribute('aria-controls')){
    let key=el.hash.slice(1);
    try{key=decodeURIComponent(key)}catch{}
    if(key && key!=='top' && !document.getElementById(key) && !document.getElementsByName(key).length)warn(t('Check this section target','راجع وجهة رابط القسم'),el);
   }
   if(el.matches('img')){
    if(!el.hasAttribute('alt'))warn(t('No alt attribute','صورة بدون خاصية وصف'),el);
    if(el.complete&&!el.naturalWidth)warn(t('Unavailable image','صورة لم تُحمّل'),el);
    if(el.naturalWidth>Math.max(800,3*r.width))warn(t('Oversized source','صورة كبيرة على مساحة العرض'),el);
    continue;
   }
   if(el.matches('a,button,summary,input:not([type=hidden])')){
    if(Math.min(r.height,r.width)<24)warn(t('Small target','مساحة ضغط صغيرة'),el);
    if(el.matches('a[href="#"],a[href=""],a[href*=".example"],a[href*="example.com"]'))warn(t('Check demo link','راجع رابطًا تجريبيًا'),el);
    if(el.matches('a,button')&&!el.textContent.trim()&&!el.getAttribute('aria-label')&&!el.querySelector('img[alt]:not([alt=""])')&&!el.getAttribute('aria-labelledby'))warn(t('Check accessible name','راجع اسم العنصر لقارئ الشاشة'),el);
   }
   if(el.matches('a,button,summary,label,p,h1,h2,h3,h4')&&el.textContent.trim()){
    let bg=null;for(let n=el;n;n=n.parentElement){
     const s=getComputedStyle(n);if(s.backgroundImage!=='none'||s.opacity!=='1')break;
     if(s.backgroundColor==='rgba(0, 0, 0, 0)')continue;
     bg=lum(s.backgroundColor);break;
    }
    const fg=lum(css.color),size=parseFloat(css.fontSize);
    if(bg!==null&&fg!==null&&(Math.max(bg,fg)+.05)/(Math.min(bg,fg)+.05)<(size>=24||(+css.fontWeight>=700&&size>=18.67)?3:4.5))warn(t('Check contrast','راجع تباين النص'),el);
   }
  }
  for(const [k,map] of heads)if(map.size>2)for(const n of map.values())warn(k+' · '+map.size+t(' sizes',' أحجام'),n);
  if(spacing.size>4)for(const el of spacing.values())warn(t('Check side spacing','راجع المسافات الجانبية'),el);
  const res=performance.getEntriesByType('resource').filter(e=>/\/(plugins|themes)\/marsa[-/]/.test(e.name));
  const kb=Math.round(res.reduce((s,r)=>s+r.transferSize,0)/1024);
  add(box,'p',viewport+' px · H1 × '+document.querySelectorAll('main h1').length+' · '+res.length+' Marsa · '+kb+' KB');
  const measurements=add(box,'details','');
  const nav=performance.getEntriesByType('navigation')[0],ttfb=nav?.responseStart?Math.round(nav.responseStart):null;
  add(box,'p',t('This visit','هذه الزيارة')+' · TTFB '+(ttfb===null?'—':ttfb+' ms')+' · LCP '+(lcp===null?'—':lcp+' ms'));
  add(measurements,'summary',t('Transfers & fonts','الملفات والخطوط')+' · CLS '+cls.toFixed(3));
  add(measurements,'p',[...fonts].join(' · '));
  for(const r of res.sort((a,b)=>b.encodedBodySize-a.encodedBodySize))add(measurements,'div',new URL(r.name).pathname.split('/').pop()+' · '+Math.ceil(r.encodedBodySize/1024)+' KB');
  const download=add(box,'button',t('Export check · JSON','تصدير الفحص · JSON'));
  download.type='button';
  download.onclick=()=>{
    const result={viewport,lcpMs:lcp,ttfbMs:ttfb,transferKB:kb,layoutShift:+cls.toFixed(4),issues:[...issues].map(([check,els])=>({check,count:els.size,elements:[...els].slice(0,100).map(n=>({element:n.tagName,index:nodes.indexOf(n),top:Math.round(n.getBoundingClientRect().top+scrollY)}))}))};
    const url=URL.createObjectURL(new Blob([JSON.stringify(result,null,2)],{type:'application/json'}));
    const link=document.createElement('a');link.download='marsa-check-'+viewport+'.json';link.href=url;link.click();setTimeout(()=>URL.revokeObjectURL(url),5000);
  };
  if(window.marsaRemedy){
   const cfg=window.marsaRemedy;
   const fix=add(box,'details','');fix.id='repair';
   add(fix,'summary',t('Preview adjustments','معاينة إصلاحات الصفحة'));
   const defaults=document.getElementById('marsa-page-repairs-inline-css');
   let preview=document.querySelector('style[data-preview-repair]');
   if(!preview){preview=document.createElement('style');preview.dataset.previewRepair='';document.head.append(preview)}
   const selected=new Set(cfg.on);
   const redraw=()=>{if(defaults)defaults.disabled=true;preview.textContent=[...selected].map(k=>cfg.css[k]).join('')};
   for(const [key,name] of Object.entries({touch:t('Larger targets','تكبير الأزرار'),wrap:t('Wrap long text','احتواء النصوص الطويلة'),read:t('Body spacing','مسافات الفقرات')})){
    const line=add(fix,'div',''),label=add(line,'label',''),i=add(label,'input','');
    i.type='checkbox';i.checked=selected.has(key);label.append(name);
    i.onchange=()=>{i.checked?selected.add(key):selected.delete(key);redraw()};
   }
   const apply=add(fix,'button',t('Apply to this page','حفظ لهذه الصفحة'));
   apply.onclick=async()=>{
    if(!confirm(t('Save the preview on this page?','حفظ التعديلات المعروضة على هذه الصفحة؟')))return;
    const data=new FormData();for(const k of ['id','nonce'])data.append(k,cfg[k]);data.append('action','marsa_repair');
    for(const k of selected)data.append('on[]',k);
    apply.disabled=true;
    try{const result=await fetch(cfg.url,{method:'POST',body:data,mode:'same-origin'});if(!(await result.json()).success)throw Error();location.reload()}
    catch{apply.disabled=false;add(fix,'p',t('Could not save. Reload.','تعذر الحفظ. أعد التحميل.'))}
   };
  }
  add(box,'small',t('Estimated checks. Click to locate. Cached transfers may show zero.','نتائج تقريبية. اضغط لتحديد العنصر. حجم النقل من الكاش قد يظهر صفرًا.'));
  if(!issues.size)add(box,'p',t('No flags on visible elements.','لم تظهر ملاحظات على العناصر المرئية.'));
  for(const [msg,items] of issues){
    add(box,'p',msg+' · '+items.size);
    for(const el of [...items].slice(0,5))add(box,'button','↗ '+(el.getAttribute('aria-label')||el.innerText||el.alt||el.tagName).trim().slice(0,38)).onclick=()=>jump(el);
  }
 }
 toggle.onclick=e=>{e.preventDefault();host.hidden=!host.hidden;if(!host.hidden){scan();run.focus()}else close.click()};
 close.onclick=()=>{clear();document.querySelector('style[data-preview-repair]')?.remove();const css=document.getElementById('marsa-page-repairs-inline-css');if(css)css.disabled=false;host.hidden=true;toggle.focus()};run.onclick=scan;
 if(location.hash==='#marsa-doctor')setTimeout(()=>{if(host.hidden)toggle.click()},500);
 document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!host.hidden)close.click()});
 };
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot);else boot();
})();

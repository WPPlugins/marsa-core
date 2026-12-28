(()=>{
 const root=document.getElementById('mdesk');if(!root)return;
 const one=s=>root.querySelector(s),all=s=>[...root.querySelectorAll(s)],ar=root.dir==='rtl',tr=(en,arabic)=>ar?arabic:en;
 const prefs='marsa-desk-'+location.pathname;
 let state={};
 try{state=JSON.parse(localStorage.getItem(prefs)||'{}')}catch{}
 const save=()=>{try{localStorage.setItem(prefs,JSON.stringify(state))}catch{}};
 const press=(b,v)=>b.setAttribute('aria-pressed',String(!!v));
 const cards=all('article');let saved=false;
 const draw=()=>{
  const text=one('[type=search]').value.trim().toLowerCase();
  cards.forEach(c=>{
   const id=c.dataset.id,fav=!!state['star'+id];
   c.hidden=(state.client&&!['5','7','8','9'].includes(id))||(saved&&!fav)||!c.dataset.name.toLowerCase().includes(text);
   press(c.querySelector('button'),fav);
  });
  one('#md-empty').hidden=cards.some(c=>!c.hidden);press(one('[data-saved]'),saved);
  press(one('[data-client]'),state.client);press(one('[data-night]'),state.night);root.classList.toggle('night',!!state.night);
  let tab=location.hash.slice(1);
  if(!['style','rules','inspect','restore'].includes(tab)||state.client)tab='home';
  all('section').forEach(s=>s.hidden=s.id!==tab);
  all('nav a').forEach(a=>a.toggleAttribute('aria-current',a.hash==='#'+tab));
  one('nav').hidden=one('.md-hero a').hidden=!!state.client;
 };
 cards.forEach(c=>c.querySelector('button').onclick=()=>{const k='star'+c.dataset.id;state[k]=!state[k];save();draw()});
 for(const k of ['night','client'])one('[data-'+k+']').onclick=()=>{state[k]=!state[k];save();draw()};
 one('[type=search]').oninput=draw;one('[data-saved]').onclick=()=>{saved=!saved;draw()};
 window.addEventListener('hashchange',draw);draw();
 const f=one('#style form'),sample=one('#md-sample');
 const contrast=h=>parseInt(h.slice(1,3),16)*.299+parseInt(h.slice(3,5),16)*.587+parseInt(h.slice(5),16)*.114>145?'#101812':'white';
 function apply(){
  const v=name=>f.elements[name].value;
  Object.assign(sample.style,{color:contrast(v('ink')),background:v('ink'),borderColor:v('paper'),gap:v('gap')+'px',borderRadius:v('radius')+'px',fontSize:v('base')+'px',fontFamily:v('fonts')==='local'?'"thmanyah serif text",Georgia,serif':'inherit'});
  sample.querySelector('b').style.fontFamily=v('fonts')==='local'?'"thmanyah serif display",Georgia,serif':v('fonts')==='classic'?'Georgia,serif':'inherit';
  Object.assign(sample.querySelector('strong').style,{color:contrast(v('accent')),background:v('accent'),borderRadius:v('radius')+'px'});
  all('output').forEach(o=>o.textContent=o.previousElementSibling.value+' px');
 }
 f.oninput=apply;all('[data-colors]').forEach(b=>b.onclick=()=>{b.dataset.colors.split('-').forEach((c,i)=>f.elements[['ink','accent','paper'][i]].value='#'+c);apply()});apply();
 one('#md-open-page').onclick=()=>{const url=new URL(one('#md-url').value);if(url.origin===location.origin){url.hash='marsa-doctor';window.open(url,'_blank','noopener')}};
 const scan=one('#md-scan'),results=one('#md-results');
 const line=msg=>{const el=document.createElement('p');el.textContent=msg;results.append(el)};
 const target=one('#md-url'), report=one('#md-vitals');
 const child=(parent,tag,text,cls='')=>{
   const node=document.createElement(tag);if(cls)node.className=cls;
   node.textContent=text;parent.append(node);return node;
 };
 const metricKey=()=> 'marsa-scan-v1-'+location.pathname+'-'+target.selectedOptions[0]?.dataset.page;
 function snapshot(doc,source,res,elapsed){
   const enc=new TextEncoder();
   const links=[...doc.querySelectorAll('link[rel~="stylesheet"][href]')];
   const head=document.createElement('template');
   head.innerHTML=source.split(/<\/head\s*>/i,1)[0];
   const blocked=head.content.querySelectorAll('script[src]:not([async]):not([defer]):not([type="module"]):not([nomodule])').length;
   const remote=links.filter(el=>{try{return new URL(el.getAttribute('href'),res.url).origin!==location.origin}catch{return false}}).length;
   const preload=doc.querySelectorAll('link[rel~="preload"][as=image]').length;
   const inline=Math.round([...doc.querySelectorAll('style')].reduce((n,s)=>n+enc.encode(s.textContent).byteLength,0)/1024);
   const scope=doc.querySelector('meta[name="marsa-fast-start"]')?.content;
   const profile=scope==='content'?tr('Content','محتوى'):scope==='catalog'?tr('Catalog','متجر'):tr('Standard','عادي');
   const kb=Math.round(enc.encode(source).byteLength/1024);
   const data={htmlKB:kb,inlineCSSKB:inline,stylesheets:links.length,headScripts:blocked,externalCSS:remote,imagePreloads:preload,htmlFetchMs:Math.round(elapsed)};
   const encoding=res.headers.get('Content-Encoding')||'identity';
   const key=metricKey();let saved=null;
   try{saved=JSON.parse(localStorage.getItem(key));}catch{}
   const drawReport=()=>{
    report.hidden=false;report.replaceChildren();
    const bar=child(report,'div','','ms-vh');
    child(bar,'b',tr('Guest view','عرض الزائر')+' · '+profile);
    child(bar,'span',encoding==='identity'?tr('HTML compression not detected','لم يظهر ضغط HTML'):tr('Compression','ضغط')+' · '+encoding);
    const grid=child(report,'div','','ms-vg');
    for(const [k,title,unit] of [
     ['htmlKB',tr('Decoded HTML','حجم الصفحة بعد فك الضغط'),'KB'],
     ['inlineCSSKB',tr('Inline CSS','أنماط داخل الصفحة'),'KB'],
     ['stylesheets',tr('Linked stylesheets','ملفات الأنماط'),''],
     ['headScripts',tr('Head scripts without defer or async','سكربتات غير مؤجلة في الرأس'),''],
     ['externalCSS',tr('Off-site stylesheets','ملفات أنماط خارجية'),''],
     ['imagePreloads',tr('Image preloads','صور بتحميل مسبق'),'']
    ]){
     const card=child(grid,'div','');child(card,'span',title);
     const value=child(card,'strong',data[k]+(unit?' '+unit:''));value.dir='ltr';
     if(Number.isFinite(saved?.[k])){
       const delta=data[k]-saved[k];
       const change=child(card,'span',delta===0?tr('Unchanged','بدون تغيير'):tr('Change','التغيّر')+' ');
       if(delta)child(change,'bdi',(delta>0?'+':'')+delta).dir='ltr';
     }
    }
    child(report,'p',tr('HTML fetch only, excluding images and scripts','زمن جلب المستند وحده دون الصور والسكربتات')+' · '+data.htmlFetchMs+' ms');
    const buttons=child(report,'div','','ms-vactions');
    const action=(text,run)=>{
      const button=child(buttons,'button',text,'button');button.type='button';button.onclick=run;
    };
    action(saved?tr('Replace baseline','استبدال القياس المرجعي'):tr('Save baseline on this device','حفظ القياس على الجهاز'),()=>{
      try{localStorage.setItem(key,JSON.stringify(data));saved=data;drawReport();}
      catch{child(report,'p',tr('Browser storage unavailable','تعذّر التخزين في هذا المتصفح'))}
    });
    if(saved)action(tr('Clear baseline','مسح القياس المرجعي'),()=>{
     try{localStorage.removeItem(key);saved=null;drawReport();}catch{child(report,'p',tr('Browser storage unavailable','تعذّر التخزين في هذا المتصفح'))}
    });
    action(tr('Export JSON','تصدير JSON'),()=>{
      const blob=new Blob([JSON.stringify({mode:profile,encoding,metrics:data,baseline:saved},null,2)],{type:'application/json'});
      const a=document.createElement('a');a.download='marsa-guest.json';a.href=URL.createObjectURL(blob);a.click();setTimeout(()=>URL.revokeObjectURL(a.href),4000);
    });
   };
   drawReport();
 }
 target.onchange=()=>{report.hidden=true;results.replaceChildren()};
 async function check(){
  report.hidden=true;scan.disabled=true;target.disabled=true;results.textContent=tr('Checking…','جارٍ الفحص…');
  try{
   const url=new URL(one('#md-url').value);if(url.origin!==location.origin)throw Error();
   const fetchLocal=async u=>fetch(u,{credentials:'omit',mode:'same-origin',redirect:'follow',signal:AbortSignal.timeout(10000)});
   const start=performance.now(),res=await fetchLocal(url);if(!res.ok||!res.headers.get('Content-Type')?.includes('text/html'))throw Error();
   const template=document.createElement('template'),source=await res.text();template.innerHTML=source;
   snapshot(template.content,source,res,performance.now()-start);
   const doc=template.content,main=doc.querySelector('main')||doc;
   results.replaceChildren();
   const headings=main.querySelectorAll('h1');
   line((headings.length===1?'✓ ':'⚠ ')+'H1 · '+headings.length);
   const imgs=[...main.querySelectorAll('img')];
   line(tr('Missing alt attributes','صور بدون خاصية وصف')+' · '+imgs.filter(i=>!i.hasAttribute('alt')).length);
   line(tr('Empty links','روابط فارغة')+' · '+main.querySelectorAll('a[href=""],a[href="#"]').length);
   line(tr('Sample email addresses','عناوين بريد تجريبية')+' · '+(main.textContent.match(/[\w.-]+@[\w.-]+\.example\b|hello@example\.com/gi)||[]).length);
   const media=[...new Set(imgs.map(i=>i.getAttribute('src')).filter(Boolean).map(s=>new URL(s,url)).filter(u=>u.origin===location.origin&&u.pathname.includes('/uploads/')).map(u=>u.href))].slice(0,12);
   let broken=0;
   for(const src of media){
    try{const r=await fetch(src,{method:'HEAD',credentials:'omit',mode:'same-origin',redirect:'error',signal:AbortSignal.timeout(4500)});if(r.ok&&r.headers.get('Content-Type')?.startsWith('image/'))continue}catch{}
    ++broken;line('⚠ '+new URL(src).pathname);
   }
   line(tr('Local images to verify / checked','صور محلية تحتاج مراجعة من إجمالي المفحوص')+' · '+broken+' / '+media.length);
  }catch{results.textContent=tr('Cannot inspect this public URL.','تعذّر فحص رابط الصفحة العام.')}
  finally{scan.disabled=false;target.disabled=false}
 }
 scan.onclick=check;
})();

(()=>{
 const f=document.querySelector('#mdesk #style form');if(!f)return;
 const field=k=>f.elements.namedItem(k), ar=document.querySelector('#mdesk').dir==='rtl';
 const optional=['page_fx','lean'];
 const keys='page_fx lean active ink accent paper radius gap base fonts quiet eco shadow arfont enfont scale small cta fluid sync agency'.split(' ');
 const upload=f.querySelector('#ms-file'), msg=f.querySelector('#ms-feedback');
 const sample=f.querySelector('#md-sample');
 const refresh=()=>{
   sample.querySelector('b').style.fontSize=field('fluid').checked?Math.min(40,Number(field('small').value))+'px':'';
   sample.querySelector('strong').style.paddingBlock=field('cta').value+'px';
   sample.style.boxShadow={none:'none',soft:'0 8px 28px #121c2515',bold:'0 18px 38px #121c2530'}[field('shadow').value];
 };
 f.addEventListener('input',refresh);refresh();
 f.querySelector('#ms-export').onclick=()=>{
   const data={format:'marsa-style-1'};
   for(const k of keys){const el=field(k);data[k]=el.type==='checkbox'?el.checked:el.value}
   const url=URL.createObjectURL(new Blob([JSON.stringify(data,null,2)],{type:'application/json'}));
   const link=document.createElement('a');link.href=url;link.download='marsa-style.json';link.click();setTimeout(()=>URL.revokeObjectURL(url),1500);
 };
 f.querySelector('#ms-upload').onclick=()=>upload.click();
 upload.onchange=async()=>{
   try{
     const file=upload.files[0]; if(!file||file.size>8192)throw Error();
     const data=JSON.parse(await file.text());if(data.format!=='marsa-style-1')throw Error();
     for(const k of keys){
       if(optional.includes(k)&&!(k in data))data[k]=field(k).checked;
       const el=field(k),v=data[k];
       if(el.type==='checkbox'?typeof v!=='boolean':typeof v!=='string'||v.length>40)throw Error();
       if(el.type==='color'&&!/^#[a-f0-9]{6}$/i.test(v))throw Error();
       if(el.type==='range'&&(!/^\d+$/.test(v)||+v<+el.min||+v>+el.max))throw Error();
       if(el.tagName==='SELECT'&&![...el.options].some(o=>o.value===v))throw Error();
     }
     for(const k of keys){const el=field(k);el[el.type==='checkbox'?'checked':'value']=data[k]}
     f.dispatchEvent(new Event('input'));msg.textContent=ar?'معاينة فقط. احفظ لتطبيقها.':'Preview only. Save to apply.';
   }catch{msg.textContent=ar?'ملف الهوية غير صالح':'Invalid preset'}
   upload.value='';
 };
})();

(()=>{
 const done=new WeakSet();
 function mount(el){
  if(done.has(el))return;done.add(el);
  const k=el.dataset.mxi,all=q=>[...el.querySelectorAll(q)].filter(x=>x.closest('[data-mxi]')===el),one=q=>all(q)[0];
  const btn=all('[data-pick]'),panes=all('.mxi-card[data-pane]'),ar=getComputedStyle(el).direction==='rtl';
  if(k==='compare'){
   const range=one('input');range.oninput=()=>el.style.setProperty('--slider',range.value+'%');
  }
  if(k==='estimate'){
   const calc=()=>{let v=+one('[data-price]').dataset.price;
    all('[data-cost]').forEach(i=>{const n=Math.max(0,Math.min(10000,Math.floor(+i.value)));
     v+=n*i.dataset.cost*(n>=i.dataset.min?1-i.dataset.rate/100:1)});
    one('output').value=v.toLocaleString(document.documentElement.lang||'en',{maximumFractionDigits:2});
   };el.addEventListener('input',calc);calc();
  }
  if(k==='near')one('[data-locate]').onclick=()=>{
    const status=one('[role=status]'),fail=()=>status.textContent=ar?'الموقع غير متاح، راجع قائمة الفروع':'Location unavailable. Browse all branches.';
    if(!navigator.geolocation)return fail();
    navigator.geolocation.getCurrentPosition(({coords})=>{
      const rad=Math.PI/180;
      for(const marker of all('[data-lat]')){
       const lat=+marker.dataset.lat,lon=+marker.dataset.lon;
       const h=Math.sin((lat-coords.latitude)*rad/2)**2+Math.cos(lat*rad)*Math.cos(coords.latitude*rad)*Math.sin((lon-coords.longitude)*rad/2)**2;
       const km=12742*Math.asin(Math.sqrt(Math.min(1,h)));marker.textContent=km.toFixed(1)+(ar?' كم':' km');
       marker.closest('.mxi-card').dataset.km=km;
      }
      one('.mxi-list').append(...panes.sort((a,b)=>a.dataset.km-b.dataset.km));status.textContent=ar?'الأقرب أولًا حسب المسافة المباشرة':'Nearest first by straight-line distance';
    },fail,{timeout:9000});
  };
  if(!btn.length)return;
  if(k==='popup'){
   const c=one('[data-trigger]'),key='marsa-open-'+location.pathname+'-'+c.dataset.key;
   const wait=Number(c.dataset.wait||0);
   const editing=window.elementorFrontend?.isEditMode?.()||document.body.classList.contains('elementor-editor-active')||new URLSearchParams(location.search).has('elementor-preview');
   let timer,played=false;
   const cleanup=()=>{clearTimeout(timer);removeEventListener('scroll',scroll);document.removeEventListener('mouseout',exit)};
   const open=i=>{
     const pane=panes[i];if(!pane||pane.open||!pane.showModal)return;
     cleanup();played=true;pane.showModal();btn[i].setAttribute('aria-expanded','true');
     if(!editing)try{
       if(wait)localStorage.setItem(key,String(Date.now()+wait*86400000));
       if(c.dataset.once)sessionStorage.setItem(key,'1');
     }catch{}
   };
   btn.forEach((b,i)=>{
     b.setAttribute('aria-haspopup','dialog');b.setAttribute('aria-expanded','false');
     b.onclick=()=>open(i);
     const pane=panes[i];
     if(!pane)return;
     pane.querySelector('[data-close]').onclick=()=>pane.close();
     pane.onclose=()=>{b.setAttribute('aria-expanded','false');pane.querySelectorAll('video').forEach(v=>v.pause())};
     if(c.dataset.outside==='yes')pane.addEventListener('click',e=>{
       if(e.target!==pane)return;
       const r=pane.getBoundingClientRect();
       if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)pane.close();
     });
   });
   const auto=()=>{
     if(!el.isConnected||played)return cleanup();
     if(document.hidden||document.querySelector('dialog[open]'))return;
     try{if((wait&&Number(localStorage.getItem(key))>Date.now())||(c.dataset.once&&sessionStorage.getItem(key)))return cleanup()}catch{}
     open(0);
   };
   function scroll(){
     const range=document.documentElement.scrollHeight-innerHeight;
     if(range>0&&scrollY>=range*Number(c.dataset.percent||50)/100)auto();
   }
   function exit(e){if(!e.relatedTarget&&e.clientY<=0)auto()}
   if(editing||!el.getClientRects().length||c.dataset.screen==='small'&&innerWidth>767||c.dataset.screen==='wide'&&innerWidth<=767)return;
   if(c.dataset.trigger==='delay')timer=setTimeout(auto,Number(c.dataset.delay||8)*1000);
   if(c.dataset.trigger==='scroll')addEventListener('scroll',scroll,{passive:true});
   if(c.dataset.trigger==='exit'&&matchMedia('(hover:hover)').matches)document.addEventListener('mouseout',exit);
   return;
  }
  const choose=index=>{
   if(k==='mega')el.classList.toggle('mxi-expanded',index>=0);
   btn.forEach((b,i)=>b.setAttribute(k==='mega'?'aria-expanded':'aria-pressed',String(i===index)));
   panes.forEach((p,i)=>{p.hidden=i!==index;if(p.hidden)p.querySelectorAll('video').forEach(v=>v.pause())});
  };
  btn.forEach((b,i)=>b.onclick=()=>choose(k==='mega'&&!panes[i].hidden?-1:i));
  if(k==='mega'){
   const nav=one('.mxi-nav');
   nav.setAttribute('role','group');
   let idle;
   const collapse=()=>{clearTimeout(idle);choose(-1)};
   nav.addEventListener('click',()=>clearTimeout(idle),true);
   el.addEventListener('keydown',e=>{
    const i=btn.indexOf(e.target);
    if(e.key==='Escape'){
     clearTimeout(idle);const last=btn.find(b=>b.getAttribute('aria-expanded')==='true');collapse();last?.focus();
    }else if(i>=0){
     const step=ar?-1:1;
     const next={ArrowLeft:i-step,ArrowRight:i+step,Home:0,End:btn.length-1}[e.key];
     if(Number.isInteger(next)){e.preventDefault();btn[(next+btn.length)%btn.length].focus()}
     if(e.key==='ArrowDown'){
      e.preventDefault();choose(i);const pane=panes[i];pane.tabIndex=-1;(pane.querySelector('a,button,input,select')||pane).focus();
     }
    }
   });
   el.addEventListener('focusout',()=>setTimeout(()=>{if(!el.contains(document.activeElement)&&!el.matches(':hover'))collapse()},0));
   document.addEventListener('pointerdown',function away(e){
    if(!el.isConnected){document.removeEventListener('pointerdown',away);return}
    if(!el.contains(e.target))collapse();
   });
   if(el.dataset.open==='hover'){
    btn.forEach((b,i)=>b.addEventListener('pointerenter',e=>{
      if(e.pointerType==='mouse'){clearTimeout(idle);idle=setTimeout(()=>choose(i),120)}
    }));
    el.addEventListener('pointerleave',()=>{clearTimeout(idle);idle=setTimeout(()=>{if(!el.contains(document.activeElement))collapse()},190)});
    el.addEventListener('pointerenter',()=>clearTimeout(idle));
   }
  }
  choose(k==='mega'?-1:0);
 }
 const init=root=>root.querySelectorAll('[data-mxi]').forEach(mount);
 init(document);
 const hook=()=>window.elementorFrontend?.hooks.addAction('frontend/element_ready/global',scope=>init(scope[0]));
 if(window.elementorFrontend?.hooks)hook();else window.jQuery?.(window).on('elementor/frontend/init',hook);
})();

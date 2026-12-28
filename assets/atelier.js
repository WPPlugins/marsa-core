(()=>{
 const init=root=>{
  if(root.dataset.ready)return;
  root.dataset.ready='1';
  const type=root.dataset.mxa,items=[...root.querySelectorAll(':scope>.mx-list>.mx-card')],output=root.querySelector('output'),rtl=getComputedStyle(root).direction==='rtl';
  const nav=root.querySelector('.mx-nav'),search=root.querySelector('.mx-search'),copy=root.querySelector('[data-mx-copy]');
  if(nav){
   const buttons=[...nav.querySelectorAll('button')];
   const show=i=>{items.forEach((item,j)=>{item.hidden=i!==j;buttons[j].setAttribute('aria-pressed',String(i===j))})};
   buttons.forEach((button,i)=>{
    button.onclick=()=>show(i);
    button.onkeydown=e=>{
     if(!['ArrowRight','ArrowLeft','End','Home'].includes(e.key))return;
     e.preventDefault();const j=e.key==='Home'?0:e.key==='End'?items.length-1:(i+items.length+((e.key==='ArrowRight')!==rtl?1:-1))%items.length;
     buttons[j].focus();show(j)
    };
   });
   nav.hidden=false;show(0);
  }
  if(search)search.oninput=()=>{
   const norm=s=>s.toLowerCase().trim().replace(/[أإآ]/g,'ا').replace(/[ً-ْـ]/g,'');
   items.forEach(card=>card.hidden=!norm(card.textContent).includes(norm(search.value)));
   output.textContent=items.filter(i=>!i.hidden).length+' / '+items.length;
  };
  if(copy)copy.onclick=async()=>{try{await navigator.clipboard.writeText(copy.dataset.mxCopy);copy.textContent=copy.dataset.mxCopy+' ✓'}catch{copy.textContent=copy.dataset.mxCopy}};
  if(type==='steps'||type==='calc'){
   const update=()=>{
    if(!output)return;
    if(type==='steps')output.textContent=root.querySelectorAll('input:checked').length+' / '+items.length;
    else output.textContent=([...root.querySelectorAll('[data-amount]')].reduce((sum,i)=>sum+Math.round(100*Number(i.dataset.amount))*Math.min(100000,Math.max(0,Math.floor(i.valueAsNumber||0))),0)/100).toLocaleString(document.documentElement.lang||'en',{maximumFractionDigits:2});
   };
   root.addEventListener('input',update);update();
  }
  if(type==='mask'){
   const title=root.querySelector('.mxa-title'),url=root.querySelector('[data-mask]')?.dataset.mask;
   if(title&&url&&/^https?:\/\//i.test(url)){
    const image=new Image();image.onload=()=>Object.assign(title.style,{backgroundImage:'url('+JSON.stringify(url)+')',backgroundClip:'text',color:'transparent'});image.src=url;
   }
  }
  if(type==='reveal'&&window.IntersectionObserver){
   const ob=new IntersectionObserver(es=>{if(es[0].isIntersecting){root.classList.add('in-view');ob.disconnect()}});ob.observe(root);
  }
  if(['perspective','spot'].includes(type)&&matchMedia('(hover:hover) and (prefers-reduced-motion:no-preference)').matches)items.forEach(card=>{
   card.onpointermove=e=>{const r=card.getBoundingClientRect(),x=(e.clientX-r.left)/r.width,y=(e.clientY-r.top)/r.height;for(const [k,v] of Object.entries({x:x*100+'%',y:y*100+'%',rx:(.5-y)*10+'deg',ry:(x-.5)*10+'deg'}))card.style.setProperty('--'+k,v)};
  });
 };
 const scan=n=>n.querySelectorAll('[data-mxa]').forEach(init);
 scan(document);
 if(window.jQuery)window.jQuery(window).on('elementor/frontend/init',()=>window.elementorFrontend.hooks.addAction('frontend/element_ready/global',el=>scan(el[0])));
})();

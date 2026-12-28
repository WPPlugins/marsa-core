(() => {
    'use strict';
    const active=new WeakSet();
    const reduced=matchMedia('(prefers-reduced-motion: reduce)');
    function mount(root){
        if(active.has(root))return;
        active.add(root);
        const key=root.dataset.ml;
        const one=sel=>root.querySelector(sel);
        const all=sel=>Array.from(root.querySelectorAll(sel));
        if(key==='counter'||key==='reveal'){
            if(reduced.matches || !window.IntersectionObserver)return;
            const observer=new IntersectionObserver(([entry])=>{
                if(!entry.isIntersecting)return;
                observer.disconnect();
                if(key==='reveal'){one('.ml-copy')?.animate?.([{opacity:.1,transform:'translateY(18px)'},{opacity:1,transform:'none'}],{duration:600});return;}
                const number=one('[data-number]');
                if(!number)return;
                const start=performance.now(),target=Number(number.dataset.number),last=number.textContent;
                function tick(time){
                    const ratio=Math.min(1,Math.max(0,(time-start)/950));
                    number.textContent=ratio===1?last:Math.round(target*(1-Math.pow(1-ratio,3))).toLocaleString(document.documentElement.lang||'en');
                    if(ratio<1)requestAnimationFrame(tick);
                }
                requestAnimationFrame(tick);
            });
            observer.observe(root);
        }
        if(key==='alert')one('button').onclick=()=>root.hidden=true;
        if(key==='coupon')one('button').onclick=async e=>{
            const btn=e.currentTarget,node=one('code');
            try {await navigator.clipboard.writeText(node.textContent);btn.textContent=btn.dataset.done;}
            catch{const range=document.createRange();range.selectNodeContents(node);getSelection().removeAllRanges();getSelection().addRange(range);}
        };
        if(key==='switch'){
            const choices=all('button');
            const panels=all('[data-panel]');
            const choose=i=>panels.forEach((p,j)=>{p.hidden=i!==j;choices[j].setAttribute('aria-pressed',String(i===j));});
            choices.slice(0,2).forEach((b,i)=>b.onclick=()=>choose(i));
            one('.ml-flex').hidden=false;choose(0);
        }
        if(key==='gallery'){
            const popup=one('dialog');
            if(!popup.showModal)return;
            one('dialog button').onclick=()=>popup.close();
            all('.ml-grid a').forEach(a=>a.onclick=e=>{
                if(!a.getAttribute('href'))return;
                e.preventDefault();
                const img=new Image();img.src=a.href;img.alt=a.textContent;
                const caption=document.createElement('figcaption');caption.textContent=a.textContent;
                one('figure').replaceChildren(img,caption);
                popup.showModal();
            });
        }
        if(key==='movies')all('details').forEach(d=>d.ontoggle=()=>{if(!d.open)d.querySelector('video').pause();else for(const el of all('details'))if(d!==el)el.open=false;});
        if(key==='zoom'){
            const frame=one('.ml-frame'),btn=one('button');
            btn.onclick=()=>btn.setAttribute('aria-pressed',String(frame.classList.toggle('is-large')));
            frame.onpointermove=e=>{const r=frame.getBoundingClientRect();frame.style.setProperty('--pos',(e.clientX-r.left)*100/r.width+'% '+(e.clientY-r.top)*100/r.height+'%');};
        }
        if(one('.ml-nav')){
            const track=one('.ml-track'),cards=[...track.children],controls=one('.ml-nav');
            let i=0;
            const select=step=>{
                i=(i+step+cards.length)%cards.length;
                if(key==='hero')cards.forEach((card,j)=>card.hidden=i!==j);
                else if(step)cards[i].scrollIntoView({behavior:reduced.matches?'instant':'smooth',block:'nearest',inline:'start'});
                one('.ml-nav output').textContent=(i+1)+' / '+cards.length;
            };
            controls.hidden=false;select(0);
            all('.ml-nav button').forEach(b=>b.onclick=()=>select(Number(b.dataset.dir)));
        }
        if(key==='top')one('button').onclick=()=>{window.scrollTo({top:0,behavior:reduced.matches?'instant':'smooth'});const el=document.querySelector('main');if(el){if(!el.hasAttribute('tabindex'))el.tabIndex=-1;el.focus({preventScroll:true});}};
        if(key==='reading'){
            const show=()=>{if(!root.isConnected){window.removeEventListener('scroll',show);return;}const h=document.documentElement.scrollHeight-innerHeight;one('progress').value=h>0?scrollY*100/h:100;};
            window.addEventListener('scroll',show,{passive:true});show();
        }
        if(key==='feed'&&one('[data-count]')){
            const limit=Number(one('[data-count]').dataset.count),more=one('[data-more]');
            let visible=limit,cat='0';
            const refresh=()=>{
                let hits=0;
                all('[data-terms]').forEach(a=>{
                    const match=cat==='0'||a.dataset.terms.split(' ').includes(cat);
                    a.hidden=!match||++hits>visible;
                });
                more.hidden=hits<=visible;
                all('[data-cat]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.cat===cat)));
            };
            all('[data-cat]').forEach(b=>b.onclick=()=>{visible=limit;cat=b.dataset.cat;refresh();});
            more.onclick=()=>{const old=all('[data-terms]:not([hidden])').length;visible+=limit;refresh();all('[data-terms]:not([hidden])')[old]?.focus();};
            one('.ml-flex').hidden=false;refresh();
        }
        if(key==='pictures')all('[data-large]').forEach(btn=>btn.onclick=()=>{const img=one('.ml-primary');if(img){img.removeAttribute('srcset');img.src=btn.dataset.large;}});
        if(key==='recent'&&one('[data-recent]')){
            const box=one('[data-recent]');
            try{
                const ids=JSON.parse(localStorage.getItem(box.dataset.recent)||'[]').filter(x=>Number.isSafeInteger(x)&&x>0).slice(0,Number(box.dataset.max));
                if(!ids.length)return;
                const url=new URL(box.dataset.url,location.href);
                url.searchParams.set('ids',ids.join(','));
                fetch(url).then(r=>r.json()).then(r=>{
                    if(!Array.isArray(r.data)||!r.data.length)return;
                    box.replaceChildren(...r.data.map(p=>{const a=document.createElement('a'),img=new Image();img.alt='';img.src=p.image;a.href=p.url;a.append(img,document.createTextNode(p.name));return a;}));
                }).catch(()=>{});
            }catch{}
        }
    }
    const scan=root=>root.querySelectorAll('[data-ml]').forEach(mount);
    scan(document);
    function bind(){window.elementorFrontend?.hooks?.addAction('frontend/element_ready/global',scope=>scan(scope[0]));}
    if(window.elementorFrontend?.hooks)bind();
    else if(window.jQuery)window.jQuery(window).one('elementor/frontend/init',bind);
})();

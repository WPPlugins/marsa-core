(() => {
    'use strict';
    const mounted = new WeakSet();
    const reduce = matchMedia('(prefers-reduced-motion: reduce)');
    let index=0;
    function init(root) {
        if (mounted.has(root)) return;
        mounted.add(root);
        const one = selector => root.querySelector(selector);
        const all = selector => [...root.querySelectorAll(selector)];
        const choices=all('[data-choice]');
        if(choices.length){
            const select=button=>{
                const key=button.dataset.choice;
                for(const node of choices) node.setAttribute('aria-pressed',String(button===node));
                for(const card of all('[data-category]')) card.hidden=root.dataset.mdk==='works' && key!=='*' && card.dataset.category!==key;
                for(const rate of all('[data-rate]')) rate.hidden=rate.dataset.rate!==key;
            };
            for(const node of choices) node.onclick=()=>select(node);
            select(choices[0]);
            one('.md-filters').hidden=false;
        }
        const magnet=one('[data-force]');
        if(magnet) {
            const move=e=>{
                if(reduce.matches || e.pointerType!=='mouse') return;
                const r=magnet.getBoundingClientRect(),force=Number(magnet.dataset.force);
                magnet.style.setProperty('--dx',((e.clientX-r.left)/r.width-.5)*2*force+'px');
                magnet.style.setProperty('--dy',((e.clientY-r.top)/r.height-.5)*2*force+'px');
            };
            const reset=()=>{magnet.style.removeProperty('--dx');magnet.style.removeProperty('--dy');};
            magnet.addEventListener('pointermove',move);
            magnet.addEventListener('pointerleave',reset);
            magnet.addEventListener('focusin',reset);
        }
        const clock=one('[data-until]');
        if(clock){
            const cells=all('[role=timer] b');
            function tick(){
                if(!root.isConnected) return;
                const left=Math.ceil(Number(clock.dataset.until)-Date.now()/1000);
                one('[role=timer]').hidden=left<=0;
                one('[role=status]').hidden=left>0;
                if(left<=0)return;
                [left/86400,left/3600%24,left/60%60,left%60].forEach((n,i)=>cells[i].textContent=String(Math.floor(n)).padStart(2,'0'));
                setTimeout(tick,1000);
            }
            tick();
        }
        const dialog=one('dialog');
        if(dialog){
            const movie=one('video');
            one('[data-show]').onclick=()=>{dialog.showModal();movie.play().catch(()=>{});};
            one('[data-hide]').onclick=()=>dialog.close();
            dialog.onclose=()=>movie.pause();
        }
        const slides=all('figure');
        if(slides.length>1 && one('.md-arrows')){
            let position=0;
            function update(dir){
                position=(position+dir+slides.length)%slides.length;
                slides.forEach((el,i)=>el.hidden=i!==position);
                one('output').textContent=(position+1)+' / '+slides.length;
            }
            update(0);
            one('.md-arrows').hidden=false;
            all('[data-dir]').forEach(btn=>btn.onclick=()=>update(Number(btn.dataset.dir)));
        }
        const nav=one('nav[data-depth]');
        if(nav) {
            const parent=nav.closest('main,article') || document;
            const list=nav.querySelector('ol');
            const headings=parent.querySelectorAll(nav.dataset.depth==='both'?'h2,h3':'h2');
            for(const h of headings){
                if(!h.textContent.trim() || h.closest('dialog,nav,header,footer,[hidden]'))continue;
                if(!h.id) {
                    let id;
                    do{id='marsa-anchor-'+(++index);}while(document.getElementById(id));
                    h.id=id;
                }
                const item=document.createElement('li'),link=document.createElement('a');
                link.textContent=h.textContent.trim();
                link.href='#'+encodeURIComponent(h.id);
                h.classList.add('mdk-anchor');
                if(h.tagName==='H3')item.classList.add('md-indent');
                item.append(link);list.append(item);
            }
            if(list.children.length)nav.hidden=false;
        }
    }
    const scan=el=>el.querySelectorAll('[data-mdk]').forEach(init);
    scan(document);
    function bind(){window.elementorFrontend?.hooks?.addAction('frontend/element_ready/global',scope=>scan(scope[0]));}
    if(window.elementorFrontend?.hooks) bind();
    else if(window.jQuery) window.jQuery(window).one('elementor/frontend/init',bind);
})();

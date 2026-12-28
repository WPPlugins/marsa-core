(() => {
    const close = keep => document.querySelectorAll('.mrf-fly[open]').forEach(d => {
        if (d !== keep) d.open = false;
    });
    document.addEventListener('click',e => close(e.target.closest('.mrf-fly')));
    document.addEventListener('focusin',e => close(e.target.closest('.mrf-fly')));
    document.addEventListener('keydown',e => {
        if(e.key !== 'Escape')return;
        const d=e.target.closest('.mrf-fly[open]');
        if(d){d.open=false;d.querySelector('summary').focus();}
    });
    const place=d=>{
        const panel=d.querySelector('.mrf-drop');
        if(!panel)return;
        panel.style.removeProperty('transform');
        const box=panel.getBoundingClientRect();
        const dx=Math.max(12-box.left,Math.min(0,document.documentElement.clientWidth-box.right-12));
        panel.style.transform='translateX('+dx+'px)';
    };
    document.addEventListener('toggle',e=>{
        const d=e.target;
        if(!d.matches?.('.mrf-fly[open]'))return;
        close(d);place(d);
        d.querySelector('input[type=search]')?.focus();
    },true);
    window.addEventListener('resize',()=>document.querySelectorAll('.mrf-fly[open]').forEach(place));
})();
(() => {
    const init=()=>{
        const path=document.querySelector('.mrf-path[data-index]');
        if(!path?.dataset.index||path.querySelector('.mrf-jump'))return;
        const headings=[...document.querySelectorAll('main h2')].filter(h=>h.getClientRects().length&&h.textContent.trim()&&!h.closest('[hidden],dialog,[aria-hidden=true],.products'));
        if(headings.length<2)return;
        const el=(parent,name,cls,text)=>{
            const child=document.createElement(name);
            if(cls)child.className=cls;
            if(text)child.textContent=text;
            parent.append(child);
            return child;
        };
        const menu=el(path,'details','mrf-fly mrf-jump');
        el(menu,'summary','',path.dataset.index+' ⌄');
        const list=el(menu,'ul','mrf-drop');
        headings.slice(0,24).forEach((h,i)=>{
            if(!h.id){
                let n=i+1;
                while(document.getElementById('mf-section-'+n))n++;
                h.id='mf-section-'+n;
            }
            h.dataset.mfAnchor='1';
            const a=el(el(list,'li'),'a','',h.textContent.trim());
            a.href='#'+encodeURIComponent(h.id);
            a.addEventListener('click',()=>{
                menu.open=false;
                h.style.setProperty('--mf-offset',((path.closest('header')?.offsetHeight||100)+52)+'px');
                if(!h.hasAttribute('tabindex'))h.tabIndex=-1;
                h.focus({preventScroll:true});
            });
        });
    };
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();

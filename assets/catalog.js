(() => {
    'use strict';
    const mounted = new WeakSet();
    const desktop = matchMedia('(min-width:1025px)');
    const mobile = matchMedia('(max-width:767px)');
    const ready = new WeakSet();
    function adapt(feed) {
        const d = feed.dataset;
        d.buy = (mobile.matches ? d.buyMobile : desktop.matches ? d.buyDesktop : d.buyTablet) || d.buyDesktop;
    }
    function adaptAll() {
        document.querySelectorAll('.marsa-product-feed[data-buy-desktop]').forEach(adapt);
    }
    for (const mq of [desktop, mobile]) mq.addEventListener('change', adaptAll);

    function stepper(group) {
        if (ready.has(group)) return;
        const card = group.closest('li.product');
        const action = card?.querySelector(':scope > a.button.product_type_simple.add_to_cart_button');
        if (!action || !action.href) return;
        const href = new URL(action.href, location.href);
        if (href.origin !== location.origin || !href.searchParams.has('add-to-cart')) return;
        const input = group.querySelector('input');
        const [less, more] = group.querySelectorAll('button');
        const min = Number(input.min), step = Number(input.step);
        const max = input.max ? Number(input.max) : Number.MAX_SAFE_INTEGER;
        const ceiling = min + Math.floor((max - min) / step) * step;
        if (!(step > 0 && ceiling > min)) return;
        function apply(raw) {
            const value = Number.isSafeInteger(raw) ? raw : min;
            const count = Math.max(min, Math.min(ceiling, min + Math.round((value - min) / step) * step));
            input.value = count;
            less.disabled = count <= min;
            more.disabled = count >= ceiling;
            action.dataset.quantity = String(count);
            // WooCommerce reads the data attribute. Older themes also read jQuery's cache.
            if (window.jQuery) window.jQuery(action).data('quantity', count);
            href.searchParams.set('quantity', String(count));
            action.href = href.href;
        }
        group.addEventListener('click', e => {
            const key = e.target.closest('button[data-mf-delta]');
            if (key) apply(Number(input.value) + Number(key.dataset.mfDelta) * step);
        });
        input.addEventListener('input', () => {
            if (input.validity.valid && input.value !== '') apply(input.valueAsNumber);
        });
        input.addEventListener('change', () => apply(input.valueAsNumber));
        input.addEventListener('keydown', e => {
            if (e.key === 'Enter') {
                e.preventDefault();
                apply(input.valueAsNumber);
                action.focus();
            }
        });
        // Covers programmatic input updates and keyboard activation of the native buy link.
        action.addEventListener('click', () => apply(group.getClientRects().length ? input.valueAsNumber : min), true);
        apply(Number(action.dataset.quantity) || min);
        group.hidden = false;
        ready.add(group);
    }
    function feedback() {
        const $ = window.jQuery;
        if (!$) return;
        const pending = new WeakMap();
        $(document.body).on('adding_to_cart.marsaFeed', (event, button, data) => {
            const el = button?.[0];
            if (!el?.closest('.marsa-product-feed')) return;
            const note = el.parentNode.querySelector('.mf-confirm');
            if (!note) return;
            note.textContent = '';
            const queue = pending.get(el) || [];
            queue.push(Number(data?.quantity || el.dataset.quantity || 1));
            pending.set(el,queue);
        }).on('added_to_cart.marsaFeed', (event, fragments, hash, button) => {
            const el = button?.[0];
            if (!el?.closest('.marsa-product-feed')) return;
            const note = el.parentNode.querySelector('.mf-confirm');
            if (!note) return;
            const n = pending.get(el)?.shift() || Number(el.dataset.quantity || 1);
            note.hidden = false;
            note.textContent = note.dataset.label + ' × ' + n;
        });
    }
    if (window.jQuery) feedback();
    else document.addEventListener('DOMContentLoaded', feedback, {once:true});
    function batches(feed) {
        if (feed.querySelector('.marsa-batch') || window.elementorFrontend?.isEditMode?.() || document.body.classList.contains('elementor-editor-active')) return;
        const count = Number(feed.dataset.batch ?? -1);
        const size = count === -1 ? (feed.closest('.mpa-section') ? 8 : 0) : count;
        if (![4,6,8,9,12,16,20,24].includes(size)) return;
        const list=feed.querySelector('ul.products');
        if(!list)return;
        const cards=[...list.children].filter(c=>c.matches('li.product:not([hidden])'));
        if(cards.length <= size || (count===-1 && cards.length <= 12))return;
        const ar=document.documentElement.lang.startsWith('ar');
        const bar=document.createElement('div'),more=document.createElement('button'),state=document.createElement('span'),meter=document.createElement('progress');
        more.type='button';more.textContent=feed.dataset.more || (ar?'عرض المزيد':'Show more');
        bar.className='marsa-batch';state.setAttribute('role','status');
        meter.setAttribute('aria-hidden','true');meter.max=cards.length;
        let limit=0;
        const advance=()=>{
            const first=cards[limit];
            limit=Math.min(cards.length,limit+size);
            cards.forEach((card,i)=>card.classList.toggle('marsa-pending',i>=limit));
            state.textContent=ar?'عرض '+limit+' من '+cards.length:limit+' of '+cards.length;
            meter.value=limit;
            if(limit===cards.length)more.hidden=true;
            if(bar.isConnected){
                const focus=first.querySelector('a[href],button')||first;
                if(focus===first)first.tabIndex=-1;
                focus.focus({preventScroll:true});first.scrollIntoView({block:'nearest'});
            }
        };
        advance();more.addEventListener('click',advance);bar.append(state,meter,more);feed.append(bar);
    }
    function init(root) {
        root.querySelectorAll('.marsa-product-feed.marsa-feed-grid[data-buy-desktop]').forEach(batches);
        root.querySelectorAll('.marsa-product-feed[data-buy-desktop]').forEach(adapt);
        root.querySelectorAll('.marsa-product-feed .mf-qty').forEach(stepper);
        root.querySelectorAll('.marsa-feed-rail').forEach(feed => {
            const list = feed.querySelector('ul.products');
            const nav = feed.querySelector('.marsa-feed-nav');
            if (!list?.firstElementChild || !nav || mounted.has(list)) return;
            mounted.add(list);
            const [prev, next] = nav.querySelectorAll('[data-step]');
            const cycle = nav.querySelector('[data-cycle]');
            const reduced = matchMedia('(prefers-reduced-motion: reduce)');
            let timer, playing = !!cycle && !reduced.matches;
            const limit = () => list.scrollWidth - list.clientWidth;
            const x = () => Math.abs(list.scrollLeft);
            const wrap = feed.dataset.loop === '1';
            function sync() {
                nav.hidden = limit() <= 2;
                prev.disabled = !wrap && x() < 2;
                next.disabled = !wrap && x() >= limit() - 2;
                if (cycle) {
                    cycle.hidden = false;
                    cycle.textContent = playing ? 'Ⅱ' : '▶';
                    cycle.setAttribute('aria-label', playing ? cycle.dataset.pause : cycle.dataset.play);
                }
            }
            function move(dir, automatic = false) {
                const style = getComputedStyle(list);
                const size = list.firstElementChild.getBoundingClientRect().width + (parseFloat(style.columnGap) || 0);
                const step = feed.dataset.skip === 'page' ? size * Math.max(1, Math.round(list.clientWidth / size)) : size;
                let target = x() + dir * step;
                if (dir > 0 && x() >= limit() - 2 && (wrap || automatic)) target = 0;
                if (dir < 0 && x() < 2 && wrap) target = limit();
                list.scrollTo({left: target * (style.direction === 'rtl' ? -1 : 1),behavior: reduced.matches ? 'instant' : 'smooth'});
            }
            function schedule() {
                clearTimeout(timer);
                if (!playing || !feed.isConnected) return;
                timer = setTimeout(() => {
                    if (!feed.isConnected) return;
                    if (!nav.hidden && !document.hidden && !feed.matches(':hover,:focus-within') && feed.getBoundingClientRect().bottom > 0 && feed.getBoundingClientRect().top < innerHeight) move(1,true);
                    schedule();
                },Math.max(3, Number(feed.dataset.delay))*1000);
            }
            nav.addEventListener('click', event => {
                const button = event.target.closest('button');
                if (!button) return;
                if (button === cycle) {playing = !playing;sync();}
                else move(Number(button.dataset.step));
                schedule();
            });
            list.addEventListener('scroll',sync,{passive:true});
            if (window.ResizeObserver) new ResizeObserver(sync).observe(list);
            sync();schedule();
        });
    }
    init(document);
    function bind() {
        window.elementorFrontend?.hooks?.addAction('frontend/element_ready/global', scope => init(scope[0]));
    }
    if (window.elementorFrontend?.hooks) bind();
    else if (window.jQuery) window.jQuery(window).one('elementor/frontend/init',bind);
})();

/* Progressive enhancements for the editable Marsa page sections. */
(() => {
    'use strict';
    const start = () => {
        if (document.body.classList.contains('elementor-editor-active') || window.elementorFrontend?.isEditMode?.() || new URLSearchParams(location.search).has('elementor-preview')) return;
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
        const motion = (el, keyframes, duration, delay = 0) => {
            if (el && el.animate && !reduced.matches) el.animate(keyframes, { duration, delay, easing: 'cubic-bezier(.2,.75,.2,1)' });
        };
        const make = (tag, cls, text) => {
            const el = document.createElement(tag);
            el.className = cls;
            if (text) el.textContent = text;
            return el;
        };
        document.querySelectorAll('.mpx').forEach(section => {
            if (section.dataset.mpx) return;
            section.dataset.mpx = '1';
            const arabic = section.classList.contains('mpa-ar');
            const tr = (en, ar) => arabic ? ar : en;
            const rtl = getComputedStyle(section).direction === 'rtl';
            const deck = section.querySelector('.mpx-deck');
            const slides = [...section.querySelectorAll('.mpx-slide')];
            if (deck && slides.length > 1) {
                let index = 0;
                const nav = make('div', 'mpx-nav');
                const prev = make('button','mpx-prev',rtl ? '→' : '←');
                const next = make('button','mpx-next',rtl ? '←' : '→');
                const status = make('span','mpx-status');
                status.setAttribute('aria-live','polite');
                status.dir = 'ltr';
                const show = (n, initial = false) => {
                    const offset = (rtl ? -1 : 1) * (n > index ? 24 : -24);
                    index = (n + slides.length) % slides.length;
                    slides.forEach((s, i) => { s.hidden = i !== index; });
                    status.textContent = String(index+1).padStart(2,'0') + ' / ' + String(slides.length).padStart(2,'0');
                    status.setAttribute('aria-label', slides[index].innerText);
                    if (!initial) motion(slides[index],[{opacity:.45,transform:'translateX('+offset+'px)'},{opacity:1,transform:'translateX(0)'}],450);
                };
                prev.type = next.type = 'button';
                prev.setAttribute('aria-label',tr('Previous step','الخطوة السابقة'));
                next.setAttribute('aria-label',tr('Next step','الخطوة التالية'));
                prev.onclick = () => show(index-1);
                next.onclick = () => show(index+1);
                nav.append(prev,status,next);
                deck.append(nav);
                show(0,true);
                deck.addEventListener('keydown', e => {
                    if (!['ArrowLeft','ArrowRight'].includes(e.key)) return;
                    e.preventDefault();
                    show(index + ((e.key === 'ArrowRight') !== rtl ? 1 : -1));
                });
                let touch;
                deck.addEventListener('touchstart', e => { touch = e.touches.length === 1 ? e.touches[0] : null; }, {passive:true});
                deck.addEventListener('touchend', e => {
                    if (!touch) return;
                    const dx = e.changedTouches[0].clientX - touch.clientX;
                    if (Math.abs(dx) > Math.max(45,Math.abs(e.changedTouches[0].clientY - touch.clientY)*1.4)) show(index + ((dx > 0) === rtl ? 1 : -1));
                    touch = null;
                }, {passive:true});
            }
            const options = [...section.querySelectorAll('.mpx-options details')];
            options.forEach(opt => opt.addEventListener('toggle',() => {
                if (!opt.open) return;
                options.forEach(other => { if (other !== opt) other.open = false; });
                motion(opt.querySelector('.mp-answer'),[{opacity:.25,transform:'translateY(-6px)'},{opacity:1,transform:'none'}],300);
            }));
            const progress = section.querySelector('.mpx-progress');
            const tasks = [...section.querySelectorAll('.mpx-tasks .mp-badge')];
            if (progress && tasks.length) {
                const meter = make('div','mpx-meter');
                const count = make('span','mpx-count');
                count.setAttribute('role','status');
                const bar = make('span','mpx-bar');
                meter.append(bar,count);
                progress.append(meter);
                const inputs = tasks.map(task => {
                    const label = make('label','mpx-label');
                    const input = make('input','mpx-input');
                    input.type = 'checkbox';
                    task.before(label);
                    label.append(input,task);
                    input.addEventListener('change', () => {
                        update();
                        motion(input,[{transform:'scale(.8)'},{transform:'scale(1.14)'},{transform:'scale(1)'}],260);
                    });
                    return input;
                });
                function update() {
                    const done = inputs.filter(t => t.checked).length;
                    bar.style.setProperty('--done', (100*done/tasks.length)+'%');
                    count.textContent = done === tasks.length ? tr('All done!','اكتملت القائمة!') : done + tr(' of ',' من ') + tasks.length;
                }
                update();
            }
        });
        if (!('IntersectionObserver' in window) || reduced.matches) return;
        const observer = new IntersectionObserver(entries => entries.forEach(({target, isIntersecting}) => {
            if (!isIntersecting) return;
            observer.unobserve(target);
            target.querySelectorAll('.md-paper,.md-feature .mp-title,.mpa-card,.mpx-compare,.mpx-slide:not([hidden]),.mpx-options,.mpx-label,.mp-image').forEach((node,i) => {
                motion(node,[{opacity:.55,transform:'translateY(18px)'},{opacity:1,transform:'none'}],620,Math.min(i,4)*65);
            });
            const n = target.querySelector('.mpx-figure .mp-title');
            if (!n || !/^\d{1,5}$/.test(n.textContent.trim()) || n.childElementCount) return;
            const original = n.textContent;
            const time = performance.now();
            const tick = now => {
                const t = Math.max(0,Math.min(1,(now-time)/970));
                if (t>=1 || reduced.matches) { n.textContent = original; return; }
                n.textContent = Math.floor(Number(original)*(1-Math.pow(1-t,3)));
                requestAnimationFrame(tick);
            };
            requestAnimationFrame(tick);
        }), {threshold:0.04});
        document.querySelectorAll('.mpa-section').forEach(el => observer.observe(el));
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',start,{once:true});
    else start();
})();

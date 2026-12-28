(() => {
    const mounted = new WeakSet();
    function setup(el) {
        if (mounted.has(el)) return;
        mounted.add(el);
        const all = selector => Array.from(el.querySelectorAll(selector));
        const dialog = el.querySelector('dialog');
        if (dialog) {
            el.querySelector('[data-open]').onclick = () => dialog.showModal();
            dialog.querySelector('[data-close]').onclick = () => dialog.close();
            dialog.onclick = event => {
                const r = dialog.getBoundingClientRect();
                if (event.target === dialog && (event.clientX<r.left || event.clientX>r.right || event.clientY<r.top || event.clientY>r.bottom)) dialog.close();
            };
        }
        const buttons = all('[data-choice]'), panes = all('[data-pane]');
        if (buttons.length) {
            el.querySelector('.mse-choices').setAttribute('role','tablist');
            const select = active => buttons.forEach((btn,i) => {
                btn.tabIndex = i===active ? 0 : -1;
                btn.setAttribute('aria-selected',String(i===active));
                panes[i].hidden = i!==active;
            });
            buttons.forEach((btn,i) => {
                btn.setAttribute('role','tab');
                panes[i].setAttribute('role','tabpanel');
                panes[i].tabIndex = 0;
                btn.onclick = () => select(i);
                btn.onkeydown = e => {
                    const dir = getComputedStyle(el).direction==='rtl' ? -1 : 1;
                    const dest = {Home:0, End:buttons.length-1, ArrowRight:i+dir, ArrowLeft:i-dir}[e.key];
                    if (dest===undefined) return;
                    e.preventDefault();
                    const n=(dest+buttons.length)%buttons.length;
                    select(n); buttons[n].focus();
                };
            });
            select(0);
        }
        const motion = el.querySelector('[data-motion]');
        const track = el.querySelector('.mse-track>div');
        if (!motion || !track?.children.length) return;
        const words = Array.from(track.children);
        const marquee = el.dataset.mse==='marquee';
        if (marquee) {
            const copy = track.cloneNode(true);
            copy.setAttribute('aria-hidden','true');
            track.after(copy);
        }
        let current=0, timer, playing=false;
        const display = () => words.forEach((word,i) => word.hidden=i!==current);
        if (!marquee) display();
        function playback(on) {
            playing=on;
            clearInterval(timer);
            motion.hidden=false;
            motion.textContent=on ? motion.dataset.pause : motion.dataset.play;
            el.classList.toggle('mse-running', on);
            if (!marquee && on) timer=setInterval(() => {
                if (!el.isConnected) {clearInterval(timer);return;}
                if (document.hidden || el.matches(':hover')) return;
                current=(current+1)%words.length;
                display();
            }, Number(motion.dataset.motion)*1000);
        }
        motion.onclick=()=>playback(!playing);
        playback(!matchMedia('(prefers-reduced-motion: reduce)').matches);
    }
    const scan = root => root.querySelectorAll('[data-mse]').forEach(setup);
    scan(document);
    function bind(){window.elementorFrontend?.hooks?.addAction('frontend/element_ready/global', scope=>scan(scope[0]));}
    if(window.elementorFrontend?.hooks)bind();
    else if(window.jQuery)window.jQuery(window).one('elementor/frontend/init',bind);
})();

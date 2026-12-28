/* Elements remain visible until the browser starts an opted-in animation. */
(() => {
	'use strict';
	if (document.documentElement.classList.contains('marsa-lite') || !Element.prototype.animate || !window.matchMedia) return;
	const reduced = matchMedia('(prefers-reduced-motion: reduce)');
	const seen = new WeakSet();
	const active = new Set();
	reduced.addEventListener?.('change', () => {
		if (reduced.matches) active.forEach(animation => animation.cancel());
	});
	function device() {
		const points = window.elementorFrontend?.config?.responsive?.activeBreakpoints;
		if (innerWidth <= (points?.mobile?.value || 767)) return 'mobile';
		if (innerWidth <= (points?.tablet?.value || 1024)) return 'tablet';
		return 'desktop';
	}
	function prepare(element) {
		if (seen.has(element)) return;
		let settings;
		try { settings = JSON.parse(element.dataset.marsaMotion); } catch { return; }
		if (!settings || !Array.isArray(settings.devices)) return;
		seen.add(element);
		function play() {
			if (reduced.matches || document.body.classList.contains('marsa-quiet') || !settings.devices.includes(device()) || element.matches(':focus-within')) return false;
			const {type,distance:d,duration:ms,easing,delay}=settings;
            const opts={duration:ms,easing,delay,fill:'backwards'};
            const effect=(n,keyframes,options=opts)=>{
                const a=n.animate(keyframes,options);active.add(a);
                const end=()=>active.delete(a);a.finished.then(end,end);return a;
            };
            if(type==='zoompan'){
                const img=element.matches('img')?element:element.querySelector('img');
                if(!img)return true;
                effect(img,[{scale:1.12,clipPath:'inset(6%)'},{scale:1,clipPath:'inset(0%)'}]);
                return true;
            }
            if(type==='transition'){
                effect(document.querySelector('main')||element,[{opacity:.3,translate:'0 10px'},{opacity:1,translate:'none'}]);
                return true;
            }
            if(type==='words'){
                const titles=element.querySelectorAll('h1,h2,h3,h4,h5,h6,.mp-copy,.mxa-title');
                titles.forEach(t=>{
                    if(!t.children.length&&t.innerText.length<300){
                        const segments=t.textContent.split(/(\s+)/);
                        t.replaceChildren(...segments.map(part=>{
                            if(!part.trim())return document.createTextNode(part);
                            const s=document.createElement('span');s.dataset.word='';s.textContent=part;return s;
                        }));
                    }
                    t.querySelectorAll('[data-word]').forEach((w,i)=>effect(w,[{opacity:0},{opacity:1}],{...opts,delay:delay+Math.min(i,20)*settings.interval}));
                });
                return true;
            }
            if(type==='float'){
                effect(element,[{translate:'0 0'},{translate:'0 '+(-d)+'px'},{translate:'0 0'}],{...opts,duration:Math.max(1200,ms*3),iterations:settings.repeat?Infinity:1});
                return true;
            }
            if(type==='smooth'){document.documentElement.style.scrollBehavior='smooth';reduced.addEventListener?.('change',()=>document.documentElement.style.scrollBehavior='');return true}
            if(type==='pin'){element.style.position='sticky';element.style.top=(d+32)+'px';return true}
            if(['pointer','cursor','magnet','progress','parallax'].includes(type)){
                if(element.dataset.mxReady)return true;
                element.dataset.mxReady=1;
                if(type==='progress'||type==='parallax'){
                    const line=document.createElement('div');
                    if(type==='progress'){
                        line.style.cssText='position:fixed;inset:0 0 auto;z-index:99999;background:var(--md-ink,#176656);height:4px;transform-origin:left;pointer-events:none';
                        document.body.append(line);
                    }
                    let frame=0;
                    const draw=()=>{
                        frame=0;
                        if(!element.isConnected){line.remove();removeEventListener('scroll',queue);removeEventListener('resize',queue);return}
                        if(reduced.matches||!settings.devices.includes(device())){element.style.translate='';line.hidden=true;return}
                        line.hidden=false;
                        if(type==='progress')line.style.transform='scaleX('+Math.max(0,Math.min(1,scrollY/Math.max(1,document.documentElement.scrollHeight-innerHeight)))+')';
                        else{
                            const r=element.getBoundingClientRect();
                            if(r.bottom>-100&&r.top<innerHeight+100)element.style.translate='0 '+Math.round(d*(r.top+r.height/2-innerHeight/2)/(innerHeight+r.height)*2)+'px';
                        }
                    };
                    const queue=()=>{if(!frame)frame=requestAnimationFrame(draw)};
                    addEventListener('scroll',queue,{passive:true});addEventListener('resize',queue);draw();return true;
                }
                if(!matchMedia('(pointer:fine)').matches)return true;
                const target=type==='magnet'?element.querySelector('a,button')||element:element;
                const dot=document.createElement('i');
                if(type==='cursor'){dot.style.cssText='position:fixed;width:30px;height:30px;border-radius:100%;pointer-events:none;background:#85bfe04d;border:1px solid #477584;z-index:99999;display:none';document.body.append(dot)}
                element.addEventListener('pointermove',e=>{
                    if(reduced.matches||!settings.devices.includes(device()))return;
                    if(type==='cursor'){Object.assign(dot.style,{display:'block',left:e.clientX-15+'px',top:e.clientY-15+'px'});return}
                    const r=element.getBoundingClientRect();
                    target.style.translate=((e.clientX-r.left)/r.width-.5)*d+'px '+((e.clientY-r.top)/r.height-.5)*d+'px';
                });
                element.addEventListener('pointerleave',()=>{target.style.translate='';dot.style.display='none'});
                return true;
            }
            const dx = (getComputedStyle(element).direction === 'rtl' ? 1 : -1) * settings.distance;
			const origins = { up: [0,settings.distance], down: [0,-settings.distance], start: [dx,0], end: [-dx,0] };
			const [x,y] = origins[settings.direction] || origins.up;
			const from = { opacity: 0 };
            if(type==='book'||type==='splitmask'||type==='spring'){
                const start={book:{transform:'perspective(950px) rotateY('+(dx>0?-32:32)+'deg)',transformOrigin:dx>0?'right':'left'},splitmask:{clipPath:'inset(0 50%)'},spring:{translate:x+'px '+y+'px',scale:.96}}[type];
                const frames=[{...start,opacity:0}];
                if(type==='spring')frames.push({translate:(-x*.16)+'px '+(-y*.16)+'px',scale:1.012,opacity:1,offset:.76});
                frames.push({opacity:1,transform:'none',clipPath:'inset(0)',translate:'0 0',scale:1});
                effect(element,frames);
                return true;
            }
			const to = { opacity: 1 };
			if (['slide','stagger'].includes(settings.type)) { from.translate = x + 'px ' + y + 'px'; to.translate = '0 0'; }
			if (settings.type === 'scale') { from.scale = '.94'; to.scale = '1'; }
			if (settings.type === 'curtain') { from.clipPath = 'inset(0 0 100% 0 round 0 0 22% 10%)'; to.clipPath = 'inset(0 0 0 0 round 0%)'; }
			if(settings.type==='wipe'){from.clipPath=dx>0?'inset(0 0 0 100%)':'inset(0 100% 0 0)';to.clipPath='inset(0)'}
            if(settings.type==='iris'){from.clipPath='circle(0% at 50% 50%)';to.clipPath='circle(72% at 50% 50%)'}
            if(settings.type==='swing'){from.rotate='-6deg';to.rotate='0deg'}
            if(settings.type==='tilt'){from.transform='perspective(850px) rotateX(20deg)';to.transform='perspective(850px) rotateX(0deg)'}
            if(settings.type==='blur'){from.filter='blur(7px)';to.filter='blur(0)'}
            const targets = ['cascade','stagger'].includes(settings.type) ? [...(element.querySelector(':scope > .e-con-inner, :scope > .elementor-widget-container') || element).children] : [element];
			targets.forEach((target, index) => {
				if (!(target instanceof HTMLElement)) return;
				const start=type==='cascade'?{opacity:0,translate:(index%2?dx:-dx)+'px '+Math.abs(dx/2)+'px'}:from;
				const animation = target.animate([start,to], { duration: settings.duration, delay: settings.delay + Math.min(index,8) * settings.interval, easing: settings.easing, fill: 'backwards' });
				active.add(animation);
				const stop = () => animation.cancel();
				target.addEventListener('focusin', stop, {once:true});
				const done = () => {active.delete(animation); target.removeEventListener('focusin', stop);};
				animation.finished.then(done, done);
			});
			return true;
		}
		if (settings.trigger === 'load' || !('IntersectionObserver' in window)) { play(); return; }
		const threshold = Math.min(settings.threshold / 100, innerHeight / Math.max(element.offsetHeight, 1) * .8);
		const observer = new IntersectionObserver(entries => {
			for (const entry of entries) {
				if (entry.isIntersecting && entry.intersectionRatio >= threshold && play() && !settings.repeat) observer.disconnect();
			}
		}, {threshold});
		observer.observe(element);
	}
	function init(root) {
		if (root.matches?.('[data-marsa-motion]')) prepare(root);
		root.querySelectorAll('[data-marsa-motion]').forEach(prepare);
	}
	init(document);
	window.addEventListener('elementor/frontend/init', () => window.elementorFrontend?.hooks.addAction('frontend/element_ready/global', scope => init(scope[0])));
})();

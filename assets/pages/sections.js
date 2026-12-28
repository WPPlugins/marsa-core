(() => {
	'use strict';
	for (const track of document.querySelectorAll('.rq-track')) {
		const buttons = track.parentElement.querySelectorAll('[data-step]');
		const rtl = getComputedStyle(track).direction === 'rtl';
		const sync = () => {
			const x = Math.abs(track.scrollLeft);
			buttons[0].disabled = x < 2;
			buttons[1].disabled = x >= track.scrollWidth - track.clientWidth - 2;
		};
		for (const btn of buttons) {
			const step = Number(btn.dataset.step);
			if (rtl) btn.textContent = step > 0 ? '←' : '→';
			btn.addEventListener('click', () => {
				const width = track.firstElementChild.getBoundingClientRect().width + parseFloat(getComputedStyle(track).columnGap);
				track.scrollBy({left:step * width * (rtl ? -1 : 1),behavior:matchMedia('(prefers-reduced-motion:reduce)').matches?'instant':'smooth'});
			});
		}
		track.addEventListener('scroll',sync,{passive:true});
		if(window.ResizeObserver) new ResizeObserver(sync).observe(track);
		sync();
	}
	for (const input of document.querySelectorAll('.rq-composed-compare input')) input.addEventListener('input',()=>input.parentElement.style.setProperty('--pos',input.value+'%'));
	for (const pin of document.querySelectorAll('.rq-pin')) {
		pin.addEventListener('toggle',()=>{
			if(!pin.open)return;
			for(const other of pin.parentElement.querySelectorAll('.rq-pin[open]'))if(other!==pin)other.open=false;
			const x=pin.getBoundingClientRect().left;
			const card=pin.querySelector('.rq-pin-card');
			card.style.setProperty('--shift',Math.min(0,document.documentElement.clientWidth-card.offsetWidth-x-10)+'px');
		});
	}
	document.addEventListener('keydown',event=>{if(event.key==='Escape')for(const el of document.querySelectorAll('.rq-pin[open]')){el.open=false;el.querySelector('summary').focus();}});
})();

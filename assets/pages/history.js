(() => {
	const target=document.getElementById('rq-review-target'),frames=document.getElementById('rq-review-frames');
	if(!target||!frames)return;
	for(const control of document.querySelectorAll('[data-rq-review]'))control.addEventListener('click',()=>{
		const item=target.selectedOptions[0];
		const langs=control.dataset.rqReview==='languages';
		const urls=langs?[['العربية',item.dataset.ar],['English',item.dataset.en]]:[[frames.dataset.old,document.getElementById('rq-snapshot').selectedOptions[0].dataset.url],[frames.dataset.new,frames.dataset.current]];
		frames.replaceChildren();
		for(const [title,url] of urls){
			const src=new URL(url);if(langs&&document.getElementById('rq-stress').checked)src.searchParams.set('marsa_sample','1');
			const panel=document.createElement('section'),h=document.createElement('h3'),iframe=document.createElement('iframe');
			h.textContent=title;iframe.title=title;iframe.src=src.href;panel.append(h,iframe);frames.append(panel);
		}
	});
})();

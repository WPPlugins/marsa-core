(() => {
	'use strict';
	const root = document.querySelector('#marsa-composer');
	if (!root || !window.Marsa?.sectionTools) return;
	const {labels, nonce, styles} = window.Marsa?.sectionTools;
	const layouts = JSON.parse(root.dataset.layouts);
	const restricted = root.dataset.restricted === '1';
	function element(parent, tag, text = '') {
		const el = document.createElement(tag);
		el.textContent = text;
		parent.append(el);
		return el;
	}
	function button(parent, text, callback) {
		const el = element(parent, 'button', text);
		el.className = 'button'; el.type = 'button';
		el.addEventListener('click', callback);
		return el;
	}
	async function request(action, values) {
		const data = new URLSearchParams({action,nonce,page:root.dataset.page,...values});
		const response = await fetch(ajaxurl,{method:'POST',body:data});
		const result = await response.json();
		if (!result.success) throw new Error();
		return result.data;
	}
	root.addEventListener('marsa:row', event => {
		const {box,row,allowed,save,rebuild} = event.detail;
		const carousel = ['rail','feature','compact'].includes(row.type);
		const editable = ['title'];
		const field = (key, tag, fallback = '') => {
			const label = element(box,'label',labels[key] + ' ');
			const input = element(label,tag);
			input.value = row[key] ?? fallback;
			input.addEventListener('input',()=>{row[key]=input.type==='number'?Number(input.value):input.value;save();});
			return input;
		};
		if (row.type==='cta') {
			editable.push('image','copy','url','label');
			for (const key of ['copy','label','url']) if (allowed(key)) field(key,key==='copy'?'textarea':'input');
		}
		if (row.type==='compare') editable.push('image','after');
		if (row.type==='scene') editable.push('image');
		if (row.type==='tiles' || carousel) editable.push('terms');
		if (carousel) {
			editable.push('count');
			if (allowed('count')) {
				const count = field('count','input',16);
				count.type='number';count.min='1';count.max='24';
			}
			if (!restricted) {
				for (const [key,options] of Object.entries({columns:['0','1','2','3'],ratio:['','1/1','4/5','16/9']})) {
					const select = field(key,'select');
					options.forEach((value,i)=>select.add(new Option(i?value:labels.default,value)));
					select.value = String(row[key] ?? options[0]);
				}
				const gap = field('gap','input',-1);
				gap.type='number';gap.min='-1';gap.max='32';
				gap.title=labels.default+' = -1';
				const results=element(box,'div');
				results.className='rq-layout-previews';results.setAttribute('aria-live','polite');
				button(box,labels.preview,async()=>{
					try {
						const variants=await request('marsa_slider_preview',{row:JSON.stringify(row)});
						results.replaceChildren();
						for (const [key,html] of Object.entries(variants)) {
							if (!html.trim()) continue;
							const panel=element(results,'section');
							element(panel,'strong',layouts[key]);
							const stage=element(panel,'div');stage.className='rq-preview-stage';
							const frame=element(stage,'iframe');
							let viewport=840;
							const resize=()=>{
								const scale=stage.clientWidth/viewport;
								if(!scale)return;
								frame.style.width=viewport+'px';
								frame.style.transform='scale('+scale+')';
								const content=frame.contentDocument?.querySelector('.rq-composed-collection');
								const h=content?Math.ceil(content.getBoundingClientRect().height)+16:380;
								frame.style.height=h+'px';stage.style.height=Math.ceil(h*scale)+'px';
							};
							frame.addEventListener('load',()=>{
								resize();
								frame.contentDocument?.fonts?.ready.then(resize);
								frame.contentDocument?.querySelectorAll('img').forEach(im=>im.addEventListener('load',resize,{once:true}));
							});
							const changeSize=element(panel,'select');
							changeSize.setAttribute('aria-label',layouts[key]+' · '+labels.preview);
							changeSize.add(new Option(labels.desktop,'840'));changeSize.add(new Option(labels.mobile,'390'));
							changeSize.onchange=()=>{viewport=Number(changeSize.value);resize();};
							if(window.ResizeObserver){const observer=new ResizeObserver(resize);observer.observe(stage.parentElement);box.addEventListener('marsa:dispose',()=>observer.disconnect(),{once:true});}
							frame.setAttribute('sandbox','allow-same-origin');frame.tabIndex=-1;frame.title=layouts[key];
							const doc=document.implementation.createHTMLDocument('');
							doc.documentElement.dir=document.documentElement.dir;
							for (const path of styles) {
								const link=doc.createElement('link');link.rel='stylesheet';link.href=path;doc.head.append(link);
							}
							const style=doc.createElement('style');style.textContent='body{margin:5px;pointer-events:none}.rq-composed-collection{margin:0}.rq-section-head{display:none}.rq-item h3{font-size:13px}';doc.head.append(style);
							const theme=window.Marsa?.sectionTools;
							doc.documentElement.style.setProperty('--rq-ink',theme.ink);
							doc.documentElement.style.setProperty('--rq-on',theme.on);
							doc.documentElement.style.setProperty('--rq-on-brand',theme.on);
							doc.documentElement.style.setProperty('--rq-accent',theme.accent);
							doc.body.className='rq-buy-'+theme.buy;
							doc.body.innerHTML=html;
							frame.srcdoc='<!doctype html>'+doc.documentElement.outerHTML;
							button(panel,labels.choose,()=>{row.type=key;rebuild();});
						}
						if (!results.children.length) results.textContent=labels.empty;
					} catch {results.textContent=labels.error;}
				});
			}
		}
		if (root.dataset.designer==='1') {
			const group=element(box,'details');element(group,'summary',labels.permissions);
			for (const key of editable) {
				const label=element(group,'label');const cb=element(label,'input');cb.type='checkbox';
				cb.checked=(row.allowed||[]).includes(key);label.append(' '+labels[key]+' ');
				cb.onchange=()=>{const set=new Set(row.allowed||[]);if(cb.checked)set.add(key);else set.delete(key);row.allowed=[...set];save();};
			}
		}
	});
	root.addEventListener('marsa:library',event=>{
		const template=document.getElementById('rq-source-pages');
		if (!template) return;
		const {rows,rebuild}=event.detail;
		const panel=element(root,'details');panel.className='rq-editor-tools';
		element(panel,'summary',labels.source);
		const pages=template.content.querySelector('select')?.cloneNode(true);
		if (!pages) return;
		pages.querySelector('option[value="'+root.dataset.page+'"]')?.remove();
		pages.removeAttribute('name');pages.removeAttribute('id');pages.setAttribute('aria-label',labels.source);panel.append(pages);
		const results=element(panel,'div');results.setAttribute('aria-live','polite');
		pages.onchange=()=>results.replaceChildren();
		button(panel,labels.load,async()=>{
			const origin=Number(pages.value);
			if (!origin) return;
			try {
				const sources=await request('marsa_source_rows',{source:origin});
				if(Number(pages.value)!==origin)return;
				results.replaceChildren();
				for (const source of sources) {
					const line=element(results,'p');element(line,'strong',source.title||layouts[source.type]);
					for (const linked of [false,true]) button(line,linked?labels.linked:labels.independent,()=>{
						if(rows.length>=32)return;
						const next=linked?{type:'shared',title:'',origin,source:source.uid,terms:[],points:[]}:{...source};
						delete next.uid;rows.push(next);rebuild();
					});
				}
				if(!sources.length)results.textContent=labels.empty;
			} catch {results.textContent=labels.error;}
		});
	});
})();

(() => {
	const picker=document.getElementById('rq-heading-picker'),output=document.getElementById('rq-heading-list'),field=document.getElementById('marsa-headings');
	if(!picker||!output||!field)return;
	picker.addEventListener('click',async()=>{
		try{
			const url=new URL(picker.dataset.url,location.href);if(url.origin!==location.origin)return;
			const res=await fetch(url);if(!res.ok)throw new Error();
			const doc=new DOMParser().parseFromString(await res.text(),'text/html');
			const titles=[...new Set([...doc.querySelectorAll('main .entry-content h2,main .entry-content h3')].map(el=>el.textContent.trim()).filter(Boolean))];
			output.replaceChildren();
			for(const title of titles){
				const label=document.createElement('label'),cb=document.createElement('input');cb.type='checkbox';
				cb.checked=!field.value.trim()||field.value.split('\n').includes(title);
				label.append(cb,' '+title);output.append(label,document.createElement('br'));
				cb.addEventListener('change',()=>{field.value=titles.filter((_,i)=>output.querySelectorAll('input')[i].checked).join('\n');});
			}
			if(!titles.length)output.textContent=output.dataset.empty;
		}catch{output.textContent=window.Marsa?.sectionTools.labels.error;}
	});
})();

(() => {
	'use strict';
	const root = document.querySelector('#marsa-composer');
	if (!root) return;
	const text = window.Marsa?.composer;
	const layouts = JSON.parse(root.dataset.layouts), terms = JSON.parse(root.dataset.terms);
	const images = JSON.parse(root.dataset.images), names = JSON.parse(root.dataset.names);
	const restricted = root.dataset.restricted === '1';
	const extra = window.Marsa?.sectionTools;
	const storage = document.querySelector('#marsa-rows');
	const rows = JSON.parse(storage.value);
	const save = () => { storage.value = JSON.stringify(rows); };
	function node(tag, label, parent) {
		const el = document.createElement(tag);
		if (label) el.textContent = label;
		parent.append(el); return el;
	}
	function button(parent, caption, action) {
		const el = node('button', caption, parent);
		el.type = 'button'; el.className = 'button'; el.onclick = action; return el;
	}
	function rebuild() { save(); render(); }
	function render() {
		root.querySelectorAll('fieldset').forEach(box=>box.dispatchEvent(new Event('marsa:dispose')));
		root.replaceChildren();
		rows.forEach((row, index) => {
			const box = node('fieldset', '', root);
			box.style.cssText = 'margin:14px 0;padding:16px;border:1px solid #c4c9c6;border-radius:6px;display:grid;gap:10px';
			row.uid ||= (window.crypto?.randomUUID?.() || (Date.now().toString(36) + Math.random().toString(36).slice(2)));
			box.id = 'rq-section-' + row.uid;
			box.tabIndex = -1;
			node('legend', layouts[row.type], box);
			const allowed = key => !restricted || (row.allowed || []).includes(key);
			const title = node('input', '', box); title.value = row.title; title.placeholder = text.title; title.setAttribute('aria-label',text.title);
			title.disabled = !allowed('title');
			if (row.type === 'shared') title.placeholder = extra.labels.override;
			title.oninput = () => { row.title = title.value; save(); };
			if (['tiles','rail','feature','compact'].includes(row.type)) {
				const label = node('label',text.categories,box); const picker = node('select','',label); picker.disabled = !allowed('terms'); picker.multiple = true; picker.style.display='block';
				Object.entries(terms).forEach(([id,name]) => picker.add(new Option(name,id,false,row.terms.includes(Number(id)))));
				picker.onchange = () => { row.terms = Array.from(picker.selectedOptions, o => Number(o.value)); save(); };
			}
			let active = 0;
			if (['scene','compare','cta'].includes(row.type)) {
				for (const key of row.type === 'compare' ? ['image','after'] : ['image']) {
					if (!allowed(key)) continue;
					button(box,key==='image'?text.image:text.after,() => {
						const frame=wp.media({library:{type:'image'},multiple:false});
						frame.on('select',()=>{const item=frame.state().get('selection').first().toJSON();row[key]=item.id;images[item.id]=item.sizes?.medium?.url||item.url;rebuild();});frame.open();
					});
					if(images[row[key]]) {
						const img=node('img','',box);img.src=images[row[key]];img.alt='';img.style.cssText='max-width:100%;width:380px;height:auto;cursor:crosshair';
						img.onclick=e=>{if(row.type!=='scene'||!row.points[active])return;const r=img.getBoundingClientRect();row.points[active].x=Math.round(100*(e.clientX-r.left)/r.width);row.points[active].y=Math.round(100*(e.clientY-r.top)/r.height);rebuild();};
					}
				}
			}
			if (!restricted && ['scene','pages'].includes(row.type)) {
				if(row.type==='scene') node('small',text.pins,box);
				row.points.forEach((pt,i)=>{
					const line=node('div','',box);
					if(row.type==='scene'){
						const pick=node('input','',line);pick.type='radio';pick.name='rq-point-'+index;pick.checked=i===0;pick.setAttribute('aria-label',names[pt.id]||String(pt.id));pick.onchange=()=>{active=i;};
					}
					node('span',names[pt.id]||String(pt.id),line);
					if(row.type==='scene') for(const axis of ['x','y']){
						const label=node('label',' '+axis.toUpperCase()+' ',line);const val=node('input','',label);val.type='number';val.min='0';val.max='100';val.value=pt[axis];val.style.width='5em';val.oninput=()=>{pt[axis]=Math.max(0,Math.min(100,Number(val.value)));save();};
					}
					button(line,text.remove,()=>{row.points.splice(i,1);rebuild();});
				});
				const input=node('input','',box);input.placeholder=text.search;input.setAttribute('aria-label',text.search);const results=node('div','',box);let timer,serial=0;
				input.oninput=()=>{clearTimeout(timer);const n=++serial;results.replaceChildren();if(!input.value.trim())return;
					timer=setTimeout(async()=>{try {const url=new URL(ajaxurl,location.href);url.search=new URLSearchParams({action:'marsa_find_items',nonce:text.nonce,term:input.value});const reply=await (await fetch(url)).json();if(n!==serial||!reply.success)return;
						reply.data.forEach(item=>button(results,item.name,()=>{names[item.id]=item.name;row.points.push({id:item.id,x:50,y:50});rebuild();}));
					}catch{results.textContent=text.search;}},220);
				};
			}
			root.dispatchEvent(new CustomEvent('marsa:row', {detail:{box,row,allowed,save,rebuild}}));
			if (restricted) return;
			const actions=node('div','',box);
			for(const [offset,label] of [[-1,text.up],[1,text.down]]) {
				const target=index+offset;const el=button(actions,label,()=>{[rows[index],rows[target]]=[rows[target],rows[index]];rebuild();});el.disabled=target<0||target>=rows.length;
			}
			button(actions,text.remove,()=>{rows.splice(index,1);rebuild();});
		});
		if (restricted) {node('small',extra.labels.locked,root);return;}
		const select=node('select','',root);select.setAttribute('aria-label',text.add);Object.entries(layouts).filter(([key])=>key!=='shared').forEach(([key,label])=>select.add(new Option(label,key)));
		button(root,text.add,()=>{rows.push({type:select.value,title:'',terms:[],image:0,after:0,points:[]});rebuild();}).disabled=rows.length>=32;
		root.dispatchEvent(new CustomEvent('marsa:library',{detail:{rows,rebuild}}));
	}
	document.addEventListener('DOMContentLoaded', () => {
		render();
		const target = document.getElementById(location.hash.slice(1));
		if (target && root.contains(target)) { target.scrollIntoView({block:'center'}); target.focus({preventScroll:true}); }
	}, {once:true});
})();

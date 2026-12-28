(() => {
	'use strict';
	const config = window.marsaCoreBuilder;
	if (!config || !document.getElementById('rqel-canvas')) return;
	const { catalog, fields, templates, strings, logicTypes } = config;
	const types = Object.assign({}, ...Object.values(catalog));
	const canvas = document.getElementById('rqel-canvas');
	const palette = document.getElementById('rqel-palette');
	let open = '',
		dragged = '';
	const t = (key) => strings[key] || key;
	function el(tag, text) {
		const node = document.createElement(tag);
		if (text) node.textContent = text;
		return node;
	}
	function button(parent, label, handler, title = '') {
		const node = el('button', label);
		node.type = 'button';
		node.title = title || label;
		node.setAttribute('aria-label', node.title);
		node.onclick = handler;
		parent.append(node);
		return node;
	}
	const typesByKey = new Map(Object.entries(logicTypes).flatMap(([kind, names]) => names.map(name => [name,kind])));
	const available = list => list.filter(f=>typesByKey.has(f.type));
	function legacy(field) {
		if (field.logic) return field.logic;
		if (!field.when) return [];
		const rules = ['', '2'].filter(k=>field['when'+k]).map(k=>({
			source:field['when'+k], op:field['compare'+k] || 'eq', value:field['equals'+k] || ''
		}));
		return [{mode:field.join||'all', rules}];
	}
	const routes = [...document.querySelectorAll('input[data-ms-logic]')].map(input=>({
		input, groups:JSON.parse(input.value), panel:input.nextElementSibling
	}));
	const countRules = groups => groups.reduce((n,g)=>n+g.rules.length,0);
	function choicesFor(f) {
		if (f.type==='yesno') return [['yes',t('Yes')],['no',t('No')]];
		if (['terms','consent'].includes(f.type)) return [['1',t('Checked')]];
		return [...new Set((f.options||'').split(/\r?\n/).slice(0,100).map(line=>line.split('|')[0].trim()).filter(Boolean))].map(v=>[v,v]);
	}
	function operators(kind) {
		const ops=[['eq',t('Equals')],['ne',t('Does not equal')]];
		if (kind==='text') ops.push(['contains',t('Contains')],['starts',t('Starts with')],['ends',t('Ends with')]);
		if (['date','number'].includes(kind)) {
			const labels = kind==='number' ? ['Greater than','At least','Less than','At most'] : ['After','On or after','Before','On or before'];
			['gt','gte','lt','lte'].forEach((k,i)=>ops.push([k,t(labels[i])]));
		}
		return ops.concat([['filled',t('Has a value')],['empty',t('Is empty')]]);
	}
	function validRule(rule, sources) {
		const f=sources.find(f=>f.id===rule.source);
		if (!f) return false;
		const kind=typesByKey.get(f.type);
		if (!operators(kind).some(([v])=>v===rule.op)) return false;
		if (['filled','empty'].includes(rule.op)) return true;
		if (!String(rule.value).trim()) return false;
		if (kind==='choice') return choicesFor(f).some(([v])=>v===rule.value);
		if (kind==='number') return Math.abs(Number(rule.value))<=1e9;
		return true;
	}
	const validGroups=(groups,sources)=>groups.every(g=>g.rules.every(r=>validRule(r,sources)));
	function menus(root,title,options,current,key,change) {
		const wrap=el('label',t(title)), select=el('select');
		select.dataset.part=key;
		for (const [value,name] of options) select.add(new Option(name,value,false,value===current));
		wrap.append(select);root.append(wrap);
		select.onchange=()=>change(select.value);
		return select;
	}
	function drawRules(root, groups, sources, commit, side=false) {
		root.replaceChildren();
		root.classList.add('ms-logic');
		const heading=el('div');
		heading.className='ms-logic-heading';
		heading.append(el('strong',t(side?'Conditions':'Conditional logic')),el('span',String(countRules(groups))));
		root.append(heading);
		const update=(selector,which=0)=>{
			commit(groups);
			drawRules(root,groups,sources,commit,side);
			if(selector) root.querySelectorAll(selector)[which]?.focus();
		};
		const addGroup=()=>{groups.push({mode:'all',rules:[{source:'',op:'eq',value:''}]});update('[data-part=source]',countRules(groups)-1);};
		if (!groups.length) {
			if (sources.length) button(root,'+ '+t('Add condition'),addGroup).className='ms-logic-add';
			else root.append(el('small',t('Add a supported field first.')));
			return;
		}
		root.append(el('small',t('Any group can match. Each group supports up to eight conditions.')));
		let rowIndex=0;
		groups.forEach((group,i)=>{
			if (i) root.append(el('b',t('OR')));
			const card=el('div');card.className='ms-logic-group';
			const bar=el('div');bar.className='ms-logic-bar';
			bar.append(el('strong',t('Group')+' '+(i+1)));
			const mode=menus(bar,'Apply when',[['all',t('All conditions')],['any',t('Any condition')]],group.mode,'mode',v=>{group.mode=v;commit(groups);});
			mode.setAttribute('aria-label',t('Apply when'));
			button(bar,'×',()=>{groups.splice(i,1);update('.ms-logic-add');},t('Remove group')).className='ms-logic-delete';
			card.append(bar);root.append(card);
			group.rules.forEach((r,j)=>{
				const position=rowIndex++;
				const line=el('div');line.className='ms-logic-row';card.append(line);
				const f=sources.find(f=>f.id===r.source), kind=typesByKey.get(f?.type);
				const sourceList=[['',t('Choose a field')],...sources.map(f=>[f.id,f.label])];
				if (!f && r.source) sourceList.push([r.source,t('Missing field')]);
				menus(line,'Condition source',sourceList,r.source,'source',v=>{
					r.source=v;r.op='eq';r.value='';update('[data-part=op]',position);
				});
				menus(line,'Comparison',operators(kind),r.op,'op',v=>{
					r.op=v;if(['empty','filled'].includes(v))r.value='';
					update('[data-part=op]',position);
				}).disabled=!f;
				const changed=v=>{r.value=v;line.classList.toggle('ms-invalid',!validRule(r,sources));commit(groups);};
				if (!['empty','filled'].includes(r.op)) {
					if (kind==='choice') {
						const opts=[['',t('Choose an option')],...choicesFor(f)];
						if (r.value && !opts.some(([v])=>v===r.value)) opts.push([r.value,t('Missing option')+' · '+r.value]);
						menus(line,'Value',opts,r.value,'value',changed);
					} else {
						const label=el('label',t('Value')),value=el('input');
						value.dataset.part='value';
						value.type=kind==='number'?'number':kind==='date'?f.type:'text';
						if (kind==='number') value.step='any';
						value.maxLength=350;value.value=r.value;value.disabled=!f;
						value.oninput=()=>changed(value.value);
						label.append(value);line.append(label);
					}
				} else line.append(el('span'));
				line.classList.toggle('ms-invalid',!validRule(r,sources));
				button(line,'−',()=>{group.rules.splice(j,1);if(!group.rules.length)groups.splice(i,1);update('.ms-logic-add');},t('Remove condition')).className='ms-logic-delete';
			});
			const more=button(card,'+ '+t('Add condition'),()=>{
				group.rules.push({source:'',op:'eq',value:''});
				update('[data-part=source]',countRules(groups.slice(0,i+1))-1);
			});
			more.disabled=group.rules.length>=8||!sources.length;
		});
		const alt=button(root,'+ '+t('Add alternative group'),addGroup);
		alt.className='ms-logic-add';alt.disabled=groups.length>=4||!sources.length;
	}
	function renderRoutes(){
		for (const {input,panel,groups} of routes) {
			const sources=available(fields);
			const save=()=>{
				input.value=JSON.stringify(groups);
				const label=input.closest('details').querySelector('summary span');
				label.textContent=groups.length?' · '+t('Conditions')+' '+countRules(groups):' · '+t('No conditions');
			};
			drawRules(panel,groups,sources,save,true);save();
		}
	}
	function sync(){
		document.getElementById('rqel-schema').value=JSON.stringify(fields);
	}
	const warning=el('p',t('Review the marked conditions before saving. Use an earlier field and a valid value.'));
	warning.className='notice notice-error';warning.hidden=true;warning.setAttribute('role','alert');
	canvas.before(warning);
	canvas.closest('form')?.addEventListener('submit', event=>{
		const broken=fields.find((f,i)=>!validGroups(legacy(f),available(fields.slice(0,i))));
		const route=routes.find(r=>!validGroups(r.groups,available(fields)));
		warning.hidden=!broken&&!route;
		if (warning.hidden) return;
		event.preventDefault();event.stopImmediatePropagation();
		if(broken){open=broken.id;render();}
		else route.panel.closest('details').open=true;
		const root=broken?canvas:route.panel;
		root.querySelector('.ms-invalid select')?.focus();
		root.querySelector('.ms-invalid')?.scrollIntoView({block:'center'});
	},true);
	function unique() {
		return 'f' + Math.random().toString(36).slice(2) + Date.now().toString(36);
	}
	function add(type) {
		if (fields.length >= 100) return;
		const first = t('First option'),
			second = t('Second option');
		const opts = {
			item: first + ' | 10\n' + second + ' | 25',
			chain: first + ' | A\n' + second + ' | B',
			imagechoice: first + ' | \n' + second + ' | ',
		};
		const field = {
			id: unique(),
			type,
			label: types[type],
			options: opts[type] || first + '\n' + second,
			rows: t('Question') + '\n' + t('Item'),
		};
		fields.push(field);
		open = field.id;
		render();
		canvas.lastElementChild.scrollIntoView({ block: 'nearest' });
	}
	function move(from, to) {
		if (from === to || to < 0 || to >= fields.length || from < 0) return;
		fields.splice(to, 0, fields.splice(from, 1)[0]);
		render();
	}
	function control(panel, field, key, title, kind = 'text', choices = null) {
		const wrap = el('label', t(title));
		const input = el(
			choices ? 'select' : kind === 'textarea' ? 'textarea' : 'input',
		);
		if (choices) {
			for (const [value, label] of choices) input.add(new Option(label, value));
		} else if (kind !== 'textarea') input.type = kind;
		if (kind === 'checkbox') {
			input.checked = !!field[key];
			wrap.className = 'rqel-check';
		} else input.value = field[key] || (choices ? choices[0][0] : '');
		input.addEventListener('input', () => {
			field[key] = kind === 'checkbox' ? input.checked : input.value;
			if (key === 'label')
				panel.previousElementSibling.querySelector('strong').textContent =
					field.label;
			sync();
		});
		if (['options','label'].includes(key)) input.addEventListener('change',renderRoutes);
		wrap.append(input);
		panel.append(wrap);
	}
	function render() {
		canvas.replaceChildren();
		fields.forEach((field, index) => {
			const card = el('article'),
				head = el('header'),
				toggle = el('button');
			toggle.type = 'button';
			toggle.append(el('strong', field.label), el('small', types[field.type]));
			const badge=el('span');badge.className='ms-rule-count';
			const refreshCount=()=>{
				const count=countRules(legacy(field));
				badge.hidden=!count;
				badge.textContent=t('Conditions')+' '+count;
			};
			refreshCount();toggle.append(badge);
			toggle.setAttribute('aria-expanded', String(open === field.id));
			toggle.onclick = () => {
				open = open === field.id ? '' : field.id;
				render();
			};
			head.append(toggle);
			button(head, '↑', () => move(index, index - 1), t('Move up')).disabled =
				!index;
			button(head, '↓', () => move(index, index + 1), t('Move down')).disabled =
				index === fields.length - 1;
			button(
				head,
				'⧉',
				() => {
					if (fields.length >= 100) return;
					const copy = { ...JSON.parse(JSON.stringify(field)), id: unique() };
					fields.splice(index + 1, 0, copy);
					open = copy.id;
					render();
				},
				t('Duplicate'),
			);
			button(
				head,
				'×',
				() => {
					fields.splice(index, 1);
					render();
				},
				t('Remove'),
			);
			head.draggable = true;
			head.ondragstart = (e) => {
				dragged = field.id;
				e.dataTransfer.setData('text/plain', field.id);
			};
			card.ondragover = (e) => e.preventDefault();
			card.ondrop = (e) => {
				e.preventDefault();
				move(
					fields.findIndex((x) => x.id === dragged),
					index,
				);
			};
			card.append(head);
			canvas.append(card);
			if (open !== field.id) return;
			const panel = el('div');
			panel.className = 'rqel-controls';
			card.append(panel);
			control(panel, field, 'label', 'Field label');
			control(panel, field, 'help', 'Help text');
			const type = field.type;
			const layout = ['section', 'info', 'divider', 'step'].includes(type);
			if (!layout) {
				control(
					panel,
					field,
					'placeholder',
					type === 'mask'
						? 'Use # for a digit, A for a letter'
						: 'Placeholder or default',
				);
				if (!['source', 'total', 'hidden', 'calc'].includes(type))
					control(panel, field, 'required', 'Required', 'checkbox');
				control(panel, field, 'half', 'Half width', 'checkbox');
			}
			if (
				[
					'select',
					'multi',
					'radio',
					'checks',
					'imagechoice',
					'chain',
					'item',
					'matrix',
					'multimatrix',
					'ranking',
				].includes(type)
			) {
				const hints = {
					imagechoice: 'Label | image URL',
					chain: 'Group | option',
					item: 'Item | unit price',
				};
				control(
					panel,
					field,
					'options',
					hints[type] || 'Options, one per line',
					'textarea',
				);
			}
			if (['matrix', 'multimatrix', 'repeat'].includes(type))
				control(
					panel,
					field,
					'rows',
					'Rows or column headings, one per line',
					'textarea',
				);
			if (
				['number', 'integer', 'range', 'currency', 'quantity'].includes(type)
			) {
				control(panel, field, 'min', 'Minimum', 'number');
				control(panel, field, 'max', 'Maximum', 'number');
			}
			if (type === 'calc') {
				const nums = [
					['', '—'],
					...fields
						.slice(0, index)
						.filter((f) =>
							[
								'number',
								'integer',
								'currency',
								'quantity',
								'range',
								'rating',
								'nps',
								'calc',
							].includes(f.type),
						)
						.map((f) => [f.id, f.label]),
				];
				control(panel, field, 'left', 'First number', 'select', nums);
				control(panel, field, 'operation', 'Operation', 'select', [
					['add', t('Add')],
					['subtract', t('Subtract')],
					['multiply', t('Multiply')],
					['divide', t('Divide')],
				]);
				control(panel, field, 'right', 'Second number', 'select', nums);
			}
			if (type === 'item')
				control(panel, field, 'qty', 'Quantity field', 'select', [
					['', t('One unit')],
					...fields
						.filter((f) => f.type === 'quantity')
						.map((f) => [f.id, f.label]),
				]);
			const sources=available(fields.slice(0,index));
			if ((sources.length || legacy(field).length) && (!layout || type==='step') && !['source','hidden','total'].includes(type)) {
				const box=el('div');panel.append(box);
				drawRules(box,legacy(field),sources,groups=>{
					field.logic=groups;
					for(const k of ['when','compare','equals','when2','compare2','equals2','join'])delete field[k];
					refreshCount();sync();
				});
			}
		});
		renderRoutes();
		sync();
	}
	function library(query = '') {
		palette.replaceChildren();
		Object.entries(catalog).forEach(([group, items]) => {
			const matches = Object.entries(items).filter(([key, label]) =>
				(key + ' ' + label).toLowerCase().includes(query.toLowerCase()),
			);
			if (!matches.length) return;
			palette.append(el('h3', group));
			const row = el('div');
			palette.append(row);
			matches.forEach(([key, label]) => button(row, label, () => add(key)));
		});
	}
	document.getElementById('rqel-search').oninput = (e) =>
		library(e.target.value);
	document.getElementById('rqel-template').onchange = (e) => {
		const key = e.target.value;
		if (!key) return;
		if (
			!fields.length ||
			window.confirm(t('Replace current fields with this template?'))
		) {
			fields.splice(0, fields.length, ...JSON.parse(JSON.stringify(templates[key])));
			routes.forEach(r=>r.groups.splice(0));
			open = fields[0].id;
			render();
		}
		e.target.value = '';
	};
	library();
	render();
})();

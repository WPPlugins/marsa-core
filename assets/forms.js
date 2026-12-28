(() => {
	'use strict';
	function uuid() {
		if (window.crypto?.randomUUID) return window.crypto.randomUUID();
		if (!window.crypto?.getRandomValues) return '';
		const b = crypto.getRandomValues(new Uint8Array(16));
		b[6] = (b[6] & 15) | 64;
		b[8] = (b[8] & 63) | 128;
		const hex = Array.from(b, (x) => x.toString(16).padStart(2, '0')).join('');
		return [
			hex.slice(0, 8),
			hex.slice(8, 12),
			hex.slice(12, 16),
			hex.slice(16, 20),
			hex.slice(20),
		].join('-');
	}
	function setup(form) {
		if (form.dataset.ready) return;
		form.dataset.ready = '1';
		const steps = Array.from(form.querySelectorAll('[data-step]'));
		const fields = Array.from(form.querySelectorAll('.rqel-field'));
		const byId = new Map(fields.map((f) => [f.dataset.key, f]));
		const feedback = form.querySelector('.rqel-feedback');
		let index = 0,
			busy = false;
		form.elements.token.value = uuid() || form.elements.token.value;
		function show(i, focus = false) {
			if (steps[i]?.dataset.skip === '1') i = 0;
			index = i;
			steps.forEach((s, n) => {
				s.hidden = n !== i;
			});
			if (focus) {
				steps[i].tabIndex = -1;
				steps[i].focus();
			}
		}
		function values(box) {
			if (!box || box.hidden) return [];
			return [...box.querySelectorAll('input,select,textarea')].flatMap((n) => {
				if (
					n.disabled ||
					(['radio', 'checkbox'].includes(n.type) && !n.checked)
				)
					return [];
				return n.multiple && n.tagName === 'SELECT'
					? [...n.selectedOptions].map((o) => o.value)
					: [n.value];
			});
		}
		const logic = new Map();
		for (const node of [...steps, ...fields]) {
			if (!node.dataset.logic) continue;
			try { logic.set(node, JSON.parse(node.dataset.logic)); }
			catch { logic.set(node, false); }
		}
		function passes({source, op, value, kind}) {
			const box = byId.get(source);
			if (!box || box.hidden || box.closest('[data-step]')?.dataset.skip === '1') return false;
			const entries = values(box).map(v => v.trim()).filter(v => v !== '');
			if (op === 'empty') return !entries.length;
			if (op === 'filled') return !!entries.length;
			if (!entries.length) return op === 'ne';
			const numeric = kind === 'number';
			const a = numeric ? Number(entries[0]) : entries[0];
			const b = numeric ? Number(value) : value;
			switch (op) {
				case 'eq': return numeric ? a === b : entries.includes(b);
				case 'ne': return numeric ? a !== b : !entries.includes(b);
				case 'contains': return a.includes(b);
				case 'starts': return a.startsWith(b);
				case 'ends': return a.endsWith(b);
				case 'gt': return a > b;
				case 'gte': return a >= b;
				case 'lt': return a < b;
				case 'lte': return a <= b;
				default: return false;
			}
		}
		function eligible(box) {
			if (!logic.has(box)) return true;
			const groups = logic.get(box);
			return groups && groups.some(group => group.mode === 'any'
				? group.rules.some(passes) : group.rules.every(passes));
		}
		const sendButton = form.querySelector('[type=submit]');
		function adjacent(delta) {
			for(let i=index+delta;steps[i];i+=delta) if(steps[i].dataset.skip!=='1')return i;
			return index;
		}
		function refresh() {
			let total = 0;
			steps.forEach(step=>{
				const skip=!eligible(step)||(step.dataset.question&&!eligible(byId.get(step.dataset.question)));
				step.dataset.skip=skip?'1':'0';
				step.querySelectorAll('.rqel-field').forEach((box) => {
				if (logic.has(box) || logic.has(step) || step.dataset.question) {
					box.hidden = skip || !eligible(box);
					box.querySelectorAll('input,select,textarea,button').forEach((n) => {
						if (box.hidden && !n.disabled) {
							n.dataset.offByLogic = '1';
							n.disabled = true;
						} else if (!box.hidden && n.dataset.offByLogic) {
							delete n.dataset.offByLogic;
							n.disabled = false;
						}
					});
				}
				const c = box.querySelector('[data-operation]');
				if (c) {
					const read = (k) => {
						const box = byId.get(k);
						if (!box || box.hidden) return NaN;
						const value =
							box.querySelector('[data-operation]')?.textContent ??
							values(box)[0];
						return !value || value === '—' ? NaN : Number(value);
					};
					const a = read(c.dataset.left),
						b = read(c.dataset.right);
					const n = {
						add: a + b,
						subtract: a - b,
						multiply: a * b,
						divide: a / b,
					}[c.dataset.operation];
					c.textContent = Number.isFinite(n)
						? String(Math.round(n * 1e4) / 1e4)
						: '—';
				}
				const range = box.querySelector('[data-range]');
				if (range) range.textContent = box.querySelector('input').value;
			});
			});
			const active = steps.filter(s=>s.dataset.skip!=='1');
			const last = active[active.length-1];
			active.forEach((s,i)=>{
				const next = s.querySelector('[data-next]');
				if(next)next.hidden=s===last;
				const progress=s.querySelector('.rqel-progress');
				if (progress) {
					const counter=progress.querySelector('bdi');
					if(counter) counter.textContent=(i+1)+' / '+active.length;
					progress.hidden=active.length===1;
					const track=progress.querySelector('.ms-progress-track');
					if (track && progress.dataset.length!==String(active.length)) {
						progress.dataset.length=String(active.length);
						const segments=progress.dataset.style==='segments' && active.length<=16;
						track.replaceChildren();
						for (let j=0;j<(segments?active.length:1);j++) {
							const part=document.createElement('i');
							const fill=document.createElement('span');
							fill.style.width=(segments?(j<=i?100:0):100*(i+1)/active.length)+'%';
							part.append(fill); track.append(part);
						}
					}
				}
			});
			if(!last.contains(sendButton))last.querySelector('.rqel-actions').append(sendButton);
			form
				.querySelectorAll('select[data-prices]:not(:disabled)')
				.forEach((s) => {
					const q = s.dataset.qty;
					const amount = q ? values(byId.get(q))[0] || 0 : 1;
					total +=
						Math.round((+JSON.parse(s.dataset.prices)[s.value] || 0) * 100) *
						(+amount || 0);
				});
			form.querySelectorAll('[data-total]').forEach((o) => {
				o.textContent = (total / 100).toFixed(2) + ' ' + o.dataset.total;
			});
		}
		for (const box of fields) {
			const parent = box.querySelector('[data-chain-parent]');
			if (parent) {
				const child = box.querySelector('[data-chain-child]');
				const groups = Array.from(child.querySelectorAll('optgroup'));
				const change = () => {
					child.replaceChildren(child.options[0]);
					const g = groups.find((n) => n.label === parent.value);
					if (g) child.append(g.cloneNode(true));
				};
				parent.addEventListener('change', change);
				change();
			}
			const list = box.querySelector('[data-repeat-list]');
			if (list) {
				const template = list.firstElementChild.cloneNode(true);
				const fix = () =>
					Array.from(list.children).forEach((row, i) =>
						row.querySelectorAll('input').forEach((n) => {
							n.name = n.name.replace(/\[\d+\](?=\[\d+\]$)/, '[' + i + ']');
						}),
					);
				box.querySelector('[data-add-row]').onclick = () => {
					if (list.children.length < 20) {
						const row = template.cloneNode(true);
						list.append(row);
						fix();
						row.querySelector('input')?.focus();
					}
				};
				list.onclick = (e) => {
					const b = e.target.closest('[data-remove-row]');
					if (!b) return;
					const row = b.closest('[data-repeat-row]');
					if (list.children.length > 1) row.remove();
					else
						row.querySelectorAll('input').forEach((n) => {
							n.value = '';
						});
					fix();
				};
			}
			const canvas = box.querySelector('canvas');
			if (!canvas) continue;
			const ctx = canvas.getContext('2d'),
				hidden = box.querySelector('input[type=hidden]');
			let paths = [],
				current = null,
				points = 0;
			function point(e) {
				const r = canvas.getBoundingClientRect();
				return [
					Math.round(
						Math.max(0, Math.min(600, ((e.clientX - r.left) * 600) / r.width)),
					),
					Math.round(
						Math.max(0, Math.min(180, ((e.clientY - r.top) * 180) / r.height)),
					),
				];
			}
			canvas.onpointerdown = (e) => {
				if (paths.length >= 80 || points >= 4000) return;
				canvas.setPointerCapture(e.pointerId);
				current = [point(e)];
				paths.push(current);
				points++;
				ctx.beginPath();
				ctx.moveTo(...current[0]);
				ctx.strokeStyle = getComputedStyle(canvas).color;
				ctx.lineWidth = 2.8;
				ctx.lineCap = 'round';
			};
			canvas.onpointermove = (e) => {
				if (!current || points >= 4000) return;
				const p = point(e);
				current.push(p);
				points++;
				ctx.lineTo(...p);
				ctx.stroke();
			};
			canvas.onpointerup = canvas.onpointercancel = () => {
				current = null;
				hidden.value = JSON.stringify(paths);
			};
			box.querySelector('[data-clear-sign]').onclick = () => {
				paths = [];
				current = null;
				points = 0;
				hidden.value = '';
				ctx.clearRect(0, 0, 600, 180);
			};
		}
		function clearFieldError(field) {
			const note = field.querySelector('[data-marsa-error]');
			if (!note) return;
			field.querySelectorAll('[aria-invalid="true"]').forEach((control) => {
				control.removeAttribute('aria-invalid');
				const refs = (control.getAttribute('aria-describedby') || '').split(/\s+/).filter((id) => id && id !== note.id);
				if (refs.length) control.setAttribute('aria-describedby', refs.join(' '));
				else control.removeAttribute('aria-describedby');
			});
			field.removeAttribute('aria-invalid');
			note.remove();
		}
		function markFieldError(field, message) {
			clearFieldError(field);
			const control = field.querySelector('input:not([type=hidden]):not(:disabled),textarea:not(:disabled),select:not(:disabled)');
			if (!control) return;
			const note = document.createElement('p');
			note.className = 'marsa-field-error';
			note.dataset.marsaError = '';
			note.id = 'marsa-error-' + form.elements.token.value + '-' + field.dataset.key;
			note.textContent = message;
			field.append(note);
			field.setAttribute('aria-invalid', 'true');
			control.setAttribute('aria-invalid', 'true');
			control.setAttribute('aria-describedby', ((control.getAttribute('aria-describedby') || '') + ' ' + note.id).trim());
			control.focus();
		}
		form.addEventListener('input', (event) => {
			const field = event.target.closest('.rqel-field');
			if (field && field.hasAttribute('aria-invalid')) clearFieldError(field);
		});
		function check(step) {
			for (const n of step.querySelectorAll('input,select,textarea')) {
				if (!n.disabled && !n.checkValidity()) {
					n.reportValidity();
					return false;
				}
			}
			return true;
		}
		form.querySelectorAll('[data-prev],[data-next]').forEach((b) => {
			b.hidden = false;
			b.onclick = () => {
				if (b.hasAttribute('data-prev')) show(adjacent(-1), true);
				else if (check(steps[index])) show(adjacent(1), true);
			};
		});
		form.addEventListener('input', refresh);
		form.addEventListener('change', refresh);
		const drafts = form.querySelector('.marsa-drafts');
		let discard = () => {};
		if (drafts) {
			const revision = form.elements.revision.value;
			const key = 'marsa:form:' + [location.pathname,form.elements.form_id.value,form.elements.src.value].join(':');
			const allowed = new Set('text textarea number integer currency quantity date time datetime-local month week color select multi checks radio yesno range rating nps item imagechoice company job country'.split(' '));
			const controls = fields.filter(box=>allowed.has(box.dataset.type)).flatMap(box=>Array.from(box.querySelectorAll('input:not([type=hidden]),select,textarea')));
			const button = id => drafts.querySelector('[data-draft='+id+']');
			const status = drafts.querySelector('[role=status]');
			function state(has) {button('load').hidden = button('clear').hidden = !has;}
			function read() {
				const raw = sessionStorage.getItem(key);
				if (!raw) return null;
				const saved = JSON.parse(raw);
				if (saved?.revision===revision && saved.expires>Date.now() && Array.isArray(saved.values)) return saved;
				sessionStorage.removeItem(key);
				return null;
			}
			discard = () => {try {sessionStorage.removeItem(key);} catch {} drafts.hidden = true;};
			drafts.hidden=false;
			try {state(!!read());} catch {state(false);}
			const choice = el => ['checkbox','radio'].includes(el.type);
			drafts.onclick = event => {
				const action = event.target.closest('[data-draft]')?.dataset.draft;
				if (!action || busy) return;
				try {
					if (action==='save') {
						const values = controls.map(el => el.disabled ? null : choice(el) ? el.checked : el.multiple ? [...el.selectedOptions].map(opt=>opt.value) : el.value);
						sessionStorage.setItem(key,JSON.stringify({values,revision,step:index,expires:Date.now()+86400000}));
						state(true);
						status.textContent=drafts.dataset.saved;
					} else if (action==='clear') {
						sessionStorage.removeItem(key);
						state(false);
						status.textContent=drafts.dataset.removed;
					} else {
						const data=read();
						if (!data || data.values.length!==controls.length) {state(false); throw Error();}
						controls.forEach((el,n)=>{
							const v=data.values[n];
							if (choice(el)) el.checked = v===true;
							else if (el.multiple) [...el.options].forEach(opt=>opt.selected=Array.isArray(v) && v.includes(opt.value));
							else el.value=typeof v==='string' ? v : '';
						});
						refresh();
						show(Number.isInteger(data.step) && steps[data.step] ? data.step : 0,true);
						status.textContent=drafts.dataset.loaded;
					}
				} catch { status.textContent=drafts.dataset.fail; }
			};
		}
		const cloud = form.querySelector('.marsa-account');
		if(cloud){
			const keys=JSON.parse(cloud.dataset.keys);
			const controls=k=>[...(byId.get(k)?.querySelectorAll('input:not([type=hidden]),select,textarea')||[])];
			cloud.hidden=false;
			cloud.onclick=async e=>{
				const mode=e.target.closest('[data-cloud]')?.dataset.cloud;
				if(!mode || busy)return;
				busy=true;
				const status=cloud.querySelector('[role=status]');
				status.textContent='…';
				try {
					const data=new FormData();
					for(const name of ['form_id','src','revision'])data.set(name,form.elements[name].value);
					data.set('action','marsa_draft');
					data.set('mode',mode);
					data.set('auth',cloud.dataset.auth);
					if(mode==='save'){
						const answers={};
						for(const key of keys){
							answers[key]=controls(key).flatMap(n=>n.disabled || (['checkbox','radio'].includes(n.type)&&!n.checked) ? [] : n.multiple ? [...n.selectedOptions].map(o=>o.value) : [n.value]);
						}
						data.set('answers',JSON.stringify(answers));
						data.set('step',String(index));
					}
					const res=await fetch(form.dataset.endpoint,{method:'POST',body:data,credentials:'same-origin'});
					const result=await res.json();
					if(!result.success)throw Error();
					if(mode==='load'){
						for(const key of keys){
							const vals=result.data.answers[key]||[];
							for(const n of controls(key)){
								if(['checkbox','radio'].includes(n.type))n.checked=vals.includes(n.value);
								else if(n.multiple)[...n.options].forEach(opt=>opt.selected=vals.includes(opt.value));
								else n.value=vals[0]??'';
							}
						}
						refresh();
						show(steps[result.data.step]?result.data.step:0,true);
					}
					status.textContent=result.data.message;
				} catch {status.textContent=cloud.dataset.error;}
				finally {busy=false;}
			};
		}
		const guard = form.querySelector('.marsa-turnstile');
		let widget = null;
		const renewGuard = () => {
			if (widget !== null) window.turnstile?.reset(widget);
		};
		if (guard) {
			let tries = 0;
			// The widget script may arrive after this one, or after a popup inserts the form.
			const draw = () => {
				if (!window.turnstile?.render) {
					if (++tries < 100) setTimeout(draw, 200);
					return;
				}
				widget = window.turnstile.render(guard, {
					sitekey: guard.dataset.key,
					appearance: 'interaction-only',
					language: document.documentElement.lang.split('-')[0] || 'auto',
				}) ?? null;
			};
			draw();
		}
		form.noValidate = true;
		show(0);
		refresh();
		form.addEventListener('submit', async (e) => {
			e.preventDefault();
			if (busy) return;
			refresh();
			for (let i = 0; i <= index; i++) {
				const bad = [
					...steps[i].querySelectorAll('input,select,textarea'),
				].find((n) => !n.disabled && !n.checkValidity());
				if (bad) {
					show(i);
					bad.reportValidity();
					return;
				}
			}
			if (index !== adjacent(1)) {
				show(adjacent(1), true);
				return;
			}
			busy = true;
			const submit = form.querySelector('[type=submit]');
			submit.disabled = true;
			form.setAttribute('aria-busy', 'true');
			feedback.textContent = '';
			fields.forEach(clearFieldError);
			try {
				const post = async (body) => (await fetch(form.dataset.endpoint, {
					method: 'POST',
					body,
					credentials: 'same-origin',
				})).json();
				let result = await post(new FormData(form));
				if (!result.success && result.data?.code === 'expired') {
					// A page cache can outlive the request key. Ask for a current one and send the same answers once more.
					const ask = new FormData();
					ask.set('action', 'marsa_form_key');
					ask.set('form_id', form.elements.form_id.value);
					const fresh = await post(ask);
					if (fresh.success && fresh.data.revision === form.elements.revision.value) {
						form.elements.nonce.value = fresh.data.nonce;
						result = await post(new FormData(form));
					}
				}
				feedback.textContent = result.data?.message || form.dataset.network;
				if (result.success) {
					discard();
					if(cloud)cloud.hidden=true;
					if(guard)guard.hidden=true;
					steps.forEach((s) => {
						s.hidden = true;
					});
					feedback.focus();
					if(form.dataset.pdf==='1'&&!result.data?.redirect&&result.data?.receipt)window.marsaReceipt?.(form,feedback,result.data.receipt);
                    if (result.data?.redirect) {
						const target = new URL(result.data.redirect, location.href);
						if (target.origin === location.origin) location.assign(target.href);
					}
				} else {
					const field = byId.get(result.data?.field);
					if (field) {
						show(steps.indexOf(field.closest('[data-step]')));
						markFieldError(field, feedback.textContent);
					} else feedback.focus();
					renewGuard();
				}
			} catch {
				feedback.textContent = form.dataset.network;
				feedback.focus();
			} finally {
				busy = false;
				submit.disabled = false;
				form.removeAttribute('aria-busy');
			}
		});
	}
	function init(root = document) {
		if (root.matches?.('.rqel-form')) setup(root);
		root.querySelectorAll?.('.rqel-form').forEach(setup);
	}
	init();
	new MutationObserver((records) =>
		records.forEach((record) =>
			record.addedNodes.forEach((n) => {
				if (n.nodeType === 1) init(n);
			}),
		),
	).observe(document.body, { childList: true, subtree: true });
})();

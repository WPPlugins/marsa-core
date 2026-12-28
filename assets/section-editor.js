(() => {
	const data = window.marsaCoreSectionEditor;
	if (!data || !document.querySelector('#rqel-kind')) return;
	const { specs, items, labels, layout } = data;
	const kind = document.querySelector('#rqel-kind'),
		layoutCtl = document.querySelector('#rqel-layout'),
		list = document.querySelector('#rqel-section-items');
	const t = (k) => labels[k] || k,
		sync = () => {
			document.querySelector('#rqel-items-json').value = JSON.stringify(items);
		};
	function make(tag, text) {
		const n = document.createElement(tag);
		if (text) n.textContent = text;
		return n;
	}
	function btn(text, onClick) {
		const n = make('button', text);
		n.type = 'button';
		n.className = 'button';
		n.onclick = onClick;
		return n;
	}
	let opened = -1;
	function draw() {
		const spec = specs[kind.value];
		list.replaceChildren();
		items.forEach((item, i) => {
			const card = make('details');
			card.open = opened === i;
			const title = make('summary', item.title || t('Item'));
			card.append(title);
			list.append(card);
			const grid = make('div');
			grid.className = 'rqel-section-controls';
			card.append(grid);
			for (const [key, label] of Object.entries(spec[3])) {
				if (key === 'image' || key === 'after_image') {
					const slot = make('div'),
						info = make('span', item[key] ? ' #' + item[key] : '');
					slot.append(make('strong', label));
					slot.append(
						btn(t('Select image'), () => {
							const frame = wp.media({
								title: t('Select image'),
								multiple: false,
								library: { type: 'image' },
							});
							frame.on('select', () => {
								item[key] = frame.state().get('selection').first().get('id');
								info.textContent = ' #' + item[key];
								sync();
							});
							frame.open();
						}),
						btn(t('Clear image'), () => {
							item[key] = 0;
							info.textContent = '';
							sync();
						}),
						info,
					);
					grid.append(slot);
					continue;
				}
				const wrap = make('label', label),
					input = make(key === 'body' ? 'textarea' : 'input');
				input.value = item[key] || '';
				if (key === 'body') input.rows = 4;
				if (key === 'number' && kind.value === 'reviews') {
					input.type = 'number';
					input.min = 1;
					input.max = 5;
				}
				input.addEventListener('input', () => {
					item[key] = input.value;
					if (key === 'title') title.textContent = input.value || t('Item');
					sync();
				});
				wrap.append(input);
				grid.append(wrap);
			}
			const actions = make('div');
			actions.className = 'rqel-row-actions';
			card.append(actions);
			for (const [direction, label] of [
				[-1, 'Move up'],
				[1, 'Move down'],
			]) {
				const b = btn(t(label), () => {
					items.splice(i + direction, 0, items.splice(i, 1)[0]);
					opened = i + direction;
					draw();
				});
				b.disabled = !items[i + direction];
				actions.append(b);
			}
			actions.append(
				btn(t('Remove'), () => {
					items.splice(i, 1);
					opened = -1;
					draw();
				}),
			);
		});
		sync();
	}
	function updateKind(chosen) {
		layoutCtl.replaceChildren();
		Object.entries(specs[kind.value][2]).forEach(([v, l]) =>
			layoutCtl.add(new Option(l, v)),
		);
		if (chosen && [...layoutCtl.options].some((o) => o.value === chosen))
			layoutCtl.value = chosen;
		document.querySelectorAll('[data-setting]').forEach((n) => {
			n.hidden =
				n.dataset.setting === 'autoplay'
					? kind.value !== 'reviews'
					: kind.value !== 'faq';
		});
		draw();
	}
	kind.onchange = () => updateKind('');
	document.querySelector('#rqel-add-item').onclick = () => {
		if (items.length >= 60) return;
		items.push({});
		opened = items.length - 1;
		draw();
		list.lastElementChild?.querySelector('input')?.focus();
	};
	updateKind(layout);
})();

(() => {
	'use strict';
	document.querySelectorAll('.marsa-core-image-field').forEach(field => {
		const select = field.querySelector('[data-rq-select]');
		const id = field.querySelector('input');
		const preview = field.querySelector('[data-rq-preview]');
		let frame;
		select.addEventListener('click', () => {
			if (!frame) {
				frame = wp.media({ title: select.getAttribute('aria-label'), library: { type: 'image' }, multiple: false });
				frame.on('select', () => {
					const item = frame.state().get('selection').first().toJSON();
					id.value = item.id;
					const image = new Image(100);
					image.alt = '';
					image.src = item.sizes?.thumbnail?.url || item.url;
					preview.replaceChildren(image);
				});
			}
			frame.open();
		});
		field.querySelector('[data-rq-clear]').addEventListener('click', () => {
			id.value = '0'; preview.replaceChildren();
		});
	});
})();

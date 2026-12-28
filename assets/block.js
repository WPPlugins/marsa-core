(() => {
	const h = wp.element.createElement,
		data = window.marsaCoreFormBlock;
	if (!data) return;
	const ServerRender =
		wp.serverSideRender.ServerSideRender ||
		wp.serverSideRender.default ||
		wp.serverSideRender;
	const settings = {
		apiVersion: 3,
		title: data.title,
		icon: 'feedback',
		category: 'widgets',
		attributes: { form: { type: 'string', default: '' } },
		edit({ attributes, setAttributes }) {
			const control = () =>
				h(wp.components.SelectControl, {
					label: data.choose,
					value: attributes.form,
					options: [
						{ label: data.choose, value: '' },
						...Object.entries(data.forms).map(([value, label]) => ({
							value,
							label,
						})),
					],
					onChange: (form) => setAttributes({ form }),
				});
			return h(
				'div',
				wp.blockEditor.useBlockProps(),
				h(
					wp.blockEditor.InspectorControls,
					null,
					h(wp.components.PanelBody, { title: data.title }, control()),
				),
				attributes.form
					? h(
							wp.components.Disabled,
							null,
							h(ServerRender, { block: 'marsa-core/form', attributes }),
						)
					: control(),
			);
		},
		save() {
			return null;
		},
	};
	for (const name of ['marsa-core/form', 'riwaqo-elements/form']) {
		if (!wp.blocks.getBlockType(name)) {
			const visible = name.startsWith('marsa-core/');
			wp.blocks.registerBlockType(name, { ...settings, supports: { inserter: visible } });
		}
	}
})();

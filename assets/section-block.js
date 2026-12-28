(() => {
	const d = window.marsaCoreSectionBlock;
	if (!d) return;
	const h = wp.element.createElement,
		S =
			wp.serverSideRender.ServerSideRender ||
			wp.serverSideRender.default ||
			wp.serverSideRender;
	const settings = {
		apiVersion: 3,
		title: d.title,
		category: 'design',
		icon: 'layout',
		attributes: { section: { type: 'integer', default: 0 } },
		edit({ attributes, setAttributes }) {
			const pick = () =>
				h(wp.components.SelectControl, {
					label: d.choose,
					value: String(attributes.section),
					options: [
						{ label: d.choose, value: '0' },
						...Object.entries(d.items).map(([value, label]) => ({
							value,
							label,
						})),
					],
					onChange: (v) => setAttributes({ section: Number(v) }),
				});
			return h(
				'div',
				wp.blockEditor.useBlockProps(),
				h(
					wp.blockEditor.InspectorControls,
					null,
					h(wp.components.PanelBody, { title: d.title }, pick()),
				),
				attributes.section
					? h(
							wp.components.Disabled,
							null,
							h(S, { block: 'marsa-core/section', attributes }),
						)
					: pick(),
			);
		},
		save() {
			return null;
		},
	};
	for (const name of ['marsa-core/section', 'riwaqo-elements/section']) {
		if (!wp.blocks.getBlockType(name)) {
			const visible = name.startsWith('marsa-core/');
			wp.blocks.registerBlockType(name, { ...settings, supports: { inserter: visible } });
		}
	}
})();

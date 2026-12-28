(() => {
    'use strict';
    // Editor open/close, widget re-selection and undo can all recreate the controls.
    const target = 'select[data-setting="action_preset"]';
    const scope = node => node.closest('#elementor-panel') || node.closest('.elementor-controls-stack');
    function update(box) {
        const select = scope(box)?.querySelector(target);
        if (!select) return;
        box.querySelectorAll('[data-mf-style]').forEach(b => {
            b.setAttribute('aria-pressed', String(b.dataset.mfStyle === select.value));
        });
    }
    document.addEventListener('toggle', event => {
        if (event.target.matches?.('.mf-picker[open]')) update(event.target);
    }, true);
    document.addEventListener('click', event => {
        const button = event.target.closest?.('.mf-picker button[data-mf-style]');
        if (!button) return;
        const select = scope(button)?.querySelector(target);
        if (!select || select.disabled || ![...select.options].some(o => o.value === button.dataset.mfStyle)) return;
        event.preventDefault();
        select.value = button.dataset.mfStyle;
        select.dispatchEvent(new Event('change',{bubbles:true}));
        update(button.closest('.mf-picker'));
    });
    document.addEventListener('change', event => {
        if (event.target.matches?.(target)) scope(event.target)?.querySelectorAll('.mf-picker').forEach(update);
    });
})();

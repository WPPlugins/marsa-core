/*
 * Block checkout batches address updates. Keep the native order action in its
 * calculating state until the last edit has settled. The buyer submits the
 * order normally. No click interception, retries, storage or network calls.
 */
(() => {
    'use strict';
    let timer, finish;
    const address = '.wc-block-checkout__shipping-fields,.wc-block-checkout__billing-fields';
    function onEdit(event) {
        const field = event.target;
        if (!(field instanceof Element) || !field.matches('input,select,textarea') ||
            !field.closest(address) || !field.closest('form.wc-block-checkout__form')) return;
        const data = window.wp && window.wp.data;
        if (!data || !data.select || !data.dispatch) return;
        const cart = data.select('wc/store/cart');
        const checkout = data.dispatch('wc/store/checkout');
        if (!cart || typeof cart.isCustomerDataUpdating !== 'function' ||
            !checkout || typeof checkout.disableCheckoutFor !== 'function') return;

        clearTimeout(timer);
        if (!finish) {
            const idle = new Promise(resolve => { finish = resolve; });
            checkout.disableCheckoutFor(() => idle);
        }
        // Allow the WC address debounce to run, including a follow-up batch
        // when a second field changed while the first request was pending.
        const started = Date.now();
        let quietSince = started;
        function settle() {
            const now = Date.now();
            if (cart.isCustomerDataUpdating()) quietSince = now;
            if (now - quietSince < 1900 && now - started < 8000) {
                timer = setTimeout(settle, 100);
                return;
            }
            const release = finish;
            finish = null;
            release();
        }
        timer = setTimeout(settle, 100);
    }
    document.addEventListener('input', onEdit, true);
})();

/* Renew the request key of a cached stock alert form, then let it post as usual. */
(() => {
	'use strict';
	document.addEventListener('submit', async (event) => {
		const form = event.target;
		if (!form.matches?.('form.marsa-wait[data-key-endpoint]') || form.dataset.fresh) return;
		event.preventDefault();
		form.dataset.fresh = '1';
		try {
			const data = new FormData();
			data.set('action', 'marsa_form_key');
			data.set('pid', form.elements.pid.value);
			const response = await fetch(form.dataset.keyEndpoint, { method: 'POST', body: data, credentials: 'same-origin' });
			const result = await response.json();
			if (result.success) form.elements.marsa_nonce.value = result.data.nonce;
		} catch { /* The key printed with the page may still be valid. */ }
		HTMLFormElement.prototype.submit.call(form);
	});
})();

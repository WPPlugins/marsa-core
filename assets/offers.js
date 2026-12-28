(() => {
    'use strict';
    for (const bar of document.querySelectorAll('[data-marsa-end]')) {
        const deadline = Number(bar.dataset.marsaEnd) * 1000;
        const display = bar.querySelector('strong');
        function tick() {
            const seconds = Math.ceil((deadline - Date.now()) / 1000);
            if (!Number.isFinite(seconds) || seconds <= 0) {
                bar.hidden = true;
                return;
            }
            const days = Math.floor(seconds / 86400);
            const clock = [Math.floor(seconds / 3600) % 24, Math.floor(seconds / 60) % 60, seconds % 60];
            const prefix = days ? days + ' ' + bar.dataset.days + ' · ' : '';
            display.textContent = prefix + clock.map(n => String(n).padStart(2,'0')).join(':');
            setTimeout(tick, 1000);
        }
        tick();
    }
})();

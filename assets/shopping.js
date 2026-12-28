(() => {
    'use strict';
    const cfg = window.marsaShopping;
    if (!cfg || !window.HTMLDialogElement || !window.fetch) return;

    const paths = {
        saved: 'M20.8 5.8a5.5 5.5 0 0 0-7.8 0l-1 1-1-1a5.5 5.5 0 0 0-7.8 7.8L12 22l8.8-8.4a5.5 5.5 0 0 0 0-7.8Z',
        quick: 'M2 12S6 5 12 5s10 7 10 7-4 7-10 7S2 12 2 12Zm13 0a3 3 0 1 0-6 0 3 3 0 1 0 6 0Z',
        compare: 'M4 5h6v14H4zM14 5h6v14h-6z',
        recent: 'M3 5v5h5M3 10a9 9 0 1 1 1 7M12 7v5l3 2'
    };
    const limits = {saved: 24, compare: 4, recent: 12};
    const keys = Object.keys(limits).filter(k => cfg.tools[k]);
    let persistent = true;
    function read(key) {
        try {
            const values = JSON.parse(localStorage.getItem(cfg.key + key) || '[]');
            if (!Array.isArray(values)) return [];
            return [...new Set(values.filter(id => Number.isSafeInteger(id) && id > 0))].slice(0,limits[key]);
        } catch {
            persistent = false;
            return [];
        }
    }
    const lists = Object.fromEntries(keys.map(key => [key, read(key)]));
    function store(key, ids) {
        lists[key] = ids;
        try {
            localStorage.setItem(cfg.key + key, JSON.stringify(ids));
        } catch {
            persistent = false;
        }
    }
    const current = Number(cfg.viewed);
    if (current && lists.recent) {
        store('recent', [current, ...lists.recent.filter(id => id !== current)].slice(0, limits.recent));
    }
    function node(tag, text, cls) {
        const el = document.createElement(tag);
        if (text != null) el.textContent = text;
        if (cls) el.className = cls;
        return el;
    }
    function button(text, action) {
        const el = node('button', text);
        el.type = 'button';
        el.addEventListener('click', action);
        return el;
    }
    function icon(key) {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('aria-hidden', 'true');
        const path = document.createElementNS(svg.namespaceURI, 'path');
        path.setAttribute('d', paths[key]);
        svg.append(path);
        return svg;
    }
    const live = node('div', null, 'marsa-shop-status');
    live.setAttribute('role', 'status');
    const popup = node('dialog', null, 'marsa-product-dialog');
    const heading = node('h2');
    heading.id = 'marsa-panel-title';
    popup.setAttribute('aria-labelledby',heading.id);
    const close = button('×', () => popup.close());
    close.setAttribute('aria-label', cfg.close);
    const header = node('div', null, 'marsa-panel-header');
    header.append(heading,close);
    const body = node('div',null,'marsa-panel-body');
    body.setAttribute('aria-live','polite');
    popup.append(header,body);
    document.body.append(live,popup);
    let timer;
    function announce(message) {
        clearTimeout(timer);
        live.textContent = message;
        timer = setTimeout(() => { live.textContent = ''; }, 2900);
    }
    function update() {
        document.querySelectorAll('[data-marsa-open]').forEach(el => {
            const key = el.dataset.marsaOpen;
            if (lists[key]) el.querySelector('span').textContent = lists[key].length;
        });
        document.querySelectorAll('[data-marsa-action]').forEach(el => {
            const key = el.dataset.marsaAction;
            const id = Number(el.closest('[data-marsa-id]').dataset.marsaId);
            if (lists[key]) el.setAttribute('aria-pressed',String(lists[key].includes(id)));
        });
    }
    function mount() {
        const first = document.querySelector('.marsa-item-tools');
        if (first && keys.length && !document.querySelector('.marsa-list-bar')) {
            const area = first.closest('.rq-collection, .rq-composed-collection, .products, .wc-block-product-template, .rq-look') || first.parentElement;
            const bar = node('div',null,'marsa-list-bar');
            keys.forEach(key => {
                const el = node('button',cfg.tools[key]);
                el.type = 'button';
                el.dataset.marsaOpen = key;
                el.append(node('span'));
                bar.append(el);
            });
            area.before(bar);
        }
        document.querySelectorAll('.marsa-list-bar, .marsa-item-tools').forEach(el => {
            el.hidden = false;
            el.querySelectorAll('button').forEach(control => {
                const key = control.dataset.marsaOpen || control.dataset.marsaAction;
                if (key && !control.querySelector('svg')) control.prepend(icon(key));
            });
        });
        update();
    }

    function price(item) {
        const p = node('div',null,'marsa-list-price');
        // WooCommerce price markup is filtered by wp_kses_post on the server.
        p.innerHTML = item.price || '—';
        return p;
    }
    function productLink(item, text) {
        const link = node('a',text);
        link.href = item.url;
        return link;
    }
    function image(item) {
        const img = node('img');
        img.src = item.image;
        img.alt = '';
        img.loading = 'lazy';
        return img;
    }
    function remove(key, id) {
        store(key, lists[key].filter(value => value !== id));
        update();
        openPanel(key);
    }
    function removeButton(item,key) {
        const el = button(cfg.remove, () => remove(key,item.id));
        el.setAttribute('aria-label',cfg.remove + ' · ' + item.name);
        return el;
    }
    function comparison(items) {
        const scroll = node('div',null,'marsa-table-scroll');
        scroll.tabIndex = 0;
        const table = node('table');
        const head = table.createTHead().insertRow();
        head.append(node('th',cfg.product));
        const rows = table.createTBody();
        const fields = new Set();
        items.forEach(item => {
            const cell = node('th');
            cell.scope = 'col';
            cell.append(image(item),productLink(item,item.name),removeButton(item,'compare'));
            head.append(cell);
            Object.keys(item.attributes).forEach(key => fields.add(key));
        });
        function row(label, render) {
            const tr = rows.insertRow();
            const title = node('th',label);
            title.scope = 'row';
            tr.append(title);
            items.forEach(item => tr.insertCell().append(render(item)));
        }
        row(cfg.price,price);
        row(cfg.stock,item => item.stock);
        fields.forEach(field => row(field,item => item.attributes[field] || '—'));
        scroll.append(table);
        return scroll;
    }
    function card(item,key) {
        const article = node('article',null,'marsa-list-product');
        const info = node('div');
        info.append(productLink(item,item.name),price(item),node('small',item.stock));
        if (key === 'quick') {
            if (item.description) info.append(node('p',item.description));
            const terms = node('dl');
            Object.entries(item.attributes).forEach(([k,v]) => terms.append(node('dt',k),node('dd',v)));
            info.append(terms);
            const links = node('div',null,'marsa-quick-links');
            if (item.buy) {
                const buy = node('a',item.label);
                buy.href = item.buy;
                links.append(buy);
            }
            links.append(productLink(item,cfg.view));
            info.append(links);
        } else {
            info.append(removeButton(item,key));
        }
        article.append(image(item),info);
        return article;
    }
    let pending;
    let activeKey;
    popup.addEventListener('close', () => { pending?.abort(); activeKey = null; });
    popup.addEventListener('click', event => {
        if (event.target !== popup) return;
        const bounds = popup.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) popup.close();
    });
    async function openPanel(key, id) {
        pending?.abort();
        const request = new AbortController();
        pending = request;
        activeKey = key;
        const ids = key === 'quick' ? [id] : lists[key];
        popup.dataset.view = key;
        heading.textContent = cfg.tools[key];
        body.replaceChildren(node('p',cfg.loading));
        if (!popup.open) popup.showModal();
        close.focus({preventScroll:true});
        if (!ids.length) {
            body.replaceChildren(node('p',cfg.empty));
            return;
        }
        try {
            const url = new URL(cfg.endpoint,location.href);
            url.searchParams.set('ids', ids.join(','));
            const response = await fetch(url, {signal:request.signal,cache:'no-store'});
            const result = await response.json();
            if (request.signal.aborted) return;
            if (!response.ok || !result.success || !Array.isArray(result.data)) throw new Error();
            const items = result.data;
            body.replaceChildren();
            if (!items.length) body.append(node('p',cfg.unavailable));
            else if (key === 'compare') body.append(comparison(items));
            else items.forEach(item => body.append(card(item,key)));
            if (key !== 'quick') {
                const footer = node('div',null,'marsa-list-footer');
                footer.append(node('small',persistent ? cfg.device : cfg.temporary),button(cfg.clear, () => {
                    store(key,[]);
                    update();
                    openPanel(key);
                }));
                body.append(footer);
            }
        } catch (error) {
            if (!request.signal.aborted) body.replaceChildren(node('p',cfg.error),button(cfg.retry,() => openPanel(key,id)));
        }
    }
    document.addEventListener('click', event => {
        const control = event.target.closest('[data-marsa-action],[data-marsa-open]');
        if (!control) return;
        event.preventDefault();
        if (control.dataset.marsaOpen) return openPanel(control.dataset.marsaOpen);
        const key = control.dataset.marsaAction;
        const id = Number(control.closest('[data-marsa-id]').dataset.marsaId);
        if (key === 'quick') return openPanel(key,id);
        const values = lists[key];
        const selected = values.includes(id);
        if (!selected && values.length >= limits[key]) {
            announce(key === 'compare' ? cfg.limit : cfg.savedLimit);
            return;
        }
        store(key,selected ? values.filter(value => value !== id) : [id,...values]);
        update();
        announce(selected ? cfg.removed : cfg.added);
    });
    window.addEventListener('storage', event => {
        keys.forEach(key => {
            if (!event.key || event.key === cfg.key + key) {
                lists[key] = read(key);
                if (popup.open && key === activeKey) openPanel(key);
            }
        });
        update();
    });
    window.addEventListener('pageshow', event => {
        if (!event.persisted || !persistent) return;
        keys.forEach(key => { lists[key] = read(key); });
        update();
    });
    mount();
    new MutationObserver(records => {
        const added = records.some(record => [...record.addedNodes].some(el =>
            el.nodeType === 1 && (el.matches('.marsa-item-tools,.marsa-list-bar') || el.querySelector('.marsa-item-tools,.marsa-list-bar'))));
        if (added) mount();
    }).observe(document.body,{childList:true,subtree:true});
})();

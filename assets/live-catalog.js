/* WooCommerce owns the server query, loop, permissions, prices and add-to-cart controls. */
(() => {
  'use strict';
  const selector = 'main.marsa-shop[data-marsa-view]';
  let main = document.querySelector(selector);
  if (!main?.querySelector('.rq-shop-tools') || !window.fetch || !window.AbortController ||
      !history.pushState || !window.marsaArchiveLabels) return;
  const labels = window.marsaArchiveLabels;
  const message = document.createElement('div');
  message.className = 'screen-reader-text';
  message.setAttribute('role','status');
  message.setAttribute('aria-atomic','true');
  const error = document.createElement('div');
  error.setAttribute('role','alert');
  error.className = 'marsa-catalog-notice';
  main.before(message, error);
  let pending;
  let lastPage = location.pathname + location.search;
  const archiveClass = /^(?:rq-catalog-.+|woocommerce-shop|tax-product_cat|tax-product_tag|tax-pa_.+|term-.+|archive|post-type-archive(?:-product)?|paged(?:-\d+)?|search(?:-results|-no-results)?)$/;
  const links = '.marsa-categories a, .marsa-browse a, .rq-refine-chips a, .rq-refine-actions a, nav.woocommerce-pagination a.page-numbers';
  function allowed(url) {
    return url.origin === location.origin && !url.hash && !url.username && !url.password &&
      !['add-to-cart','remove_item','undo_item','wc-ajax','_wpnonce','action','preview','customize_changeset_uuid'].some(k => url.searchParams.has(k));
  }
  function formURL(form) {
    const url = new URL(form.getAttribute('action') || location.href, location.href);
    const values = new URLSearchParams(new FormData(form));
    for (const [name,value] of [...values]) {
      if (!value && (name.startsWith('filter_') || name === 'rating_filter' || name === 'min_price' || name === 'max_price')) {
        values.delete(name);
        if (name.startsWith('filter_')) values.delete('query_type_' + name.slice(7));
      }
    }
    if (form.matches('.woocommerce-ordering')) {
      const base = main.querySelector('.rq-refine-form');
      if (base) {
        url.pathname = new URL(base.action).pathname;
        values.delete('paged');
      }
    }
    url.hash = '';
    url.search = values.toString();
    return url;
  }
  function report(url) {
    const retry = document.createElement('button');
    retry.type = 'button';
    retry.textContent = labels.retry;
    retry.onclick = () => navigate(url);
    const fallback = document.createElement('a');
    fallback.href = url.href;
    fallback.textContent = labels.open;
    error.replaceChildren(labels.failed,retry,fallback);
    message.textContent = '';
    retry.focus({preventScroll:true});
  }
  function synchronize(doc) {
    document.title = doc.title;
    for (const name of [...document.body.classList]) {
      if (archiveClass.test(name)) document.body.classList.remove(name);
    }
    for (const name of doc.body.classList) {
      if (archiveClass.test(name)) document.body.classList.add(name);
    }
    for (const rel of ['canonical','prev','next']) {
      const old = document.head.querySelector('link[rel="'+rel+'"]');
      const fresh = doc.head.querySelector('link[rel="'+rel+'"]');
      if (fresh && old) old.href = fresh.getAttribute('href');
      else if (fresh) document.head.append(document.importNode(fresh,true));
      else old?.remove();
    }
  }
  async function navigate(url, back = false) {
    pending?.abort();
    const controller = new AbortController();
    pending = controller;
    const timer = setTimeout(() => controller.abort(), 18000);
    error.replaceChildren();
    main.querySelector('.rq-refine-dialog[open]')?.close();
    main.setAttribute('aria-busy','true');
    message.textContent = labels.loading;
    try {
      const response = await fetch(url, {credentials:'same-origin', mode:'same-origin',signal:controller.signal, headers:{Accept:'text/html'}});
      if (!response.ok || !(response.headers.get('content-type') || '').includes('text/html')) throw new Error();
      const target = new URL(response.url);
      const html = await response.text();
      if (pending !== controller) return;
      if (controller.signal.aborted) throw new Error();
      const doc = new DOMParser().parseFromString(html,'text/html');
      const next = doc.querySelector(selector);
      // A product redirect, interactive block or custom third-party script needs a normal page load.
      if (!allowed(target) || !next?.querySelector('.rq-shop-tools') ||
          next.querySelector('script, [data-wp-interactive], [data-elementor-type]') ||
          next.querySelector('.rq-refine-widgets') || doc.documentElement.lang !== document.documentElement.lang) {
        location.assign(url.href);
        return;
      }
      const replacement = document.importNode(next,true);
      if (!back && target.href !== location.href) history.pushState({...history.state,marsaCatalog:true},'',target.href);
      if (back && target.href !== location.href) history.replaceState(history.state,'',target.href);
      lastPage = location.pathname + location.search;
      synchronize(doc);
      main.replaceWith(replacement);
      main = replacement;
      main.dispatchEvent(new CustomEvent('marsa:catalog',{bubbles:true, detail:{url:location.href}}));
      const summary = main.querySelector('.woocommerce-result-count, .woocommerce-no-products-found');
      message.textContent = summary?.textContent.trim() || labels.updated;
      if (!back) {
        const focus = summary || main;
        focus.setAttribute('tabindex','-1');
        focus.focus({preventScroll:true});
        const controls = main.querySelector('.marsa-archive-nav:not(:empty), .rq-shop-tools');
        if (controls.getBoundingClientRect().top < 0 || controls.getBoundingClientRect().top > innerHeight) {
          controls.scrollIntoView({block:'start',behavior:'instant'});
        }
      }
    } catch {
      if (pending !== controller) return;
      if (back) location.reload();
      else report(url);
    } finally {
      clearTimeout(timer);
      if (pending === controller) {
        pending = null;
        main.removeAttribute('aria-busy');
      }
    }
  }
  document.addEventListener('click', event => {
    if (event.defaultPrevented || event.button !== 0 || event.shiftKey || event.ctrlKey || event.altKey || event.metaKey) return;
    const link = event.target.closest(links);
    if (!link || !main.contains(link) || link.target || link.hasAttribute('download')) return;
    const url = new URL(link.href);
    if (!allowed(url)) return;
    event.preventDefault();
    navigate(url);
  });
  document.addEventListener('submit',event => {
    const form = event.target;
    if (event.defaultPrevented || !main.contains(form) || !form.matches('form.rq-refine-form, form.woocommerce-ordering') || form.method !== 'get') return;
    const url = formURL(form);
    if (!allowed(url)) return;
    event.preventDefault();
    navigate(url);
  });
  // WooCommerce binds a direct change handler on initial load only.
  document.addEventListener('change',event => {
    if (!main.contains(event.target) || !event.target.matches('.woocommerce-ordering select.orderby')) return;
    const form = event.target.form;
    if (!form) return;
    const url = formURL(form);
    if (!allowed(url)) return;
    event.stopPropagation();
    navigate(url);
  },true);
  window.addEventListener('popstate',() => {
    pending?.abort();
    pending = null;
    main.removeAttribute('aria-busy');
    error.replaceChildren();
    message.textContent = '';
    if (lastPage === location.pathname + location.search) return;
    const url = new URL(location.href);
    url.hash = '';
    if (!allowed(url)) return location.reload();
    navigate(url,true);
  });
})();

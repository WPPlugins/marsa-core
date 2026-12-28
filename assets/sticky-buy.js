(() => {
  'use strict';
  const bar = document.querySelector('.marsa-buy[data-product]');
  if (!bar) return;
  const product = document.getElementById('product-' + bar.dataset.product);
  const form = product?.querySelector('.summary form.cart');
  const native = form?.querySelector('button.single_add_to_cart_button');
  if (!native || !form) return;
  const submit = bar.querySelector('.marsa-buy-go');
  const price = bar.querySelector('.marsa-buy-price');
  const basePrice = [...price.childNodes].map(node => node.cloneNode(true));
  const options = [...form.querySelectorAll('.variations select')];
  const variation = form.querySelector('input.variation_id');
  const quantity = form.querySelector('input.qty');
  const dock = document.querySelector('nav.rq-dock, nav.rq-mobile-shop');
  const spacer = document.createElement('div');
  spacer.setAttribute('aria-hidden','true');
  bar.after(spacer);
  let past = false;
  function size() {
    if (bar.hidden) {
      spacer.style.height = '0px';
      return;
    }
    const offset = dock?.getBoundingClientRect().height || 0;
    bar.style.bottom = offset + 'px';
    spacer.style.height = bar.offsetHeight + 'px';
  }
  function missing() {
    return !!variation && (Number(variation.value) < 1 || options.some(select => !select.value));
  }
  function blocked() {
    return native.disabled || native.classList.contains('disabled') || native.classList.contains('loading') ||
      native.getAttribute('aria-disabled') === 'true';
  }
  function refresh() {
    const choose = missing() || (!!variation && blocked());
    submit.querySelector('span').textContent = choose ? submit.dataset.select : submit.dataset.add;
    submit.disabled = native.classList.contains('loading') || (!choose && blocked());
    const active = [...options].map(select => select.value ? select.selectedOptions[0]?.textContent.trim() : '').filter(Boolean);
    bar.querySelector('.marsa-buy-variant').textContent = active.join(' · ');
    const qty = bar.querySelector('.marsa-buy-qty');
    qty.hidden = !quantity || Number(quantity.value) <= 1;
    qty.textContent = qty.hidden ? '' : '× ' + quantity.value;
    const variationPrice = form.querySelector('.woocommerce-variation-price .price');
    const nodes = !choose && variationPrice ? variationPrice.childNodes : basePrice;
    price.replaceChildren(...[...nodes].map(node => node.cloneNode(true)));
    bar.hidden = !past || !native.isConnected || (!native.getClientRects().length && !choose);
    size();
  }
  function focusOptions() {
    const select = options.find(el => !el.value) || options[0];
    const target = select?.hidden ? select.closest('td')?.querySelector('.rq-choices button:not(:disabled)') : select;
    (target || native).focus({preventScroll:true});
    (target || form).scrollIntoView({block:'center',behavior:'instant'});
  }
  submit.addEventListener('click', () => {
    if (missing() || blocked()) { focusOptions(); return; }
    // Keep WooCommerce validation, quantity, extensions and the selected variation intact.
    if (form.reportValidity()) native.click();
  });
  form.addEventListener('input',refresh);
  form.addEventListener('change',refresh);
  if (window.jQuery) window.jQuery(form).on('show_variation hide_variation reset_data woocommerce_variation_has_changed',refresh);
  new MutationObserver(refresh).observe(native,{attributes:true,attributeFilter:['class','disabled','aria-disabled']});
  let scheduled = false;
  function checkPosition() {
    if (scheduled) return;
    scheduled = true;
    window.requestAnimationFrame(() => {
      scheduled = false;
      const next = form.getBoundingClientRect().bottom < 0;
      if (past !== next) {
        past = next;
        refresh();
      }
    });
  }
  // A jump from above to below the form may not cross an observer threshold.
  window.addEventListener('scroll',checkPosition,{passive:true});
  if (window.IntersectionObserver) new IntersectionObserver(checkPosition).observe(form);
  if (window.ResizeObserver) {
    const resize = new ResizeObserver(size);
    resize.observe(bar);
    if (dock) resize.observe(dock);
  }
  window.addEventListener('resize',() => { size(); checkPosition(); },{passive:true});
  window.addEventListener('pageshow',() => { refresh(); checkPosition(); });
  checkPosition();
  refresh();
})();

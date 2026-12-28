jQuery(function ($) {
    'use strict';
    const panel=document.getElementById('mk-panel');
    if (!panel) return;
    const box=panel.querySelector('.mk-setup'), list=box.querySelector('.mk-rows');
    const add=box.querySelector('.mk-add'), enabled=panel.querySelector('[name=marsa_kit_on]');
    let index=Number(box.dataset.count);
    function update(){
        box.hidden=!enabled.checked;
        box.querySelectorAll('select,input').forEach(n=>n.disabled=!enabled.checked);
        const rows=[...list.querySelectorAll('.mk-row')];
        const count=rows.reduce((n,row)=>n+(row.querySelector('select').value ? Number(row.querySelector('input').value)||0 : 0),0);
        box.querySelector('output').textContent=rows.length+' / '+box.dataset.max+'   ·   × '+count;
        add.disabled=rows.length>=Number(box.dataset.max);
        list.querySelectorAll('.mk-remove').forEach(b=>b.disabled=rows.length<=2);
    }
    enabled.addEventListener('change', update);
    $(list).on('input change','input,select',update);
    list.addEventListener('click',e=>{
        const button=e.target.closest('.mk-remove');
        if (!button || button.disabled) return;
        const row=button.closest('.mk-row');
        const select=$(row).find('select');
        if(select.hasClass('select2-hidden-accessible'))select.selectWoo('destroy');
        row.remove();update();add.focus();
    });
    add.addEventListener('click',()=>{
        if(list.childElementCount>=Number(box.dataset.max))return;
        const fragment=box.querySelector('template').content.cloneNode(true);
        fragment.querySelectorAll('[name]').forEach(el=>el.name=el.name.replace('ROWINDEX',String(index)));
        index++;
        list.append(fragment);
        $(document.body).trigger('wc-enhanced-select-init');
        update();
        list.lastElementChild.querySelector('.select2-selection,select:not(.select2-hidden-accessible)')?.focus();
    });
    update();
});

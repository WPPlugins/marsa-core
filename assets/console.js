(() => {
    const root = document.querySelector('.ms-console');
    if (!root) return;
    const boxes = [...root.querySelectorAll('[data-key]')];
    const notice = root.querySelector('#ms-notice');
    const search = root.querySelector('#ms-filter');
    const file = root.querySelector('#ms-file');
    const group=root.querySelector('#ms-group');
    const wizard = root.querySelector('#ms-wizard');
    if (wizard?.showModal) {
        const start = root.querySelector('#ms-start');
        const first=wizard.querySelector('fieldset'), second=wizard.querySelector('#ms-confirm');
        let suggested = [];
        const choose=()=>{first.hidden=false;second.hidden=true;};
        start.hidden=false;
        start.onclick=()=>{choose();wizard.showModal();};
        wizard.querySelector('#ms-back').onclick=()=>{choose();first.querySelector(':checked').focus();};
        wizard.querySelector('#ms-cancel').onclick=()=>wizard.close();
        wizard.querySelector('#ms-next').onclick=()=>{
            const mode = first.querySelector(':checked').value;
            suggested = boxes.filter(box=>{
                const id = box.dataset.key;
                if(box.dataset.group==='modules') return box.checked;
                if (mode==='service') return !['tools','commerce'].includes(box.dataset.group);
                if (mode==='shop') return !['marsa-section-projects','marsa-section-pricing','marsa-section-team','marsa-section-services','marsa-section-steps'].includes(id);
                return true;
            });
            const list = second.querySelector('ul');
            list.replaceChildren(...suggested.map(box=>{
                const li=document.createElement('li');
                li.textContent=box.parentNode.textContent;
                return li;
            }));
            first.hidden=true;second.hidden=false;
            wizard.querySelector('#ms-review').focus();
        };
        wizard.querySelector('#ms-review').onclick=()=>{
            for (const box of boxes) box.checked=suggested.includes(box);
            group.value='all';search.value='';search.oninput();
            wizard.close();
            search.focus();
        };
    }
    group.onchange=()=>search.oninput();
    search.onkeydown = e => { if (e.key === 'Enter') e.preventDefault(); };
    search.oninput = () => {
        const term = search.value.trim().toLowerCase();
        for (const box of boxes) box.parentNode.hidden = (group.value!=='all'&&group.value!==box.dataset.group) || !(box.parentNode.textContent + ' ' + box.dataset.key).toLowerCase().includes(term);
        for(const section of root.querySelectorAll('form section')) section.hidden=!section.querySelector('.ms-list label:not([hidden])');
    };
    root.querySelector('#ms-export').onclick = () => {
        const switches = Object.fromEntries(boxes.map(n => [n.dataset.key, n.checked]));
        const link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob([JSON.stringify({schema:'marsa-switches-1', switches},null,2)], {type:'application/json'}));
        link.download = 'marsa-switches.json';
        link.click();
        setTimeout(() => URL.revokeObjectURL(link.href), 3000);
    };
    root.querySelector('#ms-import').onclick = () => file.click();
    file.onchange = async () => {
        const source = file.files[0];
        if (!source) return;
        try {
            if (source.size > 32768) throw Error();
            const data = JSON.parse(await source.text());
            if (data.schema !== 'marsa-switches-1' || !data.switches || typeof data.switches !== 'object' || Array.isArray(data.switches)) throw Error();
            const items = boxes.filter(n => Object.prototype.hasOwnProperty.call(data.switches,n.dataset.key));
            if (!items.length || items.some(n => typeof data.switches[n.dataset.key] !== 'boolean')) throw Error();
            for (const n of items) n.checked = data.switches[n.dataset.key];
            group.value='all';search.value = '';
            search.oninput();
            notice.textContent = notice.dataset.ok;
        } catch { notice.textContent = notice.dataset.bad; }
        file.value = '';
    };
})();

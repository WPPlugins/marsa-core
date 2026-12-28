(() => {
    const root=document.querySelector('.ma-wrap');
    if(!root)return;
    const logo=root.querySelector('#ma-logo');
    const id=root.querySelector('[name="logo"]');
    root.querySelector('#ma-pick').onclick=()=>{
        const dialog=wp.media({multiple:false,library:{type:'image'}});
        dialog.on('select',()=>{
            const item=dialog.state().get('selection').first().toJSON();
            id.value=item.id;logo.src=item.sizes?.thumbnail?.url||item.url;logo.hidden=false;
        });
        dialog.open();
    };
    root.querySelector('#ma-clear').onclick=()=>{id.value=0;logo.hidden=true;logo.removeAttribute('src')};
    for(const field of root.querySelectorAll('.ma-filter')){
        field.addEventListener('input',()=>{
            const term=field.value.trim().toLowerCase();
            for(const label of field.nextElementSibling.children)label.hidden=!label.textContent.toLowerCase().includes(term);
        });
    }
})();

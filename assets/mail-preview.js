(()=>{
 const sample=document.querySelector('#mop-sample');if(!sample)return;
 const value=name=>document.querySelector('[name="'+name+'"]')?.value||'';
 const render=()=>{
  const text=key=>value(key).replaceAll('{form}',value('post_title')).replaceAll('{entry}','123').replaceAll('{site}',location.hostname);
  sample.style.borderTopColor=sample.querySelector('span').style.color=value('marsa_ops_brand');
  sample.querySelector('b').textContent=text('marsa_notice_subject')||value('post_title');
  sample.querySelector('p').textContent=text('marsa_notice_text');
 };document.addEventListener('input',render);render();
})();

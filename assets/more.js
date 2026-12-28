(()=>{
 const launch=()=>{
  const main=document.querySelector('main.marsa-shop');
  const list=main?.querySelector('ul.products'),pager=main?.querySelector('nav.woocommerce-pagination');
  if(!list||!pager||main.querySelector('.mxo-pager')||!pager.querySelector('a.next'))return;
  let next=pager.querySelector('a.next').href,auto=marsaMore.auto?2:0;
  const box=document.createElement('div'),btn=document.createElement('button'),count=document.createElement('span');
  box.className='mxo-pager';btn.type='button';btn.className='button';btn.textContent=marsaMore.label;count.role='status';
  box.append(btn,count);pager.before(box);
  async function more(){
   if(!next||btn.disabled||!box.isConnected)return;
   btn.disabled=true;
   try{
    const response=await fetch(next,{mode:'same-origin',redirect:'error',credentials:'same-origin'});
    if(!response.ok)throw Error();
    const doc=new DOMParser().parseFromString(await response.text(),'text/html');
    const items=doc.querySelectorAll('main.marsa-shop ul.products:first-of-type > li.product');
    if(!items.length||[...items].some(el=>el.querySelector('script,[data-wp-interactive]')))throw Error();
    if(!box.isConnected||!main.contains(list))return;
    list.append(...items);count.textContent=' +'+items.length;
    next=doc.querySelector('main.marsa-shop nav.woocommerce-pagination a.next')?.href;
    if(!next)btn.hidden=true;
    if(!auto)items[0].querySelector('a')?.focus({preventScroll:true});
   }catch{
    const a=document.createElement('a');a.href=next;a.textContent=marsaMore.error;box.replaceChildren(a);
   }finally{btn.disabled=false}
  }
  btn.onclick=()=>{auto=0;more()};
  if(auto&&'IntersectionObserver' in window){
   const o=new IntersectionObserver(([e])=>{
    if(!e.isIntersecting||!auto||!next)return;
    auto--;more();if(!auto)o.disconnect();
   });o.observe(box);
  }
 };
 launch();new MutationObserver(launch).observe(document.body,{subtree:true,childList:true});
})();

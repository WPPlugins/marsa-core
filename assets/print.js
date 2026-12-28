(()=>{
 const heading=document.querySelector('.rqel-entry > h1');if(!heading)return;
 const button=document.createElement('button');button.className='button';button.type='button';
 button.textContent=window.marsaPrint.label;button.onclick=()=>window.print();heading.after(button);
})();

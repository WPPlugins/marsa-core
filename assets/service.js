document.querySelectorAll('[data-msvc-spin]').forEach(root=>{
 const photos=JSON.parse(root.dataset.msvcSpin),photo=root.querySelector('img'),range=root.querySelector('input');
 let start=0,index=0;
 const set=i=>{range.value=(i%photos.length+photos.length)%photos.length;photo.src=photos[range.value]};
 range.oninput=()=>set(+range.value);
 photo.draggable=false;
 photo.onpointerdown=e=>{start=e.clientX;index=+range.value;photo.setPointerCapture(e.pointerId)};
 photo.onpointermove=e=>{if(photo.hasPointerCapture(e.pointerId))set(index+Math.round((e.clientX-start)*photos.length/Math.max(1,photo.clientWidth)))};
});

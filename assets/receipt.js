/* Build a private, one-page receipt with local font shaping and no submitted answers. */
window.marsaReceipt=(form,feedback,id)=>{
 try{
  const ar=getComputedStyle(form).direction==='rtl';
  const canvas=document.createElement('canvas');canvas.width=1240;canvas.height=1754;
  const c=canvas.getContext('2d');c.fillStyle='#f2f5f2';c.fillRect(0,0,1240,1754);
  c.fillStyle='#fff';c.fillRect(80,80,1080,1594);c.fillStyle='#123b32';c.fillRect(80,80,1080,20);
  c.direction=ar?'rtl':'ltr';c.textAlign='start';
  const line=(txt,y,size,weight=500)=>{c.font=weight+' '+size+'px Alexandria, sans-serif';c.fillText(txt,ar?1065:175,y,890)};
  line(location.hostname,220,30);
  line(ar?'إيصال استلام نموذج':'Submission received',460,70,700);
  line(form.getAttribute('aria-label')||'',590,44);
  line((ar?'رقم الطلب  ':'Reference  ')+id,820,54,700);
  line(new Date().toISOString().replace('T',' ').slice(0,19)+' UTC',930,32);
  line(ar?'تأكيد استلام فقط، لا يثبت الدفع أو قبول الطلب.':'Acknowledgment only. This is not proof of payment or approval.',1530,28);
  const img=Uint8Array.from(atob(canvas.toDataURL('image/jpeg',.93).split(',')[1]),ch=>ch.charCodeAt(0));
  const chunks=[],offsets=[];let len=0;
  const put=x=>{if(typeof x==='string')x=new TextEncoder().encode(x);chunks.push(x);len+=x.length};
  const obj=(n,body)=>{offsets.push(len);put(n+' 0 obj\n'+body+'\nendobj\n')};
  put('%PDF-1.4\n');
  obj(1,'<< /Type /Catalog /Pages 2 0 R >>');
  obj(2,'<< /Type /Pages /Kids [3 0 R] /Count 1 >>');
  obj(3,'<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /XObject << /PageArt 4 0 R >> >> /Contents 5 0 R >>');
  offsets.push(len);put('4 0 obj\n<< /Type /XObject /Subtype /Image /Width 1240 /Height 1754 /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length '+img.length+' >>\nstream\n');put(img);put('\nendstream\nendobj\n');
  const stream='q 595 0 0 842 0 0 cm /PageArt Do Q';
  obj(5,'<< /Length '+stream.length+' >>\nstream\n'+stream+'\nendstream');
  const xref=len;
  put('xref\n0 6\n0000000000 65535 f \n');offsets.forEach(x=>put(String(x).padStart(10,'0')+' 00000 n \n'));
  put('trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n'+xref+'\n%%EOF');
  const a=document.createElement('a');a.href=URL.createObjectURL(new Blob(chunks,{type:'application/pdf'}));
  a.download='receipt-'+Number(id)+'.pdf';a.textContent=ar?'تنزيل إيصال PDF':'Download PDF receipt';
  feedback.after(a);window.addEventListener('pagehide',()=>URL.revokeObjectURL(a.href),{once:true});
 }catch{/* The submitted entry remains accessible even if canvas is unavailable. */}
};

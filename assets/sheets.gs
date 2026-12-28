// Marsa — use one private project per form. Never share this project or its key.
// Run prepareMarsa once in the editor, then deploy as a web app executing as you.
const BOOK = '__BOOK__';
const SECRET = '__SECRET__';
const FORM = '__FORM__';
function prepareMarsa() {
  const book = SpreadsheetApp.openById(BOOK);
  const title = 'Marsa ' + FORM;
  return book.getSheetByName(title) || book.insertSheet(title);
}
function doPost(e) {
  const reply = value => ContentService.createTextOutput(JSON.stringify(value)).setMimeType(ContentService.MimeType.JSON);
  const lock = LockService.getScriptLock();
  try {
    const data = JSON.parse(e.postData.contents);
    if (!Number.isInteger(data.time) || Math.abs(Date.now()/1000-data.time)>300 || typeof data.body!=='string') throw Error();
    const mac = Utilities.computeHmacSha256Signature(data.time+'.'+data.body,SECRET,Utilities.Charset.UTF_8);
    const hex = Array.from(mac, v=>('0'+(v&255).toString(16)).slice(-2)).join('');
    if (typeof data.sig!=='string' || data.sig.length!==hex.length || mac.length!==32) throw Error();
    let diff=0;
    for(let i=0;i<hex.length;i++)diff |= hex.charCodeAt(i)^data.sig.charCodeAt(i);
    if(diff)throw Error();
    const item=JSON.parse(data.body);
    if(String(item.form)!==FORM || !/^[a-f0-9]{64}$/.test(item.id))throw Error();
    lock.waitLock(12000);
    const tab=prepareMarsa();
    const cols=tab.getLastColumn();
    const header=cols ? tab.getRange(1,1,1,cols).getValues()[0] : ['Event','UTC','Entry'];
    if(header.slice(0,3).join('/')!=='Event/UTC/Entry')throw Error();
    if(item.test)return reply({ok:true,id:item.id});
    if(tab.getLastRow()>1 && tab.getRange(2,1,tab.getLastRow()-1,1).createTextFinder(item.id).matchEntireCell(true).findNext())return reply({ok:true,id:item.id});
    const row=[item.id,item.utc,item.entry];
    Object.keys(item.fields).forEach(key=>{
      const name='Field / '+key;
      if(!header.includes(name))header.push(name);
      row[header.indexOf(name)]="'"+String(item.fields[key]).slice(0,49000);
    });
    if(header.length>tab.getMaxColumns())tab.insertColumnsAfter(tab.getMaxColumns(),header.length-tab.getMaxColumns());
    if(cols!==header.length)tab.getRange(1,1,1,header.length).setValues([header]);
    tab.appendRow(header.map((_,i)=>row[i]===undefined?'':row[i]));
    SpreadsheetApp.flush();
    return reply({ok:true,id:item.id});
  } catch(error) {return reply({ok:false});}
  finally {if(lock.hasLock())lock.releaseLock();}
}

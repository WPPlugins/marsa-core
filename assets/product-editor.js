(() => {
  'use strict';
  const panel = document.getElementById('marsa_product_panel');
  if (!panel) return;
  const ui = window.marsaProductEditor;
  const area = panel.querySelector('#mp-tsv');
  const grid = panel.querySelector('#mp-grid');
  const alert = panel.querySelector('#mp-alert');
  let rows = area.value ? area.value.split('\n').map(line => line.split('\t')) :
    Array.from({length:4}, () => ['', '', '']);
  const save = () => { area.value = rows.map(row => row.join('\t')).join('\n'); };
  const error = () => { alert.textContent = ui.limit; };
  function removeButton(text, handler) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'button';
    button.textContent = '×';
    button.title = text;
    button.setAttribute('aria-label',text);
    button.onclick = () => { handler(); render(); };
    return button;
  }
  function render() {
    alert.textContent = '';
    grid.replaceChildren();
    const table = document.createElement('table');
    const width = Math.max(2, ...rows.map(row=>row.length));
    const controls = table.insertRow();
    for (let j=0; j<width; j++) {
      const cell = controls.insertCell();
      if (width>2 && j) cell.append(removeButton(ui.column+' '+(j+1),()=>rows.forEach(row=>row.splice(j,1))));
    }
    rows.forEach((row,i) => {
      const tr = table.insertRow();
      while (row.length<width) row.push('');
      row.forEach((word,j) => {
        const input = document.createElement('input');
        input.type='text';
        input.maxLength=60;
        input.value=word;
        input.setAttribute('aria-label',ui.cell.replace('%1$d',i+1).replace('%2$d',j+1));
        input.oninput=()=>{row[j]=input.value;save();};
        input.onpaste=e=>{
          const text=e.clipboardData.getData('text/plain');
          if (!/[\t\n\r]/.test(text)) return;
          e.preventDefault();
          const lines=text.replace(/\r\n?/g,'\n').replace(/\n+$/,'').split('\n').map(line=>line.split('\t'));
          if (i+lines.length>40 || lines.some(line=>line.length+j>10)) {error();return;}
          lines.forEach((line,r)=>{
            if (!rows[i+r]) rows[i+r]=[];
            while(rows[i+r].length<j) rows[i+r].push('');
            line.forEach((cell,c)=>{rows[i+r][c+j]=cell;});
          });
          render();
        };
        tr.insertCell().append(input);
      });
      if(i && rows.length>2) tr.insertCell().append(removeButton(ui.row+' '+(i+1),()=>rows.splice(i,1)));
    });
    grid.append(table);
    save();
  }
  panel.querySelector('#mp-row').onclick=()=>{if(rows.length>=40)return error();rows.push([]);render();};
  panel.querySelector('#mp-col').onclick=()=>{if(rows[0].length>=10)return error();rows.forEach(row=>row.push(''));render();};
  render();
  area.hidden=true;
  panel.querySelectorAll('.mp-attribute').forEach(attr=>{
    const select=attr.querySelector('select');
    const refresh=()=>{attr.dataset.mode=select.value;};
    select.addEventListener('change',refresh);
    refresh();
    attr.querySelectorAll('.mp-option').forEach(option=>{
      const swatch=option.querySelector('[type=color]');
      const hex=option.querySelector('.mp-color');
      swatch.oninput=()=>{hex.value=swatch.value;};
      hex.oninput=()=>{if(/^#[a-f0-9]{6}$/i.test(hex.value))swatch.value=hex.value;};
    });
  });
  panel.querySelectorAll('.mp-picker').forEach(box=>{
    const input=box.querySelector('input'), img=box.querySelector('img');
    const name=box.querySelector('span'), clear=box.querySelector('.mp-remove');
    const video=box.dataset.kind==='video';
    function update(item){
      input.value=item?item.id:0;
      img.hidden=video||!item;
      if(!img.hidden)img.src=item.sizes?.thumbnail?.url||item.url;
      name.textContent=item?item.filename:'';
      clear.hidden=!item;
    }
    clear.onclick=()=>update(null);
    box.querySelector('.mp-pick').onclick=()=>{
      const frame=wp.media({content:'browse',multiple:false,library:{type:video?'video':'image'},button:{text:ui.pick}});
      frame.on('select',()=>update(frame.state().get('selection').first().toJSON()));
      frame.open();
    };
  });
})();

(() => {
"use strict";
const box=document.querySelector("[data-rich-editor]");
if(!box)return;
const surface=box.querySelector("[data-rich-surface]"),status=box.querySelector("[data-rich-status]"),file=box.querySelector("[data-rich-file]"),html=box.querySelector("[data-rich-html]"),mode=box.querySelector("[data-rich-mode]"),plain=document.getElementById("body"),form=box.closest("form");
let range=null,selected=null,busy=false;
const tell=s=>{status.textContent=s;};
const escape=s=>String(s).replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
const inside=node=>node&&surface.contains(node.nodeType===1?node:node.parentNode);
function remember(){const s=getSelection();if(s&&s.rangeCount&&inside(s.anchorNode)&&inside(s.focusNode))range=s.getRangeAt(0).cloneRange();}
function restore(){surface.focus();const s=getSelection();if(range&&inside(range.commonAncestorContainer)){s.removeAllRanges();s.addRange(range);}else{const r=document.createRange();r.selectNodeContents(surface);r.collapse(false);s.removeAllRanges();s.addRange(r);range=r;}}
function command(cmd,value=null){
  restore();
  const alignment={justifyLeft:"left",justifyCenter:"center",justifyRight:"right",justifyFull:"justify"}[cmd];
  if(alignment){
    let r=getSelection().getRangeAt(0);
    const selector="p,div,h2,h3,h4,li,td,th,blockquote,pre,figcaption";
    let blocks=Array.from(surface.querySelectorAll(selector)).filter(b=>r.intersectsNode(b));
    if(!blocks.length){document.execCommand("formatBlock",false,"p");r=getSelection().getRangeAt(0);blocks=Array.from(surface.querySelectorAll(selector)).filter(b=>r.intersectsNode(b));}
    for(const b of blocks){if(blocks.some(c=>c!==b&&b.contains(c)))continue;b.classList.remove("rich-left","rich-center","rich-right","rich-justify");b.removeAttribute("align");b.style.removeProperty("text-align");b.classList.add("rich-"+alignment);}
  }else{
    document.execCommand("styleWithCSS",false,false);document.execCommand(cmd,false,value);
  }
  remember();
}
function insert(markup){command("insertHTML",markup);}
function selectionElement(){const n=getSelection()?.anchorNode;return n?.nodeType===1?n:n?.parentElement;}
function pickFigure(fig){if(selected)selected.classList.remove("rich-selected");selected=fig&&inside(fig)?fig:null;if(selected)selected.classList.add("rich-selected");}
surface.addEventListener("click",e=>pickFigure(e.target.closest("figure")));
document.addEventListener("selectionchange",remember);
surface.addEventListener("keyup",remember);
surface.addEventListener("mouseup",remember);
surface.addEventListener("paste",e=>{e.preventDefault();const text=e.clipboardData?.getData("text/plain")||"";command("insertText",text);});
surface.addEventListener("drop",e=>e.preventDefault());
box.querySelector(".rich-toolbar").addEventListener("mousedown",e=>{if(e.target.closest("button"))e.preventDefault();});
for(const control of box.querySelectorAll("select[data-command]")){
  control.addEventListener("change",()=>{if(control.value)command(control.dataset.command,control.value);control.selectedIndex=0;});
}
function quote(epigraph){
  restore();const sel=getSelection(),r=sel.getRangeAt(0);
  const current=selectionElement()?.closest("blockquote");
  if(current&&inside(current)){current.classList.toggle("rich-epigraph",epigraph);return;}
  const content=document.createElement("div");content.append(r.cloneContents());
  insert("<blockquote"+(epigraph?' class="rich-epigraph"':"")+">"+(content.innerHTML||"<br>")+"</blockquote><p><br></p>");
}
function dimensions(){const rows=prompt("Число строк (1–30, включая заголовок)","3");if(rows===null)return;const cols=prompt("Число столбцов (1–12)","3");if(cols===null)return;const r=Number(rows),c=Number(cols);if(!Number.isInteger(r)||!Number.isInteger(c)||r<1||r>30||c<1||c>12){tell("Допустимо 1–30 строк и 1–12 столбцов.");return;}let out="<table><tbody>";for(let i=0;i<r;i++){out+="<tr>";for(let j=0;j<c;j++){const t=i===0?"th":"td";out+="<"+t+"><br></"+t+">";}out+="</tr>";}insert(out+"</tbody></table><p><br></p>");}
function tableAction(action){
  restore();const cell=selectionElement()?.closest("td,th"),table=cell?.closest("table");
  if(!cell||!table||!inside(table)){tell("Поставьте курсор в ячейку таблицы.");return;}
  const row=cell.parentElement,index=cell.cellIndex;
  const rows=Array.from(table.rows);
  if(rows.some(r=>Array.from(r.cells).some(c=>c.colSpan!==1||c.rowSpan!==1))){tell("Изменение структуры объединённых ячеек пока не поддерживается.");return;}
  const empty=(r,idx)=>{const c=document.createElement(r.cells[0]?.tagName||"TD");c.append(document.createElement("br"));r.insertBefore(c,r.cells[idx]||null);};
  if(action==="row-add"&&rows.length<30){const n=document.createElement("tr");for(let i=0;i<row.cells.length;i++){const td=document.createElement("td");td.append(document.createElement("br"));n.append(td);}row.after(n);}
  else if(action==="col-add"&&row.cells.length<12){for(const r of rows)empty(r,index+1);}
  else if(action==="row-del"){if(rows.length===1)table.remove();else row.remove();}
  else if(action==="col-del"){if(row.cells.length===1)table.remove();else for(const r of rows){if(r.cells[index])r.deleteCell(index);}}
  else if(action==="table-del"){table.remove();}
  else tell("Достигнут предел размера таблицы.");
  range=null;restore();remember();
}
function photoOptions(fig=null){
  const dialog=box.querySelector("[data-rich-photo-dialog]");
  const alt=dialog.querySelector("[data-photo-alt]"),caption=dialog.querySelector("[data-photo-caption]"),pos=dialog.querySelector("[data-photo-position]"),width=dialog.querySelector("[data-photo-width]");
  alt.value=fig?.querySelector("img")?.alt||"";caption.value=fig?.querySelector("figcaption")?.textContent||"";
  pos.value=["left","center","right"].find(v=>fig?.classList.contains("rich-img-"+v))||"center";
  width.value=["25","50","75","100"].find(v=>fig?.classList.contains("rich-w"+v))||(pos.value==="center"?"75":"50");
  return new Promise(resolve=>{
    dialog.returnValue="";
    const ok=dialog.querySelector("[data-photo-ok]"),cancel=dialog.querySelector("[data-photo-cancel]");
    ok.onclick=()=>dialog.close("ok");cancel.onclick=()=>dialog.close("cancel");
    dialog.addEventListener("close",()=>resolve(dialog.returnValue==="ok"?{alt:alt.value,caption:caption.value,cls:"rich-img-"+pos.value+" rich-w"+width.value}:null),{once:true});
    dialog.showModal();
  });
}
function readData(f){return new Promise((resolve,reject)=>{const r=new FileReader();r.onload=()=>resolve(r.result);r.onerror=reject;r.readAsDataURL(f);});}
async function imageData(f){
  if(!["image/jpeg","image/png","image/webp","image/gif"].includes(f.type)||f.size>10*1024*1024)throw Error("Выберите JPEG, PNG, WebP или GIF до 10 МБ.");
  const src=await readData(f),im=new Image();
  await new Promise((resolve,reject)=>{im.onload=resolve;im.onerror=()=>reject(Error("Не удалось прочитать изображение."));im.src=src;});
  if(f.size<=1048576&&im.width<=3000&&im.height<=3000)return src;
  if(f.type==="image/gif")throw Error("GIF должен быть не больше 1 МБ и 3000 пикселей по каждой стороне.");
  const scale=Math.min(1,1600/Math.max(im.width,im.height)),canvas=document.createElement("canvas");canvas.width=Math.max(1,Math.round(im.width*scale));canvas.height=Math.max(1,Math.round(im.height*scale));canvas.getContext("2d").drawImage(im,0,0,canvas.width,canvas.height);
  let out=canvas.toDataURL("image/webp",.8);if(out.length>1398100)out=canvas.toDataURL("image/webp",.55);
  if(out.length>1398100)throw Error("Не удалось уменьшить фото до 1 МБ. Уменьшите его отдельно.");
  return out;
}
file.addEventListener("change",async()=>{
  const f=file.files[0];file.value="";if(!f)return;
  busy=true;try{
    if(surface.querySelectorAll("img").length>=12)throw Error("Не более 12 фото в одном материале.");
    const src=await imageData(f),opts=await photoOptions();if(!opts)return;
    if(new Blob([surface.innerHTML,src]).size>4*1024*1024-2048)throw Error("Текст вместе с изображениями должен занимать не более 4 МБ.");
    insert('<figure class="'+opts.cls+'"><img src="'+src+'" alt="'+escape(opts.alt)+'">'+(opts.caption?'<figcaption>'+escape(opts.caption)+'</figcaption>':'')+'</figure><p><br></p>');
    tell("Фото вставлено. Для изменения размера и обтекания щёлкните по нему и нажмите «Настроить фото».");
  }catch(e){tell(e.message||"Ошибка загрузки изображения.");}finally{busy=false;}
});
box.querySelector(".rich-toolbar").addEventListener("click",async e=>{
  const b=e.target.closest("button");if(!b)return;
  if(b.dataset.command){command(b.dataset.command);return;}
  const a=b.dataset.action;
  if(a==="quote"||a==="epigraph"){quote(a==="epigraph");}
  else if(a==="link"){
    restore();const href=prompt("Адрес ссылки (http:// или https://)","https://");if(!href)return;
    let u;try{u=new URL(href);if(!["http:","https:"].includes(u.protocol))throw Error();}catch{tell("Допустимы только ссылки HTTP и HTTPS.");return;}
    if(getSelection().isCollapsed){const label=prompt("Текст ссылки",href);if(label!==null)insert('<a href="'+escape(u.href)+'">'+escape(label)+'</a>');}else command("createLink",u.href);
  }else if(a==="table")dimensions();
  else if(["row-add","col-add","row-del","col-del","table-del"].includes(a))tableAction(a);
  else if(a==="image"){remember();file.click();}
  else if(a==="image-edit"||a==="image-del"){
    if(!selected||!inside(selected)){tell("Сначала щёлкните по фотографии.");return;}
    if(a==="image-del"){selected.remove();pickFigure(null);range=null;return;}
    const opts=await photoOptions(selected);if(!opts)return;selected.className=opts.cls+" rich-selected";selected.querySelector("img").alt=opts.alt;let cap=selected.querySelector("figcaption");if(opts.caption){if(!cap){cap=document.createElement("figcaption");selected.append(cap);}cap.textContent=opts.caption;}else cap?.remove();
  }else if(a==="expand"){const on=box.classList.toggle("rich-expanded");b.setAttribute("aria-pressed",String(on));b.textContent=on?"Свернуть":"Развернуть";}
});
surface.addEventListener("keydown",e=>{if(e.key==="Escape"&&box.classList.contains("rich-expanded"))box.querySelector('[data-action="expand"]').click();});
form.addEventListener("submit",e=>{
  if(busy||box.querySelector("[data-rich-photo-dialog]").open){e.preventDefault();tell("Сначала завершите настройку фотографии.");return;}
  pickFigure(null);const content=surface.innerHTML;
  if(new Blob([content]).size>4*1024*1024){e.preventDefault();tell("Текст с изображениями превышает 4 МБ.");return;}
  html.value=content;plain.value=surface.innerText;mode.value="1";
});
plain.hidden=true;box.hidden=false;mode.value="1";
})();

(() => {
"use strict";
const box=document.querySelector("[data-rich-editor]");
if(!box)return;
const surface=box.querySelector("[data-rich-surface]"),status=box.querySelector("[data-rich-status]"),file=box.querySelector("[data-rich-file]"),html=box.querySelector("[data-rich-html]"),mode=box.querySelector("[data-rich-mode]"),plain=document.getElementById("body"),form=box.closest("form");
let range=null,selected=null,busy=false,imagePosition=null;
const tell=s=>{status.textContent=s;};
const escape=s=>String(s).replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
const inside=node=>node&&surface.contains(node.nodeType===1?node:node.parentNode);
function validRange(r){return !!r&&inside(r.startContainer)&&inside(r.endContainer);}
function remember(){
  // Focus changes in the file picker or a modal must not overwrite the editor selection.
  if(busy||imagePosition||!inside(document.activeElement))return;
  const s=getSelection();if(s&&s.rangeCount&&inside(s.anchorNode)&&inside(s.focusNode))range=s.getRangeAt(0).cloneRange();
}
function restore(){
  // Snapshot before focusing: browsers may reset their native selection on focus.
  const saved=validRange(range)?range.cloneRange():null;
  surface.focus({preventScroll:true});
  const s=getSelection(),r=saved||document.createRange();
  if(!saved){r.selectNodeContents(surface);r.collapse(false);}
  s.removeAllRanges();s.addRange(r);range=r.cloneRange();
}
function markImagePosition(){
  imagePosition=null;remember();
  const saved=validRange(range)?range.cloneRange():document.createRange();
  if(!validRange(range)){saved.selectNodeContents(surface);saved.collapse(false);}
  // Images are inserted at the start of a selection without deleting its text.
  saved.collapse(true);
  imagePosition=saved;
}
function releaseImagePosition(){
  if(validRange(imagePosition)){range=imagePosition.cloneRange();}
  imagePosition=null;
}
function insertImageAtPosition(src,opts){
  if(!validRange(imagePosition)){throw Error("Место вставки утрачено. Поставьте курсор в текст и повторите вставку.");}
  const target=imagePosition.cloneRange();
  const node=target.startContainer;
  const element=node.nodeType===1?node:node.parentElement;
  // Do not nest a new figure inside an existing figure or split a table row.
  const currentFigure=element.closest("figure");
  if(currentFigure&&inside(currentFigure))target.setStartAfter(currentFigure);
  else if(element.matches("table,thead,tbody,tfoot,tr,ul,ol")){
    const structural=element.closest("table,ul,ol");
    if(structural&&inside(structural))target.setStartAfter(structural);
  }
  target.collapse(true);
  const start=target.startContainer;
  const at=start.nodeType===1?start:start.parentElement;
  const container=at.closest("td,th,li,blockquote")||surface;
  if(!inside(container)||!container.contains(start))throw Error("Поставьте курсор в обычный текст.");
  const figure=document.createElement("figure");figure.className=opts.cls;
  const img=document.createElement("img");img.src=src;img.alt=opts.alt;figure.append(img);
  if(opts.caption){const caption=document.createElement("figcaption");caption.textContent=opts.caption;figure.append(caption);}
  // Split only the containing editable region at the bookmarked caret.
  // Range extraction retains formatting and all text after the caret.
  const tailRange=target.cloneRange();tailRange.setEnd(container,container.childNodes.length);
  const tail=tailRange.extractContents();
  const next=document.createElement("p");next.append(document.createElement("br"));
  container.append(figure,next,tail);
  imagePosition=null;
  const caret=document.createRange();caret.setStart(next,0);caret.collapse(true);
  range=caret.cloneRange();surface.focus({preventScroll:true});
  const sel=getSelection();sel.removeAllRanges();sel.addRange(caret);
  figure.scrollIntoView({block:"nearest",inline:"nearest"});
}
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
surface.addEventListener("paste",e=>{e.preventDefault();if(busy)return;const text=e.clipboardData?.getData("text/plain")||"";command("insertText",text);});
surface.addEventListener("drop",e=>e.preventDefault());
surface.addEventListener("beforeinput",e=>{if(busy)e.preventDefault();});
const toolbar=box.querySelector(".rich-toolbar");
const sourcePanel=box.querySelector("[data-rich-source-panel]"),sourceText=box.querySelector("[data-rich-source]"),sourceButton=toolbar.querySelector('[data-action="source"]');
let sourceOriginal="",sourceApproved=null,sourceImages={};
// Short image references exist only in this HTML editing session.
function compactSource(){
  const copy=surface.cloneNode(true);
  sourceImages={};
  const seen=new Map();
  for(const image of copy.querySelectorAll("img[src]")){
    const src=image.getAttribute("src");
    if(!src.startsWith("data:image/"))continue;
    let key=seen.get(src);
    if(!key){key="cms-image:"+(seen.size+1);seen.set(src,key);sourceImages[key]=src;}
    image.setAttribute("src",key);
  }
  return copy.innerHTML;
}
const sourceActive=()=>!sourcePanel.hidden;
const visualHint=status.textContent;
function showSourceMode(active){
  sourcePanel.hidden=!active;surface.hidden=active;
  sourceButton.setAttribute("aria-pressed",String(active));
  sourceButton.title=active?"Вернуться к визуальному редактору":"Показать HTML-код";
  sourceButton.setAttribute("aria-label",sourceButton.title);
  for(const control of toolbar.querySelectorAll("button,input,select")){
    if(control!==sourceButton&&control.dataset.action!=="expand")control.disabled=active;
  }
}
async function checkSource(code){
  if(new Blob([code]).size>4*1024*1024)throw Error("HTML с изображениями превышает 4 МБ.");
  const payload=new FormData();
  payload.append("csrf",form.querySelector('input[name="csrf"]').value);
  payload.append("source",code);
  payload.append("source_images",JSON.stringify(sourceImages));
  const response=await fetch(box.dataset.sourceUrl,{method:"POST",credentials:"same-origin",cache:"no-store",body:payload});
  let data;try{data=await response.json();}catch{throw Error("Сервер не принял HTML. Проверьте размер запроса и сеанс входа.");}
  if(!response.ok||typeof data.html!=="string"||typeof data.text!=="string")throw Error(data.error||"Не удалось проверить HTML.");
  return data;
}
function sourceChecking(active){
  busy=active;sourceText.readOnly=active;sourceButton.disabled=active;
  sourcePanel.setAttribute("aria-busy",String(active));
}
async function toggleSource(){
  closeMenu();
  if(!sourceActive()){
    pickFigure(null);imagePosition=null;
    sourceText.value=compactSource();sourceOriginal=sourceText.value;sourceApproved=null;
    showSourceMode(true);sourceText.focus();sourceText.setSelectionRange(0,0);
    tell("Режим HTML. Повторное нажатие на кнопку возвращает к визуальному редактору.");
    return;
  }
  if(sourceText.value===sourceOriginal){
    showSourceMode(false);sourceApproved=null;sourceImages={};restore();tell(visualHint);return;
  }
  const raw=sourceText.value;sourceChecking(true);
  tell("Проверка HTML на сервере…");
  try{
    const checked=await checkSource(raw);
    // Never place unsanitized user source in the live editor DOM.
    surface.innerHTML=checked.html;
    sourceApproved=null;sourceImages={};range=null;imagePosition=null;
    showSourceMode(false);restore();
    tell("HTML проверен и применён. Сохраните материал.");
  }catch(e){
    tell(e.message||"Ошибка проверки HTML. Код сохранён в поле редактора.");
  }finally{
    sourceChecking(false);
    if(sourceActive())sourceText.focus();
  }
}
sourceText.addEventListener("input",()=>{sourceApproved=null;});
sourceText.addEventListener("keydown",e=>{
  if(e.key==="Escape"&&!busy&&box.classList.contains("rich-expanded"))toolbar.querySelector('[data-action="expand"]').click();
});
async function prepareSourceSubmit(submitter){
  const raw=sourceText.value;sourceChecking(true);tell("Проверка HTML перед сохранением…");
  try{
    const checked=await checkSource(raw);
    sourceApproved={source:raw,html:checked.html,text:checked.text};
  }catch(e){tell(e.message||"Не удалось проверить HTML. Код сохранён в поле редактора.");return;}
  finally{sourceChecking(false);}
  if(submitter)form.requestSubmit(submitter);else form.requestSubmit();
}
let openMenu=null;
function closeMenu(focus=false){
  if(!openMenu)return;
  const {toggle,menu}=openMenu;menu.hidden=true;toggle.setAttribute("aria-expanded","false");openMenu=null;
  if(focus)toggle.focus();
}
function toggleMenu(toggle){
  const wasOpen=openMenu?.toggle===toggle;
  closeMenu();if(wasOpen)return;
  const menu=box.querySelector('[data-rich-menu="'+toggle.dataset.menuToggle+'"]');
  if(!menu)return;
  menu.hidden=false;toggle.setAttribute("aria-expanded","true");openMenu={toggle,menu};
  menu.classList.remove("rich-menu-end");
  if(menu.getBoundingClientRect().right>window.innerWidth-8)menu.classList.add("rich-menu-end");
}
toolbar.addEventListener("mousedown",e=>{if(e.target.closest("button"))e.preventDefault();});
document.addEventListener("pointerdown",e=>{if(openMenu&&!openMenu.menu.contains(e.target)&&!openMenu.toggle.contains(e.target))closeMenu();});
document.addEventListener("focusin",e=>{if(openMenu&&!toolbar.contains(e.target))closeMenu();});
toolbar.addEventListener("keydown",e=>{
  if(e.key==="Escape"&&openMenu){e.preventDefault();closeMenu(true);return;}
  const toggle=e.target.closest("[data-menu-toggle]");
  if(toggle&&e.key==="ArrowDown"){e.preventDefault();if(openMenu?.toggle!==toggle)toggleMenu(toggle);openMenu?.menu.querySelector("button,input")?.focus();return;}
  if(!openMenu||!openMenu.menu.contains(e.target)||!["ArrowDown","ArrowUp"].includes(e.key)||e.target.matches("input"))return;
  const choices=Array.from(openMenu.menu.querySelectorAll("button,input"));
  const i=choices.indexOf(document.activeElement);e.preventDefault();choices[(i+(e.key==="ArrowDown"?1:-1)+choices.length)%choices.length]?.focus();
});
window.addEventListener("resize",()=>closeMenu());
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
const svgFile=box.querySelector("[data-rich-svg-file]"),svgDialog=box.querySelector("[data-rich-svg-dialog]"),svgSource=svgDialog.querySelector("[data-svg-source]"),svgError=svgDialog.querySelector("[data-svg-error]"),svgOK=svgDialog.querySelector("[data-svg-ok]"),svgCancel=svgDialog.querySelector("[data-svg-cancel]");
for(const chooser of [file,svgFile])chooser.addEventListener("cancel",releaseImagePosition);
// If the picker was cancelled on an older browser, the next deliberate editor interaction resets the bookmark.
surface.addEventListener("pointerdown",()=>{if(!busy&&!svgDialog.open)releaseImagePosition();});
surface.addEventListener("keydown",()=>{if(!busy&&!svgDialog.open)releaseImagePosition();});
function svgMessage(s=""){svgError.textContent=s;svgError.hidden=!s;}
async function checkedSVG(source){
  if(!source.trim()||new Blob([source]).size>512*1024)throw Error("SVG должен содержать код UTF-8 объёмом до 512 КБ.");
  if(surface.querySelectorAll("img").length>=12)throw Error("Не более 12 изображений в материале.");
  const request=new URLSearchParams({csrf:form.querySelector('input[name="csrf"]').value,svg:source});
  const response=await fetch(svgDialog.dataset.svgUrl,{method:"POST",credentials:"same-origin",cache:"no-store",body:request});
  let data;try{data=await response.json();}catch{throw Error("Сервер не принял SVG. Обновите страницу и повторите.");}
  if(!response.ok||typeof data.src!=="string")throw Error(data.error||"SVG отклонён сервером.");
  if(!/^data:image\/svg\+xml;base64,[A-Za-z0-9+/]+={0,2}$/.test(data.src))throw Error("Некорректный ответ сервера.");
  return data.src;
}
async function insertCheckedSVG(src){
  const opts=await photoOptions();if(!opts)return;
  if(new Blob([surface.innerHTML,src]).size>4*1024*1024-2048)throw Error("Текст вместе с изображениями должен занимать не более 4 МБ.");
  insertImageAtPosition(src,opts);
  tell("Проверенное векторное изображение вставлено.");
}
svgFile.addEventListener("change",async()=>{
  const f=svgFile.files[0];svgFile.value="";if(!f||busy){releaseImagePosition();return;}
  busy=true;
  try{
    if(!/\.svg$/i.test(f.name)||f.size>512*1024)throw Error("Выберите файл .svg до 512 КБ.");
    const source=new TextDecoder("utf-8",{fatal:true}).decode(await f.arrayBuffer());
    const src=await checkedSVG(source);await insertCheckedSVG(src);
  }catch(e){tell(e.message||"Не удалось вставить SVG.");}finally{releaseImagePosition();busy=false;}
});
svgCancel.addEventListener("click",()=>{if(!busy)svgDialog.close();});
svgDialog.addEventListener("close",()=>{if(!busy)releaseImagePosition();});
svgDialog.addEventListener("cancel",e=>{if(busy)e.preventDefault();});
svgOK.addEventListener("click",async()=>{
  if(busy)return;
  busy=true;svgOK.disabled=true;svgCancel.disabled=true;svgMessage();
  try{
    const src=await checkedSVG(svgSource.value);
    svgDialog.close();
    await insertCheckedSVG(src);
  }catch(e){if(svgDialog.open)svgMessage(e.message||"SVG отклонён.");else tell(e.message||"Не удалось вставить SVG.");}
  finally{if(!svgDialog.open)releaseImagePosition();busy=false;svgOK.disabled=false;svgCancel.disabled=false;}
});
file.addEventListener("change",async()=>{
  const f=file.files[0];file.value="";if(!f||busy){releaseImagePosition();return;}
  busy=true;try{
    if(surface.querySelectorAll("img").length>=12)throw Error("Не более 12 фото в одном материале.");
    const src=await imageData(f),opts=await photoOptions();if(!opts)return;
    if(new Blob([surface.innerHTML,src]).size>4*1024*1024-2048)throw Error("Текст вместе с изображениями должен занимать не более 4 МБ.");
    insertImageAtPosition(src,opts);
    tell("Фото вставлено. Для изменения размера и обтекания щёлкните по нему и нажмите «Настроить изображение».");
  }catch(e){tell(e.message||"Ошибка загрузки изображения.");}finally{releaseImagePosition();busy=false;}
});

const linkDialog=box.querySelector("[data-rich-link-dialog]");
const linkKind=linkDialog.querySelector("[data-link-kind]"),linkLabel=linkDialog.querySelector("[data-link-label]"),linkQuery=linkDialog.querySelector("[data-link-query]"),linkURL=linkDialog.querySelector("[data-link-url]"),linkResults=linkDialog.querySelector("[data-link-results]"),linkChosen=linkDialog.querySelector("[data-link-chosen]"),linkError=linkDialog.querySelector("[data-link-error]");
let linkTarget=null,linkOriginal=null,linkRange=null,linkInitialLabel="",linkTimer=null,linkAbort=null,linkEpoch=0;
function internalID(href){return /^material\.php\?id=([1-9]\d*)$/.exec(href||"")?.[1]||null;}
function linkMessage(message=""){linkError.textContent=message;linkError.hidden=!message;}
function anchorAt(node){const element=node?.nodeType===1?node:node?.parentElement;const a=element?.closest("a");return a&&inside(a)?a:null;}
function currentAnchor(r){const a=anchorAt(r.startContainer);return a&&a===anchorAt(r.endContainer)?a:null;}
function setTarget(item){
  linkTarget=item;
  linkChosen.textContent=item?"Выбрано: "+item.title+" (№"+item.id+")":"Материал не выбран.";
}
function stopLinkSearch(){clearTimeout(linkTimer);linkAbort?.abort();linkAbort=null;linkEpoch++;}
async function findLinkTargets(id=null){
  stopLinkSearch();const epoch=linkEpoch,controller=new AbortController();linkAbort=controller;
  const address=new URL(linkDialog.dataset.searchUrl,location.origin);
  if(id)address.searchParams.set("id",id);else address.searchParams.set("q",linkQuery.value.trim());
  linkResults.textContent="Поиск…";
  try{
    const response=await fetch(address,{signal:controller.signal,credentials:"same-origin",cache:"no-store"});
    const data=await response.json();
    if(epoch!==linkEpoch||!linkDialog.open)return;
    if(!response.ok||!Array.isArray(data.items))throw Error(data.error||"Не удалось выполнить поиск.");
    if(id){
      if(data.items.length){setTarget(data.items[0]);linkResults.textContent="";}
      else{linkResults.textContent="Материал не опубликован или удалён. Можно выбрать другой.";}
      return;
    }
    linkResults.replaceChildren();
    for(const item of data.items){
      const b=document.createElement("button");b.type="button";b.className="rich-link-result";
      const title=document.createElement("strong");title.textContent=item.title;
      const details=document.createElement("small");details.textContent=item.type+" · №"+item.id;
      b.append(title,details);b.setAttribute("aria-pressed",String(linkTarget?.id===item.id));
      b.addEventListener("click",()=>{setTarget(item);for(const other of linkResults.querySelectorAll("button"))other.setAttribute("aria-pressed",String(other===b));linkMessage();});
      linkResults.append(b);
    }
    if(!data.items.length)linkResults.textContent="Материалы не найдены.";
    else if(data.more){const p=document.createElement("small");p.textContent="Показаны первые 30 результатов. Уточните название.";linkResults.append(p);}
  }catch(e){if(e.name!=="AbortError"&&epoch===linkEpoch)linkResults.textContent=e.message||"Ошибка поиска.";}
}
function showLinkKind(){
  const internal=linkKind.value==="internal";
  linkDialog.querySelector("[data-link-internal]").hidden=!internal;
  linkDialog.querySelector("[data-link-external]").hidden=internal;
  linkMessage();
  if(internal)findLinkTargets();else stopLinkSearch();
}
linkKind.addEventListener("change",showLinkKind);
linkQuery.addEventListener("input",()=>{stopLinkSearch();linkTimer=setTimeout(()=>findLinkTargets(),200);});
function openLink(kind){
  restore();
  const r=getSelection().getRangeAt(0);
  const anchor=currentAnchor(r);
  if(kind==="edit"&&!anchor){tell("Поставьте курсор внутрь ссылки, которую хотите изменить.");return;}
  linkOriginal=anchor;linkRange=r.cloneRange();
  const href=anchor?.getAttribute("href")||"",id=internalID(href);
  linkInitialLabel=anchor?.textContent??r.toString();
  linkLabel.value=linkInitialLabel;
  linkKind.value=kind==="edit"?(id?"internal":"external"):kind;
  linkURL.value=id?"":href;
  linkQuery.value="";setTarget(null);linkMessage();
  // Existing targets remain identifiable even when the linked article is no longer published.
  if(id)setTarget({id,title:"Материал №"+id});
  linkDialog.showModal();showLinkKind();
  if(id&&linkKind.value==="internal")findLinkTargets(id);
  if(linkKind.value==="internal")linkQuery.focus();else linkURL.focus();
}
function removeLink(){
  restore();const r=getSelection().getRangeAt(0),a=currentAnchor(r);
  if(a){
    const parent=a.parentNode,children=Array.from(a.childNodes);
    a.replaceWith(...children);
    const next=document.createRange();next.selectNodeContents(parent);next.collapse(false);range=next;restore();remember();
  }else if(!r.collapsed){command("unlink");}
  else tell("Поставьте курсор внутрь ссылки.");
}
function applyLink(){
  linkMessage();
  let href;
  if(linkKind.value==="internal"){
    if(!linkTarget||!/^[1-9]\d*$/.test(linkTarget.id)){linkMessage("Выберите материал из результатов поиска.");return;}
    href="material.php?id="+linkTarget.id;
  }else{
    const raw=linkURL.value.trim();
    try{const u=new URL(raw);if(!["http:","https:"].includes(u.protocol)||u.href.length>2048)throw Error();href=u.href;}catch{linkMessage("Введите корректный адрес HTTP или HTTPS.");return;}
  }
  const label=linkLabel.value.trim()||(linkKind.value==="internal"?linkTarget.title:href);
  if(!label){linkMessage("Введите текст ссылки.");return;}
  if(linkOriginal&&inside(linkOriginal)){
    linkOriginal.setAttribute("href",href);
    if(label!==linkInitialLabel)linkOriginal.textContent=label;
    const r=document.createRange();r.setStartAfter(linkOriginal);r.collapse(true);range=r;
  }else{
    if(!linkRange||!inside(linkRange.commonAncestorContainer)){linkMessage("Выделение утрачено. Закройте окно и выделите текст снова.");return;}
    const r=linkRange;
    const block=n=>{const el=n.nodeType===1?n:n.parentElement;return el.closest("p,div,h2,h3,h4,li,td,th,blockquote,pre,figcaption")||surface;};
    if(!r.collapsed&&(block(r.startContainer)!==block(r.endContainer)||Array.from(surface.querySelectorAll("a,figure,table")).some(n=>r.intersectsNode(n)&&!(n.matches("table,figure")&&n.contains(r.startContainer)&&n.contains(r.endContainer))))){
      linkMessage("Выделите текст одного абзаца, не захватывая другие ссылки, изображения или таблицы.");return;
    }
    const a=document.createElement("a");a.setAttribute("href",href);
    if(!r.collapsed&&label===linkInitialLabel){a.append(r.extractContents());}else{r.deleteContents();a.textContent=label;}
    r.insertNode(a);r.setStartAfter(a);r.collapse(true);range=r.cloneRange();
  }
  linkDialog.close("ok");restore();remember();tell("Ссылка сохранена в тексте. Сохраните материал.");
}
linkDialog.querySelector("[data-link-ok]").addEventListener("click",applyLink);
linkDialog.querySelector("[data-link-cancel]").addEventListener("click",()=>linkDialog.close("cancel"));
linkDialog.addEventListener("keydown",e=>{if(e.key==="Enter"&&e.target.tagName==="INPUT"){e.preventDefault();if(e.target===linkQuery)findLinkTargets();else applyLink();}});
linkDialog.addEventListener("close",()=>{stopLinkSearch();if(linkDialog.returnValue!=="ok"&&linkRange&&inside(linkRange.commonAncestorContainer)){range=linkRange;restore();}linkOriginal=null;linkRange=null;linkDialog.returnValue="";});
surface.addEventListener("click",e=>{if(e.target.closest("a"))e.preventDefault();});

box.querySelector(".rich-toolbar").addEventListener("click",async e=>{
  const b=e.target.closest("button");if(!b)return;
  if(busy){tell("Дождитесь завершения текущей операции.");return;}
  if(b.dataset.action==="source"){await toggleSource();return;}
  if(sourceActive()&&b.dataset.action!=="expand")return;
  if(b.dataset.menuToggle){remember();toggleMenu(b);return;}
  const chosenColor=b.dataset.color||(b.dataset.action==="custom-color"?toolbar.querySelector("[data-custom-color]").value:null);
  closeMenu();
  if(chosenColor&&/^#[0-9a-f]{6}$/i.test(chosenColor)){command("foreColor",chosenColor);return;}
  if(b.dataset.command){command(b.dataset.command,b.dataset.value||null);return;}
  const a=b.dataset.action;
  if(a==="quote"||a==="epigraph"){quote(a==="epigraph");}
  else if(a==="link-internal"||a==="link-external"||a==="link-edit"){openLink(a.slice(5));}
  else if(a==="link-remove"){removeLink();}
  else if(a==="table")dimensions();
  else if(["row-add","col-add","row-del","col-del","table-del"].includes(a))tableAction(a);
  else if(a==="image"){markImagePosition();file.click();}
  else if(a==="svg-file"){markImagePosition();svgFile.click();}
  else if(a==="svg-code"){markImagePosition();svgSource.value="";svgMessage();svgDialog.showModal();svgSource.focus();}
  else if(a==="image-edit"||a==="image-del"){
    if(!selected||!inside(selected)){tell("Сначала щёлкните по фотографии.");return;}
    if(a==="image-del"){selected.remove();pickFigure(null);range=null;return;}
    const opts=await photoOptions(selected);if(!opts)return;selected.className=opts.cls+" rich-selected";selected.querySelector("img").alt=opts.alt;let cap=selected.querySelector("figcaption");if(opts.caption){if(!cap){cap=document.createElement("figcaption");selected.append(cap);}cap.textContent=opts.caption;}else cap?.remove();
  }else if(a==="expand"){const on=box.classList.toggle("rich-expanded");b.setAttribute("aria-pressed",String(on));b.title=on?"Свернуть редактор":"Развернуть редактор";b.setAttribute("aria-label",b.title);b.querySelector("svg").innerHTML=on?'<path d="M3 9h6V3m6 0v6h6M9 21v-6H3m18 0h-6v6"/>':'<path d="M9 3H3v6m12-6h6v6M3 15v6h6m12-6v6h-6"/>';}
});
surface.addEventListener("keydown",e=>{if(e.key==="Escape"&&box.classList.contains("rich-expanded"))box.querySelector('[data-action="expand"]').click();});
form.addEventListener("submit",e=>{
  if(busy||box.querySelector("[data-rich-photo-dialog]").open||linkDialog.open||svgDialog.open){e.preventDefault();tell("Сначала завершите текущую операцию редактора.");return;}
  if(sourceActive()){
    if(sourceApproved===null||sourceApproved.source!==sourceText.value){
      e.preventDefault();void prepareSourceSubmit(e.submitter);return;
    }
    html.value=sourceApproved.html;plain.value=sourceApproved.text;mode.value="1";return;
  }
  pickFigure(null);const content=surface.innerHTML;
  if(new Blob([content]).size>4*1024*1024){e.preventDefault();tell("Текст с изображениями превышает 4 МБ.");return;}
  html.value=content;plain.value=surface.innerText;mode.value="1";
});
plain.hidden=true;box.hidden=false;mode.value="1";
})();

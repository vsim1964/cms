(() => {
"use strict";
if(typeof HTMLDialogElement==="undefined"||typeof HTMLDialogElement.prototype.showModal!=="function")return;
const images=Array.from(document.querySelectorAll(".article .article-image, .article .rich-content img"))
  .filter(img=>!img.closest("[contenteditable=true],a,button")&&img.getAttribute("src"));
if(!images.length)return;
const make=(tag,cls,text)=>{const el=document.createElement(tag);if(cls)el.className=cls;if(text)el.textContent=text;return el;};
const dialog=make("dialog","cms-image-viewer");
dialog.setAttribute("aria-label","Просмотр изображения");
const shell=make("div","cms-image-viewer-shell"),bar=make("div","cms-image-viewer-bar"),size=make("span","cms-image-viewer-size"),zoom=make("button","cms-image-viewer-zoom","Полный размер"),close=make("button","cms-image-viewer-close","Закрыть ×"),stage=make("div","cms-image-viewer-stage"),large=make("img","cms-image-viewer-image"),caption=make("p","cms-image-viewer-caption");
zoom.type=close.type="button";zoom.setAttribute("aria-pressed","false");
stage.tabIndex=0;stage.setAttribute("aria-label","Изображение; прокручивайте при увеличении");
large.alt="";caption.hidden=true;bar.append(size,zoom,close);stage.append(large);shell.append(bar,stage,caption);dialog.append(shell);document.body.append(dialog);
let opener=null,actual=false;
function setActual(value){
  actual=value;dialog.classList.toggle("cms-image-viewer-actual",actual);
  zoom.setAttribute("aria-pressed",String(actual));zoom.textContent=actual?"По размеру окна":"Полный размер";
  stage.scrollTop=0;stage.scrollLeft=0;
}
function updateSize(){
  if(!dialog.open)return;
  size.textContent=large.naturalWidth&&large.naturalHeight?large.naturalWidth+" × "+large.naturalHeight+" px":"";
}
large.addEventListener("load",updateSize);
large.addEventListener("error",()=>{if(dialog.open)size.textContent="Не удалось загрузить изображение";});
function open(img){
  if(dialog.open)return;
  const src=img.currentSrc||img.getAttribute("src");if(!src)return;
  opener=img;setActual(false);size.textContent="";
  const description=img.closest("figure")?.querySelector("figcaption")?.textContent?.trim()||img.alt||"";
  caption.textContent=description;caption.hidden=!description;
  large.alt=img.alt||description||"Увеличенное изображение";
  large.src=src;
  dialog.showModal();document.documentElement.classList.add("cms-image-viewer-open");
  updateSize();close.focus({preventScroll:true});
}
for(const img of images){
  img.classList.add("cms-zoomable-image");
  img.tabIndex=0;img.setAttribute("role","button");
  img.setAttribute("aria-label",img.alt?"Увеличить изображение: "+img.alt:"Увеличить изображение");
  img.addEventListener("click",()=>open(img));
  img.addEventListener("keydown",e=>{if(e.key==="Enter"||e.key===" "){e.preventDefault();open(img);}});
}
zoom.addEventListener("click",()=>setActual(!actual));
large.addEventListener("click",()=>setActual(!actual));
close.addEventListener("click",()=>dialog.close());
dialog.addEventListener("click",e=>{if(e.target===dialog)dialog.close();});
dialog.addEventListener("close",()=>{
  document.documentElement.classList.remove("cms-image-viewer-open");
  large.removeAttribute("src");caption.textContent="";caption.hidden=true;
  const previous=opener;opener=null;if(previous?.isConnected)previous.focus({preventScroll:true});
});
})();

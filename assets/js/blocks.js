(() => {
 "use strict";
 const form = document.getElementById("block-editor");
 if (!form) return;
 const kind = form.querySelector("#kind");
 function update() {
   for (const group of form.querySelectorAll("[data-block-kind]")) {
     group.hidden = group.dataset.blockKind !== kind.value;
   }
 }
 kind.addEventListener("change", update);
 update();
})();

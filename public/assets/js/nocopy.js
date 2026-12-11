// Sign-in page: block copy / cut / paste, text selection, drag and the right-click menu.
// Note: this is a deterrent only - browsers and DevTools can always bypass client-side rules.
(()=>{'use strict';
const stop=e=>{e.preventDefault();e.stopPropagation()};
['copy','cut','paste','contextmenu','dragstart','selectstart'].forEach(ev=>document.addEventListener(ev,stop,true));
document.addEventListener('keydown',e=>{
  const k=(e.key||'').toLowerCase();
  if((e.ctrlKey||e.metaKey)&&['c','x','v','a','u','s','p'].includes(k))stop(e);
  if(e.shiftKey&&k==='insert')stop(e);   // Shift+Insert paste
  if(e.ctrlKey&&k==='insert')stop(e);    // Ctrl+Insert copy
},true);
})();

(()=>{'use strict';
/* Register search bar: a small X inside the box clears the text (item search, or the Transaction History search). */
const q=document.getElementById('q'),b=document.getElementById('qClear');
if(!q||!b)return;
const sync=()=>{b.hidden=!q.value};
q.addEventListener('input',sync);q.addEventListener('keyup',sync);q.addEventListener('change',sync);q.addEventListener('focus',sync);
document.addEventListener('click',()=>setTimeout(sync,0),true);          // buttons that clear / change the box from code
b.addEventListener('mousedown',e=>e.preventDefault());                    // keep the cursor in the box
b.addEventListener('click',()=>{
  q.value='';
  q.dispatchEvent(new Event('input',{bubbles:true}));                     // pos.js refreshes the list / history exactly as when typing
  sync();q.focus();
});
q.addEventListener('keydown',e=>{if(e.key==='Escape'&&q.value){q.value='';q.dispatchEvent(new Event('input',{bubbles:true}));sync()}});
sync();
})();

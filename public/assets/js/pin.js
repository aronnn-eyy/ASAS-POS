(()=>{'use strict';
const $=s=>document.querySelector(s),form=$('#pinForm'),val=$('#pinValue'),boxes=[...document.querySelectorAll('.pin-boxes i')];
let pin='',show=false,sent=false;
const draw=()=>boxes.forEach((b,i)=>{b.textContent=pin[i]?(show?pin[i]:'•'):'';b.classList.toggle('on',i===pin.length)});
const press=k=>{
  if(sent)return;
  if(k==='show'){show=!show;$('[data-k=show]').classList.toggle('on',show)}else if(k==='del')pin=pin.slice(0,-1);else if(pin.length<6)pin+=k;
  draw();
  if(pin.length===6){
    // Server unreachable (status.js sets this): don't submit into a browser error page.
    if(document.documentElement.dataset.server==='down'){pin='';draw();return}
    sent=true;val.value=pin;form.submit()
  }
};
$('.pin-pad').addEventListener('click',e=>{const b=e.target.closest('[data-k]');if(b)press(b.dataset.k)});
document.addEventListener('keydown',e=>{
  if(/^\d$/.test(e.key))press(e.key);else if(e.key==='Backspace')press('del');
});
draw();
})();

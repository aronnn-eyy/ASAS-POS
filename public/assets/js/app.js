(()=>{
'use strict';
const $=(s,r=document)=>r.querySelector(s),$$=(s,r=document)=>[...r.querySelectorAll(s)];
window.toast=(m,t)=>{const b=$('#toasts');if(!b)return;const d=document.createElement('div');d.className='toast '+(t||'');d.textContent=m;b.appendChild(d);setTimeout(()=>d.remove(),3200)};
window.openModal=id=>{const m=document.getElementById(id);if(m)m.classList.add('open')};
window.closeModals=()=>$$('.modal.open').forEach(m=>m.classList.remove('open'));
document.addEventListener('click',e=>{
  const th=e.target.closest('[data-theme-toggle]');
  if(th){const n=document.documentElement.dataset.theme==='dark'?'light':'dark';document.documentElement.dataset.theme=n;localStorage.setItem('theme',n);return}
  const ed=e.target.closest('[data-edit]');
  if(ed){const m=document.getElementById(ed.dataset.target),f=$('form',m),d=JSON.parse(ed.dataset.edit);f.reset();
    Object.keys(d).forEach(k=>{const el=f.elements[k];if(!el)return;if(el.type==='checkbox')el.checked=+d[k]===1;else if(el.type!=='file'&&el.type!=='password')el.value=d[k]??''});
    $('[data-title]',m)&&($('[data-title]',m).textContent=ed.dataset.title||'Edit');openModal(m.id);return}
  const nw=e.target.closest('[data-new]');
  if(nw){const m=document.getElementById(nw.dataset.new),f=$('form',m);f.reset();if(f.elements.id)f.elements.id.value='';
    $$('input[type=checkbox][data-default]',f).forEach(c=>c.checked=true);
    $('[data-title]',m)&&($('[data-title]',m).textContent=nw.dataset.title||'New');openModal(m.id);return}
  const op=e.target.closest('[data-open]');if(op){openModal(op.dataset.open);return}
  const cl=e.target.closest('[data-close]');if(cl){cl.closest('.modal').classList.remove('open');return}
  if(e.target.classList&&e.target.classList.contains('modal'))e.target.classList.remove('open');
});
document.addEventListener('keydown',e=>{if(e.key==='Escape')closeModals()});
document.addEventListener('submit',e=>{const c=e.target.dataset.confirm;if(c&&!confirm(c))e.preventDefault()});
const clk=$('#clock');if(clk){const t=()=>clk.textContent=new Date().toLocaleString('en-PH',{weekday:'short',month:'short',day:'numeric',hour:'numeric',minute:'2-digit',second:'2-digit'});t();setInterval(t,1000)}
const fl=$('.flash');if(fl&&!fl.classList.contains('err'))setTimeout(()=>fl.remove(),4000);
})();

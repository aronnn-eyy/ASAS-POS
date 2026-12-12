(()=>{
'use strict';
const $=(s,r=document)=>r.querySelector(s),$$=(s,r=document)=>[...r.querySelectorAll(s)];
window.toast=(m,t)=>{
  // Register page: messages go to the status bar under the items (one line, repeats counted) instead of stacking pop-ups
  const sb=$('#statusBar');
  if(sb){
    const tx=$('#statusText'),ic=$('#statusIcon'),k=t||'info';
    const ICONS={
      err:'<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>',
      ok:'<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9.5"/><path d="m7.8 12.4 2.9 2.9 5.5-6"/></svg>'
    };
    tx.textContent=m;
    if(ic)ic.innerHTML=ICONS[k]||'';
    sb.className='statusbar show '+k;
    sb.setAttribute('role',k==='err'?'alert':'status');
    clearTimeout(sb._t);
    sb._t=setTimeout(()=>{sb.className='statusbar';tx.textContent='';if(ic)ic.innerHTML=''},k==='err'?5500:4000);
    if(!sb._x){sb._x=1;sb.addEventListener('click',()=>{clearTimeout(sb._t);sb.className='statusbar';tx.textContent='';const i=$('#statusIcon');if(i)i.innerHTML=''})}
    return;
  }
  const b=$('#toasts');if(!b)return;const d=document.createElement('div');d.className='toast '+(t||'');d.textContent=m;b.appendChild(d);setTimeout(()=>d.remove(),3200)};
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
/* Styled confirm popup (replaces the browser's confirm box). asasConfirm({title,text,rows:[[label,value]],note,yes,no,danger}) -> Promise<boolean> */
window.asasConfirm=o=>new Promise(res=>{
  o=o||{};
  let m=document.getElementById('asasConfirm');if(m)m.remove();
  m=document.createElement('div');m.className='modal';m.id='asasConfirm';
  const esc=t=>String(t==null?'':t).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
  m.innerHTML='<div class="sheet" style="width:min(420px,100%)" role="alertdialog" aria-modal="true"><div class="sheet-h"><h2>'+esc(o.title||'Please confirm')+'</h2></div>'
    +(o.text?'<p class="pc-q">'+esc(o.text)+'</p>':'')
    +((o.rows||[]).length?'<div class="pc-rows">'+o.rows.map(r=>'<div class="rcpt-row"><span>'+esc(r[0])+'</span><b>'+esc(r[1])+'</b></div>').join('')+'</div>':'')
    +(o.note?'<p class="mut" style="margin:10px 2px 0;font-size:13px">'+esc(o.note)+'</p>':'')
    +'<div class="sheet-f"><button type="button" class="btn" data-ac="0">'+esc(o.no||'Cancel')+'</button><button type="button" class="btn '+(o.danger?'danger':'pri')+'" data-ac="1" style="min-width:130px;font-weight:800">'+esc(o.yes||'Confirm')+'</button></div></div>';
  document.body.appendChild(m);
  let done=false;
  const end=v=>{if(done)return;done=true;document.removeEventListener('keydown',key,true);m.remove();res(v)};
  const key=e=>{if(e.key==='Escape'){e.stopPropagation();end(false)}};
  document.addEventListener('keydown',key,true);
  m.addEventListener('click',e=>{const b=e.target.closest('[data-ac]');if(b)end(b.dataset.ac==='1');else if(e.target===m)end(false)});
  m.classList.add('open');
  setTimeout(()=>{const n=m.querySelector('[data-ac="0"]');if(n)n.focus()},30);
});
document.addEventListener('submit',e=>{
  const c=e.target.dataset.confirm;if(!c)return;
  if(e.target.dataset.confirmed==='1'){delete e.target.dataset.confirmed;return}
  e.preventDefault();
  const f=e.target,sub=e.submitter;
  asasConfirm({title:'Please confirm',text:c,yes:'Yes, continue',danger:/void|delete|remove|discard|clear/i.test(c)}).then(ok=>{
    if(!ok)return;
    f.dataset.confirmed='1';
    if(f.requestSubmit)f.requestSubmit(sub||undefined);else f.submit();
  });
});
const clk=$('#clock');if(clk){const t=()=>clk.textContent=new Date().toLocaleString('en-PH',{weekday:'short',month:'short',day:'numeric',hour:'numeric',minute:'2-digit',second:'2-digit'});t();setInterval(t,1000)}
const fl=$('.flash');if(fl&&!fl.classList.contains('err'))setTimeout(()=>fl.remove(),4000);
})();

/* Below 1280px the left "Bill computation" panel is hidden, so its totals + cash/change block
   is docked into the bottom of the cart panel instead. Same elements, so pos.js keeps driving them. */
(()=>{
'use strict';
const bill=document.getElementById('bill'),foot=bill&&bill.querySelector('.bill-foot'),
  cartF=document.querySelector('.cart-f'),act=cartF&&cartF.querySelector('.cart-act');
if(!foot||!act)return;
const mq=matchMedia('(min-width:1280px)'),rail=document.getElementById('actRail'),pos=bill.parentNode,cat=pos.querySelector('.catalog');
function place(){
  if(mq.matches){if(foot.parentNode!==bill)bill.appendChild(foot);if(rail&&rail.parentNode!==pos)pos.insertBefore(rail,cat);document.body.classList.remove('bill-docked')}
  else{if(foot.parentNode!==cartF)cartF.insertBefore(foot,act);if(rail&&rail.parentNode!==cartF)cartF.insertBefore(rail,foot);document.body.classList.add('bill-docked')}
}
mq.addEventListener?mq.addEventListener('change',place):mq.addListener(place);
place();

/* On-screen keypad for typing the cash amount (works with the normal keyboard too) */
const cash=document.getElementById('bcCash'),pad=document.getElementById('bcPad'),
  padBtn=document.getElementById('bcPadBtn'),box=cash&&cash.closest('.bill-cash');
if(cash&&pad&&box){
  const fire=()=>cash.dispatchEvent(new Event('input',{bubbles:true}));
  const clean=v=>{v=String(v).replace(/[^\d.]/g,'');const i=v.indexOf('.');
    if(i>-1)v=v.slice(0,i+1)+v.slice(i+1).replace(/\./g,'').slice(0,2);return v.slice(0,10)};
  /* capture phase so the value is cleaned before pos.js reads it */
  cash.addEventListener('input',()=>{const c=clean(cash.value);if(c!==cash.value)cash.value=c},true);
  function press(k){
    let v=cash.value;
    if(k==='bk')v=v.slice(0,-1);
    else if(k==='c')v='';
    else if(k==='.'){if(v.includes('.'))return;v=(v||'0')+'.'}
    else{if(k==='00'&&!v)return;v=(v==='0'&&!v.includes('.'))?k.replace(/^0+/,'')||'0':v+k}
    v=clean(v);if(v===cash.value)return;
    cash.value=v;fire();
  }
  pad.addEventListener('mousedown',e=>e.preventDefault());           /* keep focus, no phone keyboard pop-up */
  pad.addEventListener('click',e=>{
    const q=e.target.closest('[data-amt]');if(q){cash.value=q.dataset.amt;fire();return}   /* quick amount: 100 / 200 / 300 / 400 */
    const b=e.target.closest('[data-k]');if(b)press(b.dataset.k)});
  box.classList.add('kp-open');   /* keypad is always shown (no Keypad toggle) */
}
})();

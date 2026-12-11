(()=>{
'use strict';
const S=window.POS,$=s=>document.querySelector(s);
const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const round=n=>Math.round((n+Number.EPSILON)*100)/100;
const fmt=n=>S.currency+Number(n).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
const TYPES={dine_in:'Dine-in',takeaway:'Takeaway',walkin:'Walk-in'};
const allowed=S.mode==='fnb'?['dine_in','takeaway']:S.mode==='retail'?['walkin']:['dine_in','takeaway','walkin'];
let products=[],cats=[],tables=[],cat=0,q='',method='cash',methodPicked=false;
const PRE=S.disc||{};
const PM=Object.assign({},S.methods||{cash:'Cash',card:'Card',ewallet:'E-wallet'},{multi:'Multiple'});
let st=Object.assign({cart:[],type:allowed[0],table:'',discT:'amt',discV:0,discK:'reg',discId:'',discName:'',discAddress:'',discPeople:[{name:'',id:'',address:''}],note:''},JSON.parse(localStorage.getItem('pos_state')||'{}'));
if(!allowed.includes(st.type))st.type=allowed[0];
if(!Array.isArray(st.discPeople)||!st.discPeople.length){st.discPeople=[{name:st.discName||'',id:st.discId||'',address:st.discAddress||''}]}
st.discPeople=st.discPeople.slice(0,20).map(p=>({name:String(p.name||''),id:String(p.id||''),address:String(p.address||'')}));
if(st.discK!=='reg'&&!PRE[st.discK]){st.discK='reg';st.discT='amt';st.discV=0}
let draftReady=false,draftTried=false,draftT=null,draftLast='';
const save=()=>{localStorage.setItem('pos_state',JSON.stringify(st));draftQueue()};
/* Temporary order file on the server (storage/drafts): the unsettled cart survives a refresh, a closed tab or cleared browser data */
function draftState(){return{cart:st.cart.map(l=>({id:l.id,qty:l.qty,disc:l.disc||null,mods:Array.isArray(l.mods)?l.mods:[]})),type:st.type,table:st.table,discT:st.discT,discV:st.discV,discK:st.discK,discId:st.discId,discName:st.discName,discAddress:st.discAddress,discPeople:st.discPeople,note:st.note}}
function draftQueue(){if(!draftReady)return;clearTimeout(draftT);draftT=setTimeout(draftFlush,600)}
function draftFlush(){
  draftT=null;
  const has=st.cart.length>0,action=has?'draft_save':'draft_clear',body=has?{draft:draftState()}:{};
  const sig=action+JSON.stringify(body);if(sig===draftLast)return;draftLast=sig;
  fetch('api.php?action='+action,{method:'POST',keepalive:true,headers:{'Content-Type':'application/json','X-CSRF':S.csrf},body:JSON.stringify(body)})
    .then(r=>{if(!r.ok)draftLast=''}).catch(()=>{draftLast=''});
}
addEventListener('pagehide',()=>{if(draftT){clearTimeout(draftT);draftFlush()}});
document.addEventListener('visibilitychange',()=>{if(document.visibilityState==='hidden'&&draftT){clearTimeout(draftT);draftFlush()}});

async function api(action,body){
  const r=await fetch('api.php?action='+action,body?{method:'POST',headers:{'Content-Type':'application/json','X-CSRF':S.csrf},body:JSON.stringify(body)}:{});
  const j=await r.json().catch(()=>({ok:false,error:'Server error. Check that Apache and MySQL are running.'}));
  if(!j.ok){if(r.status===401)location.href='login.php';throw new Error(j.error||'Request failed')}
  return j;
}

// discount in effect: a preset (NAAC, PWD, Senior, MEMC) is always a percent; its rate is fixed unless set to 0 in Settings
function discSpec(){
  const pr=PRE[st.discK];
  if(!pr)return{t:st.discT,v:+st.discV||0,pr:null};
  return{t:'pct',v:Math.min(pr.rate>0?pr.rate:(+st.discV||0),100),pr};
}
// item discount: taken off one cart line only ({t:'amt'|'pct',v}); the rest of the bill is computed on what is left
function itemDisc(l){
  const g=round(l.price*l.qty);if(!l.disc||!(+l.disc.v>0))return 0;
  const d=l.disc.t==='pct'?g*Math.min(+l.disc.v,100)/100:+l.disc.v;
  return round(Math.min(Math.max(d,0),g));
}
function calc(){
  const sub=round(st.cart.reduce((a,l)=>a+l.price*l.qty,0)),sp=discSpec();
  const itemD=round(st.cart.reduce((a,l)=>a+itemDisc(l),0)),sn=round(sub-itemD);
  let d,vex=0,tax,total;
  if(sp.pr&&sp.pr.vx){
    // VAT-exempt discount: remove VAT first, then discount the VAT-free amount
    const vb=S.inclusive?round(sn/(1+S.tax/100)):sn;
    vex=round(sn-vb);d=round(Math.min(Math.max(round(vb*sp.v/100),0),vb));tax=0;total=round(vb-d);
  }else{
    d=sp.t==='pct'?sn*sp.v/100:sp.v;
    d=round(Math.min(Math.max(d,0),sn));
    const base=sn-d;
    if(S.inclusive){total=round(base);tax=round(base-base/(1+S.tax/100))}else{tax=round(base*S.tax/100);total=round(base+tax)}
  }
  return{sub,d:round(d+itemD),itemD,vex,tax,total,pr:sp.pr,rate:sp.v,count:st.cart.reduce((a,l)=>a+l.qty,0)};
}

function renderChips(){
  const used=new Set(products.map(p=>+p.category_id));
  const vis=cats.filter(c=>used.has(+c.id));
  if(!vis.some(c=>+c.id===+cat))cat=vis.length?+vis[0].id:0; /* no "All" chip: default to the first category */
  $('#chips').innerHTML=vis.map(c=>`<button class="chip${cat==c.id?' on':''}" data-c="${c.id}">${esc(c.name)}</button>`).join('');
  chipNav(true);
}
/* Items without a photo get a line icon (not an emoji): picked from the stored emoji, then the item name, else a generic bag */
const IC={
  cup:'<path d="M5 9h11v5a5 5 0 0 1-5 5h-1a5 5 0 0 1-5-5V9z"/><path d="M16 10h1.5a2.5 2.5 0 0 1 0 5H16"/><path d="M8 3.5c0 1.2 1 1.2 1 2.5M12 3.5c0 1.2 1 1.2 1 2.5"/><path d="M4 21.5h13"/>',
  drink:'<path d="M6 8h12l-1.4 12a1.5 1.5 0 0 1-1.5 1.3H8.9A1.5 1.5 0 0 1 7.4 20z"/><path d="M5 8h14"/><path d="M13 8l1-5h3"/><path d="M7.2 13h9.6"/>',
  bottle:'<path d="M10 3h4v3l1.5 2.5V20a1.5 1.5 0 0 1-1.5 1.5h-4A1.5 1.5 0 0 1 8.5 20V8.5L10 6z"/><path d="M8.5 12h7M8.5 16h7"/>',
  fruit:'<path d="M12 7c-4.5-2-8 .5-8 5.5 0 4.5 3 7.5 8 7.5s8-3 8-7.5C20 7.5 16.5 5 12 7z"/><path d="M12 7c0-2 .8-3.4 2.5-4"/><path d="M12 7c-.2-1.4-1.3-2.4-3-2.5"/>',
  meal:'<path d="M7 3v8M5 3v5a2 2 0 0 0 4 0V3M7 11v10"/><path d="M17 21V3c-2.5 1.5-3.5 4.5-3.5 8H17"/>',
  cake:'<path d="M4 20h16v-6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2z"/><path d="M4 16c2 1.5 4 1.5 6 0s4-1.5 6 0 3 .8 4 0"/><path d="M12 12V9"/><path d="M12 9c-1-1-1-2 0-3 1 1 1 2 0 3z"/>',
  snack:'<circle cx="12" cy="12" r="8"/><circle cx="9" cy="10" r="1"/><circle cx="14.5" cy="9" r=".8"/><circle cx="13.5" cy="14" r="1"/><circle cx="9" cy="15" r=".8"/>',
  care:'<path d="M9 21h6a1 1 0 0 0 1-1v-8a3 3 0 0 0-3-3h-2a3 3 0 0 0-3 3v8a1 1 0 0 0 1 1z"/><path d="M12 9V5M10 5h5V3.5"/><path d="M8 14h8"/>',
  bag:'<path d="M5 8h14l-1 12H6z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>'
};
const IC_EMOJI={cup:'☕🍵',drink:'🧋🥤🧊🍹🧃🥛🍺🍷',bottle:'💧🍶🫗',fruit:'🥭🍎🍌🍊🍓🍇🍉🍍🥑🍋',meal:'🍔🌮🥪🍗🍚🍛🍜🍝🐟🍕🍱🥗🍳🌯🥘🍤',cake:'🍰🍨🍧🧁🍩🎂🍮',snack:'🍫🍟🍪🍿🥨🍬',care:'🧴🧼🪥😷🧻🧽'};
const IC_WORD=[['cup',/coffee|latte|americano|espresso|cappuccino|mocha|macchiato/],['drink',/tea|smoothie|shake|juice|soda|cola|milk|iced|frappe|lemonade/],['bottle',/water|bottle/],['fruit',/mango|apple|banana|fruit|orange|grape|melon/],['cake',/cake|ice cream|dessert|pie|donut|brownie|pudding/],['snack',/chip|cookie|chocolate|snack|candy|biscuit|cracker/],['care',/soap|shampoo|toothpaste|toothbrush|lotion|mask|tissue|deodorant|conditioner/],['meal',/burger|rice|meal|chicken|pasta|noodle|fries|sandwich|pizza|soup|fish|beef|pork/]];
function itemIcon(p){
  let k='';const em=(p.icon||'').trim();
  if(em){for(const n in IC_EMOJI){if([...IC_EMOJI[n]].some(c=>em.includes(c))){k=n;break}}}
  if(!k){const nm=(p.name||'').toLowerCase();const w=IC_WORD.find(x=>x[1].test(nm));if(w)k=w[0]}
  return `<svg class="pi-svg" viewBox="0 0 24 24" aria-hidden="true">${IC[k]||IC.bag}</svg>`;
}
function renderGrid(){
  const list=products.filter(p=>(!cat||p.category_id==cat)&&(!q||(p.name+' '+(p.sku||'')+' '+(p.barcode||'')).toLowerCase().includes(q)));
  $('#grid').innerHTML=list.length?list.map(p=>{
    const t=p.track_stock==1,out=t&&p.stock<=0,low=t&&p.stock>0&&p.stock<=S.low;
    return `<button class="pc${out?' out':''}" data-id="${p.id}" ${out?'disabled':''}><span class="pi">${p.image?`<img src="media.php?f=${encodeURIComponent(p.image)}" alt="" loading="lazy">`:itemIcon(p)}</span><b>${esc(p.name)}</b><span class="pp">${fmt(p.price)}</span>${out?'<em class="tag bad">Sold out</em>':low?`<em class="tag">${p.stock} left</em>`:''}</button>`}).join(''):'<p class="empty" style="grid-column:1/-1">No items match your search.</p>';
}
function renderTop(){
  $('#types').innerHTML=allowed.map(t=>`<button data-t="${t}" class="${st.type===t?'on':''}">${TYPES[t]}</button>`).join('');
  const tb=$('#table');tb.hidden=!(st.type==='dine_in'&&tables.length);
  tb.innerHTML='<option value="">No table</option>'+tables.map(t=>`<option value="${t.id}"${st.table==t.id?' selected':''}>Table ${esc(t.name)}</option>`).join('');
  orderTypeUI();
}
/* header "Order Type" dropdown: pick Dine-in / Takeaway / Walk-in (+ table for dine-in) */
function orderTypeUI(){
  const o=$('#otOpts');if(!o)return;
  o.innerHTML=allowed.map(t=>`<button type="button" data-t="${t}" class="${st.type===t?'on':''}" role="menuitemradio" aria-checked="${st.type===t}"><span>${TYPES[t]}</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></button>`).join('');
  const showT=st.type==='dine_in'&&tables.length,sel=$('#otTable');
  $('#otTblWrap').hidden=!showT;
  sel.innerHTML='<option value="">No table</option>'+tables.map(t=>`<option value="${t.id}"${st.table==t.id?' selected':''}>Table ${esc(t.name)}</option>`).join('');
  $('#otLabel').textContent=(TYPES[st.type]||'')+(showT&&tblName()?' · '+tblName():'');
}
function otClose(){const m=$('#otMenu');if(m){m.hidden=true;$('#otBtn').setAttribute('aria-expanded','false')}}
if($('#otBtn')){
  $('#otBtn').addEventListener('click',e=>{e.stopPropagation();const m=$('#otMenu');m.hidden=!m.hidden;$('#otBtn').setAttribute('aria-expanded',String(!m.hidden))});
  $('#otMenu').addEventListener('click',e=>e.stopPropagation());
  $('#otOpts').addEventListener('click',e=>{const b=e.target.closest('[data-t]');if(!b)return;st.type=b.dataset.t;save();renderTop();if(!(st.type==='dine_in'&&tables.length))otClose()});
  $('#otTable').addEventListener('change',e=>{st.table=e.target.value;save();renderTop();otClose()});
  document.addEventListener('click',otClose);
  document.addEventListener('keydown',e=>{if(e.key==='Escape')otClose()});
}
// plain percent presets read "20% Discount" (no "Off", no repeated rate); named ones (Senior, PWD...) keep "Senior Discount (20%)"
function discLabel(c,lower){
  const w=lower?'discount':'Discount',pr=c.pr;
  if(/%\s*off$/i.test(pr.label)){const r=+c.rate||0;return `${r>0?r+'%':'Custom %'} ${w}`}
  return `${pr.label} ${w} (${+c.rate||0}%)`;
}
/* Item modifiers = text-only notes per cart line (shown on the bill, receipt and kitchen order) */
function modsOf(l){return Array.isArray(l.mods)?l.mods:[]}
function parseMods(v){try{const a=typeof v==='string'?JSON.parse(v||'[]'):v;return Array.isArray(a)?a.map(String).filter(Boolean):[]}catch(e){return[]}}
function modsHtml(l){const m=modsOf(l);return m.length?`<span class="lmod">» ${m.map(esc).join(' · ')}</span>`:''}
/* Proceed Payment looks disabled until a payment type is chosen (it stays clickable so the cashier still gets the message) */
function updPayBtn(){
  const b=$('#pay');if(!b)return;
  let off=false;
  if(!b.disabled){
    if(document.querySelector('.mp-mode')){const mc=$('#mpConfirm');off=!!(mc&&mc.disabled)}
    else off=!methodPicked&&!(+$('#bcCash').value>0);
  }
  b.classList.toggle('is-off',off);b.setAttribute('aria-disabled',off?'true':'false');
  b.title=off?(document.querySelector('.mp-mode')?'Add the remaining amount first':'Choose a payment method first'):'';
}
function modLock(b){const m=$('#modBtn');if(m)m.disabled=!!b}
function renderCart(){
  const c=calc();
  const nf=n=>Number(n).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
  $('#lines').innerHTML=st.cart.length?'<div class="lhead"><span>QTY</span><span>DESCRIPTION</span><span>U.PRICE</span><span>AMOUNT</span></div>'+st.cart.map((l,i)=>{const g=round(l.price*l.qty),d=itemDisc(l);return `<div class="line"><b class="lq">${l.qty}</b><button type="button" class="lname" data-a="cfg" data-i="${i}" aria-label="Configure ${esc(l.name)}"><b class="ln">${esc(l.name)}</b>${modsHtml(l)}</button><span class="lu">${nf(l.price)}</span><b class="la">${nf(round(g-d))}</b><div class="qty"><button data-a="dec" data-i="${i}" aria-label="Less">−</button><button data-a="inc" data-i="${i}" aria-label="More">+</button></div><button class="rm" data-a="rm" data-i="${i}" aria-label="Remove ${esc(l.name)}">✕</button>${d>0?`<small class="idm">Item discount -${fmt(d)}</small>`:''}</div>`}).join(''):'<div class="empty">No items yet.<br><small>Tap a product to start the order.</small></div>';
  const sp=c.pr&&c.count>0,dl=sp?discLabel(c,true):'Discount',tl=sp&&c.pr.vx?S.taxLabel+' exempt':S.taxLabel+(S.inclusive?' included':'')+` (${S.tax}%)`,vl=S.taxLabel+' exemption';  // labels stay neutral until there are items
  $('#sub').textContent=fmt(c.sub);$('#disc').textContent='-'+fmt(c.d);$('#discRow').hidden=c.d<=0;$('#discL').textContent=dl;
  $('#vex').textContent='-'+fmt(c.vex);$('#vexRow').hidden=c.vex<=0;$('#vexL').textContent=vl;
  $('#taxL').textContent=tl;$('#tax').textContent=fmt(c.tax);
  $('#total').textContent=fmt(c.total);$('#pay').textContent='Proceed Payment '+fmt(c.total);$('#pay').disabled=!c.count;$('#printBill').disabled=!c.count;$('#sendKit').disabled=!c.count;$('#hold').disabled=!c.count;
  $('#cbn').textContent=`View order · ${c.count} item${c.count===1?'':'s'}`;$('#cbt').textContent=fmt(c.total);$('#cartbar').disabled=false;
  // left-hand bill computation panel
  $('#bcItems').textContent=c.count+' item'+(c.count===1?'':'s');
  $('#bcLines').innerHTML=st.cart.length?st.cart.map((l,i)=>`<div class="bl"><span class="bn">${esc(l.name)}</span><b class="bt">${fmt(l.price*l.qty)}</b><div class="bctl"><div class="qty"><button data-a="dec" data-i="${i}" aria-label="Less ${esc(l.name)}">−</button><span>${l.qty}</span><button data-a="inc" data-i="${i}" aria-label="More ${esc(l.name)}">+</button></div><span class="bq">× ${fmt(l.price)}</span></div>${modsOf(l).length?`<div class="bmod">» ${modsOf(l).map(esc).join(' · ')}</div>`:''}${itemDisc(l)>0?`<div class="bdisc"><span>Item discount${l.disc.t==='pct'?` (${+l.disc.v}%)`:''}</span><span class="bda">-${fmt(itemDisc(l))}</span><button type="button" data-a="rmd" data-i="${i}" aria-label="Remove item discount">✕</button></div>`:''}</div>`).join(''):'<p class="empty">No items yet.</p>';
  $('#bcSub').textContent=fmt(c.sub);$('#bcDisc').textContent=(c.d>0?'-':'')+fmt(c.d);$('#bcDiscL').textContent=c.pr?discLabel(c):'Discount';$('#bcSvcL').textContent=`Service Charge (${+S.svcRate||0}%)`;$('#bcSvc').textContent=fmt(c.svc||0);  // fixed order: Subtotal, VAT, Discount, Service Charge, Total (rows always shown)
  $('#bcTaxL').textContent=`${S.tax}% ${S.taxLabel}`;$('#bcTax').textContent=c.vex>0?'-'+fmt(c.vex):fmt(c.tax);  // VAT row shows the VAT exemption when a VAT-exempt discount applies
  $('#bcTotal').textContent=fmt(c.total);
  if(!c.count)$('#bcCash').value='';
  updBill(c);
  document.querySelectorAll('#discKinds [data-d]').forEach(b=>{const on=b.dataset.d===st.discK;b.classList.toggle('on',on);b.setAttribute('aria-pressed',on)});$('#discT').value=st.discT;$('#discT').disabled=!!c.pr;
  if(document.activeElement!==$('#discV'))$('#discV').value=st.discV||'';
  $('#discV').readOnly=!!(c.pr&&c.pr.rate>0);$('#discV').placeholder=c.pr?'Percent (%)':'Discount';
  $('#discEnter').disabled=!(c.pr&&c.pr.need); renderDiscPeople(); $('#discPersonCount').disabled=!(c.pr&&c.pr.need);
  $('#discModalT').textContent=$('#discModalH').textContent=c.pr?c.pr.label+' discount details':'Discount details';
  if(document.activeElement!==$('#note'))$('#note').value=st.note||'';
  const dn=$('#discTypeNow');if(dn)dn.textContent=(c.pr?c.pr.label:'Regular')+(c.itemD>0?' + Item':'');
  {const on=c.itemD>0;$('#itemDiscBtn').classList.toggle('on',on);$('#itemDiscBtn').setAttribute('aria-pressed',on)}
  save();if(window.mpSync)window.mpSync();updPayBtn();
}

function add(id){
  const p=products.find(x=>x.id==id);if(!p)return;
  const l=st.cart.find(x=>x.id==id),have=l?l.qty:0;
  if(p.track_stock==1&&have+1>p.stock){toast(`Only ${p.stock} of ${p.name} in stock`,'err');return}
  if(l)l.qty++;else st.cart.push({id:p.id,name:p.name,price:+p.price,qty:1});
  renderCart();
}
function reset(){st.cart=[];st.discV=0;st.note='';st.table='';if(st.discK!=='reg')st.discT='amt';st.discK='reg';st.discId='';st.discName='';st.discAddress='';st.discPeople=[{name:'',id:'',address:''}];setMethod('cash',false);renderCart();renderTop()}

// events
$('#chips').addEventListener('click',e=>{if(histMode)return;const b=e.target.closest('[data-c]');if(!b)return;cat=+b.dataset.c;renderChips();renderGrid()});
$('#grid').addEventListener('click',e=>{const b=e.target.closest('[data-id]');if(b)add(b.dataset.id)});
$('#types').addEventListener('click',e=>{const b=e.target.closest('[data-t]');if(!b)return;st.type=b.dataset.t;renderTop();save()});
$('#table').addEventListener('change',e=>{st.table=e.target.value;save()});
// + / − / delete: same controls in the cart and in the Bill computation panel
function lineClick(e){
  const b=e.target.closest('[data-a]');if(!b)return;const l=st.cart[+b.dataset.i];if(!l)return;
  if(b.dataset.a==='cfg'){openItemDisc(+b.dataset.i);return}
  if(b.dataset.a==='inc'){add(l.id);return}
  if(b.dataset.a==='rmd'){delete l.disc;renderCart();return}
  if(b.dataset.a==='dec'){l.qty--;if(l.qty<=0)st.cart.splice(+b.dataset.i,1)}else st.cart.splice(+b.dataset.i,1);
  renderCart();
}
$('#lines').addEventListener('click',lineClick);
$('#bcLines').addEventListener('click',lineClick);
function discKindsOpen(){}  /* kept for old calls */
function actPanel(name){  /* ONE category at a time in the box: Discount OR Payment; press the active one again to empty the box */
  const map={disc:['#panelDisc','#abDisc'],pay:['#panelPay','#abPay']};
  const open=$(map[name][0]).hidden;
  for(const k in map){const el=$(map[k][0]),btn=$(map[k][1]),on=open&&k===name;
    el.hidden=!on;btn.classList.toggle('sel',on);btn.setAttribute('aria-expanded',on);
  }
}
$('#abDisc').addEventListener('click',()=>actPanel('disc'));
$('#abPay').addEventListener('click',()=>actPanel('pay'));
$('#actPad').addEventListener('click',e=>{
  const b=e.target.closest('[data-soon]');if(b){toast(b.dataset.soon+' is not available yet','err');return}
  const p=e.target.closest('[data-proxy]');
  if(p){const t=$('#'+p.dataset.proxy);if(t&&!t.disabled)t.click();else toast(p.dataset.need||'Not available right now','err')}
});
$('#discKinds').addEventListener('click',e=>{
  const kb=e.target.closest('[data-d]');if(!kb)return;
  st.discK=kb.dataset.d;const pr=PRE[st.discK];
  if(pr){st.discT='pct';st.discV=pr.rate>0?pr.rate:'';if(!pr.need){st.discId='';st.discName=''}}else{st.discT='amt';st.discV=0;st.discId='';st.discName=''}
  renderCart();if(pr&&pr.need)openDisc();
});
/* discount details: "Enter Information" button opens a small form; what was entered shows in the fixed box below it */
function renderDiscPeople(){
 const list=$('#discPeopleList'); if(!list)return;
 const people=st.discPeople||[]; $('#discPersonCount').value=people.length||1;
 list.innerHTML=people.map((p,i)=>`<section class="disc-person-card"><div class="disc-person-head"><b>Person ${i+1}</b>${people.length>1?`<button type="button" class="disc-remove" data-person-remove="${i}" aria-label="Remove person ${i+1}">Remove</button>`:''}</div><label>Name<input class="in" data-person-field="name" data-person-index="${i}" value="${esc(p.name)}" maxlength="80" placeholder="Enter full name" autocomplete="off"></label><label>ID No.<input class="in" data-person-field="id" data-person-index="${i}" value="${esc(p.id)}" maxlength="60" placeholder="Enter Senior / PWD ID number" autocomplete="off"></label><label>Address<input class="in" data-person-field="address" data-person-index="${i}" value="${esc(p.address)}" maxlength="180" placeholder="Enter complete address" autocomplete="off"></label></section>`).join('');
}
function openDisc(){if($('#discEnter').disabled)return;renderDiscPeople();openModal('discModal');setTimeout(()=>{const i=$('#discPeopleList input');if(i)i.focus()},60)}
$('#discEnter').addEventListener('click',openDisc);
$('#discPersonCount').addEventListener('change',e=>{let n=Math.max(1,Math.min(20,parseInt(e.target.value,10)||1));while(st.discPeople.length<n)st.discPeople.push({name:'',id:'',address:''});st.discPeople=st.discPeople.slice(0,n);renderDiscPeople();save()});
$('#discPeopleList').addEventListener('input',e=>{const i=e.target.closest('[data-person-field]');if(!i)return;const n=+i.dataset.personIndex,k=i.dataset.personField;if(st.discPeople[n]){st.discPeople[n][k]=i.value;save()}});
$('#discPeopleList').addEventListener('click',e=>{const b=e.target.closest('[data-person-remove]');if(!b)return;st.discPeople.splice(+b.dataset.personRemove,1);if(!st.discPeople.length)st.discPeople.push({name:'',id:'',address:''});renderDiscPeople();save()});
$('#discSave').addEventListener('click',()=>{const people=st.discPeople||[];if(!people.length||people.some(p=>!p.name.trim()||!p.id.trim())){toast('Please enter the name and ID number for every person.','err');return}closeModals();renderCart();save()});
$('#discClear').addEventListener('click',()=>{st.discPeople=[{name:'',id:'',address:''}];renderDiscPeople();save()});
// item discount popup: pick one cart item, then a peso or percent amount off that item only
function itemPrev(){
  const l=st.cart[+$('#idItem').value];if(!l){$('#idPrev').textContent='';return}
  const t=$('#idT').value,v=+$('#idV').value||0,g=round(l.price*l.qty),d=round(Math.min(Math.max(t==='pct'?g*Math.min(v,100)/100:v,0),g));
  $('#idPrev').innerHTML=v>0?`Item total ${fmt(g)} &rarr; <b>${fmt(round(g-d))}</b> <span class="mut">(-${fmt(d)})</span>`:`Item total ${fmt(g)}`;
}
function fillItemDisc(){
  const l=st.cart[+$('#idItem').value];if(!l)return;
  $('#idQ').value=l.qty;$('#idT').value=l.disc?l.disc.t:'amt';$('#idV').value=l.disc?l.disc.v:'';$('#idRemove').hidden=!l.disc;itemPrev();
}
function openItemDisc(pick){
  if(!st.cart.length){toast('Add an item to the order first','err');return}
  $('#idItem').innerHTML=st.cart.map((l,k)=>`<option value="${k}">${esc(l.name)} × ${l.qty} (${fmt(l.price*l.qty)})${l.disc?' *':''}</option>`).join('');
  const k=(typeof pick==='number')?pick:st.cart.findIndex(l=>!(itemDisc(l)>0));$('#idItem').value=k<0?0:k;
  fillItemDisc();openModal('itemModal');setTimeout(()=>$('#idV').focus(),60);
}
function applyItemDisc(){
  const l=st.cart[+$('#idItem').value];if(!l)return;
  const q=Math.floor(+$('#idQ').value);if(!(q>=1)){toast('Quantity must be at least 1','err');$('#idQ').focus();return}
  const pr=products.find(x=>x.id==l.id);if(pr&&pr.track_stock==1&&q>pr.stock){toast(`Only ${pr.stock} of ${pr.name} in stock`,'err');$('#idQ').focus();return}
  l.qty=q;
  let v=+$('#idV').value;const t=$('#idT').value;
  if(v>0){if(t==='pct')v=Math.min(v,100);l.disc={t,v}}else delete l.disc;
  closeModals();renderCart();
}
$('#itemDiscBtn').addEventListener('click',()=>openItemDisc());
$('#idItem').addEventListener('change',fillItemDisc);
$('#idT').addEventListener('change',itemPrev);$('#idV').addEventListener('input',itemPrev);$('#idQ').addEventListener('input',()=>{const l=st.cart[+$('#idItem').value];if(l){const q=Math.max(1,Math.floor(+$('#idQ').value)||1),g=round(l.price*q);$('#idPrev').innerHTML=`Item total ${fmt(g)}`;}});
$('#idApply').addEventListener('click',applyItemDisc);
$('#idRemove').addEventListener('click',()=>{const l=st.cart[+$('#idItem').value];if(l)delete l.disc;closeModals();renderCart()});
$('#itemModal').addEventListener('keydown',e=>{if(e.key==='Enter'&&e.target.tagName!=='SELECT'){e.preventDefault();applyItemDisc()}});
$('#discT').addEventListener('change',e=>{st.discT=e.target.value;renderCart()});
$('#discV').addEventListener('input',e=>{st.discV=e.target.value;renderCart()});
$('#note').addEventListener('input',e=>{st.note=e.target.value;save()});
$('#clear').addEventListener('click',()=>{if(st.cart.length&&confirm('Clear this order?'))reset()});
$('#cartbar').addEventListener('click',()=>$('#cart').classList.add('open'));
$('#closeCart').addEventListener('click',()=>$('#cart').classList.remove('open'));

const qi=$('#q');
qi.addEventListener('input',()=>{if(histMode)return;q=qi.value.trim().toLowerCase();renderGrid()});
qi.addEventListener('keydown',e=>{
  if(histMode||e.key!=='Enter'||!q)return;
  const exact=products.find(p=>(p.barcode&&p.barcode.toLowerCase()===q)||(p.sku&&p.sku.toLowerCase()===q));
  const hits=products.filter(p=>(p.name+' '+(p.sku||'')+' '+(p.barcode||'')).toLowerCase().includes(q));
  const p=exact||(hits.length===1?hits[0]:null);
  if(p){add(p.id);qi.value='';q='';renderGrid()}else toast('No single match. Narrow your search.','err');
});
document.addEventListener('keydown',e=>{
  if(e.key==='F2'){e.preventDefault();qi.focus();qi.select()}
  if(e.key==='F9'){e.preventDefault();if(st.cart.length)openPay()}
});

// payment
function quickAmounts(t){const s=new Set([t]);[50,100,500,1000].forEach(n=>{const v=Math.ceil(t/n)*n;if(v>=t)s.add(v)});return [...s].sort((a,b)=>a-b).slice(0,5)}
function openPay(){
  if(window.mpPayClick&&window.mpPayClick())return;
  const c=calc();if(!c.count)return;
  if(c.pr&&c.pr.need&&!(st.discId||'').trim()){toast(`Enter the ID number for the ${c.pr.label} discount`,'err');openDisc();return}
  // payment already set up on the keypad / payment types: ask Yes / No instead of opening the Take payment pop-up
  {const got=+$('#bcCash').value||0,ready=method==='cash'?got+0.001>=c.total:methodPicked;
   if(ready){
     const rows=[['Amount due',fmt(c.total)]];
     if(method==='cash'){rows.push(['Cash received',fmt(got)]);rows.push(['Change',fmt(Math.max(0,round(got-c.total)))])}
     askPayConfirm(`Are you sure you want to proceed with ${PM[method]||method} payment?`,rows,()=>quickCheckout(got));return;
   }}
  // no payment type chosen and no amount typed: don't open the Take payment pop-up, ask for a payment method instead
  if(!methodPicked&&!(+$('#bcCash').value>0)){toast('Please choose a payment method','err');if($('#panelPay').hidden)actPanel('pay');return}
  $('#dueAmt').textContent=fmt(c.total);$('#cashIn').value=$('#bcCash').value||'';
  $('#quick').innerHTML=quickAmounts(c.total).map(v=>`<button class="btn" data-v="${v}">${v===c.total?'Exact':fmt(v)}</button>`).join('');
  setMethod(method);openModal('payModal');setTimeout(()=>$('#cashIn').focus(),60);
}
// payment-type buttons: lit only when the cashier picked one, or (while Multiple payment is open) when it is used in a payment line — never a silent default
function refreshMethodBtns(){
  const multi=window.mpUsed?window.mpUsed():null;
  document.querySelectorAll('#methods [data-m]').forEach(b=>{
    const on=multi?multi.includes(b.dataset.m):(methodPicked&&b.dataset.m===method);
    b.classList.toggle('on',on);
  });
}
let pcYesFn=null;
function askPayConfirm(text,rows,onYes){
  $('#pcQ').textContent=text;
  $('#pcRows').innerHTML=rows.map(r=>`<div class="pc-row"><span>${esc(r[0])}</span><b>${esc(r[1])}</b></div>`).join('');
  pcYesFn=onYes;$('#pcYes').disabled=false;openModal('payConfirmModal');setTimeout(()=>$('#pcYes').focus(),50);
}
/* After a validated payment: no "Payment complete" popup — the receipt prints automatically via a hidden frame */
function autoPrintReceipt(id){
  let f=document.getElementById('autoPrintFrame');
  if(f)f.remove();
  f=document.createElement('iframe');
  f.id='autoPrintFrame';f.title='Receipt (auto print)';f.setAttribute('aria-hidden','true');
  f.style.cssText='position:fixed;right:0;bottom:0;width:0;height:0;border:0;opacity:0;pointer-events:none';
  f.src='receipt.php?id='+encodeURIComponent(id)+'&print=1';
  document.body.appendChild(f);
  toast('Payment complete — printing receipt…');
}
async function quickCheckout(got){
  if(PRE[st.discK]&&PRE[st.discK].need&&(!st.discPeople?.length||st.discPeople.some(p=>!p.name.trim()||!p.id.trim()))){toast('Complete the name and ID number for every Senior / PWD person.','err');return}
  try{
    const r=await api('checkout',payload({method,paid:method==='cash'?got:0}));
    closeModals();$('#cart').classList.remove('open');
    autoPrintReceipt(r.id);
    reset();loadProducts();
  }catch(err){toast(err.message,'err')}
}
$('#pcNo').addEventListener('click',()=>{pcYesFn=null;closeModals()});
$('#pcYes').addEventListener('click',()=>{const f=pcYesFn;pcYesFn=null;$('#pcYes').disabled=true;closeModals();if(f)f()});
function setMethod(m,picked){
  method=m;if(picked!==undefined)methodPicked=!!picked;refreshMethodBtns();
  const bp=$('#bcPay');if(bp)bp.textContent=PM[m]||m;const pt=$('#payTypeNow');if(pt)pt.textContent=PM[m]||m;const pm=$('#payMethodNow');if(pm)pm.textContent=PM[m]||m;
  $('#cashBox').hidden=m!=='cash';updChange();updPayBtn();
}
function updChange(){
  const c=calc(),got=+$('#cashIn').value||0,ch=round(got-c.total);
  $('#chg').textContent=ch>0?fmt(ch):fmt(0);
  $('#confirmPay').disabled=method==='cash'&&got+0.001<c.total;
}
function updBill(c){
  c=c||calc();const got=(+$('#bcCash').value||0)+(window.mpPaidSum?window.mpPaidSum():0),box=$('#bcChange');
  const short=c.count&&got>0&&got+0.001<c.total;
  $('#bcChL').textContent=short?'Balance':'Change';
  $('#bcChg').textContent=short?fmt(round(c.total-got)):fmt(c.count&&got>=c.total?round(got-c.total):0);
  const canFill=!!(short&&window.mpRemaining&&window.mpRemaining()>0.001);box.classList.toggle('fill',canFill);box.setAttribute('role',canFill?'button':'');if(canFill){box.tabIndex=0;box.title='Click to put the balance in the keypad'}else{box.removeAttribute('tabindex');box.removeAttribute('title')}
  box.classList.toggle('short',!!short);box.classList.toggle('paid',!!(c.count&&!short&&got>0&&got+0.001>=c.total));
  updPayBtn();
}
$('#bcCash').addEventListener('input',()=>updBill());
// Multiple payment: click the Balance row to drop the remaining amount into the keypad field, then tap a payment type
function fillBalance(){
  const r=window.mpRemaining?window.mpRemaining():0;if(!(r>0.001))return;
  const i=$('#bcCash');i.value=r.toFixed(2);updBill();i.focus();
}
$('#bcChange').addEventListener('click',()=>{if($('#bcChange').classList.contains('fill'))fillBalance()});
// click Total bill: put the amount to bill in the keypad field (the unpaid balance while Multiple payment is open)
function fillTotal(){
  const c=calc();if(!c.count)return;
  const r=window.mpRemaining?window.mpRemaining():0;
  const v=r>0.001?r:c.total;
  const i=$('#bcCash');i.value=v.toFixed(2);updBill();i.focus();
}
$('#bcTotalRow').addEventListener('click',fillTotal);
$('#bcTotalRow').addEventListener('keydown',e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();fillTotal()}});
$('#bcChange').addEventListener('keydown',e=>{if((e.key==='Enter'||e.key===' ')&&$('#bcChange').classList.contains('fill')){e.preventDefault();fillBalance()}});
$('#pay').addEventListener('click',openPay);

// Print Receipt / Send Kitchen: print the current order from the screen (nothing is saved or sent anywhere else)
function printArea(html){let a=$('#printArea');if(!a){a=document.createElement('div');a.id='printArea';document.body.appendChild(a)}a.innerHTML=html;document.body.classList.add('printing');window.print()}
addEventListener('afterprint',()=>{document.body.classList.remove('printing');const a=$('#printArea');if(a)a.innerHTML=''});
const nowStr=()=>new Date().toLocaleString('en-PH',{dateStyle:'medium',timeStyle:'short'});
const tblName=()=>{const t=tables.find(t=>t.id==st.table);return t?'Table '+t.name:''};
$('#printBill').addEventListener('click',()=>{
  const c=calc();if(!c.count)return;
  const items=st.cart.map(l=>`<div class="tk-it"><div class="tk-row"><span>${esc(l.name)}</span><span>${fmt(l.price*l.qty)}</span></div><div class="tk-sm">${l.qty} × ${fmt(l.price)}</div>${modsOf(l).length?`<div class="tk-sm">» ${modsOf(l).map(esc).join(', ')}</div>`:''}${itemDisc(l)>0?`<div class="tk-sm">Item discount -${fmt(itemDisc(l))}</div>`:''}</div>`).join('');
  const rows=[['Subtotal',fmt(c.sub)],[`${S.tax}% ${S.taxLabel}`,c.vex>0?'-'+fmt(c.vex):fmt(c.tax)],['Discount',(c.d>0?'-':'')+fmt(c.d)],['Service Charge',fmt(0)]]
    .map(r=>`<div class="tk-row"><span>${r[0]}</span><span>${r[1]}</span></div>`).join('');
  const pre=c.pr&&c.pr.need&&c.count?`<hr><div class="tk-sm"><b>${esc(c.pr.label)} discount</b><br>Name: ${esc(st.discName||'')||'________________'}<br>ID No.: ${esc(st.discId||'')}<br>Address: ${esc(st.discAddress||'')}</div>`:'';
  printArea(`<div class="tk"><div class="tk-c"><h1>${esc(S.store)}</h1><div class="tk-sm">${esc(S.address)}<br>${esc(S.phone)}</div></div><hr>
    <div class="tk-row"><span>Date</span><span>${nowStr()}</span></div><div class="tk-row"><span>Cashier</span><span>${esc(S.cashier)}</span></div>
    <div class="tk-row"><span>Type</span><span>${TYPES[st.type]||''}${tblName()?' · '+esc(tblName()):''}</span></div>${(st.note||'').trim()?`<div class="tk-sm">Remarks: ${esc(st.note)}</div>`:''}<hr>${items}<hr>${rows}
    <div class="tk-row tk-g"><span>TOTAL</span><span>${fmt(c.total)}</span></div>${pre}<hr><div class="tk-c tk-sm">Payment pending</div></div>`);
});
$('#sendKit').addEventListener('click',()=>{
  if(!st.cart.length)return;
  const items=st.cart.map(l=>`<div class="tk-k"><b>${l.qty} ×</b> ${esc(l.name)}${modsOf(l).length?`<div class="tk-sm"><b>» ${modsOf(l).map(esc).join(', ')}</b></div>`:''}</div>`).join('');
  printArea(`<div class="tk"><div class="tk-c"><h1>KITCHEN ORDER</h1></div><hr>
    <div class="tk-row"><span>${TYPES[st.type]||''}${tblName()?' · '+esc(tblName()):''}</span><span>${nowStr()}</span></div><hr>${items}
    ${(st.note||'').trim()?`<hr><div class="tk-sm">Remarks: ${esc(st.note)}</div>`:''}</div>`);
  toast('Order sent to kitchen');
});
$('#methods').addEventListener('click',e=>{const b=e.target.closest('[data-m]');if(!b)return;if(window.mpKeypadPay&&window.mpKeypadPay(b.dataset.m))return;setMethod(b.dataset.m,true)});
$('#cashIn').addEventListener('input',updChange);
$('#quick').addEventListener('click',e=>{const b=e.target.closest('[data-v]');if(b){$('#cashIn').value=b.dataset.v;updChange()}});
$('#cashIn').addEventListener('keydown',e=>{if(e.key==='Enter'&&!$('#confirmPay').disabled)$('#confirmPay').click()});
const payload=x=>Object.assign({items:st.cart.map(l=>({id:l.id,qty:l.qty,idt:l.disc?l.disc.t:'',idv:l.disc?+l.disc.v:0,mods:modsOf(l)})),order_type:st.type,table_id:st.type==='dine_in'?(st.table||null):null,disc_type:st.discT,disc_val:+st.discV||0,disc_code:st.discK==='reg'?'':st.discK,disc_id:(st.discId||'').trim(),disc_name:(st.discName||'').trim(),disc_address:(st.discAddress||'').trim(),disc_details:st.discPeople||[],note:st.note},x||{});
$('#confirmPay').addEventListener('click',async()=>{
  if(PRE[st.discK]&&PRE[st.discK].need&&(!st.discPeople?.length||st.discPeople.some(p=>!p.name.trim()||!p.id.trim()))){toast('Complete the name and ID number for every Senior / PWD person.','err');return}
  const b=$('#confirmPay');b.disabled=true;
  try{
    const r=await api('checkout',payload({method,paid:+$('#cashIn').value||0}));
    closeModals();$('#cart').classList.remove('open');
    autoPrintReceipt(r.id);
    reset();loadProducts();
  }catch(err){toast(err.message,'err');b.disabled=false}
});
$('#printR').addEventListener('click',()=>{const f=$('#rframe');f.contentWindow.focus();f.contentWindow.print()});

/* Modifier button (beside Remarks): pick presets or type a custom note for any item in the cart */
const MODS=[
  {g:'ice',x:1,l:['No ice','Less ice','Extra ice']},
  {g:'sugar',x:1,l:['No sugar','Less sugar','Extra sugar']},
  {g:'temp',x:1,l:['Hot','Iced','Extra hot']},
  {g:'add',l:['Extra shot','Extra cream','Less milk','No straw','Pack separately']}
];
let mdDraft=[],mdK=0;
function mdRender(){
  const cur=mdDraft[mdK]||[];
  $('#mdChips').innerHTML=MODS.map(g=>`<div class="md-g">${g.l.map(t=>`<button type="button" class="chip${cur.includes(t)?' on':''}" data-md="${esc(t)}" data-mg="${g.x?g.g:''}">${esc(t)}</button>`).join('')}</div>`).join('');
  $('#mdSel').innerHTML=cur.length?cur.map((t,i)=>`<span class="md-tag">${esc(t)}<button type="button" data-mdx="${i}" aria-label="Remove ${esc(t)}">✕</button></span>`).join(''):'<span class="md-none">No modifiers yet. Pick one above or add a custom note.</span>';
}
function mdAdd(t,g){
  let cur=mdDraft[mdK]||[];
  if(cur.includes(t)){cur=cur.filter(x=>x!==t)}
  else{
    if(g){const grp=MODS.find(x=>x.g===g).l;cur=cur.filter(x=>!grp.includes(x))}
    if(cur.length>=10){toast('Up to 10 modifiers per item','err');return}
    cur.push(t);
  }
  mdDraft[mdK]=cur;mdRender();
}
function openMod(){
  if(histMode)return;
  if(!st.cart.length){toast('Add an item to the order first','err');return}
  mdDraft=st.cart.map(l=>[...modsOf(l)]);
  $('#mdItem').innerHTML=st.cart.map((l,k)=>`<option value="${k}">${esc(l.name)} × ${l.qty}</option>`).join('');
  mdK=st.cart.length-1;$('#mdItem').value=mdK;$('#mdCustom').value='';
  mdRender();openModal('modModal');setTimeout(()=>$('#mdCustom').focus(),60);
}
function mdCustom(){
  const t=$('#mdCustom').value.replace(/\s+/g,' ').trim().slice(0,40);if(!t)return;
  const cur=mdDraft[mdK]||[];
  if(!cur.some(x=>x.toLowerCase()===t.toLowerCase())){if(cur.length>=10){toast('Up to 10 modifiers per item','err');return}cur.push(t);mdDraft[mdK]=cur}
  $('#mdCustom').value='';mdRender();$('#mdCustom').focus();
}
$('#modBtn').addEventListener('click',openMod);
$('#mdItem').addEventListener('change',()=>{mdK=+$('#mdItem').value||0;mdRender()});
$('#mdChips').addEventListener('click',e=>{const b=e.target.closest('[data-md]');if(b)mdAdd(b.dataset.md,b.dataset.mg)});
$('#mdSel').addEventListener('click',e=>{const b=e.target.closest('[data-mdx]');if(!b)return;(mdDraft[mdK]||[]).splice(+b.dataset.mdx,1);mdRender()});
$('#mdAddC').addEventListener('click',mdCustom);
$('#mdCustom').addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();mdCustom()}});
$('#mdClear').addEventListener('click',()=>{mdDraft[mdK]=[];mdRender()});
$('#mdApply').addEventListener('click',()=>{
  const c=$('#mdCustom').value.trim();if(c)mdCustom();
  st.cart.forEach((l,k)=>{const m=mdDraft[k]||[];if(m.length)l.mods=m;else delete l.mods});
  closeModals();renderCart();toast('Modifiers saved','ok');
});

// hold / resume
async function heldCount(){try{const r=await api('held'),n=r.held.length,b=$('#heldCount');b.textContent=n;b.hidden=!n;return r.held}catch(e){return[]}}
$('#hold').addEventListener('click',async()=>{
  if(st.discK!=='reg'&&(!st.discPeople?.length||st.discPeople.some(p=>!p.name.trim()||!p.id.trim()))){toast('Complete the name and ID number for every Senior / PWD person.','err');return}
  try{await api('hold',payload());toast('Order put on hold');reset();$('#cart').classList.remove('open');heldCount()}catch(err){toast(err.message,'err')}
});
$('#heldBtn').addEventListener('click',async()=>{
  const list=await heldCount();
  $('#heldList').innerHTML=list.length?list.map(h=>`<div class="held-item"><div><b>${esc(h.order_no)}</b><br><span class="mut">${TYPES[h.order_type]||''}${h.tbl?' · '+esc(h.tbl):''} · ${h.n} item${h.n==1?'':'s'} · ${fmt(h.total)}</span></div><div style="display:flex;gap:6px"><button class="btn sm danger" data-del="${h.id}">Discard</button><button class="btn sm pri" data-res="${h.id}">Resume</button></div></div>`).join(''):'<p class="empty">No held orders.</p>';
  openModal('heldModal');
});
$('#heldList').addEventListener('click',async e=>{
  const d=e.target.closest('[data-del]'),r=e.target.closest('[data-res]');
  try{
    if(d){if(!confirm('Discard this held order?'))return;await api('delete_held',{id:+d.dataset.del});$('#heldBtn').click();return}
    if(r){
      if(st.cart.length&&!confirm('Replace the current order with this held order?'))return;
      const x=await api('resume&id='+r.dataset.res);
      st.cart=[];x.items.forEach(i=>{const p=products.find(p=>p.id==i.id);if(p){const l={id:p.id,name:p.name,price:+p.price,qty:+i.qty,mods:parseMods(i.mods)},dd=round(+i.price*+i.qty-+i.total);if(dd>0)l.disc={t:'amt',v:dd};st.cart.push(l)}});
      st.type=allowed.includes(x.order.order_type)?x.order.order_type:allowed[0];st.table=x.order.table_id||'';st.discT=x.order.disc_type;st.discV=+x.order.disc_val||0;st.note=x.order.note||'';
      st.discK=x.order.disc_code&&PRE[x.order.disc_code]?x.order.disc_code:'reg';st.discId=x.order.disc_id||'';st.discName=x.order.disc_name||'';st.discAddress=x.order.disc_address||'';try{st.discPeople=JSON.parse(x.order.disc_details||'[]')}catch(e){st.discPeople=[]}if(!st.discPeople.length)st.discPeople=[{name:st.discName,id:st.discId,address:st.discAddress}];
      closeModals();renderTop();renderCart();heldCount();
    }
  }catch(err){toast(err.message,'err')}
});

async function draftRestore(){
  try{
    if(!st.cart.length){
      const d=(await api('draft_load')).draft;
      if(d&&Array.isArray(d.cart)&&d.cart.length){
        const cart=[];
        d.cart.forEach(i=>{
          const p=products.find(x=>x.id==i.id);if(!p)return;
          let qty=Math.max(1,Math.floor(+i.qty)||1);if(p.track_stock==1)qty=Math.min(qty,+p.stock);if(qty<1)return;
          const l={id:p.id,name:p.name,price:+p.price,qty};
          if(i.disc&&+i.disc.v>0)l.disc={t:i.disc.t==='pct'?'pct':'amt',v:+i.disc.v};
          const m=parseMods(i.mods);if(m.length)l.mods=m;
          cart.push(l);
        });
        if(cart.length){
          st.cart=cart;
          st.type=allowed.includes(d.type)?d.type:allowed[0];
          st.table=tables.some(t=>t.id==d.table)?String(d.table):'';
          st.discK=d.discK&&PRE[d.discK]?d.discK:'reg';
          st.discT=st.discK==='reg'&&d.discT==='pct'?'pct':'amt';
          st.discV=+d.discV||0;
          st.discId=String(d.discId||'');st.discName=String(d.discName||'');st.discAddress=String(d.discAddress||'');
          st.discPeople=(Array.isArray(d.discPeople)&&d.discPeople.length?d.discPeople:[{name:'',id:'',address:''}]).slice(0,20).map(p=>({name:String(p.name||''),id:String(p.id||''),address:String(p.address||'')}));
          st.note=String(d.note||'');
          renderTop();renderCart();
          toast('Unsettled order restored','ok');
        }
      }
    }
  }catch(e){}
  draftReady=true;draftQueue();
}
async function loadProducts(){
  try{const r=await api('products');products=r.products;cats=r.categories;tables=r.tables;
    st.cart=st.cart.filter(l=>products.some(p=>p.id==l.id));
    if(!histMode){renderChips();renderGrid()}
    renderTop();renderCart();
    if(!draftTried){draftTried=true;draftRestore()}}
  catch(err){$('#grid').innerHTML=`<p class="empty" style="grid-column:1/-1">${esc(err.message)}</p>`}
}
loadProducts();heldCount();

/* Transaction History: filters + list; select row → items in sidebar + receipt */
let histMode=false,histOrders=[],histSelected=null,histFilter='all';
const TYPES_H={dine_in:'Dine-in',takeaway:'Takeaway',walkin:'Walk-in'};
const HIST_FILTERS=[
  {id:'all',label:'All'},
  {id:'paid',label:'History'},
  {id:'held',label:'Open / Hold'},
  {id:'void',label:'Void'},
  {id:'empty',label:'Empty'}
];
function histStatusPill(o){
  if(o.status==='void')return ' <span class="pill bad">Void</span>';
  if(o.status==='held')return ' <span class="pill warn">Hold</span>';
  if(+o.n===0||+o.total<=0)return ' <span class="pill">Empty</span>';
  return '';
}
function renderHistory(){
  const catEl=document.querySelector('.catalog');
  if(catEl)catEl.classList.toggle('hist-mode',histMode);
  const btn=$('#histBtn');
  if(btn){btn.setAttribute('aria-pressed',histMode?'true':'false')}
  if(!histMode){
    histSelected=null;
    renderChips();renderGrid();renderCart();
    return;
  }
  const filters=HIST_FILTERS.map(f=>`<button type="button" class="hist-filter hf-${f.id}${histFilter===f.id?' on':''}" data-hf="${f.id}">${['held','void','empty'].includes(f.id)?'<span class="hf-dot" aria-hidden="true"></span>':''}<span class="hf-label">${f.label}</span></button>`).join('');
  const emptyMsg={
    all:'No transactions found.',
    paid:'No completed (paid) transactions.',
    held:'No open / held transactions.',
    void:'No voided transactions.',
    empty:'No empty transactions.'
  }[histFilter]||'No transactions found.';
  const rows=histOrders.length?histOrders.map(o=>{
    const when=new Date((o.created_at||'').replace(' ','T'));
    const time=isNaN(when)?'':when.toLocaleString(undefined,{month:'short',day:'numeric',hour:'numeric',minute:'2-digit'});
    const type=TYPES_H[o.order_type]||o.order_type||'';
    const meta=[type,o.tbl?('Table '+o.tbl):'',(+o.n)+' item'+(+o.n===1?'':'s'),o.cashier||''].filter(Boolean).join(' · ');
    const on=histSelected&&+histSelected.id===+o.id?' on':'';
    const stClass=o.status==='void'?' void':(o.status==='held'?' held':'');
    return `<button type="button" class="hist-row${stClass}${on}" data-hist="${o.id}">
      <div class="hist-main">
        <b class="hist-no">${esc(o.order_no)}${histStatusPill(o)}</b>
        <span class="hist-meta mut">${esc(meta)}</span>
      </div>
      <div class="hist-side">
        <b class="hist-amt">${fmt(o.total)}</b>
        <span class="hist-time mut">${esc(time)}</span>
      </div>
    </button>`;
  }).join(''):`<p class="empty">${emptyMsg}</p>`;
  $('#grid').innerHTML=`<div class="hist-filters">${filters}</div><div class="hist-list">${rows}</div>`;
}
function renderHistSidebar(order,items){
  const money=n=>fmt(n);
  const when=new Date((order.created_at||'').replace(' ','T'));
  const dateStr=isNaN(when)?'':when.toLocaleString(undefined,{month:'short',day:'numeric',year:'numeric',hour:'numeric',minute:'2-digit'});
  const type=TYPES_H[order.order_type]||order.order_type||'';
  const typeLine=order.tbl?type+' · Table '+order.tbl:type;
  const methodMap=PM;
  const method=methodMap[order.method]||(order.method||'');
  const sub=+order.subtotal||items.reduce((a,i)=>a+(+i.total||0),0);
  const disc=+order.discount||0;
  const tax=+order.tax||0;
  const total=+order.total||0;
  const paid=+order.paid||0;
  const change=+order.change_amt||0;
  const itemLines=items.length?items.map(it=>{
    const lineTotal=+it.total||0,unit=+it.price||0,qty=+it.qty||0;
    const idd=Math.max(0,Math.round((unit*qty-lineTotal)*100)/100);
    return `<div class="rcpt-it">
      <div class="rcpt-row"><span>${esc(it.name)}</span><span>${money(lineTotal)}</span></div>
      <div class="rcpt-sm">${qty} × ${money(unit)}</div>
      ${parseMods(it.mods).length?`<div class="rcpt-sm">» ${parseMods(it.mods).map(esc).join(', ')}</div>`:''}
      ${idd>0?`<div class="rcpt-sm">Item discount -${money(idd)}</div>`:''}
    </div>`;
  }).join(''):'<div class="rcpt-sm">No items</div>';
  const voidBanner=order.status==='void'?'<div class="rcpt-void">VOIDED</div>':'';
  const holdBanner=order.status==='held'?'<div class="rcpt-hold">ON HOLD</div>':'';
  $('#lines').innerHTML=`<div class="rcpt-view">
    ${voidBanner}${holdBanner}
    <div class="rcpt-row"><span>Order</span><span>${esc(order.order_no||'')}</span></div>
    <div class="rcpt-row"><span>Date</span><span>${esc(dateStr)}</span></div>
    <div class="rcpt-row"><span>Cashier</span><span>${esc(order.cashier||'-')}</span></div>
    <div class="rcpt-row"><span>Type</span><span>${esc(typeLine)}</span></div>
    ${order.note?`<div class="rcpt-sm">Remarks: ${esc(order.note)}</div>`:''}
    <hr class="rcpt-hr">
    ${itemLines}
    <hr class="rcpt-hr">
    <div class="rcpt-row"><span>Subtotal</span><span>${money(sub)}</span></div>
    ${disc>0?`<div class="rcpt-row"><span>Discount</span><span>-${money(disc)}</span></div>`:''}
    <div class="rcpt-row rcpt-total"><span>TOTAL</span><span>${money(total)}</span></div>
    ${S.inclusive?`<div class="rcpt-row rcpt-sm2"><span>${esc(S.taxLabel||'VAT')} included (${S.tax}%)</span><span>${money(tax)}</span></div>`:`<div class="rcpt-row"><span>${esc(S.taxLabel||'Tax')} (${S.tax}%)</span><span>${money(tax)}</span></div>`}
    ${method?`<hr class="rcpt-hr">${order.method==='multi'&&(order.payments||[]).length?order.payments.map(p=>`<div class="rcpt-row"><span>${esc(PM[p.method]||p.method)}</span><span>${money(+p.amount)}</span></div>`).join(''):`<div class="rcpt-row"><span>${esc(method)}</span><span>${money(paid)}</span></div>`}`:''}
    ${change>0?`<div class="rcpt-row"><span>Change</span><span>${money(change)}</span></div>`:''}
    <hr class="rcpt-hr">
    <div class="rcpt-foot">Thank you! Please come again.</div>
  </div>`;
  $('#sub').textContent=money(sub);
  $('#disc').textContent='-'+money(disc);$('#discRow').hidden=disc<=0;$('#discL').textContent='Discount';
  $('#vexRow').hidden=true;
  $('#taxL').textContent=(S.taxLabel||'VAT')+(S.inclusive?' included':'')+` (${S.tax}%)`;
  $('#tax').textContent=money(tax);
  $('#total').textContent=money(total);
  $('#bcItems').textContent=(items.reduce((a,i)=>a+(+i.qty||0),0))+' item'+(items.length===1?'':'s');
  ['#pay','#sendKit','#hold'].forEach(s=>{const el=$(s);if(el)el.disabled=true});
  const note=$('#note');if(note){note.value=order.note||'';note.readOnly=true;modLock(true)}
  const pr=$('#printBill');if(pr){pr.disabled=false;pr.dataset.histId=order.id}
}
async function loadHistory(){
  const r=await api('history&limit=40&filter='+encodeURIComponent(histFilter));
  histOrders=r.orders||[];
  histSelected=null;
  renderHistory();
  $('#lines').innerHTML='<div class="empty">Select a transaction<br><small>to view the receipt here.</small></div>';
  ['#pay','#printBill','#sendKit','#hold'].forEach(s=>{const el=$(s);if(el)el.disabled=true});
  const note=$('#note');if(note){note.value='';note.readOnly=true;modLock(true)}
  const pr=$('#printBill');if(pr)delete pr.dataset.histId;
}
async function selectHistory(id){
  try{
    const r=await api('order_detail&id='+id);
    histSelected=r.order;
    renderHistory();
    renderHistSidebar(r.order,r.items||[]);
    // full receipt shown in the right sidebar — no popup modal
  }catch(err){toast(err.message,'err')}
}
async function toggleHistory(){
  histMode=!histMode;
  if(histMode){
    if(window.closeMultiPanel)window.closeMultiPanel();
    try{await loadHistory()}
    catch(err){histMode=false;toast(err.message,'err');renderHistory()}
  }else{
    const note=$('#note');if(note){note.readOnly=false;note.value=st.note||'';modLock(false)}
    const pr=$('#printBill');if(pr)delete pr.dataset.histId;
    renderHistory();
  }
}
if($('#histBtn'))$('#histBtn').addEventListener('click',toggleHistory);
$('#grid').addEventListener('click',e=>{
  if(!histMode)return;
  const f=e.target.closest('[data-hf]');
  if(f){
    histFilter=f.dataset.hf;
    loadHistory().catch(err=>toast(err.message,'err'));
    return;
  }
  const b=e.target.closest('[data-hist]');
  if(b)selectHistory(b.dataset.hist);
});
// Print Receipt while viewing history opens that order's receipt
const _printBill=$('#printBill');
if(_printBill)_printBill.addEventListener('click',e=>{
  if(!histMode||!_printBill.dataset.histId)return;
  e.preventDefault();e.stopImmediatePropagation();
  const id=_printBill.dataset.histId;
  if($('#rframe')){$('#rframe').src='receipt.php?id='+id;openModal('rcptModal')}
  else window.open('receipt.php?id='+id,'_blank');
},true);

/* register action labels: ONE common font size for every button, as big as possible while the longest word still fits */
function fitActs(){
  const spans=[...document.querySelectorAll('.actpad .ab span')];if(!spans.length)return;
  const fits=()=>spans.every(s=>{const b=s.parentElement,cs=getComputedStyle(b),room=b.clientWidth-parseFloat(cs.paddingLeft)-parseFloat(cs.paddingRight);return room<=0||s.getBoundingClientRect().width<=room+.5});
  let f=10.5;spans.forEach(s=>s.style.fontSize=f+'px');
  while(f>8&&!fits()){f-=.25;spans.forEach(s=>s.style.fontSize=f+'px')}
}
fitActs();addEventListener('resize',fitActs);addEventListener('load',fitActs);
if(document.fonts&&document.fonts.ready)document.fonts.ready.then(fitActs);

/* Action rail: page with Next (top) / Previous (bottom); show as many buttons as fit */
(function(){
  const pad=$('#actPad'),nav=$('#actNav'),prev=$('#actPrev'),next=$('#actNext'),rail=pad&&pad.closest('.actrail');
  if(!pad||!nav)return;
  let page=0,perPage=5;
  const MIN_TILE=72;                       /* smallest comfortable tile height (px) */
  function items(){return [...pad.querySelectorAll('.ab')]}
  /* How many tiles fit in one page. Tiles are stretched afterwards to fill the rail,
     so we size against a minimum tile height instead of whatever the tile is right now. */
  function calcPerPage(){
    const list=items(),total=list.length;
    if(!total)return 5;
    if(!rail||document.body.classList.contains('bill-docked'))return Math.min(total,6); /* docked: 3 x 2 grid */
    const gap=parseFloat(getComputedStyle(pad).rowGap)||7;
    const rs=getComputedStyle(rail);
    const inner=rail.clientHeight-(parseFloat(rs.paddingTop)||0)-(parseFloat(rs.paddingBottom)||0);
    const rows=h=>Math.max(1,Math.floor((h+gap)/(MIN_TILE+gap)));
    const wasHidden=nav.hidden;nav.hidden=false;
    const ns=getComputedStyle(nav);
    const navH=nav.getBoundingClientRect().height+(parseFloat(ns.marginTop)||0)+(parseFloat(ns.marginBottom)||0);
    nav.hidden=wasHidden;
    const fit=rows(inner-navH);
    /* Fill the first page with as many tiles as fit; only the leftovers go to the next page. */
    return Math.min(total,fit);
  }
  function pages(){return Math.max(1,Math.ceil(items().length/perPage))}
  function draw(){
    const docked=document.body.classList.contains('bill-docked');
    perPage=calcPerPage();
    const list=items(),pgs=pages();
    if(page>=pgs)page=pgs-1;
    if(page<0)page=0;
    list.forEach((b,i)=>{b.hidden=!(i>=page*perPage&&i<(page+1)*perPage);b.classList.remove('ab-wide','ab-full')});
    /* docked 3-column grid: stretch the last tile of a page so no empty cell is left */
    if(docked){
      const vis=list.filter(b=>!b.hidden),r=vis.length%3;
      if(r&&vis.length)vis[vis.length-1].classList.add(r===1?'ab-full':'ab-wide');
    }
    pad.style.setProperty('--ab-rows',docked?Math.ceil(Math.min(perPage,list.length)/3):Math.min(perPage,list.length));
    nav.hidden=false;                      /* Next / Previous are always shown (disabled when there is only one page) */
    if(prev){prev.disabled=page<=0}
    if(next){next.disabled=page>=pgs-1}
  }
  if(prev)prev.addEventListener('click',()=>{page--;draw()});
  if(next)next.addEventListener('click',()=>{page++;draw()});
  addEventListener('resize',draw);
  addEventListener('load',draw);
  draw();
})();

/* category bar: left/right arrows + slim scroll bar, shown only when there are more categories than fit */
function chipNav(reveal){
  const el=$('#chips'),L=$('#chipL'),R=$('#chipR'),tr=$('#chipTrack'),th=$('#chipThumb');
  if(!el||!L)return;
  const over=el.scrollWidth>el.clientWidth+2;
  L.hidden=R.hidden=tr.hidden=!over;
  if(!over)return;
  if(reveal){const on=el.querySelector('.chip.on');if(on){const l=on.offsetLeft-el.offsetLeft,r=l+on.offsetWidth;
    if(l<el.scrollLeft)el.scrollLeft=Math.max(0,l-8);else if(r>el.scrollLeft+el.clientWidth)el.scrollLeft=r-el.clientWidth+8}}
  const max=el.scrollWidth-el.clientWidth;
  L.disabled=el.scrollLeft<=1;R.disabled=el.scrollLeft>=max-1;
  const w=Math.max(12,el.clientWidth/el.scrollWidth*100);
  th.style.width=w+'%';th.style.left=(max?el.scrollLeft/max*(100-w):0)+'%';
}
(function(){
  const el=$('#chips');if(!el||!$('#chipL'))return;
  const step=()=>Math.max(160,el.clientWidth*.7);
  $('#chipL').addEventListener('click',()=>el.scrollBy({left:-step(),behavior:'smooth'}));
  $('#chipR').addEventListener('click',()=>el.scrollBy({left:step(),behavior:'smooth'}));
  el.addEventListener('scroll',()=>chipNav(false),{passive:true});
  addEventListener('resize',()=>chipNav(false));
  addEventListener('load',()=>chipNav(true));
  if(document.fonts&&document.fonts.ready)document.fonts.ready.then(()=>chipNav(true));
  /* mouse wheel scrolls the bar sideways */
  $('#chipBar').addEventListener('wheel',e=>{
    if(el.scrollWidth<=el.clientWidth+2||Math.abs(e.deltaY)<=Math.abs(e.deltaX))return;
    e.preventDefault();el.scrollLeft+=e.deltaY;
  },{passive:false});
  /* drag the scroll bar thumb, or click the track to jump */
  const tr=$('#chipTrack'),th=$('#chipThumb');let drag=null;
  th.addEventListener('pointerdown',e=>{drag={x:e.clientX,s:el.scrollLeft};th.setPointerCapture(e.pointerId);e.preventDefault()});
  th.addEventListener('pointermove',e=>{if(!drag)return;const k=(el.scrollWidth-el.clientWidth)/Math.max(1,tr.clientWidth-th.offsetWidth);el.scrollLeft=drag.s+(e.clientX-drag.x)*k});
  const end=()=>{drag=null};th.addEventListener('pointerup',end);th.addEventListener('pointercancel',end);
  tr.addEventListener('pointerdown',e=>{if(e.target===th)return;const r=tr.getBoundingClientRect(),f=(e.clientX-r.left-th.offsetWidth/2)/Math.max(1,r.width-th.offsetWidth);
    el.scrollTo({left:Math.min(1,Math.max(0,f))*(el.scrollWidth-el.clientWidth),behavior:'smooth'})});
})();

/* Multiple payment: settle one bill with several payment types (cash, GCash, card ...) */
(function(){
  let lines=[],openTotal=0;
  const panel=$('#multiPanel'),catEl=document.querySelector('.catalog');
  const isOpen=()=>!panel.hidden;
  function showPanel(on){
    panel.hidden=!on;catEl.classList.toggle('mp-mode',on);
    if(!on){setMethod(method)}
    const b=$('#abMulti');if(b)b.setAttribute('aria-pressed',on?'true':'false');
    if(on)panel.scrollIntoView({block:'nearest'});
  }
  window.closeMultiPanel=()=>{if(isOpen()){lines=[];showPanel(false);updBill()}};
  window.mpPaidSum=()=>isOpen()?sum():0;
  window.mpRemaining=()=>isOpen()?round(calc().total-sum()):0;
  window.mpUsed=()=>isOpen()?lines.map(l=>l.method):null;
  // keypad amount + payment-type button: add that amount as one payment line and keep looping until the bill is covered
  window.mpKeypadPay=m=>{
    const c=calc();if(!c.count)return false;
    const typed=round(+$('#bcCash').value||0);
    if(!isOpen()){
      if(!(typed>0&&typed+0.001<c.total))return false;   // full amount or nothing typed: normal single payment
      if(c.pr&&c.pr.need&&!(st.discId||'').trim()){toast(`Enter the ID number for the ${c.pr.label} discount`,'err');openDisc();return true}
      if(histMode)toggleHistory();
      closeModals();lines=[];openTotal=c.total;showPanel(true);
    }
    const rem=round(c.total-sum());
    if(rem<=0.001){toast('Bill is fully covered — press Confirm payment');return true}
    const a=typed>0?typed:rem;
    if(m!=='cash'&&a>rem+0.001){toast('Only cash can be more than the remaining amount','err');return true}
    const ex=lines.find(l=>l.method===m);if(ex)ex.amount=round(ex.amount+a);else lines.push({method:m,amount:a});
    $('#bcCash').value='';render();
    return true;
  };
  window.mpPayClick=()=>{
    if(!isOpen())return false;
    const b=$('#mpConfirm');
    if(b.disabled){toast('Add the remaining amount first','err');return true}
    askPayConfirm('Are you sure you want to proceed with Multiple payment?',[['Amount due',fmt(calc().total)],...lines.map(l=>[PM[l.method]||l.method,fmt(l.amount)])],()=>b.click());
    return true;
  };
  // keep the panel in step with the cart: if the bill changes while it is open, start the payment lines over
  window.mpSync=()=>{
    if(!isOpen())return;
    const c=calc();
    if(!c.count){window.closeMultiPanel();return}
    if(Math.abs(c.total-openTotal)>0.001){openTotal=c.total;lines=[];toast('Bill changed — payments cleared','err')}
    render();
  };
  const sum=()=>round(lines.reduce((a,l)=>a+l.amount,0));
  function render(){
    const c=calc(),paid=sum(),rem=round(c.total-paid);
    $('#mpList').innerHTML=lines.length?lines.map((l,i)=>`<div class="mp-row"><i>${i+1}</i><span>${esc(PM[l.method]||l.method)}</span><b>${fmt(l.amount)}</b><button type="button" class="icon-btn" data-mpdel="${i}" aria-label="Remove payment">&times;</button></div>`).join(''):'<p class="empty">No payments yet.<br>Enter an amount on the keypad, then tap a payment type.</p>';
    $('#mpPaid').textContent=fmt(paid);
    $('#mpRemL').textContent=rem>0.001?'Balance':'Change';
    const mr=$('#mpRem').closest('.mp-rem');if(mr){mr.classList.toggle('short',rem>0.001);mr.classList.toggle('paid',rem<=0.001&&lines.length>0)}
    $('#mpRem').textContent=fmt(rem>0.001?rem:Math.max(0,-rem));
    $('#mpConfirm').disabled=!(lines.length&&rem<=0.001);
    const bp=$('#bcPay');if(bp)bp.textContent='Multiple';
    refreshMethodBtns();updBill(c);
  }
  function openMulti(){
    const c=calc();
    if(!c.count){toast('Add items to the order first','err');return}
    if(c.pr&&c.pr.need&&!(st.discId||'').trim()){toast(`Enter the ID number for the ${c.pr.label} discount`,'err');openDisc();return}
    if(histMode)toggleHistory();
    closeModals();lines=[];openTotal=c.total;showPanel(true);render();setTimeout(()=>{const a=$('#bcCash');if(a)a.focus()},60);
  }
  $('#abMulti').addEventListener('click',()=>isOpen()?window.closeMultiPanel():openMulti());
  $('#mpClose').addEventListener('click',window.closeMultiPanel);
  document.addEventListener('keydown',e=>{if(e.key==='Escape'&&isOpen()&&!document.querySelector('.modal.open'))window.closeMultiPanel()});
  $('#mpList').addEventListener('click',e=>{const d=e.target.closest('[data-mpdel]');if(d){lines.splice(+d.dataset.mpdel,1);render()}});
  $('#mpConfirm').addEventListener('click',async()=>{
    const pr=PRE[st.discK];
    if(pr&&pr.need&&(!st.discPeople?.length||st.discPeople.some(p=>!p.name.trim()||!p.id.trim()))){toast('Complete the name and ID number for every Senior / PWD person.','err');return}
    const b=$('#mpConfirm');b.disabled=true;
    try{
      const r=await api('checkout',payload({method:'multi',payments:lines.map(l=>({method:l.method,amount:l.amount})),paid:sum()}));
      lines=[];showPanel(false);closeModals();$('#cart').classList.remove('open');
      autoPrintReceipt(r.id);
      reset();loadProducts();
    }catch(err){toast(err.message,'err');b.disabled=false}
  });
})();

/* option boxes show at most 9 buttons (3 x 3); with more, the 9th button becomes "Next" and pages through the rest */
function pager(box,sel){
  if(!box)return;
  const items=[...box.querySelectorAll(sel)];
  if(items.length<=9){items.forEach(b=>b.hidden=false);return}
  const per=8,pages=Math.ceil(items.length/per);let page=0;
  const nb=document.createElement('button');nb.type='button';nb.className=(box.id==='discKinds'?'dk ':'')+'pg';nb.setAttribute('aria-label','Next options');
  box.appendChild(nb);
  const draw=()=>{items.forEach((b,i)=>b.hidden=!(i>=page*per&&i<(page+1)*per));nb.innerHTML=`Next &rsaquo; <small>${page+1}/${pages}</small>`};
  nb.addEventListener('click',()=>{page=(page+1)%pages;draw()});
  draw();
}
pager($('#discKinds'),'[data-d]');pager($('#methods'),'[data-m]');
})();

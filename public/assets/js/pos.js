(()=>{
'use strict';
const S=window.POS,$=s=>document.querySelector(s);
const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const round=n=>Math.round((n+Number.EPSILON)*100)/100;
const fmt=n=>S.currency+Number(n).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
const TYPES={dine_in:'Dine In',takeaway:'Take Out',walkin:'Walk-in',delivery:'Delivery',foodpanda:'Foodpanda',grabfood:'GrabFood'};
const QS=S.mode!=='retail';   // Quick Service start screen is the default register flow; only a retail-only store skips it
const allowed=QS?['dine_in','takeaway','delivery','foodpanda','grabfood']:['walkin'];
let products=[],cats=[],tables=[],cat=0,q='',method='cash',methodPicked=false;
const PRE=S.disc||{};
const PM=Object.assign({},S.methods||{cash:'Cash',card:'Card',ewallet:'E-wallet'},{multi:'Multiple'});
let st=Object.assign({cart:[],type:allowed[0],table:'',discT:'amt',discV:0,discK:'reg',discId:'',discName:'',discAddress:'',discPeople:[{name:'',id:'',address:''}],note:''},JSON.parse(localStorage.getItem('pos_state')||'{}'));
if(!allowed.includes(st.type))st.type=allowed[0];
if(!Array.isArray(st.discPeople)||!st.discPeople.length){st.discPeople=[{name:st.discName||'',id:st.discId||'',address:st.discAddress||''}]}
st.discPeople=st.discPeople.slice(0,20).map(p=>({name:String(p.name||''),id:String(p.id||''),address:String(p.address||'')}));
if(st.discK!=='reg'&&!PRE[st.discK]){st.discK='reg';st.discT='amt';st.discV=0}
let draftReady=false,draftTried=false,draftT=null,draftLast='';
const save=()=>{localStorage.setItem('pos_state',JSON.stringify(st));draftQueue();if(typeof renderOrderNo==='function')renderOrderNo()};
/* Temporary order file on the server (storage/drafts): the unsettled cart survives a refresh, a closed tab or cleared browser data */
function draftState(){return{cart:st.cart.map(l=>({id:l.id,qty:l.qty,disc:l.disc||null,mods:Array.isArray(l.mods)?l.mods:[]})),type:st.type,table:st.table,discT:st.discT,discV:st.discV,discK:st.discK,discId:st.discId,discName:st.discName,discAddress:st.discAddress,discPeople:st.discPeople,note:st.note,startedAt:st.startedAt||0,orderId:st.orderId||0}}
function draftQueue(){if(!draftReady)return;clearTimeout(draftT);draftT=setTimeout(draftFlush,600)}
function draftFlush(){
  draftT=null;
  if(st.cart.length>0){openSave().then(sendDraft);return}
  if(st.picked&&st.type){   // order type picked: the open order (and its OR number) stays, even with no items
    openSave();
    fetch('api.php?action=draft_save',{method:'POST',keepalive:true,headers:{'Content-Type':'application/json','X-CSRF':S.csrf},body:JSON.stringify({draft:{}})}).catch(()=>{});
    return;
  }
  sendDraft();
}
function sendDraft(){
  const has=st.cart.length>0,action=has?'draft_save':'draft_clear',body=has?{draft:draftState()}:{};
  const sig=action+JSON.stringify(body);if(sig===draftLast)return;draftLast=sig;
  fetch('api.php?action='+action,{method:'POST',keepalive:true,headers:{'Content-Type':'application/json','X-CSRF':S.csrf},body:JSON.stringify(body)})
    .then(r=>{if(!r.ok)draftLast='';else if(!has&&!st.cart.length){st.orderId=0;st.orderNo='';localStorage.setItem('pos_state',JSON.stringify(st));renderOrderNo()}}).catch(()=>{draftLast=''});
}
/* OPEN order: the order number is created as soon as the first item is punched. The same record is updated on every change
   (items, discount, type, remarks) and then becomes Held or Paid with the SAME order number. Calls are queued one at a time. */
let openChain=Promise.resolve(),openSig='';
function openSave(){
  openChain=openChain.then(async()=>{
    if(!st.cart.length&&!(st.picked&&st.type))return;
    const base=payload(),sig=JSON.stringify(Object.assign({},base,{order_age:0}));
    if(sig===openSig&&st.orderId)return;
    try{
      const r=await fetch('api.php?action=open_save',{method:'POST',keepalive:true,headers:{'Content-Type':'application/json','X-CSRF':S.csrf},body:JSON.stringify(Object.assign({},base,{order_id:st.orderId||0}))}).then(x=>x.json());
      if(r&&r.ok){openSig=sig;if(+st.orderId!==+r.id||st.orderNo!==r.order_no){st.orderId=+r.id;st.orderNo=r.order_no;localStorage.setItem('pos_state',JSON.stringify(st));renderOrderNo();draftLast=''}}
    }catch(e){}
  });
  return openChain;
}
async function openSync(){clearTimeout(draftT);draftT=null;if(st.cart.length||(st.picked&&st.type))await openSave();else await openChain}
function renderOrderNo(){
  /* Always visible with a fixed size, so the panel never jumps or stretches when an order opens or closes */
  const el=document.getElementById('bcOrderNo');if(!el)return;
  const on=!!(st.orderNo&&(st.cart.length||st.picked));
  el.classList.toggle('idle',!on);
  const tl=st.picked&&st.type?(TYPES[st.type]||'')+(st.type==='dine_in'&&typeof tblName==='function'&&tblName()?' · '+tblName():''):'';
  const typeChip=tl?'<span class="bn-type" data-t="'+esc(st.type)+'" title="Order type">'+esc(tl)+'</span>':'';
  el.innerHTML='<span class="bn-l">Order No.</span><b class="bn-v">'+(on?esc(st.orderNo):'—')+'</b>'+typeChip+(on?'<span class="st st-open"><i class="st-dot" aria-hidden="true"></i>Open</span>':'<span class="st st-idle">No order</span>')+(on&&!st.cart.length?'<button type="button" class="bn-void" id="bnVoid" title="Void this empty transaction">Void empty</button>':'');
  if(typeof syncPrintAvail==='function')syncPrintAvail();
}
document.addEventListener('click',e=>{const b=e.target.closest('#bnVoid');if(!b)return;const v=$('#abVoidRc');if(v)v.click()});
addEventListener('pagehide',()=>{if(draftT){clearTimeout(draftT);draftFlush()}});
document.addEventListener('visibilitychange',()=>{if(document.visibilityState==='hidden'&&draftT){clearTimeout(draftT);draftFlush()}});

async function api(action,body){
  if((action==='checkout'||action==='hold')&&body){await openSync();body=Object.assign({},body,{order_id:st.orderId||0})}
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

/* Main / sub categories: a main category has no parent_id; a sub category points at its main category.
   Top chips = main categories (Beverages, Desserts, Pastry...), used as a filter. The UPPER box holds that category's
   items; an item that has types (Coffee, Milk Tea, Donuts...) is a group tile: tap it and the LOWER box fills with its
   types (Cappuccino, Americano Black, Mocha...). Plain items in the upper box are added straight to the order. */
const isMain=c=>!(+c.parent_id);
const subsOf=id=>cats.filter(c=>+c.parent_id===+id);
const catIds=id=>[+id].concat(subsOf(id).map(c=>+c.id));   /* a main category and all its sub categories */
const catPath=id=>{const c=cats.find(x=>+x.id===+id);if(!c)return '';const p=+c.parent_id?cats.find(x=>+x.id===+c.parent_id):null;return p?p.name+' › '+c.name:c.name};
function renderChips(){
  const used=new Set(products.map(p=>+p.category_id));
  const vis=cats.filter(c=>isMain(c)&&catIds(c.id).some(i=>used.has(i)));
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
/* "All Items": every item in one list (all categories), instead of the category tiles */
let listMode=(()=>{try{return localStorage.getItem('pos_list_mode')==='1'}catch(e){return false}})();
function syncListBtn(){
  const b=$('#listBtn'),c=document.querySelector('.catalog');
  if(b){b.setAttribute('aria-pressed',listMode?'true':'false');b.classList.toggle('on',listMode);$('#listBtnT').textContent=listMode?'Grid View':'All Items';b.title=listMode?'Back to category tiles':'View all items as a list'}
  if(c)c.classList.toggle('items-list',listMode);
}
function renderList(){
  const g=$('#grid'),cn={};cats.forEach(c=>cn[c.id]=catPath(c.id));
  const rows=products.filter(p=>!q||(p.name+' '+(p.sku||'')+' '+(p.barcode||'')).toLowerCase().includes(q))
    .sort((a,b)=>(cn[a.category_id]||'').localeCompare(cn[b.category_id]||'')||(a.name||'').localeCompare(b.name||''));
  g.classList.add('list-mode');
  if(!rows.length){g.innerHTML='<p class="empty">No items found.</p>';return}
  g.innerHTML=`<div class="il-count"><b>${rows.length}</b> item${rows.length===1?'':'s'}${q?' found':' in all categories'}</div>`
    +'<div class="il-head" aria-hidden="true"><span></span><span>Item</span><span class="il-cat">Category</span><span class="il-stk">Stock</span><span class="il-pr">Price</span><span></span></div>'
    +rows.map(p=>{
      const t=p.track_stock==1,out=t&&p.stock<=0,low=t&&p.stock>0&&p.stock<=S.low;
      const stock=!t?'<span class="il-na">&mdash;</span>':out?'<em class="tag bad">Sold out</em>':low?`<em class="tag">${p.stock} left</em>`:`<span>${p.stock}</span>`;
      return `<button type="button" class="il-row${out?' out':''}" data-id="${p.id}" ${out?'disabled':''}>`
        +`<span class="il-ic">${p.image?`<img src="media.php?f=${encodeURIComponent(p.image)}" alt="" loading="lazy">`:itemIcon(p)}</span>`
        +`<span class="il-nm"><b>${esc(p.name)}</b><small>${esc(p.sku||'')}</small></span>`
        +`<span class="il-cat">${esc(cn[p.category_id]||'')}</span><span class="il-stk">${stock}</span><span class="il-pr">${fmt(p.price)}</span>`
        +'<span class="il-add" aria-hidden="true"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></span></button>';
    }).join('');
}
/* Sub categories sit inside the grid, right under the Main Dish tiles. A sub category can be linked to one main item
   (for_product_id): it then shows only while that item is selected (Caffe Latte > coffee flavors, Milk Tea > milk tea flavors).
   A sub category that is not linked is always shown. Tapping a main item that has options selects it; any other item is added. */
let selMain=0;
function tileHTML(p,cls,o){
  o=o||{};
  const t=p.track_stock==1,out=t&&p.stock<=0,low=t&&p.stock>0&&p.stock<=S.low;
  const opt='';
  const badge=o.badge?`<em class="tag orig-t">${esc(o.badge)}</em>`:'';
  return `<button class="${cls}${out?' out':''}${o.has?' has-sub':''}${o.sel?' sel':''}" data-id="${p.id}"${o.has?' data-sel="1" aria-pressed="'+(!!o.sel)+'"':''} ${out?'disabled':''}>${opt}<span class="pi">${p.image?`<img src="media.php?f=${encodeURIComponent(p.image)}" alt="" loading="lazy">`:itemIcon(p)}</span><b>${esc(p.name)}</b>${o.has?'<span class="pp pp-g">Types &#9662;</span>':`<span class="pp">${fmt(p.price)}</span>`}${out?'<em class="tag bad">Sold out</em>':low?`<em class="tag">${p.stock} left</em>`:badge}</button>`;
}
function renderGrid(){
  if(listMode&&!histMode){renderList();return}
  const g=$('#grid');g.classList.remove('list-mode','two-box');
  const match=p=>!q||(p.name+' '+(p.sku||'')+' '+(p.barcode||'')).toLowerCase().includes(q);
  /* only sub categories that actually hold items count */
  const subs=cat?subsOf(cat).filter(sc=>products.some(p=>+p.category_id===+sc.id)):[];
  /* searching, or a category without sub categories: one flat list (a search also covers the sub categories) */
  if(q||!subs.length){
    const ids=cat?catIds(cat):null;
    const list=products.filter(p=>(!ids||ids.includes(+p.category_id))&&match(p));
    const cn0=(cats.find(c=>+c.id===+cat)||{}).name||'Items';
    g.classList.add('two-box');
    g.innerHTML=list.length?`<div class="box main-box"><h3 class="sec-h"><span>${esc(q?'Search results':cn0)}</span><i class="sec-line"></i></h3><div class="box-grid">${list.map(p=>tileHTML(p,'pc')).join('')}</div></div>${q?'':`<div class="box sub-box"><section class="sub-sec"><div class="sub-h"><span class="sub-t">${esc(cn0)} types</span><span class="sub-n">0</span><i class="sub-line"></i></div><p class="sub-empty">No sub category yet. Add one in Products &rsaquo; Categories.</p></section></div>`}`:'<p class="empty" style="grid-column:1/-1">No items match your search.</p>';
    g.dataset.pk=cat+'|'+q;paginate(g);
    return;
  }
  const main=products.filter(p=>+p.category_id===+cat);
  const linked=new Set(subs.filter(sc=>+sc.for_product_id).map(sc=>+sc.for_product_id));
  const hasSub=p=>linked.has(+p.id);
  if(!main.some(p=>+p.id===+selMain&&hasSub(p))){const f=main.find(hasSub);selMain=f?+f.id:0}   /* first item with options is selected by default */
  const cur=cats.find(c=>+c.id===+cat)||{};
  const shown=subs.filter(sc=>!+sc.for_product_id||+sc.for_product_id===+selMain);
  const subH=shown.map(sc=>{
    const items=products.filter(p=>+p.category_id===+sc.id);
    const fp=+sc.for_product_id?main.find(p=>+p.id===+sc.for_product_id):null;
    return `<section class="sub-sec" aria-label="${esc(sc.name)}"><div class="sub-h"><span class="sub-t">${esc(fp?fp.name:sc.name)}</span><span class="sub-n">${items.length}</span><i class="sub-line"></i></div>`
      +`<div class="sub-grid">${items.map(p=>tileHTML(p,'pc sc')).join('')}</div></section>`;
  }).join('');
  g.classList.add('two-box');
  let h=main.length?`<div class="box main-box"><h3 class="sec-h"><span>${esc(cur.main_label||cur.name||'Items')}</span><i class="sec-line"></i>${linked.size?'<small>Tap a group to see its types below</small>':''}</h3><div class="box-grid">`
    +main.map(p=>tileHTML(p,'pc',{has:hasSub(p),sel:hasSub(p)&&+p.id===+selMain})).join('')+'</div></div>':'';
  if(subH)h+=`<div class="box sub-box">${subH}</div>`;
  g.innerHTML=h;
  g.dataset.pk=cat+'|'+selMain;paginate(g);
}
/* No scroll bars on the register tiles: when a box holds more tiles than fit, it shows one page and adds Previous / Next tiles */
let pgState={};
function paginate(g){
  g.querySelectorAll('.box').forEach((box,bi)=>{
    const grids=box.querySelectorAll('.box-grid,.sub-grid');
    if(grids.length!==1){if(grids.length>1)box.classList.add('multi');return}   /* several sections in one box: fall back to scrolling */
    const ge=grids[0],tiles=[...ge.children];
    if(!tiles.length||!box.clientHeight)return;
    const cs=getComputedStyle(ge),cols=Math.max(1,cs.gridTemplateColumns.split(' ').length),gap=parseFloat(cs.rowGap)||10;
    const avail=Math.max(60,box.clientHeight-ge.offsetTop-12),rows=Math.max(1,Math.floor((avail+gap)/(118+gap))),cap=rows*cols;
    /* fixed rows that share the whole box height, so the tiles grow to cover the space (max 4 per row) */
    ge.style.height=avail+'px';ge.style.gridTemplateRows=`repeat(${rows},minmax(0,1fr))`;
    if(tiles.length<=cap)return;
    const per=Math.max(1,cap-2),pages=Math.ceil(tiles.length/per),key=(g.dataset.pk||'')+'|'+bi;
    const pg=Math.min(Math.max(0,pgState[key]||0),pages-1);pgState[key]=pg;
    tiles.forEach((t,i)=>{if(i<pg*per||i>=(pg+1)*per)t.style.display='none'});
    const nav=(d,label,off)=>`<button type="button" class="pc pg-nav" data-nav="${d}" data-k="${esc(key)}"${off?' disabled':''}><b>${label}</b><small>Page ${pg+1} of ${pages}</small></button>`;
    ge.insertAdjacentHTML('beforeend',nav('prev','&#8249; Previous',pg===0)+nav('next','Next &#8250;',pg>=pages-1));
  });
}
$('#grid').addEventListener('click',e=>{const n=e.target.closest('[data-nav]');if(!n||n.disabled)return;const k=n.dataset.k;pgState[k]=Math.max(0,(pgState[k]||0)+(n.dataset.nav==='next'?1:-1));renderGrid()});
let pgRz;window.addEventListener('resize',()=>{clearTimeout(pgRz);pgRz=setTimeout(()=>{if(!histMode&&!listMode&&document.querySelector('#grid .box'))renderGrid()},150)});
function renderTop(){
  $('#types').innerHTML=allowed.map(t=>`<button data-t="${t}" class="${st.type===t?'on':''}">${TYPES[t]}</button>`).join('');
  const tb=$('#table');tb.hidden=!(st.type==='dine_in'&&tables.length);
  tb.innerHTML='<option value="">No table</option>'+tables.map(t=>`<option value="${t.id}"${st.table==t.id?' selected':''}>Table ${esc(t.name)}</option>`).join('');
  orderTypeUI();renderStart();
}
/* header "Order Type" dropdown: pick Dine In / Take Out / Delivery / Foodpanda / GrabFood (+ table for dine-in) */
function orderTypeUI(){
  const o=$('#otOpts');if(!o)return;
  o.innerHTML=allowed.map(t=>`<button type="button" data-t="${t}" class="${st.type===t?'on':''}" role="menuitemradio" aria-checked="${st.type===t}"><span>${TYPES[t]}</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></button>`).join('');
  const showT=st.type==='dine_in'&&tables.length,sel=$('#otTable');
  $('#otTblWrap').hidden=!showT;
  sel.innerHTML='<option value="">No table</option>'+tables.map(t=>`<option value="${t.id}"${st.table==t.id?' selected':''}>Table ${esc(t.name)}</option>`).join('');
  $('#otLabel').textContent=(TYPES[st.type]||'')+(showT&&tblName()?' · '+tblName():'');
}
function otClose(){const m=$('#otMenu');if(m){m.hidden=true;$('#otBtn').setAttribute('aria-expanded','false')}}
document.addEventListener('click',()=>otClose());
if($('#otBtn')){
  $('#otBtn').addEventListener('click',e=>{e.stopPropagation();if(histMode){otClose();toast('Order type is not available in Transaction History','err');return}const m=$('#otMenu');m.hidden=!m.hidden;$('#otBtn').setAttribute('aria-expanded',String(!m.hidden))});
  $('#otMenu').addEventListener('click',e=>e.stopPropagation());
  $('#otOpts').addEventListener('click',e=>{const b=e.target.closest('[data-t]');if(!b)return;st.type=b.dataset.t;st.picked=true;save();renderTop();renderCart();openSave();if(!(st.type==='dine_in'&&tables.length))otClose()});
  $('#otTable').addEventListener('change',e=>{st.table=e.target.value;save();renderTop();openSave();otClose()});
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
/* group label for an order line: the group tile its type belongs to (Coffee > Caffe Latte), else its category */
function grpOf(l){
  const p=products.find(x=>+x.id===+l.id),c=p?cats.find(x=>+x.id===+p.category_id):null;if(!c)return '';
  let n=c.name;if(+c.parent_id){const fp=+c.for_product_id?products.find(x=>+x.id===+c.for_product_id):null;if(fp)n=fp.name}
  return n.toLowerCase()===String(l.name||'').toLowerCase()?'':n;
}
function grpHtml(l){const g=grpOf(l);return g?`<span class="lgrp">${esc(g)}</span>`:''}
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
var selId=null,ipFor=null,ipDT='amt';
function modLock(b){const m=$('#modBtn');if(m)m.disabled=!!b}
function renderCart(){
  const c=calc();
  const nf=n=>Number(n).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
  $('#lines').innerHTML=st.cart.length?'<div class="lhead"><span>QTY</span><span>DESCRIPTION</span><span>U.PRICE</span><span>AMOUNT</span></div>'+st.cart.map((l,i)=>{const g=round(l.price*l.qty),d=itemDisc(l),on=selId!=null&&l.id==selId;return `<div class="line${on?' sel':''}" data-i="${i}" tabindex="0" role="option" aria-selected="${on}"><b class="lq">${l.qty}</b><button type="button" class="lname" data-a="sel" data-i="${i}" aria-label="Select ${esc(l.name)} to edit"><b class="ln">${esc(l.name)}</b>${grpHtml(l)}${modsHtml(l)}</button><span class="lu">${nf(l.price)}</span><b class="la">${nf(round(g-d))}</b><div class="qty"><button data-a="dec" data-i="${i}" aria-label="Less">−</button><button data-a="inc" data-i="${i}" aria-label="More">+</button></div><button class="rm" data-a="rm" data-i="${i}" aria-label="Remove ${esc(l.name)}">✕</button>${d>0?`<small class="idm">Item discount -${fmt(d)}</small>`:''}</div>`}).join(''):'<div class="empty">No items yet.<br><small>Tap a product to start the order.</small></div>';
  $('#lines').setAttribute('role','listbox');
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
  // Date Ordered = when the first item went into this order
  if(!st.cart.length)delete st.startedAt;else if(!st.startedAt)st.startedAt=Date.now();
  renderItemPanel();renderStart();
  save();if(window.mpSync)window.mpSync();updPayBtn();
}

function add(id){
  const p=products.find(x=>x.id==id);if(!p)return;
  const l=st.cart.find(x=>x.id==id),have=l?l.qty:0;
  if(p.track_stock==1&&have+1>p.stock){toast(`Only ${p.stock} of ${p.name} in stock`,'err');return}
  if(l)l.qty++;else st.cart.push({id:p.id,name:p.name,price:+p.price,qty:1});
  st.picked=true;
  renderCart();
}
function reset(){selId=null;st.picked=false;qsStep='type';st.orderId=0;st.orderNo='';openSig='';st.cart=[];st.discV=0;st.note='';st.table='';if(st.discK!=='reg')st.discT='amt';st.discK='reg';st.discId='';st.discName='';st.discAddress='';st.discPeople=[{name:'',id:'',address:''}];setMethod('cash',false);renderCart();renderTop()}

// events
$('#chips').addEventListener('click',e=>{if(histMode)return;const b=e.target.closest('[data-c]');if(!b)return;cat=+b.dataset.c;renderChips();renderGrid()});
$('#grid').addEventListener('click',e=>{const b=e.target.closest('[data-id]');if(!b)return;if(b.dataset.sel){selMain=+b.dataset.id;renderGrid();return}add(b.dataset.id)});
if($('#listBtn'))$('#listBtn').addEventListener('click',()=>{
  if(histMode)return;
  listMode=!listMode;try{localStorage.setItem('pos_list_mode',listMode?'1':'0')}catch(e){}
  syncListBtn();renderGrid();const g=$('#grid');if(g)g.scrollTop=0;
});
syncListBtn();
$('#types').addEventListener('click',e=>{const b=e.target.closest('[data-t]');if(!b)return;st.type=b.dataset.t;st.picked=true;renderTop();renderCart();save();openSave()});
$('#table').addEventListener('change',e=>{st.table=e.target.value;save()});
// + / − / delete: same controls in the cart and in the Bill computation panel
function lineClick(e){
  const b=e.target.closest('[data-a]');
  if(!b){const ln=e.target.closest('#lines .line[data-i]');if(ln)selectLine(+ln.dataset.i);return}
  const l=st.cart[+b.dataset.i];if(!l)return;
  if(b.dataset.a==='sel'){selectLine(+b.dataset.i);return}
  if(b.dataset.a==='inc'){add(l.id);return}
  if(b.dataset.a==='rmd'){delete l.disc;renderCart();return}
  if(b.dataset.a==='dec'){l.qty--;if(l.qty<=0)st.cart.splice(+b.dataset.i,1)}else st.cart.splice(+b.dataset.i,1);
  renderCart();
}
$('#lines').addEventListener('click',lineClick);
$('#lines').addEventListener('keydown',e=>{if((e.key==='Enter'||e.key===' ')&&e.target.classList&&e.target.classList.contains('line')){e.preventDefault();selectLine(+e.target.dataset.i)}});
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
  if(p){const t=$('#'+p.dataset.proxy);if(t&&!t.disabled)t.click();else toast((typeof histMode!=='undefined'&&histMode&&p.id==='abPrint')?'Select a transaction first':(p.dataset.need||'Not available right now'),'err')}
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
/* item options (qty, discount, modifiers) live in the docked panel under the cart: see "Item panel" below */
$('#discT').addEventListener('change',e=>{st.discT=e.target.value;renderCart()});
$('#discV').addEventListener('input',e=>{st.discV=e.target.value;renderCart()});
$('#note').addEventListener('input',e=>{st.note=e.target.value;save()});
$('#clear').addEventListener('click',async()=>{
  if(!st.cart.length)return;
  const c=calc();
  if(await asasConfirm({title:'Clear order',text:'Clear this order?',rows:[['Items',c.count],['Total',fmt(c.total)]],note:'All items in the register are removed.',yes:'Clear order',danger:true}))reset();
});
$('#cartbar').addEventListener('click',()=>$('#cart').classList.add('open'));
$('#closeCart').addEventListener('click',()=>$('#cart').classList.remove('open'));

const qi=$('#q');
const qPh=qi.placeholder;let histQT=null;
qi.addEventListener('input',()=>{
  if(histMode){histQ=qi.value.trim().slice(0,60);clearTimeout(histQT);histQT=setTimeout(()=>{if(histMode)loadHistory().catch(err=>toast(err.message,'err'))},300);return}
  q=qi.value.trim().toLowerCase();renderGrid()});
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
  const items=st.cart.map(l=>`<div class="tk-k"><b>${l.qty} ×</b> ${esc(l.name)}${grpOf(l)?`<div class="tk-sm">${esc(grpOf(l))}</div>`:''}${modsOf(l).length?`<div class="tk-sm"><b>» ${modsOf(l).map(esc).join(', ')}</b></div>`:''}</div>`).join('');
  printArea(`<div class="tk"><div class="tk-c"><h1>KITCHEN ORDER</h1></div><hr>
    <div class="tk-row"><span>${TYPES[st.type]||''}${tblName()?' · '+esc(tblName()):''}</span><span>${nowStr()}</span></div><hr>${items}
    ${(st.note||'').trim()?`<hr><div class="tk-sm">Remarks: ${esc(st.note)}</div>`:''}</div>`);
  toast('Order sent to kitchen');
});
$('#methods').addEventListener('click',e=>{const b=e.target.closest('[data-m]');if(!b)return;if(window.mpKeypadPay&&window.mpKeypadPay(b.dataset.m))return;setMethod(b.dataset.m,true)});
$('#cashIn').addEventListener('input',updChange);
$('#quick').addEventListener('click',e=>{const b=e.target.closest('[data-v]');if(b){$('#cashIn').value=b.dataset.v;updChange()}});
$('#cashIn').addEventListener('keydown',e=>{if(e.key==='Enter'&&!$('#confirmPay').disabled)$('#confirmPay').click()});
const orderAge=()=>st.startedAt?Math.max(0,Math.round((Date.now()-st.startedAt)/1000)):0;
const payload=x=>Object.assign({order_age:orderAge(),items:st.cart.map(l=>({id:l.id,qty:l.qty,idt:l.disc?l.disc.t:'',idv:l.disc?+l.disc.v:0,mods:modsOf(l)})),order_type:st.type,table_id:st.type==='dine_in'?(st.table||null):null,disc_type:st.discT,disc_val:+st.discV||0,disc_code:st.discK==='reg'?'':st.discK,disc_id:(st.discId||'').trim(),disc_name:(st.discName||'').trim(),disc_address:(st.discAddress||'').trim(),disc_details:st.discPeople||[],note:st.note},x||{});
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

/* Quick Service start screen: before any items show, the cashier picks Dine In / Take Out / Delivery / Foodpanda / GrabFood */
var qsStep='type';
function inHistNow(){try{return !!histMode}catch(e){return false}}   // Transaction History open (histMode is declared further down)
function qsNeed(){return QS&&!st.picked&&!st.cart.length&&!st.orderId&&!inHistNow()&&!document.querySelector('.catalog.mp-mode')}
function renderStart(){
  const c=document.querySelector('.catalog'),el=$('#qsStart');if(!c||!el)return;
  const on=qsNeed();c.classList.toggle('qs-pick',on);el.hidden=!on;
  /* while the order-type screen is showing, every other register control is disabled; picking a type enables them again */
  ['#actRail','#bill','#cart'].forEach(id=>{const e=$(id);if(!e)return;/* inert goes on the children, not the panel: an inert element is skipped by hit-testing, so the panel itself carries the not-allowed cursor */Array.from(e.children).forEach(k=>{if(on)k.setAttribute('inert','');else k.removeAttribute('inert')});if(on)e.setAttribute('aria-disabled','true');else e.removeAttribute('aria-disabled')});
  ['#newOrderBtn','#listBtn','#q','#qClear'].forEach(id=>{const e=$(id);if(e)e.disabled=on});
  document.body.classList.toggle('qs-lock',on);
  if(typeof syncPrintAvail==='function')syncPrintAvail();
  const body=$('#qsBody');if(!body)return;
  if(!on){qsStep='type';body.classList.remove('qs-tables');return}
  const hasT=(typeof tables!=='undefined')&&tables&&tables.length;
  if(qsStep==='table'&&!hasT)qsStep='type';
  const tbl=qsStep==='table';
  $('#qsTitle').textContent=tbl?'Select a table':'New order';
  $('#qsSub').innerHTML=tbl?'Dine In: pick the table, or skip it':'Choose how the customer is taking the order <span class="qs-hint">&middot; press 1&ndash;5</span>';
  body.classList.toggle('qs-tables',tbl);
  const tw=$('#qsTblWrap');
  if(tbl){
    if(!tw){const d=document.createElement('div');d.id='qsTblWrap';d.className='qs-tblwrap';body.appendChild(d)}
    $('#qsTblWrap').innerHTML='<div class="qs-tbls">'+tables.map(t=>`<button type="button" class="qs-tb${st.table==t.id?' on':''}" data-qt="${t.id}">Table ${esc(t.name)}</button>`).join('')+'</div><div class="qs-tact"><button type="button" class="btn" data-qt="">No table</button><button type="button" class="btn" data-qback="1">Back</button></div>';
  }else if(tw)tw.remove();
}
function qsDone(){st.picked=true;qsStep='type';renderTop();renderCart();save();openSave()}
function qsPick(t){
  if(!allowed.includes(t))return;
  st.type=t;
  /* Quick Service: Dine In goes straight to the item categories - no table-picking step (the table step is kept only for non-quick-service setups) */
  if(!QS&&t==='dine_in'&&tables&&tables.length){qsStep='table';save();renderTop();return}
  st.table='';qsDone();
}
document.addEventListener('keydown',e=>{
  if(!qsNeed()||qsStep!=='type'||e.ctrlKey||e.metaKey||e.altKey||document.querySelector('.modal.open'))return;
  const a=document.activeElement;if(a&&/^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName))return;
  const t=['dine_in','takeaway','delivery','grabfood','foodpanda'][(+e.key||0)-1];if(t){e.preventDefault();qsPick(t)}
});
if($('#qsStart'))$('#qsStart').addEventListener('click',e=>{
  const b=e.target.closest('[data-qs]');if(b){qsPick(b.dataset.qs);return}
  const t=e.target.closest('[data-qt]');if(t){st.table=t.dataset.qt;qsDone();return}
  if(e.target.closest('[data-qback]')){qsStep='type';renderStart()}
});

/* Item panel: tap a cart row to highlight it, then change qty, discount and modifiers right under the cart (no popup) */
const inHist=()=>!!document.querySelector('.catalog.hist-mode');
const MOD_DRINK=[
  {g:'ice',x:1,l:['No ice','Less ice','Extra ice']},
  {g:'sugar',x:1,l:['No sugar','Less sugar','Extra sugar']},
  {g:'temp',x:1,l:['Hot','Iced','Extra hot']},
  {g:'add',l:['Extra shot','Extra cream','Less milk','No straw','Pack separately']}
];
const MOD_FOOD=[
  {g:'spice',x:1,l:['Not spicy','Spicy','Extra spicy']},
  {g:'salt',x:1,l:['Less salty','No salt']},
  {g:'add',l:['No onions','Sauce on side','Extra sauce','Well done','Pack separately']}
];
const MOD_GEN=[{g:'add',l:['Pack separately','Gift wrap','Plastic bag','Check expiry date']}];
function modGroups(l){
  const p=products.find(x=>x.id==l.id),c=p?cats.find(x=>x.id==p.category_id):null,n=((c&&c.name)||'').toLowerCase();
  if(/drink|beverage|coffee|tea\b|juice|shake|smoothie|cold|hot\b|milk/.test(n))return MOD_DRINK;
  if(/meal|food|snack|dessert|appet|burger|pizza|rice|pasta|chicken|fries|cake|bake|side|sandwich|noodle|soup/.test(n))return MOD_FOOD;
  return MOD_GEN;
}
const MOD_KEY='pos_mod_recent';
function modRecent(){try{const a=JSON.parse(localStorage.getItem(MOD_KEY)||'[]');return Array.isArray(a)?a.map(String).filter(Boolean).slice(0,12):[]}catch(e){return[]}}
function modRemember(t){try{const a=modRecent().filter(x=>x.toLowerCase()!==t.toLowerCase());a.unshift(t);localStorage.setItem(MOD_KEY,JSON.stringify(a.slice(0,12)))}catch(e){}}
function selLine(){return selId==null?null:(st.cart.find(l=>l.id==selId)||null)}
function selectLine(i){
  if(inHist())return;
  const l=st.cart[i];if(!l)return;
  selId=l.id;renderCart();
  const r=$('#lines .line.sel');if(r&&r.scrollIntoView)r.scrollIntoView({block:'nearest'});
}
function ipClose(){selId=null;renderCart()}
function ipSugRender(l){
  const cur=modsOf(l),has=t=>cur.some(x=>x.toLowerCase()===t.toLowerCase()),typed=$('#ipCustom').value.replace(/\s+/g,' ').trim().toLowerCase();
  const own=new Set();modGroups(l).forEach(g=>g.l.forEach(t=>own.add(t.toLowerCase())));
  let list,label='';
  if(typed){
    const pool=[];modRecent().forEach(t=>pool.push(t));[MOD_DRINK,MOD_FOOD,MOD_GEN].forEach(gs=>gs.forEach(g=>g.l.forEach(t=>pool.push(t))));
    const seen=new Set();list=pool.filter(t=>{const k=t.toLowerCase();if(seen.has(k)||has(t)||!k.includes(typed)||k===typed)return false;seen.add(k);return true}).slice(0,6);label='Suggestions';
  }else{list=modRecent().filter(t=>!has(t)&&!own.has(t.toLowerCase())).slice(0,6);label='Recent';}
  $('#ipSug').innerHTML=list.length?`<span class="ip-sl">${label}</span>`+list.map(t=>`<button type="button" class="chip sug" data-sug="${esc(t)}">${esc(t)}</button>`).join(''):'';
}
function ipSetMods(l,m){if(m.length)l.mods=m;else delete l.mods;renderCart()}
function ipToggleMod(t,g){
  const l=selLine();if(!l)return;let cur=[...modsOf(l)];
  if(cur.includes(t)){cur=cur.filter(x=>x!==t)}
  else{
    if(g){const grp=modGroups(l).find(x=>x.g===g);if(grp)cur=cur.filter(x=>!grp.l.includes(x))}
    if(cur.length>=10){toast('Up to 10 modifiers per item','err');return}
    cur.push(t);
  }
  ipSetMods(l,cur);
}
function ipAddCustom(txt){
  const l=selLine();if(!l)return;
  const t=(txt!==undefined?txt:$('#ipCustom').value).replace(/\s+/g,' ').trim().slice(0,40);if(!t)return;
  const cur=[...modsOf(l)];
  if(!cur.some(x=>x.toLowerCase()===t.toLowerCase())){if(cur.length>=10){toast('Up to 10 modifiers per item','err');return}cur.push(t)}
  modRemember(t);$('#ipCustom').value='';ipSetMods(l,cur);$('#ipCustom').focus();
}
function renderItemPanel(){
  const p=$('#itemPanel');if(!p)return;
  const l=selLine();
  if(inHist()||!l){selId=null;ipFor=null;p.hidden=true;return}
  const first=ipFor!==l.id;ipFor=l.id;p.hidden=false;
  if(first){ipDT=l.disc?l.disc.t:'amt';$('#ipCustom').value=''}else if(l.disc)ipDT=l.disc.t;
  const g=round(l.price*l.qty),d=itemDisc(l),cur=modsOf(l);
  $('#ipName').textContent=l.name;$('#ipSub').textContent=fmt(l.price)+' each';
  if(document.activeElement!==$('#ipQty'))$('#ipQty').value=l.qty;
  $('#ipTot').innerHTML=d>0?`${fmt(g)} &rarr; <b>${fmt(round(g-d))}</b>`:`<b>${fmt(g)}</b>`;
  document.querySelectorAll('#ipDT [data-t]').forEach(b=>{const on=b.dataset.t===ipDT;b.classList.toggle('on',on);b.setAttribute('aria-pressed',on)});
  if(document.activeElement!==$('#ipDV'))$('#ipDV').value=l.disc?l.disc.v:'';
  $('#ipDX').hidden=!l.disc;
  $('#ipDV').placeholder=ipDT==='pct'?'0 %':'0.00';
  $('#ipSel').innerHTML=cur.length?cur.map((t,i)=>`<span class="md-tag">${esc(t)}<button type="button" data-mdx="${i}" aria-label="Remove ${esc(t)}">✕</button></span>`).join(''):'<span class="md-none">None yet. Tap a suggestion or type your own.</span>';
  $('#ipChips').innerHTML=modGroups(l).map(gr=>`<div class="md-g">${gr.l.map(t=>`<button type="button" class="chip${cur.includes(t)?' on':''}" data-md="${esc(t)}" data-mg="${gr.x?gr.g:''}">${esc(t)}</button>`).join('')}</div>`).join('');
  ipSugRender(l);
}
$('#ipChips').addEventListener('click',e=>{const b=e.target.closest('[data-md]');if(b)ipToggleMod(b.dataset.md,b.dataset.mg)});
$('#ipSug').addEventListener('click',e=>{const b=e.target.closest('[data-sug]');if(b)ipAddCustom(b.dataset.sug)});
$('#ipSel').addEventListener('click',e=>{const b=e.target.closest('[data-mdx]');const l=selLine();if(!b||!l)return;const cur=[...modsOf(l)];cur.splice(+b.dataset.mdx,1);ipSetMods(l,cur)});
$('#ipAdd').addEventListener('click',()=>ipAddCustom());
$('#ipCustom').addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();ipAddCustom()}});
$('#ipCustom').addEventListener('input',()=>{const l=selLine();if(l)ipSugRender(l)});
$('#ipClose').addEventListener('click',ipClose);
// quantity
function ipSetQty(q){
  const l=selLine();if(!l)return false;
  q=Math.floor(q);if(!(q>=1)){toast('Quantity must be at least 1','err');return false}
  const pr=products.find(x=>x.id==l.id);if(pr&&pr.track_stock==1&&q>pr.stock){toast(`Only ${pr.stock} of ${pr.name} in stock`,'err');return false}
  l.qty=q;renderCart();return true;
}
$('#ipInc').addEventListener('click',()=>{const l=selLine();if(l)ipSetQty(l.qty+1)});
$('#ipDec').addEventListener('click',()=>{const l=selLine();if(l&&l.qty>1)ipSetQty(l.qty-1)});
$('#ipQty').addEventListener('change',e=>{const l=selLine();if(!l)return;if(!ipSetQty(+e.target.value))e.target.value=l.qty});
$('#ipQty').addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();e.target.blur()}});
$('#ipQty').addEventListener('focus',e=>e.target.select());
// item discount (peso or percent, applied as you type)
function ipApplyDisc(){
  const l=selLine();if(!l)return;
  let v=+$('#ipDV').value;
  if(v>0){if(ipDT==='pct')v=Math.min(v,100);l.disc={t:ipDT,v}}else delete l.disc;
  renderCart();
}
$('#ipDT').addEventListener('click',e=>{const b=e.target.closest('[data-t]');if(!b)return;ipDT=b.dataset.t;ipApplyDisc();const l=selLine();if(l){renderItemPanel();$('#ipDV').focus()}});
$('#ipDV').addEventListener('input',ipApplyDisc);
$('#ipDV').addEventListener('change',()=>{const l=selLine();if(l&&l.disc)$('#ipDV').value=l.disc.v});
$('#ipDV').addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();e.target.blur()}});
$('#ipDX').addEventListener('click',()=>{const l=selLine();if(!l)return;delete l.disc;$('#ipDV').value='';renderCart()});
// Modifier and ITEM DISC. buttons now jump into the panel (last item is picked when nothing is selected)
function openItemPanel(focusId){
  if(inHist())return;
  if(!st.cart.length){toast('Add an item to the order first','err');return}
  if(!selLine())selectLine(st.cart.length-1);
  const el=$(focusId);if(el)setTimeout(()=>{el.focus();const p=$('#itemPanel');if(p&&p.scrollIntoView)p.scrollIntoView({block:'nearest'})},40);
}
$('#modBtn').addEventListener('click',()=>openItemPanel('#ipCustom'));
$('#itemDiscBtn').addEventListener('click',()=>openItemPanel('#ipDV'));
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&selId!=null&&!document.querySelector('.modal.open')){selId=null;renderCart()}});

// hold / resume
async function heldCount(){try{const r=await api('held'),n=r.held.length,b=$('#heldCount');b.textContent=n;b.hidden=!n;const hb=$('#heldBtn');if(hb){hb.disabled=!n;hb.title=n?'':'No held orders'}return r.held}catch(e){return[]}}
$('#hold').addEventListener('click',async()=>{
  if(st.discK!=='reg'&&(!st.discPeople?.length||st.discPeople.some(p=>!p.name.trim()||!p.id.trim()))){toast('Complete the name and ID number for every Senior / PWD person.','err');return}
  try{await api('hold',payload());toast('Order put on hold');reset();$('#cart').classList.remove('open');heldCount()}catch(err){toast(err.message,'err')}
});
/* Multiple customers: park the current order on hold (keeps items, discount, remarks) and start a blank one */
async function holdCurrent(){
  if(st.discK!=='reg'&&(!st.discPeople?.length||st.discPeople.some(p=>!p.name.trim()||!p.id.trim()))){toast('Complete the name and ID number for every Senior / PWD person.','err');return false}
  await api('hold',payload());return true;
}
$('#newOrderBtn').addEventListener('click',async()=>{
  if(histMode){await toggleHistory();syncTake()}
  if(!st.cart.length){toast('This is already a new order');qi.focus();return}
  try{
    if(!await holdCurrent())return;
    reset();$('#cart').classList.remove('open');heldCount();
    toast('Order put on hold. New order started.');qi.focus();
  }catch(err){toast(err.message,'err')}
});
/* Held: opens Transaction History on the Open / Hold list. Each held order has Open (resume it in the register) and Void transaction. */
async function showHeldInHistory(){
  histFilter='held';histRepOpen=null;
  try{
    if(!histMode){await toggleHistory()}
    else await loadHistory();
    syncTake();
  }catch(err){toast(err.message,'err')}
}
$('#heldBtn').addEventListener('click',showHeldInHistory);

/* Open a held order in the register (the current order, if any, is put on hold first) */
async function openHeld(id){
  try{
    if(st.cart.length)await api('hold',payload());   // current order is put on hold automatically (no question asked)
    const x=await api('resume&id='+id);
    if(histMode){await toggleHistory();syncTake()}
    st.picked=true;st.orderId=+x.order.id||0;st.orderNo=x.order.order_no||'';openSig='';
    st.cart=[];x.items.forEach(i=>{const p=products.find(p=>p.id==i.id);if(p){const l={id:p.id,name:p.name,price:+p.price,qty:+i.qty,mods:parseMods(i.mods)},dd=round(+i.price*+i.qty-+i.total);if(dd>0)l.disc={t:'amt',v:dd};st.cart.push(l)}});
    st.type=allowed.includes(x.order.order_type)?x.order.order_type:allowed[0];st.table=x.order.table_id||'';st.discT=x.order.disc_type;st.discV=+x.order.disc_val||0;st.note=x.order.note||'';
    st.discK=x.order.disc_code&&PRE[x.order.disc_code]?x.order.disc_code:'reg';st.discId=x.order.disc_id||'';st.discName=x.order.disc_name||'';st.discAddress=x.order.disc_address||'';try{st.discPeople=JSON.parse(x.order.disc_details||'[]')}catch(e){st.discPeople=[]}if(!st.discPeople.length)st.discPeople=[{name:st.discName,id:st.discId,address:st.discAddress}];
    st.startedAt=Date.now()-Math.max(0,+x.order.age||0)*1000;
    closeModals();renderTop();renderCart();heldCount();
    toast('Held order opened');
  }catch(err){toast(err.message,'err')}
}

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
          st.cart=cart;st.picked=true;
          st.type=allowed.includes(d.type)?d.type:allowed[0];
          st.table=tables.some(t=>t.id==d.table)?String(d.table):'';
          st.discK=d.discK&&PRE[d.discK]?d.discK:'reg';
          st.discT=st.discK==='reg'&&d.discT==='pct'?'pct':'amt';
          st.discV=+d.discV||0;
          st.discId=String(d.discId||'');st.discName=String(d.discName||'');st.discAddress=String(d.discAddress||'');
          st.discPeople=(Array.isArray(d.discPeople)&&d.discPeople.length?d.discPeople:[{name:'',id:'',address:''}]).slice(0,20).map(p=>({name:String(p.name||''),id:String(p.id||''),address:String(p.address||'')}));
          st.note=String(d.note||'');
          if(+d.startedAt>0)st.startedAt=+d.startedAt;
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
let histView=(()=>{try{return localStorage.getItem('pos_hist_view')==='details'?'details':'tiles'}catch(e){return'tiles'}})();
let histRange='all',histFrom='',histTo='',histMethod='',histType='',histSum=null,histReq=0,histQ='';
let histRep=null,histRepOpen=null;
const REPS=[['summary','Sales'],['pay','Payments'],['types','Order types'],['items','Ordered items'],['cats','Categories'],['hours','Peak hours']].concat(S.canExport?[['cashiers','Cashiers']]:[]);
const HIST_RANGES=[['all','All dates'],['today','Today'],['yesterday','Yesterday'],['7d','Last 7 days'],['month','This month'],['custom','Pick dates']];
// "2026-12-11 20:55:00" -> "Dec 11, 2026, 8:55 PM"
const histWhen=v=>{const d=new Date(String(v||'').replace(' ','T'));return isNaN(d)?'':d.toLocaleString('en-US',{month:'short',day:'numeric',year:'numeric',hour:'numeric',minute:'2-digit'})};
const histShort=v=>{const d=new Date(String(v||'').replace(' ','T'));return isNaN(d)?'':d.toLocaleString('en-US',{month:'short',day:'numeric',hour:'numeric',minute:'2-digit'})};
const histPay=o=>!o.method?'':o.method==='multi'&&(o.payments||[]).length?o.payments.map(p=>PM[p.method]||p.method).join(' + '):(PM[o.method]||o.method);
const histQuery=()=>new URLSearchParams({filter:histFilter,range:histRange,from:histFrom,to:histTo,method:histMethod,otype:histType,q:histQ}).toString();
function histToolbar(){
  const opt=(v,l,cur)=>`<option value="${esc(v)}"${v===cur?' selected':''}>${esc(l)}</option>`;
  const dates=histRange==='custom'?`<input type="date" class="in" data-hc="from" value="${esc(histFrom)}" aria-label="From date"><span class="mut">to</span><input type="date" class="in" data-hc="to" value="${esc(histTo)}" aria-label="To date">`:'';
  const vw=`<span class="hist-view" role="group" aria-label="View"><button type="button" data-hv="tiles" class="${histView==='tiles'?'on':''}" aria-pressed="${histView==='tiles'}" title="Tile view"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>Tiles</button><button type="button" data-hv="details" class="${histView==='details'?'on':''}" aria-pressed="${histView==='details'}" title="Details view (compact table)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>Details</button></span>`;
  return `<div class="hist-tools"><select class="in" data-hc="range" aria-label="Date range">${HIST_RANGES.map(r=>opt(r[0],r[1],histRange)).join('')}</select>${dates}<select class="in" data-hc="method" aria-label="Payment method">${opt('','All payments',histMethod)}${Object.entries(PM).map(([k,l])=>opt(k,l,histMethod)).join('')}</select><select class="in" data-hc="otype" aria-label="Order type">${opt('','All order types',histType)}${(typeof allowed!=='undefined'&&allowed.length?allowed:Object.keys(TYPES_H)).map(k=>opt(k,TYPES_H[k]||k,histType)).join('')}</select>${vw}</div>`;
}
function repView(key){
  const r=histRep,def=REPS.find(x=>x[0]===key),title=def?def[1]:'Report';
  const head='';
  if(!r)return head+'<p class="empty">Loading…</p>';
  if(!r.sum||!r.sum.n)return head+'<p class="empty">No paid sales for this filter.</p>';
  const m=r.sum,pl=n=>(+n)+' order'+(+n===1?'':'s'),hr=h=>((+h%12)||12)+(+h<12?' AM':' PM'),sum=a=>a.reduce((t,x)=>t+(+x||0),0);
  const kpi=(l,v,sub)=>`<div class="rv-kpi"><span>${esc(l)}</span><b>${v}</b>${sub?`<small>${esc(sub)}</small>`:''}</div>`;
  const kpis=`<div class="rv-kpis">${kpi('Paid sales',fmt(m.net),pl(m.n))}${kpi('Average order',fmt(m.net/m.n))}${kpi('Discounts',fmt(m.disc))}${kpi((S.taxLabel||'VAT')+(S.inclusive?' included':''),fmt(m.tax))}</div>`;
  // rows: [label, count, amount]; share bar is each row's part of the total amount
  const table=(h1,h2,rows)=>{
    const tot=sum(rows.map(x=>x[2])),cnt=sum(rows.map(x=>x[1]));
    if(!rows.length)return'<p class="empty">Nothing to show.</p>';
    return `<table class="rv-tbl"><thead><tr><th>${h1}</th>${h2?`<th class="r">${h2}</th>`:''}<th class="rv-sh">Share</th><th class="r">Amount</th></tr></thead><tbody>${rows.map(x=>{const pc=tot?x[2]/tot*100:0;return `<tr><td>${esc(x[0])}</td>${h2?`<td class="r">${esc(x[1])}</td>`:''}<td class="rv-sh"><span class="rv-bar"><i style="width:${pc.toFixed(1)}%"></i></span><em>${pc.toFixed(1)}%</em></td><td class="r">${fmt(x[2])}</td></tr>`}).join('')}</tbody><tfoot><tr><td>TOTAL</td>${h2?`<td class="r">${cnt}</td>`:''}<td class="rv-sh"></td><td class="r">${fmt(tot)}</td></tr></tfoot></table>`;
  };
  let body='';
  if(key==='summary'){
    body=`<table class="rv-tbl rv-calc"><tbody><tr><td>Orders</td><td class="r">${+m.n}</td></tr><tr><td>Gross sales (before discounts)</td><td class="r">${fmt(m.gross)}</td></tr><tr><td>Discounts</td><td class="r">-${fmt(m.disc)}</td></tr><tr><td>${esc(S.taxLabel||'VAT')}${S.inclusive?' included':''}</td><td class="r">${fmt(m.tax)}</td></tr></tbody><tfoot><tr><td>TOTAL PAID SALES</td><td class="r">${fmt(m.net)}</td></tr></tfoot></table>`;
    const e=Object.entries(r.pay||{});
    if(e.length)body+=`<div class="rv-sub">By payment type</div>`+table('Payment type','',e.map(([k,v])=>[PM[k]||k,0,+v]));
  }
  else if(key==='pay')body=table('Payment type','',Object.entries(r.pay||{}).map(([k,v])=>[PM[k]||k,0,+v]));
  else if(key==='types')body=table('Order type','Orders',(r.types||[]).map(x=>[TYPES_H[x.t]||x.t||'Other',+x.n,+x.s]));
  else if(key==='items')body=table('Ordered item','Qty',(r.top||[]).map(x=>[x.name,+x.q,+x.s]));
  else if(key==='cats')body=table('Category','Qty',(r.cats||[]).map(x=>[x.name,+x.q,+x.s]));
  else if(key==='hours')body=table('Hour','Orders',[...(r.hours||[])].sort((a,b)=>b.s-a.s).map(x=>[hr(x.h),+x.n,+x.s]));
  else if(key==='cashiers')body=table('Cashier','Orders',(r.cashiers||[]).map(x=>[x.name,+x.n,+x.s]));
  return head+kpis+body;
}
function histReports(){
  const tabs=REPS.map(([k,l])=>`<button type="button" class="rep-tab${k===histRepOpen?' on':''}" data-rep="${k}" aria-pressed="${k===histRepOpen}">${l}</button>`).join('');
  const back=`<button type="button" class="rep-tab rep-back" data-rback aria-label="Back to transactions" title="${histRepOpen?'Back to transactions':'Transactions are already showing'}"${histRepOpen?'':' disabled'}>← Back</button>`;
  return `<div class="rep-bar rep-only">${back}${tabs}</div>`;
}
const TYPES_H=TYPES;
const HIST_FILTERS=[
  {id:'all',label:'All'},
  {id:'paid',label:'History'},
  {id:'open',label:'Open'},
  {id:'held',label:'Hold'},
  {id:'void',label:'Void'},
  {id:'void_empty',label:'Void Empty'},
  {id:'empty',label:'Empty'}
];
function histStatusPill(o){
  if(o.status==='held')return ' <span class="pill warn">Hold</span>';
  if(o.status==='open')return ' <span class="pill ok">Open</span>';
  if(o.status==='void'&&+o.n===0)return ' <span class="pill void-empty">Void Empty</span>';
  if(+o.n===0||+o.total<=0)return ' <span class="pill">Empty</span>';
  return '';
}
/* Transaction History open: every rail action is disabled except the void ones (data-k=danger) */
function syncRailHist(){
  document.querySelectorAll('#actPad .ab:not([data-k="danger"]):not(#abPrint)').forEach(b=>{
    if(histMode){b.disabled=true;b.dataset.hlock='1'}
    else if(b.dataset.hlock){b.disabled=false;delete b.dataset.hlock}
  });
  if(histMode){const sp=$('#splitPop');if(sp)sp.hidden=true;const sb=$('#abSplit');if(sb)sb.setAttribute('aria-expanded','false')}
}
/* Rail availability: every action that cannot be used right now is blurred (class .na); it stays clickable so the cashier still gets the reason */
function syncPrintAvail(){
  const H=!!histMode,L=document.body.classList.contains('qs-lock'),n=st.cart.length,sel=histSelected;   // L = order-type screen showing: the whole rail is locked
  const voidable=!!(sel&&['paid','held','open'].includes(sel.status));
  const set=(id,na)=>{const b=$(id);if(!b)return;b.classList.toggle('na',!!na);b.setAttribute('aria-disabled',na?'true':'false')};
  const dis=id=>{const e=$(id);return !e||e.disabled};
  set('#abDisc',H||L);
  set('#abPay',H||L);
  set('#abMulti',H||L||!n);
  set('#itemDiscBtn',H||L||!n);
  set('#abHold',H||L||dis('#hold'));
  set('#abPrint',L||dis('#printBill'));
  set('#abSplit',H||L);
  set('#abVoidRc',L||(H?!voidable:!(n||(st.orderId&&st.picked))));
  set('#abVoidTx',L||(H?!voidable:true));
  /* navbar: Order Type cannot be changed while Transaction History is open */
  const ot=$('#otBtn');if(ot){ot.classList.toggle('na',H);ot.setAttribute('aria-disabled',H?'true':'false');if(H)otClose()}
  document.querySelectorAll('#actPad .ab[data-soon]').forEach(b=>{b.classList.add('na');b.setAttribute('aria-disabled','true')});
}
(function(){
  if(window.MutationObserver){const mo=new MutationObserver(syncPrintAvail);['#pay','#printBill','#hold','#sendKit'].forEach(s=>{const e=$(s);if(e)mo.observe(e,{attributes:true,attributeFilter:['disabled']})})}
  syncPrintAvail();
})();
function renderHistory(){
  syncRailHist();syncPrintAvail();
  const catEl=document.querySelector('.catalog');
  if(catEl)catEl.classList.toggle('hist-mode',histMode);
  renderStart();
  const btn=$('#histBtn');
  if(btn){btn.setAttribute('aria-pressed',histMode?'true':'false')}
  if(!histMode){
    histSelected=null;
    renderChips();renderGrid();renderCart();
    return;
  }
  const filters=HIST_FILTERS.map(f=>`<button type="button" class="hist-filter hf-${f.id}${histFilter===f.id?' on':''}" data-hf="${f.id}">${['open','held','void','void_empty','empty'].includes(f.id)?'<span class="hf-dot" aria-hidden="true"></span>':''}<span class="hf-label">${f.label}</span></button>`).join('');
  const emptyMsg={
    all:'No transactions found.',
    paid:'No completed (paid) transactions.',
    open:'No open transactions.',
    held:'No held transactions.',
    void:'No voided transactions.',
    void_empty:'No voided empty transactions.',
    empty:'No empty transactions.'
  }[histFilter]||'No transactions found.';
  const stTxt=o=>o.status==='void'?(+o.n===0?'Void Empty':'Void'):o.status==='held'?'Hold':o.status==='open'?'Open':(+o.n===0||+o.total<=0)?'Empty':'Paid';
  const rows=histOrders.length&&histView==='details'?`<table class="hist-tbl"><thead><tr><th>Order No</th><th>Date Ordered</th><th>Date Transacted</th><th>Date Voided</th><th>Type</th><th class="r">Items</th><th>Cashier</th><th>Payment</th><th class="r">Total</th></tr></thead><tbody>${histOrders.map(o=>{
    const on=histSelected&&+histSelected.id===+o.id?' on':'',s=stTxt(o);
    return `<tr class="hist-tr ${o.status}${s==='Void Empty'?' void-empty':''}${on}" data-hist="${o.id}" tabindex="0"><td><b>${esc(o.order_no)}</b>${s==='Paid'?'':` <span class="st st-${s.toLowerCase().replace(/\s+/g,'-')}"><i class="st-dot" aria-hidden="true"></i>${s}</span>`}</td><td>${esc(histShort(o.ordered_at))}</td><td>${esc(histShort(o.paid_at)||'—')}</td><td class="vd">${o.status==='void'&&o.voided_at?esc(histShort(o.voided_at)):'—'}</td><td>${esc((TYPES_H[o.order_type]||'')+(o.tbl?' · '+o.tbl:''))}</td><td class="r">${+o.n}</td><td class="cs">${esc(o.cashier||'-')}</td><td>${esc(histPay(o)||'—')}</td><td class="r"><b>${fmt(o.total)}</b></td></tr>`;
  }).join('')}</tbody></table>`:histOrders.length?histOrders.map(o=>{
    const type=TYPES_H[o.order_type]||o.order_type||'';
    const meta=[type,o.tbl?('Table '+o.tbl):'',(+o.n)+' item'+(+o.n===1?'':'s'),o.cashier||''].filter(Boolean).join(' · ');
    const on=histSelected&&+histSelected.id===+o.id?' on':'';
    const stClass=o.status==='void'?(+o.n===0?' void void-empty':' void'):(o.status==='held'?' held':o.status==='open'?' open':'');
    return `<button type="button" class="hist-row${stClass}${on}" data-hist="${o.id}">
      <div class="hist-main">
        <b class="hist-no">${esc(o.order_no)}${histStatusPill(o)}</b>
        <span class="hist-meta mut">${esc(meta)}</span>
      </div>
      <div class="hist-side">
        <b class="hist-amt">${fmt(o.total)}</b>
        <span class="hist-pay${o.method?'':' none'}">${esc(histPay(o)||'Unpaid')}</span>
      </div>
      <div class="hist-dates">
        <span><small>Date Ordered</small>${esc(histWhen(o.ordered_at))}</span>
        <span><small>Date Transacted</small>${esc(histWhen(o.paid_at)||'Not yet paid')}</span>
        ${o.status==='void'&&o.voided_at?`<span class="v"><small>Voided</small>${esc(histWhen(o.voided_at))}${o.voided_by_name?' by '+esc(o.voided_by_name):''}</span>`:''}
      </div>
    </button>`;
  }).join(''):`<p class="empty">${emptyMsg}</p>`;
  const more=histSum&&histSum.count>histOrders.length?`<p class="mut hist-more">Showing the latest ${histOrders.length} of ${histSum.count}. Reports above cover all of them.</p>`:'';
  const scroll=($('#grid .hist-list')||{}).scrollTop||0;
  const hpN=histOrders.length;
  $('#grid').innerHTML=`<div class="hist-panel"><div class="hp-row hp-status"><div class="hist-filters">${filters}</div><span class="hp-count"><b>${hpN}</b> transaction${hpN===1?'':'s'}</span></div>${histToolbar()}${histReports()}</div><div class="hist-list${histRepOpen?' rv':''}">${histRepOpen?repView(histRepOpen):rows+more}</div>`;
  $('#grid .hist-list').scrollTop=scroll;
}
function renderHistSidebar(order,items){
  const money=n=>fmt(n);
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
  const holdBanner=order.status==='held'?'<div class="rcpt-hold">ON HOLD</div>':order.status==='open'?'<div class="rcpt-hold">OPEN · IN PROGRESS</div>':'';
  $('#lines').innerHTML=`<div class="rcpt-view">
    ${voidBanner}${holdBanner}
    <div class="rcpt-row"><span>Order</span><span>${esc(order.order_no||'')}</span></div>
    <div class="rcpt-row"><span>Ordered</span><span>${esc(histWhen(order.ordered_at))}</span></div>
    <div class="rcpt-row"><span>Transacted</span><span>${esc(histWhen(order.paid_at)||'Not yet paid')}</span></div>
    ${order.status==='void'&&order.voided_at?`<div class="rcpt-row"><span>Voided</span><span>${esc(histWhen(order.voided_at))}</span></div><div class="rcpt-row"><span>Voided by</span><span>${esc(order.voided_by_name||'-')}</span></div>`:''}
    ${order.status==='void'&&order.void_reason?`<div class="rcpt-sm">Void reason: ${esc(order.void_reason)}</div>`:''}
    <div class="rcpt-row"><span>Cashier</span><span>${esc(order.cashier||'-')}</span></div>
    <div class="rcpt-row"><span>Type</span><span>${esc(typeLine)}</span></div>
    ${+order.print_count>0?`<div class="rcpt-row"><span>Printed</span><span>${+order.print_count}× · last ${esc(histWhen(order.last_printed_at))}</span></div>`:''}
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
    ${order.status==='open'?`<div class="rcpt-acts"><button type="button" class="btn danger" data-hvoid="${+order.id}">Void transaction</button></div>`:''}
    ${order.status==='held'?`<div class="rcpt-acts"><button type="button" class="btn pri" data-hopen="${+order.id}">Open</button><button type="button" class="btn danger" data-hvoid="${+order.id}">Void transaction</button></div>`:''}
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
  const req=++histReq;
  const [r,rp]=await Promise.all([api('history&limit=100&'+histQuery()),api('history_report&'+histQuery()).catch(()=>null)]);
  if(req!==histReq||!histMode)return;   // a newer filter was picked, or History was closed
  histRep=rp?rp.report:null;   // a newer filter was picked, or History was closed
  histOrders=r.orders||[];histSum=r.summary||null;
  const list=$('#grid .hist-list');if(list)list.scrollTop=0;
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
$('#lines').addEventListener('click',e=>{
  const o=e.target.closest('[data-hopen]');if(o){openHeld(o.dataset.hopen);return}
  const v=e.target.closest('[data-hvoid]');if(v){const b=$('#abVoidTx');if(b)b.click()}
});
async function toggleHistory(){
  histMode=!histMode;
  syncRailHist();
  renderStart();   // opening History lifts the order-type lock right away; closing it brings the start screen back if no order is in progress
  if(histMode){
    histQ='';histRepOpen=null;qi.value='';qi.placeholder='Search order no., cashier, item or amount';
    if(window.closeMultiPanel)window.closeMultiPanel();
    try{await loadHistory()}
    catch(err){histMode=false;qi.placeholder=qPh;qi.value=q;toast(err.message,'err');renderHistory()}
  }else{
    clearTimeout(histQT);histQ='';qi.value=q;qi.placeholder=qPh;
    const note=$('#note');if(note){note.readOnly=false;note.value=st.note||'';modLock(false)}
    const pr=$('#printBill');if(pr)delete pr.dataset.histId;
    renderHistory();
  }
}
if($('#histBtn'))$('#histBtn').addEventListener('click',toggleHistory);
// Take Order: leave Transaction History and go back to the register
const takeBtn=$('#takeBtn');
function syncTake(){if(takeBtn)takeBtn.setAttribute('aria-pressed',histMode?'false':'true')}
if(takeBtn)takeBtn.addEventListener('click',async()=>{if(histMode)await toggleHistory();syncTake();qi.focus()});
if($('#histBtn'))$('#histBtn').addEventListener('click',()=>setTimeout(syncTake,0));
syncTake();
// Exit options: EOD page, PIN screen, Restart POS. Exit to EOD is blocked while there is an unsettled order or Transaction History is open; signing out is always allowed.
const ALERT_I='<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 16.5v.5"/></svg>';
function exitBlock(){
  if(histMode)return'Transaction History is open. Close it first, then exit.';
  if(st.cart.length){const c=calc(),n=c.count;return'There is an unsettled order in the register ('+n+' item'+(n===1?'':'s')+', '+fmt(c.total)+'). Settle the payment, put it on hold or clear it before you exit.'}
  return'';
}
// Full-screen loading screen (Restart POS and opening End of Day only)
function posLoad(text,go){const L=$('#posLoader'),T=L&&L.querySelector('.pl-text');if(typeof closeModals==='function')closeModals();if(T)T.textContent=text;if(L){L.hidden=false;void L.offsetWidth;L.classList.add('show')}setTimeout(go,900)}
let exitPopT=null;
function exitNote(t){
  const m=$('#exitPop');clearTimeout(exitPopT);m.hidden=!t;m.innerHTML=t?ALERT_I+'<span></span>':'';
  if(t){m.lastChild.textContent=t;exitPopT=setTimeout(()=>{m.hidden=true},5000);
    /* show the message just below the Exit box, same width, centered */
    const sh=document.querySelector('#exitModal .sheet');
    if(sh&&$('#exitModal').classList.contains('open')){
      const r=sh.getBoundingClientRect();
      m.style.width=Math.min(r.width,innerWidth*.9)+'px';m.style.maxWidth='none';
      m.style.top=Math.max(8,Math.min(r.bottom+12,innerHeight-m.offsetHeight-12))+'px';
    }else{m.style.width='';m.style.maxWidth='';m.style.top=''}
  }
}
if($('#exitPop'))$('#exitPop').addEventListener('click',()=>{$('#exitPop').hidden=true});
if($('#exitBtn'))$('#exitBtn').addEventListener('click',()=>{
  exitNote('');
  const sm=document.querySelector('#exitOpts [data-ex="pin"] small');
  if(sm)sm.textContent=st.cart.length?'Sign out. Your open order stays saved for your next sign-in':'Sign out and go to the PIN screen';
  openModal('exitModal');
});
if($('#exitOpts'))$('#exitOpts').addEventListener('click',e=>{
  const b=e.target.closest('[data-ex]');if(!b)return;
  if(b.dataset.ex==='restart'){posLoad('Restarting POS\u2026',()=>location.reload());return}
  if(b.dataset.ex==='pin'){signOutNow();return}   // normal sign out: an open / unsettled order is kept and comes back at the next sign-in
  const bad=exitBlock();if(bad){exitNote(bad);return}
  if(b.dataset.ex==='eod'){closeModals();eodPinOpen();return}
});
/* Sign out with an unsettled order: save it (open order + temporary order file) first, then sign out. Never hangs: gives up waiting after 3 seconds. */
let signingOut=false;
async function signOutNow(){
  if(signingOut)return;signingOut=true;
  exitNote('');
  const b=document.querySelector('#exitOpts [data-ex="pin"] b');if(b)b.textContent='Signing out\u2026';
  const work=(async()=>{
    if(st.cart.length){
      clearTimeout(draftT);draftT=null;
      await openSave();
      try{localStorage.setItem('pos_state',JSON.stringify(st))}catch(e){}
      await fetch('api.php?action=draft_save',{method:'POST',keepalive:true,headers:{'Content-Type':'application/json','X-CSRF':S.csrf},body:JSON.stringify({draft:draftState()})}).catch(()=>{});
    }
  })();
  try{await Promise.race([work,new Promise(r=>setTimeout(r,3000))])}catch(e){}
  location.href='logout.php';
}

/* End of Day PIN: identifies who is closing the day, then opens the EOD report */
let epPin='',epShow=false,epBusy=false,epMode=(window.POS&&POS.canEod)?'eod':'shift';
function epLabels(){const t=$('#epTitle'),s=$('#epSub'),m=$('#epMgr');if(!t)return;const e=epMode==='eod';t.textContent=e?'End of Day':'End my shift';s.textContent=e?'A manager or the owner enters their 6-digit PIN to run End of Day':'Enter your own 6-digit PIN to end your shift';if(m)m.textContent=e?'Back to End my shift':'Manager or owner? Run End of Day'}
function epDraw(){document.querySelectorAll('#epBoxes i').forEach((b,i)=>{b.textContent=epPin[i]?(epShow?epPin[i]:'\u2022'):'';b.classList.toggle('on',i===epPin.length)})}
function epErr(t){const e=$('#epErr');e.hidden=!t;e.textContent=t||'';if(t){const bx=$('#epBoxes');bx.classList.remove('shake');void bx.offsetWidth;bx.classList.add('shake')}}
function eodPinOpen(){epMode=(window.POS&&POS.canEod)?'eod':'shift';epLabels();epPin='';epBusy=false;epErr('');epDraw();openModal('eodPinModal')}
async function epPress(k){
  if(epBusy||!$('#eodPinModal').classList.contains('open'))return;
  if(k==='show')epShow=!epShow;else if(k==='del')epPin=epPin.slice(0,-1);else if(epPin.length<6)epPin+=k;
  epErr('');epDraw();
  if(epPin.length===6){
    epBusy=true;
    try{await api('eod_pin',{pin:epPin,mode:epMode});posLoad(epMode==='eod'?'Opening End of Day\u2026':'Opening End my shift\u2026',()=>{location.href='eod.php'})}
    catch(err){epPin='';epBusy=false;epDraw();epErr(err.message)}
  }
}
if($('#epMgr'))$('#epMgr').addEventListener('click',()=>{epMode=epMode==='eod'?'shift':'eod';epPin='';epErr('');epDraw();epLabels()});
if($('#epPad'))$('#epPad').addEventListener('click',e=>{const b=e.target.closest('[data-k]');if(b)epPress(b.dataset.k)});
document.addEventListener('keydown',e=>{
  if(!$('#eodPinModal')||!$('#eodPinModal').classList.contains('open'))return;
  if(/^\d$/.test(e.key))epPress(e.key);else if(e.key==='Backspace')epPress('del');
});
if(new URLSearchParams(location.search).get('eod')==='pin'){history.replaceState(null,'','pos.php');if(!exitBlock())eodPinOpen()}
$('#grid').addEventListener('change',e=>{
  const c=histMode&&e.target.closest('[data-hc]');if(!c)return;
  if(c.dataset.hc==='range')histRange=c.value;else if(c.dataset.hc==='method')histMethod=c.value;else if(c.dataset.hc==='otype')histType=c.value;else if(c.dataset.hc==='from')histFrom=c.value;else histTo=c.value;
  loadHistory().catch(err=>toast(err.message,'err'));
});
$('#grid').addEventListener('click',e=>{
  if(!histMode)return;
  const rt=e.target.closest('[data-rep]');
  if(rt){histRepOpen=histRepOpen===rt.dataset.rep?null:rt.dataset.rep;renderHistory();return}
  if(e.target.closest('[data-rback]')){histRepOpen=null;renderHistory();return}
  const hv=e.target.closest('[data-hv]');
  if(hv){histView=hv.dataset.hv==='details'?'details':'tiles';try{localStorage.setItem('pos_hist_view',histView)}catch(x){}renderHistory();return}
  const f=e.target.closest('[data-hf]');
  if(f){
    histFilter=f.dataset.hf;
    loadHistory().catch(err=>toast(err.message,'err'));
    return;
  }
  const b=e.target.closest('[data-hist]');
  if(b)selectHistory(b.dataset.hist);
});
$('#grid').addEventListener('keydown',e=>{if(!histMode||e.key!=='Enter')return;const b=e.target.closest('tr[data-hist]');if(b)selectHistory(b.dataset.hist)});
// Print Receipt while viewing history: first print = original; every further print asks first and is labelled RE-PRINT (n)
const _printBill=$('#printBill');
(function(){
  let busy=false,pend=null;
  function frameName(id){
    let f=document.getElementById('histPrintFrame');if(f)f.remove();
    f=document.createElement('iframe');f.id='histPrintFrame';f.title='Receipt (print)';f.setAttribute('aria-hidden','true');
    f.style.cssText='position:fixed;right:0;bottom:0;width:0;height:0;border:0;opacity:0;pointer-events:none';
    f.src='receipt.php?id='+encodeURIComponent(id)+'&print=1';
    document.body.appendChild(f);
  }
  async function doPrint(o,reprint){
    if(busy)return;busy=true;
    try{
      const r=await api('print_receipt',{id:+o.id,reprint:!!reprint});
      frameName(o.id);
      toast(r.copy>0?'Printing RE-PRINT ('+r.copy+')…':'Printing receipt…');
      if(histMode&&histSelected&&+histSelected.id===+o.id)await selectHistory(o.id);   // refresh print count
    }catch(err){toast(err.message,'err');if(histMode&&histSelected&&+histSelected.id===+o.id)selectHistory(o.id)}
    finally{busy=false}
  }
  if(_printBill)_printBill.addEventListener('click',e=>{
    if(!histMode||!_printBill.dataset.histId)return;
    e.preventDefault();e.stopImmediatePropagation();
    const o=histSelected;
    if(!o||+o.id!==+_printBill.dataset.histId){toast('Select a transaction first','err');return}
    if(o.status==='void'){toast('This transaction is voided. A voided receipt cannot be printed.','err');return}
    if(o.status!=='paid'){toast('Open / held orders have no receipt yet. Complete the payment first.','err');return}
    const n=+o.print_count||0;
    if(n<=0){doPrint(o,false);return}
    pend=o;
    $('#rpQ').textContent=o.order_no+' was already printed '+n+' time'+(n===1?'':'s')+'.';
    $('#rpRows').innerHTML=`<div class="rcpt-row"><span>Last printed</span><b>${esc(histWhen(o.last_printed_at)||'-')}</b></div><div class="rcpt-row"><span>Next copy</span><b>RE-PRINT (${n})</b></div>`;
    $('#rpNote').textContent='The new copy will be labelled RE-PRINT ('+n+') and the print is logged.';
    $('#rpYesT').textContent='Print RE-PRINT ('+n+')';
    openModal('reprintModal');
    setTimeout(()=>{const x=$('#rpNo');if(x)x.focus()},30);
  },true);
  $('#rpNo').addEventListener('click',()=>{pend=null;$('#reprintModal').classList.remove('open')});
  $('#rpYes').addEventListener('click',()=>{const o=pend;pend=null;$('#reprintModal').classList.remove('open');if(o)doPrint(o,true)});
})();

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
  const MIN_TILE=70,MAX_TILE=92;           /* tile height limits (px) */
  function items(){return [...pad.querySelectorAll('.ab')]}
  /* How many tiles fit in one page. Tiles are stretched afterwards to fill the rail,
     so we size against a minimum tile height instead of whatever the tile is right now. */
  function calcPerPage(){
    const list=items(),total=list.length;
    if(!total)return 5;
    if(!rail||document.body.classList.contains('bill-docked'))return Math.min(total,6); /* docked: 3 x 2 grid */
    /* Fit by the pad's real height: take the most tiles whose minimum size fits, then stretch them
       evenly so the page is filled with no empty space left at the bottom. */
    const gap=parseFloat(getComputedStyle(pad).rowGap)||6,ph=pad.getBoundingClientRect().height;
    if(ph<1)return 5;                                    /* rail not laid out yet */
    const n=Math.max(1,Math.min(total,Math.floor((ph+gap+0.5)/(MIN_TILE+gap))));
    const h=Math.min(MAX_TILE,Math.floor((ph-(n-1)*gap)/n*10)/10);
    pad.style.setProperty('--ab-h',h+'px');
    pad.style.setProperty('--ab-i',(h>=77?42:h>=72?38:34)+'px');
    return n;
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
  if(document.fonts&&document.fonts.ready)document.fonts.ready.then(draw);
  if(window.ResizeObserver&&rail){let t=null;new ResizeObserver(()=>{cancelAnimationFrame(t);t=requestAnimationFrame(draw)}).observe(rail)}   /* re-fit whenever the rail changes size */
  draw();
})();

/* SPLIT: one rail tile that opens a flyout (Split Payment / Bill / Receipt) over the display */
(function(){
  const btn=$('#abSplit'),pop=$('#splitPop');if(!btn||!pop)return;
  function place(){
    const r=btn.getBoundingClientRect(),h=pop.offsetHeight||150;
    let top=r.top+r.height/2-h/2;top=Math.max(8,Math.min(top,innerHeight-h-8));
    pop.style.left=(r.right+14)+'px';pop.style.top=top+'px';
    pop.style.setProperty('--sp-y',(r.top+r.height/2-top)+'px');
  }
  function show(on){
    pop.hidden=!on;btn.classList.toggle('sel',on);btn.setAttribute('aria-expanded',on);
    if(on)place();
  }
  btn.addEventListener('click',e=>{e.stopPropagation();show(pop.hidden)});
  pop.addEventListener('click',e=>{
    const o=e.target.closest('[data-soon]');if(!o)return;
    show(false);toast(o.dataset.soon+' is not available yet','err');
  });
  document.addEventListener('click',e=>{if(!pop.hidden&&!pop.contains(e.target))show(false)});
  document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!pop.hidden){show(false);btn.focus()}});
  addEventListener('resize',()=>{if(!pop.hidden)place()});
  const pg=['#actNext','#actPrev'];pg.forEach(q=>{const n=$(q);if(n)n.addEventListener('click',()=>show(false))});
})();

/* VOID TRANSACTION / VOID RECEIPT. A reason is required: pick one of the quick reasons or type your own.
   Transaction History open: both void the transaction selected in the list (paid sales return stock, held orders just close).
   VOID RECEIPT in the register: voids the current unsettled receipt (clears the open order). */
(function(){
  const bTx=$('#abVoidTx'),bRc=$('#abVoidRc'),m=$('#voidModal');if(!bTx||!m)return;
  const inp=$('#voidReason'),err=$('#voidErr'),chips=$('#voidChips');
  let busy=false,mode='tx';   // 'tx' = a saved transaction, 'open' = the unsettled order in the register
  const showErr=on=>{err.hidden=!on;inp.classList.toggle('bad',on)};
  function syncChips(){[...chips.querySelectorAll('.vr-chip')].forEach(c=>c.classList.toggle('on',c.dataset.r===inp.value.trim()))}
  function resetReason(){inp.value='';showErr(false);syncChips()}
  chips.addEventListener('click',e=>{const c=e.target.closest('.vr-chip');if(!c)return;inp.value=c.dataset.r;showErr(false);syncChips();inp.focus()});
  inp.addEventListener('input',()=>{showErr(false);syncChips()});
  inp.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();$('#voidYes').click()}});
  function start(k){
    const word=k==='receipt'?'receipt':'transaction';
    if(!histMode){
      if(k==='receipt'){
        const emptyTx=!st.cart.length&&!!(st.orderId&&st.picked);   // order type picked, no items yet: an empty open transaction
        if(!st.cart.length&&!emptyTx){toast('No open receipt to void. Open Transaction History to void a completed one.','err');return}
        const c=calc();mode='open';
        $('#voidTitle').textContent=emptyTx?'Void empty transaction':'Void receipt';$('#voidYesT').textContent=emptyTx?'Void empty transaction':'Void receipt';
        $('#voidQ').textContent=emptyTx?'Void '+(st.orderNo||'this empty transaction')+'?':'Void this receipt?';
        $('#voidRows').innerHTML=`<div class="rcpt-row"><span>Items</span><b>${c.count}</b></div><div class="rcpt-row"><span>Total</span><b>${fmt(c.total)}</b></div>`;
        $('#voidNote').textContent=emptyTx?'The empty order keeps its number and is marked VOID with the reason. Nothing is charged. This cannot be undone.':'The open order is cleared and nothing is charged. This cannot be undone.';
        resetReason();openModal('voidModal');setTimeout(()=>inp.focus(),30);
        return;
      }
      toast('Open Transaction History and select a transaction first','err');return;
    }
    const o=histSelected;
    if(!o){toast('Select a transaction first','err');return}
    if(o.status==='void'){toast(o.order_no+' is already voided','err');return}
    if(o.status!=='paid'&&o.status!=='held'&&o.status!=='open'){toast('Only a paid, held or open transaction can be voided','err');return}
    mode='tx';
    $('#voidTitle').textContent='Void '+word;
    $('#voidYesT').textContent='Void '+word;
    $('#voidQ').textContent='Void '+o.order_no+'?';
    $('#voidRows').innerHTML=`<div class="rcpt-row"><span>Total</span><b>${fmt(o.total)}</b></div>${o.status==='paid'?`<div class="rcpt-row"><span>Payment</span><b>${esc(histPay(o)||'-')}</b></div>`:''}`;
    $('#voidNote').textContent=o.status!=='paid'?'This unsettled order is marked VOID. No stock was taken for it, so nothing is returned. This cannot be undone.':'The sale is marked VOID and the items go back to stock. This cannot be undone.';
    resetReason();openModal('voidModal');
    setTimeout(()=>inp.focus(),30);
  }
  bTx.addEventListener('click',()=>start('transaction'));
  if(bRc)bRc.addEventListener('click',()=>start('receipt'));
  $('#voidNo').addEventListener('click',()=>m.classList.remove('open'));
  $('#voidYes').addEventListener('click',async()=>{
    const reason=inp.value.trim();
    if(!reason){showErr(true);inp.focus();return}
    if(busy)return;
    const y=$('#voidYes');
    if(mode==='open'){
      busy=true;y.disabled=true;
      try{
        const c=calc();
        await api('void_open',{reason,count:c.count,total:c.total});
        m.classList.remove('open');const wasEmpty=!st.cart.length;reset();toast(wasEmpty?'Empty transaction voided':'Receipt voided');
      }catch(err2){m.classList.remove('open');toast(err2.message,'err')}
      finally{busy=false;y.disabled=false}
      return;
    }
    const o=histSelected;if(!o)return;
    busy=true;y.disabled=true;
    try{
      await api('void_order',{id:+o.id,reason});
      if(+o.id===+(st.orderId||0))reset();   // it was the order open in the register
      m.classList.remove('open');
      toast(o.order_no+(o.status!=='paid'?' voided.':' voided. Stock returned.'));heldCount();
      loadProducts();
      await loadHistory();
      if(histMode)await selectHistory(o.id);
    }catch(err2){m.classList.remove('open');toast(err2.message,'err')}
    finally{busy=false;y.disabled=false}
  });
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
function pager(box,sel,max){
  if(!box)return;
  max=max||9;
  const items=[...box.querySelectorAll(sel)];
  if(items.length<=max){items.forEach(b=>b.hidden=false);return}
  const isPay=box.id==='methods'||box.id==='discKinds';
  const per=max-1,pages=Math.ceil(items.length/per);let page=0;
  const nb=document.createElement('button');nb.type='button';nb.className=(box.id==='discKinds'?'dk ':'')+'pg';nb.setAttribute('aria-label','Other options');
  box.appendChild(nb);
  const draw=()=>{items.forEach((b,i)=>b.hidden=!(i>=page*per&&i<(page+1)*per));
    nb.innerHTML=isPay?(page<pages-1?'Other &rsaquo;':'&lsaquo; Back'):`Next &rsaquo; <small>${page+1}/${pages}</small>`};
  nb.addEventListener('click',()=>{page=(page+1)%pages;draw()});
  draw();
}
pager($('#discKinds'),'[data-d]');pager($('#methods'),'[data-m]',9);
})();

// End of Day page: navbar actions, interactive report tables (search, filter, 10 rows per page,
// sortable + adjustable columns), click-to-filter between reports, print, cash counter.
(()=>{
  'use strict';
  const $=(s,r=document)=>r.querySelector(s),$$=(s,r=document)=>[...r.querySelectorAll(s)];
  const wrap=$('.eod');
  const CUR=(wrap&&wrap.dataset.cur)||'';
  const money=n=>CUR+(+n||0).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
  const store={get(k){try{return JSON.parse(localStorage.getItem(k))}catch(e){return null}},set(k,v){try{localStorage.setItem(k,JSON.stringify(v))}catch(e){}}};
  const el=(t,a,...k)=>{const n=document.createElement(t);for(const x in (a||{})){if(x==='class')n.className=a[x];else if(x==='text')n.textContent=a[x];else n.setAttribute(x,a[x])}k.flat().forEach(c=>{if(c!=null)n.append(c)});return n};
  const SIZES=[10,25,50,100,0];   // 0 = all rows

  // Exit menu + Restart POS
  const exitBtn=$('#exitBtn');
  if(exitBtn)exitBtn.addEventListener('click',()=>openModal('exitModal'));
  const opts=$('#exitOpts');
  if(opts)opts.addEventListener('click',e=>{
    const b=e.target.closest('[data-ex="restart"]');if(!b)return;
    location.reload();
  });

  // ===== Interactive table: search + filter dropdowns + rows per page + page buttons + sort + column chooser =====
  const tables=[];
  function DT(host,o){
    o=o||{};
    const tbl=$('table.dt-tbl',host);if(!tbl)return null;
    const name=host.dataset.dt,tb=tbl.tBodies[0],heads=[...tbl.tHead.rows[0].cells],tf=tbl.tFoot;
    const key='eod_dt_'+name,sv=store.get(key)||{};
    const rows=[...tb.rows].map((tr,i)=>({tr,i,q:(tr.dataset.q||tr.textContent).toLowerCase().replace(/\s+/g,' ')}));
    const S={q:'',f:{},sc:-1,dir:1,size:SIZES.includes(sv.size)?sv.size:10,page:1,hid:new Set((sv.hid||[]).filter(i=>Number.isInteger(i)&&i<heads.length&&!heads[i].hasAttribute('data-lock'))),print:false};
    if(Number.isInteger(sv.sc)&&sv.sc>=0&&sv.sc<heads.length){S.sc=sv.sc;S.dir=sv.dir===-1?-1:1}
    const labels=heads.map(th=>(th.dataset.label||th.textContent).trim()),label=c=>labels[c];
    const cell=(r,c)=>r.tr.cells[c];
    const fval=(r,c)=>{const td=cell(r,c);return td?(td.dataset.f!=null?td.dataset.f:td.textContent.trim()):''};
    const sval=(r,c)=>{const td=cell(r,c);if(!td)return '';if(heads[c].dataset.t==='n')return +(td.dataset.v!=null?td.dataset.v:td.textContent.replace(/[^0-9.\-]/g,''))||0;return td.textContent.trim().toLowerCase()};
    const save=()=>store.set(key,{size:S.size,hid:[...S.hid],sc:S.sc,dir:S.dir});

    // toolbar
    const search=el('input',{type:'search',placeholder:host.dataset.ph||'Search',autocomplete:'off','aria-label':'Search '+name});
    const sBox=el('label',{class:'eod-search dt-search'});sBox.innerHTML='<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>';sBox.append(search);
    const fsel=(host.dataset.filter||'').split(',').filter(x=>x!=='').map(Number).filter(c=>c<heads.length).map(c=>{
      const vals=[...new Set(rows.map(r=>fval(r,c)).filter(v=>v!==''))].sort((a,b)=>a.localeCompare(b,undefined,{numeric:true}));
      const s=el('select',{class:'in dt-sel','aria-label':'Filter by '+label(c)},el('option',{value:'',text:'All '+label(c).toLowerCase()}),vals.map(v=>el('option',{value:v,text:v})));
      s.addEventListener('change',()=>{if(s.value)S.f[c]=s.value;else delete S.f[c];S.page=1;render()});
      return {c,s};
    });
    const size=el('select',{class:'in dt-sel dt-size','aria-label':'Rows per page'},SIZES.map(n=>el('option',{value:n,text:n?n:'All'})));
    size.value=String(S.size);
    size.addEventListener('change',()=>{S.size=+size.value;S.page=1;save();render()});
    const colBtn=el('button',{type:'button',class:'btn sm dt-colbtn','aria-haspopup':'true','aria-expanded':'false'});
    colBtn.innerHTML='<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16M15 4v16"/></svg>Columns';
    const pop=el('div',{class:'dt-pop',hidden:'',role:'menu'});
    const colWrap=el('div',{class:'dt-colwrap'},colBtn,pop);
    const reset=el('button',{type:'button',class:'btn sm dt-reset',hidden:''},'Clear');
    const bar=el('div',{class:'dt-bar no-print'},sBox,fsel.map(x=>x.s),el('span',{class:'dt-sp'}),el('label',{class:'dt-rows'},'Rows',size),colWrap,reset);
    const info=el('span',{class:'dt-info'}),pager=el('div',{class:'dt-pages',role:'navigation','aria-label':'Pages'});
    const foot=el('div',{class:'dt-foot no-print'},info,pager);
    const empty=el('p',{class:'empty dt-none',hidden:''},'No rows match your search or filter.');
    host.prepend(bar);host.append(empty,foot);

    // column chooser
    function buildPop(){
      pop.textContent='';
      heads.forEach((th,c)=>{
        const cb=el('input',{type:'checkbox'});cb.checked=!S.hid.has(c);
        if(th.hasAttribute('data-lock'))cb.disabled=true;
        cb.addEventListener('change',()=>{
          if(!cb.checked){const vis=heads.length-S.hid.size;if(vis<=1){cb.checked=true;return}S.hid.add(c)}else S.hid.delete(c);
          save();cols();
        });
        pop.append(el('label',{class:'dt-ci'},cb,el('span',{text:label(c)||'#'})));
      });
      const all=el('button',{type:'button',class:'dt-all'},'Show all columns');
      all.addEventListener('click',()=>{S.hid.clear();save();buildPop();cols()});
      pop.append(all);
    }
    function cols(){
      heads.forEach((th,c)=>{
        const off=S.hid.has(c)&&!S.print;
        th.hidden=off;
        rows.forEach(r=>{const td=cell(r,c);if(td)td.hidden=off});
        if(tf)[...tf.rows].forEach(tr=>{const td=tr.cells[c];if(td)td.hidden=off});
      });
      colBtn.classList.toggle('on',S.hid.size>0);
    }
    colBtn.addEventListener('click',()=>{const o2=pop.hidden;closePops();pop.hidden=!o2;colBtn.setAttribute('aria-expanded',String(o2))});
    function closePop(){pop.hidden=true;colBtn.setAttribute('aria-expanded','false')}
    tables.push({closePop,pop,colBtn});

    // sortable headers
    heads.forEach((th,c)=>{
      const b=el('button',{type:'button',class:'dt-sh',title:'Sort by '+label(c)},el('span',{text:th.textContent.trim()}),el('i',{class:'dt-ar','aria-hidden':'true'}));
      th.textContent='';th.append(b);
      b.addEventListener('click',()=>{
        if(S.sc===c){if(S.dir===1)S.dir=-1;else{S.sc=-1;S.dir=1}}else{S.sc=c;S.dir=1}
        S.page=1;save();render();
      });
    });

    search.addEventListener('input',()=>{S.q=search.value.trim().toLowerCase();S.page=1;render()});
    reset.addEventListener('click',()=>{
      S.q='';search.value='';S.f={};fsel.forEach(x=>x.s.value='');S.sc=-1;S.dir=1;S.page=1;save();
      if(o.onReset)o.onReset();render();
    });
    pager.addEventListener('click',e=>{
      const b=e.target.closest('[data-p]');if(!b||b.disabled)return;
      S.page=+b.dataset.p;render();
      const top=host.getBoundingClientRect().top;if(top<0||top>innerHeight*.6)host.scrollIntoView({block:'nearest'});
    });

    function sums(list){
      if(!tf)return;
      $$('[data-sum]',tf).forEach(td=>{
        const c=td.cellIndex;let t=0;list.forEach(r=>{const x=cell(r,c);t+=+(x&&x.dataset.v!=null?x.dataset.v:0)||0});
        const k=td.dataset.sum;
        td.textContent=k==='money'?money(t):k==='pct'?(Math.round(t*10)/10)+'%':Math.round(t).toLocaleString('en-US');
      });
    }
    function pageList(p,n){
      const out=[];const add=x=>out.push(x);
      const set=new Set([1,n,p-1,p,p+1]);let last=0;
      [...set].filter(x=>x>=1&&x<=n).sort((a,b)=>a-b).forEach(x=>{if(x-last>1)add('…');add(x);last=x});
      return out;
    }
    function render(){
      let list=rows.filter(r=>{
        if(S.print)return true;
        if(S.q&&!r.q.includes(S.q))return false;
        for(const c in S.f)if(fval(r,+c)!==S.f[c])return false;
        return o.extra?o.extra(r):true;
      });
      const active=!S.print&&(S.q||Object.keys(S.f).length||(o.active&&o.active()));
      if(!S.print&&S.sc>=0){const c=S.sc,d=S.dir;list.sort((a,b)=>{const x=sval(a,c),y=sval(b,c);const r=typeof x==='number'?x-y:String(x).localeCompare(String(y),undefined,{numeric:true});return (r||a.i-b.i)*d})}
      else list.sort((a,b)=>a.i-b.i);
      const n=list.length,per=(S.print||!S.size)?(n||1):S.size,pages=Math.max(1,Math.ceil(n/per));
      if(S.page>pages)S.page=pages;if(S.page<1)S.page=1;
      const a=(S.page-1)*per,slice=list.slice(a,a+per);
      tb.replaceChildren(...slice.map(r=>r.tr));
      empty.hidden=n>0;
      info.textContent=n?'Showing '+(a+1)+'–'+(a+slice.length)+' of '+n+' row'+(n===1?'':'s')+(n<rows.length?' (filtered from '+rows.length+')':''):'0 rows'+(rows.length?' (of '+rows.length+')':'');
      pager.textContent='';
      if(pages>1){
        const btn=(t,p,cls,dis)=>{const b=el('button',{type:'button',class:'dt-pg'+(cls?' '+cls:''),'data-p':p},t);if(dis)b.disabled=true;return b};
        pager.append(btn('‹',S.page-1,'',S.page===1));
        pageList(S.page,pages).forEach(x=>pager.append(x==='…'?el('span',{class:'dt-gap',text:'…'}):btn(String(x),x,x===S.page?'on':'',false)));
        pager.append(btn('›',S.page+1,'',S.page===pages));
      }
      heads.forEach((th,c)=>{
        const on=!S.print&&S.sc===c;th.classList.toggle('sorted',on);
        th.setAttribute('aria-sort',on?(S.dir===1?'ascending':'descending'):'none');
        const ar=$('.dt-ar',th);if(ar)ar.textContent=on?(S.dir===1?'▲':'▼'):'';
      });
      $$('.dt-fl',tf||document.createElement('i')).forEach(x=>x.textContent=active?' (filtered)':'');
      reset.hidden=!(active||S.sc>=0);
      sums(list);
      if(o.onChange)o.onChange({filtered:list,slice,active});
    }
    buildPop();cols();render();
    return {refresh(){S.page=1;render()},render,print(on){S.print=on;cols();render()},host};
  }
  function closePops(){tables.forEach(t=>t.closePop())}
  document.addEventListener('click',e=>{if(!e.target.closest('.dt-colwrap'))closePops()});
  document.addEventListener('keydown',e=>{if(e.key==='Escape')closePops()});

  // ===== Transactions: status chips, click-to-filter from the other reports, tiles / details view =====
  let st='all';const xf={};
  const XN={pay:'Payment',type:'Order type',cashier:'Cashier',hr:'Hour'};
  const tilesEl=$('#eodTiles'),detsEl=$('#eodDetails'),xbar=$('#eodXf');
  const tmap=new Map($$('#eodTiles [data-id]').map(t=>[t.dataset.id,t]));
  const cnt=$('#eodCount'),cntL=$('#eodCountL'),ps=$('#eodPaidSum'),vs=$('#eodVoidSum');
  const xtop=$('#eodXfTop');
  const txHost=$('[data-dt="tx"]');
  const tx=txHost&&DT(txHost,{
    extra(r){
      const d=r.tr.dataset;
      if(st!=='all'&&d.st!==st)return false;
      if(xf.pay&&!(d.pay||'').split('|').includes(xf.pay.v))return false;
      if(xf.type&&d.type!==xf.type.v)return false;
      if(xf.cashier&&d.cashier!==xf.cashier.v)return false;
      if(xf.hr&&d.hr!==xf.hr.v)return false;
      return true;
    },
    active:()=>st!=='all'||Object.keys(xf).length>0,
    onReset(){st='all';Object.keys(xf).forEach(k=>delete xf[k]);syncSt();syncX()},
    onChange({filtered,slice}){
      let paid=0,vd=0;
      filtered.forEach(r=>{const a=+r.tr.dataset.amt||0;if(r.tr.dataset.st==='void')vd+=a;else paid+=a});
      if(cnt){cnt.textContent=filtered.length;cntL.textContent='transaction'+(filtered.length===1?'':'s')}if(typeof renderTop==='function')renderTop();
      if(ps)ps.textContent=money(paid);if(vs)vs.textContent=money(vd);
      if(tilesEl){tmap.forEach(t=>t.hidden=true);slice.forEach(r=>{const t=tmap.get(r.tr.dataset.id);if(t){t.hidden=false;tilesEl.append(t)}})}
    }
  });
  function renderTop(){
    if(!xtop)return;
    xtop.textContent='';
    const items=Object.keys(xf).map(k=>[k,XN[k]+': '+xf[k].l]);
    if(st!=='all')items.unshift(['status','Status: '+(st==='void'?'Void':'Paid')]);
    xtop.hidden=!items.length;if(!items.length)return;
    items.forEach(([k,t])=>xtop.append(el('button',{type:'button',class:'xf-chip','data-xclear':k,title:'Remove this filter'},t,el('i',{text:'×','aria-hidden':'true'}))));
    xtop.append(el('button',{type:'button',class:'xf-view','data-go':'sec-tx'},'View '+(cnt?cnt.textContent:'')+' transactions ›'));
  }
  function syncSt(){$$('[data-hf]').forEach(b=>b.classList.toggle('on',b.dataset.hf===st))}
  function syncX(){
    renderTop();
    if(xbar){
      xbar.textContent='';
      const ks=Object.keys(xf);xbar.hidden=!ks.length;
      if(ks.length){
        xbar.append(el('span',{class:'xf-t',text:'Filtered by'}));
        ks.forEach(k=>{const b=el('button',{type:'button',class:'xf-chip','data-xclear':k,title:'Remove this filter'},el('b',{text:XN[k]+': '}),xf[k].l,el('i',{text:'×','aria-hidden':'true'}));xbar.append(b)});
        xbar.append(el('button',{type:'button',class:'xf-all','data-xclear':'*'},'Clear all'));
      }
    }
    $$('[data-xf]').forEach(n=>{const on=!!xf[n.dataset.xf]&&xf[n.dataset.xf].v===n.dataset.xv;n.classList.toggle('xon',on);n.setAttribute('aria-pressed',on)});
  }
  function setStatus(s){st=st===s&&s!=='all'?'all':s;syncSt();syncX();if(tx)tx.refresh()}
  function setX(k,v,l){
    if(xf[k]&&xf[k].v===v)delete xf[k];else xf[k]={v,l};
    syncX();if(tx)tx.refresh();
  }
  const scroller=$('.content')||document.scrollingElement;
  function goTo(id){const t=document.getElementById(id);if(t)t.scrollIntoView({block:'start'})}
  document.addEventListener('click',e=>{
    const x=e.target.closest('[data-xclear]');
    if(x){const k=x.dataset.xclear;if(k==='*'){Object.keys(xf).forEach(z=>delete xf[z]);st='all';syncSt()}else if(k==='status'){st='all';syncSt()}else delete xf[k];syncX();if(tx)tx.refresh();return}
    const go=e.target.closest('[data-go]');
    if(go){goTo(go.dataset.go);return}
    const hf=e.target.closest('[data-hf]');
    if(hf){st=hf.dataset.hf;syncSt();syncX();if(tx)tx.refresh();return}
    const sg=e.target.closest('[data-status]');
    if(sg){setStatus(sg.dataset.status);return}
    const n=e.target.closest('[data-xf]');
    if(n&&!n.disabled){setX(n.dataset.xf,n.dataset.xv,n.dataset.xl||n.dataset.xv);if(e.detail>0&&n.blur)n.blur()}
  });
  document.addEventListener('keydown',e=>{
    if(e.key!=='Enter'&&e.key!==' ')return;
    const n=e.target.closest('tr[data-xf],.stat[data-status]');if(n&&n===e.target){e.preventDefault();n.click()}
  });
  $$('tr[data-xf]').forEach(r=>{r.tabIndex=0;r.setAttribute('role','button')});

  // Tiles / Details view (shares the register's saved view)
  const vw=$('#eodView');
  let view='tiles';try{if(localStorage.getItem('pos_hist_view')==='details')view='details'}catch(x){}
  function applyView(){
    if(tilesEl)tilesEl.hidden=view!=='tiles';if(detsEl)detsEl.hidden=view!=='details';
    if(vw)$$('[data-hv]',vw).forEach(b=>{const on=b.dataset.hv===view;b.classList.toggle('on',on);b.setAttribute('aria-pressed',on)});
    const cb=txHost&&$('.dt-colwrap',txHost);if(cb)cb.hidden=view!=='details';
  }
  if(vw)vw.addEventListener('click',e=>{
    const b=e.target.closest('[data-hv]');if(!b)return;
    view=b.dataset.hv==='details'?'details':'tiles';try{localStorage.setItem('pos_hist_view',view)}catch(x){}applyView();
  });
  applyView();syncSt();

  // Every other report table
  const others={};
  $$('[data-dt]').forEach(h=>{const n=h.dataset.dt;if(n!=='tx')others[n]=DT(h)});

  // End of Shift (X Reading) / End of Day report: preview, then print only the report paper
  const rb=$('#rptBody'),rt=$('#rptTitle');
  function fillCash(){
    const ci=$('#cashCount');if(!rb)return;
    const c=$('[data-rp="counted"]',rb),v=$('[data-rp="var"]',rb);if(!c||!v)return;
    if(!ci||ci.value===''){c.textContent='__________';v.textContent='__________';return}
    const cur=v.dataset.cur||'',f=n=>cur+Math.abs(n).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
    const d=Math.round(((+ci.value||0)-(+v.dataset.exp||0))*100)/100;
    c.textContent=f(+ci.value||0);v.textContent=d===0?f(0)+' (balanced)':(d>0?'+':'-')+f(d)+(d>0?' (over)':' (short)');
  }
  // shrink the receipt just enough to show all of it on screen (no inner scrolling)
  function fitRpt(){
    const pp=rb&&$('.rp-paper',rb);if(!pp)return;
    pp.style.zoom='1';
    const h=pp.offsetHeight||1,avail=innerHeight-24-76;
    pp.style.zoom=String(Math.max(.55,Math.min(1,avail/h)));
  }
  window.addEventListener('resize',()=>{const m=$('#rptModal');if(m&&m.classList.contains('open'))fitRpt()});
  const rm=$('#rptModal');
  if(rm)rm.addEventListener('mousedown',e=>{if(e.target===rm)rm.classList.remove('open')});
  $$('[data-rpt]').forEach(b=>b.addEventListener('click',()=>{
    const t=$(b.dataset.rpt==='day'?'#tplDay':'#tplShift');if(!t||!rb)return;
    rb.textContent='';rb.append(t.content.cloneNode(true));
    const isDay=b.dataset.rpt==='day';rt.textContent=isDay?'End of Day · Z Reading':'End of Shift · X Reading';
    const pb=$('#rptPrintBtn'),pr2=$('#rptProceedBtn');
    if(pb)pb.hidden=isDay;                       // End of Day: Cancel + Proceed EOD only
    if(pr2)pr2.textContent=isDay?'Proceed EOD':'Proceed End my shift';
    fillCash();openModal('rptModal');fitRpt();
  }));
  // Print the report. "Proceed" prints it too, then signs out (End my shift / close the day).
  let proceed=false;
  function printRpt(){
    let box=$('#rptPrint');if(!box){box=el('div',{id:'rptPrint'});document.body.append(box)}
    box.innerHTML=rb.innerHTML;const bp=$('.rp-paper',box);if(bp)bp.style.zoom='';
    document.body.classList.add('rpt-print');
    setTimeout(()=>window.print(),30);
  }
  const rp=$('#rptPrintBtn');if(rp)rp.addEventListener('click',()=>{proceed=false;printRpt()});
  const rg=$('#rptProceedBtn');
  if(rg)rg.addEventListener('click',async()=>{
    const held=+((wrap&&wrap.dataset.held)||0);
    if(held>0&&!await asasConfirm({title:'Unsettled orders',text:held+' open / held order'+(held===1?' is':'s are')+' not settled yet.',note:'Proceed anyway?',yes:'Proceed anyway'}))return;
    proceed=true;printRpt();
  });
  window.addEventListener('afterprint',()=>{
    const was=document.body.classList.contains('rpt-print');
    document.body.classList.remove('rpt-print');
    if(was&&proceed){proceed=false;location.href='logout.php'}
  });

  // Print everything: all rows, all columns, details table, no filters
  window.addEventListener('beforeprint',()=>{if(document.body.classList.contains('rpt-print'))return;if(tilesEl)tilesEl.hidden=true;if(detsEl)detsEl.hidden=false;if(tx)tx.print(true);Object.values(others).forEach(t=>t&&t.print(true))});
  window.addEventListener('afterprint',()=>{if(document.body.classList.contains('rpt-print'))return;if(tx)tx.print(false);Object.values(others).forEach(t=>t&&t.print(false));applyView()});
  const pr=$('#eodPrint');if(pr)pr.addEventListener('click',()=>window.print());

  // Section jump bar: click to scroll, highlights the report you are looking at
  const nav=$('#eodNav');
  if(nav){
    nav.addEventListener('click',e=>{const a=e.target.closest('[data-sec]');if(!a)return;e.preventDefault();goTo(a.dataset.sec)});
    const links=new Map($$('[data-sec]',nav).map(a=>[a.dataset.sec,a]));
    const secs=[...links.keys()].map(id=>document.getElementById(id)).filter(Boolean);
    const mark=id=>links.forEach((a,k)=>{a.classList.toggle('on',k===id);if(k===id&&a.scrollIntoView)a.scrollIntoView({block:'nearest',inline:'nearest'})});
    if('IntersectionObserver' in window){
      const vis=new Map();
      const io=new IntersectionObserver(es=>{
        es.forEach(en=>vis.set(en.target.id,en.isIntersecting?en.boundingClientRect.top:null));
        const cur=[...vis.entries()].filter(([,t])=>t!==null).sort((a,b)=>Math.abs(a[1])-Math.abs(b[1]))[0];
        if(cur)mark(cur[0]);
      },{root:scroller===document.scrollingElement?null:scroller,rootMargin:'-10% 0px -60% 0px',threshold:0});
      secs.forEach(s=>io.observe(s));
    }
    if(secs[0])mark(secs[0].id);
  }

  // Cash drawer: over / short + bills and coins counter (nothing is saved)
  const inp=$('#cashCount'),out=$('#cashVar'),lbl=$('#cashLbl'),box=$('#cashBox');
  if(!inp||!out)return;
  const fmt=n=>out.dataset.cur+Math.abs(n).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
  function draw(){
    box.classList.remove('ok','over','short');
    if(inp.value===''){out.textContent='-';lbl.textContent='Over / short';return}
    const d=Math.round(((+inp.value||0)-(+out.dataset.exp||0))*100)/100;
    lbl.textContent=d===0?'Balanced':d>0?'Over':'Short';
    box.classList.add(d===0?'ok':d>0?'over':'short');
    out.textContent=d===0?fmt(0):(d>0?'+':'-')+fmt(d);
  }
  inp.addEventListener('input',draw);
  const dens=$$('#cashDenoms [data-d]');
  dens.forEach(i=>i.addEventListener('input',()=>{
    let t=0,any=false;
    dens.forEach(x=>{if(x.value!==''){any=true;t+=Math.max(0,Math.floor(+x.value||0))*(+x.dataset.d)}});
    inp.value=any?(Math.round(t*100)/100).toFixed(2):'';draw();
  }));
  const rs=$('#cashReset');
  if(rs)rs.addEventListener('click',()=>{dens.forEach(x=>x.value='');inp.value='';draw();inp.focus()});
})();

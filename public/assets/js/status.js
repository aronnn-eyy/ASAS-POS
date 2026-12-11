(()=>{'use strict';
// Sign-in screen status: live date/time (server clock) + online/offline indicator.
const $=s=>document.querySelector(s),
  bar=$('#posStatus'),net=$('#netState'),hint=$('#netHint'),
  tEl=$('#clockTime'),dEl=$('#clockDate'),root=document.documentElement;
// Error pop-up (e.g. "Wrong PIN."): floats over the screen, closes itself, click to dismiss
const fl=$('.flash.err');
if(fl){const close=()=>{fl.classList.add('out');setTimeout(()=>fl.remove(),300)};setTimeout(close,4500);fl.addEventListener('click',close);fl.title='Click to close'}
if(!tEl||!dEl)return;
const tz=tEl.dataset.tz||'Asia/Manila';
let offset=(+tEl.dataset.now||Date.now())-Date.now(); // server time minus device time
let fmtT,fmtD;
try{
  fmtT=new Intl.DateTimeFormat('en-PH',{timeZone:tz,hour:'numeric',minute:'2-digit',second:'2-digit',hour12:true});
  fmtD=new Intl.DateTimeFormat('en-PH',{timeZone:tz,weekday:'long',year:'numeric',month:'short',day:'numeric'});
}catch(_){fmtT=fmtD=null} // unknown zone: keep the server-rendered text
let lastT='',lastD='';
const tick=()=>{
  if(!fmtT)return;
  const d=new Date(Date.now()+offset),t=fmtT.format(d).toUpperCase().replace(/\s/g,' '),s=fmtD.format(d);
  if(t!==lastT){tEl.textContent=lastT=t}
  if(s!==lastD){dEl.textContent=lastD=s}
};
setInterval(tick,250);tick();

// ---- online / offline -------------------------------------------------
let serverUp=true;
const paint=()=>{
  const devOn=navigator.onLine!==false,online=devOn&&serverUp;
  net.dataset.state=online?'online':'offline';
  net.querySelector('b').textContent=online?'Online':'Offline';
  root.dataset.server=serverUp?'up':'down';
  hint.textContent=!serverUp?'Cannot reach the POS server. Check the connection, then try again.'
    :!devOn?'No internet connection. The POS server is still reachable.':'';
  hint.hidden=!hint.textContent;
};
const ping=async()=>{
  const ctl=new AbortController(),to=setTimeout(()=>ctl.abort(),4000),t0=Date.now();
  try{
    const r=await fetch('ping.php?_='+t0,{cache:'no-store',signal:ctl.signal,credentials:'omit'});
    if(!r.ok)throw 0;
    const j=await r.json(),t1=Date.now();
    if(j&&j.t){offset=j.t-(t0+(t1-t0)/2);tick()} // resync to the server clock, minus half the round trip
    serverUp=true;
  }catch(_){serverUp=false}
  clearTimeout(to);paint();
};
addEventListener('online',ping);addEventListener('offline',()=>{paint();ping()});
document.addEventListener('visibilitychange',()=>{if(!document.hidden)ping()});
setInterval(ping,10000);paint();ping();
})();

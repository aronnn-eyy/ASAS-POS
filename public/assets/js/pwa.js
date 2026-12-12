(()=>{'use strict';
/* ASAS POS - PWA helper (loaded on every page)
   - registers the service worker (sw.js) and offers "Update" when a new version is ready
   - "Install app" button on the sign-in screen (Chrome / Edge / Brave / Android) and an Add-to-Home-Screen hint on iOS
   - live connection banner on signed-in pages (server heartbeat via ping.php)
   - optional "keep screen awake" for till tablets
   - small window.asasPWA API used by Settings > App (PWA)                                              */
if(window.__asasPWA)return;

const $=(s,r=document)=>r.querySelector(s);
const ls={get(k){try{return localStorage.getItem(k)}catch(_){return null}},set(k,v){try{localStorage.setItem(k,v)}catch(_){}},del(k){try{localStorage.removeItem(k)}catch(_){}}};
const isLogin=!!$('#netState');                                   // the sign-in screen has its own status chip
const standalone=()=>matchMedia('(display-mode: standalone)').matches||matchMedia('(display-mode: minimal-ui)').matches||navigator.standalone===true;
const isIOS=/iphone|ipad|ipod/i.test(navigator.userAgent)||(navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1);
const root=document.documentElement;
root.dataset.display=standalone()?'standalone':'browser';

/* ---------- styles (injected so no page needs another stylesheet) ---------- */
const st=document.createElement('style');
st.textContent=`
.pwa-stack{position:fixed;top:max(10px,env(safe-area-inset-top));left:50%;transform:translateX(-50%);z-index:2147483000;display:flex;flex-direction:column;gap:8px;align-items:center;pointer-events:none;width:max-content;max-width:calc(100vw - 20px)}
.pwa-pill{pointer-events:auto;display:flex;align-items:center;gap:12px;padding:9px 12px 9px 16px;border-radius:999px;font:600 14px/1.2 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#fff;background:#23272e;box-shadow:0 10px 30px rgba(0,0,0,.28);animation:pwaIn .25s ease-out}
.pwa-pill i{width:9px;height:9px;border-radius:50%;background:#ff5d5d;flex:none;animation:pwaPulse 1.4s infinite}
.pwa-pill.ok i{background:#32d583;animation:none}
.pwa-pill.upd i{background:#2e90fa;animation:none}
.pwa-pill button{font:inherit;font-weight:800;border:0;border-radius:999px;padding:7px 14px;cursor:pointer;background:#0a7fe0;color:#fff}
.pwa-pill button.ghost{background:transparent;color:#cdd5e0;padding:7px 8px}
@keyframes pwaIn{from{opacity:0;transform:translateY(-8px)}}
@keyframes pwaPulse{50%{opacity:.25}}
.pwa-install{position:fixed;top:max(16px,env(safe-area-inset-top));left:16px;z-index:50;display:none;align-items:center;gap:10px;padding:9px 16px 9px 10px;border:1px solid rgba(10,127,224,.35);border-radius:999px;background:#fff;color:#0a5fb0;font:700 14px/1 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;cursor:pointer;box-shadow:0 6px 20px rgba(10,80,160,.14)}
.pwa-install img{width:28px;height:28px;border-radius:8px}
.pwa-install.show{display:inline-flex}
.pwa-install .x{margin-left:4px;color:#7a8799;font-weight:800;padding:0 4px}
.pwa-sheet{position:fixed;inset:0;z-index:2147483001;display:grid;place-items:center;background:rgba(10,15,25,.55);padding:20px}
.pwa-sheet>div{width:min(400px,100%);background:#fff;color:#1b2430;border-radius:18px;padding:24px;font:15px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;box-shadow:0 24px 60px rgba(0,0,0,.35)}
.pwa-sheet h3{margin:0 0 8px;font-size:19px}.pwa-sheet ol{margin:0 0 18px;padding-left:20px}
.pwa-sheet button{font:inherit;font-weight:800;border:0;border-radius:12px;padding:11px 22px;background:#0a7fe0;color:#fff;cursor:pointer;width:100%}
html[data-theme=dark] .pwa-install{background:#1c222b;color:#7cc0ff;border-color:rgba(124,192,255,.35)}
@media (display-mode:standalone){html,body{overscroll-behavior:none}}
`;
document.head.appendChild(st);

const stack=document.createElement('div');stack.className='pwa-stack';stack.setAttribute('aria-live','polite');
document.body.appendChild(stack);
const pill=(cls,text,actions)=>{
  const d=document.createElement('div');d.className='pwa-pill '+(cls||'');
  d.innerHTML='<i aria-hidden="true"></i><span></span>';d.querySelector('span').textContent=text;
  (actions||[]).forEach(a=>{const b=document.createElement('button');b.type='button';b.textContent=a[0];if(a[2])b.className=a[2];b.addEventListener('click',a[1]);d.appendChild(b)});
  stack.appendChild(d);return d;
};

/* ---------- service worker + updates ---------- */
const listeners=new Set(),state={sw:'unsupported',version:'',updateReady:false,online:navigator.onLine!==false,serverUp:true};
const emit=()=>listeners.forEach(f=>{try{f(state)}catch(_){}});
let reg=null,updPill=null,reloading=false,wantReload=false;

const askUpdate=w=>{
  if(!w||updPill)return;
  state.updateReady=true;emit();
  updPill=pill('upd','A new version of ASAS POS is ready.',[
    ['Update',()=>{wantReload=true;w.postMessage({type:'SKIP_WAITING'})}],
    ['Later',()=>{updPill.remove();updPill=null},'ghost']
  ]);
};
const wire=r=>{
  reg=r;state.sw=r.active?'active':'installing';emit();
  if(r.waiting&&navigator.serviceWorker.controller)askUpdate(r.waiting);
  r.addEventListener('updatefound',()=>{
    const n=r.installing;if(!n)return;
    n.addEventListener('statechange',()=>{
      if(n.state==='installed'&&navigator.serviceWorker.controller)askUpdate(n);
      if(n.state==='activated'){state.sw='active';emit()}
    });
  });
};
const askVersion=()=>{const c=navigator.serviceWorker.controller;if(c)c.postMessage({type:'GET_VERSION'})};

if('serviceWorker' in navigator&&(window.isSecureContext||location.hostname==='localhost')){
  navigator.serviceWorker.addEventListener('controllerchange',()=>{if(!wantReload||reloading)return;reloading=true;location.reload()}); // first install also fires this: no reload then
  navigator.serviceWorker.addEventListener('message',e=>{
    const d=e.data||{};
    if(d.type==='VERSION'){state.version=d.version;emit()}
  });
  addEventListener('load',()=>{
    navigator.serviceWorker.register('sw.js',{scope:'./',updateViaCache:'none'}).then(r=>{wire(r);askVersion();
      navigator.serviceWorker.ready.then(()=>{state.sw='active';askVersion();emit()});
      // look for a new version every 30 min and when the app comes back to the front (max once / 5 min)
      let t=0;const chk=()=>{if(Date.now()-t<3e5)return;t=Date.now();r.update().catch(()=>{})};
      setInterval(()=>{t=0;chk()},18e5);
      document.addEventListener('visibilitychange',()=>{if(!document.hidden)chk()});
    }).catch(()=>{state.sw='failed';emit()});
  });
}else{state.sw='unsupported'}

/* ---------- install ---------- */
let bip=null;
const loginBtn=(()=>{
  if(!isLogin)return null;
  const b=document.createElement('button');b.type='button';b.className='pwa-install';b.setAttribute('aria-label','Install ASAS POS app');
  b.innerHTML='<img src="assets/img/icons/icon-96.png" alt=""><span>Install ASAS POS</span><span class="x" role="button" aria-label="Hide" title="Hide for a week">&times;</span>';
  document.body.appendChild(b);
  b.addEventListener('click',e=>{
    if(e.target.classList.contains('x')){ls.set('pwa_hide',String(Date.now()));b.classList.remove('show');return}
    install();
  });
  return b;
})();
const hidden=()=>Date.now()-(+ls.get('pwa_hide')||0)<6048e5;
const showInstall=()=>{
  if(loginBtn&&!standalone()&&!hidden()&&(bip||isIOS))loginBtn.classList.add('show');
  emit();
};
addEventListener('beforeinstallprompt',e=>{e.preventDefault();bip=e;showInstall()});
addEventListener('appinstalled',()=>{bip=null;if(loginBtn)loginBtn.classList.remove('show');root.dataset.display='standalone';emit()});
if(isIOS)addEventListener('load',showInstall);

const iosHelp=()=>{
  const s=document.createElement('div');s.className='pwa-sheet';
  s.innerHTML='<div role="dialog" aria-modal="true"><h3>Add ASAS POS to your Home Screen</h3><ol><li>Tap the <b>Share</b> button in Safari.</li><li>Choose <b>Add to Home Screen</b>.</li><li>Tap <b>Add</b>. The ASAS logo appears as the app icon.</li></ol><button type="button">Got it</button></div>';
  s.addEventListener('click',e=>{if(e.target===s||e.target.tagName==='BUTTON')s.remove()});
  document.body.appendChild(s);
};
const install=async()=>{
  if(bip){const p=bip;bip=null;p.prompt();try{await p.userChoice}catch(_){}if(loginBtn)loginBtn.classList.remove('show');emit();return true}
  if(isIOS&&!standalone()){iosHelp();return true}
  return false;
};

/* ---------- connection banner (signed-in pages) ---------- */
let netPill=null,okTimer=0;
const paintNet=()=>{
  const up=state.online&&state.serverUp;
  if(isLogin){emit();return}
  if(!up){
    clearTimeout(okTimer);
    if(!netPill||!netPill.isConnected)netPill=pill('','');
    netPill.className='pwa-pill';
    netPill.querySelector('span').textContent=state.online?'Cannot reach the POS server. Sales cannot be saved until it is back.':'No connection. Sales cannot be saved until it is back.';
  }else if(netPill&&netPill.isConnected&&!netPill.classList.contains('ok')){
    netPill.className='pwa-pill ok';netPill.querySelector('span').textContent='Back online';
    okTimer=setTimeout(()=>{netPill&&netPill.remove();netPill=null},2500);
  }
  emit();
};
const beat=async()=>{
  if(document.hidden)return;
  const ctl=new AbortController(),to=setTimeout(()=>ctl.abort(),4000);
  try{const r=await fetch('ping.php?_='+Date.now(),{cache:'no-store',signal:ctl.signal,credentials:'omit'});state.serverUp=r.ok}catch(_){state.serverUp=false}
  clearTimeout(to);paintNet();
};
addEventListener('online',()=>{state.online=true;beat()});
addEventListener('offline',()=>{state.online=false;paintNet();beat()});
document.addEventListener('visibilitychange',()=>{if(!document.hidden)beat()});
if(!isLogin){setInterval(beat,15000);setTimeout(beat,3000)}

/* ---------- keep screen awake (optional, per device) ---------- */
let lock=null;
const wantWake=()=>ls.get('pwa_wake')==='1';
const wake=async()=>{
  if(!wantWake()||!('wakeLock' in navigator)||document.hidden||lock)return;
  try{lock=await navigator.wakeLock.request('screen');lock.addEventListener('release',()=>{lock=null})}catch(_){lock=null}
};
const setWake=on=>{
  if(on)ls.set('pwa_wake','1');else{ls.del('pwa_wake');if(lock){lock.release().catch(()=>{});lock=null}}
  if(on)wake();emit();
};
document.addEventListener('visibilitychange',()=>{if(!document.hidden)wake()});
wake();

/* ---------- public API (Settings > App (PWA)) ---------- */
window.asasPWA=window.__asasPWA={
  state,install,setWake,
  canInstall:()=>!!bip||(isIOS&&!standalone()),
  installed:()=>standalone(),
  wakeSupported:()=>'wakeLock' in navigator,
  wakeOn:wantWake,
  onChange:f=>{listeners.add(f);return()=>listeners.delete(f)},
  checkUpdate:async()=>{if(!reg)return false;try{await reg.update()}catch(_){}if(reg.waiting){askUpdate(reg.waiting);return true}return false},
  clearCaches:()=>new Promise(res=>{
    const c=navigator.serviceWorker&&navigator.serviceWorker.controller;
    if(!c){res(false);return}
    const h=e=>{if((e.data||{}).type==='CACHES_CLEARED'){navigator.serviceWorker.removeEventListener('message',h);res(true)}};
    navigator.serviceWorker.addEventListener('message',h);c.postMessage({type:'CLEAR_CACHES'});setTimeout(()=>res(false),4000);
  })
};
})();

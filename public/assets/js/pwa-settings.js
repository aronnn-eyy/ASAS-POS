(()=>{'use strict';
// Settings > App (PWA): shows this device's install / offline-engine / connection state and offers the controls.
const $=s=>document.querySelector(s),P=window.asasPWA;
if(!$('#pwaPanel')||!P)return;
const els={inst:$('#pwaInstalled'),sw:$('#pwaSw'),net:$('#pwaNet'),wake:$('#pwaWake'),btnI:$('#pwaInstall'),btnC:$('#pwaClear'),btnU:$('#pwaCheck')};
const paint=()=>{
  const s=P.state;
  els.inst.textContent=P.installed()?'Installed (running as an app)':(P.canInstall()?'Not installed yet':'Running in the browser');
  els.sw.textContent=({active:'Ready'+(s.version?' · '+s.version:''),installing:'Starting…',failed:'Could not start',unsupported:'Not available here (needs HTTPS or localhost)'})[s.sw]||s.sw;
  els.net.textContent=!s.online?'Device offline':(s.serverUp?'Connected to POS server':'POS server unreachable');
  els.btnI.hidden=!P.canInstall()||P.installed();
  const w=P.wakeOn();els.wake.textContent=w?'On':'Off';els.wake.setAttribute('aria-pressed',w?'true':'false');
  els.wake.disabled=!P.wakeSupported();els.wake.title=P.wakeSupported()?'':'This browser cannot keep the screen awake';
};
P.onChange(paint);paint();
els.wake.addEventListener('click',()=>{P.setWake(!P.wakeOn());paint()});
els.btnI.addEventListener('click',()=>P.install());
els.btnU.addEventListener('click',async()=>{els.btnU.disabled=true;const found=await P.checkUpdate();els.btnU.disabled=false;if(!found&&window.toast)toast('You already have the latest version.','ok')});
els.btnC.addEventListener('click',async()=>{
  const ok=window.asasConfirm?await asasConfirm({title:'Clear app cache?',text:'Saved app files on this device are removed and downloaded again. Sales and settings are not affected.',yes:'Clear cache'}):true;
  if(!ok)return;
  const done=await P.clearCaches();
  if(window.toast)toast(done?'App cache cleared. Reloading…':'Nothing to clear.',done?'ok':'info');
  if(done)setTimeout(()=>location.reload(),700);
});
})();

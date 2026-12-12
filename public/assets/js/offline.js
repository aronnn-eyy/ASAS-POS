(()=>{'use strict';
// Offline page: checks the POS server every few seconds and goes back to the register the moment it answers.
const $=s=>document.querySelector(s),st=$('#state'),tx=$('#stateText'),btn=$('#retry'),last=$('#last');
let busy=false;
const check=async(manual)=>{
  if(busy)return;busy=true;btn.disabled=true;
  const ctl=new AbortController(),to=setTimeout(()=>ctl.abort(),4000);
  try{
    const r=await fetch('ping.php?_='+Date.now(),{cache:'no-store',signal:ctl.signal,credentials:'omit'});
    if(!r.ok)throw 0;
    st.classList.add('up');tx.textContent='Server is back, reconnecting…';
    setTimeout(()=>{location.replace('pos.php?source=reconnect')},500);return;
  }catch(_){
    st.classList.remove('up');tx.textContent='POS server unreachable';
    last.textContent='Last checked '+new Date().toLocaleTimeString('en-PH',{hour:'numeric',minute:'2-digit',second:'2-digit'})+(manual?'':' · retrying automatically');
  }finally{clearTimeout(to);busy=false;btn.disabled=false}
};
btn.addEventListener('click',()=>check(true));
addEventListener('online',()=>check(false));
document.addEventListener('visibilitychange',()=>{if(!document.hidden)check(false)});
setInterval(()=>check(false),5000);check(false);
// no copy / select on this screen either (matches the rest of the POS)
['copy','cut','paste','contextmenu'].forEach(t=>document.addEventListener(t,e=>e.preventDefault()));
})();

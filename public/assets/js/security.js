(()=>{'use strict';
const box=document.getElementById('probes');if(!box)return;
const rows=[...box.querySelectorAll('tr[data-path]')],sum=document.getElementById('probeSummary');
const set=(tr,cls,txt)=>{const p=tr.querySelector('.pill');p.className='pill '+cls;p.textContent=txt};
let bad=0,warn=0;
Promise.all(rows.map(async tr=>{
  const path=tr.dataset.path;
  try{
    // credentials:'omit' = an anonymous visitor, exactly what an attacker would be.
    const r=await fetch(path,{credentials:'omit',cache:'no-store',redirect:'manual'});
    if(r.type==='opaqueredirect'){set(tr,'ok','Redirected');return}
    if(tr.dataset.kind==='listing'){
      const t=r.ok?await r.text():'';
      if(/<title>Index of|Directory listing for/i.test(t)){bad++;set(tr,'bad','Listing visible')}else set(tr,'ok','Not listed');
    }else if(r.status===200){bad++;set(tr,'bad','EXPOSED (HTTP 200)')}
    else set(tr,'ok','Blocked (HTTP '+r.status+')');
  }catch(e){warn++;set(tr,'warn','Could not test')}
})).then(()=>{
  sum.textContent=bad?bad+' path(s) can be opened from the browser. Use "Repair folder guards", then make sure Apache allows .htaccess (AllowOverride All).'
    :warn?'Some paths could not be tested.':'All private paths are blocked.';
  sum.style.fontWeight='600';
});
})();

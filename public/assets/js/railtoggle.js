(()=>{'use strict';
/* Register: centre tab on the edge of the action rail (Discount, Payment, ... Void) that hides / shows the rail.
   Hidden: the rail column collapses to 0 and the item grid takes its space. The choice is remembered on this device.
   Only used on wide screens (>=1280px); below that the rail is docked in the cart panel and the tab is not shown. */
const pos=document.querySelector('.pos'),rail=document.getElementById('actRail'),tab=document.getElementById('railTab');
if(!pos||!rail||!tab)return;
const KEY='pos_rail_hidden',mq=matchMedia('(min-width:1280px)');
const get=()=>{try{return localStorage.getItem(KEY)==='1'}catch(_){return false}};
let off=get(),animTimer=0;

function cols(){                         // current track sizes in px, read with our override removed
  pos.style.removeProperty('grid-template-columns');
  return getComputedStyle(pos).gridTemplateColumns.split(' ').map(parseFloat);
}
function layout(animate){
  const wide=mq.matches&&!document.body.classList.contains('bill-docked');
  tab.hidden=!wide;
  document.body.classList.toggle('rail-off',wide&&off);
  tab.setAttribute('aria-expanded',off?'false':'true');
  const t=off?'Show actions':'Hide actions';tab.title=t;tab.setAttribute('aria-label',t+' (register)');
  tab.classList.toggle('is-off',off);
  if(animate){pos.classList.add('rail-anim');clearTimeout(animTimer);animTimer=setTimeout(()=>{pos.classList.remove('rail-anim');place()},320)}
  const c=cols();
  if(wide&&off&&c.length===4&&c.every(Number.isFinite)){
    pos.style.setProperty('grid-template-columns',c[0]+'px 0px '+(c[1]+c[2])+'px '+c[3]+'px','important');
  }
  place();
}
function place(){                        // keep the tab on the rail's right edge, centred vertically by CSS
  const pr=pos.getBoundingClientRect(),rr=rail.getBoundingClientRect();
  tab.style.left=Math.round(rr.right-pr.left-(off?0:1))+'px';
}
tab.addEventListener('click',()=>{
  off=!off;try{localStorage.setItem(KEY,off?'1':'0')}catch(_){}
  if(off){const sp=document.getElementById('splitPop');if(sp)sp.hidden=true}   // close an open Split flyout
  layout(true);
});
addEventListener('resize',()=>layout(false));
addEventListener('load',()=>layout(false));
(mq.addEventListener?mq.addEventListener('change',()=>layout(false)):mq.addListener(()=>layout(false)));
let wasDocked=document.body.classList.contains('bill-docked');
new MutationObserver(()=>{const d=document.body.classList.contains('bill-docked');if(d!==wasDocked){wasDocked=d;layout(false)}}).observe(document.body,{attributes:true,attributeFilter:['class']});   // only when the rail is docked / undocked
if(window.ResizeObserver)new ResizeObserver(place).observe(rail);
layout(false);
})();

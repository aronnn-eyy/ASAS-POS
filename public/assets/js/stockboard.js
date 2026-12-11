// Sign-in stock list: shows 8 items and slides up one item at a time.
(()=>{'use strict';
const track=document.querySelector('.sb-track');if(!track)return;
if(window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches)return;
const rows=track.children,total=rows.length/2;          // list is rendered twice for a seamless loop
const VISIBLE=8;
if(total<=VISIBLE)return;
const STEP_MS=2600,SLIDE_MS=650;
let i=0;
const h=()=>rows[0].offsetHeight;
setInterval(()=>{
  i++;
  track.style.transition='transform '+SLIDE_MS+'ms ease';
  track.style.transform='translateY('+(-i*h())+'px)';
  if(i>=total){
    setTimeout(()=>{track.style.transition='none';track.style.transform='translateY(0)';i=0},SLIDE_MS+30);
  }
},STEP_MS);
})();

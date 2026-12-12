(()=>{
const hero=document.querySelector('.hero');
if(hero){
const lamp=hero.querySelector('.lamp');
// braises de lanternes (canvas)
const cv=hero.querySelector('canvas'),cx=cv.getContext('2d');let W,H,P=[];
const rs=()=>{W=cv.width=hero.clientWidth*devicePixelRatio;H=cv.height=hero.clientHeight*devicePixelRatio;P=Array.from({length:70},()=>({x:Math.random()*W,y:Math.random()*H,r:(Math.random()*2+.6)*devicePixelRatio,v:Math.random()*.3+.08,a:Math.random()*6.28}))};rs();addEventListener('resize',rs);
const draw=()=>{cx.clearRect(0,0,W,H);for(const p of P){p.y-=p.v*devicePixelRatio;p.a+=.02;p.x+=Math.sin(p.a)*.3;if(p.y<-10){p.y=H+10;p.x=Math.random()*W}
 const g=cx.createRadialGradient(p.x,p.y,0,p.x,p.y,p.r*6);g.addColorStop(0,'rgba(255,214,140,.9)');g.addColorStop(1,'rgba(255,170,60,0)');cx.fillStyle=g;cx.beginPath();cx.arc(p.x,p.y,p.r*6,0,7);cx.fill();}};
if(!M.on){draw();}else{
gsap.ticker.add(draw);
const st={x:innerWidth*.6,y:innerHeight*.42,r:340};
const apply=()=>{hero.style.setProperty('--x',st.x+'px');hero.style.setProperty('--y',st.y+'px');hero.style.setProperty('--r',st.r+'px');gsap.set(lamp,{x:st.x,y:st.y})};
apply();
if(M.FINE){hero.addEventListener('mousemove',e=>{const r=hero.getBoundingClientRect();gsap.to(st,{x:e.clientX-r.left,y:e.clientY-r.top,duration:.9,ease:'power3.out',onUpdate:apply})});
 hero.addEventListener('mousedown',()=>gsap.to(st,{r:520,duration:.8,ease:'expo.out',onUpdate:apply}));hero.addEventListener('mouseup',()=>gsap.to(st,{r:340,duration:1,onUpdate:apply}));}
else{gsap.to(st,{keyframes:[{x:innerWidth*.2,y:innerHeight*.3},{x:innerWidth*.8,y:innerHeight*.5},{x:innerWidth*.5,y:innerHeight*.25}],duration:12,repeat:-1,yoyo:true,ease:'sine.inOut',onUpdate:apply});}
gsap.from(st,{r:0,duration:2.2,ease:'expo.out',delay:.2,onUpdate:apply});
}
}
// travelling horizontal des chambres (desktop)
if(window.M&&M.on&&document.querySelector('.h-track'))ScrollTrigger.matchMedia({'(min-width:901px)':()=>{
 const tr=document.querySelector('.h-track');const dist=()=>tr.scrollWidth-innerWidth;
 const tw=gsap.to(tr,{x:()=>-dist(),ease:'none',scrollTrigger:{trigger:'.rooms',start:'top top',end:()=>'+='+dist(),pin:true,scrub:1,invalidateOnRefresh:true}});
 tr.querySelectorAll('.rc').forEach(c=>ScrollTrigger.create({trigger:c,containerAnimation:tw,start:'left 70%',end:'right 30%',toggleClass:'lit'}));
 tr.querySelectorAll('.rc-im img').forEach(i=>gsap.fromTo(i,{xPercent:-8},{xPercent:8,ease:'none',scrollTrigger:{trigger:i,containerAnimation:tw,start:'left right',end:'right left',scrub:true}}));
}});
// photo collante des expériences
if(window.M&&M.on){const sims=[...document.querySelectorAll('.stick img')];
document.querySelectorAll('.exp .x').forEach(x=>ScrollTrigger.create({trigger:x,start:'top 60%',end:'bottom 60%',onToggle:s=>{if(s.isActive)sims.forEach(i=>i.classList.toggle('on',i.dataset.k===x.dataset.k))}}));
}
})();

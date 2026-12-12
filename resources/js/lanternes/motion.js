
(()=>{
const RM=matchMedia('(prefers-reduced-motion: reduce)').matches, FINE=matchMedia('(pointer:fine)').matches;
const M=window.M={RM,FINE,on:!RM&&!!window.gsap};
if(!M.on){document.documentElement.classList.add('no-motion');return;}
document.documentElement.classList.add('motion');
gsap.registerPlugin(ScrollTrigger,SplitText);
const lenis=M.lenis=new Lenis({lerp:.09,wheelMultiplier:1});
lenis.on('scroll',ScrollTrigger.update);gsap.ticker.add(t=>lenis.raf(t*1000));gsap.ticker.lagSmoothing(0);
document.querySelectorAll('a[href^="#"]').forEach(a=>a.addEventListener('click',e=>{const id=a.getAttribute('href');if(id.length<2)return;const t=document.querySelector(id);if(!t)return;e.preventDefault();lenis.scrollTo(t,{offset:-10,duration:1.4});}));
const hd=document.querySelector('.site-header');
if(hd){let last=0;lenis.on('scroll',({scroll})=>{hd.classList.toggle('hd-hide',scroll>last&&scroll>300);hd.classList.toggle('hd-solid',scroll>40);last=scroll;});}
M.split=(el,type='lines,words')=>SplitText.create(el,{type,mask:'lines',linesClass:'sl'});
document.fonts.ready.then(()=>{
 document.querySelectorAll('[data-split]').forEach(el=>{
  const mode=el.dataset.split||'words';
  const s=M.split(el,mode==='chars'?'lines,words,chars':'lines,words');
  const tg=mode==='chars'?s.chars:s.words;
  gsap.from(tg,{yPercent:115,rotate:mode==='chars'?6:0,duration:1.1,ease:'expo.out',stagger:mode==='chars'?.018:.035,
   scrollTrigger:el.hasAttribute('data-now')?null:{trigger:el,start:'top 88%'},delay:el.hasAttribute('data-now')?+(el.dataset.now||.2):0});
 });
 ScrollTrigger.refresh();
});
document.querySelectorAll('[data-clip]').forEach(el=>{
 const im=el.querySelector('img');
 const tl=gsap.timeline({scrollTrigger:{trigger:el,start:'top 92%',end:'top 30%',scrub:.6}});
 tl.fromTo(el,{clipPath:el.dataset.clip||'inset(14% 10% 14% 10% round 4px)'},{clipPath:'inset(0% 0% 0% 0% round 0px)',ease:'none'},0);
 if(im)tl.fromTo(im,{scale:1.28},{scale:1,ease:'none'},0);
});
document.querySelectorAll('[data-speed]').forEach(el=>gsap.to(el,{yPercent:-100*(+el.dataset.speed),ease:'none',scrollTrigger:{trigger:el.closest('section')||el,start:'top bottom',end:'bottom top',scrub:true}}));
document.querySelectorAll('[data-stagger]').forEach(g=>gsap.from(g.children,{y:60,duration:1,ease:'power3.out',stagger:.08,scrollTrigger:{trigger:g,start:'top 85%'}}));
document.querySelectorAll('[data-count]').forEach(el=>{const n=+el.dataset.count;const o={v:0};gsap.to(o,{v:n,duration:1.6,ease:'power2.out',scrollTrigger:{trigger:el,start:'top 90%'},onUpdate:()=>el.textContent=Math.round(o.v).toLocaleString('fr-FR').replace(/ /g,' ')});});
if(FINE)document.querySelectorAll('[data-magnetic]').forEach(b=>{const xs=gsap.quickTo(b,'x',{duration:.5,ease:'power3'}),ys=gsap.quickTo(b,'y',{duration:.5,ease:'power3'});
 b.addEventListener('mousemove',e=>{const r=b.getBoundingClientRect();xs((e.clientX-r.left-r.width/2)*.3);ys((e.clientY-r.top-r.height/2)*.4);});
 b.addEventListener('mouseleave',()=>{xs(0);ys(0);});});
})();

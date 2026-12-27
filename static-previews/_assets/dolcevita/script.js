/* Comportamento comune delle anteprime sul modello Dolcevita */
document.body.classList.remove('no-js');
document.querySelectorAll('[data-rail]').forEach(b=>b.addEventListener('click',()=>{const r=document.getElementById(b.dataset.rail);r.scrollBy({left:r.clientWidth*.75*b.dataset.dir,behavior:'smooth'})}));
const reduce=matchMedia('(prefers-reduced-motion: reduce)').matches;
let lenis=null;
if(window.Lenis&&!reduce){lenis=new Lenis({duration:1.2,easing:t=>Math.min(1,1.001-Math.pow(2,-10*t)),smoothWheel:true});(function raf(t){lenis.raf(t);requestAnimationFrame(raf)})(performance.now())}
const goTo=s=>{const el=document.querySelector(s);if(!el)return;lenis?lenis.scrollTo(el,{offset:s==='#top'?0:-70}):el.scrollIntoView({behavior:reduce?'auto':'smooth'})};
const overlay=document.querySelector('.overlay'),menu=document.getElementById('menu'),modal=document.getElementById('booking'),menuBtn=document.querySelector('[aria-controls=menu]');
let last=null;
function closeAll(){[overlay,menu,modal].forEach(e=>e.classList.remove('open'));document.body.classList.remove('locked');document.body.style.overflow='';lenis&&lenis.start();menuBtn.setAttribute('aria-expanded','false');if(last)last.focus({preventScroll:true});last=null}
document.addEventListener('click',e=>{
  const o=e.target.closest('[data-open]'),c=e.target.closest('[data-close]'),a=e.target.closest('a[href^="#"]');
  if(o){e.preventDefault();closeAll();last=o;const t=document.getElementById(o.dataset.open);t.classList.add('open');overlay.classList.add('open');document.body.classList.add('locked');document.body.style.overflow='hidden';lenis&&lenis.stop();if(t===menu)menuBtn.setAttribute('aria-expanded','true');setTimeout(()=>t.querySelector('input,button,a').focus({preventScroll:true}),80)}
  else if(c){const h=c.getAttribute('href');if(h)last=null;closeAll();if(h&&h[0]==='#'){e.preventDefault();setTimeout(()=>goTo(h),80)}}
  else if(a){const h=a.getAttribute('href');if(h.length>1&&document.querySelector(h)){e.preventDefault();goTo(h)}}
});
document.addEventListener('keydown',e=>{if(e.key==='Escape')closeAll()});
const inp=document.getElementById('dIn'),out=document.getElementById('dOut'),iso=d=>d.toISOString().slice(0,10),it=v=>v.split('-').reverse().join('/');
inp.min=iso(new Date());
inp.addEventListener('change',()=>{const d=new Date(inp.value);d.setDate(d.getDate()+1);out.min=iso(d);if(!out.value||out.value<=inp.value)out.value=iso(d)});
/* La richiesta si apre già scritta su WhatsApp o nella posta: nessun dato passa da questo sito */
document.getElementById('req').addEventListener('submit',e=>{e.preventDefault();const f=e.target,d=f.dataset,ch=+f.bambini.value;
  const t=`Buongiorno, vorrei sapere la disponibilità di ${d.nome} dal ${it(inp.value)} al ${it(out.value)}, per ${f.adulti.value} adulti${ch?` e ${ch} bambin${ch>1?'i':'o'}`:''}. Grazie`;
  if(d.wa)open(`https://wa.me/${d.wa}?text=${encodeURIComponent(t)}`,'_blank','noopener');
  else if(d.mail)location.href=`mailto:${d.mail}?subject=${encodeURIComponent('Richiesta di disponibilità')}&body=${encodeURIComponent(t)}`;
  else location.href=`tel:${d.tel}`});
const io=new IntersectionObserver(es=>es.forEach(x=>{if(x.isIntersecting){x.target.classList.add('in');io.unobserve(x.target)}}),{threshold:.08,rootMargin:'0px 0px -40px 0px'});
document.querySelectorAll('.rv').forEach(el=>io.observe(el));
const fc=document.querySelector('.float-cta'),onS=()=>fc.classList.toggle('show',scrollY>innerHeight*.85);
lenis?lenis.on('scroll',onS):addEventListener('scroll',onS,{passive:true});

/* Titoli divisi in parole: entrano una alla volta */
document.querySelectorAll('[data-parole]').forEach(h=>{let i=0;h.setAttribute('aria-label',h.textContent);
  const cut=n=>[...n.childNodes].forEach(c=>{if(c.nodeType===3){const f=document.createDocumentFragment();c.data.split(/(\s+)/).forEach(w=>{if(!w.trim())f.append(w);else{const s=document.createElement('span');s.className='parola';s.style.setProperty('--i',i++);s.ariaHidden='true';s.textContent=w;f.append(s)}});c.replaceWith(f)}else cut(c)});
  cut(h);h.dataset.parole=i});
/* I video si scaricano quando stanno per comparire e si fermano fuori vista */
const poco=reduce||(navigator.connection&&navigator.connection.saveData);
if(!poco){const vo=new IntersectionObserver(es=>es.forEach(({target:v,isIntersecting:on})=>{
  if(on){if(!v.src)v.src=v.dataset.src;v.muted=true;v.play().catch(()=>{})}else if(v.src)v.pause()}),{rootMargin:'300px 0px'});
  document.querySelectorAll('video[data-src]').forEach(v=>vo.observe(v))}
/* Movimenti legati allo scorrimento */
if(!reduce){const cl=(x)=>Math.max(0,Math.min(1,x)),ease=x=>1-Math.pow(1-x,3);
  const scene=document.querySelector('.scena'),pano=document.querySelector('.pano__frame'),par=[...document.querySelectorAll('.duo figure,.split figure,.feature__frame,.closing__box')];
  const h=scene&&scene.querySelector('[data-parole]');
  const tick=()=>{const vh=innerHeight;
    if(scene){const r=scene.getBoundingClientRect();if(r.bottom>-50&&r.top<vh+50){const run=r.height-vh,t=(-r.top+vh*.55)/(run*.62+vh*.55),x=cl((-r.top-run*.22)/(run*.45));
      scene.style.setProperty('--k',ease(cl(t)).toFixed(4));scene.style.setProperty('--r',(x*(+h.dataset.parole+1)).toFixed(3));scene.style.setProperty('--q',cl((-r.top-run*.62)/(run*.16)).toFixed(3))}}
    if(pano){const r=pano.getBoundingClientRect();if(r.bottom>0&&r.top<vh)pano.style.setProperty('--k',cl((vh-r.top)/(vh+r.height)).toFixed(4))}
    par.forEach(e=>{const r=e.getBoundingClientRect();if(r.bottom>0&&r.top<vh)e.style.setProperty('--p',cl((vh-r.top)/(vh+r.height)).toFixed(4))})};
  tick();lenis?lenis.on('scroll',tick):addEventListener('scroll',tick,{passive:true});addEventListener('resize',tick)}

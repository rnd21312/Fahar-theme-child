/** Same home folder interaction, scoped to reusable landing instances. */
(()=>{'use strict';const initialize=()=>document.querySelectorAll('[data-fahar-folders]').forEach(group=>{
 if(group.dataset.ready)return;group.dataset.ready='1';
 const roots=[...group.querySelectorAll('[data-fahar-folder]')];
 const close=root=>{root.removeAttribute('data-open');root.querySelector('.gf-hit').setAttribute('aria-expanded','false');root.querySelector('.gf-files').inert=true;};
 const resize=()=>roots.forEach(root=>{const cell=root.parentElement;root.style.setProperty('--k',String(Math.min(1,Math.max(.45,cell.clientWidth/340))));});
 roots.forEach(root=>{const hit=root.querySelector('.gf-hit'),files=root.querySelector('.gf-files');hit.addEventListener('click',()=>{const opening=!root.hasAttribute('data-open');roots.forEach(close);if(opening){root.setAttribute('data-open','');hit.setAttribute('aria-expanded','true');files.inert=false;}});root.addEventListener('keydown',e=>{if(e.key==='Escape'){close(root);hit.focus();}});});
 group.addEventListener('pointermove',e=>{if(e.pointerType!=='mouse'||matchMedia('(prefers-reduced-motion:reduce)').matches)return;const root=e.target.closest('[data-fahar-folder]');if(!root)return;const r=root.getBoundingClientRect();root.style.setProperty('--gf-px',String((e.clientX-r.left)/r.width-.5));root.style.setProperty('--gf-py',String((e.clientY-r.top)/r.height-.5));});
 const observer=new ResizeObserver(resize);observer.observe(group);resize();window.faharApp?.signal?.addEventListener('abort',()=>observer.disconnect(),{once:true});
});initialize();document.addEventListener('fahar:view',initialize);})();

/** Components for the existing theme. A player starts only after a deliberate click. */
(()=>{
 'use strict';
 if(window.faharThemeMedia)return;
 const playButton=()=>{const template=document.createElement('template');template.innerHTML=window.faharDeferredPlayerMarkup;return template.content.firstElementChild;};
 const endpoint=()=>document.querySelector('[data-fahar-player-endpoint]')?.dataset.faharPlayerEndpoint || new URL('fahar/v1/media-player',document.querySelector('link[rel="https://api.w.org/"]')?.href || location.origin+'/wp-json/').href;
 const mount=async(shell,button,source,title='پخش ویدیو')=>{
   if(button.disabled)return;
   button.disabled=true;button.setAttribute('aria-busy','true');button.classList.add('is-waiting');const label=button.querySelector('.fahar-media__label');
   const match=source.match(/aparat\.com\/(?:v\/|embed\/|video\/video\/embed\/videohash\/)([A-Za-z0-9]+)/i);
   const url=new URL(shell.dataset.faharPlayerEndpoint||endpoint());url.searchParams.set(match?'hash':'src',match?match[1]:source);url.searchParams.set('title',title);
   try{
     const response=await fetch(url,{credentials:'same-origin',signal:window.faharApp?.signal});if(!response.ok)throw Error('player');const data=await response.json();if(!shell.isConnected)return;
     const fragment=document.createElement('template');fragment.innerHTML=data.html;
     shell.querySelector('template[data-fahar-player]')?.remove();shell.append(fragment.content);button.remove();shell.classList.add('is-playing','fahar-main','fahar-watch','fahar-inline-player');
     if(data.config.sources.length){
       if(!window.faharWatchPlayer)await new Promise(resolve=>document.addEventListener('fahar:player-ready',resolve,{once:true}));
       window.faharWatchPlayer.mount(shell,data.config,window.faharApp?.signal);
       const video=shell.querySelector('video');if(video){document.querySelectorAll('video').forEach(other=>{if(other!==video)other.pause();});video.focus();video.play().catch(()=>{});video.addEventListener('play',()=>document.querySelectorAll('video').forEach(other=>{if(other!==video)other.pause();}));}
     }
   }catch(error){if(error.name==='AbortError')return;button.disabled=false;button.removeAttribute('aria-busy');button.classList.remove('is-waiting');button.setAttribute('aria-label','تلاش دوباره برای پخش ویدیو');}
 };
 window.faharThemeMedia={aparat(player){
   if(player.dataset.faharFacade)return;player.dataset.faharFacade='1';
   player.querySelector('.avl-player-loading')?.remove();
   const button=playButton();player.classList.add('fahar-media','fahar-main','fahar-watch','fahar-inline-player');player.append(button);
   const card=player.closest('article');const title=card?.querySelector('h3')?.textContent||'پخش ویدیو';
   button.addEventListener('click',()=>mount(player,button,'https://www.aparat.com/v/'+player.dataset.aparatHash,title));
   queueMicrotask(()=>preparePosters());
 }};
 const enhanceRaw=()=>document.querySelectorAll('video[data-fahar-video-src],video:has(source[data-fahar-video-src]),iframe[data-fahar-embed-src],video.fahar-cs-media__file').forEach(media=>{
   if(media.closest('.fahar-media, [data-fahar-player]'))return;
   const shell=document.createElement('div');shell.className='fahar-media fahar-main fahar-watch fahar-inline-player';shell.dataset.faharMedia='';const template=document.createElement('template');template.dataset.faharPlayer='';
 const button=playButton();if(media.poster){const image=new Image();image.className='fahar-player__video';image.src=media.poster;image.alt='';image.loading='lazy';button.prepend(image);}
   media.before(shell);template.content.append(media);shell.append(button,template);
 });
 document.addEventListener('click',event=>{
   const trigger=event.target.closest('[data-fahar-media-play]');if(!trigger)return;
   const holder=trigger.closest('[data-fahar-media-video]');if(!holder?.dataset.faharVideoEmbed)return;
   const source=holder.dataset.faharVideoEmbed;if(!/aparat\.com/.test(source))return;
   event.preventDefault();event.stopImmediatePropagation();const button=playButton();holder.replaceChildren(button);holder.classList.add('fahar-media','fahar-main','fahar-watch','fahar-inline-player');mount(holder,button,source,document.querySelector('h1')?.textContent||'پخش ویدیو');
 },true);
 const posterRequests=new Map();
 const preparePosters=()=>{
   const observer=new IntersectionObserver(entries=>entries.forEach(async entry=>{
     if(!entry.isIntersecting)return;observer.unobserve(entry.target);const shell=entry.target,button=shell.querySelector('.fahar-media__play');if(!button||button.querySelector('img'))return;
     const media=shell.querySelector('template[data-fahar-player]')?.content.querySelector('iframe');const source=media?.getAttribute('src')||media?.dataset.faharEmbedSrc||('https://www.aparat.com/v/'+(shell.dataset.aparatHash||''));const match=source.match(/aparat\.com\/(?:v\/|embed\/|video\/video\/embed\/videohash\/)([A-Za-z0-9]+)/i);if(!match)return;
     try{if(!posterRequests.has(match[1])){const url=new URL(endpoint());url.searchParams.set('hash',match[1]);url.searchParams.set('poster','1');posterRequests.set(match[1],fetch(url,{signal:window.faharApp?.signal}).then(r=>r.ok?r.json():{}));}const data=await posterRequests.get(match[1]);if(data.poster&&button.isConnected){const image=new Image();image.className='fahar-player__video';image.src=data.poster;image.alt='';image.loading='lazy';image.decoding='async';button.prepend(image);}}catch{}
   }),{rootMargin:'120px'});
   document.querySelectorAll('.fahar-media').forEach(shell=>{if(!shell.dataset.posterObserved){shell.dataset.posterObserved='1';observer.observe(shell);}});
   window.faharApp?.signal?.addEventListener('abort',()=>observer.disconnect(),{once:true});
 };
 document.addEventListener('click',event=>{
	const galleryMore=event.target.closest('.fahar-gallery-more');
	if(galleryMore){const shell=galleryMore.closest('[data-fahar-gallery]'),template=shell?.querySelector('template[data-fahar-gallery-items]');if(template){Array.from(template.content.children).slice(0,6).forEach(item=>template.before(item));if(!template.content.children.length){template.remove();galleryMore.remove();}}return;}
	const more=event.target.closest('.fahar-work-more');
	if(more){const list=more.closest('.fahar-portfolio-block')?.querySelector('.fahar-portfolio-block__list'),template=list?.querySelector('template[data-fahar-work-items]');if(template){Array.from(template.content.children).slice(0,8).forEach(item=>list.insertBefore(item,template));if(!template.content.children.length){template.remove();more.remove();}}return;}
   const button=event.target.closest('[data-fahar-media]>.fahar-media__play');if(!button)return;
   const shell=button.parentElement,template=shell.querySelector('template[data-fahar-player]');if(!template)return;
   const original=template.content.querySelector('iframe,video');const sourceNode=original?.querySelector('source');const source=original?.getAttribute('src')||original?.dataset.faharVideoSrc||original?.dataset.faharEmbedSrc||sourceNode?.getAttribute('src')||sourceNode?.dataset.faharVideoSrc;
   if(source && (/aparat\.com/.test(source)||/\.(mp4|m4v|webm|ogv)(?:\?|$)/i.test(source))){const card=shell.closest('.fahar-video-carousel__card');mount(shell,button,source,card?.querySelector('p')?.textContent?.trim()||original?.title||'پخش ویدیو');return;}
   const fragment=template.content.cloneNode(true);fragment.querySelectorAll('[data-fahar-video-src],[data-fahar-embed-src]').forEach(node=>{node.src=node.dataset.faharVideoSrc||node.dataset.faharEmbedSrc;node.removeAttribute('data-fahar-video-src');node.removeAttribute('data-fahar-embed-src');});shell.append(fragment);button.remove();template.remove();shell.classList.add('is-playing');
   const media=shell.querySelector('iframe,video');if(media){media.setAttribute('tabindex','0');if(media.tagName==='IFRAME'){media.setAttribute('title',media.title||'پخش ویدیو');media.allowFullscreen=true;}media.focus();if(media.tagName==='VIDEO'){const promise=media.play();if(promise)promise.catch(()=>{});}}
 });
 const carousels=()=>{
   // Legacy two-column video-only sections are one rail, not two miniature tile rails.
   document.querySelectorAll('.fahar-section--tile,.fahar-section--media').forEach(section=>{
     const rails=[...section.querySelectorAll('[data-fahar-video-carousel]')];if(!rails.length)return;
     const remainder=section.cloneNode(true);remainder.querySelectorAll('[data-fahar-video-carousel]').forEach(rail=>rail.remove());
     if(remainder.textContent.trim() || remainder.querySelector('img,video,iframe,form'))return;
     const first=rails[0],track=first.querySelector('[data-fahar-video-track]');
     rails.slice(1).forEach(rail=>[...rail.querySelector('[data-fahar-video-track]').children].forEach(card=>track.append(card)));
     section.replaceChildren(first);section.classList.remove('fahar-section--tile');section.classList.add('fahar-section--media','fahar-section--video-rail');
   });
   document.querySelectorAll('[data-fahar-video-carousel]').forEach(root=>{
   if(root.dataset.ready)return;root.dataset.ready='1';
   const track=root.querySelector('[data-fahar-video-track]'),cards=[...track.children],nav=root.querySelector('.fahar-video-carousel__nav'),status=nav.querySelector('[data-fahar-carousel-status]');let active=0;
   // Reuse the home section's title/rule/navigation composition, preserving authored headings.
   const section=root.closest('.fahar-section');const heading=section?.querySelector('h2,h3');
   const head=document.createElement('div');head.className='fahar-video-head';const title=document.createElement('div');title.className='fahar-video-head__title';
   if(heading&&!heading.closest('.fahar-video-carousel__card')&&!heading.closest('.fahar-video-head')){const intro=heading.nextElementSibling;heading.before(head);title.append(heading);if(intro?.tagName==='P'&&!intro.querySelector('video,iframe'))title.append(intro);}else{root.before(head);}
   head.append(title,nav);root.__nav=nav;
   cards.forEach(card=>{card.querySelectorAll('p,[style*="text-align"]').forEach(caption=>{if(caption.closest('.fahar-media'))return;if(!caption.textContent.trim()){caption.remove();return;}caption.classList.add('fahar-video-caption');});});
   const update=()=>{const box=track.getBoundingClientRect();active=cards.reduce((best,item,i)=>Math.abs(item.getBoundingClientRect().right-box.right)<Math.abs(cards[best].getBoundingClientRect().right-box.right)?i:best,0);status.textContent=new Intl.NumberFormat('fa').format(active+1)+' / '+new Intl.NumberFormat('fa').format(cards.length);};
   // The home video rail moves by its viewport plus the 10px card gap.
   const go=direction=>track.scrollBy({left:(direction===1?-1:1)*(track.clientWidth+10),behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'});
   nav.querySelector('[data-fahar-carousel-prev]').addEventListener('click',()=>go(-1));nav.querySelector('[data-fahar-carousel-next]').addEventListener('click',()=>go(1));track.addEventListener('scroll',update,{passive:true});track.addEventListener('keydown',e=>{if(e.target!==track)return;if(e.key==='ArrowLeft'||e.key==='ArrowRight'){e.preventDefault();go(e.key==='ArrowLeft'?1:-1);}});update();

 });
 };
 document.dispatchEvent(new Event('fahar:media-ready'));
 const regularGrids=()=>document.querySelectorAll('.fahar-landing .fahar-section--cards .fahar-grid,.fahar-landing .fahar-section--bento .fahar-grid').forEach(grid=>{
   [...grid.children].forEach(child=>{const content='img,svg,video,iframe,a,button,input,form,template';if(!child.textContent.trim()&&!child.matches(content)&&!child.querySelector(content)&&getComputedStyle(child).backgroundImage==='none')child.remove();});
   const count=Math.max(1,grid.children.length);grid.style.setProperty('--fahar-grid-columns',String(Math.min(4,count)));grid.style.setProperty('--fahar-grid-tablet-columns',String(Math.min(2,count)));
 });
 const initialize=()=>{enhanceRaw();regularGrids();carousels();preparePosters();};initialize();document.addEventListener('fahar:view',initialize);
})();

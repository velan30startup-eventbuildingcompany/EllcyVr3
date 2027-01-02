(() => {
  const script = document.currentScript;
  const base = new URL('../',script.src);
  document.getElementById('playIntro')?.addEventListener('click',function(){
    const frame=document.createElement('iframe');
    frame.className=this.className;
    frame.title=this.textContent.trim();
    frame.src='https://www.youtube-nocookie.com/embed/'+this.dataset.video+'?playsinline=1&autoplay=1';
    frame.allow='autoplay; encrypted-media; picture-in-picture; fullscreen';
    frame.allowFullscreen=true;
    this.replaceWith(frame);
  });
  const { media, overview, quote } = JSON.parse(script.dataset.content);
  // Count one page view with a random identifier that rolls over daily in Chennai.
  try {
    if (navigator.doNotTrack !== '1' && !navigator.globalPrivacyControl) {
      const day = new Date(Date.now()+19800000).toISOString().slice(0,10);
      let visitor = localStorage.getItem('ellcy-day') || '';
      if (!visitor.startsWith(day)) {
        visitor = day + crypto.randomUUID().replaceAll('-','');
        localStorage.setItem('ellcy-day', visitor);
      }
      navigator.sendBeacon(new URL('api/visit', base),new URLSearchParams({v:visitor.slice(10)}));
    }
  } catch { /* Restricted storage must not block the catalogue. */ }
  function publish() {
    if (document.querySelector('.service-card,.price-badge')) {
      fetch(new URL('api/published-prices',base)).then(r=>r.json()).then(map=>{
        for(const card of document.querySelectorAll('a[href*="/services/"]')) {
          const url=new URL(card.href);
          let key=url.pathname.split('/services/')[1]?.replace(/\/(index\.html)?$/,'');
          if(key==='entertainment-activities') key+='?type='+url.searchParams.get('type');
          const rates=map[key];
          if (!rates) continue;
          const pkg=url.searchParams.get('pkg')||url.searchParams.get('item');
          const amount=rates[pkg]??(!pkg||Object.keys(rates).length===1?Math.min(...Object.values(rates)):0);
          const badge=card.querySelector('.reference-card-price,.price-badge,.card-price');
          if (!badge || !Number.isFinite(amount) || !amount) continue;
          for(const node of badge.childNodes) if(node.nodeType===3)
            node.textContent=node.textContent.replace(/₹\s*[\d,]+/,'₹'+amount.toLocaleString('en-IN'));
        }
      }).catch(()=>{});
    }
    const target = document.querySelector('#tabOverview,.dec-overview');
    if (overview && target) {
      target.textContent = overview;
      target.style.whiteSpace = 'pre-line';
    }
    if (quote && target) {
      const line = document.createElement('h3');
      line.textContent = 'From ₹'+Number(quote).toLocaleString('en-IN');
      target.prepend(line);
    }
    if (!media) return;
    const hosts = document.querySelectorAll('.eg-gallery,.sd-mosaic,.sd-hero-mob,.cm-img-mosaic,.cm-hero-wrap,.bnc-img-mosaic,.bnc-mobile-hero,.snk-mosaic,.snk-hero-mob,.dec-hero-img');
    hosts.forEach(host => {
      if (host.querySelector('.eg-gallery')) return;
      const box = document.createElement('div');
      box.className = host.className.replace('eg-gallery','published-gallery');
      host.replaceWith(box);
      if (!media.length) { box.style.setProperty('display','none','important'); return; }
      if (host.matches('.bnc-img-mosaic,.sd-mosaic,.cm-img-mosaic,.snk-mosaic')) box.style.setProperty('display','block','important');
      box.style.cssText += ';height:auto!important;min-width:0;max-width:100%;overflow:hidden;border-radius:16px';
      let index = 0;
      function show(n) {
        index = (n+media.length)%media.length;
        const src = media[index];
        const kind = src.startsWith('https://www.youtube-nocookie.com/')?'iframe':/\.(mp4|webm)$/i.test(src)?'video':'img';
        const el = document.createElement(kind);
        el.src = src;
        el.alt = el.title = document.title+' · '+(index+1);
        el.controls = true;
        el.playsInline = true;
        el.allowFullscreen = true;
        el.loading = 'lazy';
        el.style.cssText='position:static!important;display:block!important;width:100%!important;height:auto!important;aspect-ratio:16/10;object-fit:contain!important;border:0;background:#180e25';
        box.replaceChildren(el);
        if (media.length>1) {
          const bar=document.createElement('div');
          bar.style.cssText='display:flex;gap:16px;justify-content:center;align-items:center;padding:8px;background:white';
          for (const step of [-1,1]) {
            const button=document.createElement('button');
            button.type='button';
            button.textContent=step===1?'Next →':'← Previous';
            button.style.cssText='padding:9px;color:#691b99;background:white;border:0;cursor:pointer';
            button.onclick=()=>show(index+step);
            bar.append(button);
            if(step===-1) bar.append((index+1)+' / '+media.length);
          }
          box.append(bar);
        }
      }
      show(0);
    });
  }
  document.addEventListener('DOMContentLoaded',publish,{once:true});
})();

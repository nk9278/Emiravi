(() => {
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const root = document.documentElement;
  root.classList.remove('no-js');
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const fine = matchMedia('(hover:hover) and (pointer:fine)').matches;
  const G = typeof gsap !== 'undefined', ST = G && typeof ScrollTrigger !== 'undefined';
  if (ST) gsap.registerPlugin(ScrollTrigger);

  /* hero: headline and intro copy animate in pure CSS (fast LCP); stats stagger here */
  if (G && !reduce) gsap.fromTo('.strip .stat', { opacity: 0, y: 30 }, { opacity: 1, y: 0, duration: 1.2, ease: 'expo.out', stagger: .1, delay: .6 });

  /* hero slideshow: cross-fade every 6s; lazy-load later slides after page load */
  const slides = $$('.hero-bg .slide');
  if (slides.length > 1 && !reduce) {
    const load = s => { const im = $('img', s); if (im.dataset.src) { im.src = im.dataset.src; im.removeAttribute('data-src'); } };
    addEventListener('load', () => setTimeout(() => slides.forEach(load), 800));
    let i = 0;
    setInterval(() => {
      if (document.hidden) return;
      const next = slides[(i + 1) % slides.length]; load(next);
      const im = $('img', next); if (!im.complete) return;   // wait until the image is ready
      slides[i].classList.remove('on'); i = (i + 1) % slides.length; next.classList.add('on');
    }, 6000);
  }

  /* smooth scroll */
  let lenis;
  if (typeof Lenis !== 'undefined' && !reduce) {
    lenis = new Lenis({ lerp: .075, wheelMultiplier: .9 });
    if (ST) { lenis.on('scroll', ScrollTrigger.update); gsap.ticker.add(t => lenis.raf(t * 1000)); gsap.ticker.lagSmoothing(0); }
    else { const raf = t => { lenis.raf(t); requestAnimationFrame(raf); }; requestAnimationFrame(raf); }
  }
  $$('a[href^="#"]').forEach(a => a.addEventListener('click', e => { const t = $(a.getAttribute('href')); if (!t) return; e.preventDefault(); lenis ? lenis.scrollTo(t, { offset: -90 }) : t.scrollIntoView({ behavior: 'smooth' }); }));
  $('.up') && $('.up').addEventListener('click', () => lenis ? lenis.scrollTo(0) : scrollTo({ top: 0, behavior: 'smooth' }));

  /* header */
  const header = $('.header'), prog = $('.prog'), up = $('.up'); let last = 0;
  const onScroll = () => {
    const y = scrollY, h = root.scrollHeight - innerHeight;
    prog && (prog.style.width = (h > 0 ? y / h * 100 : 0) + '%');
    if (header) { header.classList.toggle('solid', y > 60); header.classList.toggle('hide', y > last && y > 500 && !$('.menu.open')); }
    last = y; up && up.classList.toggle('show', y > 900);
  };
  addEventListener('scroll', onScroll, { passive: true }); onScroll();

  /* menu */
  const burger = $('.burger'), menu = $('.menu');
  if (burger) {
    const tg = () => { const o = burger.classList.toggle('open'); burger.setAttribute('aria-expanded', o); menu.classList.toggle('open', o); document.body.style.overflow = o ? 'hidden' : ''; lenis && (o ? lenis.stop() : lenis.start()); };
    burger.addEventListener('click', tg); $$('.menu a').forEach(a => a.addEventListener('click', () => burger.classList.contains('open') && tg()));
  }

  /* page wipe */
  const wipe = $('.wipe');
  addEventListener('pageshow', () => wipe && wipe.classList.remove('on'));
  $$('a[href]').forEach(a => {
    const h = a.getAttribute('href');
    if (!h || h[0] === '#' || /^(https?:|mailto:|tel:)/.test(h) || a.target === '_blank' || a.classList.contains('lb') || a.hasAttribute('download') || /\.(pdf|webp|jpe?g|png|mp4)$/i.test(h)) return;
    a.addEventListener('click', e => { if (e.metaKey || e.ctrlKey || reduce) return; e.preventDefault(); wipe.classList.add('on'); setTimeout(() => { location.href = a.href; }, 650); });
  });

  /* reveals */
  const rs = $$('[data-r]');
  if (ST && !reduce) {
    ScrollTrigger.batch(rs, { start: 'top 92%', once: true,
      onEnter: batch => gsap.to(batch, { opacity: 1, y: 0, duration: 1.2, ease: 'expo.out', stagger: .08, overwrite: true }) });
    /* statement: words light up with scroll */
    $$('.statement').forEach(el => {
      const walk = n => [...n.childNodes].forEach(c => {
        if (c.nodeType === 3) { const f = document.createDocumentFragment(); c.textContent.split(/(\s+)/).forEach(t => { if (!t.trim()) { f.append(t); return; } const s = document.createElement('span'); s.className = 'w'; s.textContent = t; f.append(s); }); c.replaceWith(f); }
        else if (c.nodeType === 1) walk(c);
      });
      walk(el);
      gsap.to($$('.w', el), { opacity: 1, stagger: .12, ease: 'none', scrollTrigger: { trigger: el, start: 'top 82%', end: 'bottom 52%', scrub: .6 } });
    });
    /* hero blueprint parallax */
    const bp = $('.bp-wrap'); bp && gsap.to(bp, { y: 90, ease: 'none', scrollTrigger: { trigger: '.hero', start: 'top top', end: 'bottom top', scrub: true } });
    $$('.oc .nn').forEach(n => gsap.to(n, { y: -40, ease: 'none', scrollTrigger: { trigger: n, scrub: true } }));
  } else { rs.forEach(e => { e.style.opacity = 1; e.style.transform = 'none'; }); $$('.statement').forEach(s => s.querySelectorAll('.w').forEach(w => w.style.opacity = 1)); }

  /* years since founding stay current without a rebuild */
  $$('[data-since]').forEach(el => { el.dataset.count = Math.max(1, new Date().getFullYear() - +el.dataset.since); });

  /* counters */
  $$('[data-count]').forEach(el => {
    const end = +el.dataset.count, suf = el.dataset.suf || '';
    const run = () => { if (reduce || !G) { el.firstChild.textContent = end; return; } const o = { v: 0 }; gsap.to(o, { v: end, duration: 2.4, ease: 'power3.out', onUpdate: () => { el.firstChild.textContent = Math.round(o.v); } }); };
    ST ? ScrollTrigger.create({ trigger: el, start: 'top 92%', once: true, onEnter: run }) : run();
  });

  /* timeline */
  const tl = $('.tl');
  if (tl && ST && !reduce) {
    const fill = $('.fill', tl), steps = $$('.ts', tl);
    ScrollTrigger.create({ trigger: tl, start: 'top 75%', end: 'bottom 55%', scrub: .5, onUpdate: s => {
      fill.style.width = (s.progress * 100) + '%';
      steps.forEach((st, i) => st.classList.toggle('on', s.progress >= i / (steps.length - 1) - .02));
    } });
  } else if (tl) { $$('.ts', tl).forEach(s => s.classList.add('on')); }

  /* services index preview */
  const pv = $('.pv');
  if (pv && window.SOL) {
    const rows = $$('.row[data-i]'), set = r => {
      const d = SOL[+r.dataset.i];
      pv.classList.add('out');
      setTimeout(() => {
        pv.querySelector('.pv-cat').textContent = d.cat; pv.querySelector('.pv-t').textContent = d.title; pv.querySelector('.pv-d').textContent = d.tag;
        pv.querySelector('.pv-l').innerHTML = d.b.map(x => `<li>${x}</li>`).join(''); pv.querySelector('.ghost').innerHTML = d.icon;
        pv.classList.remove('out');
      }, 220);
      rows.forEach(x => x.classList.toggle('on', x === r));
    };
    rows.forEach(r => { r.addEventListener('mouseenter', () => set(r)); r.addEventListener('focus', () => set(r)); });
    rows[0] && set(rows[0]);
  }

  /* click-to-play YouTube (no third-party load until the user asks) */
  $$('.yt[data-yt]').forEach(b => b.addEventListener('click', () => {
    const f = document.createElement('iframe');
    f.src = `https://www.youtube-nocookie.com/embed/${b.dataset.yt}?autoplay=1&rel=0`;
    f.title = b.getAttribute('aria-label') || 'Video'; f.allow = 'accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture'; f.allowFullscreen = true;
    b.replaceChildren(f); b.style.cursor = 'default';
  }, { once: true }));

  /* gallery filter */
  const tabs = $$('.ftab');
  tabs.forEach(t => t.addEventListener('click', () => {
    tabs.forEach(x => { x.classList.toggle('on', x === t); x.setAttribute('aria-pressed', x === t); });
    $$('.gi').forEach(g => g.classList.toggle('hide', t.dataset.f !== 'all' && g.dataset.c !== t.dataset.f));
    ST && ScrollTrigger.refresh();
  }));
  if (tabs.length && location.hash) { const t = document.getElementById(location.hash.slice(1)); if (t && t.classList.contains('ftab')) { t.click(); setTimeout(() => t.scrollIntoView({ block: 'center' }), 300); } }

  /* lightbox */
  const lb = $('.lightbox');
  if (lb) {
    const im = $('img', lb), cap = $('figcaption', lb); let list = [], idx = 0, opener = null;
    const show = i => { idx = (i + list.length) % list.length; const a = list[idx]; im.src = a.getAttribute('href'); im.alt = a.dataset.cap; cap.textContent = a.dataset.cap; };
    const close = () => { lb.hidden = true; document.body.style.overflow = ''; lenis && lenis.start(); opener && opener.focus(); };
    $$('a.lb').forEach(a => a.addEventListener('click', e => {
      e.preventDefault(); opener = a; list = $$('.gi:not(.hide) a.lb'); show(list.indexOf(a));
      lb.hidden = false; document.body.style.overflow = 'hidden'; lenis && lenis.stop(); $('.lb-x', lb).focus();
    }));
    $('.lb-x', lb).addEventListener('click', close); $('.lb-p', lb).addEventListener('click', () => show(idx - 1)); $('.lb-n', lb).addEventListener('click', () => show(idx + 1));
    lb.addEventListener('click', e => { if (e.target === lb) close(); });
    addEventListener('keydown', e => { if (lb.hidden) return; if (e.key === 'Escape') close(); if (e.key === 'ArrowLeft') show(idx - 1); if (e.key === 'ArrowRight') show(idx + 1); });
  }

  /* forms */
  const toast = $('.toast');
  const say = m => { toast.textContent = m; toast.classList.add('show'); setTimeout(() => toast.classList.remove('show'), 4400); };
  $$('form[data-mail]').forEach(f => f.addEventListener('submit', e => {
    e.preventDefault(); const d = new FormData(f);
    location.href = `mailto:${f.dataset.mail}?subject=${encodeURIComponent(f.dataset.subject || 'Enquiry')}&body=${encodeURIComponent([...d.entries()].map(([k, v]) => k + ': ' + v).join('\n'))}`;
    say('Opening your email app to send the enquiry…');
  }));

  /* cursor */
  if (fine && !reduce && G) {
    const c = $('.cur'); if (c) {
      const x = gsap.quickTo(c, 'x', { duration: .4, ease: 'power3' }), y = gsap.quickTo(c, 'y', { duration: .4, ease: 'power3' });
      addEventListener('pointermove', e => { c.style.opacity = 1; x(e.clientX); y(e.clientY); });
      document.addEventListener('pointerover', e => c.classList.toggle('big', !!e.target.closest('a,button,.row,.ccard,.pcard,.mcard,.gi')));
    }
  }
  addEventListener('load', () => ST && ScrollTrigger.refresh());
})();

/* =============================================================
   HomeLandBD – front-end behaviour (no dependencies)
   ============================================================= */
(function () {
  'use strict';

  const $  = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const CSRF = $('meta[name="csrf-token"]')?.content || '';
  const BASE = $('meta[name="base-url"]')?.content || '';
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const finePointer  = window.matchMedia('(pointer: fine)').matches;

  /* ---------- Toast ---------- */
  let toastTimer;
  function toast(msg, type = 'ok') {
    const t = $('#toast');
    if (!t) return;
    t.className = 'toast' + (type === 'error' ? ' error' : '');
    t.innerHTML = '<span class="dot"></span><span></span>';
    t.lastChild.textContent = msg;
    requestAnimationFrame(() => t.classList.add('show'));
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => t.classList.remove('show'), 3200);
  }
  window.toast = toast;

  /* ---------- JSON POST with CSRF ---------- */
  async function postJSON(path, data) {
    const res = await fetch(BASE + '/' + path, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF, 'Accept': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify(data)
    });
    let body = {};
    try { body = await res.json(); } catch (_) {}
    if (res.status === 401) {
      window.location.href = BASE + '/auth.php?redirect=' + encodeURIComponent(location.pathname.split('/').pop() + location.search);
      throw new Error('auth');
    }
    if (!res.ok || body.success === false) throw new Error(body.message || 'Something went wrong. Please try again.');
    return body;
  }
  window.postJSON = postJSON;

  /* ---------- Flash messages from PHP ---------- */
  if (window.__flash) {
    if (window.__flash.ok)  setTimeout(() => toast(window.__flash.ok), 250);
    if (window.__flash.err) setTimeout(() => toast(window.__flash.err, 'error'), 250);
  }

  /* ---------- Nav: scrolled state ---------- */
  const nav = $('#nav');
  if (nav) {
    const onScroll = () => nav.classList.toggle('is-scrolled', window.scrollY > 24);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  /* ---------- User menu ---------- */
  $$('[data-menu]').forEach(menu => {
    const btn = menu.querySelector('button');
    btn.addEventListener('click', e => {
      e.stopPropagation();
      const open = menu.classList.toggle('open');
      btn.setAttribute('aria-expanded', open);
    });
    document.addEventListener('click', e => { if (!menu.contains(e.target)) menu.classList.remove('open'); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') menu.classList.remove('open'); });
  });

  /* ---------- Mobile drawer ---------- */
  const burger = $('#burger');
  const setDrawer = open => {
    document.body.classList.toggle('drawer-open', open);
    document.body.style.overflow = open ? 'hidden' : '';
  };
  burger && burger.addEventListener('click', () => setDrawer(true));
  $$('[data-drawer-close]').forEach(el => el.addEventListener('click', () => setDrawer(false)));
  document.addEventListener('keydown', e => { if (e.key === 'Escape') setDrawer(false); });

  /* ---------- Modals ---------- */
  function openModal(id) {
    const m = document.getElementById(id);
    if (!m) return;
    m.classList.add('open');
    m.setAttribute('aria-hidden', 'false');
    setTimeout(() => m.querySelector('input,button,select,textarea')?.focus(), 50);
  }
  function closeModal(id) {
    const m = typeof id === 'string' ? document.getElementById(id) : id;
    if (!m) return;
    m.classList.remove('open');
    m.setAttribute('aria-hidden', 'true');
  }
  window.openModal = openModal;
  window.closeModal = closeModal;
  $$('[data-open]').forEach(b => b.addEventListener('click', () => openModal(b.dataset.open)));
  $$('.modal').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m || e.target.closest('[data-close]')) closeModal(m); });
  });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') $$('.modal.open').forEach(closeModal); });

  /* ---------- Wishlist (event delegation, one handler for every page) ---------- */
  document.addEventListener('click', async e => {
    const btn = e.target.closest('[data-wish]');
    if (!btn) return;
    e.preventDefault();
    e.stopPropagation();
    if (btn.dataset.busy) return;
    btn.dataset.busy = '1';
    try {
      const data = await postJSON('api/wishlist.php', { property_id: Number(btn.dataset.wish) });
      const on = data.action === 'added';
      $$(`[data-wish="${btn.dataset.wish}"]`).forEach(b => {
        b.classList.toggle('on', on);
        b.setAttribute('aria-pressed', on);
        b.setAttribute('aria-label', on ? 'Remove from saved' : 'Save property');
        const lbl = b.querySelector('[data-wish-label]');
        if (lbl) lbl.textContent = on ? 'Saved' : 'Save';
      });
      toast(on ? 'Saved to your list' : 'Removed from saved');
      if (!on && btn.closest('[data-remove-on-unsave]')) {
        const card = btn.closest('.p-card');
        card.style.transition = 'opacity .35s, transform .35s';
        card.style.opacity = '0'; card.style.transform = 'scale(.97)';
        setTimeout(() => { card.remove(); if (!$('.p-card')) location.reload(); }, 350);
      }
    } catch (err) {
      if (err.message !== 'auth') toast(err.message, 'error');
    } finally {
      delete btn.dataset.busy;
    }
  });

  /* ---------- Password visibility ---------- */
  $$('.pw-toggle').forEach(btn => {
    btn.addEventListener('click', () => {
      const inp = btn.parentElement.querySelector('input');
      const show = inp.type === 'password';
      inp.type = show ? 'text' : 'password';
      btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      btn.classList.toggle('on', show);
    });
  });

  /* ---------- Image drop zone with preview ---------- */
  $$('[data-drop]').forEach(zone => {
    const input = document.getElementById(zone.dataset.drop);
    const preview = document.getElementById(zone.dataset.preview);
    const show = file => {
      if (!file || !preview) return;
      if (!/^image\/(jpeg|png|webp)$/.test(file.type)) { toast('Please choose a JPG, PNG or WebP image', 'error'); input.value = ''; return; }
      if (file.size > 8 * 1024 * 1024) { toast('Image must be under 8MB', 'error'); input.value = ''; return; }
      const url = URL.createObjectURL(file);
      preview.innerHTML = '<img alt="Selected image preview">';
      preview.firstChild.src = url;
      preview.style.display = 'block';
      zone.querySelector('strong').textContent = file.name;
    };
    zone.addEventListener('click', () => input.click());
    zone.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); input.click(); } });
    input.addEventListener('change', () => show(input.files[0]));
    ['dragenter', 'dragover'].forEach(ev => zone.addEventListener(ev, e => { e.preventDefault(); zone.classList.add('drag'); }));
    ['dragleave', 'drop'].forEach(ev => zone.addEventListener(ev, e => { e.preventDefault(); zone.classList.remove('drag'); }));
    zone.addEventListener('drop', e => {
      if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; show(input.files[0]); }
    });
  });

  /* ---------- Copy link ---------- */
  $$('[data-copy-link]').forEach(b => b.addEventListener('click', async () => {
    try {
      if (navigator.share && !finePointer) { await navigator.share({ title: document.title, url: location.href }); return; }
      await navigator.clipboard.writeText(location.href);
      toast('Link copied');
    } catch (_) { /* user cancelled share */ }
  }));

  /* ---------- Broken images fade out instead of showing an icon (no inline onerror needed) ---------- */
  document.addEventListener('error', e => {
    if (e.target && e.target.tagName === 'IMG') e.target.style.opacity = '0';
  }, true);

  /* ---------- Selects that submit their form on change ---------- */
  $$('[data-autosubmit]').forEach(s => s.addEventListener('change', () => s.form && s.form.submit()));

  /* ---------- Prevent double submit ---------- */
  $$('form[data-once]').forEach(f => f.addEventListener('submit', () => {
    const b = f.querySelector('[type="submit"]');
    if (b) { b.classList.add('is-loading'); b.setAttribute('aria-busy', 'true'); }
  }));

  /* ---------- Confirm dialogs for destructive forms ---------- */
  $$('form[data-confirm]').forEach(f => f.addEventListener('submit', e => {
    if (!confirm(f.dataset.confirm)) e.preventDefault();
  }));

  /* =============================================================
     Motion: reveal, parallax, 3D tilt, counters
     ============================================================= */
  // Split headings into words for the staggered reveal
  $$('.page-head h1').forEach(h => h.setAttribute('data-words', ''));
  $$('[data-words]').forEach(h => {
    if (h.dataset.split === '1') return;
    h.dataset.split = '1';
    const walk = node => {
      Array.from(node.childNodes).forEach(n => {
        if (n.nodeType === 3) {
          const frag = document.createDocumentFragment();
          n.textContent.split(/(\s+)/).forEach(part => {
            if (!part) return;
            if (/^\s+$/.test(part)) { frag.appendChild(document.createTextNode(' ')); return; }
            const w = document.createElement('span'); w.className = 'w';
            const i = document.createElement('span'); i.textContent = part;
            w.appendChild(i); frag.appendChild(w);
          });
          n.replaceWith(frag);
        } else if (n.nodeType === 1) walk(n);
      });
    };
    walk(h);
    h.querySelectorAll('.w > span').forEach((el, i) => el.parentElement.style.setProperty('--wi', i));
  });

  if (!reduceMotion && 'IntersectionObserver' in window) {
    const io = new IntersectionObserver(entries => {
      entries.forEach(en => {
        if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); }
      });
    }, { threshold: 0.14, rootMargin: '0px 0px -40px 0px' });
    $$('.reveal, .img-reveal, [data-split], [data-words], .skyline').forEach(el => io.observe(el));
    // Safety net: anything already on screen is shown even if the observer never fires
    setTimeout(() => $$('.reveal:not(.is-in), .img-reveal:not(.is-in), [data-split]:not(.is-in), [data-words]:not(.is-in)').forEach(el => {
      const r = el.getBoundingClientRect();
      if (r.top < window.innerHeight && r.bottom > 0) el.classList.add('is-in');
    }), 1200);
  } else {
    $$('.reveal, .img-reveal, [data-split], [data-words], .skyline').forEach(el => el.classList.add('is-in'));
  }

  // Count-up numbers
  const counters = $$('[data-count]');
  if (counters.length) {
    const run = el => {
      const target = parseFloat(el.dataset.count);
      const dec = (el.dataset.count.split('.')[1] || '').length;
      const suffix = el.dataset.suffix || '';
      const prefix = el.dataset.prefix || '';
      if (reduceMotion) { el.textContent = prefix + target.toLocaleString('en-IN', { minimumFractionDigits: dec }) + suffix; return; }
      const dur = 1600, t0 = performance.now();
      const tick = now => {
        const p = Math.min(1, (now - t0) / dur);
        const eased = 1 - Math.pow(1 - p, 3);
        el.textContent = prefix + (target * eased).toLocaleString('en-IN', { minimumFractionDigits: dec, maximumFractionDigits: dec }) + suffix;
        if (p < 1) requestAnimationFrame(tick);
      };
      requestAnimationFrame(tick);
    };
    const cio = new IntersectionObserver(es => es.forEach(en => { if (en.isIntersecting) { run(en.target); cio.unobserve(en.target); } }), { threshold: 0.6 });
    counters.forEach(c => cio.observe(c));
  }

  if (!reduceMotion) {
    // Parallax layers: data-speed="0.2" moves at 20% of scroll relative to its section
    const layers = $$('[data-speed]');
    const scene  = $('[data-scene]');
    let ticking = false;
    const update = () => {
      const vh = window.innerHeight;
      layers.forEach(el => {
        const r = el.parentElement.getBoundingClientRect();
        if (r.bottom < -100 || r.top > vh + 100) return;
        const progress = (r.top + r.height / 2 - vh / 2);
        el.style.transform = `translate3d(0, ${(-progress * parseFloat(el.dataset.speed)).toFixed(1)}px, 0)`;
      });
      if (scene) {
        const y = Math.min(window.scrollY, vh);
        scene.style.setProperty('--sy', (y / vh).toFixed(3));
        if (!scene.dataset.hover) scene.style.transform = `rotateX(${(y / vh * 10).toFixed(2)}deg) rotateY(${(-6 + y / vh * 8).toFixed(2)}deg) translateY(${(-y * 0.12).toFixed(1)}px)`;
      }
      ticking = false;
    };
    const onScroll = () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } };
    if (layers.length || scene) {
      update();
      window.addEventListener('scroll', onScroll, { passive: true });
      window.addEventListener('resize', onScroll);
    }

    // Hero 3D scene follows the pointer
    if (scene && finePointer) {
      const host = scene.closest('.stack3d');
      host.addEventListener('pointermove', e => {
        const r = host.getBoundingClientRect();
        const x = (e.clientX - r.left) / r.width - 0.5;
        const y = (e.clientY - r.top) / r.height - 0.5;
        scene.dataset.hover = '1';
        scene.style.transform = `rotateX(${(-y * 12).toFixed(2)}deg) rotateY(${(x * 16).toFixed(2)}deg)`;
      });
      host.addEventListener('pointerleave', () => { delete scene.dataset.hover; onScroll(); });
    }

    // Subtle 3D tilt on cards
    if (finePointer) {
      $$('.tilt').forEach(card => {
        card.addEventListener('pointermove', e => {
          const r = card.getBoundingClientRect();
          const x = (e.clientX - r.left) / r.width - 0.5;
          const y = (e.clientY - r.top) / r.height - 0.5;
          card.style.transform = `perspective(900px) rotateX(${(-y * 7).toFixed(2)}deg) rotateY(${(x * 9).toFixed(2)}deg) translateZ(0)`;
          card.style.setProperty('--gx', ((x + 0.5) * 100).toFixed(1) + '%');
          card.style.setProperty('--gy', ((y + 0.5) * 100).toFixed(1) + '%');
          card.style.setProperty('--px', (-x * 14).toFixed(1) + 'px');
          card.style.setProperty('--py', (-y * 14).toFixed(1) + 'px');
        });
        card.addEventListener('pointerleave', () => { card.style.transform = ''; card.style.setProperty('--px', '0px'); card.style.setProperty('--py', '0px'); });
      });
    }
  }

  /* ---------- Account sidebar: highlight the section in view ---------- */
  const acctLinks = $$('.acct-nav a[href^="#"]');
  if (acctLinks.length && 'IntersectionObserver' in window) {
    const map = new Map(acctLinks.map(a => [a.getAttribute('href').slice(1), a]));
    const spy = new IntersectionObserver(es => es.forEach(en => {
      if (en.isIntersecting) { acctLinks.forEach(a => a.classList.remove('on')); map.get(en.target.id)?.classList.add('on'); }
    }), { rootMargin: '-35% 0px -55% 0px' });
    map.forEach((_, id) => { const el = document.getElementById(id); if (el) spy.observe(el); });
  }

  /* ---------- Horizontal rail controls ---------- */
  $$('[data-rail]').forEach(ctrl => {
    const rail = document.getElementById(ctrl.dataset.rail);
    if (!rail) return;
    const step = () => rail.firstElementChild ? rail.firstElementChild.getBoundingClientRect().width + 28 : 320;
    ctrl.querySelector('[data-dir="prev"]').addEventListener('click', () => rail.scrollBy({ left: -step(), behavior: 'smooth' }));
    ctrl.querySelector('[data-dir="next"]').addEventListener('click', () => rail.scrollBy({ left: step(), behavior: 'smooth' }));
  });

  /* =============================================================
     Motion v3: smooth scroll, curtain, hero zoom, stacking cards,
     pinned horizontal gallery, magnetic buttons, cursor label
     ============================================================= */
  const isLanding = document.body.classList.contains('landing');

  // Scroll progress line
  const bar = document.createElement('div');
  bar.className = 'scroll-progress';
  document.body.appendChild(bar);

  // Intro curtain – landing page, first visit of the session only
  if (isLanding && !reduceMotion) {
    let seen = false;
    try { seen = sessionStorage.getItem('hl_intro') === '1'; sessionStorage.setItem('hl_intro', '1'); } catch (_) {}
    if (!seen) {
      const c = document.createElement('div');
      c.className = 'curtain';
      c.innerHTML = '<div><div class="c-mark"><span>HomeLand<em>BD</em></span></div><div class="c-line"><i></i></div></div>';
      document.body.appendChild(c);
      setTimeout(() => c.classList.add('out'), 1250);
      setTimeout(() => c.remove(), 2200);
    }
  }

  if (reduceMotion) return;

  // Smooth inertia scrolling (Lenis) on desktop; native scrolling stays on touch devices
  if (finePointer) {
    const sc = document.createElement('script');
    sc.src = 'https://cdn.jsdelivr.net/npm/lenis@1/dist/lenis.min.js';
    sc.async = true;
    sc.onload = () => {
      if (!window.Lenis) return;
      const lenis = new window.Lenis({ duration: 1.15, smoothWheel: true, wheelMultiplier: 0.95 });
      window.__lenis = lenis;
      const raf = t => { lenis.raf(t); requestAnimationFrame(raf); };
      requestAnimationFrame(raf);
      // keep in-page anchor links smooth
      $$('a[href^="#"]').forEach(a => a.addEventListener('click', e => {
        const t = document.querySelector(a.getAttribute('href'));
        if (t) { e.preventDefault(); lenis.scrollTo(t, { offset: -90 }); }
      }));
      // pause page scroll while a modal or the drawer is open
      new MutationObserver(() => {
        const locked = document.querySelector('.modal.open') || document.body.classList.contains('drawer-open');
        locked ? lenis.stop() : lenis.start();
      }).observe(document.body, { subtree: true, attributes: true, attributeFilter: ['class'] });
    };
    document.head.appendChild(sc);
  }

  const heroBg    = $('[data-hero-zoom]');
  const heroInner = $('.hero-inner');
  const stackCards = $$('.stack-card');
  const hs        = $('[data-hscroll]');
  const hsTrack   = hs && hs.querySelector('[data-hs-track]');
  const hsBar     = hs && hs.querySelector('[data-hs-bar]');
  const hsNow     = hs && hs.querySelector('[data-hs-current]');
  const hsItems   = hs ? $$('.hs-item', hs) : [];
  const galleryImg = $('.gallery img');
  const headH1    = $('.page-head h1');
  let hsDistance = 0;
  const build       = $('[data-build]');
  const buildSvg    = build && build.querySelector('.tower');
  const buildFloors = build ? $$('.fl', build) : [];
  const buildPlot   = build && build.querySelector('.plot');
  const buildCrane  = build && build.querySelector('.crane');
  const buildSteps  = build ? $$('.build-steps li', build) : [];
  const buildFloorEl = build && build.querySelector('[data-build-floor]');
  const buildBar    = build && build.querySelector('[data-build-bar]');

  const sizeHs = () => {
    if (!hs) return;
    const pinned = window.innerWidth >= 900 && finePointer;
    hs.classList.toggle('is-static', !pinned);
    if (!pinned) { hs.style.height = ''; hsTrack.style.transform = ''; return; }
    hsDistance = Math.max(0, hsTrack.scrollWidth - window.innerWidth);
    hs.style.height = (window.innerHeight + hsDistance) + 'px';
  };
  sizeHs();
  window.addEventListener('resize', sizeHs);
  window.addEventListener('load', sizeHs);

  let ticking = false;
  const frame = () => {
    const y = window.scrollY, vh = window.innerHeight;
    const max = document.documentElement.scrollHeight - vh;
    bar.style.transform = `scaleX(${max > 0 ? (y / max).toFixed(4) : 0})`;

    // Hero: background zooms out, copy lifts and fades
    if (heroBg) {
      const p = Math.min(1, y / vh);
      heroBg.style.transform = `translate3d(0, ${(p * 18).toFixed(1)}%, 0) scale(${(1.14 - p * 0.1).toFixed(4)})`;
      if (heroInner) { heroInner.style.transform = `translate3d(0, ${(-p * 90).toFixed(1)}px, 0)`; heroInner.style.opacity = (1 - p * 1.1).toFixed(3); }
    }

    // Stacking cards: each card shrinks back as the next one slides over it
    stackCards.forEach((card, i) => {
      const next = stackCards[i + 1];
      if (!next) return;
      const r = card.getBoundingClientRect(), nr = next.getBoundingClientRect();
      const p = Math.min(1, Math.max(0, 1 - (nr.top - r.top) / r.height));
      card.style.transform = `scale(${(1 - p * 0.07).toFixed(4)}) rotateX(${(p * 4).toFixed(2)}deg)`;
      card.style.filter = `brightness(${(1 - p * 0.22).toFixed(3)})`;
    });

    // Pinned horizontal gallery
    if (hs && !hs.classList.contains('is-static') && hsDistance > 0) {
      const r = hs.getBoundingClientRect();
      const p = Math.min(1, Math.max(0, -r.top / (r.height - vh)));
      hsTrack.style.transform = `translate3d(${(-p * hsDistance).toFixed(1)}px, 0, 0)`;
      if (hsBar) hsBar.style.transform = `scaleX(${p.toFixed(4)})`;
      if (hsNow && hsItems.length) hsNow.textContent = String(Math.min(hsItems.length, Math.round(p * (hsItems.length - 1)) + 1)).padStart(2, '0');
      // gentle skew while moving for a sense of speed
      hsItems.forEach((it, i) => {
        const ir = it.getBoundingClientRect();
        const c = (ir.left + ir.width / 2) / window.innerWidth - 0.5;
        it.style.setProperty('--depth', c.toFixed(3));
        if (!it.matches(':hover')) it.style.transform = `perspective(1200px) rotateY(${(-c * 10).toFixed(2)}deg) translateZ(${(-Math.abs(c) * 60).toFixed(1)}px)`;
      });
    }

    // The building rises: plot → floors drop in → lights on
    if (build) {
      const r = build.getBoundingClientRect();
      const p = Math.min(1, Math.max(0, -r.top / (r.height - vh)));
      const floorsN = buildFloors.length;
      const fp = Math.min(1, Math.max(0, (p - 0.14) / 0.68));
      const shown = Math.round(fp * floorsN);
      buildPlot.classList.toggle('on', p > 0.03);
      buildFloors.forEach((f, i) => f.classList.toggle('on', i < shown));
      buildSvg.classList.toggle('lit', p > 0.88);
      buildSvg.style.transform = `perspective(1600px) rotateY(${(-10 + p * 20).toFixed(2)}deg) rotateX(${(8 - p * 6).toFixed(2)}deg) scale(${(0.94 + p * 0.06).toFixed(3)})`;
      if (buildCrane) buildCrane.style.transform = `translateY(${-shown * 21}px)`;
      const stepIdx = p < 0.14 ? 0 : p < 0.3 ? 1 : p < 0.86 ? 2 : 3;
      buildSteps.forEach((li, i) => li.classList.toggle('on', i === stepIdx));
      if (buildFloorEl) buildFloorEl.textContent = String(shown).padStart(2, '0');
      if (buildBar) buildBar.style.transform = `scaleX(${p.toFixed(3)})`;
    }

    // Detail page photo: slow zoom-out as you scroll
    if (galleryImg) {
      const p = Math.min(1, y / (vh * 0.9));
      galleryImg.style.transform = `scale(${(1.08 - p * 0.08).toFixed(4)}) translate3d(0, ${(p * 30).toFixed(1)}px, 0)`;
    }
    if (headH1 && !heroBg) headH1.style.transform = `translate3d(0, ${(Math.min(y, 400) * 0.12).toFixed(1)}px, 0)`;
    ticking = false;
  };
  window.addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(frame); } }, { passive: true });
  frame();

  if (finePointer) {
    // Magnetic buttons
    $$('[data-magnetic], .btn-primary.btn-lg').forEach(b => {
      b.addEventListener('pointermove', e => {
        const r = b.getBoundingClientRect();
        b.style.transform = `translate(${((e.clientX - r.left - r.width / 2) * 0.22).toFixed(1)}px, ${((e.clientY - r.top - r.height / 2) * 0.3).toFixed(1)}px)`;
      });
      b.addEventListener('pointerleave', () => { b.style.transform = ''; });
    });

    // Hero cards catch the light
    $$('.float-card').forEach(fc => fc.addEventListener('pointermove', e => {
      const r = fc.getBoundingClientRect();
      fc.style.setProperty('--gx', ((e.clientX - r.left) / r.width * 100).toFixed(1) + '%');
      fc.style.setProperty('--gy', ((e.clientY - r.top) / r.height * 100).toFixed(1) + '%');
    }));

    // "View" cursor label over listing photos
    const tag = document.createElement('div');
    tag.className = 'cursor-tag';
    tag.textContent = 'View';
    document.body.appendChild(tag);
    let tx = -200, ty = -200, cx = -200, cy = -200, on = false;
    document.addEventListener('pointermove', e => {
      tx = e.clientX; ty = e.clientY;
      const over = e.target.closest('.p-media, .city, .sc-media');
      if (!!over !== on) { on = !!over; tag.classList.toggle('on', on); }
    });
    const follow = () => {
      cx += (tx - cx) * 0.2; cy += (ty - cy) * 0.2;
      tag.style.transform = `translate3d(${cx.toFixed(1)}px, ${cy.toFixed(1)}px, 0) scale(${on ? 1 : 0})`;
      requestAnimationFrame(follow);
    };
    follow();
  }
})();

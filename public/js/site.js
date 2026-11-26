/* =========================================================
   Vivet Hotel — guest website interactions (vanilla JS)
   ========================================================= */
(() => {
  'use strict';
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
  const lerp = (a, b, t) => a + (b - a) * t;
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const finePointer = matchMedia('(pointer: fine)').matches;
  const desktop = () => matchMedia('(min-width: 861px)').matches;
  const CFG = window.VIVET || { rooms: [], endpoints: {} };
  const csrf = $('meta[name="csrf-token"]')?.content;

  /* ---------- Scroll loop (one rAF for everything) ---------- */
  const onScroll = [];
  let ticking = false;
  const runScroll = () => { ticking = false; const y = scrollY; onScroll.forEach((fn) => fn(y)); };
  addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(runScroll); } }, { passive: true });
  addEventListener('resize', () => requestAnimationFrame(runScroll));

  /* ---------- Header, progress, dots, mobile CTA ---------- */
  const header = $('#siteHeader');
  const bar = $('#progress');
  const mobileBook = $('.mobile-book');
  const hero = $('.hero');
  onScroll.push((y) => {
    header.classList.toggle('solid', y > 40);
    const max = document.documentElement.scrollHeight - innerHeight;
    bar.style.transform = `scaleX(${max > 0 ? y / max : 0})`;
    const bookTop = $('#availability').getBoundingClientRect();
    mobileBook?.classList.toggle('show', y > hero.offsetHeight * 0.7 && !(bookTop.top < innerHeight && bookTop.bottom > 0));
  });

  const toggle = $('#navToggle'), nav = $('#mainNav');
  toggle.addEventListener('click', () => {
    const open = nav.classList.toggle('open');
    toggle.setAttribute('aria-expanded', String(open));
  });
  $$('a', nav).forEach((a) => a.addEventListener('click', () => { nav.classList.remove('open'); toggle.setAttribute('aria-expanded', 'false'); }));

  const dots = $('#dots');
  const sections = $$('[data-dot]').map((d) => document.getElementById(d.dataset.dot)).filter(Boolean);
  const darkSections = new Set(['top', 'experience', 'hotel-spaces', 'availability']);
  const secObs = new IntersectionObserver((entries) => {
    entries.forEach((e) => {
      if (!e.isIntersecting) return;
      const id = e.target.id;
      $$('[data-dot]').forEach((d) => d.classList.toggle('on', d.dataset.dot === id));
      $$('a', nav).forEach((a) => a.classList.toggle('on', a.getAttribute('href') === '#' + id));
      dots.classList.toggle('light', darkSections.has(id));
    });
  }, { rootMargin: '-45% 0px -50% 0px' });
  sections.forEach((s) => secObs.observe(s));

  /* ---------- Sakura petals in the brand panel (pushed by the cursor) ---------- */
  (function petals() {
    const canvas = $('.petal-canvas'); if (!canvas || reduce) return;
    const ctx = canvas.getContext('2d');
    const brand = canvas.parentElement;
    let w, h, mouse = { x: -999, y: -999 };
    const dpr = Math.min(2, devicePixelRatio || 1);
    const size = () => { w = brand.offsetWidth; h = brand.offsetHeight; canvas.width = w * dpr; canvas.height = h * dpr; ctx.setTransform(dpr, 0, 0, dpr, 0, 0); };
    size(); addEventListener('resize', size);
    const P = Array.from({ length: 9 }, () => ({ x: Math.random() * 200, y: Math.random() * 60 - 60, vx: 0, vy: 0, r: Math.random() * Math.PI, s: 0.6 + Math.random() * 0.6, sp: 0.25 + Math.random() * 0.35 }));
    brand.addEventListener('pointermove', (e) => { const b = brand.getBoundingClientRect(); mouse = { x: e.clientX - b.left, y: e.clientY - b.top }; });
    brand.addEventListener('pointerleave', () => { mouse = { x: -999, y: -999 }; });
    (function frame(t) {
      ctx.clearRect(0, 0, w, h);
      P.forEach((p, i) => {
        const dx = p.x - mouse.x, dy = p.y - mouse.y, d = Math.hypot(dx, dy);
        if (d < 40) { p.vx += dx / d * 0.6; p.vy += dy / d * 0.3; }
        p.vx *= 0.94; p.vy *= 0.94;
        p.x += p.vx + Math.sin(t / 900 + i) * 0.3;
        p.y += p.sp + p.vy;
        p.r += 0.02;
        if (p.y > h + 10) { p.y = -10; p.x = Math.random() * w; }
        if (p.x > w + 10) p.x = -10; if (p.x < -10) p.x = w + 10;
        ctx.save(); ctx.translate(p.x, p.y); ctx.rotate(p.r); ctx.scale(p.s, p.s);
        const g = ctx.createLinearGradient(-5, -6, 5, 6); g.addColorStop(0, 'rgba(255,224,232,.92)'); g.addColorStop(1, 'rgba(224,151,174,.65)');
        ctx.fillStyle = g; ctx.beginPath(); ctx.ellipse(0, 0, 4.5, 6.5, 0, 0, Math.PI * 2); ctx.fill(); ctx.restore();
      });
      requestAnimationFrame(frame);
    })(0);
  })();

  /* ---------- Hero: split title, parallax, floating cards ---------- */
  const title = $('[data-split]');
  if (title) {
    const walk = (node, delay) => {
      [...node.childNodes].forEach((n) => {
        if (n.nodeType === 3) {
          const frag = document.createDocumentFragment();
          n.textContent.split(/(\s+)/).forEach((part) => {
            if (!part) return;
            if (/^\s+$/.test(part)) { frag.appendChild(document.createTextNode(' ')); return; }
            const w = document.createElement('span'); w.className = 'w';
            const i = document.createElement('span'); i.textContent = part; i.style.transitionDelay = (delay.v += 70) + 'ms';
            w.appendChild(i); frag.appendChild(w);
          });
          n.replaceWith(frag);
        } else if (n.nodeType === 1) walk(n, delay);
      });
    };
    walk(title, { v: 100 });
    requestAnimationFrame(() => setTimeout(() => title.classList.add('go'), 80));
  }
  const heroImg = $('.hero-img');
  if (!reduce) onScroll.push((y) => { if (y < innerHeight * 1.2) heroImg.style.translate = `0 ${y * 0.28}px`; });
  if (finePointer && !reduce) {
    hero.addEventListener('pointermove', (e) => {
      const cx = e.clientX / innerWidth - 0.5, cy = e.clientY / innerHeight - 0.5;
      $$('.float-card').forEach((c) => { const d = parseFloat(c.dataset.depth); c.style.transform = `translate(${-cx * 60 * d}px, ${-cy * 50 * d}px)`; });
    });
  }

  /* ---------- Reveal on scroll ---------- */
  const revObs = new IntersectionObserver((entries) => entries.forEach((e) => {
    if (e.isIntersecting) { e.target.classList.add('in'); revObs.unobserve(e.target); }
  }), { threshold: 0.15 });
  $$('.reveal').forEach((el) => revObs.observe(el));

  /* ---------- Magnetic buttons ---------- */
  if (finePointer && !reduce) {
    $$('.magnetic').forEach((b) => {
      b.addEventListener('pointermove', (e) => {
        const r = b.getBoundingClientRect();
        b.style.transform = `translate(${(e.clientX - r.left - r.width / 2) * 0.25}px, ${(e.clientY - r.top - r.height / 2) * 0.35}px)`;
      });
      b.addEventListener('pointerleave', () => { b.style.transform = ''; });
    });
  }

  /* ---------- A day at Vivet: sky, sun/moon, clock ---------- */
  (function story() {
    const sec = $('#experience'); if (!sec) return;
    const sky = $('#sky'), orb = $('#orb'), clockHand = $('#clock i');
    const imgs = $$('.stage-img'), steps = $$('.step');
    const no = $('#stageNo'), phase = $('#stagePhase');
    // Keyframe per step: sky top, sky bottom, orb type, orb x/y (fraction of viewport), stars, clock hour.
    const K = [
      ['#7fa7c0', '#f3dcae', 'sun', 0.40, 0.16, 0, 14],
      ['#86a3b5', '#f0cf98', 'sun', 0.33, 0.26, 0, 15.5],
      ['#c48a61', '#f4c27a', 'sun', 0.24, 0.48, 0, 17.5],
      ['#4e4566', '#d4845f', 'sun', 0.12, 0.82, 0.15, 19],
      ['#1c2540', '#3b3f62', 'moon', 0.08, 0.40, 0.8, 21.5],
      ['#0f1528', '#1f2a48', 'moon', 0.30, 0.16, 1, 24.5],
      ['#9cc3d6', '#f6e2b8', 'sun', 0.06, 0.62, 0, 31.5],
      ['#8fb6cf', '#f4e3bf', 'sun', 0.26, 0.24, 0, 34.5],
    ];
    const hex = (h) => [1, 3, 5].map((i) => parseInt(h.substr(i, 2), 16));
    const mix = (a, b, t) => { const A = hex(a), B = hex(b); return `rgb(${A.map((v, i) => Math.round(lerp(v, B[i], t))).join(',')})`; };
    let current = -1;
    const setStep = (i) => {
      if (i === current) return; current = i;
      imgs.forEach((im, j) => im.classList.toggle('on', j === i));
      steps.forEach((s, j) => s.classList.toggle('on', j === i));
      no.textContent = String(i + 1).padStart(2, '0');
      phase.textContent = steps[i]?.querySelector('.step-phase').textContent.split('·')[1]?.trim() || '';
    };
    onScroll.push(() => {
      const r = sec.getBoundingClientRect();
      const active = r.top < innerHeight * 0.6 && r.bottom > innerHeight * 0.4;
      sec.classList.toggle('active', active);
      // Which step is centred?
      let best = 0, bestD = Infinity;
      steps.forEach((s, i) => { const b = s.getBoundingClientRect(); const d = Math.abs(b.top + b.height / 2 - innerHeight / 2); if (d < bestD) { bestD = d; best = i; } });
      setStep(best);
      // Continuous position between steps for smooth sky + orb.
      const first = steps[0].getBoundingClientRect(), last = steps[steps.length - 1].getBoundingClientRect();
      const span = (last.top + last.height / 2) - (first.top + first.height / 2);
      const f = clamp((innerHeight / 2 - (first.top + first.height / 2)) / (span || 1), 0, 1) * (K.length - 1);
      const a = Math.floor(f), b = Math.min(K.length - 1, a + 1), t = f - a;
      const A = K[a], B = K[b];
      sky.style.setProperty('--sky-top', mix(A[0], B[0], t));
      sky.style.setProperty('--sky-bot', mix(A[1], B[1], t));
      sky.style.setProperty('--stars', lerp(A[5], B[5], t));
      if (clockHand) clockHand.style.setProperty('--hand', `${lerp(A[6], B[6], t) / 12 * 360 + 180}deg`);
      let type, x, y, op = 1;
      if (A[2] === B[2]) { type = A[2]; x = lerp(A[3], B[3], t); y = lerp(A[4], B[4], t); }
      else if (t < 0.5) { type = A[2]; x = A[3] + t * 0.12; y = A[4] + t * 0.5; op = 1 - t * 2; }
      else { type = B[2]; x = B[3] - (1 - t) * 0.12; y = B[4] + (1 - t) * 0.5; op = (t - 0.5) * 2; }
      orb.classList.toggle('moon', type === 'moon');
      orb.style.transform = `translate(${x * innerWidth}px, ${y * innerHeight}px)`;
      orb.style.opacity = active ? op : 0;
    });
  })();

  /* ---------- Rooms explorer ---------- */
  let party = 2;
  const deck = $('#roomDeck');
  const people = $('#partyPeople');
  const renderParty = () => {
    const have = $$('.person:not(.out)', people).length;
    if (party > have) for (let i = have; i < party; i++) { const p = document.createElement('i'); p.className = 'person'; p.style.animationDelay = (i - have) * 60 + 'ms'; people.appendChild(p); }
    else $$('.person:not(.out)', people).slice(party).forEach((p) => { p.classList.add('out'); setTimeout(() => p.remove(), 260); });
    $('#partyCount').textContent = party; $('#partyWord').textContent = party === 1 ? 'guest' : 'guests';
    // FLIP reorder: rooms that fit come first.
    const cards = $$('.room-card', deck);
    const before = new Map(cards.map((c) => [c, c.getBoundingClientRect()]));
    cards.sort((x, y) => (+(+y.dataset.max >= party) - +(+x.dataset.max >= party)) || (+x.dataset.order - +y.dataset.order));
    cards.forEach((c) => { c.classList.toggle('nofit', +c.dataset.max < party); deck.appendChild(c); });
    if (!reduce) cards.forEach((c) => {
      const a = before.get(c), b = c.getBoundingClientRect();
      const dx = a.left - b.left, dy = a.top - b.top;
      if (dx || dy) c.animate([{ translate: `${dx}px ${dy}px` }, { translate: '0 0' }], { duration: 600, easing: 'cubic-bezier(.2,.75,.2,1)' });
    });
  };
  $$('.room-card', deck).forEach((c, i) => { c.dataset.order = i; });
  $$('[data-party]').forEach((b) => b.addEventListener('click', () => { party = clamp(party + +b.dataset.party, 1, 6); renderParty(); }));
  renderParty();

  if (finePointer && !reduce) {
    $$('.tilt').forEach((c) => {
      c.addEventListener('pointermove', (e) => {
        const r = c.getBoundingClientRect();
        const rx = ((e.clientY - r.top) / r.height - 0.5) * -8, ry = ((e.clientX - r.left) / r.width - 0.5) * 10;
        c.style.transform = `perspective(900px) rotateX(${rx}deg) rotateY(${ry}deg) translateY(-6px)`;
      });
      c.addEventListener('pointerleave', () => { c.style.transform = ''; });
    });
  }

  // Drawer
  const drawer = $('#roomDrawer');
  let drawerRoom = null, lastFocus = null;
  const kes = (n) => 'KES ' + Number(n).toLocaleString();
  const openDrawer = (id) => {
    const r = CFG.rooms.find((x) => String(x.id) === String(id)); if (!r) return;
    drawerRoom = r; lastFocus = document.activeElement;
    $('#drawerPhoto').style.backgroundImage = r.bg ? r.bg.replace(/^url/, 'url') : `url('${r.image}')`;
    $('#drawerMeta').textContent = 'Room collection';
    $('#drawerTitle').textContent = r.name;
    $('#drawerDesc').textContent = r.desc || '';
    $('#drawerGuests').textContent = 'Up to ' + r.max;
    $('#drawerBeds').textContent = r.beds || 'Ask us';
    $('#drawerRate').textContent = CFG.showRates && r.rate ? kes(r.rate) + '/night' : 'On request';
    const ul = $('#drawerAmenities'); ul.innerHTML = '';
    (r.amenities || []).forEach((a, i) => { const li = document.createElement('li'); li.textContent = a; li.style.animationDelay = i * 60 + 'ms'; ul.appendChild(li); });
    drawer.hidden = false; document.body.style.overflow = 'hidden';
    $('.drawer-close', drawer).focus({ preventScroll: true });
  };
  const closeDrawer = () => { drawer.hidden = true; document.body.style.overflow = ''; lastFocus?.focus({ preventScroll: true }); };
  $$('.room-card', deck).forEach((c) => {
    c.addEventListener('click', () => openDrawer(c.dataset.type));
    c.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openDrawer(c.dataset.type); } });
  });
  $$('[data-close]', drawer).forEach((b) => b.addEventListener('click', closeDrawer));
  $('#drawerBook').addEventListener('click', () => {
    Booking.prefer(drawerRoom.id, party);
    closeDrawer();
    $('#availability').scrollIntoView({ behavior: reduce ? 'auto' : 'smooth' });
  });

  /* ---------- Hotel spaces: vertical scroll drives horizontal track ---------- */
  (function spaces() {
    const sec = $('#hotel-spaces'), track = $('#spacesTrack'), pbar = $('#spacesBar');
    if (!sec) return;
    const size = () => {
      if (!desktop()) { sec.style.removeProperty('--spaces-h'); track.style.transform = ''; return; }
      const dist = track.scrollWidth - innerWidth;
      sec.style.setProperty('--spaces-h', `${innerHeight + Math.max(0, dist)}px`);
    };
    size(); addEventListener('resize', size); addEventListener('load', size);
    onScroll.push(() => {
      if (!desktop()) return;
      const r = sec.getBoundingClientRect();
      const total = sec.offsetHeight - innerHeight;
      const p = clamp(-r.top / (total || 1), 0, 1);
      const dist = track.scrollWidth - innerWidth;
      track.style.transform = `translate3d(${-p * dist}px,0,0)`;
      pbar.style.transform = `scaleX(${p})`;
      if (!reduce) $$('.space-img', track).forEach((im) => {
        const b = im.parentElement.getBoundingClientRect();
        const c = (b.left + b.width / 2) / innerWidth - 0.5;
        im.style.transform = `scale(1.15) translateX(${c * -40}px)`;
      });
    });
  })();

  /* ---------- Gallery wall (drag to pan) + lightbox (zoom) ---------- */
  (function gallery() {
    const vp = $('#wall'), wall = $('#wallInner'), sec = $('#gallery');
    if (!vp) return;
    let x = 0, y = 0, vx = 0, vy = 0, dragging = false, moved = 0, sx = 0, sy = 0, lastT = 0, raf;
    const bounds = () => ({ minX: Math.min(0, vp.clientWidth - wall.scrollWidth), minY: Math.min(0, vp.clientHeight - wall.scrollHeight) });
    const apply = () => { wall.style.transform = `translate3d(${x}px,${y}px,0)`; };
    const center = () => { const b = bounds(); x = b.minX / 2; y = b.minY / 2; apply(); };
    addEventListener('load', center); center();
    const glide = () => {
      if (dragging) return;
      const b = bounds();
      x += vx; y += vy; vx *= 0.93; vy *= 0.93;
      if (x > 0) { x *= 0.85; vx = 0; } if (x < b.minX) { x = b.minX + (x - b.minX) * 0.85; vx = 0; }
      if (y > 0) { y *= 0.85; vy = 0; } if (y < b.minY) { y = b.minY + (y - b.minY) * 0.85; vy = 0; }
      apply();
      if (Math.abs(vx) > 0.1 || Math.abs(vy) > 0.1 || x > 0.5 || y > 0.5 || x < b.minX - 0.5 || y < b.minY - 0.5) raf = requestAnimationFrame(glide);
    };
    vp.addEventListener('pointerdown', (e) => {
      if (sec.classList.contains('grid-mode')) return;
      dragging = true; moved = 0; sx = e.clientX; sy = e.clientY; lastT = performance.now(); vx = vy = 0;
      cancelAnimationFrame(raf); vp.setPointerCapture(e.pointerId);
    });
    vp.addEventListener('pointermove', (e) => {
      if (!dragging) return;
      const dx = e.clientX - sx, dy = e.clientY - sy, now = performance.now(), dt = Math.max(1, now - lastT);
      x += dx; y += dy; vx = dx / dt * 16; vy = dy / dt * 16; moved += Math.abs(dx) + Math.abs(dy);
      sx = e.clientX; sy = e.clientY; lastT = now; apply();
    });
    const end = (e) => {
      if (!dragging) return; dragging = false;
      if (moved < 6) { const fig = document.elementFromPoint(e.clientX, e.clientY)?.closest('.tile-ph'); if (fig) openLb(+fig.dataset.index); }
      else if (!reduce) raf = requestAnimationFrame(glide);
      else glide();
    };
    vp.addEventListener('pointerup', end); vp.addEventListener('pointercancel', end);
    vp.addEventListener('keydown', (e) => {
      const k = { ArrowLeft: [80, 0], ArrowRight: [-80, 0], ArrowUp: [0, 80], ArrowDown: [0, -80] }[e.key];
      if (!k) return; e.preventDefault(); const b = bounds();
      x = clamp(x + k[0], b.minX, 0); y = clamp(y + k[1], b.minY, 0); wall.style.transition = 'transform .3s'; apply(); setTimeout(() => wall.style.transition = '', 300);
    });
    $$('[data-view]').forEach((b) => b.addEventListener('click', () => {
      $$('[data-view]').forEach((o) => o.classList.toggle('on', o === b));
      sec.classList.toggle('grid-mode', b.dataset.view === 'grid');
      if (b.dataset.view === 'wall') center();
    }));
    // In grid mode, clicks open the lightbox directly.
    wall.addEventListener('click', (e) => { if (!sec.classList.contains('grid-mode')) return; const f = e.target.closest('.tile-ph'); if (f) openLb(+f.dataset.index); });

    // Lightbox
    const lb = $('#lightbox'), stage = $('#lbStage'), img = $('#lbImg'), cap = $('#lbCap');
    const figs = $$('.tile-ph', wall);
    let idx = 0, z = 1, px = 0, py = 0, pointers = new Map(), pinch0 = 0, z0 = 1, panStart = null, lastTap = 0;
    const setT = () => { img.style.transform = `translate(${px}px,${py}px) scale(${z})`; stage.style.cursor = z > 1 ? 'grab' : 'zoom-in'; };
    const zoom = (nz) => { z = clamp(nz, 1, 5); if (z === 1) { px = py = 0; } setT(); };
    function openLb(i) {
      idx = (i + figs.length) % figs.length;
      const im = figs[idx].querySelector('img');
      img.src = im.dataset.full || im.src; img.alt = im.alt; cap.textContent = figs[idx].querySelector('figcaption').textContent + `  ·  ${idx + 1} / ${figs.length}`;
      img.onerror = () => { if (im.dataset.fallback) img.src = im.dataset.fallback; };
      z = 1; px = py = 0; setT(); lb.hidden = false; document.body.style.overflow = 'hidden';
      $('[data-lb=close]', lb).focus({ preventScroll: true });
    }
    const closeLb = () => { lb.hidden = true; document.body.style.overflow = ''; vp.focus({ preventScroll: true }); };
    $$('[data-lb]', lb).forEach((b) => b.addEventListener('click', () => {
      ({ close: closeLb, next: () => openLb(idx + 1), prev: () => openLb(idx - 1), zoomin: () => zoom(z * 1.5), zoomout: () => zoom(z / 1.5), reset: () => zoom(1) })[b.dataset.lb]();
    }));
    stage.addEventListener('wheel', (e) => { e.preventDefault(); zoom(z * (e.deltaY < 0 ? 1.15 : 0.87)); }, { passive: false });
    stage.addEventListener('pointerdown', (e) => {
      stage.setPointerCapture(e.pointerId); pointers.set(e.pointerId, e);
      if (pointers.size === 2) { const [a, b] = [...pointers.values()]; pinch0 = Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY); z0 = z; }
      else { panStart = { x: e.clientX - px, y: e.clientY - py };
        const now = Date.now(); if (now - lastTap < 300) zoom(z > 1 ? 1 : 2.5); lastTap = now; }
    });
    stage.addEventListener('pointermove', (e) => {
      if (!pointers.has(e.pointerId)) return; pointers.set(e.pointerId, e);
      if (pointers.size === 2) { const [a, b] = [...pointers.values()]; zoom(z0 * Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY) / (pinch0 || 1)); }
      else if (z > 1 && panStart) { px = e.clientX - panStart.x; py = e.clientY - panStart.y; setT(); }
    });
    const up = (e) => { pointers.delete(e.pointerId); if (pointers.size < 2) pinch0 = 0; if (!pointers.size) panStart = null; };
    stage.addEventListener('pointerup', up); stage.addEventListener('pointercancel', up);
    stage.addEventListener('click', (e) => { if (e.target === stage && z === 1) closeLb(); });
    addEventListener('keydown', (e) => {
      if (!lb.hidden) {
        if (e.key === 'Escape') closeLb(); if (e.key === 'ArrowRight') openLb(idx + 1); if (e.key === 'ArrowLeft') openLb(idx - 1);
        if (e.key === '+' || e.key === '=') zoom(z * 1.5); if (e.key === '-') zoom(z / 1.5);
      } else if (!drawer.hidden && e.key === 'Escape') closeDrawer();
    });
  })();

  /* ---------- Dining (tap to reveal on touch) ---------- */
  $$('.dish').forEach((d) => d.addEventListener('click', () => {
    const open = !d.classList.contains('open');
    $$('.dish').forEach((o) => { o.classList.remove('open'); o.setAttribute('aria-expanded', 'false'); });
    if (open) { d.classList.add('open'); d.setAttribute('aria-expanded', 'true'); }
  }));

  /* ---------- Videos: load & play only when visible ---------- */
  const vidObs = new IntersectionObserver((entries) => entries.forEach((e) => {
    const v = e.target, card = v.closest('.moment');
    if (e.isIntersecting) {
      if (!v.src) v.src = v.dataset.src;
      if (!reduce && !card.dataset.userPaused) v.play().then(() => card.classList.add('playing')).catch(() => {});
    } else { v.pause(); card.classList.remove('playing'); }
  }), { threshold: 0.5 });
  $$('.moment video').forEach((v) => {
    vidObs.observe(v);
    v.addEventListener('timeupdate', () => { if (v.currentTime >= 12) v.currentTime = 0; });
  });
  $$('.moment .play').forEach((b) => b.addEventListener('click', () => {
    const card = b.closest('.moment'), v = $('video', card);
    if (!v.src) v.src = v.dataset.src;
    if (v.paused) { v.play(); card.classList.add('playing'); delete card.dataset.userPaused; }
    else { v.pause(); card.classList.remove('playing'); card.dataset.userPaused = '1'; }
  }));

  /* ---------- FAQ: smooth open/close ---------- */
  $$('.qa').forEach((d) => {
    const sum = $('summary', d), body = $('.qa-body', d);
    sum.addEventListener('click', (e) => {
      if (reduce) return;
      e.preventDefault();
      if (d.open) {
        body.animate([{ height: body.offsetHeight + 'px', opacity: 1 }, { height: '0px', opacity: 0 }], { duration: 300, easing: 'ease' }).onfinish = () => { d.open = false; };
      } else {
        d.open = true; const h = body.offsetHeight;
        body.animate([{ height: '0px', opacity: 0 }, { height: h + 'px', opacity: 1 }], { duration: 380, easing: 'cubic-bezier(.2,.75,.2,1)' });
      }
    });
  });

  /* ---------- Planning line draws in ---------- */
  const plan = $('#planLine');
  if (plan) new IntersectionObserver(([e], o) => { if (e.isIntersecting) { plan.querySelector('path').style.setProperty('--draw', 0); o.disconnect(); } }, { threshold: 0.4 }).observe(plan);

  /* =========================================================
     Booking: calendar → availability → details → request
     ========================================================= */
  const Booking = (() => {
    const today = new Date(CFG.today + 'T00:00:00');
    const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    const pretty = (d) => d.toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' });
    const maxDate = new Date(today); maxDate.setFullYear(maxDate.getFullYear() + 1);
    let view = new Date(today.getFullYear(), today.getMonth(), 1);
    let start = null, end = null, hover = null, guests = 2, preferred = null, chosen = null, lastResults = [];

    const months = $('#calMonths');
    const nights = () => (start && end ? Math.round((end - start) / 86400000) : 0);

    function render() {
      months.innerHTML = '';
      for (let m = 0; m < 2; m++) {
        const first = new Date(view.getFullYear(), view.getMonth() + m, 1);
        const box = document.createElement('div'); box.className = 'month';
        box.innerHTML = `<h4>${first.toLocaleDateString('en-GB', { month: 'long', year: 'numeric' })}</h4><div class="days"></div>`;
        const grid = $('.days', box);
        ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'].forEach((d) => { const s = document.createElement('span'); s.className = 'dow'; s.textContent = d; grid.appendChild(s); });
        const pad = (first.getDay() + 6) % 7;
        for (let i = 0; i < pad; i++) grid.appendChild(document.createElement('span'));
        const dim = new Date(first.getFullYear(), first.getMonth() + 1, 0).getDate();
        for (let d = 1; d <= dim; d++) {
          const date = new Date(first.getFullYear(), first.getMonth(), d);
          const b = document.createElement('button'); b.type = 'button'; b.className = 'day'; b.textContent = d; b.dataset.date = iso(date);
          b.setAttribute('aria-label', date.toDateString());
          if (date < today || date > maxDate) b.disabled = true;
          if (+date === +today) b.classList.add('today');
          grid.appendChild(b);
        }
        months.appendChild(box);
      }
      paint();
    }
    function paint() {
      $$('.day', months).forEach((b) => {
        const t = new Date(b.dataset.date + 'T00:00:00');
        b.classList.toggle('start', !!start && +t === +start);
        b.classList.toggle('end', !!end && +t === +end);
        b.classList.toggle('in-range', !!(start && end && t > start && t < end));
        b.classList.toggle('preview', !!(start && !end && hover && t > start && t <= hover));
        b.setAttribute('aria-pressed', String(!!((start && +t === +start) || (end && +t === +end))));
      });
      $('#selIn').textContent = start ? pretty(start) : 'Select a date';
      $('#selOut').textContent = end ? pretty(end) : start ? 'Select check-out' : '—';
      $('#selNights').textContent = nights() || '—';
      $('#selGuests').textContent = guests;
      $('#btnCheck').disabled = !(start && end);
      $('#calErr').textContent = nights() > 30 ? 'A single request can cover at most 30 nights.' : '';
      if (nights() > 30) $('#btnCheck').disabled = true;
    }
    months.addEventListener('click', (e) => {
      const b = e.target.closest('.day'); if (!b || b.disabled) return;
      const t = new Date(b.dataset.date + 'T00:00:00');
      if (!start || end || t <= start) { start = t; end = null; } else { end = t; }
      paint();
    });
    months.addEventListener('pointerover', (e) => { const b = e.target.closest('.day'); if (b && start && !end) { hover = new Date(b.dataset.date + 'T00:00:00'); paint(); } });
    $('#calPrev').addEventListener('click', () => { const p = new Date(view.getFullYear(), view.getMonth() - 1, 1); if (p >= new Date(today.getFullYear(), today.getMonth(), 1)) { view = p; render(); } });
    $('#calNext').addEventListener('click', () => { const n = new Date(view.getFullYear(), view.getMonth() + 1, 1); if (n <= maxDate) { view = n; render(); } });
    $$('[data-g]').forEach((b) => b.addEventListener('click', () => { guests = clamp(guests + +b.dataset.g, 1, 8); paint(); }));

    function go(step) {
      $$('.bpanel').forEach((p) => p.classList.toggle('on', +p.dataset.panel === step));
      $$('.book-steps li').forEach((li) => { const s = +li.dataset.bstep; li.classList.toggle('on', s === step); li.classList.toggle('done', s < step); });
    }
    $$('[data-goto]').forEach((b) => b.addEventListener('click', () => {
      const s = +b.dataset.goto;
      if (b.id === 'btnAnother') { start = end = null; chosen = null; $('#requestForm').reset(); paint(); }
      go(s);
    }));

    async function check() {
      const btn = $('#btnCheck'); btn.disabled = true; btn.textContent = 'Checking…';
      try {
        const p = new URLSearchParams({ check_in: iso(start), check_out: iso(end), guests });
        const res = await fetch(CFG.endpoints.availability + '?' + p, { headers: { Accept: 'application/json' } });
        const data = await res.json();
        if (!res.ok) { $('#calErr').textContent = data.message || 'Please check your dates.'; return; }
        lastResults = data.room_types;
        showResults(data);
        go(2);
      } catch (e) {
        $('#calErr').textContent = 'We could not check availability right now. Please try again or contact the hotel.';
      } finally { btn.textContent = 'See available rooms'; paint(); }
    }
    $('#btnCheck').addEventListener('click', check);

    function showResults(data) {
      const wrap = $('#results'); wrap.innerHTML = '';
      const free = data.room_types.filter((t) => t.fits_party && t.available_rooms > 0).length;
      $('#resultsSummary').textContent = `${pretty(start)} → ${pretty(end)} · ${nights()} night${nights() > 1 ? 's' : ''} · ${guests} guest${guests > 1 ? 's' : ''} — ${free ? free + ' room type' + (free > 1 ? 's' : '') + ' available' : 'no rooms free'}`;
      data.room_types.forEach((t, i) => {
        const ok = t.fits_party && t.available_rooms > 0;
        const b = document.createElement('button'); b.type = 'button'; b.className = 'result'; b.disabled = !ok; b.style.animationDelay = i * 80 + 'ms';
        const room = CFG.rooms.find((r) => r.id === t.id);
        b.innerHTML = `<div class="r-img"></div><div class="r-body"><h4></h4><span class="r-avail"></span><span class="r-price"></span></div>`;
        $('.r-img', b).style.backgroundImage = room?.bg || `url('${t.image}')`;
        $('h4', b).textContent = t.name;
        const av = $('.r-avail', b);
        if (!t.fits_party) { av.textContent = `Holds up to ${t.max_occupancy}`; av.classList.add('none'); }
        else if (!t.available_rooms) { av.textContent = 'Fully booked for these dates'; av.classList.add('none'); }
        else { av.textContent = t.available_rooms <= 2 ? `Only ${t.available_rooms} left` : `${t.available_rooms} rooms free`; if (t.available_rooms <= 2) av.classList.add('low'); }
        $('.r-price', b).textContent = data.show_rates && t.estimated_total ? `${kes(t.estimated_total)} for ${t.nights} night${t.nights > 1 ? 's' : ''} (estimate)` : 'Rate confirmed by our team';
        if (preferred && t.id === preferred && ok) { b.style.borderColor = 'var(--gold)'; b.animate([{ boxShadow: '0 0 0 0 rgba(165,133,60,.6)' }, { boxShadow: '0 0 0 14px rgba(165,133,60,0)' }], { duration: 1200, iterations: 2 }); }
        b.addEventListener('click', () => { chosen = t; $('#detailsSummary').textContent = `${t.name} · ${pretty(start)} → ${pretty(end)} · ${guests} guest${guests > 1 ? 's' : ''}`; go(3); $('#requestForm [name=first_name]').focus({ preventScroll: true }); });
        wrap.appendChild(b);
      });
      if (!free) {
        const p = document.createElement('p'); p.className = 'muted'; p.style.gridColumn = '1/-1';
        p.textContent = 'Nothing is free for these dates and party size. Try different dates, fewer guests per room, or contact the hotel.';
        wrap.appendChild(p);
      }
    }

    const form = $('#requestForm');
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      $$('.fl', form).forEach((l) => l.classList.remove('bad'));
      const err = $('#formErr'); err.textContent = '';
      // Client-side checks first (the server validates again).
      const fd = new FormData(form);
      const bad = [];
      ['first_name', 'last_name', 'email', 'phone'].forEach((n) => { if (!String(fd.get(n) || '').trim()) bad.push(n); });
      if (fd.get('email') && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(fd.get('email'))) bad.push('email');
      if (fd.get('phone') && !/^[0-9+\-\s()]{7,30}$/.test(fd.get('phone'))) bad.push('phone');
      bad.forEach((n) => form.querySelector(`[name=${n}]`).closest('.fl').classList.add('bad'));
      if (bad.length) { err.textContent = 'Please complete the highlighted fields.'; return; }
      if (!fd.get('consent')) { err.textContent = 'Please tick the consent box so we can respond to your request.'; return; }

      fd.set('check_in_date', iso(start)); fd.set('check_out_date', iso(end));
      fd.set('number_of_guests', guests); fd.set('room_type_id', chosen.id);
      const btn = $('#btnSend'); btn.disabled = true; btn.textContent = 'Sending…';
      try {
        const res = await fetch(CFG.endpoints.request, { method: 'POST', body: fd, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf } });
        const data = await res.json().catch(() => ({}));
        if (res.status === 419) { err.textContent = 'Your session expired. Please refresh the page and try again.'; return; }
        if (res.status === 429) { err.textContent = 'Too many requests. Please wait a minute and try again.'; return; }
        if (!res.ok) {
          const errors = data.errors || {};
          Object.keys(errors).forEach((k) => form.querySelector(`[name=${k}]`)?.closest('.fl')?.classList.add('bad'));
          err.textContent = Object.values(errors)[0]?.[0] || data.message || 'Something went wrong. Please try again.';
          return;
        }
        $('#tName').textContent = fd.get('first_name');
        $('#tRoom').textContent = data.room_type; $('#tIn').textContent = data.check_in; $('#tOut').textContent = data.check_out; $('#tNights').textContent = data.nights;
        $('#tRef').textContent = data.reference || '—';
        const stamp = $('.stamp'); stamp.style.animation = 'none'; stamp.offsetHeight; stamp.style.animation = '';
        go(4);
      } catch (e2) {
        err.textContent = 'We could not send your request. Please check your connection and try again.';
      } finally { btn.disabled = false; btn.textContent = 'Send reservation request'; }
    });

    // Quick book bar in the hero
    const qb = $('#quickBook');
    const qIn = $('[name=check_in]', qb), qOut = $('[name=check_out]', qb);
    qIn.min = CFG.today; qOut.min = CFG.today;
    qIn.addEventListener('change', () => { qOut.min = qIn.value; if (qOut.value && qOut.value <= qIn.value) qOut.value = ''; });
    qb.addEventListener('submit', (e) => {
      e.preventDefault();
      if (!qIn.value || !qOut.value || qOut.value <= qIn.value) { (qOut.value ? qIn : qOut).focus(); qOut.setCustomValidity(qOut.value && qOut.value <= qIn.value ? 'Choose a check-out date after check-in.' : ''); qOut.reportValidity(); qOut.setCustomValidity(''); return; }
      start = new Date(qIn.value + 'T00:00:00'); end = new Date(qOut.value + 'T00:00:00'); guests = +$('[name=guests]', qb).value;
      view = new Date(start.getFullYear(), start.getMonth(), 1); render();
      $('#availability').scrollIntoView({ behavior: reduce ? 'auto' : 'smooth' });
      check();
    });

    render();
    return {
      prefer(id, g) {
        preferred = id; guests = clamp(g, 1, 8); paint();
        if (start && end) check(); else go(1);
      },
    };
  })();

  runScroll();
})();

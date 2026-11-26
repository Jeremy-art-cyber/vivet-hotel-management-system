/* Vivet Hotel Management — small progressive enhancements for staff pages */
(function () {
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];

  // Mobile sidebar
  const menu = $('[data-menu]');
  const side = $('#sidebar');
  if (menu && side) {
    menu.addEventListener('click', () => {
      const open = side.classList.toggle('open');
      menu.setAttribute('aria-expanded', String(open));
    });
    document.addEventListener('click', (e) => {
      if (side.classList.contains('open') && !side.contains(e.target) && !menu.contains(e.target)) side.classList.remove('open');
    });
  }

  // Dismissible alerts
  $$('[data-dismiss] button').forEach((b) => b.addEventListener('click', () => b.parentElement.remove()));
  setTimeout(() => $$('.alert-success[data-dismiss]').forEach((a) => { a.style.transition = 'opacity .4s'; a.style.opacity = 0; setTimeout(() => a.remove(), 400); }), 6000);

  // Confirm dangerous actions: <form data-confirm="Are you sure?">
  $$('form[data-confirm]').forEach((f) => f.addEventListener('submit', (e) => {
    if (!window.confirm(f.dataset.confirm)) e.preventDefault();
  }));

  // Auto-submit selects: <select data-autosubmit>
  $$('[data-autosubmit]').forEach((s) => s.addEventListener('change', () => s.form.submit()));

  // Animated counters: <span data-count="123">
  $$('[data-count]').forEach((el) => {
    const end = parseFloat(el.dataset.count) || 0;
    const prefix = el.dataset.prefix || '';
    const suffix = el.dataset.suffix || '';
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const t0 = performance.now();
    const step = (t) => {
      const p = Math.min(1, (t - t0) / 900);
      const v = end * (1 - Math.pow(1 - p, 3));
      el.textContent = prefix + Math.round(v).toLocaleString() + suffix;
      if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  });

  window.Vivet = { $, $$, csrf: () => $('meta[name="csrf-token"]').content };
})();

// Admin shell: phone menu open/close. Links are plain anchors (no click hijacking).
(() => {
  'use strict';
  const btn = document.querySelector('.adm-menu-btn');
  const nav = document.getElementById('adm-nav');
  if (!btn || !nav) return;
  const label = btn.querySelector('.adm-menu-label');
  const desktop = window.matchMedia('(min-width: 901px)');

  const setOpen = open => {
    nav.classList.toggle('is-open', open);
    btn.setAttribute('aria-expanded', String(open));
    label.textContent = open ? 'Close' : 'Menu';
  };
  btn.addEventListener('click', () => setOpen(!nav.classList.contains('is-open')));
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && nav.classList.contains('is-open')) { setOpen(false); btn.focus(); }
  });
  // Tap outside the open menu to close it.
  document.addEventListener('click', e => {
    if (nav.classList.contains('is-open') && !nav.contains(e.target) && !btn.contains(e.target)) setOpen(false);
  });
  desktop.addEventListener('change', e => { if (e.matches) setOpen(false); });
  window.addEventListener('pageshow', () => setOpen(false));
})();

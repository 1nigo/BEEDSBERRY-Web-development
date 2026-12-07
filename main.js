(() => {
  'use strict';
  const initNavigation = () => {
    const toggle = document.querySelector('.nav-toggle');
    const menu = document.getElementById('primary-navigation');
    if (!toggle || !menu) return;

    const setOpen = (open) => {
      toggle.setAttribute('aria-expanded', String(open));
      toggle.setAttribute('aria-label', open ? 'Close navigation menu' : 'Open navigation menu');
      menu.classList.toggle('is-open', open);
    };

    toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
    menu.addEventListener('click', (event) => {
      if (event.target.closest('a') && window.matchMedia('(max-width: 768px)').matches) setOpen(false);
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
        setOpen(false);
        toggle.focus();
      }
    });
    window.addEventListener('resize', () => {
      if (window.matchMedia('(min-width: 769px)').matches) setOpen(false);
    });
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initNavigation);
  else initNavigation();
  // Intentionally do not intercept anchor clicks: native Ctrl-click, middle-click,
  // open-in-new-tab, Back and Forward behavior must remain available.
})();

(function () {
  'use strict';

  const backdrop = document.querySelector('[data-backdrop]');
  const drawer = document.querySelector('[data-drawer]');
  const searchBar = document.querySelector('[data-search-bar]');
  const searchInput = document.querySelector('[data-search-input]');

  function closeAllOverlays() {
    if (drawer) drawer.classList.remove('is-open');
    if (searchBar) searchBar.classList.remove('is-open');
    if (backdrop) backdrop.classList.remove('is-open');
    document.querySelectorAll('[data-dropdown].is-open').forEach((el) => {
      el.classList.remove('is-open');
      const btn = el.querySelector('[data-dropdown-toggle]');
      if (btn) btn.setAttribute('aria-expanded', 'false');
    });
    document.body.style.overflow = '';
  }

  // Mobile drawer
  document.querySelectorAll('[data-drawer-open]').forEach((btn) => {
    btn.addEventListener('click', () => {
      closeAllOverlays();
      if (drawer) drawer.classList.add('is-open');
      if (backdrop) backdrop.classList.add('is-open');
      document.body.style.overflow = 'hidden';
    });
  });

  document.querySelectorAll('[data-drawer-close]').forEach((btn) => {
    btn.addEventListener('click', closeAllOverlays);
  });

  // Search overlay
  document.querySelectorAll('[data-search-open]').forEach((btn) => {
    btn.addEventListener('click', () => {
      closeAllOverlays();
      if (searchBar) searchBar.classList.add('is-open');
      if (backdrop) backdrop.classList.add('is-open');
      if (searchInput) setTimeout(() => searchInput.focus(), 80);
    });
  });

  document.querySelectorAll('[data-search-close]').forEach((btn) => {
    btn.addEventListener('click', closeAllOverlays);
  });

  if (backdrop) {
    backdrop.addEventListener('click', closeAllOverlays);
  }

  // Dropdown toggles
  document.querySelectorAll('[data-dropdown]').forEach((wrapper) => {
    const toggle = wrapper.querySelector('[data-dropdown-toggle]');
    if (!toggle) return;

    toggle.addEventListener('click', (e) => {
      e.stopPropagation();
      const willOpen = !wrapper.classList.contains('is-open');
      document.querySelectorAll('[data-dropdown].is-open').forEach((other) => {
        other.classList.remove('is-open');
        const otherBtn = other.querySelector('[data-dropdown-toggle]');
        if (otherBtn) otherBtn.setAttribute('aria-expanded', 'false');
      });
      wrapper.classList.toggle('is-open', willOpen);
      toggle.setAttribute('aria-expanded', String(willOpen));
    });
  });

  document.addEventListener('click', (e) => {
    if (!e.target.closest('[data-dropdown]')) {
      document.querySelectorAll('[data-dropdown].is-open').forEach((el) => {
        el.classList.remove('is-open');
        const btn = el.querySelector('[data-dropdown-toggle]');
        if (btn) btn.setAttribute('aria-expanded', 'false');
      });
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeAllOverlays();
  });

  // Product detail gallery switcher
  const mainImg = document.querySelector('[data-gallery-main]');
  const thumbBtns = document.querySelectorAll('[data-gallery-thumb]');
  if (mainImg && thumbBtns.length) {
    thumbBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const src = btn.getAttribute('data-src');
        const isCrop = btn.getAttribute('data-crop') === 'true';
        if (src) mainImg.setAttribute('src', src);
        mainImg.style.transform = isCrop ? 'scale(1.38)' : 'scale(1)';
        thumbBtns.forEach((b) => b.classList.remove('is-active'));
        btn.classList.add('is-active');
      });
    });
  }

  // Quantity stepper controls
  document.querySelectorAll('[data-qty]').forEach((wrap) => {
    const input = wrap.querySelector('input[type="number"]');
    const dec = wrap.querySelector('[data-qty-dec]');
    const inc = wrap.querySelector('[data-qty-inc]');
    if (!input) return;

    const min = parseInt(input.getAttribute('min') || '1', 10);
    const max = parseInt(input.getAttribute('max') || '100', 10);

    if (dec) {
      dec.addEventListener('click', () => {
        const current = parseInt(input.value || '1', 10);
        input.value = String(Math.max(min, current - 1));
      });
    }

    if (inc) {
      inc.addEventListener('click', () => {
        const current = parseInt(input.value || '1', 10);
        input.value = String(Math.min(max, current + 1));
      });
    }
  });

  // Accordion
  document.querySelectorAll('[data-accordion-trigger]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const item = btn.closest('.f-accordion__item');
      if (!item) return;
      const isOpen = item.classList.toggle('is-open');
      btn.setAttribute('aria-expanded', String(isOpen));
    });
  });

  // Dismissible flash messages
  document.querySelectorAll('[data-flash-close]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const flash = btn.closest('.f-flash');
      if (flash) flash.remove();
    });
  });
})();

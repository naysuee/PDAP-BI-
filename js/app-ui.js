// Shared interface polish: motion, navigation feedback, and form loading states.
(function () {
  'use strict';

  function createLoader() {
    const loader = document.createElement('div');
    loader.id = 'appLoadingOverlay';
    loader.setAttribute('aria-hidden', 'true');
    loader.innerHTML = '<div class="app-loader-card" role="status" aria-live="polite"><span class="app-spinner"></span><span class="app-loader-text">Loading…</span></div>';
    document.body.appendChild(loader);
    return loader;
  }

  function shouldShowNavigationLoader(link, event) {
    const href = link.getAttribute('href');
    return href && !href.startsWith('#') && !href.startsWith('javascript:') &&
      !link.hasAttribute('download') && link.target !== '_blank' &&
      !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey;
  }

  function init() {
    const loader = createLoader();
    const showLoader = (message) => {
      loader.querySelector('.app-loader-text').textContent = message || 'Loading…';
      loader.classList.add('is-visible');
      loader.setAttribute('aria-hidden', 'false');
    };

    requestAnimationFrame(() => document.body.classList.add('ui-ready'));

    document.addEventListener('click', (event) => {
      const link = event.target.closest('a');
      if (link && shouldShowNavigationLoader(link, event)) showLoader('Loading page…');
    });

    document.querySelectorAll('form').forEach((form) => {
      form.addEventListener('submit', () => showLoader('Working…'));
    });

    window.addEventListener('pageshow', () => {
      loader.classList.remove('is-visible');
      loader.setAttribute('aria-hidden', 'true');
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();

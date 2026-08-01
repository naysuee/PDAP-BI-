// js/darkmode.js
// Global dark mode controller for the DataPrep Platform.
// Uses localStorage key 'darkMode' ('true' => dark, anything else => light).

// ---- Early init: apply theme before page renders to prevent flashing ----
(function() {
  'use strict';
  const STORAGE_KEY = 'darkMode';
  const stored = localStorage.getItem(STORAGE_KEY);
  if (stored === 'true') {
    document.documentElement.classList.add('dark');
  } else {
    document.documentElement.classList.remove('dark');
  }
})();

// ---- Main controller ----
(function() {
  'use strict';

  const STORAGE_KEY = 'darkMode';

  function getStoredTheme() {
    return localStorage.getItem(STORAGE_KEY) === 'true';
  }

  function updateIcons(isDark) {
    const moon = document.getElementById('darkModeIconMoon');
    const sun = document.getElementById('darkModeIconSun');
    if (moon) moon.classList.toggle('hidden', isDark);
    if (sun) sun.classList.toggle('hidden', !isDark);
    if (typeof lucide !== 'undefined' && lucide.createIcons) {
      lucide.createIcons();
    }
  }

  function updateToggles(isDark) {
    document.querySelectorAll('#darkModeToggle, .dark-mode-toggle').forEach(toggle => {
      toggle.checked = isDark;
    });
  }

  function applyTheme(isDark) {
    const html = document.documentElement;
    html.classList.toggle('dark', isDark);
    updateToggles(isDark);
    updateIcons(isDark);
  }

  function init() {
    const isDark = getStoredTheme();
    applyTheme(isDark);

    document.querySelectorAll('#darkModeToggle, .dark-mode-toggle').forEach(toggle => {
      toggle.addEventListener('change', function() {
        const on = this.checked;
        localStorage.setItem(STORAGE_KEY, on ? 'true' : 'false');
        applyTheme(on);
      });
    });

    window.addEventListener('storage', (e) => {
      if (e.key === STORAGE_KEY) {
        applyTheme(e.newValue === 'true');
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();

// assets/js/sidebar.js
(function() {
  const STORAGE_KEY = 'sidebarOpenDropdowns';

  // Save currently open dropdown IDs
  function saveOpenDropdowns() {
    const ids = [];
    document.querySelectorAll('.dropdown-content:not(.hidden)').forEach(el => ids.push(el.id));
    localStorage.setItem(STORAGE_KEY, JSON.stringify(ids));
  }

  // Restore dropdowns from saved state
  function restoreOpenDropdowns() {
    const saved = localStorage.getItem(STORAGE_KEY);
    if (!saved) return;
    JSON.parse(saved).forEach(id => {
      const el = document.getElementById(id);
      if (el) {
        el.classList.remove('hidden');
        el.style.pointerEvents = 'auto';
        const toggle = document.querySelector(`[data-target="${id}"]`);
        if (toggle) {
          const arrow = toggle.querySelector('.arrow');
          if (arrow) arrow.classList.add('rotate-180');
        }
      }
    });
  }

  // Collapse all dropdowns (used only on sidebar collapse)
  function collapseAllDropdowns() {
    document.querySelectorAll('.dropdown-content').forEach(el => {
      el.classList.add('hidden');
      el.style.pointerEvents = 'none';
    });
    document.querySelectorAll('.arrow').forEach(arrow => arrow.classList.remove('rotate-180'));
    saveOpenDropdowns(); // save empty state
  }

  // Wait for DOM
  document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('sidebarToggle');
    if (!sidebar || !toggleBtn) return;

    // Restore immediately (before any user interaction)
    restoreOpenDropdowns();

    // Sidebar collapse / expand
    toggleBtn.addEventListener('click', () => {
      const isCollapsed = sidebar.classList.contains('w-20');
      if (isCollapsed) {
        // Expand
        sidebar.classList.remove('w-20', 'pointer-events-none');
        sidebar.classList.add('w-64');
        document.querySelectorAll('.sidebar-text').forEach(el => el.classList.remove('hidden'));
        document.querySelectorAll('.arrow').forEach(arrow => arrow.classList.remove('hidden'));
        document.querySelectorAll('.sidebar-link').forEach(link => link.classList.remove('justify-center'));
        document.querySelectorAll('.dropdown-toggle').forEach(btn => {
          btn.classList.add('justify-between');
          btn.classList.remove('justify-center');
        });
        // Restore saved open state
        restoreOpenDropdowns();
      } else {
        // Collapse
        sidebar.classList.remove('w-64');
        sidebar.classList.add('w-20', 'pointer-events-none');
        collapseAllDropdowns();
        document.querySelectorAll('.sidebar-text').forEach(el => el.classList.add('hidden'));
        document.querySelectorAll('.arrow').forEach(arrow => arrow.classList.add('hidden'));
        document.querySelectorAll('.sidebar-link').forEach(link => link.classList.add('justify-center'));
        document.querySelectorAll('.dropdown-toggle').forEach(btn => {
          btn.classList.remove('justify-between');
          btn.classList.add('justify-center');
        });
      }
    });

    // ---------- DROPDOWN TOGGLES (open/close, multiple allowed) ----------
    sidebar.addEventListener('click', function(e) {
      const toggle = e.target.closest('.dropdown-toggle');
      if (!toggle) return;
      e.preventDefault();
      e.stopPropagation();
      const targetId = toggle.getAttribute('data-target');
      const target = document.getElementById(targetId);
      const arrow = toggle.querySelector('.arrow');
      if (!target) return;

      const isHidden = target.classList.contains('hidden');
      if (isHidden) {
        // Open this dropdown
        target.classList.remove('hidden');
        target.style.pointerEvents = 'auto';
        if (arrow) arrow.classList.add('rotate-180');
      } else {
        // Close this dropdown only
        target.classList.add('hidden');
        target.style.pointerEvents = 'none';
        if (arrow) arrow.classList.remove('rotate-180');
      }
      saveOpenDropdowns();
    }, true);

    // Prevent clicks inside dropdowns from doing anything else
    document.querySelectorAll('.dropdown-content').forEach(el => {
      el.addEventListener('click', e => e.stopPropagation());
    });
  });

  // Save state when leaving the page
  window.addEventListener('beforeunload', saveOpenDropdowns);
})();
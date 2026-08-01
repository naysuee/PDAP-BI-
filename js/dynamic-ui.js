// js/dynamic-ui.js
// Dynamic UI Customization - live preview and color input sync
(function() {
  'use strict';

  // Sync color picker and text input
  function syncColorInputs() {
    document.querySelectorAll('.ui-color-input').forEach(colorInput => {
      const key = colorInput.getAttribute('data-preview');
      const textInput = document.querySelector('.ui-color-text[data-preview="' + key + '"]');
      if (!textInput) return;

      colorInput.addEventListener('input', () => {
        textInput.value = colorInput.value;
        updatePreview();
      });
      textInput.addEventListener('input', () => {
        if (/^#[0-9a-fA-F]{6}$/.test(textInput.value)) {
          colorInput.value = textInput.value;
          updatePreview();
        }
      });
    });
  }

  // Update preview based on current input values
  function updatePreview() {
    const get = (key) => {
      const input = document.querySelector('.ui-color-input[data-preview="' + key + '"]');
      return input ? input.value : '';
    };

    const navbar = document.getElementById('previewNavbar');
    if (navbar) {
      navbar.style.backgroundColor = get('navbar_bg');
      navbar.style.color = get('navbar_text');
    }

    const sidebar = document.getElementById('previewSidebar');
    if (sidebar) {
      sidebar.style.backgroundColor = get('sidebar_bg');
      sidebar.style.color = get('sidebar_text');
    }

    const sidebarActive = document.getElementById('previewSidebarActive');
    if (sidebarActive) {
      sidebarActive.style.backgroundColor = get('sidebar_active');
    }

    const main = document.getElementById('previewMain');
    if (main) {
      main.style.backgroundColor = get('main_bg');
      main.style.color = get('main_text');
    }

    const card = document.getElementById('previewCard');
    if (card) {
      card.style.backgroundColor = get('card_bg');
    }
  }

  // Refresh preview button
  const refreshBtn = document.getElementById('refreshPreview');
  if (refreshBtn) {
    refreshBtn.addEventListener('click', updatePreview);
  }

  // Init
  syncColorInputs();
  updatePreview();
})();
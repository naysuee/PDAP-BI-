// js/preferences.js
// Preferences page logic - saves to database via API and updates UI immediately
(function() {
  'use strict';

  const API_BASE = '/PDAP-BI/API/';
  const form = document.getElementById('preferencesForm');
  const alertBox = document.getElementById('prefAlert');

  function showAlert(message, type) {
    if (!alertBox) return;
    alertBox.textContent = message;
    alertBox.className = 'mb-4 p-4 rounded ' + (type === 'success' ? 'bg-green-100 border border-green-400 text-green-700' : 'bg-red-100 border border-red-400 text-red-700');
    alertBox.classList.remove('hidden');
    setTimeout(() => { alertBox.classList.add('hidden'); }, 5000);
  }

  if (form) {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const preferences = {
        notifications_enabled: document.getElementById('notificationsEnabled').value,
        system_name: document.getElementById('systemName').value.trim(),
        timezone: document.getElementById('timezone').value,
        date_format: document.getElementById('dateFormat').value,
        dashboard_refresh: document.getElementById('dashboardRefresh').value
      };

      try {
        const res = await fetch(API_BASE + 'preferences.php?action=update', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ preferences })
        });
        const data = await res.json();
        if (!data.success) throw new Error(data.error || 'Failed to save preferences');
        showAlert('Preferences saved successfully', 'success');

      } catch (err) {
        showAlert('Failed to save: ' + err.message, 'error');
      }
    });
  }
})();

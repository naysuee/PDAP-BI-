// js/session-timeout.js
// Session timeout warning and auto-logout
(function() {
  'use strict';

  let warningShown = false;
  let timeoutSeconds = 1800; // Default 30 minutes
  let warningSeconds = 300;  // Default 5 minutes warning
  let lastActivity = Date.now();
  let countdownInterval = null;
  let logoutTimeout = null;

  // Load settings from server
  async function loadSessionSettings() {
    try {
      const res = await fetch('../API/session_settings.php?action=get');
      const data = await res.json();
      if (data.success && data.settings) {
        timeoutSeconds = (data.settings.timeout_minutes || 30) * 60;
        warningSeconds = (data.settings.warning_minutes || 5) * 60;
      }
    } catch (e) {
      console.error('Failed to load session settings:', e);
    }
  }

  // Update last activity
  function updateActivity() {
    lastActivity = Date.now();
    if (warningShown) {
      hideWarning();
    }
    resetTimers();
  }

  // Reset timers
  function resetTimers() {
    clearTimeout(logoutTimeout);
    clearInterval(countdownInterval);
    
    const timeUntilWarning = timeoutSeconds - warningSeconds;
    logoutTimeout = setTimeout(showWarning, timeUntilWarning * 1000);
  }

  // Show warning modal
  function showWarning() {
    if (warningShown) return;
    warningShown = true;

    const modal = document.createElement('div');
    modal.id = 'sessionTimeoutModal';
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50';
    modal.innerHTML = `
      <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-6 max-w-md w-full mx-4">
        <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200 mb-2">Session Expiring Soon</h3>
        <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">Your session will expire in <span id="countdown" class="font-bold text-red-600">${warningSeconds}</span> seconds due to inactivity.</p>
        <div class="flex justify-end space-x-3">
          <button id="extendSessionBtn" class="px-4 py-2 bg-blue-800 text-white rounded-lg hover:bg-blue-700">Stay Logged In</button>
          <button id="logoutNowBtn" class="px-4 py-2 border rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 dark:border-gray-600 dark:text-gray-300">Logout Now</button>
        </div>
      </div>
    `;
    document.body.appendChild(modal);

    // Countdown
    let remaining = warningSeconds;
    const countdownEl = document.getElementById('countdown');
    countdownInterval = setInterval(() => {
      remaining--;
      if (countdownEl) countdownEl.textContent = remaining;
      if (remaining <= 0) {
        clearInterval(countdownInterval);
        performLogout();
      }
    }, 1000);

    // Extend session
    document.getElementById('extendSessionBtn').addEventListener('click', () => {
      hideWarning();
      updateActivity();
      // Ping server to reset session
      fetch('../API/session_settings.php?action=ping', { method: 'POST' });
    });

    // Logout now
    document.getElementById('logoutNowBtn').addEventListener('click', performLogout);
  }

  // Hide warning
  function hideWarning() {
    warningShown = false;
    const modal = document.getElementById('sessionTimeoutModal');
    if (modal) modal.remove();
    clearInterval(countdownInterval);
  }

  // Perform logout
  function performLogout() {
    hideWarning();
    clearTimeout(logoutTimeout);
    window.location.href = '../logout.php';
  }

  // Track activity
  const activityEvents = ['mousedown', 'mousemove', 'keypress', 'scroll', 'touchstart', 'click'];
  activityEvents.forEach(event => {
    document.addEventListener(event, updateActivity, { passive: true });
  });

  // Initialize
  loadSessionSettings().then(() => {
    updateActivity();
  });
})();
// js/dashboard.js
// Dashboard logic
(function() {
  'use strict';

  const API_BASE = '../API/';

  // Load dashboard stats
  async function loadStats() {
    try {
      // Total users
      const usersRes = await fetch(API_BASE + 'users.php?action=list&limit=1');
      const usersData = await usersRes.json();
      if (usersData.success) {
        document.getElementById('totalUsers').textContent = usersData.pagination.total;
      }

      // Active scripts
      const scriptsRes = await fetch(API_BASE + 'scripts.php?action=list');
      const scriptsData = await scriptsRes.json();
      if (scriptsData.success) {
        const activeCount = scriptsData.scripts.filter(s => s.status === 'active').length;
        document.getElementById('activeScripts').textContent = activeCount;
      }

      // Total transactions
      const txnRes = await fetch(API_BASE + 'transactions.php?action=list&limit=1');
      const txnData = await txnRes.json();
      if (txnData.success) {
        document.getElementById('totalTransactions').textContent = txnData.pagination.total;
      }

      // Recent activity
      loadRecentActivity();
    } catch (err) {
      console.error('loadStats error:', err);
    }
  }

  // Load recent activity
  async function loadRecentActivity() {
    try {
      const res = await fetch(API_BASE + 'transactions.php?action=list&limit=5');
      const data = await res.json();
      if (!data.success) throw new Error('Failed to load');

      const container = document.getElementById('recentActivity');
      if (data.transactions.length === 0) {
        container.innerHTML = '<p class="text-sm text-gray-500">No recent activity</p>';
        return;
      }

      container.innerHTML = data.transactions.map(t => `
        <div class="flex items-start space-x-3 p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
          <div class="flex-shrink-0">
            <div class="w-8 h-8 rounded-full bg-blue-100 dark:bg-gray-600 flex items-center justify-center">
              <i data-lucide="activity" class="w-4 h-4 text-blue-800 dark:text-blue-400"></i>
            </div>
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-sm font-medium text-gray-900 dark:text-gray-200">${escapeHtml(t.action_type)}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400">${escapeHtml(t.description || '')}</p>
            <p class="text-xs text-gray-400 mt-1">${t.created_at}</p>
          </div>
        </div>
      `).join('');

      if (typeof lucide !== 'undefined') lucide.createIcons();
    } catch (err) {
      console.error('loadRecentActivity error:', err);
    }
  }

  // Helper
  function escapeHtml(text) {
    const map = { '&': '&', '<': '<', '>': '>', '"': '"', "'": '&#039;' };
    return String(text).replace(/[&<>"']/g, m => map[m]);
  }

  // Init
  loadStats();
})();
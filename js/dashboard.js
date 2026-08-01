// js/dashboard.js
// Dashboard logic
(function() {
  'use strict';

  const API_BASE = '/PDAP-BI/API/';

  // Load dashboard stats
  async function loadStats() {
    try {
      const res = await fetch(API_BASE + 'dashboard.php?action=stats');
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Failed to load stats');
      
      const stats = data.stats;
      document.getElementById('totalUsers').textContent = stats.total_users || 0;
      document.getElementById('activeScripts').textContent = stats.total_sql_scripts || 0;
      document.getElementById('totalTransactions').textContent = stats.total_transactions || 0;
      
      // Store stats for other uses
      window.dashboardStats = stats;
      
      // Recent activity
      loadRecentActivity(stats.recent_activity || []);
    } catch (err) {
      console.error('loadStats error:', err);
    }
  }

  // Load recent activity
  function loadRecentActivity(activities) {
    const container = document.getElementById('recentActivity');
    if (!activities || activities.length === 0) {
      container.innerHTML = '<p class="text-sm text-gray-500">No recent activity</p>';
      return;
    }

    let html = '';
    activities.forEach(function(t) {
      html += '<div class="flex items-start space-x-3 p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">';
      html += '<div class="flex-shrink-0">';
      html += '<div class="w-8 h-8 rounded-full bg-blue-100 dark:bg-gray-600 flex items-center justify-center">';
      html += '<i data-lucide="activity" class="w-4 h-4 text-blue-800 dark:text-blue-400"></i>';
      html += '</div></div>';
      html += '<div class="flex-1 min-w-0">';
      html += '<p class="text-sm font-medium text-gray-900 dark:text-gray-200">' + escapeHtml(t.action_type) + '</p>';
      html += '<p class="text-xs text-gray-500 dark:text-gray-400">' + escapeHtml(t.description || '') + '</p>';
      html += '<p class="text-xs text-gray-400 mt-1">' + t.created_at + '</p>';
      html += '</div></div>';
    });
    
    container.innerHTML = html;

    if (typeof lucide !== 'undefined') lucide.createIcons();
  }

  // Helper
  function escapeHtml(text) {
    const map = { '&': '&', '<': '<', '>': '>', '"': '"', "'": '&#039;' };
    return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
  }

  // Init
  loadStats();
})();

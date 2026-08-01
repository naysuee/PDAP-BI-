// js/dashboard.js
// Dashboard logic - fetches real data from API and renders cards, tables, and activity sections.
(function() {
  'use strict';

  const API_BASE = '/PDAP-BI/API/';

  function setText(id, value) {
    const el = document.getElementById(id);
    if (el) el.textContent = value;
  }

  // Load dashboard stats
  async function loadStats() {
    try {
      const res = await fetch(API_BASE + 'dashboard.php?action=stats');
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Failed to load stats');

      const stats = data.stats;

      // User stats
      setText('totalUsers', stats.total_users ?? 0);
      setText('activeUsers', stats.active_users ?? 0);
      setText('inactiveUsers', stats.inactive_users ?? 0);
      setText('totalSuperAdmins', stats.total_super_admins ?? 0);
      setText('totalAdmins', stats.total_admins ?? 0);
      setText('totalEmployees', stats.total_employees ?? 0);

      // Activity stats
      setText('totalTransactions', stats.total_transactions ?? 0);
      setText('totalLogins', stats.total_logins ?? 0);
      setText('totalLogouts', stats.total_logouts ?? 0);
      setText('totalSessionTimeouts', stats.total_session_timeouts ?? 0);
      setText('totalSqlScripts', stats.total_sql_scripts ?? 0);
      setText('totalFailures', stats.total_failures ?? 0);

      // Store stats for other uses
      window.dashboardStats = stats;

      // Recent activity
      loadRecentActivity(stats.recent_activity || []);
      // Recent logins
      loadRecentLogins(stats.recent_logins || []);
      // Recent notifications
      loadRecentNotifications(stats.recent_notifications || []);
    } catch (err) {
      console.error('loadStats error:', err);
      const ids = ['totalUsers','activeUsers','inactiveUsers','totalSuperAdmins','totalAdmins','totalEmployees','totalTransactions','totalLogins','totalLogouts','totalSessionTimeouts','totalSqlScripts','totalFailures'];
      ids.forEach(id => setText(id, 'No data available'));
      const ra = document.getElementById('recentActivity');
      if (ra) ra.innerHTML = '<p class="text-sm text-gray-500">No data available</p>';
      const rl = document.getElementById('recentLogins');
      if (rl) rl.innerHTML = '<p class="text-sm text-gray-500">No data available</p>';
      const rn = document.getElementById('recentNotifications');
      if (rn) rn.innerHTML = '<p class="text-sm text-gray-500">No data available</p>';
    }
  }

  // Load recent activity
  function loadRecentActivity(activities) {
    const container = document.getElementById('recentActivity');
    if (!container) return;
    if (!activities || activities.length === 0) {
      container.innerHTML = '<p class="text-sm text-gray-500">No data available</p>';
      return;
    }

    let html = '';
    activities.forEach(function(t) {
      const statusColor = t.status === 'success' ? 'bg-green-100 text-green-800' : t.status === 'failed' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800';
      html += '<div class="flex items-start space-x-3 p-3 bg-gray-50 rounded-lg">';
      html += '<div class="flex-shrink-0">';
      html += '<div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center">';
      html += '<i data-lucide="activity" class="w-4 h-4 text-blue-800"></i>';
      html += '</div></div>';
      html += '<div class="flex-1 min-w-0">';
      html += '<div class="flex items-center justify-between">';
      html += '<p class="text-sm font-medium text-gray-900">' + escapeHtml(t.action_type || '') + '</p>';
      html += '<span class="px-2 py-0.5 text-xs rounded-full ' + statusColor + '">' + escapeHtml(t.status || '') + '</span>';
      html += '</div>';
      html += '<p class="text-xs text-gray-500">' + escapeHtml(t.description || '') + '</p>';
      html += '<p class="text-xs text-gray-400 mt-1">' + escapeHtml(t.username || 'System') + ' • ' + escapeHtml(t.created_at || '') + '</p>';
      html += '</div></div>';
    });

    container.innerHTML = html;
    if (typeof lucide !== 'undefined') lucide.createIcons();
  }

  // Load recent logins
  function loadRecentLogins(logins) {
    const container = document.getElementById('recentLogins');
    if (!container) return;
    if (!logins || logins.length === 0) {
      container.innerHTML = '<p class="text-sm text-gray-500">No data available</p>';
      return;
    }

    let html = '';
    logins.forEach(function(l) {
      const actionColor = l.action === 'LOGIN' ? 'bg-green-100 text-green-800' : l.action === 'LOGOUT' ? 'bg-red-100 text-red-800' : l.action === 'SESSION_TIMEOUT' ? 'bg-orange-100 text-orange-800' : 'bg-gray-100 text-gray-800';
      const icon = l.action === 'LOGIN' ? 'log-in' : l.action === 'LOGOUT' ? 'log-out' : l.action === 'SESSION_TIMEOUT' ? 'clock' : 'alert-circle';
      html += '<div class="flex items-start space-x-3 p-3 bg-gray-50 rounded-lg">';
      html += '<div class="flex-shrink-0">';
      html += '<div class="w-8 h-8 rounded-full bg-green-100 flex items-center justify-center">';
      html += '<i data-lucide="' + icon + '" class="w-4 h-4 text-green-600"></i>';
      html += '</div></div>';
      html += '<div class="flex-1 min-w-0">';
      html += '<div class="flex items-center justify-between">';
      html += '<p class="text-sm font-medium text-gray-900">' + escapeHtml(l.username || 'Unknown') + '</p>';
      html += '<span class="px-2 py-0.5 text-xs rounded-full ' + actionColor + '">' + escapeHtml(l.action || '') + '</span>';
      html += '</div>';
      html += '<p class="text-xs text-gray-500">IP: ' + escapeHtml(l.ip_address || 'N/A') + '</p>';
      html += '<p class="text-xs text-gray-400 mt-1">' + escapeHtml(l.created_at || '') + '</p>';
      html += '</div></div>';
    });

    container.innerHTML = html;
    if (typeof lucide !== 'undefined') lucide.createIcons();
  }

  // Load recent notifications
  function loadRecentNotifications(notifications) {
    const container = document.getElementById('recentNotifications');
    if (!container) return;
    if (!notifications || notifications.length === 0) {
      container.innerHTML = '<p class="text-sm text-gray-500">No data available</p>';
      return;
    }

    let html = '';
    notifications.forEach(function(n) {
      const readClass = n.is_read ? 'opacity-60' : '';
      html += '<div class="flex items-start space-x-3 p-3 bg-gray-50 rounded-lg ' + readClass + '">';
      html += '<div class="flex-shrink-0">';
      html += '<div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center">';
      html += '<i data-lucide="bell" class="w-4 h-4 text-blue-800"></i>';
      html += '</div></div>';
      html += '<div class="flex-1 min-w-0">';
      html += '<p class="text-sm font-medium text-gray-900">' + escapeHtml(n.title || '') + '</p>';
      html += '<p class="text-xs text-gray-500">' + escapeHtml(n.message || '') + '</p>';
      html += '<p class="text-xs text-gray-400 mt-1">' + escapeHtml(n.created_at || '') + '</p>';
      html += '</div></div>';
    });

    container.innerHTML = html;
    if (typeof lucide !== 'undefined') lucide.createIcons();
  }

  // Helper
  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = String(text);
    return div.innerHTML;
  }

  // Init
  loadStats();
})();
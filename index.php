<?php
/**
 * index.php
 * Dashboard - requires authentication
 */
require_once __DIR__ . '/bridge/auth.php';

// Require authentication
auth_init();
require_auth();

$currentUser = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard - DataPrep</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="flex h-screen overflow-hidden bg-white">
  <?php include 'components/sidebar.php'; ?>
  <div class="flex-1 flex flex-col overflow-hidden">
    <?php include 'components/navbar.php'; ?>
    <main class="flex-1 overflow-y-auto p-6">
      <div class="mb-6">
        <h2 class="text-xl font-semibold text-gray-700">Dashboard</h2>
        <p class="text-sm text-gray-500 mt-1">Welcome back, <?= htmlspecialchars(($currentUser['first_name'] ?? '') . ' ' . ($currentUser['last_name'] ?? '')) ?>!</p>
      </div>

      <!-- User Stats Grid -->
      <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-3">Users</h3>
      <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow p-4 border">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-xs text-gray-600">Total Users</p>
              <p class="text-2xl font-bold text-gray-800" id="totalUsers">-</p>
            </div>
            <i data-lucide="users" class="w-6 h-6 text-blue-800"></i>
          </div>
        </div>
        <div class="bg-white rounded-lg shadow p-4 border">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-xs text-gray-600">Active</p>
              <p class="text-2xl font-bold text-green-600" id="activeUsers">-</p>
            </div>
            <i data-lucide="user-check" class="w-6 h-6 text-green-600"></i>
          </div>
        </div>
        <div class="bg-white rounded-lg shadow p-4 border">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-xs text-gray-600">Inactive</p>
              <p class="text-2xl font-bold text-yellow-600" id="inactiveUsers">-</p>
            </div>
            <i data-lucide="user-x" class="w-6 h-6 text-yellow-600"></i>
          </div>
        </div>
        <div class="bg-white rounded-lg shadow p-4 border">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-xs text-gray-600">Super Admins</p>
              <p class="text-2xl font-bold text-purple-600" id="totalSuperAdmins">-</p>
            </div>
            <i data-lucide="shield" class="w-6 h-6 text-purple-600"></i>
          </div>
        </div>
        <div class="bg-white rounded-lg shadow p-4 border">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-xs text-gray-600">Admins</p>
              <p class="text-2xl font-bold text-indigo-600" id="totalAdmins">-</p>
            </div>
            <i data-lucide="shield-check" class="w-6 h-6 text-indigo-600"></i>
          </div>
        </div>
        <div class="bg-white rounded-lg shadow p-4 border">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-xs text-gray-600">Employees</p>
              <p class="text-2xl font-bold text-blue-600" id="totalEmployees">-</p>
            </div>
            <i data-lucide="user" class="w-6 h-6 text-blue-600"></i>
          </div>
        </div>
      </div>

      <!-- Activity Stats Grid -->
      <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-3">Activity</h3>
      <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow p-4 border">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-xs text-gray-600">Transactions</p>
              <p class="text-2xl font-bold text-gray-800" id="totalTransactions">-</p>
            </div>
            <i data-lucide="activity" class="w-6 h-6 text-purple-600"></i>
          </div>
        </div>
        <div class="bg-white rounded-lg shadow p-4 border">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-xs text-gray-600">Logins</p>
              <p class="text-2xl font-bold text-green-600" id="totalLogins">-</p>
            </div>
            <i data-lucide="log-in" class="w-6 h-6 text-green-600"></i>
          </div>
        </div>
        <div class="bg-white rounded-lg shadow p-4 border">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-xs text-gray-600">Logouts</p>
              <p class="text-2xl font-bold text-red-600" id="totalLogouts">-</p>
            </div>
            <i data-lucide="log-out" class="w-6 h-6 text-red-600"></i>
          </div>
        </div>
        <div class="bg-white rounded-lg shadow p-4 border">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-xs text-gray-600">Session Timeouts</p>
              <p class="text-2xl font-bold text-orange-600" id="totalSessionTimeouts">-</p>
            </div>
            <i data-lucide="clock" class="w-6 h-6 text-orange-600"></i>
          </div>
        </div>
        <div class="bg-white rounded-lg shadow p-4 border">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-xs text-gray-600">SQL Scripts</p>
              <p class="text-2xl font-bold text-blue-800" id="totalSqlScripts">-</p>
            </div>
            <i data-lucide="file-code" class="w-6 h-6 text-blue-800"></i>
          </div>
        </div>
        <div class="bg-white rounded-lg shadow p-4 border">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-xs text-gray-600">Failed Ops</p>
              <p class="text-2xl font-bold text-red-600" id="totalFailures">-</p>
            </div>
            <i data-lucide="x-circle" class="w-6 h-6 text-red-600"></i>
          </div>
        </div>
      </div>

      <!-- Recent Activity & Recent Logins -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- Recent Activity -->
        <div class="bg-white rounded-lg shadow p-6 border">
          <h3 class="text-lg font-semibold text-gray-700 mb-4 flex items-center space-x-2">
            <i data-lucide="activity" class="w-5 h-5 text-blue-800"></i>
            <span>Recent Activity</span>
          </h3>
          <div id="recentActivity" class="space-y-3">
            <p class="text-sm text-gray-500">Loading...</p>
          </div>
        </div>

        <!-- Recent Logins -->
        <div class="bg-white rounded-lg shadow p-6 border">
          <h3 class="text-lg font-semibold text-gray-700 mb-4 flex items-center space-x-2">
            <i data-lucide="log-in" class="w-5 h-5 text-green-600"></i>
            <span>Recent Login Activities</span>
          </h3>
          <div id="recentLogins" class="space-y-3">
            <p class="text-sm text-gray-500">Loading...</p>
          </div>
        </div>
      </div>

      <!-- Recent Notifications -->
      <div class="bg-white rounded-lg shadow p-6 border">
        <h3 class="text-lg font-semibold text-gray-700 mb-4 flex items-center space-x-2">
          <i data-lucide="bell" class="w-5 h-5 text-blue-800"></i>
          <span>Recent System Notifications</span>
        </h3>
        <div id="recentNotifications" class="space-y-3">
          <p class="text-sm text-gray-500">Loading...</p>
        </div>
      </div>
    </main>
  </div>

  <script src="js/dashboard.js"></script>
</body>
</html>
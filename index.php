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
  <?php include __DIR__ . '/components/theme-init.php'; ?>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="flex h-screen overflow-hidden bg-white dark:bg-gray-900">
  <?php include 'components/sidebar.php'; ?>
  <div class="flex-1 flex flex-col overflow-hidden">
    <?php include 'components/navbar.php'; ?>
    <main class="flex-1 overflow-y-auto p-6">
      <div class="mb-6">
        <h2 class="text-xl font-semibold text-gray-700 dark:text-gray-200">Dashboard</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Welcome back, <?= htmlspecialchars($currentUser['full_name'] ?? $currentUser['username']) ?>!</p>
      </div>

      <!-- Stats Grid -->
      <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 border dark:border-gray-700">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-600 dark:text-gray-400">Total Users</p>
              <p class="text-2xl font-bold text-gray-800 dark:text-gray-200" id="totalUsers">-</p>
            </div>
            <i data-lucide="users" class="w-8 h-8 text-blue-800"></i>
          </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 border dark:border-gray-700">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-600 dark:text-gray-400">Active Scripts</p>
              <p class="text-2xl font-bold text-gray-800 dark:text-gray-200" id="activeScripts">-</p>
            </div>
            <i data-lucide="file-code" class="w-8 h-8 text-green-600"></i>
          </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 border dark:border-gray-700">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-600 dark:text-gray-400">Transactions</p>
              <p class="text-2xl font-bold text-gray-800 dark:text-gray-200" id="totalTransactions">-</p>
            </div>
            <i data-lucide="activity" class="w-8 h-8 text-purple-600"></i>
          </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 border dark:border-gray-700">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm text-gray-600 dark:text-gray-400">Your Role</p>
              <p class="text-2xl font-bold text-gray-800 dark:text-gray-200"><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $currentUser['role']))) ?></p>
            </div>
            <i data-lucide="shield" class="w-8 h-8 text-yellow-600"></i>
          </div>
        </div>
      </div>

      <!-- Recent Activity -->
      <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 border dark:border-gray-700">
        <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200 mb-4">Recent Activity</h3>
        <div id="recentActivity" class="space-y-3">
          <p class="text-sm text-gray-500">Loading...</p>
        </div>
      </div>
    </main>
  </div>

  <script src="../js/dashboard.js"></script>
</body>
</html>

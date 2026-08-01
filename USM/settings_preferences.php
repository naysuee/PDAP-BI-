<?php
/**
 * USM/settings_preferences.php
 * General Preferences - requires authentication
 */
require_once __DIR__ . '/../bridge/auth.php';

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
  <title>Preferences - DataPrep</title>
  <?php include __DIR__ . '/../components/theme-init.php'; ?>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="flex h-screen overflow-hidden bg-white dark:bg-gray-900">
  <?php include __DIR__ . '/../components/sidebar.php'; ?>
  <div class="flex-1 flex flex-col overflow-hidden">
    <?php include __DIR__ . '/../components/navbar.php'; ?>
    <main class="flex-1 overflow-y-auto p-6">
      <div class="max-w-2xl mx-auto bg-white dark:bg-gray-800 rounded-lg shadow p-6 border dark:border-gray-700">
        <h2 class="text-xl font-semibold text-gray-700 dark:text-gray-200 mb-6 flex items-center space-x-2">
          <i data-lucide="sliders-horizontal" class="w-6 h-6 text-blue-800"></i>
          <span>General Preferences</span>
        </h2>
        <div class="space-y-5">
          <div>
            <label class="block text-sm font-medium text-gray-600">System Name</label>
            <input type="text" class="mt-1 w-full px-3 py-2 border rounded-lg" value="DataPrep Platform">
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-600">Timezone</label>
            <select class="mt-1 w-full px-3 py-2 border rounded-lg">
              <option>UTC+08:00 (Asia/Manila)</option>
              <option>UTC-05:00 (America/New_York)</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-600">Date Format</label>
            <select class="mt-1 w-full px-3 py-2 border rounded-lg">
              <option>YYYY-MM-DD</option>
              <option>MM/DD/YYYY</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-600">Dashboard Refresh (sec)</label>
            <input type="number" class="mt-1 w-full px-3 py-2 border rounded-lg" value="30">
          </div>
          <button class="bg-blue-800 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Save Preferences</button>
        </div>
      </div>
    </main>
  </div>

  <script src="../js/session-timeout.js"></script>
  <script>
    lucide.createIcons();
  </script>
</body>
</html>

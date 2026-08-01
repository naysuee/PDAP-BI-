<?php
/**
 * settings.php
 * Settings page - requires authentication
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
  <title>Settings - DataPrep</title>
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
        <h2 class="text-xl font-semibold text-gray-700 dark:text-gray-200">Settings</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Manage your system settings.</p>
      </div>

      <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 border dark:border-gray-700">
        <p class="text-gray-600 dark:text-gray-400">Settings functionality coming soon.</p>
      </div>
    </main>
  </div>

  <script src="../js/session-timeout.js"></script>
  <script>
    lucide.createIcons();
  </script>
</body>
</html>

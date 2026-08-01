<?php
/**
 * USM/settings_preferences.php
 * General Preferences - requires authentication, stored in database
 */
require_once __DIR__ . '/../bridge/auth.php';

// Require authentication
auth_init();
require_auth();

$currentUser = current_user();
// Load current preferences from DB
$currentPrefs = get_all_user_preferences((int)$currentUser['id']);
$notificationsEnabled = $currentPrefs['notifications_enabled'] ?? 'true';
$dashboardRefresh = $currentPrefs['dashboard_refresh'] ?? '30';
$timezone = $currentPrefs['timezone'] ?? 'Asia/Manila';
$dateFormat = $currentPrefs['date_format'] ?? 'YYYY-MM-DD';
$systemName = $currentPrefs['system_name'] ?? 'DataPrep Platform';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Preferences - DataPrep</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="flex h-screen overflow-hidden bg-white">
  <?php include __DIR__ . '/../components/sidebar.php'; ?>
  <div class="flex-1 flex flex-col overflow-hidden">
    <?php include __DIR__ . '/../components/navbar.php'; ?>
    <main class="flex-1 overflow-y-auto p-6">
      <div class="max-w-2xl mx-auto">
        <h2 class="text-xl font-semibold text-gray-700 mb-6 flex items-center space-x-2">
          <i data-lucide="sliders-horizontal" class="w-6 h-6 text-blue-800"></i>
          <span>General Preferences</span>
        </h2>

        <div id="prefAlert" class="mb-4 hidden p-4 rounded"></div>

        <div class="bg-white rounded-lg shadow p-6 border">
          <form id="preferencesForm" class="space-y-5">
            <!-- Notifications -->
            <div>
              <label class="block text-sm font-medium text-gray-600">Notifications</label>
              <select id="notificationsEnabled" name="notifications_enabled" class="mt-1 w-full px-3 py-2 border rounded-lg">
                <option value="true" <?= $notificationsEnabled === 'true' ? 'selected' : '' ?>>Enabled</option>
                <option value="false" <?= $notificationsEnabled === 'false' ? 'selected' : '' ?>>Disabled</option>
              </select>
            </div>

            <!-- System Name -->
            <div>
              <label class="block text-sm font-medium text-gray-600">System Name</label>
              <input type="text" id="systemName" name="system_name" value="<?= htmlspecialchars($systemName) ?>" class="mt-1 w-full px-3 py-2 border rounded-lg">
            </div>

            <!-- Timezone -->
            <div>
              <label class="block text-sm font-medium text-gray-600">Timezone</label>
              <select id="timezone" name="timezone" class="mt-1 w-full px-3 py-2 border rounded-lg">
                <option value="Asia/Manila" <?= $timezone === 'Asia/Manila' ? 'selected' : '' ?>>UTC+08:00 (Asia/Manila)</option>
                <option value="America/New_York" <?= $timezone === 'America/New_York' ? 'selected' : '' ?>>UTC-05:00 (America/New_York)</option>
                <option value="Europe/London" <?= $timezone === 'Europe/London' ? 'selected' : '' ?>>UTC+00:00 (Europe/London)</option>
                <option value="Asia/Tokyo" <?= $timezone === 'Asia/Tokyo' ? 'selected' : '' ?>>UTC+09:00 (Asia/Tokyo)</option>
              </select>
            </div>

            <!-- Date Format -->
            <div>
              <label class="block text-sm font-medium text-gray-600">Date Format</label>
              <select id="dateFormat" name="date_format" class="mt-1 w-full px-3 py-2 border rounded-lg">
                <option value="YYYY-MM-DD" <?= $dateFormat === 'YYYY-MM-DD' ? 'selected' : '' ?>>YYYY-MM-DD</option>
                <option value="MM/DD/YYYY" <?= $dateFormat === 'MM/DD/YYYY' ? 'selected' : '' ?>>MM/DD/YYYY</option>
                <option value="DD/MM/YYYY" <?= $dateFormat === 'DD/MM/YYYY' ? 'selected' : '' ?>>DD/MM/YYYY</option>
              </select>
            </div>

            <!-- Dashboard Refresh -->
            <div>
              <label class="block text-sm font-medium text-gray-600">Dashboard Refresh (seconds)</label>
              <input type="number" id="dashboardRefresh" name="dashboard_refresh" value="<?= htmlspecialchars($dashboardRefresh) ?>" min="5" max="3600" class="mt-1 w-full px-3 py-2 border rounded-lg">
            </div>

            <button type="submit" class="bg-blue-800 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Save Preferences</button>
          </form>
        </div>
      </div>
    </main>
  </div>

  <script src="js/preferences.js"></script>
</body>
</html>

<?php
/**
 * settings.php
 * Settings hub - requires authentication
 */
require_once __DIR__ . '/bridge/auth.php';

// Require authentication
auth_init();
require_auth();

$currentUser = current_user();
$isSuperAdmin = $currentUser && $currentUser['role'] === 'super_admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Settings - DataPrep</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="flex h-screen overflow-hidden bg-white">
  <?php include 'components/sidebar.php'; ?>
  <div class="flex-1 flex flex-col overflow-hidden">
    <?php include 'components/navbar.php'; ?>
    <main class="flex-1 overflow-y-auto p-6">
      <div class="max-w-4xl mx-auto">
        <h2 class="text-xl font-semibold text-gray-700 mb-6 flex items-center space-x-2">
          <i data-lucide="settings" class="w-6 h-6 text-blue-800"></i>
          <span>Settings</span>
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <a href="/PDAP-BI/USM/settings_preferences.php" class="bg-white rounded-lg shadow p-6 border hover:shadow-lg transition-shadow">
            <div class="flex items-center space-x-4">
              <div class="p-3 rounded-full bg-blue-100 text-blue-800">
                <i data-lucide="sliders-horizontal" class="w-6 h-6"></i>
              </div>
              <div>
                <h3 class="text-lg font-semibold text-gray-700">Preferences</h3>
                <p class="text-sm text-gray-500">Manage your personal preferences and theme settings.</p>
              </div>
            </div>
          </a>

          <a href="/PDAP-BI/USM/settings_profile.php" class="bg-white rounded-lg shadow p-6 border hover:shadow-lg transition-shadow">
            <div class="flex items-center space-x-4">
              <div class="p-3 rounded-full bg-green-100 text-green-800">
                <i data-lucide="user-pen" class="w-6 h-6"></i>
              </div>
              <div>
                <h3 class="text-lg font-semibold text-gray-700">Edit Profile</h3>
                <p class="text-sm text-gray-500">Update your profile information and password.</p>
              </div>
            </div>
          </a>

          <?php if ($isSuperAdmin): ?>
          <a href="/PDAP-BI/USM/settings_security.php" class="bg-white rounded-lg shadow p-6 border hover:shadow-lg transition-shadow">
            <div class="flex items-center space-x-4">
              <div class="p-3 rounded-full bg-purple-100 text-purple-800">
                <i data-lucide="palette" class="w-6 h-6"></i>
              </div>
              <div>
                <h3 class="text-lg font-semibold text-gray-700">Dynamic UI</h3>
                <p class="text-sm text-gray-500">Customize navbar, sidebar, and page colors globally.</p>
              </div>
            </div>
          </a>
          <?php endif; ?>
        </div>
      </div>
    </main>
  </div>

  <script src="js/session-timeout.js"></script>
  <script>
    lucide.createIcons();
  </script>
</body>
</html>
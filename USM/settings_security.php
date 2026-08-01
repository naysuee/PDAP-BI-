<?php
/**
 * USM/settings_security.php
 * System UI Customization (Super Admin only)
 */
require_once __DIR__ . '/../bridge/auth.php';

// Require authentication and Super Admin permission
auth_init();
require_permission('manage_ui_customization');

$currentUser = current_user();
$isSuperAdmin = $currentUser && $currentUser['role'] === 'super_admin';

// Handle UI settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_ui_settings') {
    $settings = [
        'navbar_bg' => trim($_POST['navbar_bg'] ?? '#ffffff'),
        'navbar_text' => trim($_POST['navbar_text'] ?? '#1e3a8a'),
        'sidebar_bg' => trim($_POST['sidebar_bg'] ?? '#ffffff'),
        'sidebar_text' => trim($_POST['sidebar_text'] ?? '#1e3a8a'),
        'sidebar_active' => trim($_POST['sidebar_active'] ?? '#dbeafe'),
        'main_bg' => trim($_POST['main_bg'] ?? '#f3f4f6'),
        'card_bg' => trim($_POST['card_bg'] ?? '#ffffff'),
        'text_color' => trim($_POST['text_color'] ?? '#111827'),
        'login_bg' => trim($_POST['login_bg'] ?? '#ffffff'),
        'login_primary' => trim($_POST['login_primary'] ?? '#1e3a8a'),
        'login_secondary' => trim($_POST['login_secondary'] ?? '#3b82f6'),
    ];

    foreach ($settings as $key => $value) {
        set_ui_setting($key, $value, $currentUser['id']);
    }

    log_transaction('ui_customization_update', 'UI customization updated', 'success', 'system_ui_settings', null);
    $success = 'UI settings updated successfully. Refresh pages to see changes.';
}

// Get current settings
$settings = [
    'navbar_bg' => get_ui_setting('navbar_bg', '#ffffff'),
    'navbar_text' => get_ui_setting('navbar_text', '#1e3a8a'),
    'sidebar_bg' => get_ui_setting('sidebar_bg', '#ffffff'),
    'sidebar_text' => get_ui_setting('sidebar_text', '#1e3a8a'),
    'sidebar_active' => get_ui_setting('sidebar_active', '#dbeafe'),
    'main_bg' => get_ui_setting('main_bg', '#f3f4f6'),
    'card_bg' => get_ui_setting('card_bg', '#ffffff'),
    'text_color' => get_ui_setting('text_color', '#111827'),
    'login_bg' => get_ui_setting('login_bg', '#ffffff'),
    'login_primary' => get_ui_setting('login_primary', '#1e3a8a'),
    'login_secondary' => get_ui_setting('login_secondary', '#3b82f6'),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>UI Customization - DataPrep</title>
  <?php include __DIR__ . '/../components/theme-init.php'; ?>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <style>
    .color-picker-wrapper {
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .color-picker-wrapper input[type="color"] {
      width: 50px;
      height: 40px;
      border: 1px solid #d1d5db;
      border-radius: 6px;
      cursor: pointer;
      padding: 2px;
    }
  </style>
</head>
<body class="flex h-screen overflow-hidden bg-white dark:bg-gray-900">
  <?php include __DIR__ . '/../components/sidebar.php'; ?>
  <div class="flex-1 flex flex-col overflow-hidden">
    <?php include __DIR__ . '/../components/navbar.php'; ?>
    <main class="flex-1 overflow-y-auto p-6">
      <div class="max-w-4xl mx-auto">
        <h2 class="text-xl font-semibold text-gray-700 dark:text-gray-200 mb-6 flex items-center space-x-2">
          <i data-lucide="palette" class="w-6 h-6 text-blue-800"></i>
          <span>UI Customization</span>
        </h2>

        <?php if (isset($success)): ?>
          <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 border dark:border-gray-700 mb-6">
          <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200 mb-4">Navbar</h3>
          <form method="POST" action="">
            <input type="hidden" name="action" value="update_ui_settings">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Background Color</label>
                <div class="color-picker-wrapper">
                  <input type="color" name="navbar_bg" value="<?= htmlspecialchars($settings['navbar_bg']) ?>" onchange="document.getElementById('navbar_bg_text').value = this.value">
                  <input type="text" id="navbar_bg_text" name="navbar_bg" value="<?= htmlspecialchars($settings['navbar_bg']) ?>" class="flex-1 px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 text-sm">
                </div>
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Text Color</label>
                <div class="color-picker-wrapper">
                  <input type="color" name="navbar_text" value="<?= htmlspecialchars($settings['navbar_text']) ?>" onchange="document.getElementById('navbar_text_text').value = this.value">
                  <input type="text" id="navbar_text_text" name="navbar_text" value="<?= htmlspecialchars($settings['navbar_text']) ?>" class="flex-1 px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 text-sm">
                </div>
              </div>
            </div>

            <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200 mb-4 mt-6">Sidebar</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Background Color</label>
                <div class="color-picker-wrapper">
                  <input type="color" name="sidebar_bg" value="<?= htmlspecialchars($settings['sidebar_bg']) ?>" onchange="document.getElementById('sidebar_bg_text').value = this.value">
                  <input type="text" id="sidebar_bg_text" name="sidebar_bg" value="<?= htmlspecialchars($settings['sidebar_bg']) ?>" class="flex-1 px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 text-sm">
                </div>
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Text Color</label>
                <div class="color-picker-wrapper">
                  <input type="color" name="sidebar_text" value="<?= htmlspecialchars($settings['sidebar_text']) ?>" onchange="document.getElementById('sidebar_text_text').value = this.value">
                  <input type="text" id="sidebar_text_text" name="sidebar_text" value="<?= htmlspecialchars($settings['sidebar_text']) ?>" class="flex-1 px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 text-sm">
                </div>
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Active Menu Color</label>
                <div class="color-picker-wrapper">
                  <input type="color" name="sidebar_active" value="<?= htmlspecialchars($settings['sidebar_active']) ?>" onchange="document.getElementById('sidebar_active_text').value = this.value">
                  <input type="text" id="sidebar_active_text" name="sidebar_active" value="<?= htmlspecialchars($settings['sidebar_active']) ?>" class="flex-1 px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 text-sm">
                </div>
              </div>
            </div>

            <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200 mb-4 mt-6">Main Container</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Background Color</label>
                <div class="color-picker-wrapper">
                  <input type="color" name="main_bg" value="<?= htmlspecialchars($settings['main_bg']) ?>" onchange="document.getElementById('main_bg_text').value = this.value">
                  <input type="text" id="main_bg_text" name="main_bg" value="<?= htmlspecialchars($settings['main_bg']) ?>" class="flex-1 px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 text-sm">
                </div>
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Card Background</label>
                <div class="color-picker-wrapper">
                  <input type="color" name="card_bg" value="<?= htmlspecialchars($settings['card_bg']) ?>" onchange="document.getElementById('card_bg_text').value = this.value">
                  <input type="text" id="card_bg_text" name="card_bg" value="<?= htmlspecialchars($settings['card_bg']) ?>" class="flex-1 px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 text-sm">
                </div>
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Text Color</label>
                <div class="color-picker-wrapper">
                  <input type="color" name="text_color" value="<?= htmlspecialchars($settings['text_color']) ?>" onchange="document.getElementById('text_color_text').value = this.value">
                  <input type="text" id="text_color_text" name="text_color" value="<?= htmlspecialchars($settings['text_color']) ?>" class="flex-1 px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 text-sm">
                </div>
              </div>
            </div>

            <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200 mb-4 mt-6">Login Page</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Background Color</label>
                <div class="color-picker-wrapper">
                  <input type="color" name="login_bg" value="<?= htmlspecialchars($settings['login_bg']) ?>" onchange="document.getElementById('login_bg_text').value = this.value">
                  <input type="text" id="login_bg_text" name="login_bg" value="<?= htmlspecialchars($settings['login_bg']) ?>" class="flex-1 px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 text-sm">
                </div>
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Primary Color</label>
                <div class="color-picker-wrapper">
                  <input type="color" name="login_primary" value="<?= htmlspecialchars($settings['login_primary']) ?>" onchange="document.getElementById('login_primary_text').value = this.value">
                  <input type="text" id="login_primary_text" name="login_primary" value="<?= htmlspecialchars($settings['login_primary']) ?>" class="flex-1 px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 text-sm">
                </div>
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Secondary Color</label>
                <div class="color-picker-wrapper">
                  <input type="color" name="login_secondary" value="<?= htmlspecialchars($settings['login_secondary']) ?>" onchange="document.getElementById('login_secondary_text').value = this.value">
                  <input type="text" id="login_secondary_text" name="login_secondary" value="<?= htmlspecialchars($settings['login_secondary']) ?>" class="flex-1 px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 text-sm">
                </div>
              </div>
            </div>

            <div class="mt-6 flex justify-end">
              <button type="submit" class="bg-blue-800 text-white px-6 py-2 rounded-lg hover:bg-blue-700">Save UI Settings</button>
            </div>
          </form>
        </div>
      </div>
    </main>
  </div>

  <script>
    lucide.createIcons();
  </script>
</body>
</html>

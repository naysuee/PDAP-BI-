<?php
/**
 * USM/settings_security.php
 * Dynamic UI Customization (Super Admin only)
 */
require_once __DIR__ . '/../bridge/auth.php';

// Require authentication and Dynamic UI permission
auth_init();
require_permission('manage_dynamic_ui');

$currentUser = current_user();

// Handle UI settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_ui_settings') {
    $settings = [
        'navbar_bg' => trim($_POST['navbar_bg'] ?? '#ffffff'),
        'navbar_text' => trim($_POST['navbar_text'] ?? '#1e3a8a'),
        'navbar_icon' => trim($_POST['navbar_icon'] ?? '#1e3a8a'),
        'sidebar_bg' => trim($_POST['sidebar_bg'] ?? '#ffffff'),
        'sidebar_text' => trim($_POST['sidebar_text'] ?? '#1e3a8a'),
        'sidebar_icon' => trim($_POST['sidebar_icon'] ?? '#1e3a8a'),
        'sidebar_active' => trim($_POST['sidebar_active'] ?? '#dbeafe'),
        'main_bg' => trim($_POST['main_bg'] ?? '#f3f4f6'),
        'main_text' => trim($_POST['main_text'] ?? '#111827'),
        'card_bg' => trim($_POST['card_bg'] ?? '#ffffff'),
        'login_bg' => trim($_POST['login_bg'] ?? '#ffffff'),
        'login_primary' => trim($_POST['login_primary'] ?? '#1e3a8a'),
        'login_secondary' => trim($_POST['login_secondary'] ?? '#3b82f6'),
        'logout_bg' => trim($_POST['logout_bg'] ?? '#ffffff'),
        'logout_primary' => trim($_POST['logout_primary'] ?? '#1e3a8a'),
        'logout_secondary' => trim($_POST['logout_secondary'] ?? '#3b82f6'),
    ];

    foreach ($settings as $key => $value) {
        set_ui_setting($key, $value, $currentUser['id']);
    }

    log_transaction('ui_customization_update', 'Dynamic UI customization updated', 'success', 'system_ui_settings', null, ['updated_keys' => array_keys($settings)]);
    $success = 'Dynamic UI settings updated successfully. Changes apply globally.';
}

// Get current settings
$settings = [
    'navbar_bg' => get_ui_setting('navbar_bg', '#ffffff'),
    'navbar_text' => get_ui_setting('navbar_text', '#1e3a8a'),
    'navbar_icon' => get_ui_setting('navbar_icon', '#1e3a8a'),
    'sidebar_bg' => get_ui_setting('sidebar_bg', '#ffffff'),
    'sidebar_text' => get_ui_setting('sidebar_text', '#1e3a8a'),
    'sidebar_icon' => get_ui_setting('sidebar_icon', '#1e3a8a'),
    'sidebar_active' => get_ui_setting('sidebar_active', '#dbeafe'),
    'main_bg' => get_ui_setting('main_bg', '#f3f4f6'),
    'main_text' => get_ui_setting('main_text', '#111827'),
    'card_bg' => get_ui_setting('card_bg', '#ffffff'),
    'login_bg' => get_ui_setting('login_bg', '#ffffff'),
    'login_primary' => get_ui_setting('login_primary', '#1e3a8a'),
    'login_secondary' => get_ui_setting('login_secondary', '#3b82f6'),
    'logout_bg' => get_ui_setting('logout_bg', '#ffffff'),
    'logout_primary' => get_ui_setting('logout_primary', '#1e3a8a'),
    'logout_secondary' => get_ui_setting('logout_secondary', '#3b82f6'),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dynamic UI Customization - DataPrep</title>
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
    /* Preview styles */
    #previewContainer {
      border: 2px dashed #d1d5db;
      border-radius: 8px;
      padding: 16px;
      margin-top: 16px;
    }
    .preview-navbar {
      height: 48px;
      display: flex;
      align-items: center;
      padding: 0 16px;
      border-radius: 6px;
      margin-bottom: 8px;
      font-weight: 600;
    }
    .preview-sidebar {
      width: 200px;
      padding: 12px;
      border-radius: 6px;
      margin-bottom: 8px;
      display: inline-block;
      vertical-align: top;
    }
    .preview-main {
      display: inline-block;
      width: calc(100% - 216px);
      margin-left: 8px;
      padding: 12px;
      border-radius: 6px;
      min-height: 100px;
    }
    .preview-card {
      padding: 12px;
      border-radius: 6px;
      margin-bottom: 8px;
    }
  </style>
</head>
<body class="flex h-screen overflow-hidden bg-white">
  <?php include __DIR__ . '/../components/sidebar.php'; ?>
  <div class="flex-1 flex flex-col overflow-hidden">
    <?php include __DIR__ . '/../components/navbar.php'; ?>
    <main class="flex-1 overflow-y-auto p-6">
      <div class="max-w-5xl mx-auto">
        <h2 class="text-xl font-semibold text-gray-700 mb-6 flex items-center space-x-2">
          <i data-lucide="palette" class="w-6 h-6 text-blue-800"></i>
          <span>Dynamic UI Customization</span>
        </h2>

        <?php if (isset($success)): ?>
          <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <!-- Preview -->
        <div class="bg-white rounded-lg shadow p-6 border mb-6">
          <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-700">Live Preview</h3>
            <button type="button" id="refreshPreview" class="text-sm text-blue-600 hover:underline">Refresh Preview</button>
          </div>
          <div id="previewContainer">
            <div class="preview-navbar" id="previewNavbar">
              <span>Navbar Title</span>
            </div>
            <div style="display: flex; gap: 8px;">
              <div class="preview-sidebar" id="previewSidebar">
                <div class="preview-card" id="previewSidebarActive" style="margin-bottom: 4px; padding: 6px;">Active Menu</div>
                <div style="padding: 6px;">Menu Item</div>
              </div>
              <div class="preview-main" id="previewMain">
                <div class="preview-card" id="previewCard">
                  <p>Card Content</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6 border mb-6">
          <form method="POST" action="" id="uiSettingsForm">
            <input type="hidden" name="action" value="update_ui_settings">

            <!-- Navbar -->
            <h3 class="text-lg font-semibold text-gray-700 mb-4">Navbar</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
              <?php foreach (['navbar_bg' => 'Background Color', 'navbar_text' => 'Text Color', 'navbar_icon' => 'Icon Color'] as $key => $label): ?>
              <div>
                <label class="block text-sm font-medium text-gray-600 mb-1"><?= $label ?></label>
                <div class="color-picker-wrapper">
                  <input type="color" name="<?= $key ?>" value="<?= htmlspecialchars($settings[$key]) ?>" class="ui-color-input" data-preview="<?= $key ?>">
                  <input type="text" name="<?= $key ?>" value="<?= htmlspecialchars($settings[$key]) ?>" class="ui-color-text flex-1 px-3 py-2 border rounded-lg text-sm" data-preview="<?= $key ?>">
                </div>
              </div>
              <?php endforeach; ?>
            </div>

            <!-- Sidebar -->
            <h3 class="text-lg font-semibold text-gray-700 mb-4">Sidebar</h3>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
              <?php foreach (['sidebar_bg' => 'Background Color', 'sidebar_text' => 'Text Color', 'sidebar_icon' => 'Icon Color', 'sidebar_active' => 'Active Menu Color'] as $key => $label): ?>
              <div>
                <label class="block text-sm font-medium text-gray-600 mb-1"><?= $label ?></label>
                <div class="color-picker-wrapper">
                  <input type="color" name="<?= $key ?>" value="<?= htmlspecialchars($settings[$key]) ?>" class="ui-color-input" data-preview="<?= $key ?>">
                  <input type="text" name="<?= $key ?>" value="<?= htmlspecialchars($settings[$key]) ?>" class="ui-color-text flex-1 px-3 py-2 border rounded-lg text-sm" data-preview="<?= $key ?>">
                </div>
              </div>
              <?php endforeach; ?>
            </div>

            <!-- Main Container -->
            <h3 class="text-lg font-semibold text-gray-700 mb-4">Main Container</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
              <?php foreach (['main_bg' => 'Background Color', 'main_text' => 'Text Color', 'card_bg' => 'Card Background'] as $key => $label): ?>
              <div>
                <label class="block text-sm font-medium text-gray-600 mb-1"><?= $label ?></label>
                <div class="color-picker-wrapper">
                  <input type="color" name="<?= $key ?>" value="<?= htmlspecialchars($settings[$key]) ?>" class="ui-color-input" data-preview="<?= $key ?>">
                  <input type="text" name="<?= $key ?>" value="<?= htmlspecialchars($settings[$key]) ?>" class="ui-color-text flex-1 px-3 py-2 border rounded-lg text-sm" data-preview="<?= $key ?>">
                </div>
              </div>
              <?php endforeach; ?>
            </div>

            <!-- Login Page -->
            <h3 class="text-lg font-semibold text-gray-700 mb-4">Login Page</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
              <?php foreach (['login_bg' => 'Background Color', 'login_primary' => 'Primary Color', 'login_secondary' => 'Secondary Color'] as $key => $label): ?>
              <div>
                <label class="block text-sm font-medium text-gray-600 mb-1"><?= $label ?></label>
                <div class="color-picker-wrapper">
                  <input type="color" name="<?= $key ?>" value="<?= htmlspecialchars($settings[$key]) ?>" class="ui-color-input" data-preview="<?= $key ?>">
                  <input type="text" name="<?= $key ?>" value="<?= htmlspecialchars($settings[$key]) ?>" class="ui-color-text flex-1 px-3 py-2 border rounded-lg text-sm" data-preview="<?= $key ?>">
                </div>
              </div>
              <?php endforeach; ?>
            </div>

            <!-- Logout Page -->
            <h3 class="text-lg font-semibold text-gray-700 mb-4">Logout Page</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
              <?php foreach (['logout_bg' => 'Background Color', 'logout_primary' => 'Primary Color', 'logout_secondary' => 'Secondary Color'] as $key => $label): ?>
              <div>
                <label class="block text-sm font-medium text-gray-600 mb-1"><?= $label ?></label>
                <div class="color-picker-wrapper">
                  <input type="color" name="<?= $key ?>" value="<?= htmlspecialchars($settings[$key]) ?>" class="ui-color-input" data-preview="<?= $key ?>">
                  <input type="text" name="<?= $key ?>" value="<?= htmlspecialchars($settings[$key]) ?>" class="ui-color-text flex-1 px-3 py-2 border rounded-lg text-sm" data-preview="<?= $key ?>">
                </div>
              </div>
              <?php endforeach; ?>
            </div>

            <div class="mt-6 flex justify-end">
              <button type="submit" class="bg-blue-800 text-white px-6 py-2 rounded-lg hover:bg-blue-700">Save Dynamic UI Settings</button>
            </div>
          </form>
        </div>
      </div>
    </main>
  </div>

  <script src="js/dynamic-ui.js"></script>
</body>
</html>
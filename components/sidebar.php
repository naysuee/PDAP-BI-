<?php
require_once __DIR__ . '/../bridge/auth.php';
$documentRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
$projectRoot = str_replace('\\', '/', realpath(dirname(__DIR__)) ?: dirname(__DIR__));
$relative = $documentRoot !== '' && str_starts_with($projectRoot, $documentRoot) ? ltrim(substr($projectRoot, strlen($documentRoot)), '/') : '';
$sidebarBaseUrl = $relative === '' ? '' : '/' . implode('/', array_map('rawurlencode', explode('/', $relative)));
$currentUser = current_user();
$permissions = $currentUser ? get_user_permissions($currentUser['id']) : [];
$isSuperAdmin = $currentUser && $currentUser['role'] === 'super_admin';
$can = static fn(string $permission): bool => $isSuperAdmin || in_array($permission, $permissions, true);
$items = [
  ['view_dashboard', 'index.php', 'layout-dashboard', 'Dashboard'],
  ['import_data', 'Data/upload.php', 'terminal', 'Terminal'],
  ['view_sql_scripts', 'Data/dynamic.php', 'file-code-2', 'Dynamic SQL'],
  ['manage_users', 'users.php', 'users', 'User Management'],
  ['view_audit', 'audit.php', 'scroll-text', 'Audit Logs'],
  ['view_profile', 'USM/settings_preferences.php', 'sliders-horizontal', 'Preferences'],
  ['edit_profile', 'USM/settings_profile.php', 'user-pen', 'Edit Profile'],
  ['manage_dynamic_ui', 'USM/settings_security.php', 'palette', 'Dynamic UI'],
];
?>
<aside id="sidebar" class="w-64 bg-white text-blue-900 flex flex-col transition-all duration-300 overflow-hidden border-r border-blue-100">
  <div class="flex items-center h-16 px-4 border-b border-blue-100"><i data-lucide="database" class="w-6 h-6 mr-2 text-blue-800"></i><span class="text-xl font-semibold sidebar-text">DataPrep</span></div>
  <nav class="flex-1 px-2 py-4 overflow-y-auto space-y-1">
    <?php foreach ($items as [$permission, $path, $icon, $label]): if ($can($permission)): ?>
    <a href="<?= htmlspecialchars($sidebarBaseUrl . '/' . $path) ?>" class="sidebar-link flex items-center space-x-3 px-2 py-2 rounded hover:bg-blue-50">
      <i data-lucide="<?= htmlspecialchars($icon) ?>" class="w-5 h-5 text-blue-800"></i><span class="sidebar-text"><?= htmlspecialchars($label) ?></span>
    </a>
    <?php endif; endforeach; ?>
  </nav>
</aside>
<script>if (typeof lucide !== 'undefined') lucide.createIcons();</script>

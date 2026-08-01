<?php
/**
 * Dynamic sidebar with RBAC-based visibility
 */
require_once __DIR__ . '/../bridge/auth.php';

$documentRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
$projectRoot = str_replace('\\', '/', realpath(dirname(__DIR__)) ?: dirname(__DIR__));
$projectRelativePath = $documentRoot !== '' && str_starts_with($projectRoot, $documentRoot)
  ? ltrim(substr($projectRoot, strlen($documentRoot)), '/')
  : '';
$sidebarBaseUrl = $projectRelativePath === ''
  ? ''
  : '/' . implode('/', array_map('rawurlencode', explode('/', $projectRelativePath)));

// Get current user and permissions
$currentUser = current_user();
$userPermissions = $currentUser ? get_user_permissions($currentUser['id']) : [];
$isSuperAdmin = $currentUser && $currentUser['role'] === 'super_admin';

// Helper to check permission
function can_access(string $perm, array $userPerms, bool $isSuperAdmin): bool {
  if ($isSuperAdmin) return true;
  return in_array($perm, $userPerms, true);
}
?>

<!-- components/sidebar.php -->
<aside id="sidebar" class="w-64 bg-white dark:bg-gray-800 text-blue-900 dark:text-gray-200 flex flex-col transition-all duration-300 overflow-hidden border-r border-blue-100 dark:border-gray-700">
  <!-- Logo -->
  <div class="flex items-center h-16 px-4 border-b border-blue-100 dark:border-gray-700">
    <i data-lucide="database" class="w-6 h-6 mr-2 flex-shrink-0 text-blue-800"></i>
    <span class="text-xl font-semibold sidebar-text text-blue-900 dark:text-gray-200">Title</span>
  </div>

  <!-- Navigation -->
  <nav class="flex-1 px-2 py-4 overflow-y-auto space-y-1">
    <!-- Dashboard -->
    <?php if (can_access('view_dashboard', $userPermissions, $isSuperAdmin)): ?>
    <a href="<?= htmlspecialchars($sidebarBaseUrl) ?>/index.php" class="sidebar-link flex items-center space-x-3 px-2 py-2 rounded hover:bg-blue-50 dark:hover:bg-gray-700 text-blue-900 dark:text-gray-200">
      <i data-lucide="layout-dashboard" class="w-5 h-5 flex-shrink-0 text-blue-800 dark:text-blue-400"></i>
      <span class="sidebar-text">Dashboard</span>
    </a>
    <?php endif; ?>

    <!-- Data Processing dropdown -->
    <?php if (can_access('view_data_processing', $userPermissions, $isSuperAdmin)): ?>
    <div class="dropdown-group">
      <button class="sidebar-link dropdown-toggle w-full flex items-center justify-between px-2 py-2 rounded hover:bg-blue-50 dark:hover:bg-gray-700 text-left text-blue-900 dark:text-gray-200" data-target="processingSubmenu">
        <span class="flex items-center space-x-3">
          <i data-lucide="file-cog" class="w-5 h-5 flex-shrink-0 text-blue-800 dark:text-blue-400"></i>
          <span class="sidebar-text">Data Processing</span>
        </span>
        <i data-lucide="chevron-down" class="w-4 h-4 arrow transition-transform flex-shrink-0"></i>
      </button>
      <div id="processingSubmenu" class="dropdown-content hidden pl-8 space-y-1">
        <?php if (can_access('import_data', $userPermissions, $isSuperAdmin)): ?>
        <a href="<?= htmlspecialchars($sidebarBaseUrl) ?>/Data/upload.php" class="sidebar-link flex items-center space-x-2 px-2 py-2 rounded hover:bg-blue-50 dark:hover:bg-gray-700 text-blue-900 dark:text-gray-200">
          <i data-lucide="upload" class="w-4 h-4 flex-shrink-0 text-blue-800 dark:text-blue-400"></i>
          <span class="sidebar-text">Terminal</span>
        </a>
        <?php endif; ?>
        <?php if (can_access('view_sql_scripts', $userPermissions, $isSuperAdmin)): ?>
        <a href="<?= htmlspecialchars($sidebarBaseUrl) ?>/Data/dynamic.php" class="sidebar-link flex items-center space-x-2 px-2 py-2 rounded hover:bg-blue-50 dark:hover:bg-gray-700 text-blue-900 dark:text-gray-200">
          <i data-lucide="history" class="w-4 h-4 flex-shrink-0 text-blue-800 dark:text-blue-400"></i>
          <span class="sidebar-text">Dynamic preference</span>
        </a>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Administration dropdown -->
    <?php if (can_access('view_user_management', $userPermissions, $isSuperAdmin)): ?>
    <div class="dropdown-group">
      <button class="sidebar-link dropdown-toggle w-full flex items-center justify-between px-2 py-2 rounded hover:bg-blue-50 dark:hover:bg-gray-700 text-left text-blue-900 dark:text-gray-200" data-target="adminSubmenu">
        <span class="flex items-center space-x-3">
          <i data-lucide="shield" class="w-5 h-5 flex-shrink-0 text-blue-800 dark:text-blue-400"></i>
          <span class="sidebar-text">Administration</span>
        </span>
        <i data-lucide="chevron-down" class="w-4 h-4 arrow transition-transform flex-shrink-0"></i>
      </button>
      <div id="adminSubmenu" class="dropdown-content hidden pl-8 space-y-1">
        <?php if (can_access('manage_users', $userPermissions, $isSuperAdmin)): ?>
        <a href="<?= htmlspecialchars($sidebarBaseUrl) ?>/users.php" class="sidebar-link flex items-center space-x-2 px-2 py-2 rounded hover:bg-blue-50 dark:hover:bg-gray-700 text-blue-900 dark:text-gray-200">
          <i data-lucide="users" class="w-4 h-4 flex-shrink-0 text-blue-800 dark:text-blue-400"></i>
          <span class="sidebar-text">User Management</span>
        </a>
        <?php endif; ?>
        
        <!-- Settings sub-dropdown -->
        <?php if (can_access('view_settings', $userPermissions, $isSuperAdmin)): ?>
        <div class="dropdown-group">
          <button class="sidebar-link dropdown-toggle w-full flex items-center justify-between px-2 py-2 rounded hover:bg-blue-50 dark:hover:bg-gray-700 text-left text-blue-900 dark:text-gray-200" data-target="settingsSubmenu">
            <span class="flex items-center space-x-2">
              <i data-lucide="settings" class="w-4 h-4 flex-shrink-0 text-blue-800 dark:text-blue-400"></i>
              <span class="sidebar-text">Settings</span>
            </span>
            <i data-lucide="chevron-down" class="w-3 h-3 arrow transition-transform flex-shrink-0"></i>
          </button>
          <div id="settingsSubmenu" class="dropdown-content hidden pl-6 space-y-1">
            <?php if (can_access('view_profile', $userPermissions, $isSuperAdmin)): ?>
            <a href="<?= htmlspecialchars($sidebarBaseUrl) ?>/USM/settings_preferences.php" class="sidebar-link flex items-center space-x-2 px-2 py-2 rounded hover:bg-blue-50 dark:hover:bg-gray-700 text-blue-900 dark:text-gray-200">
              <i data-lucide="sliders-horizontal" class="w-4 h-4 flex-shrink-0 text-blue-800 dark:text-blue-400"></i>
              <span class="sidebar-text text-sm">Preferences</span>
            </a>
            <?php endif; ?>
            <?php if (can_access('edit_profile', $userPermissions, $isSuperAdmin)): ?>
            <a href="<?= htmlspecialchars($sidebarBaseUrl) ?>/USM/settings_profile.php" class="sidebar-link flex items-center space-x-2 px-2 py-2 rounded hover:bg-blue-50 dark:hover:bg-gray-700 text-blue-900 dark:text-gray-200">
              <i data-lucide="user-pen" class="w-4 h-4 flex-shrink-0 text-blue-800 dark:text-blue-400"></i>
              <span class="sidebar-text text-sm">Edit Profile</span>
            </a>
            <?php endif; ?>
            <?php if (can_access('manage_settings', $userPermissions, $isSuperAdmin)): ?>
            <a href="<?= htmlspecialchars($sidebarBaseUrl) ?>/USM/settings_security.php" class="sidebar-link flex items-center space-x-2 px-2 py-2 rounded hover:bg-blue-50 dark:hover:bg-gray-700 text-blue-900 dark:text-gray-200">
              <i data-lucide="shield-check" class="w-4 h-4 flex-shrink-0 text-blue-800 dark:text-blue-400"></i>
              <span class="sidebar-text text-sm">Security</span>
            </a>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>
        
        <?php if (can_access('view_audit', $userPermissions, $isSuperAdmin)): ?>
        <a href="<?= htmlspecialchars($sidebarBaseUrl) ?>/audit.php" class="sidebar-link flex items-center space-x-2 px-2 py-2 rounded hover:bg-blue-50 dark:hover:bg-gray-700 text-blue-900 dark:text-gray-200">
          <i data-lucide="scroll-text" class="w-4 h-4 flex-shrink-0 text-blue-800 dark:text-blue-400"></i>
          <span class="sidebar-text">Audit Logs</span>
        </a>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>
  </nav>

  <!-- Logout -->
  <div class="px-2 py-4 border-t border-blue-100 dark:border-gray-700">
    <a href="<?= htmlspecialchars($sidebarBaseUrl) ?>/logout.php" class="sidebar-link flex items-center space-x-3 px-2 py-2 rounded hover:bg-blue-50 dark:hover:bg-gray-700 text-blue-900 dark:text-gray-200">
      <i data-lucide="log-out" class="w-5 h-5 flex-shrink-0 text-blue-800 dark:text-blue-400"></i>
      <span class="sidebar-text">Logout</span>
    </a>
  </div>
</aside>

<!-- Automatically initialise Lucide icons for the sidebar -->
<script>
  (function() {
    if (typeof lucide !== 'undefined' && lucide.createIcons) {
      lucide.createIcons();
    }
  })();
</script>
<!-- sidebar.php -->
<aside id="sidebar" class="w-64 bg-blue-900 text-white flex flex-col transition-all duration-300 overflow-hidden">
  <!-- Logo -->
  <div class="flex items-center h-16 px-4 border-b border-blue-700">
    <i data-lucide="database" class="w-6 h-6 mr-2 flex-shrink-0"></i>
    <span class="text-xl font-semibold sidebar-text">Title</span>
  </div>

  <!-- Navigation -->
  <nav class="flex-1 px-2 py-4 overflow-y-auto space-y-1">
    <!-- Dashboard -->
    <a href="index.php" class="sidebar-link flex items-center space-x-3 px-2 py-2 rounded hover:bg-blue-800">
      <i data-lucide="layout-dashboard" class="w-5 h-5 flex-shrink-0"></i>
      <span class="sidebar-text">Dashboard</span>
    </a>

    <!-- Data Processing dropdown -->
    <div class="dropdown-group">
      <button class="sidebar-link dropdown-toggle w-full flex items-center justify-between px-2 py-2 rounded hover:bg-blue-800 text-left" data-target="processingSubmenu">
        <span class="flex items-center space-x-3">
          <i data-lucide="file-cog" class="w-5 h-5 flex-shrink-0"></i>
          <span class="sidebar-text">Data Processing</span>
        </span>
        <i data-lucide="chevron-down" class="w-4 h-4 arrow transition-transform flex-shrink-0"></i>
      </button>
      <div id="processingSubmenu" class="dropdown-content hidden pl-8 space-y-1">
        <a href="upload.php" class="sidebar-link flex items-center space-x-2 px-2 py-2 rounded hover:bg-blue-700">
          <i data-lucide="upload" class="w-4 h-4 flex-shrink-0"></i>
          <span class="sidebar-text">Terminal</span>
        </a>
        <a href="history.php" class="sidebar-link flex items-center space-x-2 px-2 py-2 rounded hover:bg-blue-700">
          <i data-lucide="history" class="w-4 h-4 flex-shrink-0"></i>
          <span class="sidebar-text">Dynamic preference</span>
        </a>
      </div>
    </div>

    <!-- Administration dropdown -->
    <div class="dropdown-group">
      <button class="sidebar-link dropdown-toggle w-full flex items-center justify-between px-2 py-2 rounded hover:bg-blue-800 text-left" data-target="adminSubmenu">
        <span class="flex items-center space-x-3">
          <i data-lucide="shield" class="w-5 h-5 flex-shrink-0"></i>
          <span class="sidebar-text">Administration</span>
        </span>
        <i data-lucide="chevron-down" class="w-4 h-4 arrow transition-transform flex-shrink-0"></i>
      </button>
      <div id="adminSubmenu" class="dropdown-content hidden pl-8 space-y-1">
        <a href="users.php" class="sidebar-link flex items-center space-x-2 px-2 py-2 rounded hover:bg-blue-700">
          <i data-lucide="users" class="w-4 h-4 flex-shrink-0"></i>
          <span class="sidebar-text">User Management</span>
        </a>
        <!-- Settings sub‑dropdown -->
        <div class="dropdown-group">
          <button class="sidebar-link dropdown-toggle w-full flex items-center justify-between px-2 py-2 rounded hover:bg-blue-700 text-left" data-target="settingsSubmenu">
            <span class="flex items-center space-x-2">
              <i data-lucide="settings" class="w-4 h-4 flex-shrink-0"></i>
              <span class="sidebar-text">Settings</span>
            </span>
            <i data-lucide="chevron-down" class="w-3 h-3 arrow transition-transform flex-shrink-0"></i>
          </button>
          <div id="settingsSubmenu" class="dropdown-content hidden pl-6 space-y-1">
            <a href="settings_preferences.php" class="sidebar-link flex items-center space-x-2 px-2 py-2 rounded hover:bg-blue-700">
              <i data-lucide="sliders-horizontal" class="w-4 h-4 flex-shrink-0"></i>
              <span class="sidebar-text text-sm">Preferences</span>
            </a>
            <a href="settings_profile.php" class="sidebar-link flex items-center space-x-2 px-2 py-2 rounded hover:bg-blue-700">
              <i data-lucide="user-pen" class="w-4 h-4 flex-shrink-0"></i>
              <span class="sidebar-text text-sm">Edit Profile</span>
            </a>
            <a href="settings_security.php" class="sidebar-link flex items-center space-x-2 px-2 py-2 rounded hover:bg-blue-700">
              <i data-lucide="shield-check" class="w-4 h-4 flex-shrink-0"></i>
              <span class="sidebar-text text-sm">Security</span>
            </a>
          </div>
        </div>
        <a href="audit.php" class="sidebar-link flex items-center space-x-2 px-2 py-2 rounded hover:bg-blue-700">
          <i data-lucide="scroll-text" class="w-4 h-4 flex-shrink-0"></i>
          <span class="sidebar-text">Audit Logs</span>
        </a>
      </div>
    </div>
  </nav>

  <!-- Logout -->
  <div class="px-2 py-4 border-t border-blue-700">
    <a href="logout.php" class="sidebar-link flex items-center space-x-3 px-2 py-2 rounded hover:bg-blue-800">
      <i data-lucide="log-out" class="w-5 h-5 flex-shrink-0"></i>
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
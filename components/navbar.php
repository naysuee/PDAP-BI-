<?php
// components/navbar.php
// Rebuild the base URL (same logic as components/sidebar.php) so script tags
// resolve correctly no matter which directory includes this file.
if (!isset($sidebarBaseUrl) || $sidebarBaseUrl === '') {
  $documentRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
  $projectRoot = str_replace('\\', '/', realpath(dirname(__DIR__)) ?: dirname(__DIR__));
  $projectRelativePath = $documentRoot !== '' && str_starts_with($projectRoot, $documentRoot)
    ? ltrim(substr($projectRoot, strlen($documentRoot)), '/')
    : '';
  $sidebarBaseUrl = $projectRelativePath === ''
    ? ''
    : '/' . implode('/', array_map('rawurlencode', explode('/', $projectRelativePath)));
}

// Get current user
require_once __DIR__ . '/../bridge/auth.php';
$currentUser = current_user();
?>

<!-- components/navbar.php -->
<header class="h-16 bg-white dark:bg-gray-800 shadow flex items-center justify-between px-6">
  <!-- Left: toggle + page title -->
  <div class="flex items-center space-x-4">
    <button id="sidebarToggle" class="text-blue-900 dark:text-gray-300 hover:text-blue-700 dark:hover:text-blue-400 focus:outline-none">
      <i data-lucide="menu" class="w-6 h-6"></i>
    </button>
    <h1 class="text-lg font-semibold text-blue-900 dark:text-gray-200" id="pageTitle">Dashboard</h1>
  </div>

  <!-- Right: dark mode toggle + notification bell + user menu -->
  <div class="flex items-center space-x-4">
    <!-- Dark Mode Toggle -->
    <label for="darkModeToggle" class="relative inline-flex items-center cursor-pointer" title="Toggle Dark Mode">
      <input type="checkbox" id="darkModeToggle" class="dark-mode-toggle sr-only peer">
      <div class="w-11 h-6 bg-gray-200 dark:bg-gray-600 peer-focus:ring-2 peer-focus:ring-blue-500 rounded-full peer peer-checked:bg-blue-800 peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all"></div>
      <i data-lucide="moon" id="darkModeIconMoon" class="w-4 h-4 ml-2 text-blue-900 dark:text-gray-300"></i>
      <i data-lucide="sun" id="darkModeIconSun" class="w-4 h-4 ml-2 text-blue-900 dark:text-gray-300 hidden"></i>
    </label>

    <!-- Notification Bell -->
    <div class="relative">
      <button id="notificationBell" class="text-blue-900 dark:text-gray-300 hover:text-blue-700 dark:hover:text-blue-400 focus:outline-none relative">
        <i data-lucide="bell" class="w-6 h-6"></i>
        <span id="notificationBadge" class="absolute -top-1 -right-1 block h-4 min-w-4 px-1 rounded-full bg-red-500 text-white text-[10px] leading-4 text-center hidden">0</span>
      </button>

      <!-- Notification dropdown -->
      <div id="notificationDropdown" class="hidden absolute right-0 mt-2 w-80 bg-white dark:bg-gray-800 dark:border-gray-700 rounded-md shadow-lg py-2 z-50 border">
        <div class="px-4 py-2 text-sm font-semibold border-b dark:border-gray-700 flex items-center justify-between">
          <span>Notifications</span>
          <button id="markAllReadBtn" class="text-xs text-blue-600 hover:underline">Mark all read</button>
        </div>
        <div id="notificationList" class="max-h-72 overflow-y-auto">
          <div class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">Loading notifications...</div>
        </div>
        <div class="px-4 py-2 text-xs text-center text-blue-600 border-t dark:border-gray-700 hover:underline cursor-pointer" id="seeAllNotifications">See all</div>
      </div>
    </div>

    <!-- User Menu -->
    <?php if ($currentUser): ?>
    <div class="relative">
      <button id="userMenuBtn" class="flex items-center space-x-2 text-blue-900 dark:text-gray-300 hover:text-blue-700 dark:hover:text-blue-400 focus:outline-none">
        <div class="w-8 h-8 rounded-full bg-blue-100 dark:bg-gray-700 flex items-center justify-center">
          <i data-lucide="user" class="w-5 h-5 text-blue-800 dark:text-blue-400"></i>
        </div>
        <span class="text-sm font-medium"><?= htmlspecialchars($currentUser['username']) ?></span>
        <i data-lucide="chevron-down" class="w-4 h-4"></i>
      </button>

      <!-- User dropdown -->
      <div id="userDropdown" class="hidden absolute right-0 mt-2 w-48 bg-white dark:bg-gray-800 dark:border-gray-700 rounded-md shadow-lg py-2 z-50 border">
        <a href="<?= htmlspecialchars($sidebarBaseUrl) ?>/USM/settings_profile.php" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700">
          <i data-lucide="user" class="w-4 h-4 inline mr-2"></i>Profile
        </a>
        <div class="border-t dark:border-gray-700 my-1"></div>
        <a href="<?= htmlspecialchars($sidebarBaseUrl) ?>/logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-gray-100 dark:hover:bg-gray-700">
          <i data-lucide="log-out" class="w-4 h-4 inline mr-2"></i>Logout
        </a>
      </div>
    </div>
    <?php endif; ?>
  </div>
</header>

<script>
  // Notification toggle
  const bell = document.getElementById('notificationBell');
  const notificationDropdown = document.getElementById('notificationDropdown');
  bell.addEventListener('click', (e) => {
    e.stopPropagation();
    notificationDropdown.classList.toggle('hidden');
    if (!notificationDropdown.classList.contains('hidden')) {
      loadNotifications();
    }
  });
  document.addEventListener('click', (e) => {
    if (!bell.contains(e.target) && !notificationDropdown.contains(e.target)) {
      notificationDropdown.classList.add('hidden');
    }
  });

  // User menu toggle
  const userMenuBtn = document.getElementById('userMenuBtn');
  const userDropdown = document.getElementById('userDropdown');
  if (userMenuBtn && userDropdown) {
    userMenuBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      userDropdown.classList.toggle('hidden');
    });
    document.addEventListener('click', (e) => {
      if (!userMenuBtn.contains(e.target) && !userDropdown.contains(e.target)) {
        userDropdown.classList.add('hidden');
      }
    });
  }

  // Load notifications
  function loadNotifications() {
    const list = document.getElementById('notificationList');
    list.innerHTML = '<div class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">Loading...</div>';
    fetch('<?= htmlspecialchars($sidebarBaseUrl) ?>/API/notifications.php?action=list&limit=10')
      .then(r => r.json())
      .then(data => {
        if (!data.success) throw new Error(data.error || 'Failed to load');
        if (data.notifications.length === 0) {
          list.innerHTML = '<div class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">No notifications</div>';
        } else {
          list.innerHTML = data.notifications.map(n => `
            <div class="px-4 py-2 text-sm border-b dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 ${n.is_read ? 'opacity-60' : ''}" data-id="${n.id}">
              <div class="font-medium ${n.is_read ? '' : 'text-blue-800 dark:text-blue-400'}">${n.title}</div>
              <div class="text-xs text-gray-500 dark:text-gray-400">${n.message || ''}</div>
              <div class="text-xs text-gray-400 mt-1">${n.created_at}</div>
            </div>
          `).join('');
          list.querySelectorAll('[data-id]').forEach(el => {
            el.addEventListener('click', () => markNotificationRead(el.dataset.id));
          });
        }
      })
      .catch(err => {
        list.innerHTML = `<div class="px-4 py-3 text-sm text-red-500">${err.message}</div>`;
      });
  }

  function markNotificationRead(id) {
    fetch('<?= htmlspecialchars($sidebarBaseUrl) ?>/API/notifications.php?action=mark_read', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: parseInt(id) })
    }).then(r => r.json()).then(() => {
      loadNotifications();
      updateUnreadCount();
    });
  }

  document.getElementById('markAllReadBtn').addEventListener('click', () => {
    fetch('<?= htmlspecialchars($sidebarBaseUrl) ?>/API/notifications.php?action=mark_all_read', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: '{}'
    }).then(r => r.json()).then(() => {
      loadNotifications();
      updateUnreadCount();
    });
  });

  function updateUnreadCount() {
    fetch('<?= htmlspecialchars($sidebarBaseUrl) ?>/API/notifications.php?action=unread_count')
      .then(r => r.json())
      .then(data => {
        const badge = document.getElementById('notificationBadge');
        const count = data.unread_count || 0;
        badge.textContent = count;
        badge.classList.toggle('hidden', count === 0);
      })
      .catch(() => {});
  }

  updateUnreadCount();
  setInterval(updateUnreadCount, 30000);
</script>

<script src="https://unpkg.com/lucide@latest"></script>
<?php include __DIR__ . '/ui-effects.php'; ?>
<script src="<?= htmlspecialchars($sidebarBaseUrl) ?>/js/sidebar.js"></script>
<script src="<?= htmlspecialchars($sidebarBaseUrl) ?>/js/darkmode.js"></script>
<script src="<?= htmlspecialchars($sidebarBaseUrl) ?>/js/app-ui.js"></script>
<script>
  lucide.createIcons();
</script>

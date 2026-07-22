<!-- navbar.php -->
<header class="h-16 bg-white shadow flex items-center justify-between px-6">
  <!-- Left: toggle + page title -->
  <div class="flex items-center space-x-4">
    <button id="sidebarToggle" class="text-gray-600 hover:text-blue-800 focus:outline-none">
      <i data-lucide="menu" class="w-6 h-6"></i>
    </button>
    <h1 class="text-lg font-semibold text-gray-700" id="pageTitle">Dashboard</h1>
  </div>

  <!-- Right: notification bell -->
  <div class="relative">
    <button id="notificationBell" class="text-gray-600 hover:text-blue-800 focus:outline-none relative">
      <i data-lucide="bell" class="w-6 h-6"></i>
      <span class="absolute top-0 right-0 block h-2 w-2 rounded-full bg-red-500"></span>
    </button>

    <!-- Notification dropdown -->
    <div id="notificationDropdown" class="hidden absolute right-0 mt-2 w-72 bg-white rounded-md shadow-lg py-2 z-50 border">
      <div class="px-4 py-2 text-sm font-semibold border-b">Notifications</div>
      <div class="max-h-60 overflow-y-auto">
        <a href="#" class="block px-4 py-2 text-sm hover:bg-gray-100">New file processed successfully</a>
        <a href="#" class="block px-4 py-2 text-sm hover:bg-gray-100">Storage almost full (85%)</a>
        <a href="#" class="block px-4 py-2 text-sm hover:bg-gray-100">System update scheduled</a>
      </div>
      <div class="px-4 py-2 text-xs text-center text-blue-600 border-t hover:underline cursor-pointer">See all</div>
    </div>
  </div>
</header>

<script>
  // Notification toggle
  const bell = document.getElementById('notificationBell');
  const dropdown = document.getElementById('notificationDropdown');
  bell.addEventListener('click', () => dropdown.classList.toggle('hidden'));
  document.addEventListener('click', (e) => {
    if (!bell.contains(e.target) && !dropdown.contains(e.target)) {
      dropdown.classList.add('hidden');
    }
  });
</script>

<script src="https://unpkg.com/lucide@latest"></script>
<script src="js/sidebar.js"></script>
<script>
  // Initialize Lucide icons AFTER the sidebar script runs
  lucide.createIcons();
</script>
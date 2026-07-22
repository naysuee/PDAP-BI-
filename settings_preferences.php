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
  <?php include 'sidebar.php'; ?>
  <div class="flex-1 flex flex-col overflow-hidden">
    <?php include 'navbar.php'; ?>
    <main class="flex-1 overflow-y-auto p-6">
      <div class="max-w-2xl mx-auto bg-white rounded-lg shadow p-6 border">
        <h2 class="text-xl font-semibold text-gray-700 mb-6 flex items-center space-x-2">
          <i data-lucide="sliders-horizontal" class="w-6 h-6 text-blue-800"></i>
          <span>General Preferences</span>
        </h2>
        <div class="space-y-5">
          <div>
            <label class="block text-sm font-medium text-gray-600">System Name</label>
            <input type="text" class="mt-1 w-full px-3 py-2 border rounded-lg" value="DataPrep Platform">
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-600">Timezone</label>
            <select class="mt-1 w-full px-3 py-2 border rounded-lg">
              <option>UTC+08:00 (Asia/Manila)</option>
              <option>UTC-05:00 (America/New_York)</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-600">Date Format</label>
            <select class="mt-1 w-full px-3 py-2 border rounded-lg">
              <option>YYYY-MM-DD</option>
              <option>MM/DD/YYYY</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-600">Dashboard Refresh (sec)</label>
            <input type="number" class="mt-1 w-full px-3 py-2 border rounded-lg" value="30">
          </div>
          <!-- Dark Mode Toggle (optional, no dark mode styles applied to page) -->
          <div class="flex items-center justify-between">
            <span class="text-sm font-medium text-gray-600">Dark Mode</span>
            <label class="relative inline-flex items-center cursor-pointer">
              <input type="checkbox" id="darkModeToggle" class="sr-only peer">
              <div class="w-11 h-6 bg-gray-200 peer-focus:ring-2 peer-focus:ring-blue-500 rounded-full peer peer-checked:bg-blue-800 peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all"></div>
            </label>
          </div>
          <button class="bg-blue-800 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Save Preferences</button>
        </div>
      </div>
    </main>
  </div>

  <script>
    lucide.createIcons();

    // Dark mode toggle (just toggles class on html, no actual dark styling on this page)
    const darkToggle = document.getElementById('darkModeToggle');
    const html = document.documentElement;
    if (localStorage.getItem('darkMode') === 'true') {
      html.classList.add('dark');
      darkToggle.checked = true;
    }
    darkToggle.addEventListener('change', () => {
      html.classList.toggle('dark');
      localStorage.setItem('darkMode', html.classList.contains('dark'));
    });

    // ---------- SIDEBAR TOGGLE ----------
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('sidebarToggle');

    function closeAllDropdowns() {
      document.querySelectorAll('.dropdown-content').forEach(el => el.classList.add('hidden'));
      document.querySelectorAll('.arrow').forEach(arrow => arrow.classList.remove('rotate-180'));
    }

    toggleBtn.addEventListener('click', () => {
      const isCollapsed = sidebar.classList.contains('w-20');
      sidebar.classList.toggle('w-64');
      sidebar.classList.toggle('w-20');

      if (isCollapsed) {
        // Expand
        sidebar.classList.remove('pointer-events-none');
        document.querySelectorAll('.sidebar-text').forEach(el => el.classList.remove('hidden'));
        document.querySelectorAll('.arrow').forEach(arrow => arrow.classList.remove('hidden'));
        document.querySelectorAll('.sidebar-link').forEach(link => link.classList.remove('justify-center'));
        document.querySelectorAll('.dropdown-toggle').forEach(btn => {
          btn.classList.add('justify-between');
          btn.classList.remove('justify-center');
        });
      } else {
        // Collapse
        closeAllDropdowns();
        sidebar.classList.add('pointer-events-none');
        document.querySelectorAll('.sidebar-text').forEach(el => el.classList.add('hidden'));
        document.querySelectorAll('.arrow').forEach(arrow => arrow.classList.add('hidden'));
        document.querySelectorAll('.sidebar-link').forEach(link => link.classList.add('justify-center'));
        document.querySelectorAll('.dropdown-toggle').forEach(btn => {
          btn.classList.remove('justify-between');
          btn.classList.add('justify-center');
        });
      }
    });

    // Dropdown open-only
    document.querySelectorAll('.dropdown-toggle').forEach(btn => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const target = document.getElementById(btn.dataset.target);
        const arrow = btn.querySelector('.arrow');
        target.classList.remove('hidden');
        arrow.classList.add('rotate-180');
      });
    });
  </script>

  <script src="https://unpkg.com/lucide@latest"></script>
<script src="js/sidebar.js"></script>
<script>
  // Initialize Lucide icons AFTER the sidebar script runs
  lucide.createIcons();
</script>
</body>
</html>
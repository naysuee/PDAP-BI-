<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>DataPrep Platform - Dashboard</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <!-- Lucide icons -->
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="flex h-screen overflow-hidden bg-gray-100">

  <!-- Sidebar -->
  <?php include 'sidebar.php'; ?>

  <!-- Right container: navbar + main -->
  <div class="flex-1 flex flex-col overflow-hidden">
    <?php include 'navbar.php'; ?>

    <!-- Main Content -->
    <main class="flex-1 overflow-y-auto p-6">
      <!-- Stats Cards: 6 columns x 2 rows = 12 cards -->
      <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
        <?php
        $stats = [
          ['Files Uploaded', '24', 'bg-blue-100 text-blue-800', 'file-up'],
          ['Rows Processed', '12,540', 'bg-green-100 text-green-800', 'rows'],
          ['Storage Used', '256 MB', 'bg-yellow-100 text-yellow-800', 'hard-drive'],
          ['Processed Today', '8', 'bg-purple-100 text-purple-800', 'timer'],
          ['Avg. Time', '3.2 sec', 'bg-pink-100 text-pink-800', 'clock'],
          ['Duplicates Removed', '3,210', 'bg-red-100 text-red-800', 'copy-x'],
        ];
        foreach ($stats as $stat) {
          echo "
          <div class='bg-white p-4 rounded-lg shadow hover:shadow-lg transform hover:-translate-y-1 transition-all duration-200 flex items-center space-x-3'>
            <div class='{$stat[2]} p-3 rounded-full'>
              <i data-lucide='{$stat[3]}' class='w-6 h-6'></i>
            </div>
            <div>
              <p class='text-sm text-gray-500'>{$stat[0]}</p>
              <p class='text-2xl font-bold text-gray-700'>{$stat[1]}</p>
            </div>
          </div>";
        }
        ?>
      </div>
      <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
        <?php
        $stats2 = [
          ['Columns Cleaned', '45', 'bg-indigo-100 text-indigo-800', 'columns'],
          ['Downloads', '12', 'bg-teal-100 text-teal-800', 'download'],
          ['Errors Today', '0', 'bg-gray-100 text-gray-800', 'alert-circle'],
          ['Active Users', '2', 'bg-orange-100 text-orange-800', 'user-check'],
          ['Process. Success', '98%', 'bg-lime-100 text-lime-800', 'check-circle-2'],
          ['Uptime', '99.9%', 'bg-cyan-100 text-cyan-800', 'activity'],
        ];
        foreach ($stats2 as $stat) {
          echo "
          <div class='bg-white p-4 rounded-lg shadow hover:shadow-lg transform hover:-translate-y-1 transition-all duration-200 flex items-center space-x-3'>
            <div class='{$stat[2]} p-3 rounded-full'>
              <i data-lucide='{$stat[3]}' class='w-6 h-6'></i>
            </div>
            <div>
              <p class='text-sm text-gray-500'>{$stat[0]}</p>
              <p class='text-2xl font-bold text-gray-700'>{$stat[1]}</p>
            </div>
          </div>";
        }
        ?>
      </div>

      <!-- Metabase section -->
      <div class="bg-white p-6 rounded-lg shadow mb-6">
        <h2 class="text-lg font-semibold text-gray-700 mb-4 flex items-center space-x-2">
          <i data-lucide="bar-chart-3" class="w-5 h-5 text-blue-800"></i>
          <span>Metabase Analytics</span>
        </h2>
        <div class="bg-gray-200 rounded h-96 flex items-center justify-center">
          <span class="text-gray-500">Metabase dashboard will be embedded here</span>
        </div>
      </div>

      <!-- Recent Activity -->
      <div class="bg-white p-6 rounded-lg shadow">
        <h2 class="text-lg font-semibold text-gray-700 mb-4 flex items-center space-x-2">
          <i data-lucide="clock-4" class="w-5 h-5 text-blue-800"></i>
          <span>Recent Activity</span>
        </h2>
        <p class="text-gray-500">Processing history and logs will appear here.</p>
      </div>
    </main>
  </div>

  <!-- Scripts -->
  <script>
    // Initialize Lucide icons
    lucide.createIcons();

    // Sidebar toggle
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('sidebarToggle');
    toggleBtn.addEventListener('click', () => {
      sidebar.classList.toggle('w-64');
      sidebar.classList.toggle('w-16');
      document.querySelectorAll('.sidebar-text').forEach(el => el.classList.toggle('hidden'));
    });

    // Dropdown toggles inside sidebar
    document.querySelectorAll('.dropdown-toggle').forEach(btn => {
      btn.addEventListener('click', () => {
        const target = document.getElementById(btn.dataset.target);
        const arrow = btn.querySelector('.arrow');
        target.classList.toggle('hidden');
        arrow.classList.toggle('rotate-180');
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
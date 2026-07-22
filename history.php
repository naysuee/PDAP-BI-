<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Processing History - DataPrep</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="flex h-screen overflow-hidden bg-gray-100">
  <?php include 'sidebar.php'; ?>
  <div class="flex-1 flex flex-col overflow-hidden">
    <?php include 'navbar.php'; ?>
    <main class="flex-1 overflow-y-auto p-6">
      <div class="bg-white rounded-lg shadow p-6">
        <div class="flex items-center justify-between mb-6">
          <h2 class="text-xl font-semibold text-gray-700 flex items-center space-x-2">
            <i data-lucide="history" class="w-6 h-6 text-blue-800"></i>
            <span>Processing History</span>
          </h2>
          <div class="flex items-center space-x-2">
            <div class="relative">
              <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
              <input type="text" placeholder="Search..." class="pl-10 pr-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <button class="bg-gray-100 p-2 rounded-lg hover:bg-gray-200">
              <i data-lucide="filter" class="w-4 h-4"></i>
            </button>
          </div>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
          <table class="w-full text-left">
            <thead class="bg-gray-50 border-b">
              <tr>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600">Original File</th>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600">Generated File</th>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600">Date</th>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600">User</th>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600">Duration</th>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600">Status</th>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y">
              <!-- Mock data rows -->
              <?php for ($i=1; $i<=8; $i++): ?>
              <tr class="hover:bg-gray-50">
                <td class="px-4 py-3 text-sm">sales_data_<?php echo $i; ?>.xlsx</td>
                <td class="px-4 py-3 text-sm">cleaned_sales_<?php echo $i; ?>.csv</td>
                <td class="px-4 py-3 text-sm">2026-07-<?php echo str_pad(10+$i,2,'0',STR_PAD_LEFT); ?></td>
                <td class="px-4 py-3 text-sm">Admin</td>
                <td class="px-4 py-3 text-sm"><?php echo rand(1,5); ?> sec</td>
                <td class="px-4 py-3">
                  <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">Completed</span>
                </td>
                <td class="px-4 py-3">
                  <div class="flex space-x-2">
                    <button class="text-blue-600 hover:underline text-sm">Download</button>
                    <button class="text-gray-500 hover:text-red-600 text-sm">Delete</button>
                  </div>
                </td>
              </tr>
              <?php endfor; ?>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div class="flex items-center justify-between mt-4">
          <span class="text-sm text-gray-500">Showing 1 to 8 of 24 entries</span>
          <div class="flex space-x-1">
            <button class="px-3 py-1 border rounded hover:bg-gray-100"><i data-lucide="chevron-left" class="w-4 h-4"></i></button>
            <button class="px-3 py-1 border rounded bg-blue-800 text-white">1</button>
            <button class="px-3 py-1 border rounded hover:bg-gray-100">2</button>
            <button class="px-3 py-1 border rounded hover:bg-gray-100">3</button>
            <button class="px-3 py-1 border rounded hover:bg-gray-100"><i data-lucide="chevron-right" class="w-4 h-4"></i></button>
          </div>
        </div>
      </div>
    </main>
  </div>

  <script>
    lucide.createIcons();
    // Sidebar toggle (reusable)
    document.getElementById('sidebarToggle').addEventListener('click', () => {
      const sidebar = document.getElementById('sidebar');
      sidebar.classList.toggle('w-64');
      sidebar.classList.toggle('w-16');
      document.querySelectorAll('.sidebar-text').forEach(el => el.classList.toggle('hidden'));
    });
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
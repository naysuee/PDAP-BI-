<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Audit Logs - DataPrep</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="flex h-screen overflow-hidden bg-gray-100 dark:bg-gray-900">
  <?php include 'components/sidebar.php'; ?>
  <div class="flex-1 flex flex-col overflow-hidden">
    <?php include 'components/navbar.php'; ?>
    <main class="flex-1 overflow-y-auto p-6">
      <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
        <div class="flex items-center justify-between mb-6">
          <h2 class="text-xl font-semibold text-gray-700 dark:text-gray-200 flex items-center space-x-2">
            <i data-lucide="scroll-text" class="w-6 h-6 text-blue-800"></i>
            <span>Audit Logs</span>
          </h2>
          <div class="flex items-center space-x-4">
            <div class="relative">
              <input type="text" placeholder="Search actions..." class="pl-10 pr-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
              <i data-lucide="search" class="w-4 h-4 absolute left-3 top-3 text-gray-400"></i>
            </div>
            <select class="px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
              <option>All Users</option>
              <option>Admin</option>
              <option>John Doe</option>
              <option>Jane Smith</option>
            </select>
            <input type="date" class="px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
          </div>
        </div>

        <div class="overflow-x-auto border rounded-lg dark:border-gray-700">
          <table class="w-full text-left">
            <thead class="bg-gray-50 dark:bg-gray-700">
              <tr>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">Date/Time</th>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">User</th>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">Action</th>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">Details</th>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">IP Address</th>
              </tr>
            </thead>
            <tbody class="divide-y dark:divide-gray-700">
              <?php for ($i=1; $i<=10; $i++): ?>
              <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                <td class="px-4 py-3 text-sm dark:text-gray-300">2026-07-16 08:3<?php echo $i; ?>:00</td>
                <td class="px-4 py-3 text-sm dark:text-gray-300"><?php echo ($i%2==0) ? 'John Doe' : 'Admin'; ?></td>
                <td class="px-4 py-3 text-sm dark:text-gray-300"><?php 
                  $actions = ['Login', 'File Upload', 'Password Reset', 'File Download', 'Logout']; 
                  echo $actions[$i%5]; 
                ?></td>
                <td class="px-4 py-3 text-sm dark:text-gray-300"><?php 
                  $details = ['Successful login', 'Uploaded sales_2026.xlsx', 'Requested password reset', 'Downloaded cleaned_inventory.csv', 'User logged out'];
                  echo $details[$i%5]; 
                ?></td>
                <td class="px-4 py-3 text-sm dark:text-gray-300">192.168.1.<?php echo 10+$i; ?></td>
              </tr>
              <?php endfor; ?>
            </tbody>
          </table>
        </div>
        <div class="flex items-center justify-between mt-4">
          <span class="text-sm text-gray-500 dark:text-gray-400">Showing 1 to 10 of 42 entries</span>
          <div class="flex space-x-1">
            <button class="px-3 py-1 border rounded hover:bg-gray-100 dark:hover:bg-gray-700 dark:border-gray-600"><i data-lucide="chevron-left" class="w-4 h-4"></i></button>
            <button class="px-3 py-1 border rounded bg-blue-800 text-white">1</button>
            <button class="px-3 py-1 border rounded hover:bg-gray-100 dark:hover:bg-gray-700 dark:border-gray-600">2</button>
            <button class="px-3 py-1 border rounded hover:bg-gray-100 dark:hover:bg-gray-700 dark:border-gray-600">3</button>
            <button class="px-3 py-1 border rounded hover:bg-gray-100 dark:hover:bg-gray-700 dark:border-gray-600"><i data-lucide="chevron-right" class="w-4 h-4"></i></button>
          </div>
        </div>
      </div>
    </main>
  </div>
</body>
</html>
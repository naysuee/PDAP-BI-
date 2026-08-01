<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Security Settings - DataPrep</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="flex h-screen overflow-hidden bg-white dark:bg-gray-900">
  <?php include __DIR__ . '/../components/sidebar.php'; ?>
  <div class="flex-1 flex flex-col overflow-hidden">
    <?php include __DIR__ . '/../components/navbar.php'; ?>
    <main class="flex-1 overflow-y-auto p-6">
      <div class="max-w-2xl mx-auto bg-white dark:bg-gray-800 rounded-lg shadow p-6 border dark:border-gray-700">
        <h2 class="text-xl font-semibold text-gray-700 dark:text-gray-200 mb-6 flex items-center space-x-2">
          <i data-lucide="shield-check" class="w-6 h-6 text-blue-800"></i>
          <span>Security Settings</span>
        </h2>
        <div class="space-y-5">
          <div>
            <label class="block text-sm font-medium text-gray-600">Current Password</label>
            <input type="password" class="mt-1 w-full px-3 py-2 border rounded-lg">
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-600">New Password</label>
              <input type="password" class="mt-1 w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-600">Confirm Password</label>
              <input type="password" class="mt-1 w-full px-3 py-2 border rounded-lg">
            </div>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-600">Two-Factor Authentication</label>
            <select class="mt-1 w-full px-3 py-2 border rounded-lg">
              <option>Disabled</option>
              <option>Enabled</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-600">Session Timeout (min)</label>
            <input type="number" class="mt-1 w-full px-3 py-2 border rounded-lg" value="30">
          </div>
          <button class="bg-blue-800 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Update Security</button>
        </div>
      </div>
    </main>
  </div>

  <script>
    lucide.createIcons();
  </script>
</body>
</html>

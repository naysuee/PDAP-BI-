<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Profile - DataPrep</title>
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
          <i data-lucide="user-pen" class="w-6 h-6 text-blue-800"></i>
          <span>Edit Profile</span>
        </h2>
        <div class="flex items-center space-x-4 mb-6">
          <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center">
            <i data-lucide="user" class="w-8 h-8 text-blue-800"></i>
          </div>
          <button class="text-sm text-blue-700 hover:underline">Change Picture</button>
        </div>
        <div class="grid grid-cols-2 gap-4 mb-4">
          <div>
            <label class="block text-sm font-medium text-gray-600">First Name</label>
            <input type="text" class="mt-1 w-full px-3 py-2 border rounded-lg" value="Admin">
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-600">Last Name</label>
            <input type="text" class="mt-1 w-full px-3 py-2 border rounded-lg" value="User">
          </div>
        </div>
        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-600">Email</label>
          <input type="email" class="mt-1 w-full px-3 py-2 border rounded-lg" value="admin@dataprep.com">
        </div>
        <button class="bg-blue-800 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Update Profile</button>
      </div>
    </main>
  </div>

  <script>
    lucide.createIcons();
  </script>
</body>
</html>

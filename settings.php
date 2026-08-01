<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Settings - DataPrep</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="flex h-screen overflow-hidden bg-gray-100 dark:bg-gray-900">
  <?php include 'components/sidebar.php'; ?>
  <div class="flex-1 flex flex-col overflow-hidden">
    <?php include 'components/navbar.php'; ?>
    <main class="flex-1 overflow-y-auto p-6">
      <div class="max-w-3xl mx-auto space-y-6">
        <!-- General Preferences (Accordion) -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow">
          <button class="settings-toggle w-full flex items-center justify-between px-6 py-4 text-left font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700" data-target="preferencesContent">
            <span class="flex items-center space-x-3">
              <i data-lucide="sliders-horizontal" class="w-5 h-5 text-blue-800"></i>
              <span>General Preferences</span>
            </span>
            <i data-lucide="chevron-down" class="w-5 h-5 arrow transition-transform"></i>
          </button>
          <div id="preferencesContent" class="hidden px-6 pb-6 space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">System Name</label>
              <input type="text" class="mt-1 w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" value="DataPrep Platform">
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">Timezone</label>
              <select class="mt-1 w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                <option>UTC+08:00 (Asia/Manila)</option>
                <option>UTC-05:00 (America/New_York)</option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">Date Format</label>
              <select class="mt-1 w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                <option>YYYY-MM-DD</option>
                <option>MM/DD/YYYY</option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">Dashboard Refresh Interval (sec)</label>
              <input type="number" class="mt-1 w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" value="30">
            </div>
            <button class="bg-blue-800 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Save Changes</button>
          </div>
        </div>

        <!-- Profile Edit (Accordion) -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow">
          <button class="settings-toggle w-full flex items-center justify-between px-6 py-4 text-left font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700" data-target="profileContent">
            <span class="flex items-center space-x-3">
              <i data-lucide="user-pen" class="w-5 h-5 text-blue-800"></i>
              <span>Edit Profile</span>
            </span>
            <i data-lucide="chevron-down" class="w-5 h-5 arrow transition-transform"></i>
          </button>
          <div id="profileContent" class="hidden px-6 pb-6 space-y-4">
            <div class="flex items-center space-x-4">
              <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center">
                <i data-lucide="user" class="w-8 h-8 text-blue-800"></i>
              </div>
              <button class="text-sm text-blue-700 hover:underline">Change Picture</button>
            </div>
            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">First Name</label>
                <input type="text" class="mt-1 w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" value="Admin">
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">Last Name</label>
                <input type="text" class="mt-1 w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" value="User">
              </div>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">Email</label>
              <input type="email" class="mt-1 w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" value="admin@dataprep.com">
            </div>
            <button class="bg-blue-800 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Update Profile</button>
          </div>
        </div>

        <!-- Security Settings (Accordion) -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow">
          <button class="settings-toggle w-full flex items-center justify-between px-6 py-4 text-left font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700" data-target="securityContent">
            <span class="flex items-center space-x-3">
              <i data-lucide="shield-check" class="w-5 h-5 text-blue-800"></i>
              <span>Security Settings</span>
            </span>
            <i data-lucide="chevron-down" class="w-5 h-5 arrow transition-transform"></i>
          </button>
          <div id="securityContent" class="hidden px-6 pb-6 space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">Current Password</label>
              <input type="password" class="mt-1 w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
            </div>
            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">New Password</label>
                <input type="password" class="mt-1 w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">Confirm Password</label>
                <input type="password" class="mt-1 w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
              </div>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">Two-Factor Authentication</label>
              <select class="mt-1 w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                <option>Disabled</option>
                <option>Enabled</option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">Session Timeout (minutes)</label>
              <input type="number" class="mt-1 w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" value="30">
            </div>
            <button class="bg-blue-800 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Update Security</button>
          </div>
        </div>
      </div>
    </main>
  </div>

  <script>
    // Settings accordion toggle
    lucide.createIcons();
    document.querySelectorAll('.settings-toggle').forEach(btn => {
      btn.addEventListener('click', () => {
        const target = document.getElementById(btn.dataset.target);
        const arrow = btn.querySelector('.arrow');
        target.classList.toggle('hidden');
        arrow.classList.toggle('rotate-180');
      });
    });
  </script>
</body>
</html>
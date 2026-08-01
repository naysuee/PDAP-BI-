<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>User Management - DataPrep</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="flex h-screen overflow-hidden bg-white dark:bg-gray-900">
  <?php include 'components/sidebar.php'; ?>
  <div class="flex-1 flex flex-col overflow-hidden">
    <?php include 'components/navbar.php'; ?>
    <main class="flex-1 overflow-y-auto p-6">
      <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 border dark:border-gray-700">
        <h2 class="text-xl font-semibold text-gray-700 dark:text-gray-200 mb-6 flex items-center space-x-2">
          <i data-lucide="users" class="w-6 h-6 text-blue-800"></i>
          <span>User Management</span>
        </h2>

        <!-- 12 Stats Cards -->
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4 mb-6">
          <?php
          $userStats = [
            ['Total Users', '14', 'bg-blue-100 text-blue-800', 'users'],
            ['Active', '10', 'bg-green-100 text-green-800', 'user-check'],
            ['Inactive', '3', 'bg-yellow-100 text-yellow-800', 'user-x'],
            ['Admins', '2', 'bg-purple-100 text-purple-800', 'shield'],
            ['Standard', '8', 'bg-indigo-100 text-indigo-800', 'user'],
            ['Analysts', '4', 'bg-teal-100 text-teal-800', 'bar-chart-3'],
            ['New Today', '1', 'bg-pink-100 text-pink-800', 'user-plus'],
            ['Last Login', '2 min ago', 'bg-red-100 text-red-800', 'clock'],
            ['Online Now', '3', 'bg-lime-100 text-lime-800', 'wifi'],
            ['Failed Logins', '0', 'bg-gray-200 text-gray-800', 'alert-circle'],
            ['Password Reset Req.', '2', 'bg-amber-100 text-amber-800', 'key'],
            ['Locked Accounts', '1', 'bg-orange-100 text-orange-800', 'lock'],
          ];
          foreach ($userStats as $stat) {
            echo "
            <div class='bg-white dark:bg-gray-700 p-3 rounded-lg shadow hover:shadow-md transform hover:-translate-y-1 transition-all duration-200 flex items-center space-x-3'>
              <div class='{$stat[2]} p-2 rounded-full'>
                <i data-lucide='{$stat[3]}' class='w-5 h-5'></i>
              </div>
              <div>
                <p class='text-xs text-gray-500 dark:text-gray-400'>{$stat[0]}</p>
                <p class='text-lg font-bold text-gray-700 dark:text-gray-200'>{$stat[1]}</p>
              </div>
            </div>";
          }
          ?>
        </div>

        <!-- User Table -->
        <div class="mb-6">
          <div class="flex items-center justify-between mb-3">
            <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200">Users</h3>
            <button onclick="openAddUserModal()" class="bg-blue-800 text-white px-4 py-2 rounded-lg hover:bg-blue-700 flex items-center space-x-2">
              <i data-lucide="user-plus" class="w-4 h-4"></i>
              <span>Add User</span>
            </button>
          </div>
          <div class="overflow-x-auto border rounded-lg dark:border-gray-700">
            <table class="w-full text-left">
              <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                  <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">User</th>
                  <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">Role</th>
                  <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">Status</th>
                  <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">Last Login</th>
                  <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">Actions</th>
                </tr>
              </thead>
              <tbody class="divide-y dark:divide-gray-700">
                <?php
                $users = [
                  ['Admin User', 'admin@dataprep.com', 'Administrator', 'Active', '2026-07-16 08:30'],
                  ['John Doe', 'john@dataprep.com', 'User', 'Active', '2026-07-15 14:22'],
                  ['Jane Smith', 'jane@dataprep.com', 'Analyst', 'Inactive', '2026-07-10 09:15'],
                  ['Mark Lee', 'mark@dataprep.com', 'User', 'Active', '2026-07-16 07:45'],
                ];
                foreach ($users as $idx => $u):
                ?>
                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                  <td class="px-4 py-3 text-sm dark:text-gray-300">
                    <div class="flex items-center space-x-2">
                      <i data-lucide="user" class="w-5 h-5 text-gray-500 dark:text-gray-400"></i>
                      <div>
                        <span class="font-medium"><?= $u[0] ?></span>
                        <span class="block text-xs text-gray-400"><?= $u[1] ?></span>
                      </div>
                    </div>
                  </td>
                  <td class="px-4 py-3 text-sm dark:text-gray-300"><?= $u[2] ?></td>
                  <td class="px-4 py-3">
                    <span class="px-2 py-1 text-xs rounded-full <?= $u[3]=='Active' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' ?>">
                      <?= $u[3] ?>
                    </span>
                  </td>
                  <td class="px-4 py-3 text-sm dark:text-gray-300"><?= $u[4] ?></td>
                  <td class="px-4 py-3">
                    <div class="flex space-x-2">
                      <button onclick="openEditUserModal(<?= $idx ?>)" class="text-blue-600 hover:underline text-sm">Edit</button>
                      <button class="text-gray-500 hover:text-red-600 text-sm">Delete</button>
                      <button onclick="openPermissionsModal(<?= $idx ?>)" class="text-gray-500 hover:text-green-600 text-sm">Permissions</button>
                    </div>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- RBAC Permissions Modal -->
  <div id="permissionsModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-6 w-full max-w-md">
      <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200 mb-4">Module Permissions</h3>
      <div class="space-y-3 text-gray-700 dark:text-gray-300">
        <label class="flex items-center space-x-3"><input type="checkbox" class="form-checkbox" checked> Dashboard</label>
        <label class="flex items-center space-x-3"><input type="checkbox" class="form-checkbox" checked> Data Processing</label>
        <label class="flex items-center space-x-3"><input type="checkbox" class="form-checkbox"> User Management</label>
        <label class="flex items-center space-x-3"><input type="checkbox" class="form-checkbox"> Settings</label>
        <label class="flex items-center space-x-3"><input type="checkbox" class="form-checkbox"> Audit Logs</label>
      </div>
      <div class="mt-6 flex justify-end space-x-3">
        <button onclick="closeModal('permissionsModal')" class="px-4 py-2 border rounded-lg dark:border-gray-600 dark:text-gray-300">Cancel</button>
        <button class="px-4 py-2 bg-blue-800 text-white rounded-lg">Save Permissions</button>
      </div>
    </div>
  </div>

  <!-- Add/Edit User Modal -->
  <div id="userModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-6 w-full max-w-md">
      <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200 mb-4">Add / Edit User</h3>
      <div class="space-y-4">
        <input type="text" placeholder="Name" class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
        <input type="email" placeholder="Email" class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
        <select class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
          <option>Administrator</option>
          <option>User</option>
          <option>Analyst</option>
        </select>
      </div>
      <div class="mt-6 flex justify-end space-x-3">
        <button onclick="closeModal('userModal')" class="px-4 py-2 border rounded-lg dark:border-gray-600 dark:text-gray-300">Cancel</button>
        <button class="px-4 py-2 bg-blue-800 text-white rounded-lg">Save</button>
      </div>
    </div>
  </div>

  <script>
    // Initialize Lucide icons
    lucide.createIcons();

    // Modal helper (placeholder for page-specific modals)
    function openAddUserModal() { document.getElementById('userModal').classList.remove('hidden'); }
    function openEditUserModal() { document.getElementById('userModal').classList.remove('hidden'); }
    function openPermissionsModal() { document.getElementById('permissionsModal').classList.remove('hidden'); }
    function closeModal(id) { document.getElementById(id).classList.add('hidden'); }
  </script>
</body>
</html>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>User Management - DataPrep</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="flex h-screen overflow-hidden bg-white">
  <?php include 'sidebar.php'; ?>
  <div class="flex-1 flex flex-col overflow-hidden">
    <?php include 'navbar.php'; ?>
    <main class="flex-1 overflow-y-auto p-6">
      <div class="bg-white rounded-lg shadow p-6 border">
        <h2 class="text-xl font-semibold text-gray-700 mb-6 flex items-center space-x-2">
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
            <div class='bg-white p-3 rounded-lg shadow hover:shadow-md transform hover:-translate-y-1 transition-all duration-200 flex items-center space-x-3'>
              <div class='{$stat[2]} p-2 rounded-full'>
                <i data-lucide='{$stat[3]}' class='w-5 h-5'></i>
              </div>
              <div>
                <p class='text-xs text-gray-500'>{$stat[0]}</p>
                <p class='text-lg font-bold text-gray-700'>{$stat[1]}</p>
              </div>
            </div>";
          }
          ?>
        </div>

        <!-- User Table -->
        <div class="mb-6">
          <div class="flex items-center justify-between mb-3">
            <h3 class="text-lg font-semibold text-gray-700">Users</h3>
            <button onclick="openAddUserModal()" class="bg-blue-800 text-white px-4 py-2 rounded-lg hover:bg-blue-700 flex items-center space-x-2">
              <i data-lucide="user-plus" class="w-4 h-4"></i>
              <span>Add User</span>
            </button>
          </div>
          <div class="overflow-x-auto border rounded-lg">
            <table class="w-full text-left">
              <thead class="bg-gray-50">
                <tr>
                  <th class="px-4 py-3 text-sm font-semibold text-gray-600">User</th>
                  <th class="px-4 py-3 text-sm font-semibold text-gray-600">Role</th>
                  <th class="px-4 py-3 text-sm font-semibold text-gray-600">Status</th>
                  <th class="px-4 py-3 text-sm font-semibold text-gray-600">Last Login</th>
                  <th class="px-4 py-3 text-sm font-semibold text-gray-600">Actions</th>
                </tr>
              </thead>
              <tbody class="divide-y">
                <?php
                $users = [
                  ['Admin User', 'admin@dataprep.com', 'Administrator', 'Active', '2026-07-16 08:30'],
                  ['John Doe', 'john@dataprep.com', 'User', 'Active', '2026-07-15 14:22'],
                  ['Jane Smith', 'jane@dataprep.com', 'Analyst', 'Inactive', '2026-07-10 09:15'],
                  ['Mark Lee', 'mark@dataprep.com', 'User', 'Active', '2026-07-16 07:45'],
                ];
                foreach ($users as $idx => $u):
                ?>
                <tr class="hover:bg-gray-50">
                  <td class="px-4 py-3 text-sm">
                    <div class="flex items-center space-x-2">
                      <i data-lucide="user" class="w-5 h-5 text-gray-500"></i>
                      <div>
                        <span class="font-medium"><?= $u[0] ?></span>
                        <span class="block text-xs text-gray-400"><?= $u[1] ?></span>
                      </div>
                    </div>
                  </td>
                  <td class="px-4 py-3 text-sm"><?= $u[2] ?></td>
                  <td class="px-4 py-3">
                    <span class="px-2 py-1 text-xs rounded-full <?= $u[3]=='Active' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' ?>">
                      <?= $u[3] ?>
                    </span>
                  </td>
                  <td class="px-4 py-3 text-sm"><?= $u[4] ?></td>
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
    <div class="bg-white rounded-lg shadow-lg p-6 w-full max-w-md">
      <h3 class="text-lg font-semibold text-gray-700 mb-4">Module Permissions</h3>
      <div class="space-y-3">
        <label class="flex items-center space-x-3"><input type="checkbox" class="form-checkbox" checked> Dashboard</label>
        <label class="flex items-center space-x-3"><input type="checkbox" class="form-checkbox" checked> Data Processing</label>
        <label class="flex items-center space-x-3"><input type="checkbox" class="form-checkbox"> User Management</label>
        <label class="flex items-center space-x-3"><input type="checkbox" class="form-checkbox"> Settings</label>
        <label class="flex items-center space-x-3"><input type="checkbox" class="form-checkbox"> Audit Logs</label>
      </div>
      <div class="mt-6 flex justify-end space-x-3">
        <button onclick="closeModal('permissionsModal')" class="px-4 py-2 border rounded-lg">Cancel</button>
        <button class="px-4 py-2 bg-blue-800 text-white rounded-lg">Save Permissions</button>
      </div>
    </div>
  </div>

  <!-- Add/Edit User Modal -->
  <div id="userModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
    <div class="bg-white rounded-lg shadow-lg p-6 w-full max-w-md">
      <h3 class="text-lg font-semibold text-gray-700 mb-4">Add / Edit User</h3>
      <div class="space-y-4">
        <input type="text" placeholder="Name" class="w-full px-3 py-2 border rounded-lg">
        <input type="email" placeholder="Email" class="w-full px-3 py-2 border rounded-lg">
        <select class="w-full px-3 py-2 border rounded-lg">
          <option>Administrator</option>
          <option>User</option>
          <option>Analyst</option>
        </select>
      </div>
      <div class="mt-6 flex justify-end space-x-3">
        <button onclick="closeModal('userModal')" class="px-4 py-2 border rounded-lg">Cancel</button>
        <button class="px-4 py-2 bg-blue-800 text-white rounded-lg">Save</button>
      </div>
    </div>
  </div>

 <script>
  // Initialize Lucide icons
  lucide.createIcons();

  const sidebar = document.getElementById('sidebar');
  const toggleBtn = document.getElementById('sidebarToggle');
  const STORAGE_KEY = 'sidebarOpenDropdowns';

  // ---------- Save open dropdown IDs ----------
  function saveOpenDropdowns() {
    const openIds = [];
    document.querySelectorAll('.dropdown-content:not(.hidden)').forEach(el => {
      openIds.push(el.id);
    });
    localStorage.setItem(STORAGE_KEY, JSON.stringify(openIds));
  }

  // ---------- Restore dropdowns from localStorage ----------
  function restoreOpenDropdowns() {
    const saved = localStorage.getItem(STORAGE_KEY);
    if (!saved) return;
    const openIds = JSON.parse(saved);
    openIds.forEach(id => {
      const el = document.getElementById(id);
      if (el) {
        el.classList.remove('hidden');
        el.style.pointerEvents = 'auto';
        const toggle = document.querySelector(`[data-target="${id}"]`);
        if (toggle) {
          const arrow = toggle.querySelector('.arrow');
          if (arrow) arrow.classList.add('rotate-180');
        }
      }
    });
  }

  // ---------- Close all (only used on sidebar collapse) ----------
  function closeAllDropdowns() {
    document.querySelectorAll('.dropdown-content').forEach(el => {
      el.classList.add('hidden');
      el.style.pointerEvents = 'none';
    });
    document.querySelectorAll('.arrow').forEach(arrow => arrow.classList.remove('rotate-180'));
    saveOpenDropdowns();
  }

  // ---------- Sidebar Collapse / Expand ----------
  toggleBtn.addEventListener('click', () => {
    const isCollapsed = sidebar.classList.contains('w-20');
    if (isCollapsed) {
      // EXPAND
      sidebar.classList.remove('w-20', 'pointer-events-none');
      sidebar.classList.add('w-64');
      document.querySelectorAll('.sidebar-text').forEach(el => el.classList.remove('hidden'));
      document.querySelectorAll('.arrow').forEach(arrow => arrow.classList.remove('hidden'));
      document.querySelectorAll('.sidebar-link').forEach(link => link.classList.remove('justify-center'));
      document.querySelectorAll('.dropdown-toggle').forEach(btn => {
        btn.classList.add('justify-between');
        btn.classList.remove('justify-center');
      });
      restoreOpenDropdowns();
    } else {
      // COLLAPSE
      sidebar.classList.remove('w-64');
      sidebar.classList.add('w-20', 'pointer-events-none');
      closeAllDropdowns();
      document.querySelectorAll('.sidebar-text').forEach(el => el.classList.add('hidden'));
      document.querySelectorAll('.arrow').forEach(arrow => arrow.classList.add('hidden'));
      document.querySelectorAll('.sidebar-link').forEach(link => link.classList.add('justify-center'));
      document.querySelectorAll('.dropdown-toggle').forEach(btn => {
        btn.classList.remove('justify-between');
        btn.classList.add('justify-center');
      });
    }
  });

  // ---------- Dropdown toggles: OPEN ONLY ----------
  document.querySelector('#sidebar').addEventListener('click', function(e) {
    const toggle = e.target.closest('.dropdown-toggle');
    if (!toggle) return;
    e.stopPropagation();
    e.preventDefault();
    const targetId = toggle.getAttribute('data-target');
    const target = document.getElementById(targetId);
    const arrow = toggle.querySelector('.arrow');
    if (target) {
      target.classList.remove('hidden');
      target.style.pointerEvents = 'auto';
      if (arrow) arrow.classList.add('rotate-180');
      saveOpenDropdowns();   // <-- persist open state immediately
    }
  }, true);

  // Prevent clicks inside dropdown content from closing anything
  document.querySelectorAll('.dropdown-content').forEach(el => {
    el.addEventListener('click', (e) => e.stopPropagation());
  });
  document.getElementById('sidebar').addEventListener('click', (e) => e.stopPropagation());

  // ---------- Save state when leaving the page ----------
  window.addEventListener('beforeunload', saveOpenDropdowns);

  // Restore dropdowns on page load
  restoreOpenDropdowns();

  // ====== Page‑specific functions (modals, etc.) can be placed below ======
</script>

<script src="https://unpkg.com/lucide@latest"></script>
<script src="js/sidebar.js"></script>
<script>
  // Initialize Lucide icons AFTER the sidebar script runs
  lucide.createIcons();
</script>
</body>
</html>
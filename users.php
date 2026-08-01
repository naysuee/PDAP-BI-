<?php
/**
 * users.php
 * User Management with full RBAC integration
 */
require_once __DIR__ . '/bridge/auth.php';

// Require authentication and permission
auth_init();
require_permission('manage_users');

$currentUser = current_user();
$isSuperAdmin = $currentUser && $currentUser['role'] === 'super_admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>User Management - DataPrep</title>
  <?php include __DIR__ . '/components/theme-init.php'; ?>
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

        <!-- Stats Cards -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6" id="statsGrid">
          <div class="bg-blue-50 dark:bg-gray-700 p-4 rounded-lg border border-blue-200 dark:border-gray-600">
            <p class="text-sm text-gray-600 dark:text-gray-400">Total Users</p>
            <p class="text-2xl font-bold text-blue-800 dark:text-blue-400" id="statTotal">0</p>
          </div>
          <div class="bg-green-50 dark:bg-gray-700 p-4 rounded-lg border border-green-200 dark:border-gray-600">
            <p class="text-sm text-gray-600 dark:text-gray-400">Active</p>
            <p class="text-2xl font-bold text-green-800 dark:text-green-400" id="statActive">0</p>
          </div>
          <div class="bg-yellow-50 dark:bg-gray-700 p-4 rounded-lg border border-yellow-200 dark:border-gray-600">
            <p class="text-sm text-gray-600 dark:text-gray-400">Inactive</p>
            <p class="text-2xl font-bold text-yellow-800 dark:text-yellow-400" id="statInactive">0</p>
          </div>
          <div class="bg-purple-50 dark:bg-gray-700 p-4 rounded-lg border border-purple-200 dark:border-gray-600">
            <p class="text-sm text-gray-600 dark:text-gray-400">Admins</p>
            <p class="text-2xl font-bold text-purple-800 dark:text-purple-400" id="statAdmins">0</p>
          </div>
        </div>

        <!-- Filters -->
        <div class="flex items-center justify-between mb-4">
          <div class="flex items-center space-x-3">
            <input type="text" id="searchInput" placeholder="Search users..." class="px-3 py-2 border rounded-lg text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
            <select id="statusFilter" class="px-3 py-2 border rounded-lg text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
              <option value="">All Status</option>
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
              <option value="suspended">Suspended</option>
            </select>
          </div>
          <button onclick="openUserModal()" class="bg-blue-800 text-white px-4 py-2 rounded-lg hover:bg-blue-700 flex items-center space-x-2">
            <i data-lucide="user-plus" class="w-4 h-4"></i>
            <span>Add User</span>
          </button>
        </div>

        <!-- Users Table -->
        <div class="overflow-x-auto border rounded-lg dark:border-gray-700">
          <table class="w-full text-left">
            <thead class="bg-gray-50 dark:bg-gray-700 border-b dark:border-gray-600">
              <tr>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">User</th>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">Roles</th>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">Status</th>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">Last Login</th>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">Actions</th>
              </tr>
            </thead>
            <tbody id="usersTableBody" class="divide-y dark:divide-gray-700"></tbody>
          </table>
        </div>
        <p id="noUsers" class="text-sm text-gray-400 mt-4 hidden">No users found.</p>

        <!-- Pagination -->
        <div class="flex items-center justify-between mt-4">
          <span id="pageInfo" class="text-sm text-gray-500 dark:text-gray-400"></span>
          <div class="flex space-x-1" id="paginationBtns"></div>
        </div>
      </div>
    </main>
  </div>

  <!-- User Modal (Add/Edit) -->
  <div id="userModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-6 w-full max-w-md">
      <h3 id="userModalTitle" class="text-lg font-semibold text-gray-700 dark:text-gray-200 mb-4">Add User</h3>
      <input type="hidden" id="userId">
      <div class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">Username</label>
          <input type="text" id="username" class="mt-1 w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">Email</label>
          <input type="email" id="email" class="mt-1 w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">First Name</label>
          <input type="text" id="firstName" class="mt-1 w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">Last Name</label>
          <input type="text" id="lastName" class="mt-1 w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">Password</label>
          <div class="relative">
            <input type="password" id="password" class="mt-1 w-full px-3 py-2 pr-10 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
            <button type="button" onclick="togglePassword('password', this)" class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
              <i data-lucide="eye" class="w-5 h-5"></i>
            </button>
          </div>
          <p class="text-xs text-gray-500 mt-1">Leave blank to keep current password when editing</p>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">Roles</label>
          <select id="roles" multiple class="mt-1 w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" size="4">
            <!-- Options populated by JS -->
          </select>
          <p class="text-xs text-gray-500 mt-1">Hold Ctrl to select multiple roles</p>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">Status</label>
          <select id="status" class="mt-1 w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
            <option value="suspended">Suspended</option>
          </select>
        </div>
      </div>
      <div class="mt-6 flex justify-end space-x-3">
        <button onclick="closeUserModal()" class="px-4 py-2 border rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 dark:border-gray-600 dark:text-gray-300">Cancel</button>
        <button onclick="saveUser()" class="px-4 py-2 bg-blue-800 text-white rounded-lg hover:bg-blue-700">Save</button>
      </div>
    </div>
  </div>

  <!-- Permissions Modal -->
  <div id="permissionsModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-6 w-full max-w-2xl">
      <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200 mb-4">User Permissions</h3>
      <input type="hidden" id="permUserId">
      <div id="permissionsList" class="space-y-2 max-h-96 overflow-y-auto"></div>
      <div class="mt-6 flex justify-end space-x-3">
        <button onclick="closePermissionsModal()" class="px-4 py-2 border rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 dark:border-gray-600 dark:text-gray-300">Cancel</button>
        <button onclick="savePermissions()" class="px-4 py-2 bg-blue-800 text-white rounded-lg hover:bg-blue-700">Save Permissions</button>
      </div>
    </div>
  </div>

  <script src="../js/users.js"></script>
</body>
</html>

<?php
/**
 * audit.php
 * Login/Logout History and Transaction History
 */
require_once __DIR__ . '/bridge/auth.php';

// Require authentication
auth_init();
require_auth();

$currentUser = current_user();
$isSuperAdmin = $currentUser && $currentUser['role'] === 'super_admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Audit Logs - DataPrep</title>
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
          <i data-lucide="scroll-text" class="w-6 h-6 text-blue-800"></i>
          <span>Audit Logs</span>
        </h2>

        <!-- Tabs -->
        <div class="flex space-x-4 mb-6 border-b dark:border-gray-700">
          <button onclick="switchTab('login')" id="loginTab" class="px-4 py-2 border-b-2 border-blue-800 text-blue-800 font-medium">Login/Logout History</button>
          <button onclick="switchTab('transaction')" id="transactionTab" class="px-4 py-2 border-b-2 border-transparent text-gray-600 dark:text-gray-400 hover:text-gray-800">Transaction History</button>
        </div>

        <!-- Login/Logout History -->
        <div id="loginHistorySection">
          <div class="flex items-center justify-between mb-4">
            <div class="flex items-center space-x-3">
              <input type="text" id="loginSearch" placeholder="Search username..." class="px-3 py-2 border rounded-lg text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
              <select id="loginActionFilter" class="px-3 py-2 border rounded-lg text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                <option value="">All Actions</option>
                <option value="LOGIN">Login</option>
                <option value="LOGOUT">Logout</option>
                <option value="SESSION_TIMEOUT">Session Timeout</option>
                <option value="LOGIN_FAILED">Login Failed</option>
              </select>
            </div>
            <?php if ($isSuperAdmin): ?>
            <button onclick="exportLoginHistory()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 flex items-center space-x-2">
              <i data-lucide="download" class="w-4 h-4"></i>
              <span>Export PDF</span>
            </button>
            <?php endif; ?>
          </div>

          <div class="overflow-x-auto border rounded-lg dark:border-gray-700">
            <table class="w-full text-left">
              <thead class="bg-gray-50 dark:bg-gray-700 border-b dark:border-gray-600">
                <tr>
                  <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">User</th>
                  <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">Action</th>
                  <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">Status</th>
                  <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">IP Address</th>
                  <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">Date/Time</th>
                </tr>
              </thead>
              <tbody id="loginHistoryBody" class="divide-y dark:divide-gray-700"></tbody>
            </table>
          </div>
          <p id="noLoginHistory" class="text-sm text-gray-400 mt-4 hidden">No login history found.</p>

          <div class="flex items-center justify-between mt-4">
            <span id="loginPageInfo" class="text-sm text-gray-500 dark:text-gray-400"></span>
            <div class="flex space-x-1" id="loginPaginationBtns"></div>
          </div>
        </div>

        <!-- Transaction History -->
        <div id="transactionHistorySection" class="hidden">
          <div class="flex items-center justify-between mb-4">
            <div class="flex items-center space-x-3">
              <input type="text" id="txnSearch" placeholder="Search..." class="px-3 py-2 border rounded-lg text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
              <select id="txnActionFilter" class="px-3 py-2 border rounded-lg text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                <option value="">All Actions</option>
                <option value="user_create">User Created</option>
                <option value="user_edit">User Updated</option>
                <option value="user_delete">User Deleted</option>
                <option value="sql_upload">SQL Upload</option>
                <option value="sql_test">SQL Tested</option>
              </select>
              <select id="txnStatusFilter" class="px-3 py-2 border rounded-lg text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                <option value="">All Status</option>
                <option value="success">Success</option>
                <option value="failed">Failed</option>
              </select>
            </div>
            <?php if ($isSuperAdmin): ?>
            <button onclick="exportTransactionHistory()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 flex items-center space-x-2">
              <i data-lucide="download" class="w-4 h-4"></i>
              <span>Export PDF</span>
            </button>
            <?php endif; ?>
          </div>

          <div class="overflow-x-auto border rounded-lg dark:border-gray-700">
            <table class="w-full text-left">
              <thead class="bg-gray-50 dark:bg-gray-700 border-b dark:border-gray-600">
                <tr>
                  <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">User</th>
                  <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">Action</th>
                  <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">Description</th>
                  <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">Status</th>
                  <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">Date/Time</th>
                </tr>
              </thead>
              <tbody id="transactionHistoryBody" class="divide-y dark:divide-gray-700"></tbody>
            </table>
          </div>
          <p id="noTransactions" class="text-sm text-gray-400 mt-4 hidden">No transactions found.</p>

          <div class="flex items-center justify-between mt-4">
            <span id="txnPageInfo" class="text-sm text-gray-500 dark:text-gray-400"></span>
            <div class="flex space-x-1" id="txnPaginationBtns"></div>
          </div>
        </div>
      </div>
    </main>
  </div>

  <script src="../js/audit.js"></script>
</body>
</html>

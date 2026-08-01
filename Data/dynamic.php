<?php
require_once __DIR__ . '/../bridge/auth.php';
auth_init();
require_auth();
require_permission('execute_sql');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SQL Scripts Manager - DataPrep</title>
  <?php include __DIR__ . '/../components/theme-init.php'; ?>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <style>
    .glass-card {
      background: rgba(255, 255, 255, 0.7);
      backdrop-filter: blur(10px);
      -webkit-backdrop-filter: blur(10px);
      border: 1px solid rgba(255, 255, 255, 0.3);
      transition: all 0.3s ease;
    }
    .glass-card:hover {
      background: rgba(255, 255, 255, 0.9);
      box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
      transform: translateY(-2px);
    }
    .dark .glass-card {
      background: rgba(31, 41, 55, 0.7);
      border-color: rgba(75, 85, 99, 0.3);
    }
    .dark .glass-card:hover {
      background: rgba(31, 41, 55, 0.9);
    }
    /* Loading overlay */
    #loadingOverlay {
      display: none;
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, 0.5);
      z-index: 100;
      align-items: center;
      justify-content: center;
    }
    #loadingOverlay.active { display: flex; }
    .spinner {
      border: 4px solid rgba(255,255,255,0.3);
      border-top-color: #fff;
      border-radius: 50%;
      width: 48px;
      height: 48px;
      animation: spin 0.8s linear infinite;
    }
    @keyframes spin { to { transform: rotate(360deg); } }
  </style>
</head>
<body class="flex h-screen overflow-hidden bg-white dark:bg-gray-900">
  <?php include __DIR__ . '/../components/sidebar.php'; ?>
  <div class="flex-1 flex flex-col overflow-hidden">
    <?php include __DIR__ . '/../components/navbar.php'; ?>
    <main class="flex-1 overflow-y-auto p-6">
      <!-- ====== 5 STAT CARDS ====== -->
      <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4 mb-6" id="statsGrid">
        <div class="glass-card rounded-xl p-4 flex items-center space-x-3 border border-gray-200 shadow-sm hover:shadow-md">
          <div class="p-2 rounded-full bg-blue-100 text-blue-800">
            <i data-lucide="file-code-2" class="w-5 h-5"></i>
          </div>
          <div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Total Scripts</p>
            <p class="text-xl font-bold text-gray-700 dark:text-gray-200" id="statTotal">0</p>
          </div>
        </div>
        <div class="glass-card rounded-xl p-4 flex items-center space-x-3 border border-gray-200 shadow-sm hover:shadow-md">
          <div class="p-2 rounded-full bg-gray-100 text-gray-600">
            <i data-lucide="file-x" class="w-5 h-5"></i>
          </div>
          <div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Disabled Scripts</p>
            <p class="text-xl font-bold text-gray-700 dark:text-gray-200" id="statDisabled">0</p>
          </div>
        </div>
        <div class="glass-card rounded-xl p-4 flex items-center space-x-3 border border-gray-200 shadow-sm hover:shadow-md">
          <div class="p-2 rounded-full bg-green-100 text-green-800">
            <i data-lucide="file-check" class="w-5 h-5"></i>
          </div>
          <div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Active Scripts</p>
            <p class="text-xl font-bold text-gray-700 dark:text-gray-200" id="statActive">0</p>
          </div>
        </div>
        <div class="glass-card rounded-xl p-4 flex items-center space-x-3 border border-gray-200 shadow-sm hover:shadow-md">
          <div class="p-2 rounded-full bg-purple-100 text-purple-800">
            <i data-lucide="hard-drive" class="w-5 h-5"></i>
          </div>
          <div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Total MB</p>
            <p class="text-xl font-bold text-gray-700 dark:text-gray-200" id="statSize">0.00</p>
          </div>
        </div>
        <div class="glass-card rounded-xl p-4 flex items-center space-x-3 border border-gray-200 shadow-sm hover:shadow-md">
          <div class="p-2 rounded-full bg-yellow-100 text-yellow-800">
            <i data-lucide="clock" class="w-5 h-5"></i>
          </div>
          <div>
            <p class="text-xs text-gray-500 dark:text-gray-400">New (24h)</p>
            <p class="text-xl font-bold text-gray-700 dark:text-gray-200" id="statRecent">0</p>
          </div>
        </div>
      </div>

      <!-- Upload + Read Section -->
      <div class="bg-white dark:bg-gray-800 rounded-lg shadow border dark:border-gray-700 p-6 mb-6">
        <div class="flex items-center justify-between mb-4">
          <h2 class="text-xl font-semibold text-gray-700 dark:text-gray-200 flex items-center space-x-2">
            <i data-lucide="upload-cloud" class="w-6 h-6 text-blue-800"></i>
            <span>Upload & Read SQL File</span>
          </h2>
          <div class="flex items-center space-x-3">
            <label class="cursor-pointer border border-blue-300 text-blue-800 dark:text-blue-400 px-4 py-2 rounded-lg text-sm hover:bg-blue-50 dark:hover:bg-gray-700 flex items-center space-x-1">
              <i data-lucide="upload" class="w-4 h-4"></i>
              <span>Upload SQL File</span>
              <input type="file" id="uploadSqlInput" accept=".sql" class="hidden">
            </label>
            <button id="readSqlBtn" class="bg-blue-800 text-white px-4 py-2 rounded-lg hover:bg-blue-700 flex items-center space-x-2 disabled:opacity-50 disabled:cursor-not-allowed" disabled>
              <i data-lucide="file-search" class="w-4 h-4"></i>
              <span>Read SQL File</span>
            </button>
          </div>
        </div>

        <!-- Uploaded file info -->
        <div id="uploadedFileInfo" class="hidden p-4 bg-blue-50 dark:bg-gray-700 rounded-lg mb-4">
          <div class="flex items-center justify-between">
            <div class="flex items-center space-x-2">
              <i data-lucide="file-text" class="w-5 h-5 text-blue-800"></i>
              <span id="uploadedFileName" class="font-medium text-gray-800 dark:text-gray-200"></span>
              <span id="uploadedFileSize" class="text-sm text-gray-500 dark:text-gray-400"></span>
            </div>
            <span id="uploadedFileStatus" class="px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-800">Uploaded</span>
          </div>
        </div>

        <!-- Parsed result -->
        <div id="parsedResult" class="hidden">
          <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200 mb-3 flex items-center space-x-2">
            <i data-lucide="braces" class="w-5 h-5 text-blue-800"></i>
            <span>Detected Parameters</span>
          </h3>
          <div id="parsedParams" class="flex flex-wrap gap-2 mb-4"></div>
          <div id="parameterValues" class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-4"></div>
          <div class="flex items-center gap-3 mb-4">
            <button id="generateSqlBtn" class="bg-blue-800 text-white px-4 py-2 rounded-lg hover:bg-blue-700 disabled:opacity-50" disabled>Generate SQL</button>
            <span class="text-sm text-gray-500 dark:text-gray-400">Values are saved with this script when generated.</span>
          </div>
          <pre id="generatedSqlPreview" class="hidden bg-gray-900 text-gray-100 p-4 rounded-lg text-xs font-mono overflow-x-auto max-h-64 mb-4"></pre>
          <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200 mb-2">SQL Preview</h3>
          <pre id="parsedSqlPreview" class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg text-xs font-mono overflow-x-auto max-h-64 text-gray-800 dark:text-gray-200"></pre>
        </div>
      </div>

      <!-- Scripts Table -->
      <div class="bg-white dark:bg-gray-800 rounded-lg shadow border dark:border-gray-700 p-6">
        <div class="flex items-center justify-between mb-6">
          <h2 class="text-xl font-semibold text-gray-700 dark:text-gray-200 flex items-center space-x-2">
            <i data-lucide="file-code-2" class="w-6 h-6 text-blue-800"></i>
            <span>Predefined SQL Scripts</span>
          </h2>
          <button id="addScriptBtn" class="bg-blue-800 text-white px-4 py-2 rounded-lg hover:bg-blue-700 flex items-center space-x-2">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>New Script</span>
          </button>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left">
            <thead class="bg-gray-50 dark:bg-gray-700 border-b dark:border-gray-600">
              <tr>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">Script Name</th>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">Description</th>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">Last Modified</th>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">Status</th>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600 dark:text-gray-300">CRUD</th>
              </tr>
            </thead>
            <tbody id="scriptsTableBody" class="divide-y dark:divide-gray-700"></tbody>
          </table>
        </div>
        <p id="emptyMessage" class="text-sm text-gray-400 mt-4 hidden">No scripts saved yet.</p>

        <!-- Pagination -->
        <div class="flex items-center justify-between mt-4">
          <span id="pageInfo" class="text-sm text-gray-500 dark:text-gray-400"></span>
          <div class="flex space-x-1" id="paginationBtns"></div>
        </div>
      </div>
    </main>
  </div>

  <!-- Loading Overlay -->
  <div id="loadingOverlay">
    <div class="text-center">
      <div class="spinner mx-auto mb-4"></div>
      <p id="loadingText" class="text-white font-medium">Processing...</p>
    </div>
  </div>

  <!-- Add / Edit Script Modal -->
  <div id="scriptModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-6 w-full max-w-3xl">
      <h3 id="modalTitle" class="text-lg font-semibold text-gray-700 dark:text-gray-200 mb-4">Add New Script</h3>
      <input type="hidden" id="scriptId">
      <div class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">Script Name</label>
          <input type="text" id="scriptName" class="mt-1 w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" placeholder="e.g., Perf">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">Description</label>
          <input type="text" id="scriptDesc" class="mt-1 w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" placeholder="Short description">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">SQL Code</label>
          <textarea id="scriptSql" rows="12" class="mt-1 w-full px-3 py-2 border rounded-lg font-mono text-sm dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" placeholder="SELECT ..."></textarea>
        </div>
        <div id="scriptDetectedParams" class="hidden">
          <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-2">Detected Parameters</label>
          <div id="scriptParamsList" class="flex flex-wrap gap-2"></div>
        </div>
      </div>
      <div class="mt-6 flex justify-end space-x-3">
        <button id="cancelModalBtn" class="px-4 py-2 border rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 dark:border-gray-600 dark:text-gray-300">Cancel</button>
        <button id="saveScriptBtn" class="px-4 py-2 bg-blue-800 text-white rounded-lg hover:bg-blue-700">Save</button>
      </div>
    </div>
  </div>

  <!-- Delete Confirmation Modal -->
  <div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-6 w-full max-w-sm">
      <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200 mb-2">Delete Script</h3>
      <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">Are you sure you want to delete this script? This action cannot be undone.</p>
      <input type="hidden" id="deleteScriptId">
      <div class="flex justify-end space-x-3">
        <button id="cancelDeleteBtn" class="px-4 py-2 border rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 dark:border-gray-600 dark:text-gray-300">Cancel</button>
        <button id="confirmDeleteBtn" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">Delete</button>
      </div>
    </div>
  </div>

  <script src="../js/dynamic.js"></script>
</body>
</html>

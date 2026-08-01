<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SQL Terminal - DataPrep</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <style>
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
<body class="flex h-screen overflow-hidden bg-white">
  <?php include __DIR__ . '/../components/sidebar.php'; ?>
  <div class="flex-1 flex flex-col overflow-hidden">
    <?php include __DIR__ . '/../components/navbar.php'; ?>
    <main class="flex-1 overflow-y-auto p-6">
      <!-- Header -->
      <div class="mb-6">
        <h2 class="text-xl font-semibold text-gray-700 flex items-center space-x-2">
          <i data-lucide="terminal" class="w-6 h-6 text-blue-800"></i>
          <span>SQL Terminal</span>
        </h2>
        <p class="text-sm text-gray-500 mt-1">Execute SQL queries against your datasets.</p>
      </div>

      <!-- Script Selector + Actions -->
      <div class="bg-white rounded-lg shadow border p-6 mb-6">
        <div class="flex items-center justify-between mb-3">
          <label class="block text-sm font-medium text-gray-700">Predefined SQL Script</label>
          <div class="flex items-center space-x-3">
            <select id="scriptSelect" class="text-sm border rounded-lg px-3 py-1.5 bg-white">
              <option value="">-- Select Script --</option>
            </select>
            <button id="importBtn" class="text-blue-600 hover:text-blue-800 flex items-center space-x-1 text-sm">
              <i data-lucide="file-input" class="w-4 h-4"></i>
              <span>Import</span>
            </button>
            <button id="exportBtn" class="text-blue-600 hover:text-blue-800 flex items-center space-x-1 text-sm">
              <i data-lucide="download" class="w-4 h-4"></i>
              <span>Export</span>
            </button>
            <input type="file" id="importFileInput" accept=".sql,.txt" class="hidden">
          </div>
        </div>

        <!-- SQL Editor -->
        <textarea id="sqlEditor" class="w-full h-48 p-4 border rounded-lg font-mono text-sm bg-gray-50 focus:ring-2 focus:ring-blue-500 focus:outline-none" placeholder="Enter your SQL query here..."></textarea>

        <div class="flex justify-between mt-4">
          <div class="flex space-x-2">
            <button id="generateBtn" class="bg-blue-800 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition flex items-center space-x-2">
              <i data-lucide="wand-2" class="w-4 h-4"></i>
              <span>Generate SQL</span>
            </button>
            <button id="testBtn" class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700 transition flex items-center space-x-2">
              <i data-lucide="play" class="w-4 h-4"></i>
              <span>Test SQL</span>
            </button>
            <button id="clearBtn" class="border border-gray-300 text-gray-600 px-4 py-2 rounded-lg hover:bg-gray-50 transition">
              Clear
            </button>
          </div>
          <div id="statusMessage" class="text-sm text-gray-500 flex items-center space-x-1 hidden">
            <i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i>
            <span>Executing...</span>
          </div>
        </div>
      </div>

      <!-- Query Results -->
      <div id="resultsContainer" class="bg-white rounded-lg shadow border p-6 mb-6 hidden">
        <h3 class="text-lg font-semibold text-gray-700 mb-3 flex items-center space-x-2">
          <i data-lucide="table" class="w-5 h-5 text-blue-800"></i>
          <span>Results</span>
        </h3>
        <div id="resultsContent" class="text-sm text-gray-600"></div>
      </div>

      <!-- Transaction History -->
      <div class="bg-white rounded-lg shadow border p-6">
        <div class="flex items-center justify-between mb-4">
          <h3 class="text-lg font-semibold text-gray-700 flex items-center space-x-2">
            <i data-lucide="history" class="w-5 h-5 text-blue-800"></i>
            <span>Transaction History</span>
          </h3>
          <div class="flex items-center space-x-2">
            <input type="text" id="txnSearch" placeholder="Search..." class="px-3 py-1.5 border rounded-lg text-sm">
            <select id="txnActionFilter" class="px-3 py-1.5 border rounded-lg text-sm">
              <option value="">All Actions</option>
              <option value="upload">Upload</option>
              <option value="read">Read</option>
              <option value="script_create">Script Created</option>
              <option value="script_edit">Script Edited</option>
              <option value="script_delete">Script Deleted</option>
              <option value="sql_generate">SQL Generated</option>
              <option value="sql_test">SQL Tested</option>
            </select>
            <select id="txnStatusFilter" class="px-3 py-1.5 border rounded-lg text-sm">
              <option value="">All Status</option>
              <option value="success">Success</option>
              <option value="failed">Failed</option>
              <option value="pending">Pending</option>
            </select>
          </div>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left">
            <thead class="bg-gray-50 border-b">
              <tr>
                <th class="px-4 py-2 text-sm font-semibold text-gray-600">ID</th>
                <th class="px-4 py-2 text-sm font-semibold text-gray-600">User</th>
                <th class="px-4 py-2 text-sm font-semibold text-gray-600">Action</th>
                <th class="px-4 py-2 text-sm font-semibold text-gray-600">Description</th>
                <th class="px-4 py-2 text-sm font-semibold text-gray-600">Status</th>
                <th class="px-4 py-2 text-sm font-semibold text-gray-600">Date/Time</th>
              </tr>
            </thead>
            <tbody id="txnBody" class="divide-y"></tbody>
          </table>
        </div>
        <p id="noTxn" class="text-sm text-gray-400 mt-4 hidden">No transactions yet.</p>

        <!-- Pagination -->
        <div class="flex items-center justify-between mt-4">
          <span id="txnPageInfo" class="text-sm text-gray-500"></span>
          <div class="flex space-x-1" id="txnPaginationBtns"></div>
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

  <script src="../js/upload.js"></script>
</body>
</html>

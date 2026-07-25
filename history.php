<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SQL Scripts Manager - DataPrep</title>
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
  </style>
</head>
<body class="flex h-screen overflow-hidden bg-white">
  <?php include 'sidebar.php'; ?>
  <div class="flex-1 flex flex-col overflow-hidden">
    <?php include 'navbar.php'; ?>
    <main class="flex-1 overflow-y-auto p-6">
      <!-- ====== 5 STAT CARDS (glass + border + shadow) ====== -->
      <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4 mb-6" id="statsGrid">
        <!-- Total Scripts -->
        <div class="glass-card rounded-xl p-4 flex items-center space-x-3 border border-gray-200 shadow-sm hover:shadow-md">
          <div class="p-2 rounded-full bg-blue-100 text-blue-800">
            <i data-lucide="file-code-2" class="w-5 h-5"></i>
          </div>
          <div>
            <p class="text-xs text-gray-500">Total Scripts</p>
            <p class="text-xl font-bold text-gray-700" id="statTotal">0</p>
          </div>
        </div>
        <!-- Disabled Scripts -->
        <div class="glass-card rounded-xl p-4 flex items-center space-x-3 border border-gray-200 shadow-sm hover:shadow-md">
          <div class="p-2 rounded-full bg-gray-100 text-gray-600">
            <i data-lucide="file-x" class="w-5 h-5"></i>
          </div>
          <div>
            <p class="text-xs text-gray-500">Disabled Scripts</p>
            <p class="text-xl font-bold text-gray-700" id="statDisabled">0</p>
          </div>
        </div>
        <!-- Active Scripts -->
        <div class="glass-card rounded-xl p-4 flex items-center space-x-3 border border-gray-200 shadow-sm hover:shadow-md">
          <div class="p-2 rounded-full bg-green-100 text-green-800">
            <i data-lucide="file-check" class="w-5 h-5"></i>
          </div>
          <div>
            <p class="text-xs text-gray-500">Active Scripts</p>
            <p class="text-xl font-bold text-gray-700" id="statActive">0</p>
          </div>
        </div>
        <!-- Total MB -->
        <div class="glass-card rounded-xl p-4 flex items-center space-x-3 border border-gray-200 shadow-sm hover:shadow-md">
          <div class="p-2 rounded-full bg-purple-100 text-purple-800">
            <i data-lucide="hard-drive" class="w-5 h-5"></i>
          </div>
          <div>
            <p class="text-xs text-gray-500">Total MB</p>
            <p class="text-xl font-bold text-gray-700" id="statSize">0.00</p>
          </div>
        </div>
        <!-- Newly Uploaded (24h) -->
        <div class="glass-card rounded-xl p-4 flex items-center space-x-3 border border-gray-200 shadow-sm hover:shadow-md">
          <div class="p-2 rounded-full bg-yellow-100 text-yellow-800">
            <i data-lucide="clock" class="w-5 h-5"></i>
          </div>
          <div>
            <p class="text-xs text-gray-500">New (24h)</p>
            <p class="text-xl font-bold text-gray-700" id="statRecent">0</p>
          </div>
        </div>
      </div>

      <!-- Scripts Table -->
      <div class="bg-white rounded-lg shadow border p-6">
        <div class="flex items-center justify-between mb-6">
          <h2 class="text-xl font-semibold text-gray-700 flex items-center space-x-2">
            <i data-lucide="file-code-2" class="w-6 h-6 text-blue-800"></i>
            <span>Predefined SQL Scripts</span>
          </h2>
          <div class="flex items-center space-x-3">
            <label class="cursor-pointer border border-gray-300 px-3 py-2 rounded-lg text-sm hover:bg-gray-50 flex items-center space-x-1">
              <i data-lucide="upload" class="w-4 h-4"></i>
              <span>Upload .sql</span>
              <input type="file" id="uploadSqlInput" accept=".sql" class="hidden">
            </label>
            <button id="addScriptBtn" class="bg-blue-800 text-white px-4 py-2 rounded-lg hover:bg-blue-700 flex items-center space-x-2">
              <i data-lucide="plus" class="w-4 h-4"></i>
              <span>New Script</span>
            </button>
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left">
            <thead class="bg-gray-50 border-b">
              <tr>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600">Script Name</th>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600">Description</th>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600">Last Modified</th>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600">Status</th>
                <th class="px-4 py-3 text-sm font-semibold text-gray-600">CRUD</th>
              </tr>
            </thead>
            <tbody id="scriptsTableBody" class="divide-y"></tbody>
          </table>
        </div>
        <p id="emptyMessage" class="text-sm text-gray-400 mt-4 hidden">No scripts saved yet.</p>

        <!-- Pagination -->
        <div class="flex items-center justify-between mt-4">
          <span id="pageInfo" class="text-sm text-gray-500"></span>
          <div class="flex space-x-1" id="paginationBtns"></div>
        </div>
      </div>
    </main>
  </div>

  <!-- Add / Edit Script Modal (unchanged) -->
  <div id="scriptModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
    <div class="bg-white rounded-lg shadow-lg p-6 w-full max-w-3xl">
      <h3 id="modalTitle" class="text-lg font-semibold text-gray-700 mb-4">Add New Script</h3>
      <input type="hidden" id="scriptId">
      <div class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-600">Script Name</label>
          <input type="text" id="scriptName" class="mt-1 w-full px-3 py-2 border rounded-lg" placeholder="e.g., Perf">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-600">Description</label>
          <input type="text" id="scriptDesc" class="mt-1 w-full px-3 py-2 border rounded-lg" placeholder="Short description">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-600">SQL Code</label>
          <textarea id="scriptSql" rows="12" class="mt-1 w-full px-3 py-2 border rounded-lg font-mono text-sm" placeholder="SELECT ..."></textarea>
        </div>
      </div>
      <div class="mt-6 flex justify-end space-x-3">
        <button id="cancelModalBtn" class="px-4 py-2 border rounded-lg hover:bg-gray-50">Cancel</button>
        <button id="saveScriptBtn" class="px-4 py-2 bg-blue-800 text-white rounded-lg hover:bg-blue-700">Save</button>
      </div>
    </div>
  </div>

  <!-- Delete Confirmation Modal (unchanged) -->
  <div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
    <div class="bg-white rounded-lg shadow-lg p-6 w-full max-w-sm">
      <h3 class="text-lg font-semibold text-gray-700 mb-2">Delete Script</h3>
      <p class="text-sm text-gray-500 mb-4">Are you sure you want to delete this script? This action cannot be undone.</p>
      <input type="hidden" id="deleteScriptId">
      <div class="flex justify-end space-x-3">
        <button id="cancelDeleteBtn" class="px-4 py-2 border rounded-lg hover:bg-gray-50">Cancel</button>
        <button id="confirmDeleteBtn" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">Delete</button>
      </div>
    </div>
  </div>

  <script src="js/sidebar.js"></script>
  <script>
    lucide.createIcons();

    // ---------- Data (with disabled property) ----------
    let scripts = [
      { id: 1, name: 'Perf', desc: 'Performance metrics query', sql: 'SELECT * FROM performance_metrics;', lastModified: '2026-07-26 08:30', disabled: false },
      { id: 2, name: 'Lesson', desc: 'Lesson progress query', sql: 'SELECT lesson_id, title, status FROM lessons;', lastModified: '2026-07-18 14:15', disabled: true },
      { id: 3, name: 'CPL', desc: 'CPL records query', sql: 'SELECT * FROM cpl_records;', lastModified: '2026-07-26 09:00', disabled: false },
      { id: 4, name: 'FT', desc: 'Fault tolerance report', sql: 'SELECT * FROM fault_tolerance;', lastModified: '2026-07-12 16:45', disabled: true },
      { id: 5, name: 'QHBLE', desc: 'QHBLE data extract', sql: 'SELECT * FROM qhble_data;', lastModified: '2026-07-25 10:20', disabled: false }
    ];
    let nextId = 6;

    // Additional dummy data with random disabled states
    for (let i = 6; i <= 40; i++) {
      scripts.push({
        id: nextId,
        name: `Script ${i}`,
        desc: `Automated script number ${i}`,
        sql: `SELECT ${i} FROM test_data;`,
        lastModified: `2026-07-${String(i).padStart(2,'0')} 09:00`,
        disabled: Math.random() < 0.3 // ~30% disabled
      });
      nextId++;
    }

    // Pagination
    const PAGE_SIZE = 25;
    let currentPage = 1;

    // DOM elements
    const scriptsTableBody = document.getElementById('scriptsTableBody');
    const emptyMessage = document.getElementById('emptyMessage');
    const pageInfo = document.getElementById('pageInfo');
    const paginationBtns = document.getElementById('paginationBtns');
    // ... modal elements (same as before)

    const scriptModal = document.getElementById('scriptModal');
    const deleteModal = document.getElementById('deleteModal');
    const modalTitle = document.getElementById('modalTitle');
    const scriptId = document.getElementById('scriptId');
    const scriptName = document.getElementById('scriptName');
    const scriptDesc = document.getElementById('scriptDesc');
    const scriptSql = document.getElementById('scriptSql');
    const saveScriptBtn = document.getElementById('saveScriptBtn');
    const cancelModalBtn = document.getElementById('cancelModalBtn');
    const addScriptBtn = document.getElementById('addScriptBtn');
    const uploadSqlInput = document.getElementById('uploadSqlInput');
    const cancelDeleteBtn = document.getElementById('cancelDeleteBtn');
    const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
    const deleteScriptId = document.getElementById('deleteScriptId');

    // ---------- Update 5 Stat Cards ----------
    function updateStatsCards() {
      const now = new Date();
      const oneDayAgo = new Date(now.getTime() - 24 * 60 * 60 * 1000);

      const total = scripts.length;
      const activeCount = scripts.filter(s => !s.disabled).length;
      const disabledCount = scripts.filter(s => s.disabled).length;

      // Total size in MB: sum of SQL lengths (bytes) / (1024*1024)
      const totalBytes = scripts.reduce((sum, s) => sum + new Blob([s.sql]).size, 0);
      const totalMB = (totalBytes / (1024 * 1024)).toFixed(2);

      // Newly uploaded in last 24h: parse lastModified
      const recentCount = scripts.filter(s => {
        const modDate = new Date(s.lastModified);
        return modDate >= oneDayAgo && modDate <= now;
      }).length;

      document.getElementById('statTotal').textContent = total;
      document.getElementById('statDisabled').textContent = disabledCount;
      document.getElementById('statActive').textContent = activeCount;
      document.getElementById('statSize').textContent = totalMB;
      document.getElementById('statRecent').textContent = recentCount;
    }

    // ---------- Render Table ----------
    function renderTable() {
      const totalPages = Math.ceil(scripts.length / PAGE_SIZE) || 1;
      if (currentPage > totalPages) currentPage = totalPages;
      const start = (currentPage - 1) * PAGE_SIZE;
      const end = start + PAGE_SIZE;
      const pageItems = scripts.slice(start, end);

      scriptsTableBody.innerHTML = '';
      if (pageItems.length === 0) {
        emptyMessage.classList.remove('hidden');
      } else {
        emptyMessage.classList.add('hidden');
        pageItems.forEach(script => {
          const row = document.createElement('tr');
          row.className = 'hover:bg-gray-50';
          row.innerHTML = `
            <td class="px-4 py-3 text-sm font-medium text-gray-800">
              ${escapeHtml(script.name)}
              ${script.disabled ? '<span class="ml-2 text-xs bg-gray-200 text-gray-600 px-2 py-0.5 rounded-full">Disabled</span>' : ''}
            </td>
            <td class="px-4 py-3 text-sm text-gray-600">${escapeHtml(script.desc)}</td>
            <td class="px-4 py-3 text-sm text-gray-500">${script.lastModified}</td>
            <td class="px-4 py-3">
              <span class="px-2 py-1 text-xs rounded-full ${script.disabled ? 'bg-gray-100 text-gray-600' : 'bg-green-100 text-green-800'}">
                ${script.disabled ? 'Disabled' : 'Active'}
              </span>
            </td>
            <td class="px-4 py-3">
              <div class="flex items-center space-x-2">
                <!-- Edit -->
                <button class="text-blue-600 hover:text-blue-800 edit-btn" data-id="${script.id}" title="Edit">
                  <i data-lucide="pencil" class="w-4 h-4"></i>
                </button>
                <!-- Disable / Enable Toggle -->
                <button class="${script.disabled ? 'text-green-600 hover:text-green-800' : 'text-gray-500 hover:text-gray-700'} toggle-disable-btn" data-id="${script.id}" title="${script.disabled ? 'Enable' : 'Disable'}">
                  <i data-lucide="${script.disabled ? 'check-circle' : 'ban'}" class="w-4 h-4"></i>
                </button>
                <!-- Delete -->
                <button class="text-red-500 hover:text-red-700 delete-btn" data-id="${script.id}" title="Delete">
                  <i data-lucide="trash-2" class="w-4 h-4"></i>
                </button>
                <!-- Export -->
                <button class="text-green-600 hover:text-green-800 export-btn" data-id="${script.id}" title="Export">
                  <i data-lucide="download" class="w-4 h-4"></i>
                </button>
              </div>
            </td>
          `;
          scriptsTableBody.appendChild(row);
        });
      }

      updatePagination(totalPages);
      updateStatsCards();
      lucide.createIcons();
    }

    // Pagination functions (same as before, minor update for stats)
    function updatePagination(totalPages) {
      pageInfo.textContent = `Showing ${scriptsTableBody.children.length} of ${scripts.length} scripts`;

      let html = '';
      html += `<button ${currentPage === 1 ? 'disabled' : ''} class="px-3 py-1 border rounded hover:bg-gray-100 disabled:opacity-50" id="prevPage"><i data-lucide="chevron-left" class="w-4 h-4"></i></button>`;
      for (let i = 1; i <= totalPages; i++) {
        html += `<button class="px-3 py-1 border rounded ${i === currentPage ? 'bg-blue-800 text-white' : 'hover:bg-gray-100'}" data-page="${i}">${i}</button>`;
      }
      html += `<button ${currentPage === totalPages ? 'disabled' : ''} class="px-3 py-1 border rounded hover:bg-gray-100 disabled:opacity-50" id="nextPage"><i data-lucide="chevron-right" class="w-4 h-4"></i></button>`;

      paginationBtns.innerHTML = html;

      document.querySelectorAll('#paginationBtns button[data-page]').forEach(btn => {
        btn.addEventListener('click', (e) => {
          currentPage = parseInt(e.target.dataset.page || e.target.closest('button').dataset.page);
          renderTable();
        });
      });
      document.getElementById('prevPage')?.addEventListener('click', () => { if (currentPage > 1) { currentPage--; renderTable(); } });
      document.getElementById('nextPage')?.addEventListener('click', () => { if (currentPage < totalPages) { currentPage++; renderTable(); } });
    }

    function escapeHtml(text) {
      const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
      return text.replace(/[&<>"']/g, m => map[m]);
    }

    // Modal functions (same as before)
    function openAddModal() {
      modalTitle.textContent = 'Add New Script';
      scriptId.value = '';
      scriptName.value = '';
      scriptDesc.value = '';
      scriptSql.value = '';
      scriptModal.classList.remove('hidden');
    }

    function openEditModal(id) {
      const script = scripts.find(s => s.id == id);
      if (!script) return;
      modalTitle.textContent = 'Edit Script';
      scriptId.value = script.id;
      scriptName.value = script.name;
      scriptDesc.value = script.desc;
      scriptSql.value = script.sql;
      scriptModal.classList.remove('hidden');
    }

    function closeModal() {
      scriptModal.classList.add('hidden');
    }

    function openDeleteModal(id) {
      deleteScriptId.value = id;
      deleteModal.classList.remove('hidden');
    }

    function closeDeleteModal() {
      deleteModal.classList.add('hidden');
    }

    // Save script (unchanged)
    saveScriptBtn.addEventListener('click', () => {
      const name = scriptName.value.trim();
      const desc = scriptDesc.value.trim();
      const sql = scriptSql.value.trim();
      if (!name || !sql) {
        alert('Script name and SQL code are required.');
        return;
      }
      const now = new Date().toISOString().replace('T', ' ').slice(0, 16);
      const id = scriptId.value;
      if (id) {
        const script = scripts.find(s => s.id == id);
        if (script) {
          script.name = name;
          script.desc = desc;
          script.sql = sql;
          script.lastModified = now;
        }
      } else {
        scripts.push({ id: nextId++, name, desc, sql, lastModified: now, disabled: false });
      }
      renderTable();
      closeModal();
    });

    cancelModalBtn.addEventListener('click', closeModal);
    scriptModal.addEventListener('click', (e) => {
      if (e.target === scriptModal) closeModal();
    });

    // Delete script (unchanged)
    confirmDeleteBtn.addEventListener('click', () => {
      const id = parseInt(deleteScriptId.value);
      scripts = scripts.filter(s => s.id != id);
      if (scriptsTableBody.children.length === 0 && currentPage > 1) {
        currentPage--;
      }
      renderTable();
      closeDeleteModal();
    });
    cancelDeleteBtn.addEventListener('click', closeDeleteModal);
    deleteModal.addEventListener('click', (e) => {
      if (e.target === deleteModal) closeDeleteModal();
    });

    // Upload .sql (unchanged)
    uploadSqlInput.addEventListener('change', (e) => {
      const file = e.target.files[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = function(evt) {
        const content = evt.target.result;
        const baseName = file.name.replace(/\.sql$/i, '');
        openAddModal();
        scriptName.value = baseName;
        scriptDesc.value = `Imported from ${file.name}`;
        scriptSql.value = content;
      };
      reader.readAsText(file);
      uploadSqlInput.value = '';
    });

    // Table Actions (including disable toggle)
    scriptsTableBody.addEventListener('click', (e) => {
      const row = e.target.closest('tr');
      if (!row) return;

      const editBtn = e.target.closest('.edit-btn');
      if (editBtn) { openEditModal(editBtn.dataset.id); return; }

      const toggleDisableBtn = e.target.closest('.toggle-disable-btn');
      if (toggleDisableBtn) {
        const id = parseInt(toggleDisableBtn.dataset.id);
        const script = scripts.find(s => s.id == id);
        if (script) {
          script.disabled = !script.disabled;
          renderTable(); // refresh to update UI & stats
        }
        return;
      }

      const deleteBtn = e.target.closest('.delete-btn');
      if (deleteBtn) { openDeleteModal(deleteBtn.dataset.id); return; }

      const exportBtnEl = e.target.closest('.export-btn');
      if (exportBtnEl) {
        const id = exportBtnEl.dataset.id;
        const script = scripts.find(s => s.id == id);
        if (script) {
          const blob = new Blob([script.sql], { type: 'text/sql' });
          const url = URL.createObjectURL(blob);
          const a = document.createElement('a');
          a.href = url;
          a.download = `${script.name}.sql`;
          a.click();
          URL.revokeObjectURL(url);
        }
      }
    });

    addScriptBtn.addEventListener('click', openAddModal);

    // Initial render
    renderTable();
  </script>
</body>
</html>
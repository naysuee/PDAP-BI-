// js/dynamic.js
// Logic for Data/dynamic.php - SQL Scripts Manager
(function() {
  'use strict';

  const API_BASE = '../API/';
  const PAGE_SIZE = 25;
  let currentPage = 1;
  let scripts = [];
  let currentUploadedFileId = null;

  // DOM elements
  const uploadSqlInput = document.getElementById('uploadSqlInput');
  const readSqlBtn = document.getElementById('readSqlBtn');
  const uploadedFileInfo = document.getElementById('uploadedFileInfo');
  const uploadedFileName = document.getElementById('uploadedFileName');
  const uploadedFileSize = document.getElementById('uploadedFileSize');
  const uploadedFileStatus = document.getElementById('uploadedFileStatus');
  const parsedResult = document.getElementById('parsedResult');
  const parsedParams = document.getElementById('parsedParams');
  const parsedSqlPreview = document.getElementById('parsedSqlPreview');
  const parameterValues = document.getElementById('parameterValues');
  const generateSqlBtn = document.getElementById('generateSqlBtn');
  const generatedSqlPreview = document.getElementById('generatedSqlPreview');
  const scriptsTableBody = document.getElementById('scriptsTableBody');
  const emptyMessage = document.getElementById('emptyMessage');
  const pageInfo = document.getElementById('pageInfo');
  const paginationBtns = document.getElementById('paginationBtns');
  const loadingOverlay = document.getElementById('loadingOverlay');
  const loadingText = document.getElementById('loadingText');

  // Modal elements
  const scriptModal = document.getElementById('scriptModal');
  const deleteModal = document.getElementById('deleteModal');
  const modalTitle = document.getElementById('modalTitle');
  const scriptId = document.getElementById('scriptId');
  const scriptName = document.getElementById('scriptName');
  const scriptDesc = document.getElementById('scriptDesc');
  const scriptSql = document.getElementById('scriptSql');
  const scriptDetectedParams = document.getElementById('scriptDetectedParams');
  const scriptParamsList = document.getElementById('scriptParamsList');
  const saveScriptBtn = document.getElementById('saveScriptBtn');
  const cancelModalBtn = document.getElementById('cancelModalBtn');
  const addScriptBtn = document.getElementById('addScriptBtn');
  const cancelDeleteBtn = document.getElementById('cancelDeleteBtn');
  const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
  const deleteScriptId = document.getElementById('deleteScriptId');

  // ---------- Loading Overlay ----------
  function showLoading(text) {
    loadingText.textContent = text || 'Processing...';
    loadingOverlay.classList.add('active');
  }
  function hideLoading() {
    loadingOverlay.classList.remove('active');
  }

  // ---------- Upload SQL File ----------
  uploadSqlInput.addEventListener('change', async (e) => {
    const file = e.target.files[0];
    if (!file) return;

    showLoading('Uploading SQL file...');
    const formData = new FormData();
    formData.append('sql_file', file);

    try {
      const res = await fetch(API_BASE + 'upload_sql.php', { method: 'POST', body: formData });
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Upload failed');

      currentUploadedFileId = data.file.id;
      uploadedFileName.textContent = data.file.original_name;
      uploadedFileSize.textContent = (data.file.file_size / 1024).toFixed(1) + ' KB';
      uploadedFileStatus.textContent = 'Uploaded';
      uploadedFileStatus.className = 'px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-800';
      uploadedFileInfo.classList.remove('hidden');
      parsedResult.classList.add('hidden');
      readSqlBtn.disabled = false;

      // Log + notify handled by backend
      alert('File uploaded successfully!');
    } catch (err) {
      alert('Upload failed: ' + err.message);
    } finally {
      hideLoading();
      uploadSqlInput.value = '';
    }
  });

  // ---------- Read SQL File ----------
  readSqlBtn.addEventListener('click', async () => {
    if (!currentUploadedFileId) return;
    showLoading('Reading and parsing SQL file...');
    try {
      const res = await fetch(API_BASE + 'read_sql.php?id=' + currentUploadedFileId);
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Read failed');

      // Update status
      uploadedFileStatus.textContent = 'Read';
      uploadedFileStatus.className = 'px-2 py-1 text-xs rounded-full bg-green-100 text-green-800';

      // Display parsed parameters
      parsedParams.innerHTML = '';
      parameterValues.innerHTML = '';
      generatedSqlPreview.classList.add('hidden');
      if (data.file.parameters.length === 0) {
        parsedParams.innerHTML = '<span class="text-sm text-gray-500 dark:text-gray-400">No parameters detected.</span>';
      } else {
        data.file.parameters.forEach(p => {
          const badge = document.createElement('span');
          badge.className = 'px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200';
          badge.textContent = p.name + ' (' + p.type + ')';
          parsedParams.appendChild(badge);

          const field = document.createElement('label');
          field.className = 'block text-sm text-gray-600 dark:text-gray-300';
          field.textContent = p.label || p.name;
          const input = document.createElement('input');
          input.dataset.parameter = p.name;
          input.type = p.type === 'date' ? 'date' : p.type === 'number' ? 'number' : 'text';
          input.value = p.value || p.default_value || '';
          input.className = 'mt-1 w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200';
          field.appendChild(input);
          parameterValues.appendChild(field);
        });
      }

      // Display SQL preview
      parsedSqlPreview.textContent = data.file.content;
      parsedResult.classList.remove('hidden');
      generateSqlBtn.disabled = data.file.parameters.length === 0;

      loadScripts();

      alert('SQL file read successfully! Detected ' + data.file.parameters.length + ' parameter(s).');
    } catch (err) {
      alert('Read failed: ' + err.message);
    } finally {
      hideLoading();
    }
  });

  generateSqlBtn.addEventListener('click', async () => {
    if (!currentUploadedFileId) return;
    const parameters = {};
    parameterValues.querySelectorAll('[data-parameter]').forEach(input => { parameters[input.dataset.parameter] = input.value; });
    showLoading('Generating SQL...');
    try {
      const res = await fetch(API_BASE + 'generate_sql.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ script_id: currentUploadedFileId, parameters })
      });
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'SQL generation failed');
      generatedSqlPreview.textContent = data.generated_sql;
      generatedSqlPreview.classList.remove('hidden');
    } catch (err) {
      alert('Generate failed: ' + err.message);
    } finally {
      hideLoading();
    }
  });

  // ---------- Scripts CRUD ----------
  async function loadScripts() {
    try {
      const res = await fetch(API_BASE + 'scripts.php?action=list');
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Failed to load scripts');
      scripts = data.scripts;
      renderTable();
      updateStatsCards();
    } catch (err) {
      console.error('loadScripts error:', err);
    }
  }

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
        row.className = 'hover:bg-gray-50 dark:hover:bg-gray-700';
        row.innerHTML = `
          <td class="px-4 py-3 text-sm font-medium text-gray-800 dark:text-gray-200">
            ${escapeHtml(script.name)}
            ${script.status === 'disabled' ? '<span class="ml-2 text-xs bg-gray-200 dark:bg-gray-600 text-gray-600 dark:text-gray-300 px-2 py-0.5 rounded-full">Disabled</span>' : ''}
          </td>
          <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">${escapeHtml(script.description || '')}</td>
          <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">${script.updated_at || script.created_at}</td>
          <td class="px-4 py-3">
            <span class="px-2 py-1 text-xs rounded-full ${script.status === 'disabled' ? 'bg-gray-100 dark:bg-gray-600 text-gray-600 dark:text-gray-300' : 'bg-green-100 text-green-800'}">
              ${script.status === 'disabled' ? 'Disabled' : 'Active'}
            </span>
          </td>
          <td class="px-4 py-3">
            <div class="flex items-center space-x-2">
              <button class="text-blue-600 hover:text-blue-800 edit-btn" data-id="${script.id}" title="Edit">
                <i data-lucide="pencil" class="w-4 h-4"></i>
              </button>
              <button class="${script.status === 'disabled' ? 'text-green-600 hover:text-green-800' : 'text-gray-500 hover:text-gray-700'} toggle-disable-btn" data-id="${script.id}" title="${script.status === 'disabled' ? 'Enable' : 'Disable'}">
                <i data-lucide="${script.status === 'disabled' ? 'check-circle' : 'ban'}" class="w-4 h-4"></i>
              </button>
              <button class="text-red-500 hover:text-red-700 delete-btn" data-id="${script.id}" title="Delete">
                <i data-lucide="trash-2" class="w-4 h-4"></i>
              </button>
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
    if (typeof lucide !== 'undefined') lucide.createIcons();
  }

  function updatePagination(totalPages) {
    pageInfo.textContent = `Showing ${scriptsTableBody.children.length} of ${scripts.length} scripts`;

    let html = '';
    html += `<button ${currentPage === 1 ? 'disabled' : ''} class="px-3 py-1 border rounded hover:bg-gray-100 dark:hover:bg-gray-700 dark:border-gray-600 disabled:opacity-50" id="prevPage"><i data-lucide="chevron-left" class="w-4 h-4"></i></button>`;
    for (let i = 1; i <= totalPages; i++) {
      html += `<button class="px-3 py-1 border rounded dark:border-gray-600 ${i === currentPage ? 'bg-blue-800 text-white' : 'hover:bg-gray-100 dark:hover:bg-gray-700'}" data-page="${i}">${i}</button>`;
    }
    html += `<button ${currentPage === totalPages ? 'disabled' : ''} class="px-3 py-1 border rounded hover:bg-gray-100 dark:hover:bg-gray-700 dark:border-gray-600 disabled:opacity-50" id="nextPage"><i data-lucide="chevron-right" class="w-4 h-4"></i></button>`;

    paginationBtns.innerHTML = html;
    if (typeof lucide !== 'undefined') lucide.createIcons();

    document.querySelectorAll('#paginationBtns button[data-page]').forEach(btn => {
      btn.addEventListener('click', (e) => {
        currentPage = parseInt(e.target.dataset.page || e.target.closest('button').dataset.page);
        renderTable();
      });
    });
    document.getElementById('prevPage')?.addEventListener('click', () => { if (currentPage > 1) { currentPage--; renderTable(); } });
    document.getElementById('nextPage')?.addEventListener('click', () => { if (currentPage < totalPages) { currentPage++; renderTable(); } });
  }

  function updateStatsCards() {
    const total = scripts.length;
    const activeCount = scripts.filter(s => s.status !== 'disabled').length;
    const disabledCount = scripts.filter(s => s.status === 'disabled').length;
    document.getElementById('statTotal').textContent = total;
    document.getElementById('statDisabled').textContent = disabledCount;
    document.getElementById('statActive').textContent = activeCount;
    document.getElementById('statSize').textContent = '0.00';
    document.getElementById('statRecent').textContent = '0';
  }

  function escapeHtml(text) {
    const map = {
      '&': '\u0026amp;',
      '<': '\u0026lt;',
      '>': '\u0026gt;',
      '"': '\u0026quot;',
      "'": '\u0026#039;'
    };
    return String(text).replace(/[&<>"']/g, m => map[m]);
  }

  // ---------- Modal functions ----------
  function openAddModal() {
    modalTitle.textContent = 'Add New Script';
    scriptId.value = '';
    scriptName.value = '';
    scriptDesc.value = '';
    scriptSql.value = '';
    scriptDetectedParams.classList.add('hidden');
    scriptParamsList.innerHTML = '';
    scriptModal.classList.remove('hidden');
  }

  async function openEditModal(id) {
    try {
      const res = await fetch(API_BASE + 'scripts.php?action=get&id=' + id);
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Failed to load script');
      const s = data.script;
      modalTitle.textContent = 'Edit Script';
      scriptId.value = s.id;
      scriptName.value = s.name;
      scriptDesc.value = s.description || '';
      scriptSql.value = s.sql_code;
      // Show detected params
      if (s.parameters && s.parameters.length > 0) {
        scriptParamsList.innerHTML = s.parameters.map(p =>
          `<span class="px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">${escapeHtml(p.name)} (${p.type})</span>`
        ).join('');
        scriptDetectedParams.classList.remove('hidden');
      } else {
        scriptDetectedParams.classList.add('hidden');
      }
      scriptModal.classList.remove('hidden');
    } catch (err) {
      alert('Failed to load script: ' + err.message);
    }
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

  // Detect params live as user types SQL
  scriptSql.addEventListener('input', () => {
    const sql = scriptSql.value;
    const detected = detectParams(sql);
    if (detected.length > 0) {
      scriptParamsList.innerHTML = detected.map(p =>
        `<span class="px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">${escapeHtml(p)}</span>`
      ).join('');
      scriptDetectedParams.classList.remove('hidden');
    } else {
      scriptDetectedParams.classList.add('hidden');
    }
  });

  function detectParams(sql) {
    const params = [];
    const patterns = [
      /:([a-zA-Z_][a-zA-Z0-9_]*)/g,
      /\{\{\s*([a-zA-Z_][a-zA-Z0-9_]*)\s*\}\}/g,
      /\[\s*([a-zA-Z_][a-zA-Z0-9_]*)\s*\]/g
    ];
    patterns.forEach(re => {
      let m;
      while ((m = re.exec(sql)) !== null) {
        if (!params.includes(m[1])) params.push(m[1]);
      }
    });
    return params;
  }

  // ---------- Save Script ----------
  saveScriptBtn.addEventListener('click', async () => {
    const name = scriptName.value.trim();
    const desc = scriptDesc.value.trim();
    const sql = scriptSql.value.trim();
    if (!name || !sql) {
      alert('Script name and SQL code are required.');
      return;
    }

    const id = scriptId.value;
    const action = id ? 'update' : 'create';
    const body = { name, description: desc, sql_code: sql };
    if (id) body.id = parseInt(id);

    showLoading(id ? 'Updating script...' : 'Creating script...');
    try {
      const res = await fetch(API_BASE + 'scripts.php?action=' + action, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body)
      });
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Save failed');
      alert(data.message);
      closeModal();
      loadScripts();
    } catch (err) {
      alert('Save failed: ' + err.message);
    } finally {
      hideLoading();
    }
  });

  cancelModalBtn.addEventListener('click', closeModal);
  scriptModal.addEventListener('click', (e) => {
    if (e.target === scriptModal) closeModal();
  });

  // ---------- Delete Script ----------
  confirmDeleteBtn.addEventListener('click', async () => {
    const id = parseInt(deleteScriptId.value);
    showLoading('Deleting script...');
    try {
      const res = await fetch(API_BASE + 'scripts.php?action=delete', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id })
      });
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Delete failed');
      alert(data.message);
      closeDeleteModal();
      loadScripts();
    } catch (err) {
      alert('Delete failed: ' + err.message);
    } finally {
      hideLoading();
    }
  });
  cancelDeleteBtn.addEventListener('click', closeDeleteModal);
  deleteModal.addEventListener('click', (e) => {
    if (e.target === deleteModal) closeDeleteModal();
  });

  // ---------- Table Actions ----------
  scriptsTableBody.addEventListener('click', async (e) => {
    const row = e.target.closest('tr');
    if (!row) return;

    const editBtn = e.target.closest('.edit-btn');
    if (editBtn) { openEditModal(editBtn.dataset.id); return; }

    const toggleDisableBtn = e.target.closest('.toggle-disable-btn');
    if (toggleDisableBtn) {
      const id = parseInt(toggleDisableBtn.dataset.id);
      try {
        const res = await fetch(API_BASE + 'scripts.php?action=toggle', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id })
        });
        const data = await res.json();
        if (!data.success) throw new Error(data.error || 'Toggle failed');
        loadScripts();
      } catch (err) {
        alert('Toggle failed: ' + err.message);
      }
      return;
    }

    const deleteBtn = e.target.closest('.delete-btn');
    if (deleteBtn) { openDeleteModal(deleteBtn.dataset.id); return; }

    const exportBtnEl = e.target.closest('.export-btn');
    if (exportBtnEl) {
      const id = exportBtnEl.dataset.id;
      try {
        const res = await fetch(API_BASE + 'scripts.php?action=get&id=' + id);
        const data = await res.json();
        if (!data.success) throw new Error(data.error || 'Export failed');
        const blob = new Blob([data.script.sql_code], { type: 'text/sql' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = data.script.name + '.sql';
        a.click();
        URL.revokeObjectURL(url);
      } catch (err) {
        alert('Export failed: ' + err.message);
      }
    }
  });

  addScriptBtn.addEventListener('click', openAddModal);

  // ---------- Init ----------
  loadScripts();
})();

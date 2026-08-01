// js/dynamic.js
// Logic for Data/dynamic.php - SQL Scripts Manager
(function() {
  'use strict';

  const API_BASE = '/PDAP-BI/API/';
  const PAGE_SIZE = 10;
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
  const parsedSqlPreview = document.getElementById('parsedSqlPreview');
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
  const configModal = document.getElementById('configModal');
  const filterRows = document.getElementById('filterRows');
  const liveSqlPreview = document.getElementById('liveSqlPreview');
  const previewError = document.getElementById('previewError');
  let detectedColumns = [];
  let previewTimer;
  const notify = (icon, title, text) => Swal.fire({ icon, title, text, confirmButtonColor: '#1e40af' });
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

      await notify('success', 'Upload complete', data.message);
    } catch (err) {
      notify('error', 'Upload failed', err.message);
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

      generatedSqlPreview.classList.add('hidden');

      // Display SQL preview
      parsedSqlPreview.textContent = data.file.content;
      parsedResult.classList.remove('hidden');
      detectedColumns = data.file.output_columns || [];
      renderDetectedColumns(detectedColumns);

      const originalName = (data.file.original_name || 'SQL script').replace(/\.sql$/i, '');
      const renamePrompt = await Swal.fire({ title: 'Name this script', input: 'text', inputLabel: 'Script name', inputValue: originalName, showCancelButton: false, inputValidator: value => value.trim() ? undefined : 'A script name is required.' });
      const renameRes = await fetch(API_BASE + 'scripts.php?action=rename', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: currentUploadedFileId, name: renamePrompt.value.trim() }) });
      const renameData = await renameRes.json();
      if (!renameData.success) throw new Error(renameData.error || 'The script could not be renamed.');
      uploadedFileName.textContent = renameData.name;
      loadScripts();

      openConfiguration();
      await notify('success', 'SQL read successfully', `Detected ${data.file.table_count || 0} table(s).`);
    } catch (err) {
      notify('error', 'Read failed', err.message);
    } finally {
      hideLoading();
    }
  });

  // ---------- Render SELECT Output Columns ----------
  function renderDetectedColumns(columns) {
    const container = document.getElementById('detectedTables');
    const badge = document.getElementById('tableCountBadge');
    if (!container) return;

    if (!columns || columns.length === 0) {
      container.innerHTML = '<p class="text-sm text-gray-500">No output columns were identified in this SQL file.</p>';
      if (badge) badge.textContent = '0';
      return;
    }

    if (badge) badge.textContent = columns.length;

    let html = '<div class="overflow-x-auto border rounded-lg"><table class="w-full text-left">';
    html += '<thead class="bg-gray-50 border-b"><tr>';
    html += '<th class="px-4 py-2 text-xs font-semibold text-gray-600">Output Column</th><th class="px-4 py-2 text-xs font-semibold text-gray-600">Source Column</th><th class="px-4 py-2 text-xs font-semibold text-gray-600">Expression</th><th class="px-4 py-2 text-xs font-semibold text-gray-600">Data Type</th>';
    html += '</tr></thead><tbody class="divide-y">';
    columns.forEach(column => {
      html += '<tr class="hover:bg-gray-50">';
      html += '<td class="px-4 py-2 text-sm font-medium text-gray-800">' + escapeHtml(column.name) + '</td><td class="px-4 py-2 text-sm text-gray-600">' + escapeHtml(column.source_column || '-') + '</td><td class="px-4 py-2 text-sm text-gray-600 font-mono">' + escapeHtml(column.expression) + '</td><td class="px-4 py-2 text-sm text-gray-600">' + escapeHtml(column.data_type) + '</td>';
      html += '</tr>';
    });
    html += '</tbody></table></div>';
    container.innerHTML = html;
    if (typeof lucide !== 'undefined') lucide.createIcons();
  }

  function fieldOptions() {
    return detectedColumns;
  }
  function addFilterRow() {
    const fields = fieldOptions();
    const row = document.createElement('div');
    row.className = 'filter-row grid grid-cols-1 md:grid-cols-5 gap-2 items-center';
    const control = 'border rounded p-2 bg-white text-gray-900';
    row.innerHTML = `<select class="field ${control}">${fields.map(f => `<option value="${escapeHtml(f.name)}">${escapeHtml(f.name)} (${escapeHtml(f.data_type)})</option>`).join('')}</select><select class="operator ${control}"></select><input class="value ${control}" placeholder="Value"><input class="end-value ${control} hidden" placeholder="End value"><button class="remove text-red-600">Remove</button>`;
    row.querySelector('.operator').addEventListener('change', e => { row.querySelector('.end-value').classList.toggle('hidden', e.target.value !== 'BETWEEN'); schedulePreview(); });
    const configureField = () => {
      const selected = fields.find(field => field.name === row.querySelector('.field').value);
      if (!selected) return;
      const type = selected.data_type === 'numeric' ? 'number' : (selected.data_type === 'date' ? 'date' : 'text');
      const range = type === 'date' || type === 'number';
      const operators = type === 'number' ? ['=','!=','>','>=','<','<=','BETWEEN'] : (type === 'date' ? ['BETWEEN','=','>','>=','<','<='] : (selected.data_type === 'boolean' || selected.data_type === 'enum' ? ['=','!='] : ['=','!=','CONTAINS','STARTS WITH','ENDS WITH','IN','NOT IN']));
      row.querySelector('.operator').innerHTML = operators.map(operator => `<option value="${operator}">${operator}</option>`).join('');
      if (selected.data_type === 'enum' && (selected.enum_values || []).length) {
        const input = row.querySelector('.value');
        const select = document.createElement('select');
        select.className = input.className;
        select.innerHTML = `<option value="">Select a value</option>${selected.enum_values.map(value => `<option value="${escapeHtml(value)}">${escapeHtml(value)}</option>`).join('')}`;
        input.replaceWith(select);
        select.classList.add('value');
        select.addEventListener('change', schedulePreview);
      }
      row.querySelector('.value').type = type;
      row.querySelector('.end-value').type = type;
      row.querySelector('.operator').value = range ? 'BETWEEN' : operators[0];
      row.querySelector('.end-value').classList.toggle('hidden', !range);
    };
    row.querySelector('.field').addEventListener('change', () => { configureField(); schedulePreview(); });
    configureField();
    row.querySelectorAll('input,select').forEach(el => el.addEventListener('input', schedulePreview));
    row.querySelector('.remove').addEventListener('click', () => { row.remove(); schedulePreview(); });
    filterRows.appendChild(row);
  }
  function collectFilters() { return [...filterRows.querySelectorAll('.filter-row')].map(row => ({ column: row.querySelector('.field').value, operator: row.querySelector('.operator').value, value: row.querySelector('.value').value, end_value: row.querySelector('.end-value').value })).filter(f => f.value !== ''); }
  function openConfiguration() { filterRows.innerHTML = ''; if (fieldOptions().length) addFilterRow(); liveSqlPreview.textContent = parsedSqlPreview.textContent; configModal.classList.remove('hidden'); schedulePreview(); }
  function closeConfiguration() { configModal.classList.add('hidden'); }
  function schedulePreview() { clearTimeout(previewTimer); previewTimer = setTimeout(() => generate(true), 250); }
  async function generate(preview = false) {
    if (!currentUploadedFileId) return;
    if (!preview) showLoading('Generating SQL...');
    try {
      const res = await fetch(API_BASE + 'generate_sql.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ script_id: currentUploadedFileId, filters: collectFilters(), preview })
      });
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'SQL generation failed');
      liveSqlPreview.textContent = data.generated_sql;
      previewError.classList.add('hidden');
      if (!preview) {
        generatedSqlPreview.textContent = data.generated_sql;
        generatedSqlPreview.classList.remove('hidden');
        closeConfiguration();
        await notify('success', 'SQL generated', data.message);
        window.location.href = '/PDAP-BI/Data/upload.php?script_id=' + encodeURIComponent(currentUploadedFileId);
      }
    } catch (err) {
      previewError.textContent = err.message; previewError.classList.remove('hidden');
      if (!preview) notify('error', 'Generation failed', err.message);
    } finally {
      if (!preview) hideLoading();
    }
  }
  generateSqlBtn.addEventListener('click', () => generate(false));
  document.getElementById('openConfigBtn').addEventListener('click', openConfiguration);
  document.getElementById('addFilterBtn').addEventListener('click', addFilterRow);
  document.getElementById('closeConfigBtn').addEventListener('click', closeConfiguration);
  document.getElementById('cancelConfigBtn').addEventListener('click', closeConfiguration);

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
        row.className = 'hover:bg-gray-50';
        row.innerHTML = `
          <td class="px-4 py-3 text-sm font-medium text-gray-800">
            ${escapeHtml(script.name)}
            ${script.status === 'disabled' ? '<span class="ml-2 text-xs bg-gray-200 text-gray-600 px-2 py-0.5 rounded-full">Disabled</span>' : ''}
          </td>
          <td class="px-4 py-3 text-sm text-gray-600">${escapeHtml(script.description || '')}</td>
          <td class="px-4 py-3 text-sm text-gray-500">${script.updated_at || script.created_at}</td>
          <td class="px-4 py-3">
            <span class="px-2 py-1 text-xs rounded-full ${script.status === 'disabled' ? 'bg-gray-100 text-gray-600' : 'bg-green-100 text-green-800'}">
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
    html += `<button ${currentPage === 1 ? 'disabled' : ''} class="px-3 py-1 border rounded hover:bg-gray-100 disabled:opacity-50" id="prevPage"><i data-lucide="chevron-left" class="w-4 h-4"></i></button>`;
    for (let i = 1; i <= totalPages; i++) {
      html += `<button class="px-3 py-1 border rounded ${i === currentPage ? 'bg-blue-800 text-white' : 'hover:bg-gray-100'}" data-page="${i}">${i}</button>`;
    }
    html += `<button ${currentPage === totalPages ? 'disabled' : ''} class="px-3 py-1 border rounded hover:bg-gray-100 disabled:opacity-50" id="nextPage"><i data-lucide="chevron-right" class="w-4 h-4"></i></button>`;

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
    const div = document.createElement('div');
    div.textContent = String(text);
    return div.innerHTML;
  }

  // ---------- Modal functions ----------
  function openAddModal() {
    modalTitle.textContent = 'Add New Script';
    scriptId.value = '';
    scriptName.value = '';
    scriptDesc.value = '';
    scriptSql.value = '';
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
      scriptModal.classList.remove('hidden');
    } catch (err) {
      notify('error', 'Unable to load script', err.message);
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


  // ---------- Save Script ----------
  saveScriptBtn.addEventListener('click', async () => {
    const name = scriptName.value.trim();
    const desc = scriptDesc.value.trim();
    const sql = scriptSql.value.trim();
    if (!name || !sql) {
      notify('warning', 'Required fields missing', 'Script name and SQL code are required.');
      return;
    }

    const id = scriptId.value;
    const action = id ? 'update' : 'create';
    const body = { name, description: desc, sql_code: sql };
    if (id) body.id = id;

    showLoading(id ? 'Updating script...' : 'Creating script...');
    try {
      const res = await fetch(API_BASE + 'scripts.php?action=' + action, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body)
      });
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Save failed');
      await notify('success', id ? 'Script updated' : 'Script created', data.message);
      closeModal();
      loadScripts();
    } catch (err) {
      notify('error', 'Save failed', err.message);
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
    const id = deleteScriptId.value;
    showLoading('Deleting script...');
    try {
      const res = await fetch(API_BASE + 'scripts.php?action=delete', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id })
      });
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Delete failed');
      await notify('success', 'Script deleted', data.message);
      closeDeleteModal();
      loadScripts();
    } catch (err) {
      notify('error', 'Delete failed', err.message);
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
      const id = toggleDisableBtn.dataset.id;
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
        notify('error', 'Status update failed', err.message);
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
        notify('error', 'Export failed', err.message);
      }
    }
  });

  addScriptBtn.addEventListener('click', openAddModal);

  // ---------- Init ----------
  loadScripts();
})();

// js/upload.js
// Logic for Data/upload.php - SQL Terminal
(function() {
  'use strict';

  const API_BASE = '../API/';
  const TXN_PAGE_SIZE = 10;
  let currentScriptId = null;
  let currentFileId = null;
  let detectedParams = [];
  let txnPage = 1;

  // DOM elements
  const scriptSelect = document.getElementById('scriptSelect');
  const sqlEditor = document.getElementById('sqlEditor');
  const generateBtn = document.getElementById('generateBtn');
  const testBtn = document.getElementById('testBtn');
  const clearBtn = document.getElementById('clearBtn');
  const importBtn = document.getElementById('importBtn');
  const exportBtn = document.getElementById('exportBtn');
  const importFileInput = document.getElementById('importFileInput');
  const statusMessage = document.getElementById('statusMessage');
  const resultsContainer = document.getElementById('resultsContainer');
  const resultsContent = document.getElementById('resultsContent');
  const paramsSection = document.getElementById('paramsSection');
  const paramsContainer = document.getElementById('paramsContainer');
  const loadingOverlay = document.getElementById('loadingOverlay');
  const loadingText = document.getElementById('loadingText');

  // Txn elements
  const txnBody = document.getElementById('txnBody');
  const noTxn = document.getElementById('noTxn');
  const txnPageInfo = document.getElementById('txnPageInfo');
  const txnPaginationBtns = document.getElementById('txnPaginationBtns');
  const txnSearch = document.getElementById('txnSearch');
  const txnActionFilter = document.getElementById('txnActionFilter');
  const txnStatusFilter = document.getElementById('txnStatusFilter');

  // ---------- Loading ----------
  function showLoading(text) {
    loadingText.textContent = text || 'Processing...';
    loadingOverlay.classList.add('active');
  }
  function hideLoading() {
    loadingOverlay.classList.remove('active');
  }

  // ---------- Load Scripts ----------
  async function loadScripts() {
    try {
      const res = await fetch(API_BASE + 'scripts.php?action=list');
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Failed to load scripts');
      scriptSelect.innerHTML = '<option value="">-- Select Script --</option>';
      data.scripts.forEach(s => {
        const opt = document.createElement('option');
        opt.value = s.id;
        opt.textContent = s.name + (s.status === 'disabled' ? ' (disabled)' : '');
        scriptSelect.appendChild(opt);
      });
    } catch (err) {
      console.error('loadScripts error:', err);
    }
  }

  // ---------- Script Selection ----------
  scriptSelect.addEventListener('change', async () => {
    const id = scriptSelect.value;
    if (!id) {
      sqlEditor.value = '';
      paramsSection.classList.add('hidden');
      currentScriptId = null;
      return;
    }
    currentScriptId = parseInt(id);
    currentFileId = null;
    try {
      const res = await fetch(API_BASE + 'scripts.php?action=get&id=' + id);
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Failed to load script');
      sqlEditor.value = data.script.sql_code;
      detectedParams = data.script.parameters || [];
      renderParams();
    } catch (err) {
      alert('Failed to load script: ' + err.message);
    }
  });

  // ---------- Parameter Detection & Rendering ----------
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

  function inferType(name) {
    const lower = name.toLowerCase();
    if (lower.includes('date')) return 'date';
    if (lower.includes('month')) return 'month';
    if (lower.includes('status')) return 'select';
    if (lower.includes('count') || lower.includes('num') || lower.includes('id')) return 'number';
    return 'text';
  }

  function renderParams() {
    paramsContainer.innerHTML = '';
    if (detectedParams.length === 0) {
      paramsSection.classList.add('hidden');
      return;
    }
    paramsSection.classList.remove('hidden');
    detectedParams.forEach(p => {
      const name = typeof p === 'string' ? p : p.name;
      const type = typeof p === 'string' ? inferType(p) : (p.type || inferType(p.name));
      const label = typeof p === 'string' ? name.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase()) : (p.label || p.name.replace(/_/g, ' '));

      const div = document.createElement('div');
      div.innerHTML = `
        <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">${label}</label>
        ${type === 'select'
          ? `<select data-param="${name}" class="param-input w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
               <option value="">-- Select --</option>
               <option value="on">on</option>
               <option value="off">off</option>
               <option value="hei">hei</option>
             </select>`
          : type === 'date'
          ? `<input type="date" data-param="${name}" class="param-input w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">`
          : type === 'month'
          ? `<input type="month" data-param="${name}" class="param-input w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">`
          : type === 'number'
          ? `<input type="number" data-param="${name}" class="param-input w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">`
          : `<input type="text" data-param="${name}" class="param-input w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" placeholder="Enter ${name}">`
        }
      `;
      paramsContainer.appendChild(div);
    });
  }

  // Re-detect params as user types SQL
  sqlEditor.addEventListener('input', () => {
    if (!currentScriptId) {
      const params = detectParams(sqlEditor.value);
      detectedParams = params;
      renderParams();
    }
  });

  // ---------- Generate SQL ----------
  generateBtn.addEventListener('click', async () => {
    const sql = sqlEditor.value.trim();
    if (!sql) {
      alert('Please enter SQL code first.');
      return;
    }

    // Collect parameter values
    const params = {};
    document.querySelectorAll('.param-input').forEach(input => {
      const name = input.dataset.param;
      params[name] = input.value;
    });

    showLoading('Generating SQL...');
    try {
      const res = await fetch(API_BASE + 'generate_sql.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          script_id: currentScriptId,
          file_id: currentFileId,
          sql_code: currentScriptId ? undefined : sql,
          parameters: params
        })
      });
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Generation failed');
      sqlEditor.value = data.generated_sql;
      // Clear params section after generation
      paramsSection.classList.add('hidden');
      alert('SQL generated successfully!');
    } catch (err) {
      alert('Generation failed: ' + err.message);
    } finally {
      hideLoading();
    }
  });

  // ---------- Test SQL ----------
  testBtn.addEventListener('click', async () => {
    const sql = sqlEditor.value.trim();
    if (!sql) {
      alert('Please enter SQL code first.');
      return;
    }

    statusMessage.classList.remove('hidden');
    testBtn.disabled = true;
    try {
      const res = await fetch(API_BASE + 'test_sql.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          sql_code: sql,
          script_id: currentScriptId,
          file_id: currentFileId
        })
      });
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Test failed');

      resultsContainer.classList.remove('hidden');
      if (data.result.type === 'select') {
        let html = `<div class="flex items-center space-x-2 text-green-700 dark:text-green-400 mb-2">
          <i data-lucide="check-circle" class="w-5 h-5"></i>
          <span class="font-medium">Query executed successfully. ${data.result.row_count} row(s) returned.</span>
        </div>`;
        if (data.result.columns.length > 0) {
          html += `<div class="overflow-x-auto border rounded-lg">
            <table class="w-full text-left text-xs">
              <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>${data.result.columns.map(c => `<th class="px-3 py-2 font-semibold text-gray-600 dark:text-gray-300">${c}</th>`).join('')}</tr>
              </thead>
              <tbody class="divide-y dark:divide-gray-700">
                ${data.result.rows.slice(0, 50).map(row => `<tr>${data.result.columns.map(c => `<td class="px-3 py-2 text-gray-700 dark:text-gray-300">${row[c] ?? ''}</td>`).join('')}</tr>`).join('')}
              </tbody>
            </table>
          </div>`;
          if (data.result.row_count > 50) {
            html += `<p class="text-xs text-gray-500 mt-2">Showing first 50 of ${data.result.row_count} rows.</p>`;
          }
        }
        resultsContent.innerHTML = html;
      } else {
        resultsContent.innerHTML = `<div class="flex items-center space-x-2 text-green-700 dark:text-green-400">
          <i data-lucide="check-circle" class="w-5 h-5"></i>
          <span class="font-medium">Query executed successfully. ${data.result.row_count} row(s) affected.</span>
        </div>`;
      }
      if (typeof lucide !== 'undefined') lucide.createIcons();
    } catch (err) {
      resultsContainer.classList.remove('hidden');
      resultsContent.innerHTML = `<div class="flex items-center space-x-2 text-red-600 dark:text-red-400">
        <i data-lucide="alert-circle" class="w-5 h-5"></i>
        <span class="font-medium">${err.message}</span>
      </div>`;
      if (typeof lucide !== 'undefined') lucide.createIcons();
    } finally {
      statusMessage.classList.add('hidden');
      testBtn.disabled = false;
      loadTransactions();
    }
  });

  // ---------- Clear ----------
  clearBtn.addEventListener('click', () => {
    sqlEditor.value = '';
    resultsContainer.classList.add('hidden');
    paramsSection.classList.add('hidden');
    detectedParams = [];
    currentScriptId = null;
    scriptSelect.value = '';
  });

  // ---------- Import ----------
  importBtn.addEventListener('click', () => importFileInput.click());
  importFileInput.addEventListener('change', (e) => {
    const file = e.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = (evt) => {
      sqlEditor.value = evt.target.result;
      // Detect params from imported SQL
      const params = detectParams(sqlEditor.value);
      detectedParams = params;
      renderParams();
      currentScriptId = null;
      alert('SQL imported successfully!');
    };
    reader.readAsText(file);
    importFileInput.value = '';
  });

  // ---------- Export ----------
  exportBtn.addEventListener('click', () => {
    const sql = sqlEditor.value.trim();
    if (!sql) {
      alert('No SQL to export.');
      return;
    }
    const blob = new Blob([sql], { type: 'text/sql' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'query.sql';
    a.click();
    URL.revokeObjectURL(url);
  });

  // ---------- Transaction History ----------
  async function loadTransactions() {
    const params = new URLSearchParams({
      action: 'list',
      page: txnPage,
      limit: TXN_PAGE_SIZE,
      search: txnSearch.value,
      action_type: txnActionFilter.value,
      status: txnStatusFilter.value
    });
    try {
      const res = await fetch(API_BASE + 'transactions.php?' + params.toString());
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Failed to load transactions');

      txnBody.innerHTML = '';
      if (data.transactions.length === 0) {
        noTxn.classList.remove('hidden');
      } else {
        noTxn.classList.add('hidden');
        data.transactions.forEach(t => {
          const row = document.createElement('tr');
          row.className = 'hover:bg-gray-50 dark:hover:bg-gray-700';
          row.innerHTML = `
            <td class="px-4 py-2 text-sm text-gray-600 dark:text-gray-300">${t.id}</td>
            <td class="px-4 py-2 text-sm text-gray-600 dark:text-gray-300">${t.username || 'System'}</td>
            <td class="px-4 py-2 text-sm text-gray-600 dark:text-gray-300">${t.action_type}</td>
            <td class="px-4 py-2 text-sm text-gray-600 dark:text-gray-300 max-w-xs truncate" title="${t.description || ''}">${t.description || ''}</td>
            <td class="px-4 py-2">
              <span class="px-2 py-1 rounded-full text-xs ${t.status === 'success' ? 'bg-green-100 text-green-800' : t.status === 'failed' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800'}">${t.status}</span>
            </td>
            <td class="px-4 py-2 text-sm text-gray-500 dark:text-gray-400">${t.created_at}</td>
          `;
          txnBody.appendChild(row);
        });
      }

      // Pagination
      txnPageInfo.textContent = `Page ${data.pagination.page} of ${data.pagination.total_pages} (${data.pagination.total} records)`;
      let html = '';
      html += `<button ${data.pagination.page === 1 ? 'disabled' : ''} class="px-3 py-1 border rounded hover:bg-gray-100 dark:hover:bg-gray-700 dark:border-gray-600 disabled:opacity-50" id="txnPrevPage"><i data-lucide="chevron-left" class="w-4 h-4"></i></button>`;
      for (let i = 1; i <= data.pagination.total_pages; i++) {
        html += `<button class="px-3 py-1 border rounded dark:border-gray-600 ${i === data.pagination.page ? 'bg-blue-800 text-white' : 'hover:bg-gray-100 dark:hover:bg-gray-700'}" data-txn-page="${i}">${i}</button>`;
      }
      html += `<button ${data.pagination.page === data.pagination.total_pages ? 'disabled' : ''} class="px-3 py-1 border rounded hover:bg-gray-100 dark:hover:bg-gray-700 dark:border-gray-600 disabled:opacity-50" id="txnNextPage"><i data-lucide="chevron-right" class="w-4 h-4"></i></button>`;
      txnPaginationBtns.innerHTML = html;
      if (typeof lucide !== 'undefined') lucide.createIcons();

      document.querySelectorAll('[data-txn-page]').forEach(btn => {
        btn.addEventListener('click', () => {
          txnPage = parseInt(btn.dataset.txnPage);
          loadTransactions();
        });
      });
      document.getElementById('txnPrevPage')?.addEventListener('click', () => { if (txnPage > 1) { txnPage--; loadTransactions(); } });
      document.getElementById('txnNextPage')?.addEventListener('click', () => { if (txnPage < data.pagination.total_pages) { txnPage++; loadTransactions(); } });
    } catch (err) {
      console.error('loadTransactions error:', err);
    }
  }

  // Txn filters
  txnSearch.addEventListener('input', debounce(() => { txnPage = 1; loadTransactions(); }, 400));
  txnActionFilter.addEventListener('change', () => { txnPage = 1; loadTransactions(); });
  txnStatusFilter.addEventListener('change', () => { txnPage = 1; loadTransactions(); });

  function debounce(fn, ms) {
    let t;
    return function() { clearTimeout(t); t = setTimeout(fn, ms); };
  }

  // ---------- Init ----------
  loadScripts();
  loadTransactions();
})();
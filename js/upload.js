// js/upload.js
// Logic for Data/upload.php - SQL Terminal
(function() {
  'use strict';

  const API_BASE = '/PDAP-BI/API/';
  const TXN_PAGE_SIZE = 10;
  let currentScriptId = null;
  let txnPage = 1;
  const notify = (icon, title, text) => window.Swal
    ? Swal.fire({ icon, title, text, confirmButtonColor: '#1e40af' })
    : console[icon === 'error' ? 'error' : 'log'](`${title}: ${text}`);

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
      const requestedId = new URLSearchParams(window.location.search).get('script_id');
      if (requestedId && [...scriptSelect.options].some(option => option.value === requestedId)) {
        scriptSelect.value = requestedId;
        scriptSelect.dispatchEvent(new Event('change'));
      }
    } catch (err) {
      console.error('loadScripts error:', err);
    }
  }

  // ---------- Script Selection ----------
  scriptSelect.addEventListener('change', async () => {
    const id = scriptSelect.value;
    if (!id) {
      sqlEditor.value = '';
      currentScriptId = null;
      return;
    }
    currentScriptId = id;
    try {
      const res = await fetch(API_BASE + 'scripts.php?action=get&id=' + id);
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Failed to load script');
      sqlEditor.value = data.script.generated_sql || data.script.sql_code;
    } catch (err) {
      notify('error', 'Failed to load script', err.message);
    }
  });

  // ---------- Generate SQL ----------
  generateBtn.addEventListener('click', async () => {
    const sql = sqlEditor.value.trim();
    if (!sql) {
      notify('warning', 'SQL required', 'Please enter SQL code first.');
      return;
    }

    showLoading('Generating SQL...');
    try {
      const res = await fetch(API_BASE + 'generate_sql.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          script_id: currentScriptId || undefined,
          sql_code: currentScriptId ? undefined : sql
        })
      });
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Generation failed');
      sqlEditor.value = data.generated_sql;
      notify('success', 'SQL generated', data.message || 'SQL generated successfully.');
    } catch (err) {
      notify('error', 'Generation failed', err.message);
    } finally {
      hideLoading();
    }
  });

  // ---------- Test SQL ----------
  testBtn.addEventListener('click', async () => {
    const sql = sqlEditor.value.trim();
    if (!sql) {
      notify('warning', 'SQL required', 'Please enter SQL code first.');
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
          script_id: currentScriptId || undefined
        })
      });
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Test failed');

      resultsContainer.classList.remove('hidden');
      if (data.result.type === 'select') {
        let html = `<div class="flex items-center space-x-2 text-green-700 mb-2">
          <i data-lucide="check-circle" class="w-5 h-5"></i>
          <span class="font-medium">Query executed successfully. ${data.result.row_count} row(s) returned.</span>
        </div>`;
        if (data.result.columns.length > 0) {
          html += `<div class="overflow-x-auto border rounded-lg">
            <table class="w-full text-left text-xs">
              <thead class="bg-gray-50">
                <tr>${data.result.columns.map(c => `<th class="px-3 py-2 font-semibold text-gray-600">${c}</th>`).join('')}</tr>
              </thead>
              <tbody class="divide-y">
                ${data.result.rows.slice(0, 50).map(row => `<tr>${data.result.columns.map(c => `<td class="px-3 py-2 text-gray-700">${row[c] ?? ''}</td>`).join('')}</tr>`).join('')}
              </tbody>
            </table>
          </div>`;
          if (data.result.row_count > 50) {
            html += `<p class="text-xs text-gray-500 mt-2">Showing first 50 of ${data.result.row_count} rows.</p>`;
          }
        }
        resultsContent.innerHTML = html;
      } else {
        resultsContent.innerHTML = `<div class="flex items-center space-x-2 text-green-700">
          <i data-lucide="check-circle" class="w-5 h-5"></i>
          <span class="font-medium">Query executed successfully. ${data.result.row_count} row(s) affected.</span>
        </div>`;
      }
      if (typeof lucide !== 'undefined') lucide.createIcons();
    } catch (err) {
      resultsContainer.classList.remove('hidden');
      resultsContent.innerHTML = `<div class="flex items-center space-x-2 text-red-600">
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
      currentScriptId = null;
      notify('success', 'SQL imported', 'SQL imported successfully.');
    };
    reader.readAsText(file);
    importFileInput.value = '';
  });

  // ---------- Export ----------
  exportBtn.addEventListener('click', () => {
    const sql = sqlEditor.value.trim();
    if (!sql) {
      notify('warning', 'Nothing to export', 'No SQL is available to export.');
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
          row.className = 'hover:bg-gray-50';
          row.innerHTML = `
            <td class="px-4 py-2 text-sm text-gray-600">${t.id}</td>
            <td class="px-4 py-2 text-sm text-gray-600">${t.username || 'System'}</td>
            <td class="px-4 py-2 text-sm text-gray-600">${t.action_type}</td>
            <td class="px-4 py-2 text-sm text-gray-600 max-w-xs truncate" title="${t.description || ''}">${t.description || ''}</td>
            <td class="px-4 py-2">
              <span class="px-2 py-1 rounded-full text-xs ${t.status === 'success' ? 'bg-green-100 text-green-800' : t.status === 'failed' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800'}">${t.status}</span>
            </td>
            <td class="px-4 py-2 text-sm text-gray-500">${t.created_at}</td>
          `;
          txnBody.appendChild(row);
        });
      }

      // Pagination
      txnPageInfo.textContent = `Page ${data.pagination.page} of ${data.pagination.total_pages} (${data.pagination.total} records)`;
      let html = '';
      html += `<button ${data.pagination.page === 1 ? 'disabled' : ''} class="px-3 py-1 border rounded hover:bg-gray-100 disabled:opacity-50" id="txnPrevPage"><i data-lucide="chevron-left" class="w-4 h-4"></i></button>`;
      for (let i = 1; i <= data.pagination.total_pages; i++) {
        html += `<button class="px-3 py-1 border rounded ${i === data.pagination.page ? 'bg-blue-800 text-white' : 'hover:bg-gray-100'}" data-txn-page="${i}">${i}</button>`;
      }
      html += `<button ${data.pagination.page === data.pagination.total_pages ? 'disabled' : ''} class="px-3 py-1 border rounded hover:bg-gray-100 disabled:opacity-50" id="txnNextPage"><i data-lucide="chevron-right" class="w-4 h-4"></i></button>`;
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

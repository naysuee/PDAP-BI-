// js/audit.js
// Audit logs - Login/Logout history and Transaction history with filters
(function() {
  'use strict';

  const API_BASE = '/PDAP-BI/API/';
  let loginPage = 1;
  let txnPage = 1;
  const PAGE_SIZE = 10;

  // DOM elements
  const loginHistoryBody = document.getElementById('loginHistoryBody');
  const transactionHistoryBody = document.getElementById('transactionHistoryBody');
  const noLoginHistory = document.getElementById('noLoginHistory');
  const noTransactions = document.getElementById('noTransactions');
  const loginPageInfo = document.getElementById('loginPageInfo');
  const txnPageInfo = document.getElementById('txnPageInfo');
  const loginPaginationBtns = document.getElementById('loginPaginationBtns');
  const txnPaginationBtns = document.getElementById('txnPaginationBtns');

  // ---------- Tab Switching ----------
  window.switchTab = function(tab) {
    const loginSection = document.getElementById('loginHistorySection');
    const txnSection = document.getElementById('transactionHistorySection');
    const loginTab = document.getElementById('loginTab');
    const txnTab = document.getElementById('transactionTab');

    if (tab === 'login') {
      loginSection.classList.remove('hidden');
      txnSection.classList.add('hidden');
      loginTab.classList.add('border-blue-800', 'text-blue-800');
      loginTab.classList.remove('border-transparent', 'text-gray-600');
      txnTab.classList.remove('border-blue-800', 'text-blue-800');
      txnTab.classList.add('border-transparent', 'text-gray-600');
      loadLoginHistory();
    } else {
      loginSection.classList.add('hidden');
      txnSection.classList.remove('hidden');
      txnTab.classList.add('border-blue-800', 'text-blue-800');
      txnTab.classList.remove('border-transparent', 'text-gray-600');
      loginTab.classList.remove('border-blue-800', 'text-blue-800');
      loginTab.classList.add('border-transparent', 'text-gray-600');
      loadTransactionHistory();
    }
  };

  // ---------- Login History ----------
  async function loadLoginHistory() {
    const params = new URLSearchParams({
      action: 'login_history',
      page: loginPage,
      limit: PAGE_SIZE,
      search: document.getElementById('loginSearch').value,
      action_type: document.getElementById('loginActionFilter').value,
      status: document.getElementById('loginStatusFilter').value,
      date_from: document.getElementById('loginDateFrom').value,
      date_to: document.getElementById('loginDateTo').value
    });

    try {
      const res = await fetch(API_BASE + 'users.php?' + params.toString());
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Failed to load');

      loginHistoryBody.innerHTML = '';
      if (data.history.length === 0) {
        noLoginHistory.classList.remove('hidden');
        loginPageInfo.textContent = '';
      } else {
        noLoginHistory.classList.add('hidden');
        data.history.forEach(h => {
          const row = document.createElement('tr');
          row.className = 'hover:bg-gray-50';
          const statusColor = h.status === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800';
          row.innerHTML = `
            <td class="px-4 py-3 text-sm text-gray-600">${escapeHtml(h.username || 'Unknown')}</td>
            <td class="px-4 py-3 text-sm text-gray-600">${escapeHtml(h.action || '')}</td>
            <td class="px-4 py-3">
              <span class="px-2 py-1 text-xs rounded-full ${statusColor}">${escapeHtml(h.status || '')}</span>
            </td>
            <td class="px-4 py-3 text-sm text-gray-500">${escapeHtml(h.ip_address || 'N/A')}</td>
            <td class="px-4 py-3 text-sm text-gray-500">${escapeHtml(h.created_at || '')}</td>
          `;
          loginHistoryBody.appendChild(row);
        });
      }

      updatePagination(data.pagination, loginPaginationBtns, loginPageInfo, (page) => {
        loginPage = page;
        loadLoginHistory();
      });
    } catch (err) {
      console.error('loadLoginHistory error:', err);
      noLoginHistory.classList.remove('hidden');
      noLoginHistory.textContent = 'No data available';
    }
  }

  // ---------- Transaction History ----------
  async function loadTransactionHistory() {
    const params = new URLSearchParams({
      action: 'list',
      page: txnPage,
      limit: PAGE_SIZE,
      search: document.getElementById('txnSearch').value,
      action_type: document.getElementById('txnActionFilter').value,
      module: document.getElementById('txnModuleFilter').value,
      status: document.getElementById('txnStatusFilter').value,
      date_from: document.getElementById('txnDateFrom').value,
      date_to: document.getElementById('txnDateTo').value
    });

    try {
      const res = await fetch(API_BASE + 'transactions.php?' + params.toString());
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Failed to load');

      // Populate filter dropdowns from API
      if (data.filters) {
        populateFilterDropdown('txnActionFilter', data.filters.action_types || []);
        populateFilterDropdown('txnModuleFilter', data.filters.modules || []);
      }

      transactionHistoryBody.innerHTML = '';
      if (data.transactions.length === 0) {
        noTransactions.classList.remove('hidden');
        txnPageInfo.textContent = '';
      } else {
        noTransactions.classList.add('hidden');
        data.transactions.forEach(t => {
          const row = document.createElement('tr');
          row.className = 'hover:bg-gray-50';
          const statusColor = t.status === 'success' ? 'bg-green-100 text-green-800' : t.status === 'failed' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800';
          row.innerHTML = `
            <td class="px-4 py-3 text-sm text-gray-600">${escapeHtml(t.username || 'System')}</td>
            <td class="px-4 py-3 text-sm text-gray-600">${escapeHtml(t.action_type || '')}</td>
            <td class="px-4 py-3 text-sm text-gray-600">${escapeHtml(t.module || '')}</td>
            <td class="px-4 py-3 text-sm text-gray-500 max-w-xs truncate" title="${escapeHtml(t.description || '')}">${escapeHtml(t.description || '')}</td>
            <td class="px-4 py-3">
              <span class="px-2 py-1 text-xs rounded-full ${statusColor}">${escapeHtml(t.status || '')}</span>
            </td>
            <td class="px-4 py-3 text-sm text-gray-500">${escapeHtml(t.created_at || '')}</td>
          `;
          transactionHistoryBody.appendChild(row);
        });
      }

      updatePagination(data.pagination, txnPaginationBtns, txnPageInfo, (page) => {
        txnPage = page;
        loadTransactionHistory();
      });
    } catch (err) {
      console.error('loadTransactionHistory error:', err);
      noTransactions.classList.remove('hidden');
      noTransactions.textContent = 'No data available';
    }
  }

  // Populate filter dropdown preserving current selection
  function populateFilterDropdown(id, options) {
    const select = document.getElementById(id);
    if (!select) return;
    const current = select.value;
    // Only rebuild if empty (first load)
    if (select.options.length <= 1) {
      options.forEach(opt => {
        const o = document.createElement('option');
        o.value = opt;
        o.textContent = opt;
        select.appendChild(o);
      });
      select.value = current;
    }
  }

  // ---------- Pagination Helper ----------
  function updatePagination(pagination, container, infoEl, callback) {
    if (!pagination || pagination.total === 0) {
      infoEl.textContent = '';
      container.innerHTML = '';
      return;
    }
    infoEl.textContent = `Page ${pagination.page} of ${pagination.total_pages} (${pagination.total} records)`;
    let html = '';
    html += `<button ${pagination.page === 1 ? 'disabled' : ''} class="px-3 py-1 border rounded hover:bg-gray-100 disabled:opacity-50" id="prevPage"><i data-lucide="chevron-left" class="w-4 h-4"></i></button>`;
    for (let i = 1; i <= pagination.total_pages; i++) {
      html += `<button class="px-3 py-1 border rounded ${i === pagination.page ? 'bg-blue-800 text-white' : 'hover:bg-gray-100'}" data-page="${i}">${i}</button>`;
    }
    html += `<button ${pagination.page === pagination.total_pages ? 'disabled' : ''} class="px-3 py-1 border rounded hover:bg-gray-100 disabled:opacity-50" id="nextPage"><i data-lucide="chevron-right" class="w-4 h-4"></i></button>`;
    container.innerHTML = html;
    if (typeof lucide !== 'undefined') lucide.createIcons();

    container.querySelectorAll('button[data-page]').forEach(btn => {
      btn.addEventListener('click', () => callback(parseInt(btn.dataset.page)));
    });
    document.getElementById('prevPage')?.addEventListener('click', () => { if (pagination.page > 1) callback(pagination.page - 1); });
    document.getElementById('nextPage')?.addEventListener('click', () => { if (pagination.page < pagination.total_pages) callback(pagination.page + 1); });
  }

  // ---------- Export Functions ----------
  window.exportLoginHistory = function() {
    window.open(API_BASE + 'export_pdf.php?type=login_history', '_blank');
  };

  window.exportTransactionHistory = function() {
    window.open(API_BASE + 'export_pdf.php?type=transaction_history', '_blank');
  };

  // ---------- Helpers ----------
  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = String(text);
    return div.innerHTML;
  }

  function debounce(fn, ms) {
    let t;
    return function() { clearTimeout(t); t = setTimeout(fn, ms); };
  }

  // ---------- Event Listeners ----------
  document.getElementById('loginSearch')?.addEventListener('input', debounce(() => { loginPage = 1; loadLoginHistory(); }, 400));
  document.getElementById('loginActionFilter')?.addEventListener('change', () => { loginPage = 1; loadLoginHistory(); });
  document.getElementById('loginStatusFilter')?.addEventListener('change', () => { loginPage = 1; loadLoginHistory(); });
  document.getElementById('loginDateFrom')?.addEventListener('change', () => { loginPage = 1; loadLoginHistory(); });
  document.getElementById('loginDateTo')?.addEventListener('change', () => { loginPage = 1; loadLoginHistory(); });
  document.getElementById('txnSearch')?.addEventListener('input', debounce(() => { txnPage = 1; loadTransactionHistory(); }, 400));
  document.getElementById('txnActionFilter')?.addEventListener('change', () => { txnPage = 1; loadTransactionHistory(); });
  document.getElementById('txnModuleFilter')?.addEventListener('change', () => { txnPage = 1; loadTransactionHistory(); });
  document.getElementById('txnStatusFilter')?.addEventListener('change', () => { txnPage = 1; loadTransactionHistory(); });
  document.getElementById('txnDateFrom')?.addEventListener('change', () => { txnPage = 1; loadTransactionHistory(); });
  document.getElementById('txnDateTo')?.addEventListener('change', () => { txnPage = 1; loadTransactionHistory(); });

  // ---------- Init ----------
  loadLoginHistory();
})();
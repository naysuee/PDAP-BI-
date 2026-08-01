// js/users.js
// User Management logic
(function() {
  'use strict';

  const API_BASE = '/PDAP-BI/API/';
  let currentPage = 1;
  let users = [];
  let allRoles = [];
  let allPermissions = [];

  const notify = (icon, title, text) => Swal.fire({ icon, title, text, confirmButtonColor: '#1e40af' });

  // DOM elements
  const searchInput = document.getElementById('searchInput');
  const statusFilter = document.getElementById('statusFilter');
  const usersTableBody = document.getElementById('usersTableBody');
  const noUsers = document.getElementById('noUsers');
  const pageInfo = document.getElementById('pageInfo');
  const paginationBtns = document.getElementById('paginationBtns');
  const statTotal = document.getElementById('statTotal');
  const statActive = document.getElementById('statActive');
  const statInactive = document.getElementById('statInactive');
  const statAdmins = document.getElementById('statAdmins');

  // Modal elements
  const userModal = document.getElementById('userModal');
  const userModalTitle = document.getElementById('userModalTitle');
  const userId = document.getElementById('userId');
  const username = document.getElementById('username');
  const email = document.getElementById('email');
  const firstName = document.getElementById('firstName');
  const lastName = document.getElementById('lastName');
  const password = document.getElementById('password');
  const roles = document.getElementById('roles');
  const status = document.getElementById('status');

  const permissionsModal = document.getElementById('permissionsModal');
  const permUserId = document.getElementById('permUserId');
  const permissionsList = document.getElementById('permissionsList');

  // ---------- Load Users ----------
  async function loadUsers() {
    const params = new URLSearchParams({
      action: 'list',
      page: currentPage,
      limit: 10,
      search: searchInput.value,
      status: statusFilter.value
    });

    try {
      const res = await fetch(API_BASE + 'users.php?' + params.toString());
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Failed to load users');
      users = data.users;
      renderTable();
      updateStats(data.summary || {});
      updatePagination(data.pagination);
    } catch (err) {
      console.error('loadUsers error:', err);
    }
  }

  // ---------- Render Table ----------
  function renderTable() {
    usersTableBody.innerHTML = '';
    if (users.length === 0) {
      noUsers.classList.remove('hidden');
    } else {
      noUsers.classList.add('hidden');
      users.forEach(u => {
        const row = document.createElement('tr');
        row.className = 'hover:bg-gray-50';
        const fullName = [u.first_name, u.last_name].filter(Boolean).join(' ') || u.username;
        const roleNames = (u.roles || []).map(rid => {
          const r = allRoles.find(x => x.id == rid);
          return r ? r.name : '';
        }).filter(Boolean).join(', ') || 'No roles';
        
        row.innerHTML = `
          <td class="px-4 py-3">
            <div class="flex items-center space-x-2">
              <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center">
                <i data-lucide="user" class="w-4 h-4 text-blue-800"></i>
              </div>
              <div>
                <div class="font-medium text-gray-800">${escapeHtml(fullName)}</div>
                <div class="text-xs text-gray-500">${escapeHtml(u.email)}</div>
              </div>
            </div>
          </td>
          <td class="px-4 py-3 text-sm text-gray-600">${escapeHtml(roleNames)}</td>
          <td class="px-4 py-3">
            <span class="px-2 py-1 text-xs rounded-full ${u.status === 'active' ? 'bg-green-100 text-green-800' : u.status === 'inactive' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800'}">
              ${u.status}
            </span>
          </td>
          <td class="px-4 py-3 text-sm text-gray-500">${u.last_login || 'Never'}</td>
          <td class="px-4 py-3">
            <div class="flex items-center space-x-2">
              <button onclick="editUser(${u.id})" class="text-blue-600 hover:text-blue-800" title="Edit">
                <i data-lucide="pencil" class="w-4 h-4"></i>
              </button>
              <button onclick="toggleUserStatus(${u.id})" class="text-yellow-600 hover:text-yellow-800" title="Toggle Status">
                <i data-lucide="power" class="w-4 h-4"></i>
              </button>
              <button onclick="openPermissionsModal(${u.id})" class="text-green-600 hover:text-green-800" title="Permissions">
                <i data-lucide="shield" class="w-4 h-4"></i>
              </button>
              <button onclick="deleteUser(${u.id})" class="text-red-600 hover:text-red-800" title="Delete">
                <i data-lucide="trash-2" class="w-4 h-4"></i>
              </button>
            </div>
          </td>
        `;
        usersTableBody.appendChild(row);
      });
    }
    if (typeof lucide !== 'undefined') lucide.createIcons();
  }

  // ---------- Update Stats ----------
  function updateStats(summary) {
    statTotal.textContent = summary.total_users ?? users.length;
    statActive.textContent = summary.active_users ?? users.filter(u => u.status === 'active').length;
    statInactive.textContent = summary.inactive_users ?? users.filter(u => u.status === 'inactive').length;
    statAdmins.textContent = users.filter(u => (u.roles || []).some(rid => {
      const r = allRoles.find(x => x.id == rid);
      return r && (r.name === 'admin' || r.name === 'super_admin');
    })).length;
  }

  // ---------- Pagination ----------
  function updatePagination(pagination) {
    pageInfo.textContent = `Page ${pagination.page} of ${pagination.total_pages} (${pagination.total} users)`;
    let html = '';
    html += `<button ${pagination.page === 1 ? 'disabled' : ''} class="px-3 py-1 border rounded hover:bg-gray-100 disabled:opacity-50" id="prevPage"><i data-lucide="chevron-left" class="w-4 h-4"></i></button>`;
    for (let i = 1; i <= pagination.total_pages; i++) {
      html += `<button class="px-3 py-1 border rounded ${i === pagination.page ? 'bg-blue-800 text-white' : 'hover:bg-gray-100'}" data-page="${i}">${i}</button>`;
    }
    html += `<button ${pagination.page === pagination.total_pages ? 'disabled' : ''} class="px-3 py-1 border rounded hover:bg-gray-100 disabled:opacity-50" id="nextPage"><i data-lucide="chevron-right" class="w-4 h-4"></i></button>`;
    paginationBtns.innerHTML = html;
    if (typeof lucide !== 'undefined') lucide.createIcons();

    document.querySelectorAll('#paginationBtns button[data-page]').forEach(btn => {
      btn.addEventListener('click', () => {
        currentPage = parseInt(btn.dataset.page);
        loadUsers();
      });
    });
    document.getElementById('prevPage')?.addEventListener('click', () => { if (currentPage > 1) { currentPage--; loadUsers(); } });
    document.getElementById('nextPage')?.addEventListener('click', () => { if (currentPage < pagination.total_pages) { currentPage++; loadUsers(); } });
  }

  // ---------- Load Roles ----------
  async function loadRoles() {
    try {
      const res = await fetch(API_BASE + 'users.php?action=roles');
      const data = await res.json();
      if (!data.success) throw new Error('Failed to load roles');
      allRoles = data.roles;
      roles.innerHTML = allRoles.map(r => `<option value="${r.id}">${escapeHtml(r.name)}</option>`).join('');
    } catch (err) {
      console.error('loadRoles error:', err);
    }
  }

  // ---------- User Modal ----------
  window.openUserModal = function() {
    userModalTitle.textContent = 'Add User';
    userId.value = '';
    username.value = '';
    email.value = '';
    firstName.value = '';
    lastName.value = '';
    password.value = '';
    status.value = 'active';
    Array.from(roles.options).forEach(o => o.selected = false);
    const employee = allRoles.find(r => r.name === 'employee');
    if (employee) Array.from(roles.options).forEach(o => { o.selected = Number(o.value) === Number(employee.id); });
    password.required = true;
    userModal.classList.remove('hidden');
  };

  window.editUser = async function(id) {
    try {
      const res = await fetch(API_BASE + 'users.php?action=get&id=' + id);
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Failed to load user');
      const u = data.user;
      userModalTitle.textContent = 'Edit User';
      userId.value = u.id;
      username.value = u.username;
      email.value = u.email;
      firstName.value = u.first_name || '';
      lastName.value = u.last_name || '';
      password.value = '';
      status.value = u.status;
      Array.from(roles.options).forEach(o => o.selected = (u.roles || []).includes(parseInt(o.value)));
      password.required = false;
      userModal.classList.remove('hidden');
    } catch (err) {
      notify('error', 'Unable to load user', err.message);
    }
  };

  window.closeUserModal = function() {
    userModal.classList.add('hidden');
  };

  window.saveUser = async function() {
    const id = userId.value;
    const selectedRoles = Array.from(roles.selectedOptions).map(o => parseInt(o.value));
    const data = {
      username: username.value.trim(),
      email: email.value.trim(),
      first_name: firstName.value.trim(),
      last_name: lastName.value.trim(),
      status: status.value,
      password: password.value,
      roles: selectedRoles
    };

    if (!data.first_name || !data.last_name || !data.username || !data.email || selectedRoles.length === 0) {
      notify('warning', 'Required fields missing', 'First name, last name, username, email, and a role are required.');
      return;
    }

    if (!id && !data.password) {
      notify('warning', 'Password required', 'Enter a password for the new user.');
      return;
    }

    const action = id ? 'update' : 'create';
    if (id) data.id = parseInt(id);

    try {
      const res = await fetch(API_BASE + 'users.php?action=' + action, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
      });
      const result = await res.json();
      if (!result.success) throw new Error(result.error || 'Save failed');
      await notify('success', id ? 'User updated' : 'User created', result.message);
      closeUserModal();
      loadUsers();
    } catch (err) {
      notify('error', 'Save failed', err.message);
    }
  };

  window.deleteUser = async function(id) {
    const confirmation = await Swal.fire({ icon: 'warning', title: 'Delete user?', text: 'This action cannot be undone.', showCancelButton: true, confirmButtonText: 'Delete', confirmButtonColor: '#dc2626' });
    if (!confirmation.isConfirmed) return;
    try {
      const res = await fetch(API_BASE + 'users.php?action=delete', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id })
      });
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Delete failed');
      await notify('success', 'User deleted', data.message);
      loadUsers();
    } catch (err) {
      notify('error', 'Delete failed', err.message);
    }
  };

  window.toggleUserStatus = async function(id) {
    try {
      const res = await fetch(API_BASE + 'users.php?action=toggle_status', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id })
      });
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Toggle failed');
      await notify('success', 'Status updated', data.message);
      loadUsers();
    } catch (err) {
      notify('error', 'Status update failed', err.message);
    }
  };

  // ---------- Permissions Modal ----------
  window.openPermissionsModal = async function(id) {
    permUserId.value = id;
    permissionsModal.classList.remove('hidden');
    await loadPermissionsList(id);
  };

  window.closePermissionsModal = function() {
    permissionsModal.classList.add('hidden');
  };

  async function loadPermissionsList(userId) {
    try {
      const [userRes, permsRes] = await Promise.all([
        fetch(API_BASE + 'users.php?action=get&id=' + userId),
        fetch(API_BASE + 'users.php?action=permissions')
      ]);
      const userData = await userRes.json();
      const permsData = await permsRes.json();
      if (!userData.success || !permsData.success) throw new Error('Failed to load permissions');

      const userPerms = userData.user.permissions || [];
      permissionsList.innerHTML = permsData.permissions.map(p => {
        const checked = userPerms.includes(p.name) ? 'checked' : '';
        return `
          <label class="flex items-center space-x-2 p-2 hover:bg-gray-50 rounded">
            <input type="checkbox" value="${p.id}" ${checked} class="perm-checkbox">
            <div>
              <div class="text-sm font-medium text-gray-700">${escapeHtml(p.name)}</div>
              <div class="text-xs text-gray-500">${escapeHtml(p.module)}</div>
            </div>
          </label>
        `;
      }).join('');
    } catch (err) {
      notify('error', 'Unable to load permissions', err.message);
    }
  }

  window.savePermissions = async function() {
    const userId = parseInt(permUserId.value);
    const checked = document.querySelectorAll('.perm-checkbox:checked');
    const permissions = Array.from(checked).map(cb => parseInt(cb.value));

    try {
      const res = await fetch(API_BASE + 'users.php?action=set_permissions', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ user_id: userId, permissions })
      });
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Save failed');
      await notify('success', 'Permissions updated', data.message);
      closePermissionsModal();
    } catch (err) {
      notify('error', 'Save failed', err.message);
    }
  };

  // ---------- Helpers ----------
  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = String(text);
    return div.innerHTML;
  }

  // ---------- Event Listeners ----------
  searchInput.addEventListener('input', debounce(() => { currentPage = 1; loadUsers(); }, 400));
  statusFilter.addEventListener('change', () => { currentPage = 1; loadUsers(); });

  function debounce(fn, ms) {
    let t;
    return function() { clearTimeout(t); t = setTimeout(fn, ms); };
  }

  userModal.addEventListener('click', (e) => {
    if (e.target === userModal) closeUserModal();
  });
  permissionsModal.addEventListener('click', (e) => {
    if (e.target === permissionsModal) closePermissionsModal();
  });

  // ---------- Init ----------
  loadRoles().then(() => {
    loadUsers();
  });
  
  // ---------- Password Toggle ----------
  window.togglePassword = function(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
      input.type = 'text';
      icon.setAttribute('data-lucide', 'eye-off');
    } else {
      input.type = 'password';
      icon.setAttribute('data-lucide', 'eye');
    }
    lucide.createIcons();
  };
})();

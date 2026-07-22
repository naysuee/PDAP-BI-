<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Profile - DataPrep</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="flex h-screen overflow-hidden bg-white">
  <?php include 'sidebar.php'; ?>
  <div class="flex-1 flex flex-col overflow-hidden">
    <?php include 'navbar.php'; ?>
    <main class="flex-1 overflow-y-auto p-6">
      <div class="max-w-2xl mx-auto bg-white rounded-lg shadow p-6 border">
        <h2 class="text-xl font-semibold text-gray-700 mb-6 flex items-center space-x-2">
          <i data-lucide="user-pen" class="w-6 h-6 text-blue-800"></i>
          <span>Edit Profile</span>
        </h2>
        <div class="flex items-center space-x-4 mb-6">
          <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center">
            <i data-lucide="user" class="w-8 h-8 text-blue-800"></i>
          </div>
          <button class="text-sm text-blue-700 hover:underline">Change Picture</button>
        </div>
        <div class="grid grid-cols-2 gap-4 mb-4">
          <div>
            <label class="block text-sm font-medium text-gray-600">First Name</label>
            <input type="text" class="mt-1 w-full px-3 py-2 border rounded-lg" value="Admin">
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-600">Last Name</label>
            <input type="text" class="mt-1 w-full px-3 py-2 border rounded-lg" value="User">
          </div>
        </div>
        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-600">Email</label>
          <input type="email" class="mt-1 w-full px-3 py-2 border rounded-lg" value="admin@dataprep.com">
        </div>
        <button class="bg-blue-800 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Update Profile</button>
      </div>
    </main>
  </div>

  <script>
    lucide.createIcons();

    // Sidebar toggle
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('sidebarToggle');

    function closeAllDropdowns() {
      document.querySelectorAll('.dropdown-content').forEach(el => el.classList.add('hidden'));
      document.querySelectorAll('.arrow').forEach(arrow => arrow.classList.remove('rotate-180'));
    }

    toggleBtn.addEventListener('click', () => {
      const isCollapsed = sidebar.classList.contains('w-20');
      sidebar.classList.toggle('w-64');
      sidebar.classList.toggle('w-20');

      if (isCollapsed) {
        // Expanding: show text, reset pointer events, realign links
        sidebar.classList.remove('pointer-events-none');
        document.querySelectorAll('.dropdown-content').forEach(el => el.style.pointerEvents = 'auto');
        document.querySelectorAll('.sidebar-link').forEach(link => {
          link.classList.remove('justify-center');
          link.classList.add('justify-between');  // not all links need justify-between, but it's fine
        });
        document.querySelectorAll('.sidebar-text').forEach(el => el.classList.remove('hidden'));
        document.querySelectorAll('.arrow').forEach(arrow => arrow.classList.remove('hidden'));
        document.querySelectorAll('.dropdown-toggle').forEach(btn => {
          btn.classList.add('justify-between');
          btn.classList.remove('justify-center');
        });
      } else {
        // Collapsing: hide text, close dropdowns, disable clicks
        closeAllDropdowns();
        sidebar.classList.add('pointer-events-none');
        document.querySelectorAll('.sidebar-link').forEach(link => {
          link.classList.add('justify-center');
        });
        document.querySelectorAll('.sidebar-text').forEach(el => el.classList.add('hidden'));
        document.querySelectorAll('.arrow').forEach(arrow => arrow.classList.add('hidden'));
        document.querySelectorAll('.dropdown-toggle').forEach(btn => {
          btn.classList.remove('justify-between');
          btn.classList.add('justify-center');
        });
        // re-enable pointer events for toggle button and essential links? We only disable for the sidebar itself; toggle is outside so still works.
      }
    });

    // Dropdown open‑only logic
    document.querySelectorAll('.dropdown-toggle').forEach(btn => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const target = document.getElementById(btn.dataset.target);
        const arrow = btn.querySelector('.arrow');
        // Always open; never close (as per request)
        target.classList.remove('hidden');
        arrow.classList.add('rotate-180');
      });
    });
  </script>

  <script src="https://unpkg.com/lucide@latest"></script>
<script src="js/sidebar.js"></script>
<script>
  // Initialize Lucide icons AFTER the sidebar script runs
  lucide.createIcons();
</script>
</body>
</html>
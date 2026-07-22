<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Upload File - DataPrep</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="flex h-screen overflow-hidden bg-gray-100">
  <?php include 'sidebar.php'; ?>
  <div class="flex-1 flex flex-col overflow-hidden">
    <?php include 'navbar.php'; ?>
    <main class="flex-1 overflow-y-auto p-6">
      <!-- Processing Steps (visual wizard) -->
      <div class="flex items-center justify-between mb-8 bg-white p-4 rounded-lg shadow">
        <div class="flex items-center space-x-2 text-blue-800 font-semibold">
          <span class="w-8 h-8 rounded-full bg-blue-800 text-white flex items-center justify-center">1</span>
          <span>Upload</span>
        </div>
        <i data-lucide="chevron-right" class="w-5 h-5 text-gray-400"></i>
        <div class="flex items-center space-x-2 text-gray-400">
          <span class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center">2</span>
          <span>Select Parameters</span>
        </div>
        <i data-lucide="chevron-right" class="w-5 h-5 text-gray-400"></i>
        <div class="flex items-center space-x-2 text-gray-400">
          <span class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center">3</span>
          <span>Transformations</span>
        </div>
        <i data-lucide="chevron-right" class="w-5 h-5 text-gray-400"></i>
        <div class="flex items-center space-x-2 text-gray-400">
          <span class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center">4</span>
          <span>Generate</span>
        </div>
      </div>

      <!-- Upload Box -->
      <div class="bg-white p-8 rounded-lg shadow max-w-2xl mx-auto">
        <h2 class="text-xl font-semibold text-gray-700 mb-4 flex items-center space-x-2">
          <i data-lucide="upload-cloud" class="w-6 h-6 text-blue-800"></i>
          <span>Upload Dataset</span>
        </h2>
        <div class="border-2 border-dashed border-gray-300 rounded-lg p-12 text-center hover:border-blue-500 transition">
          <i data-lucide="file-spreadsheet" class="w-12 h-12 mx-auto text-gray-400 mb-4"></i>
          <p class="text-gray-600 mb-2">Drag & drop your file here, or click to browse</p>
          <p class="text-xs text-gray-400 mb-4">Supports: .xlsx, .xls, .csv</p>
          <input type="file" id="fileInput" class="hidden" accept=".xlsx,.xls,.csv">
          <button onclick="document.getElementById('fileInput').click()" class="bg-blue-800 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
            Choose File
          </button>
          <p id="fileName" class="mt-2 text-sm text-gray-500"></p>
        </div>
        <div class="flex justify-end mt-6">
          <button class="bg-blue-800 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition flex items-center space-x-2">
            <i data-lucide="arrow-right" class="w-4 h-4"></i>
            <span>Analyze File</span>
          </button>
        </div>
      </div>
    </main>
  </div>

  <script>
    lucide.createIcons();
    // File name display
    document.getElementById('fileInput').addEventListener('change', function() {
      const name = this.files[0]?.name || '';
      document.getElementById('fileName').textContent = name;
    });
    // Sidebar toggle (same logic)
    document.getElementById('sidebarToggle').addEventListener('click', () => {
      const sidebar = document.getElementById('sidebar');
      sidebar.classList.toggle('w-64');
      sidebar.classList.toggle('w-16');
      document.querySelectorAll('.sidebar-text').forEach(el => el.classList.toggle('hidden'));
    });
    document.querySelectorAll('.dropdown-toggle').forEach(btn => {
      btn.addEventListener('click', () => {
        const target = document.getElementById(btn.dataset.target);
        const arrow = btn.querySelector('.arrow');
        target.classList.toggle('hidden');
        arrow.classList.toggle('rotate-180');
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
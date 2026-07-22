<?php
// data_processing.php – Multi‑step Data Processing Wizard
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Data Processing - DataPrep</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <style>
    .step-indicator { transition: all 0.3s; }
    .step-content { display: none; }
    .step-content.active { display: block; }
  </style>
</head>
<body class="flex h-screen overflow-hidden bg-gray-100">

  <?php include 'sidebar.php'; ?>

  <div class="flex-1 flex flex-col overflow-hidden">
    <?php include 'navbar.php'; ?>

    <main class="flex-1 overflow-y-auto p-6 mt-2">
      <!-- Step Progress Bar -->
      <div class="mb-6">
        <div class="flex items-center justify-center space-x-4">
          <div class="step-indicator flex items-center space-x-2 text-blue-800 font-medium" data-step="1">
            <span class="w-8 h-8 rounded-full bg-blue-800 text-white flex items-center justify-center text-sm">1</span>
            <span>Upload</span>
          </div>
          <i data-lucide="chevron-right" class="w-5 h-5 text-gray-400"></i>
          <div class="step-indicator flex items-center space-x-2 text-gray-500" data-step="2">
            <span class="w-8 h-8 rounded-full bg-gray-300 text-white flex items-center justify-center text-sm">2</span>
            <span>Parameters</span>
          </div>
          <i data-lucide="chevron-right" class="w-5 h-5 text-gray-400"></i>
          <div class="step-indicator flex items-center space-x-2 text-gray-500" data-step="3">
            <span class="w-8 h-8 rounded-full bg-gray-300 text-white flex items-center justify-center text-sm">3</span>
            <span>Transformations</span>
          </div>
          <i data-lucide="chevron-right" class="w-5 h-5 text-gray-400"></i>
          <div class="step-indicator flex items-center space-x-2 text-gray-500" data-step="4">
            <span class="w-8 h-8 rounded-full bg-gray-300 text-white flex items-center justify-center text-sm">4</span>
            <span>Preview & Download</span>
          </div>
        </div>
      </div>

      <!-- Step 1: Upload File -->
      <div id="step1" class="step-content active bg-white p-6 rounded-lg shadow">
        <h2 class="text-xl font-semibold text-gray-700 mb-4 flex items-center space-x-2">
          <i data-lucide="upload-cloud" class="w-6 h-6 text-blue-800"></i>
          <span>Upload Dataset</span>
        </h2>
        <form id="uploadForm" class="space-y-4">
          <div class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center">
            <i data-lucide="file-plus" class="w-10 h-10 mx-auto text-gray-400 mb-2"></i>
            <p class="text-gray-500 mb-2">Drag & drop or click to select a file</p>
            <input type="file" id="fileInput" accept=".xlsx,.xls,.csv" class="hidden">
            <button type="button" id="browseBtn" class="bg-blue-800 text-white px-4 py-2 rounded hover:bg-blue-700">Browse Files</button>
            <p class="text-xs text-gray-400 mt-2">Supported: .xlsx, .xls, .csv (Max 10MB)</p>
          </div>
          <div id="fileInfo" class="hidden mt-4 p-4 bg-gray-50 rounded">
            <div class="flex items-center space-x-2">
              <i data-lucide="file-text" class="w-5 h-5 text-blue-800"></i>
              <span id="fileName" class="font-medium"></span>
              <span id="fileSize" class="text-sm text-gray-500"></span>
            </div>
          </div>
          <div class="flex justify-end">
            <button type="button" id="toStep2" class="bg-blue-800 text-white px-6 py-2 rounded hover:bg-blue-700 flex items-center space-x-2">
              <span>Next</span>
              <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </button>
          </div>
        </form>
      </div>

      <!-- Step 2: Parameter Selection -->
      <div id="step2" class="step-content bg-white p-6 rounded-lg shadow">
        <h2 class="text-xl font-semibold text-gray-700 mb-4 flex items-center space-x-2">
          <i data-lucide="columns" class="w-6 h-6 text-blue-800"></i>
          <span>Select Parameters</span>
        </h2>
        <p class="text-sm text-gray-500 mb-4">Tick columns to keep; unticked columns will be removed.</p>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3" id="columnList">
          <!-- Dynamically generated placeholder columns -->
          <label class="flex items-center space-x-2 border p-2 rounded hover:bg-gray-50">
            <input type="checkbox" checked class="form-checkbox h-4 w-4 text-blue-800">
            <span class="text-sm">ID</span>
          </label>
          <label class="flex items-center space-x-2 border p-2 rounded hover:bg-gray-50">
            <input type="checkbox" checked class="form-checkbox h-4 w-4 text-blue-800">
            <span class="text-sm">Name</span>
          </label>
          <label class="flex items-center space-x-2 border p-2 rounded hover:bg-gray-50">
            <input type="checkbox" checked class="form-checkbox h-4 w-4 text-blue-800">
            <span class="text-sm">Email</span>
          </label>
          <label class="flex items-center space-x-2 border p-2 rounded hover:bg-gray-50">
            <input type="checkbox" checked class="form-checkbox h-4 w-4 text-blue-800">
            <span class="text-sm">Age</span>
          </label>
          <label class="flex items-center space-x-2 border p-2 rounded hover:bg-gray-50">
            <input type="checkbox" checked class="form-checkbox h-4 w-4 text-blue-800">
            <span class="text-sm">City</span>
          </label>
          <label class="flex items-center space-x-2 border p-2 rounded hover:bg-gray-50">
            <input type="checkbox" checked class="form-checkbox h-4 w-4 text-blue-800">
            <span class="text-sm">Country</span>
          </label>
        </div>
        <div class="flex justify-between mt-6">
          <button type="button" id="backToStep1" class="bg-gray-200 px-4 py-2 rounded hover:bg-gray-300 flex items-center space-x-2">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Back</span>
          </button>
          <button type="button" id="toStep3" class="bg-blue-800 text-white px-6 py-2 rounded hover:bg-blue-700 flex items-center space-x-2">
            <span>Next</span>
            <i data-lucide="arrow-right" class="w-4 h-4"></i>
          </button>
        </div>
      </div>

      <!-- Step 3: Choose Transformations -->
      <div id="step3" class="step-content bg-white p-6 rounded-lg shadow">
        <h2 class="text-xl font-semibold text-gray-700 mb-4 flex items-center space-x-2">
          <i data-lucide="wand-2" class="w-6 h-6 text-blue-800"></i>
          <span>Data Transformations</span>
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <label class="flex items-center space-x-2"><input type="checkbox" class="form-checkbox text-blue-800"> Remove Duplicates</label>
          <label class="flex items-center space-x-2"><input type="checkbox" class="form-checkbox text-blue-800"> Remove Blank Rows</label>
          <label class="flex items-center space-x-2"><input type="checkbox" class="form-checkbox text-blue-800"> Trim Spaces</label>
          <label class="flex items-center space-x-2"><input type="checkbox" class="form-checkbox text-blue-800"> Replace NULL with "N/A"</label>
          <label class="flex items-center space-x-2"><input type="checkbox" class="form-checkbox text-blue-800"> Convert Date to YYYY-MM-DD</label>
          <label class="flex items-center space-x-2"><input type="checkbox" class="form-checkbox text-blue-800"> Convert Text to Uppercase</label>
          <label class="flex items-center space-x-2"><input type="checkbox" class="form-checkbox text-blue-800"> Sort by Column...</label>
          <label class="flex items-center space-x-2"><input type="checkbox" class="form-checkbox text-blue-800"> Filter Records...</label>
        </div>
        <div class="flex justify-between mt-6">
          <button type="button" id="backToStep2" class="bg-gray-200 px-4 py-2 rounded hover:bg-gray-300 flex items-center space-x-2">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Back</span>
          </button>
          <button type="button" id="toStep4" class="bg-blue-800 text-white px-6 py-2 rounded hover:bg-blue-700 flex items-center space-x-2">
            <span>Next</span>
            <i data-lucide="arrow-right" class="w-4 h-4"></i>
          </button>
        </div>
      </div>

      <!-- Step 4: Preview & Download -->
      <div id="step4" class="step-content bg-white p-6 rounded-lg shadow">
        <h2 class="text-xl font-semibold text-gray-700 mb-4 flex items-center space-x-2">
          <i data-lucide="eye" class="w-6 h-6 text-blue-800"></i>
          <span>Preview & Download</span>
        </h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">
          <div class="bg-gray-50 p-3 rounded"><span class="text-sm text-gray-500">Original Rows</span><p class="font-bold">1,250</p></div>
          <div class="bg-gray-50 p-3 rounded"><span class="text-sm text-gray-500">Rows Remaining</span><p class="font-bold">1,180</p></div>
          <div class="bg-gray-50 p-3 rounded"><span class="text-sm text-gray-500">Duplicates</span><p class="font-bold">45</p></div>
          <div class="bg-gray-50 p-3 rounded"><span class="text-sm text-gray-500">Blank Rows</span><p class="font-bold">25</p></div>
        </div>
        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700">Output Filename</label>
          <input type="text" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500" value="cleaned_dataset">
        </div>
        <div class="flex justify-between">
          <button type="button" id="backToStep3" class="bg-gray-200 px-4 py-2 rounded hover:bg-gray-300 flex items-center space-x-2">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Back</span>
          </button>
          <div class="space-x-2">
            <button class="bg-green-600 text-white px-6 py-2 rounded hover:bg-green-700 flex items-center space-x-2">
              <i data-lucide="download" class="w-4 h-4"></i>
              <span>Download</span>
            </button>
            <button class="bg-blue-800 text-white px-6 py-2 rounded hover:bg-blue-700 flex items-center space-x-2">
              <i data-lucide="file-output" class="w-4 h-4"></i>
              <span>Save & Finish</span>
            </button>
          </div>
        </div>
      </div>
    </main>
  </div>

  <script>
    // Lucide icons init
    lucide.createIcons();

    // Step navigation
    const steps = document.querySelectorAll('.step-content');
    const indicators = document.querySelectorAll('.step-indicator');
    let currentStep = 1;

    function showStep(step) {
      steps.forEach(s => s.classList.remove('active'));
      document.getElementById('step' + step).classList.add('active');
      // Update progress bar
      indicators.forEach(ind => {
        const s = parseInt(ind.dataset.step);
        if (s <= step) {
          ind.classList.add('text-blue-800', 'font-medium');
          ind.querySelector('span').classList.add('bg-blue-800', 'text-white');
          ind.querySelector('span').classList.remove('bg-gray-300');
        } else {
          ind.classList.remove('text-blue-800', 'font-medium');
          ind.querySelector('span').classList.remove('bg-blue-800', 'text-white');
          ind.querySelector('span').classList.add('bg-gray-300');
        }
      });
    }

    document.getElementById('toStep2')?.addEventListener('click', () => { showStep(2); });
    document.getElementById('backToStep1')?.addEventListener('click', () => { showStep(1); });
    document.getElementById('toStep3')?.addEventListener('click', () => { showStep(3); });
    document.getElementById('backToStep2')?.addEventListener('click', () => { showStep(2); });
    document.getElementById('toStep4')?.addEventListener('click', () => { showStep(4); });
    document.getElementById('backToStep3')?.addEventListener('click', () => { showStep(3); });

    // File upload simulation
    const fileInput = document.getElementById('fileInput');
    const browseBtn = document.getElementById('browseBtn');
    const fileInfo = document.getElementById('fileInfo');
    const fileName = document.getElementById('fileName');
    const fileSize = document.getElementById('fileSize');

    browseBtn?.addEventListener('click', () => fileInput.click());
    fileInput?.addEventListener('change', (e) => {
      const file = e.target.files[0];
      if (file) {
        fileName.textContent = file.name;
        fileSize.textContent = (file.size / 1024).toFixed(1) + ' KB';
        fileInfo.classList.remove('hidden');
      }
    });

    // Sidebar toggle (already included in sidebar, but we refresh)
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('sidebarToggle');
    toggleBtn?.addEventListener('click', () => {
      sidebar.classList.toggle('w-64');
      sidebar.classList.toggle('w-16');
      document.querySelectorAll('.sidebar-text').forEach(el => el.classList.toggle('hidden'));
    });

    document.getElementById('pageTitle')?.innerText = 'Data Processing';
  </script>

  <script src="https://unpkg.com/lucide@latest"></script>
<script src="js/sidebar.js"></script>
<script>
  // Initialize Lucide icons AFTER the sidebar script runs
  lucide.createIcons();
</script>
</body>
</html>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SQL Terminal - DataPrep</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="flex h-screen overflow-hidden bg-white">
  <?php include 'sidebar.php'; ?>
  <div class="flex-1 flex flex-col overflow-hidden">
    <?php include 'navbar.php'; ?>
    <main class="flex-1 overflow-y-auto p-6">
      <!-- Header -->
      <div class="mb-6">
        <h2 class="text-xl font-semibold text-gray-700 flex items-center space-x-2">
          <i data-lucide="terminal" class="w-6 h-6 text-blue-800"></i>
          <span>SQL Terminal</span>
        </h2>
        <p class="text-sm text-gray-500 mt-1">Execute SQL queries against your datasets.</p>
      </div>

      <!-- SQL Code Area (white background, plain textarea) -->
      <div class="bg-white rounded-lg shadow border p-6 mb-6">
        <div class="flex items-center justify-between mb-3">
          <label class="block text-sm font-medium text-gray-700">SQL Query</label>
          <div class="flex items-center space-x-3">
            <select id="scriptSelect" class="text-sm border rounded-lg px-3 py-1.5 bg-white">
              <option value="">-- Load Script --</option>
              <option value="perf">Perf</option>
              <option value="lesson">Lesson</option>
              <option value="cpl">CPL</option>
              <option value="ft">FT</option>
              <option value="qhble">QHBLE</option>
            </select>
            <button id="exportBtn" class="text-blue-600 hover:text-blue-800 flex items-center space-x-1 text-sm">
              <i data-lucide="download" class="w-4 h-4"></i>
              <span>Export .sql</span>
            </button>
          </div>
        </div>

        <textarea id="sqlEditor" class="w-full h-48 p-4 border rounded-lg font-mono text-sm bg-gray-50 focus:ring-2 focus:ring-blue-500 focus:outline-none" placeholder="Enter your SQL query here..."></textarea>

        <div class="flex justify-between mt-4">
          <div class="flex space-x-2">
            <button id="testBtn" class="bg-blue-800 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition flex items-center space-x-2">
              <i data-lucide="play" class="w-4 h-4"></i>
              <span>Test query</span>
            </button>
            <button id="clearBtn" class="border border-gray-300 text-gray-600 px-4 py-2 rounded-lg hover:bg-gray-50 transition">
              Clear
            </button>
          </div>
          <div id="statusMessage" class="text-sm text-gray-500 flex items-center space-x-1 hidden">
            <i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i>
            <span>Executing...</span>
          </div>
        </div>
      </div>

      <!-- Query Results -->
      <div id="resultsContainer" class="bg-white rounded-lg shadow border p-6 mb-6 hidden">
        <h3 class="text-lg font-semibold text-gray-700 mb-3 flex items-center space-x-2">
          <i data-lucide="table" class="w-5 h-5 text-blue-800"></i>
          <span>Results</span>
        </h3>
        <div id="resultsContent" class="text-sm text-gray-600"></div>
      </div>

      <!-- Query History with Pagination -->
      <div class="bg-white rounded-lg shadow border p-6">
        <div class="flex items-center justify-between mb-4">
          <h3 class="text-lg font-semibold text-gray-700 flex items-center space-x-2">
            <i data-lucide="history" class="w-5 h-5 text-blue-800"></i>
            <span>Query History</span>
          </h3>
          <div id="paginationTop" class="flex items-center space-x-1"></div>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left">
            <thead class="bg-gray-50 border-b">
              <tr>
                <th class="px-4 py-2 text-sm font-semibold text-gray-600">Time</th>
                <th class="px-4 py-2 text-sm font-semibold text-gray-600">Query</th>
                <th class="px-4 py-2 text-sm font-semibold text-gray-600">Status</th>
                <th class="px-4 py-2 text-sm font-semibold text-gray-600">CRUDE</th>
              </tr>
            </thead>
            <tbody id="historyBody" class="divide-y">
              <!-- History rows inserted dynamically -->
            </tbody>
          </table>
        </div>
        <p id="noHistory" class="text-sm text-gray-400 mt-4 hidden">No queries executed yet.</p>

        <!-- Bottom Pagination -->
        <div class="flex items-center justify-between mt-4">
          <span id="pageInfo" class="text-sm text-gray-500"></span>
          <div class="flex space-x-1" id="paginationBtns"></div>
        </div>
      </div>
    </main>
  </div>

  <!-- Parameter Modal (unchanged) -->
  <div id="scriptParamModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
    <div class="bg-white rounded-lg shadow-lg p-6 w-full max-w-2xl">
      <h3 class="text-lg font-semibold text-gray-700 mb-4">Script Parameters – <span id="scriptNameLabel">Perf</span></h3>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium text-gray-600">status_on_date</label>
          <input type="date" id="paramStatusOnDate" class="mt-1 w-full px-3 py-2 border rounded-lg">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-600">perf_month (YYYY-MM)</label>
          <input type="month" id="paramPerfMonth" class="mt-1 w-full px-3 py-2 border rounded-lg">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-600">status</label>
          <select id="paramStatus" class="mt-1 w-full px-3 py-2 border rounded-lg">
            <option value="">-- All --</option>
            <option value="on">on</option>
            <option value="off">off</option>
            <option value="hei">hei</option>
          </select>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-600">teacher_group</label>
          <select id="paramTeacherGroup" class="mt-1 w-full px-3 py-2 border rounded-lg">
            <option value="">-- All --</option>
            <option value="Domestic">Domestic</option>
            <option value="Overseas">Overseas</option>
          </select>
        </div>
      </div>
      <div class="mt-6 flex justify-end space-x-3">
        <button id="cancelParamModal" class="px-4 py-2 border rounded-lg hover:bg-gray-50">Cancel</button>
        <button id="applyParamsBtn" class="px-4 py-2 bg-blue-800 text-white rounded-lg hover:bg-blue-700">Generate Query</button>
      </div>
    </div>
  </div>

  <script src="js/sidebar.js"></script>
  <script>
    // Initialize Lucide icons
    lucide.createIcons();

    // ---------- FULL BASE SCRIPTS (unchanged) ----------
    const baseScripts = {
      perf: "-- Perf Report\nWITH tchr_info AS (\n    SELECT\n        date_format(deal_date,\"yyyy-MM\") as perf_month,\n        concat(year(deal_date), '-Q', quarter(deal_date)) as perf_quarter,\n        tchr_id,\n        real_name,\n        demo_level,\n        tchr_level,\n        CASE WHEN sex = 'men' then 'M' else 'F' end as gender,\n        is_prohibited,\n        status,\n        status_on_date,\n        CASE WHEN status_off_date = '1970-01-01' THEN NULL ELSE status_off_date END AS status_off_date,\n        CASE WHEN last_on_date = '1970-01-01' THEN NULL ELSE last_on_date END AS last_on_date,\n        substring(status_on_date, 1, 7) as launch_cohort,\n        src_details,\n        CASE\n            WHEN (status = 'off' OR status = 'hei')\n            AND SUBSTRING(status_off_date, 1, 7) = SUBSTRING(deal_date, 1, 7) THEN 1\n            ELSE 0\n        END AS attrition,\n        CASE WHEN (CASE WHEN (status = 'off' OR status = 'hei') AND SUBSTRING(status_off_date, 1, 7) = SUBSTRING(deal_date, 1, 7) THEN 1 ELSE NULL END) > 0 THEN substring(status_off_date, 1, 7) ELSE NULL END as attrition_cohort,\n        CASE\n            WHEN SUBSTRING(status_on_date, 1, 7) = SUBSTRING(deal_date, 1, 7) THEN 1\n            ELSE 0\n        END AS launches_same_month,\n        CASE\n            WHEN (SUBSTRING(last_on_date, 1, 7) = SUBSTRING(deal_date, 1, 7))\n            AND ((last_on_date > status_off_date) AND status_off_date <> '1970-01-01') THEN 1\n            ELSE 0\n        END AS returning_same_month,\n        CASE\n            WHEN (last_on_date > status_off_date) AND status_off_date <> '1970-01-01' THEN 1\n            ELSE 0\n        END AS rt_counter_overall,\n        CASE\n            WHEN (last_on_date > status_off_date) AND status_off_date <> '1970-01-01' THEN SUBSTRING(last_on_date, 1, 7)\n            ELSE NULL \n        END AS rt_cohort_overall,\n        CASE\n            WHEN DATEDIFF(last_day(deal_date), status_on_date) <= 90 THEN 'NT'\n            ELSE 'TT'\n        END AS tenure_90_days,\n        CASE\n            WHEN (last_on_date > status_off_date) AND status_off_date <> '1970-01-01' THEN\n                CASE\n                    WHEN DATEDIFF(last_day(deal_date), last_on_date) <= 90 THEN 'RT-New'\n                    ELSE 'RT-Tenured'\n                END\n            ELSE\n                CASE\n                    WHEN DATEDIFF(last_day(deal_date), status_on_date) <= 90 THEN 'NT'\n                    ELSE 'TT'\n                END\n        END AS tenure_4_group,\n        CASE\n            WHEN (last_on_date > status_off_date) AND status_off_date <> '1970-01-01' THEN\n                CASE\n                    WHEN DATEDIFF(last_day(deal_date), last_on_date) <= 90 THEN 'NT'\n                    ELSE 'TT'\n                END\n            ELSE\n                CASE\n                    WHEN DATEDIFF(last_day(deal_date), status_on_date) <= 90 THEN 'NT'\n                    ELSE 'TT'\n                END\n        END AS tenure_2_group_with_rt_data,\n        sa_version,\n        CASE WHEN course LIKE '%thirty_eight_peso%' THEN 'P38' ELSE 'P50' END AS sa_type,\n        concat(CASE WHEN course LIKE '%thirty_eight_peso%' THEN 'P38' ELSE 'P50' END,'-',tchr_level) as sa_rank,\n        is_full_time_desc,\n        CASE WHEN center_type_desc = 'TBT' THEN 'TBT' ELSE 'HBT' END AS desc_type,\n        CASE\n            WHEN center_type_desc = 'TBT' THEN 'TBT'\n            WHEN center_type_desc = 'CBT' THEN 'CBT'\n            ELSE 'HBT'\n        END AS center_type_desc,\n        center_id,\n        CASE WHEN (is_global_cn = '1' or is_global_pool = '1') THEN 'Overseas' ELSE 'Domestic' END AS teacher_group,\n        CASE WHEN is_global_cn = '1' THEN 'OS Tagged Overall'\n             WHEN is_global_pool = '1' THEN 'OS Pool Overall'\n             WHEN course LIKE '%thirty_eight_peso%' THEN 'P38 Overall'\n             WHEN course NOT LIKE '%thirty_eight_peso%' THEN 'P50 Overall'\n             ELSE NULL\n        END AS teacher_group_type_4,\n        CASE WHEN is_global_cn = '1' THEN 'OS'\n             WHEN is_global_pool = '1' THEN 'OS'\n             WHEN course LIKE '%thirty_eight_peso%' THEN 'P38'\n             WHEN course NOT LIKE '%thirty_eight_peso%' THEN 'P50'\n             ELSE NULL\n        END AS teacher_group_type_3,\n        CASE WHEN is_global_cn = '1' THEN CONCAT('OS Tagged-',tchr_level)\n             WHEN is_global_pool = '1' THEN CONCAT('OS Pool-',tchr_level)\n             WHEN course LIKE '%thirty_eight_peso%' THEN CONCAT('P38-',tchr_level)\n             WHEN course NOT LIKE '%thirty_eight_peso%' THEN CONCAT('P50-',tchr_level)\n             ELSE NULL\n        END AS group_level,\n        adr_island_desc,\n        adr_region_desc,\n        adr_province_desc,\n        adr_city_desc,\n        is_fte,\n        case when based_type = \"FTEX\" then 1 else 0 end as is_ftex,\n        case when based_type = \"FTHBT\" then 1 else 0 end as is_fthbt,\n        is_sbt,\n        is_mentor,\n        is_mentee,\n        mentor_id,\n        is_cpl_tesol,\n        is_cpl_edu,\n        is_cpl_identity,\n        is_cpl_nbi,\n        CASE \n            WHEN status_on_date < '2024-09-01' THEN 'until August 2024'\n            ELSE substring(status_on_date, 1, 7)\n        END AS compliance_tenure,\n        CASE \n            WHEN is_cpl_tesol = 1 AND is_cpl_edu = 1 AND is_cpl_identity = 1 AND is_cpl_nbi = 1 THEN 1 \n            ELSE 0 \n        END AS compliant_status,\n        ind_desc,\n        course,\n        \`degree\`,\n        case when \`degree\` RLIKE 'School|Student|Undergraduate|Vocational|less' then 'UG' else 'Graduate' end as educ_level,\n        case when \`degree\` RLIKE 'School|Student|Undergraduate|Vocational|less' then 0 else 1 end as grad_counter,\n        case when \`degree\` RLIKE 'School|Student|Undergraduate|Vocational|less' then 1 else 0 end as ug_counter,\n        FLOOR(months_between(TRUNC(deal_date, 'MM'), TRUNC(last_on_date, 'MM'))) AS months_diff,\n        CASE WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '1' THEN '40'\n             WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '2' THEN '42'\n             WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '3' THEN '44'\n             WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '4' THEN '47'\n             WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '5' THEN '48'\n             WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '6' THEN '49'\n             WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '7' THEN '50'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '1' THEN '50'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '2' THEN '52'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '3' THEN '54'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '4' THEN '56'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '5' THEN '58'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '6' THEN '60'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '7' THEN '62'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '8' THEN '64'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '9' THEN '66'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '10' THEN '68'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '11' THEN '71'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '12' THEN '73'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '13' THEN '75'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '14' THEN '80'\n             ELSE NULL\n        END AS sa_lesson_rate_peak,\n        CASE WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '1' THEN '38'\n             WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '2' THEN '40'\n             WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '3' THEN '42'\n             WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '4' THEN '45'\n             WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '5' THEN '46'\n             WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '6' THEN '47'\n             WHEN course LIKE '%thirty_eight_peso%' and tchr_level = '7' THEN '48'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '1' THEN '48'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '2' THEN '50'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '3' THEN '52'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '4' THEN '54'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '5' THEN '55'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '6' THEN '57'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '7' THEN '59'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '8' THEN '61'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '9' THEN '63'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '10' THEN '65'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '11' THEN '67'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '12' THEN '69'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '13' THEN '71'\n             WHEN course NOT LIKE '%thirty_eight_peso%' and tchr_level = '14' THEN '76'\n             ELSE NULL\n        END AS sa_lesson_rate_non_peak,\n        CASE WHEN status = 'on' THEN 1 ELSE 0 END AS latest_onlist,\n        CASE WHEN tchr_id IS NOT NULL THEN 1 ELSE 0 END AS overall_onlist,\n        CASE WHEN (course LIKE '%good|%' OR is_fte = 1 OR based_type = 'FTEX' OR is_mentor = 1) THEN \"Good\"\n            WHEN course LIKE '%problematic|%' THEN \"Problematic\"\n            WHEN course LIKE '%upper_median|%' THEN \"Upper Median\"\n            ELSE \"Median\" END AS sub_category\n    FROM dm.dm_tchr_tot_uvc_d\n    WHERE\n        is_full_time IN (5, 6, 7, 11, 19, 20, 21, 22, 503)\n        AND deal_date = date_sub(current_date(), 1)\n        AND (status = 'on' OR (SUBSTRING(status_off_date, 1, 7) >= SUBSTRING(deal_date, 1, 7)))\n        AND tchr_level > 0\n    GROUP BY\n        deal_date,\n        tchr_id,\n        real_name,\n        demo_level,\n        tchr_level,\n        CASE WHEN sex = 'men' then 'M' else 'F' end,\n        is_prohibited,\n        status,\n        status_on_date,\n        status_off_date,\n        src_details,\n        last_on_date,\n        sa_version,\n        CASE WHEN course LIKE '%thirty_eight_peso%' THEN 'P38' ELSE 'P50' END,\n        is_full_time_desc,\n        CASE WHEN center_type_desc = 'TBT' THEN 'TBT' ELSE 'HBT' END,\n        center_type_desc,\n        center_id,\n        CASE WHEN (is_global_cn = '1' or is_global_pool = '1') THEN 'Overseas' ELSE 'Domestic' END,\n        CASE WHEN is_global_cn = '1' THEN 'OS Tagged Overall'\n             WHEN is_global_pool = '1' THEN 'OS Pool Overall'\n             WHEN course LIKE '%thirty_eight_peso%' THEN 'P38 Overall'\n             WHEN course NOT LIKE '%thirty_eight_peso%' THEN 'P50 Overall'\n             ELSE NULL\n        END,\n        CASE WHEN is_global_cn = '1' THEN 'OS'\n             WHEN is_global_pool = '1' THEN 'OS'\n             WHEN course LIKE '%thirty_eight_peso%' THEN 'P38'\n             WHEN course NOT LIKE '%thirty_eight_peso%' THEN 'P50'\n             ELSE NULL\n        END,\n        CASE WHEN is_global_cn = '1' THEN CONCAT('OS Tagged-',tchr_level)\n             WHEN is_global_pool = '1' THEN CONCAT('OS Pool-',tchr_level)\n             WHEN course LIKE '%thirty_eight_peso%' THEN CONCAT('P38-',tchr_level)\n             WHEN course NOT LIKE '%thirty_eight_peso%' THEN CONCAT('P50-',tchr_level)\n             ELSE NULL\n        END,\n        adr_island_desc,\n        adr_region_desc,\n        adr_province_desc,\n        adr_city_desc,\n        is_fte,\n        case when based_type = \"FTEX\" then 1 else 0 end,\n        case when based_type = \"FTHBT\" then 1 else 0 end,\n        is_sbt,\n        is_mentor,\n        is_mentee,\n        mentor_id,\n        is_cpl_tesol,\n        is_cpl_edu,\n        is_cpl_identity,\n        is_cpl_nbi,\n        ind_desc,\n        course,\n        \`degree\`,\n        CASE WHEN (course LIKE '%good|%' OR is_fte = 1 OR based_type = 'FTEX' OR is_mentor = 1) THEN \"Good\"\n            WHEN course LIKE '%problematic|%' THEN \"Problematic\"\n            WHEN course LIKE '%upper_median|%' THEN \"Upper Median\"\n            ELSE \"Median\" END\n)\nSELECT\n    i.perf_month,\n    i.perf_quarter,\n    i.tchr_id,\n    i.real_name,\n    i.demo_level,\n    i.tchr_level,\n    i.gender,\n    i.is_prohibited,\n    i.status,\n    i.status_on_date,\n    i.status_off_date,\n    i.last_on_date,\n    i.launch_cohort,\n    i.src_details,\n    i.attrition,\n    i.attrition_cohort,\n    i.launches_same_month,\n    i.returning_same_month,\n    i.rt_counter_overall,\n    i.rt_cohort_overall,\n    i.tenure_90_days,\n    i.tenure_4_group,\n    i.tenure_2_group_with_rt_data,\n    i.sa_version,\n    i.sa_type,\n    i.sa_rank,\n    i.is_full_time_desc,\n    i.desc_type,\n    i.center_type_desc,\n    CASE WHEN i.desc_type IN ('TBT', 'CBT') THEN i.center_id ELSE 0 END AS center_id,\n    i.teacher_group,\n    i.teacher_group_type_4,\n    i.teacher_group_type_3,\n    i.group_level,\n    i.adr_island_desc,\n    i.adr_region_desc,\n    i.adr_province_desc,\n    i.adr_city_desc,\n    i.is_fte,\n    i.is_ftex,\n    i.is_fthbt,\n    i.is_sbt,\n    i.is_mentor,\n    i.is_mentee,\n    i.mentor_id,\n    i.is_cpl_tesol,\n    i.is_cpl_edu,\n    i.is_cpl_identity,\n    i.is_cpl_nbi,\n    i.compliance_tenure,\n    i.compliant_status,\n    i.ind_desc,\n    i.course,\n    i.\`degree\`,\n    i.educ_level,\n    i.grad_counter,\n    i.ug_counter,\n    CASE \n        WHEN i.months_diff BETWEEN 0 AND 3 THEN '0-3 months'\n        WHEN i.months_diff BETWEEN 4 AND 6 THEN '4-6 months'\n        WHEN i.months_diff BETWEEN 7 AND 12 THEN '7-12 months'\n        WHEN i.months_diff BETWEEN 13 AND 24 THEN '13-24 months'\n        WHEN i.months_diff > 24 THEN 'More than 24 months'\n        ELSE 'Invalid' \n    END AS tenure_range_1,\n    CASE \n        WHEN i.months_diff BETWEEN 0 AND 3 THEN '0-3 months'\n        WHEN i.months_diff BETWEEN 4 AND 6 THEN '4-6 months'\n        WHEN i.months_diff BETWEEN 7 AND 12 THEN '7-12 months'\n        WHEN i.months_diff BETWEEN 13 AND 24 THEN '13-24 months'\n        WHEN i.months_diff > 12 THEN '13 Above'\n        ELSE 'Invalid' \n    END AS tenure_range_2,\n    CASE \n        WHEN i.months_diff <= 1 THEN '1 month'\n        WHEN i.months_diff = 2 THEN '2 months'\n        WHEN i.months_diff = 3 THEN '3 months'\n        WHEN i.months_diff = 4 THEN '4 months'\n        WHEN i.months_diff = 5 THEN '5 months'\n        WHEN i.months_diff = 6 THEN '6 months'\n        WHEN i.months_diff = 7 THEN '7 months'\n        WHEN i.months_diff = 8 THEN '8 months'\n        WHEN i.months_diff = 9 THEN '9 months'\n        WHEN i.months_diff = 10 THEN '10 months'\n        WHEN i.months_diff = 11 THEN '11 months'\n        WHEN i.months_diff = 12 THEN '12 months'\n        WHEN i.months_diff BETWEEN 13 AND 18 THEN '13-18 months'\n        WHEN i.months_diff BETWEEN 19 AND 24 THEN '19-24 months'\n        WHEN i.months_diff BETWEEN 25 AND 36 THEN '25-36 months'\n        WHEN i.months_diff BETWEEN 37 AND 48 THEN '37-48 months'\n        WHEN i.months_diff BETWEEN 49 AND 60 THEN '49-60 months'\n        WHEN i.months_diff > 60 THEN 'more than 60 months'\n        ELSE 'Invalid' \n    END AS tenure_range_3,\n    i.sa_lesson_rate_peak,\n    i.sa_lesson_rate_non_peak,\n    i.latest_onlist,\n    i.overall_onlist,\n    i.sub_category\nFROM tchr_info i",
      lesson: "SELECT lesson_id, title, status FROM lessons;",
      cpl: "SELECT * FROM cpl_records;",
      ft: "SELECT * FROM fault_tolerance;",
      qhble: "SELECT * FROM qhble_data;"
    };

    // ---------- DOM Elements ----------
    const scriptSelect = document.getElementById('scriptSelect');
    const sqlEditor = document.getElementById('sqlEditor');
    const testBtn = document.getElementById('testBtn');
    const clearBtn = document.getElementById('clearBtn');
    const exportBtn = document.getElementById('exportBtn');
    const statusMessage = document.getElementById('statusMessage');
    const resultsContainer = document.getElementById('resultsContainer');
    const resultsContent = document.getElementById('resultsContent');
    const historyBody = document.getElementById('historyBody');
    const noHistory = document.getElementById('noHistory');
    const pageInfo = document.getElementById('pageInfo');
    const paginationBtns = document.getElementById('paginationBtns');
    const paginationTop = document.getElementById('paginationTop');

    const paramModal = document.getElementById('scriptParamModal');
    const paramStatusOnDate = document.getElementById('paramStatusOnDate');
    const paramPerfMonth = document.getElementById('paramPerfMonth');
    const paramStatus = document.getElementById('paramStatus');
    const paramTeacherGroup = document.getElementById('paramTeacherGroup');
    const applyParamsBtn = document.getElementById('applyParamsBtn');
    const cancelParamModal = document.getElementById('cancelParamModal');
    const scriptNameLabel = document.getElementById('scriptNameLabel');
    let selectedScriptKey = '';

    // ---------- Pagination State ----------
    const PAGE_SIZE = 25;
    let historyEntries = [];      // full list (newest first)
    let currentPage = 1;

    // Dummy history data (larger set for pagination)
    const initialDummy = [
      { time: '10:15:32', query: 'SELECT * FROM users WHERE active = 1;', status: 'Success' },
      { time: '09:45:11', query: 'INSERT INTO logs (event, timestamp) VALUES ("login", NOW());', status: 'Success' },
      { time: '09:30:05', query: 'UPDATE settings SET dark_mode = 1;', status: 'Error' }
    ];

    // Generate extra dummy entries to exceed 25 (example: 30 more)
    for (let i = 4; i <= 30; i++) {
      initialDummy.push({
        time: `0${Math.floor(i/10)}:${String(i % 60).padStart(2,'0')}:00`,
        query: `SELECT ${i} FROM example_table;`,
        status: i % 3 === 0 ? 'Error' : 'Success'
      });
    }

    // Load dummy data – newest first (reverse order)
    function loadDummyHistory() {
      // We want the most recent at index 0, so we prepend in reverse.
      initialDummy.reverse().forEach(entry => historyEntries.unshift(entry));
      currentPage = 1;
      renderPage();
    }

    // Add new entry from test query
    function addHistoryEntry(query, status) {
      const now = new Date();
      const timeStr = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
      historyEntries.unshift({ time: timeStr, query, status });
      currentPage = 1;
      renderPage();
    }

    // Render current page
    function renderPage() {
      const totalPages = Math.ceil(historyEntries.length / PAGE_SIZE) || 1;
      if (currentPage > totalPages) currentPage = totalPages;
      const start = (currentPage - 1) * PAGE_SIZE;
      const end = start + PAGE_SIZE;
      const pageItems = historyEntries.slice(start, end);

      historyBody.innerHTML = '';
      if (pageItems.length === 0) {
        noHistory.classList.remove('hidden');
      } else {
        noHistory.classList.add('hidden');
        pageItems.forEach(entry => {
          const row = document.createElement('tr');
          row.className = 'hover:bg-gray-50';
          row.innerHTML = `
            <td class="px-4 py-2 text-sm text-gray-600">${entry.time}</td>
            <td class="px-4 py-2 text-sm text-gray-800 font-mono max-w-xs truncate" title="${entry.query}">${entry.query}</td>
            <td class="px-4 py-2 text-sm">
              <span class="px-2 py-1 rounded-full text-xs ${entry.status === 'Success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}">${entry.status}</span>
            </td>
            <td class="px-4 py-2 text-sm">
              <div class="flex items-center space-x-2">
                <button class="text-blue-600 hover:text-blue-800 rerun-btn" data-query="${entry.query.replace(/"/g, '&quot;')}" title="Re-run">
                  <i data-lucide="rotate-cw" class="w-4 h-4"></i>
                </button>
                <button class="text-gray-500 hover:text-blue-600 edit-btn" data-query="${entry.query.replace(/"/g, '&quot;')}" title="Edit">
                  <i data-lucide="pencil" class="w-4 h-4"></i>
                </button>
                <button class="text-gray-500 hover:text-red-600 delete-btn" title="Delete">
                  <i data-lucide="trash-2" class="w-4 h-4"></i>
                </button>
              </div>
            </td>
          `;
          historyBody.appendChild(row);
        });
      }

      // Update pagination controls
      updatePagination(totalPages);
      lucide.createIcons();
    }

    function updatePagination(totalPages) {
      pageInfo.textContent = `Showing ${historyBody.children.length} of ${historyEntries.length} entries`;

      const buildBtns = () => {
        let html = '';
        html += `<button ${currentPage === 1 ? 'disabled' : ''} class="px-3 py-1 border rounded hover:bg-gray-100 disabled:opacity-50" id="prevPage"><i data-lucide="chevron-left" class="w-4 h-4"></i></button>`;
        for (let i = 1; i <= totalPages; i++) {
          html += `<button class="px-3 py-1 border rounded ${i === currentPage ? 'bg-blue-800 text-white' : 'hover:bg-gray-100'}" data-page="${i}">${i}</button>`;
        }
        html += `<button ${currentPage === totalPages ? 'disabled' : ''} class="px-3 py-1 border rounded hover:bg-gray-100 disabled:opacity-50" id="nextPage"><i data-lucide="chevron-right" class="w-4 h-4"></i></button>`;
        return html;
      };

      paginationBtns.innerHTML = buildBtns();
      paginationTop.innerHTML = buildBtns();
      lucide.createIcons();

      // Attach events
      document.querySelectorAll('#paginationBtns button[data-page]').forEach(btn => {
        btn.addEventListener('click', (e) => {
          currentPage = parseInt(e.target.dataset.page || e.target.closest('button').dataset.page);
          renderPage();
        });
      });
      document.querySelectorAll('#paginationTop button[data-page]').forEach(btn => {
        btn.addEventListener('click', (e) => {
          currentPage = parseInt(e.target.dataset.page || e.target.closest('button').dataset.page);
          renderPage();
        });
      });

      document.getElementById('prevPage')?.addEventListener('click', () => { if (currentPage > 1) { currentPage--; renderPage(); } });
      document.getElementById('nextPage')?.addEventListener('click', () => { if (currentPage < totalPages) { currentPage++; renderPage(); } });
    }

    // ---------- Script Selection ----------
    scriptSelect.addEventListener('change', function() {
      const key = this.value;
      if (!key) return;
      if (key !== 'perf') {
        sqlEditor.value = baseScripts[key];
        this.value = '';
        return;
      }
      selectedScriptKey = 'perf';
      scriptNameLabel.textContent = 'Perf';
      paramStatusOnDate.value = '';
      paramPerfMonth.value = '';
      paramStatus.value = '';
      paramTeacherGroup.value = '';
      paramModal.classList.remove('hidden');
      this.value = '';
    });

    // ---------- Apply Parameters ----------
    applyParamsBtn.addEventListener('click', () => {
      const statusOnDate = paramStatusOnDate.value;
      const perfMonth = paramPerfMonth.value;
      const status = paramStatus.value;
      const teacherGroup = paramTeacherGroup.value;

      let whereClauses = [];
      if (statusOnDate) whereClauses.push(`i.status_on_date = '${statusOnDate}'`);
      if (perfMonth) whereClauses.push(`i.perf_month = '${perfMonth}'`);
      if (status) whereClauses.push(`i.status = '${status}'`);
      if (teacherGroup) whereClauses.push(`i.teacher_group = '${teacherGroup}'`);

      let finalQuery = baseScripts.perf;
      if (whereClauses.length > 0) {
        finalQuery += '\nWHERE ' + whereClauses.join(' AND ');
      }
      finalQuery += ';';
      sqlEditor.value = finalQuery;
      paramModal.classList.add('hidden');
    });

    cancelParamModal.addEventListener('click', () => {
      paramModal.classList.add('hidden');
      selectedScriptKey = '';
    });

    // ---------- Clear ----------
    clearBtn.addEventListener('click', () => {
      sqlEditor.value = '';
      resultsContainer.classList.add('hidden');
    });

    // ---------- Test Query ----------
    testBtn.addEventListener('click', () => {
      const query = sqlEditor.value.trim();
      if (!query) { alert('Please enter a SQL query.'); return; }
      statusMessage.classList.remove('hidden');
      testBtn.disabled = true;
      setTimeout(() => {
        statusMessage.classList.add('hidden');
        testBtn.disabled = false;
        resultsContainer.classList.remove('hidden');
        resultsContent.innerHTML = `
          <div class="flex items-center space-x-2 text-green-700 mb-2">
            <i data-lucide="check-circle" class="w-5 h-5"></i>
            <span class="font-medium">Query executed successfully.</span>
          </div>
          <p class="text-gray-500">Rows affected: ${Math.floor(Math.random() * 50) + 1}</p>
        `;
        lucide.createIcons();
        addHistoryEntry(query, 'Success');
      }, 800);
    });

    // ---------- History Row Actions ----------
    historyBody.addEventListener('click', (e) => {
      const row = e.target.closest('tr');
      if (!row) return;
      const rerunBtn = e.target.closest('.rerun-btn');
      if (rerunBtn) {
        sqlEditor.value = rerunBtn.dataset.query;
        testBtn.click();
        return;
      }
      const editBtn = e.target.closest('.edit-btn');
      if (editBtn) {
        sqlEditor.value = editBtn.dataset.query;
        sqlEditor.scrollIntoView({ behavior: 'smooth' });
        return;
      }
      const deleteBtn = e.target.closest('.delete-btn');
      if (deleteBtn) {
        const time = row.cells[0].textContent;
        const query = row.cells[1].textContent;
        historyEntries = historyEntries.filter(entry => !(entry.time === time && entry.query === query));
        if (historyBody.children.length === 0 && currentPage > 1) {
          currentPage--;
        }
        renderPage();
      }
    });

    // ---------- Export ----------
    exportBtn.addEventListener('click', () => {
      const query = sqlEditor.value.trim();
      if (!query) { alert('No query to export.'); return; }
      const blob = new Blob([query], { type: 'text/sql' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = 'query.sql';
      a.click();
      URL.revokeObjectURL(url);
    });

    // ---------- Init ----------
    loadDummyHistory();
    lucide.createIcons();
  </script>
</body>
</html>
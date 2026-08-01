<?php
/**
 * API/generate_sql.php
 * Generates final SQL by applying validated filters for detected database tables.
 * POST JSON: { script_id?, sql_code?, filters: [{table,column,operator,value,end_value?}], preview? }
 */
require_once __DIR__ . '/sql_api_auth.php';
require_once __DIR__ . '/../bridge/sql_json_storage.php';

header('Content-Type: application/json');
require_sql_api_access();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$scriptId = (string)($data['script_id'] ?? $data['file_id'] ?? '');
$sqlCode  = trim($data['sql_code'] ?? '');
$filters  = is_array($data['filters'] ?? null) ? $data['filters'] : [];

// Resolve SQL code from script or file if not provided directly
if ($sqlCode === '') {
    if ($scriptId !== '') {
        if (!preg_match('/^[a-f0-9]{32}$/', $scriptId)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid SQL script ID']);
            exit;
        }
        $script = read_sql_script($scriptId);
        if (!$script) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'SQL script not found']);
            exit;
        }
        $sqlCode = $script['sql_content'];
        $relatedName = $script['script_name'];
        $relatedEntity = 'sql_script';
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'No SQL code provided']);
        exit;
    }
} else {
    $relatedName = $data['script_name'] ?? 'Manual SQL';
    $relatedEntity = 'manual';
}

try {
    $tables = isset($script) ? ($script['tables'] ?? []) : analyse_sql_metadata($sqlCode);
    $outputs = isset($script) ? ($script['output_columns'] ?? detect_select_output_columns($sqlCode, $tables)) : detect_select_output_columns($sqlCode, $tables);
    $generatedSql = apply_sql_filters($sqlCode, $tables, $filters, $outputs);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    exit;
}

if ($scriptId !== '' && isset($script) && empty($data['preview'])) {
    $script['configuration'] = ['filters' => $filters];
    $script['last_generated_sql'] = $generatedSql;
    $script['updated_at'] = gmdate('c');
    write_sql_script($script);
}

// Log transaction + notification
if (empty($data['preview'])) {
    log_transaction('SQL_GENERATE', 'SQL generated for: ' . $relatedName, 'success', $relatedEntity, $relatedName, ['script_id' => $scriptId, 'filters' => $filters]);
    create_notification('sql_generate', 'SQL Generated', 'SQL was generated for "' . $relatedName . '".', $relatedEntity, null);
}

echo json_encode([
    'success' => true,
    'message' => 'SQL generated successfully',
    'generated_sql' => $generatedSql,
    'filters' => $filters,
]);

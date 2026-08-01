<?php
/**
 * API/generate_sql.php
 * Generates final SQL by replacing parameter placeholders with user values.
 * POST JSON: { script_id?, file_id?, sql_code?, parameters: { name: value } }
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
$params   = $data['parameters'] ?? [];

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

// Detect parameters in the SQL
$detectedParams = detect_sql_parameters($sqlCode);

// Check for missing required parameters
$missing = [];
foreach ($detectedParams as $p) {
    if (!isset($params[$p]) || trim((string)$params[$p]) === '') {
        $missing[] = $p;
    }
}
if (!empty($missing)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'Missing required parameters: ' . implode(', ', $missing),
        'missing' => $missing,
    ]);
    exit;
}

// Replace parameters
$generatedSql = replace_sql_parameters($sqlCode, $params);

// Persist the latest parameter values in the JSON record; SQL is never executed here.
if ($scriptId !== '' && isset($script)) {
    foreach ($script['parameters'] as &$parameter) {
        if (array_key_exists($parameter['name'], $params)) {
            $parameter['value'] = $params[$parameter['name']];
        }
    }
    unset($parameter);
    $script['updated_at'] = gmdate('c');
    write_sql_script($script);
}

// Log transaction + notification
log_transaction('SQL_GENERATE', 'SQL generated for: ' . $relatedName, 'success', $relatedEntity, $relatedName, ['script_id' => $scriptId]);
create_notification('sql_generate', 'SQL Generated', 'SQL was generated for "' . $relatedName . '".', $relatedEntity, null);

echo json_encode([
    'success' => true,
    'message' => 'SQL generated successfully',
    'generated_sql' => $generatedSql,
    'parameters' => $detectedParams,
]);

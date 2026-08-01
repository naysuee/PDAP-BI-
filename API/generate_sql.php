<?php
/**
 * API/generate_sql.php
 * Generates final SQL by replacing parameter placeholders with user values.
 * POST JSON: { script_id?, file_id?, sql_code?, parameters: { name: value } }
 */
require_once __DIR__ . '/../bridge/connection.php';

header('Content-Type: application/json');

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

$scriptId = (int)($data['script_id'] ?? 0);
$fileId   = (int)($data['file_id'] ?? 0);
$sqlCode  = trim($data['sql_code'] ?? '');
$params   = $data['parameters'] ?? [];

// Resolve SQL code from script or file if not provided directly
if ($sqlCode === '') {
    if ($scriptId > 0) {
        $stmt = db()->prepare('SELECT name, sql_code FROM sql_scripts WHERE id = :id');
        $stmt->execute([':id' => $scriptId]);
        $script = $stmt->fetch();
        if (!$script) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Script not found']);
            exit;
        }
        $sqlCode = $script['sql_code'];
        $relatedName = $script['name'];
        $relatedEntity = 'sql_script';
    } elseif ($fileId > 0) {
        $stmt = db()->prepare('SELECT original_name, content FROM uploaded_sql_files WHERE id = :id');
        $stmt->execute([':id' => $fileId]);
        $file = $stmt->fetch();
        if (!$file) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'File not found']);
            exit;
        }
        $sqlCode = $file['content'];
        $relatedName = $file['original_name'];
        $relatedEntity = 'uploaded_sql_file';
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

// Log transaction + notification
log_transaction('sql_generate', 'SQL generated for: ' . $relatedName, 'success', $relatedEntity, $relatedName, ['script_id' => $scriptId, 'file_id' => $fileId]);
create_notification('sql_generate', 'SQL Generated', 'SQL was generated for "' . $relatedName . '".', $relatedEntity, $scriptId ?: $fileId);

echo json_encode([
    'success' => true,
    'message' => 'SQL generated successfully',
    'generated_sql' => $generatedSql,
    'parameters' => $detectedParams,
]);
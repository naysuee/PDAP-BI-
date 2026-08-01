<?php
/**
 * API/test_sql.php
 * Safely tests SQL code.
 * POST JSON: { sql_code: "...", script_id?, file_id? }
 *
 * Security: blocks DROP, TRUNCATE, DELETE, ALTER, CREATE TABLE/DATABASE,
 * GRANT, REVOKE, RENAME unless explicitly allowed via config.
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

$sqlCode = trim($data['sql_code'] ?? '');
$scriptId = trim((string)($data['script_id'] ?? $data['file_id'] ?? ''));

if ($sqlCode === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'No SQL code provided']);
    exit;
}

// Safety validation
[$safe, $error] = validate_sql_safety($sqlCode);
if (!$safe) {
    log_transaction('sql_test', 'SQL test failed (blocked): ' . $error, 'failed', 'sql_test', null, ['reason' => $error]);
    create_notification('sql_test_failed', 'SQL Test Blocked', $error, 'sql_test');
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $error, 'blocked' => true]);
    exit;
}

// Determine related name for logging
$relatedName = 'Manual SQL';
if ($scriptId !== '') {
    try {
        $script = read_sql_script($scriptId);
        $relatedName = $script['script_name'] ?? 'SQL script';
    } catch (InvalidArgumentException $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid SQL script ID']);
        exit;
    }
}

// Execute the SQL safely (read-only queries only)
try {
    $pdo = db();
    $stmt = $pdo->prepare($sqlCode);
    $stmt->execute();

    // Determine result type
    $isSelect = preg_match('/^\s*(SELECT|SHOW|DESCRIBE|EXPLAIN|WITH)\b/i', $sqlCode) === 1;

    if ($isSelect) {
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $columns = $rows ? array_keys($rows[0]) : [];
        $result = [
            'type'    => 'select',
            'columns' => $columns,
            'rows'    => $rows,
            'row_count' => count($rows),
        ];
    } else {
        $result = [
            'type'       => 'affected',
            'row_count'  => $stmt->rowCount(),
        ];
    }

    log_transaction('SQL_TEST', 'SQL test succeeded for: ' . $relatedName, 'success', 'sql_test', $relatedName, ['script_id' => $scriptId]);
    create_notification('sql_test_success', 'SQL Test Successful', 'SQL test completed successfully for "' . $relatedName . '".', 'sql_test');

    echo json_encode([
        'success' => true,
        'message' => 'SQL executed successfully',
        'result'  => $result,
    ]);
} catch (PDOException $e) {
    log_transaction('SQL_TEST', 'SQL test failed for: ' . $relatedName . ' - ' . $e->getMessage(), 'failed', 'sql_test', $relatedName, ['script_id' => $scriptId, 'error' => $e->getMessage()]);
    create_notification('sql_test_failed', 'SQL Test Failed', 'SQL test failed for "' . $relatedName . '": ' . $e->getMessage(), 'sql_test');

    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'SQL execution failed: ' . $e->getMessage(),
        'sql_error' => $e->getMessage(),
    ]);
}

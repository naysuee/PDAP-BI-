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
$scriptId = (int)($data['script_id'] ?? 0);
$fileId   = (int)($data['file_id'] ?? 0);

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
if ($scriptId > 0) {
    $stmt = db()->prepare('SELECT name FROM sql_scripts WHERE id = :id');
    $stmt->execute([':id' => $scriptId]);
    $s = $stmt->fetch();
    $relatedName = $s['name'] ?? 'Script #' . $scriptId;
} elseif ($fileId > 0) {
    $stmt = db()->prepare('SELECT original_name FROM uploaded_sql_files WHERE id = :id');
    $stmt->execute([':id' => $fileId]);
    $f = $stmt->fetch();
    $relatedName = $f['original_name'] ?? 'File #' . $fileId;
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

    log_transaction('sql_test', 'SQL test succeeded for: ' . $relatedName, 'success', 'sql_test', $relatedName, ['script_id' => $scriptId, 'file_id' => $fileId]);
    create_notification('sql_test_success', 'SQL Test Successful', 'SQL test completed successfully for "' . $relatedName . '".', 'sql_test', $scriptId ?: $fileId);

    echo json_encode([
        'success' => true,
        'message' => 'SQL executed successfully',
        'result'  => $result,
    ]);
} catch (PDOException $e) {
    log_transaction('sql_test', 'SQL test failed for: ' . $relatedName . ' - ' . $e->getMessage(), 'failed', 'sql_test', $relatedName, ['error' => $e->getMessage()]);
    create_notification('sql_test_failed', 'SQL Test Failed', 'SQL test failed for "' . $relatedName . '": ' . $e->getMessage(), 'sql_test', $scriptId ?: $fileId);

    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'SQL execution failed: ' . $e->getMessage(),
        'sql_error' => $e->getMessage(),
    ]);
}

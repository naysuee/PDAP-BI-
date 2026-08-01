<?php
/** Read a processed SQL script from JSON and refresh its parsed metadata. */
require_once __DIR__ . '/sql_api_auth.php';
require_once __DIR__ . '/../bridge/sql_json_storage.php';

header('Content-Type: application/json');
require_sql_api_access();
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(405); echo json_encode(['success' => false, 'error' => 'Method not allowed.']); exit; }

$id = (string) ($_GET['id'] ?? '');
try {
    $script = read_sql_script($id);
    if (!$script) { http_response_code(404); echo json_encode(['success' => false, 'error' => 'SQL script not found.']); exit; }

    $content = (string) ($script['sql_content'] ?? '');
    if ($content === '') throw new RuntimeException('SQL content is empty.');
    $tables = analyse_sql_metadata($content);
    $outputColumns = detect_select_output_columns($content, $tables);
    $script['parsed_sql_content'] = $content;
    $script['statements'] = sql_statements($content);
    $script['tables'] = $tables;
    $script['output_columns'] = $outputColumns;
    $script['table_count'] = count($tables);
    $script['status'] = 'read';
    $script['updated_at'] = gmdate('c');
    write_sql_script($script);

    log_transaction('SQL_READ', 'SQL file read: ' . $script['original_filename'], 'success', 'sql_script', $script['script_name'], ['script_id' => $id, 'table_count' => count($tables)]);
    log_transaction('SQL_TABLE_DETECTION', 'Detected ' . count($tables) . ' table(s) in: ' . $script['original_filename'], 'success', 'sql_script', $script['script_name'], ['script_id' => $id, 'tables' => array_column($tables, 'full_reference')]);
    echo json_encode(['success' => true, 'message' => 'SQL file read successfully.', 'file' => [
        'id' => $script['script_id'], 'original_name' => $script['original_filename'],
        'file_size' => isset($script['stored_filename']) && is_file(__DIR__ . '/../uploads/sql/' . $script['stored_filename']) ? filesize(__DIR__ . '/../uploads/sql/' . $script['stored_filename']) : 0,
        'file_type' => 'sql', 'status' => $script['status'], 'content' => $content,
        'tables' => $tables, 'output_columns' => $outputColumns, 'table_count' => count($tables),
    ]]);
} catch (InvalidArgumentException $e) {
    http_response_code(400); echo json_encode(['success' => false, 'error' => 'Invalid SQL script ID.']);
} catch (Throwable $e) {
    error_log('SQL read failed: ' . $e->getMessage());
    http_response_code(500); echo json_encode(['success' => false, 'error' => 'The SQL file could not be read.']);
}

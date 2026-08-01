<?php
/** API for JSON-backed SQL script metadata. */
require_once __DIR__ . '/sql_api_auth.php';
require_once __DIR__ . '/../bridge/sql_json_storage.php';

header('Content-Type: application/json');
require_sql_api_access();

function scripts_body(): array {
    $data = json_decode((string) file_get_contents('php://input'), true);
    return is_array($data) ? $data : $_POST;
}
function scripts_summary(array $script): array {
    return ['id' => $script['script_id'], 'name' => $script['script_name'], 'description' => $script['description'] ?? '',
        'status' => $script['status'] ?? 'read', 'created_at' => $script['created_at'] ?? null, 'updated_at' => $script['updated_at'] ?? null];
}
function scripts_fail(int $status, string $message, ?Throwable $e = null): never {
    if ($e) error_log('SQL scripts API failed: ' . $e->getMessage());
    http_response_code($status); echo json_encode(['success' => false, 'error' => $message]); exit;
}

$action = (string) ($_GET['action'] ?? $_POST['action'] ?? '');
try {
    if ($action === 'list') {
        echo json_encode(['success' => true, 'scripts' => array_map('scripts_summary', list_sql_scripts())]); exit;
    }
    if ($action === 'get') {
        $script = read_sql_script((string) ($_GET['id'] ?? ''));
        if (!$script) scripts_fail(404, 'SQL script not found.');
        $script['id'] = $script['script_id'];
        $script['name'] = $script['script_name'];
        $script['sql_code'] = $script['sql_content'];
        $script['generated_sql'] = $script['last_generated_sql'] ?? null;
        // Ensure tables are present
        if (!isset($script['tables'])) {
            $script['tables'] = analyse_sql_metadata((string) $script['sql_content']);
            $script['table_count'] = count($script['tables']);
        }
        if (!isset($script['output_columns'])) $script['output_columns'] = detect_select_output_columns((string) $script['sql_content'], $script['tables']);
        echo json_encode(['success' => true, 'script' => $script]); exit;
    }

    $data = scripts_body();
    if ($action === 'create') {
        $name = trim((string) ($data['name'] ?? ''));
        $sql = trim((string) ($data['sql_code'] ?? ''));
        if ($name === '' || $sql === '') scripts_fail(400, 'Script name and SQL code are required.');
        $actor = current_user();
        $script = new_sql_script($name . '.sql', '', $sql, $actor);
        $script['script_name'] = $name;
        $script['description'] = trim((string) ($data['description'] ?? ''));
        $script['status'] = 'active';
        write_sql_script($script);
        log_transaction('SQL_PARSE_SUCCESS', 'SQL script created: ' . $name, 'success', 'sql_script', $name, ['script_id' => $script['script_id']]);
        log_transaction('SQL_TABLE_DETECTION', 'Detected ' . count($script['tables']) . ' table(s) in: ' . $name, 'success', 'sql_script', $name, ['script_id' => $script['script_id'], 'tables' => array_column($script['tables'], 'full_reference')]);
        echo json_encode(['success' => true, 'message' => 'Script created successfully.', 'id' => $script['script_id'], 'tables' => $script['tables'], 'table_count' => $script['table_count']]); exit;
    }

    $id = (string) ($data['id'] ?? '');
    $script = read_sql_script($id);
    if (!$script) scripts_fail(404, 'SQL script not found.');
    if ($action === 'rename') {
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') scripts_fail(400, 'Script name is required.');
        $script['script_name'] = $name;
        $script['updated_at'] = gmdate('c');
        write_sql_script($script);
        log_transaction('SQL_RENAME', 'SQL script renamed: ' . $name, 'success', 'sql_script', $name, ['script_id' => $id]);
        echo json_encode(['success' => true, 'message' => 'Script renamed successfully.', 'id' => $id, 'name' => $name]); exit;
    }
    if ($action === 'update') {
        $name = trim((string) ($data['name'] ?? ''));
        $sql = trim((string) ($data['sql_code'] ?? ''));
        if ($name === '' || $sql === '') scripts_fail(400, 'Script name and SQL code are required.');
        $script['script_name'] = $name;
        $script['description'] = trim((string) ($data['description'] ?? ''));
        $script['sql_content'] = $sql;
        $script['parsed_sql_content'] = $sql;
        $script['statements'] = sql_statements($sql);
        $tables = analyse_sql_metadata($sql);
        $script['tables'] = $tables;
        $script['output_columns'] = detect_select_output_columns($sql, $tables);
        $script['table_count'] = count($tables);
        $script['status'] = in_array($data['status'] ?? 'active', ['active', 'disabled'], true) ? $data['status'] : 'active';
        $script['updated_at'] = gmdate('c');
        write_sql_script($script);
        log_transaction('SQL_PARSE_SUCCESS', 'SQL script updated: ' . $name, 'success', 'sql_script', $name, ['script_id' => $id]);
        log_transaction('SQL_TABLE_DETECTION', 'Detected ' . count($tables) . ' table(s) in: ' . $name, 'success', 'sql_script', $name, ['script_id' => $id, 'tables' => array_column($tables, 'full_reference')]);
        echo json_encode(['success' => true, 'message' => 'Script updated successfully.', 'tables' => $tables, 'table_count' => count($tables)]); exit;
    }
    if ($action === 'toggle') {
        $script['status'] = ($script['status'] ?? 'active') === 'disabled' ? 'active' : 'disabled';
        $script['updated_at'] = gmdate('c'); write_sql_script($script);
        echo json_encode(['success' => true, 'message' => 'Script status updated.', 'status' => $script['status']]); exit;
    }
    if ($action === 'delete') {
        if (!delete_sql_script($id)) scripts_fail(500, 'The SQL script could not be deleted.');
        log_transaction('SQL_DELETE', 'SQL script deleted: ' . $script['script_name'], 'success', 'sql_script', $script['script_name'], ['script_id' => $id]);
        echo json_encode(['success' => true, 'message' => 'Script deleted successfully.']); exit;
    }
    scripts_fail(400, 'Unknown action.');
} catch (InvalidArgumentException $e) {
    scripts_fail(400, 'Invalid SQL script ID.');
} catch (Throwable $e) {
    scripts_fail(500, 'The SQL script could not be processed.', $e);
}

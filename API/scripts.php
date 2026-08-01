<?php
/**
 * API/scripts.php
 * CRUD for predefined SQL scripts.
 *
 * GET    ?action=list            - List all scripts
 * GET    ?action=get&id=ID       - Get single script
 * POST   ?action=create          - Create script (JSON body: name, description, sql_code)
 * POST   ?action=update          - Update script (JSON body: id, name, description, sql_code, status)
 * POST   ?action=delete          - Delete script (JSON body: id)
 * POST   ?action=toggle          - Toggle script status (JSON body: id)
 */
require_once __DIR__ . '/../bridge/connection.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? ($_POST['action'] ?? '');

try {
    switch ($action) {
        case 'list':
            handleList();
            break;
        case 'get':
            handleGet();
            break;
        case 'create':
            handleCreate();
            break;
        case 'update':
            handleUpdate();
            break;
        case 'delete':
            handleDelete();
            break;
        case 'toggle':
            handleToggle();
            break;
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Unknown action']);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error: ' . $e->getMessage()]);
}

function getJsonBody(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        $data = $_POST;
    }
    return $data;
}

function handleList(): void {
    $stmt = db()->query(
        'SELECT id, name, description, status, created_at, updated_at
         FROM sql_scripts
         ORDER BY name ASC'
    );
    $scripts = $stmt->fetchAll();
    echo json_encode(['success' => true, 'scripts' => $scripts]);
}

function handleGet(): void {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid script ID']);
        return;
    }
    $stmt = db()->prepare('SELECT * FROM sql_scripts WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $script = $stmt->fetch();
    if (!$script) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Script not found']);
        return;
    }
    // Decode parameters
    $script['parameters'] = json_decode($script['parameters_json'] ?? '[]', true) ?: [];
    unset($script['parameters_json']);
    echo json_encode(['success' => true, 'script' => $script]);
}

function handleCreate(): void {
    $data = getJsonBody();
    $name = trim($data['name'] ?? '');
    $description = trim($data['description'] ?? '');
    $sqlCode = trim($data['sql_code'] ?? '');

    if ($name === '' || $sqlCode === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Script name and SQL code are required']);
        return;
    }

    // Detect parameters
    $params = detect_sql_parameters($sqlCode);
    $paramsJson = array_map(function ($p) {
        return [
            'name'  => $p,
            'type'  => infer_param_type($p),
            'label' => ucwords(str_replace('_', ' ', $p)),
            'required' => true,
        ];
    }, $params);

    $user = current_user();
    $stmt = db()->prepare(
        'INSERT INTO sql_scripts (name, description, sql_code, parameters_json, status, created_by)
         VALUES (:name, :description, :sql_code, :params, :status, :created_by)'
    );
    $stmt->execute([
        ':name'        => $name,
        ':description' => $description,
        ':sql_code'    => $sqlCode,
        ':params'      => json_encode($paramsJson),
        ':status'      => 'active',
        ':created_by'  => $user['id'] ?? null,
    ]);
    $id = (int)db()->lastInsertId();

    log_transaction('script_create', 'SQL script created: ' . $name, 'success', 'sql_script', $name, ['script_id' => $id]);
    create_notification('script_create', 'SQL Script Created', 'Script "' . $name . '" was created successfully.', 'sql_script', $id);

    echo json_encode(['success' => true, 'message' => 'Script created successfully', 'id' => $id, 'parameters' => $paramsJson]);
}

function handleUpdate(): void {
    $data = getJsonBody();
    $id = (int)($data['id'] ?? 0);
    $name = trim($data['name'] ?? '');
    $description = trim($data['description'] ?? '');
    $sqlCode = trim($data['sql_code'] ?? '');
    $status = in_array($data['status'] ?? '', ['active', 'disabled']) ? $data['status'] : 'active';

    if ($id <= 0 || $name === '' || $sqlCode === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'ID, name, and SQL code are required']);
        return;
    }

    // Detect parameters
    $params = detect_sql_parameters($sqlCode);
    $paramsJson = array_map(function ($p) {
        return [
            'name'  => $p,
            'type'  => infer_param_type($p),
            'label' => ucwords(str_replace('_', ' ', $p)),
            'required' => true,
        ];
    }, $params);

    $stmt = db()->prepare(
        'UPDATE sql_scripts
         SET name = :name, description = :description, sql_code = :sql_code, parameters_json = :params, status = :status
         WHERE id = :id'
    );
    $stmt->execute([
        ':name'        => $name,
        ':description' => $description,
        ':sql_code'    => $sqlCode,
        ':params'      => json_encode($paramsJson),
        ':status'      => $status,
        ':id'          => $id,
    ]);

    log_transaction('script_edit', 'SQL script edited: ' . $name, 'success', 'sql_script', $name, ['script_id' => $id]);
    create_notification('script_edit', 'SQL Script Edited', 'Script "' . $name . '" was updated successfully.', 'sql_script', $id);

    echo json_encode(['success' => true, 'message' => 'Script updated successfully', 'parameters' => $paramsJson]);
}

function handleDelete(): void {
    $data = getJsonBody();
    $id = (int)($data['id'] ?? 0);
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid script ID']);
        return;
    }

    // Get name for logging
    $stmt = db()->prepare('SELECT name FROM sql_scripts WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $script = $stmt->fetch();
    $name = $script['name'] ?? 'Unknown';

    $del = db()->prepare('DELETE FROM sql_scripts WHERE id = :id');
    $del->execute([':id' => $id]);

    log_transaction('script_delete', 'SQL script deleted: ' . $name, 'success', 'sql_script', $name, ['script_id' => $id]);
    create_notification('script_delete', 'SQL Script Deleted', 'Script "' . $name . '" was deleted.', 'sql_script', $id);

    echo json_encode(['success' => true, 'message' => 'Script deleted successfully']);
}

function handleToggle(): void {
    $data = getJsonBody();
    $id = (int)($data['id'] ?? 0);
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid script ID']);
        return;
    }

    $stmt = db()->prepare('SELECT name, status FROM sql_scripts WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $script = $stmt->fetch();
    if (!$script) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Script not found']);
        return;
    }

    $newStatus = $script['status'] === 'active' ? 'disabled' : 'active';
    $upd = db()->prepare('UPDATE sql_scripts SET status = :status WHERE id = :id');
    $upd->execute([':status' => $newStatus, ':id' => $id]);

    log_transaction('script_toggle', 'SQL script ' . $newStatus . ': ' . $script['name'], 'success', 'sql_script', $script['name'], ['script_id' => $id]);

    echo json_encode(['success' => true, 'message' => 'Script status updated', 'status' => $newStatus]);
}
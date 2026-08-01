<?php
/**
 * API/read_sql.php
 * Reads and parses an uploaded SQL file.
 * GET ?id=FILE_ID
 */
require_once __DIR__ . '/../bridge/connection.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid file ID']);
    exit;
}

try {
    $stmt = db()->prepare('SELECT * FROM uploaded_sql_files WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $file = $stmt->fetch();

    if (!$file) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'File not found']);
        exit;
    }

    // Re-detect parameters from content
    $params = detect_sql_parameters($file['content'] ?? '');
    $paramsJson = array_map(function ($p) {
        return [
            'name'  => $p,
            'type'  => infer_param_type($p),
            'label' => ucwords(str_replace('_', ' ', $p)),
            'required' => true,
        ];
    }, $params);

    // Update status to 'read' and store parameters
    $update = db()->prepare(
        'UPDATE uploaded_sql_files SET status = :status, parameters_json = :params WHERE id = :id'
    );
    $update->execute([
        ':status' => 'read',
        ':params' => json_encode($paramsJson),
        ':id'     => $id,
    ]);

    // Log transaction + notification
    log_transaction('read', 'SQL file read: ' . $file['original_name'], 'success', 'uploaded_sql_file', $file['original_name'], ['file_id' => $id]);
    create_notification('read', 'SQL File Read', 'File "' . $file['original_name'] . '" was read and parsed successfully.', 'uploaded_sql_file', $id);

    echo json_encode([
        'success' => true,
        'message' => 'File read successfully',
        'file' => [
            'id'            => (int)$file['id'],
            'original_name' => $file['original_name'],
            'file_size'     => (int)$file['file_size'],
            'file_type'     => $file['file_type'],
            'status'        => 'read',
            'content'       => $file['content'],
            'parameters'    => $paramsJson,
        ],
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
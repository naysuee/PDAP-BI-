<?php
/**
 * API/upload_sql.php
 * Handles SQL/TXT file uploads.
 * POST multipart/form-data with file field "sql_file"
 */
require_once __DIR__ . '/../bridge/connection.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

if (empty($_FILES['sql_file'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'No file uploaded']);
    exit;
}

$file = $_FILES['sql_file'];

// Validate upload errors
if ($file['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Upload failed with error code: ' . $file['error']]);
    exit;
}

// Validate extension
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($ext, ['sql', 'txt'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Only .sql and .txt files are allowed']);
    exit;
}

// Validate size (max 10MB)
if ($file['size'] > 10 * 1024 * 1024) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'File exceeds 10MB limit']);
    exit;
}

// Read file content
$content = file_get_contents($file['tmp_name']);
if ($content === false) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to read uploaded file']);
    exit;
}

// Create uploads directory if needed
$uploadDir = __DIR__ . '/../uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Generate unique stored name
$storedName = uniqid('sql_', true) . '.' . $ext;
$filePath = $uploadDir . $storedName;

// Move file to uploads directory
if (!move_uploaded_file($file['tmp_name'], $filePath)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to store uploaded file']);
    exit;
}

// Detect parameters
$params = detect_sql_parameters($content);

// Build parameters JSON
$paramsJson = array_map(function ($p) {
    return [
        'name'  => $p,
        'type'  => infer_param_type($p),
        'label' => ucwords(str_replace('_', ' ', $p)),
        'required' => true,
    ];
}, $params);

// Insert into database
try {
    $user = current_user();
    $stmt = db()->prepare(
        'INSERT INTO uploaded_sql_files
            (original_name, stored_name, file_path, file_size, file_type, content, parameters_json, status, uploaded_by)
         VALUES
            (:original_name, :stored_name, :file_path, :file_size, :file_type, :content, :parameters_json, :status, :uploaded_by)'
    );
    $stmt->execute([
        ':original_name'  => $file['name'],
        ':stored_name'    => $storedName,
        ':file_path'      => $filePath,
        ':file_size'      => $file['size'],
        ':file_type'      => $ext,
        ':content'        => $content,
        ':parameters_json'=> json_encode($paramsJson),
        ':status'         => 'uploaded',
        ':uploaded_by'    => $user['id'] ?? null,
    ]);
    $fileId = (int)db()->lastInsertId();

    // Log transaction + notification
    log_transaction('upload', 'SQL file uploaded: ' . $file['name'], 'success', 'uploaded_sql_file', $file['name'], ['file_id' => $fileId]);
    create_notification('upload', 'SQL File Uploaded', 'File "' . $file['name'] . '" was uploaded successfully.', 'uploaded_sql_file', $fileId);

    echo json_encode([
        'success' => true,
        'message' => 'File uploaded successfully',
        'file' => [
            'id'            => $fileId,
            'original_name' => $file['name'],
            'file_size'     => $file['size'],
            'file_type'     => $ext,
            'status'        => 'uploaded',
            'parameters'    => $paramsJson,
        ],
    ]);
} catch (Throwable $e) {
    // Clean up file if DB insert failed
    if (file_exists($filePath)) unlink($filePath);
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
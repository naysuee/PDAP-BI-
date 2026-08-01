<?php
/** Secure SQL upload: validate, store the source file, then create JSON metadata. */
require_once __DIR__ . '/sql_api_auth.php';
require_once __DIR__ . '/../bridge/sql_json_storage.php';

header('Content-Type: application/json');
require_sql_api_access();

function upload_error_response(int $status, string $message, ?Throwable $exception = null): never {
    if ($exception) error_log('SQL upload failed: ' . $exception->getMessage());
    http_response_code($status);
    echo json_encode(['success' => false, 'error' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') upload_error_response(405, 'Method not allowed.');
if (!isset($_FILES['sql_file']) || !is_array($_FILES['sql_file'])) upload_error_response(400, 'Select an SQL file to upload.');

$file = $_FILES['sql_file'];
if ($file['error'] !== UPLOAD_ERR_OK) upload_error_response(400, 'The file upload did not complete. Please try again.');
if (!is_uploaded_file($file['tmp_name'])) upload_error_response(400, 'Invalid upload source.');
if ($file['size'] <= 0) upload_error_response(400, 'The uploaded file is empty.');
if ($file['size'] > 10 * 1024 * 1024) upload_error_response(400, 'The SQL file exceeds the 10 MB limit.');

$originalName = basename((string) $file['name']);
$extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
if ($extension !== 'sql') upload_error_response(400, 'Only .sql files are allowed.');

$content = file_get_contents($file['tmp_name']);
if ($content === false) upload_error_response(500, 'The uploaded SQL file could not be read.');
if (str_contains($content, "\0")) upload_error_response(400, 'The uploaded file is not valid text SQL.');

$uploadDirectory = __DIR__ . '/../uploads/sql';
if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0750, true) && !is_dir($uploadDirectory)) {
    upload_error_response(500, 'The upload storage is unavailable.');
}

$storedName = bin2hex(random_bytes(16)) . '.sql';
$storedPath = $uploadDirectory . DIRECTORY_SEPARATOR . $storedName;
if (!move_uploaded_file($file['tmp_name'], $storedPath)) upload_error_response(500, 'The SQL file could not be stored.');

try {
    $actor = current_user();
    if (!$actor) throw new RuntimeException('Authenticated user could not be resolved.');
    $script = new_sql_script($originalName, $storedName, $content, $actor);
    write_sql_script($script);

    log_transaction('SQL_UPLOAD', 'SQL file uploaded: ' . $originalName, 'success', 'sql_script', $script['script_name'], ['script_id' => $script['script_id']]);
    log_transaction('SQL_TABLE_DETECTION', 'Detected ' . count($script['tables']) . ' table(s) in: ' . $originalName, 'success', 'sql_script', $script['script_name'], ['script_id' => $script['script_id'], 'tables' => array_column($script['tables'], 'full_reference')]);

    echo json_encode(['success' => true, 'message' => 'SQL file uploaded and parsed successfully.', 'file' => [
        'id' => $script['script_id'], 'script_id' => $script['script_id'], 'original_name' => $originalName,
        'file_size' => $file['size'], 'file_type' => 'sql', 'status' => $script['status'],
        'tables' => $script['tables'], 'table_count' => $script['table_count'],
    ]]);
} catch (Throwable $e) {
    @unlink($storedPath);
    log_transaction('SQL_PARSE_FAILED', 'SQL file processing failed: ' . $originalName, 'failed', 'sql_script', $originalName);
    upload_error_response(500, 'The SQL file was uploaded but its processed data could not be saved.', $e);
}

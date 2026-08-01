<?php
/**
 * bridge/connection.php
 * Central database connection for PDAP (BI)
 * Uses MySQL via PDO with prepared statements.
 */

// ---- Database configuration ----
define('DB_HOST', 'localhost');
define('DB_NAME', 'pdap_bi');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// ---- Global PDO instance ----
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Database connection failed: ' . $e->getMessage()]);
            exit;
        }
    }
    return $pdo;
}

/**
 * Get the current user (from session) or a default system user.
 * Returns array with id + username, or null if not logged in.
 */
function current_user(): ?array {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!empty($_SESSION['user_id'])) {
        return [
            'id'       => (int)$_SESSION['user_id'],
            'username' => $_SESSION['username'] ?? 'admin',
        ];
    }
    // Fallback: default admin (id 1) for local development
    return ['id' => 1, 'username' => 'admin'];
}

/**
 * Get client IP address.
 */
function client_ip(): string {
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

/**
 * Log a transaction into transaction_history and optionally create a notification.
 */
function log_transaction(
    string $actionType,
    string $description,
    string $status = 'success',
    ?string $relatedEntity = null,
    ?string $relatedName = null,
    array $metadata = []
): void {
    try {
        $user = current_user();
        $stmt = db()->prepare(
            'INSERT INTO transaction_history
                (user_id, username, action_type, description, related_entity, related_name, status, metadata_json, ip_address)
             VALUES
                (:user_id, :username, :action_type, :description, :related_entity, :related_name, :status, :metadata, :ip)'
        );
        $stmt->execute([
            ':user_id'       => $user['id'] ?? null,
            ':username'      => $user['username'] ?? null,
            ':action_type'   => $actionType,
            ':description'   => $description,
            ':related_entity'=> $relatedEntity,
            ':related_name'  => $relatedName,
            ':status'        => $status,
            ':metadata'      => json_encode($metadata),
            ':ip'            => client_ip(),
        ]);
    } catch (Throwable $e) {
        // Never let logging break the main flow
        error_log('log_transaction failed: ' . $e->getMessage());
    }
}

/**
 * Create a notification for the current user.
 */
function create_notification(
    string $type,
    string $title,
    string $message = '',
    ?string $relatedEntity = null,
    ?int $relatedId = null
): void {
    try {
        $user = current_user();
        $stmt = db()->prepare(
            'INSERT INTO notifications (user_id, type, title, message, related_entity, related_id)
             VALUES (:user_id, :type, :title, :message, :related_entity, :related_id)'
        );
        $stmt->execute([
            ':user_id'        => $user['id'] ?? null,
            ':type'           => $type,
            ':title'          => $title,
            ':message'        => $message,
            ':related_entity' => $relatedEntity,
            ':related_id'     => $relatedId,
        ]);
    } catch (Throwable $e) {
        error_log('create_notification failed: ' . $e->getMessage());
    }
}

/**
 * Detect SQL parameters from SQL code.
 * Supports: :param_name, {{param_name}}, [param_name]
 * Returns array of unique parameter names.
 */
function detect_sql_parameters(string $sql): array {
    $params = [];
    // Pattern 1: :param_name (e.g. :status_on_date)
    preg_match_all('/:([a-zA-Z_][a-zA-Z0-9_]*)/', $sql, $m1);
    foreach ($m1[1] as $p) {
        if (!in_array($p, $params, true)) $params[] = $p;
    }
    // Pattern 2: {{param_name}}
    preg_match_all('/\{\{\s*([a-zA-Z_][a-zA-Z0-9_]*)\s*\}\}/', $sql, $m2);
    foreach ($m2[1] as $p) {
        if (!in_array($p, $params, true)) $params[] = $p;
    }
    // Pattern 3: [param_name]
    preg_match_all('/\[\s*([a-zA-Z_][a-zA-Z0-9_]*)\s*\]/', $sql, $m3);
    foreach ($m3[1] as $p) {
        if (!in_array($p, $params, true)) $params[] = $p;
    }
    return $params;
}

/**
 * Infer a parameter type from its name.
 */
function infer_param_type(string $name): string {
    $lower = strtolower($name);
    if (str_contains($lower, 'date')) return 'date';
    if (str_contains($lower, 'month')) return 'month';
    if (str_contains($lower, 'status')) return 'select';
    if (str_contains($lower, 'count') || str_contains($lower, 'num') || str_contains($lower, 'id')) return 'number';
    return 'text';
}

/**
 * Replace parameter placeholders in SQL with provided values.
 * Supports :param, {{param}}, [param]
 */
function replace_sql_parameters(string $sql, array $values): string {
    foreach ($values as $key => $val) {
        $val = (string)$val;
        // :param
        $sql = preg_replace('/:' . preg_quote($key, '/') . '\b/', $val, $sql);
        // {{param}}
        $sql = str_replace('{{' . $key . '}}', $val, $sql);
        // [param]
        $sql = str_replace('[' . $key . ']', $val, $sql);
    }
    return $sql;
}

/**
 * Validate SQL for safety. Returns [ok, error].
 * Blocks destructive operations unless explicitly allowed.
 */
function validate_sql_safety(string $sql): array {
    $blocked = [
        '/\bDROP\b/i'                => 'DROP statements are not allowed.',
        '/\bTRUNCATE\b/i'            => 'TRUNCATE statements are not allowed.',
        '/\bDELETE\s+FROM\b/i'       => 'DELETE statements are not allowed.',
        '/\bALTER\b/i'               => 'ALTER statements are not allowed.',
        '/\bCREATE\s+(TABLE|DATABASE)\b/i' => 'CREATE TABLE/DATABASE statements are not allowed.',
        '/\bGRANT\b/i'               => 'GRANT statements are not allowed.',
        '/\bREVOKE\b/i'              => 'REVOKE statements are not allowed.',
        '/\bRENAME\b/i'              => 'RENAME statements are not allowed.',
    ];
    foreach ($blocked as $pattern => $msg) {
        if (preg_match($pattern, $sql)) {
            return [false, $msg];
        }
    }
    return [true, ''];
}
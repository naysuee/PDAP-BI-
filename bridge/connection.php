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
 * Get client IP address.
 */
function client_ip(): string {
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

/**
 * Log a transaction into transaction_history and optionally create a notification.
 * The module is inferred from the related_entity when not provided.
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
        $module = $metadata['_module'] ?? ($relatedEntity ?? 'system');
        unset($metadata['_module']);

        $stmt = db()->prepare(
            'INSERT INTO transaction_history
                (user_id, username, action_type, module, description, related_entity, related_name, status, metadata_json, ip_address, user_agent)
             VALUES
                (:user_id, :username, :action_type, :module, :description, :related_entity, :related_name, :status, :metadata, :ip, :ua)'
        );
        $stmt->execute([
            ':user_id'       => $user['id'] ?? null,
            ':username'      => $user['username'] ?? null,
            ':action_type'   => $actionType,
            ':module'        => $module,
            ':description'   => $description,
            ':related_entity'=> $relatedEntity,
            ':related_name'  => $relatedName,
            ':status'        => $status,
            ':metadata'      => json_encode($metadata),
            ':ip'            => client_ip(),
            ':ua'            => $_SERVER['HTTP_USER_AGENT'] ?? null,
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

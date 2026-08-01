<?php
/**
 * API/session_settings.php
 * Session timeout settings management
 *
 * GET ?action=get
 * POST ?action=update (Super Admin only)
 * POST ?action=ping (keep session alive)
 */
require_once __DIR__ . '/../bridge/auth.php';

header('Content-Type: application/json');
auth_init();
if (!is_authenticated()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? ($_POST['action'] ?? '');

try {
    switch ($action) {
        case 'get':
            handleGet();
            break;
        case 'update':
            handleUpdate();
            break;
        case 'ping':
            handlePing();
            break;
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Unknown action']);
    }
} catch (Throwable $e) {
    error_log('Session settings API error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Session settings could not be processed.']);
}

function handleGet(): void {
    $user = current_user();
    if (!$user) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Unauthorized']);
        return;
    }

    // Get settings for user's role
    $stmt = db()->prepare('SELECT role, timeout_minutes, warning_minutes FROM session_settings WHERE role = :role');
    $stmt->execute([':role' => $user['role']]);
    $settings = $stmt->fetch();

    if (!$settings) {
        // Default settings
        $settings = [
            'role' => $user['role'],
            'timeout_minutes' => 30,
            'warning_minutes' => 5
        ];
    }

    echo json_encode(['success' => true, 'settings' => $settings]);
}

function handleUpdate(): void {
    require_permission('manage_session_settings');
    
    $data = json_decode(file_get_contents('php://input'), true);
    $role = $data['role'] ?? '';
    $timeoutMinutes = (int)($data['timeout_minutes'] ?? 30);
    $warningMinutes = (int)($data['warning_minutes'] ?? 5);

    if (!in_array($role, ['super_admin', 'admin', 'employee'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid role']);
        return;
    }

    $stmt = db()->prepare('
        INSERT INTO session_settings (role, timeout_minutes, warning_minutes)
        VALUES (:role, :timeout, :warning)
        ON DUPLICATE KEY UPDATE timeout_minutes = :update_timeout, warning_minutes = :update_warning, updated_at = NOW()
    ');
    $stmt->execute([
        ':role' => $role,
        ':timeout' => $timeoutMinutes,
        ':warning' => $warningMinutes,
        ':update_timeout' => $timeoutMinutes,
        ':update_warning' => $warningMinutes
    ]);

    log_transaction('session_settings_update', 'Session settings updated for ' . $role, 'success', 'session_settings', $role);

    echo json_encode(['success' => true, 'message' => 'Session settings updated']);
}

function handlePing(): void {
    // Update last activity in session
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['last_activity'] = time();
    echo json_encode(['success' => true]);
}

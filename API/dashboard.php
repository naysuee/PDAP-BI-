<?php
/**
 * API/dashboard.php
 * Dashboard statistics API - real data from MySQL database and JSON files.
 *
 * GET ?action=stats
 */
require_once __DIR__ . '/../bridge/auth.php';
require_once __DIR__ . '/../bridge/sql_json_storage.php';

header('Content-Type: application/json');

auth_init();
if (!is_authenticated()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}
if (!has_permission('view_dashboard')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Access denied.']);
    exit;
}

$action = $_GET['action'] ?? '';

if ($action === 'stats') {
    handleStats();
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Unknown action']);
}

function countSqlScripts(): array {
    $scripts = list_sql_scripts();
    $uploads = 0;
    $reads = 0;
    $failures = 0;
    foreach ($scripts as $script) {
        $status = $script['status'] ?? '';
        if ($status === 'uploaded') $uploads++;
        elseif ($status === 'read' || $status === 'active') $reads++;
        elseif ($status === 'failed') $failures++;
    }
    return [
        'total' => count($scripts),
        'uploads' => $uploads,
        'reads' => $reads,
        'failures' => $failures,
    ];
}

function handleStats(): void {
    $stats = [
        'total_users' => 0,
        'active_users' => 0,
        'inactive_users' => 0,
        'suspended_users' => 0,
        'total_super_admins' => 0,
        'total_admins' => 0,
        'total_employees' => 0,
        'total_transactions' => 0,
        'total_logins' => 0,
        'total_logouts' => 0,
        'total_session_timeouts' => 0,
        'total_sql_scripts' => 0,
        'total_uploads' => 0,
        'total_reads' => 0,
        'total_failures' => 0,
        'recent_activity' => [],
        'recent_logins' => [],
        'recent_notifications' => [],
    ];

    try {
        // User statistics
        $stmt = db()->query('SELECT COUNT(*) as cnt FROM users');
        $stats['total_users'] = (int)$stmt->fetch()['cnt'];

        $stmt = db()->query("SELECT COUNT(*) as cnt FROM users WHERE status = 'active'");
        $stats['active_users'] = (int)$stmt->fetch()['cnt'];

        $stmt = db()->query("SELECT COUNT(*) as cnt FROM users WHERE status = 'inactive'");
        $stats['inactive_users'] = (int)$stmt->fetch()['cnt'];

        $stmt = db()->query("SELECT COUNT(*) as cnt FROM users WHERE status = 'suspended'");
        $stats['suspended_users'] = (int)$stmt->fetch()['cnt'];

        // Role-based counts
        $stmt = db()->query("
            SELECT r.name, COUNT(ur.user_id) as cnt
            FROM roles r
            LEFT JOIN user_roles ur ON r.id = ur.role_id
            GROUP BY r.id, r.name
        ");
        foreach ($stmt->fetchAll() as $row) {
            $count = (int)$row['cnt'];
            if ($row['name'] === 'super_admin') $stats['total_super_admins'] = $count;
            elseif ($row['name'] === 'admin') $stats['total_admins'] = $count;
            elseif ($row['name'] === 'employee') $stats['total_employees'] = $count;
        }

        // Transaction statistics
        $stmt = db()->query('SELECT COUNT(*) as cnt FROM transaction_history');
        $stats['total_transactions'] = (int)$stmt->fetch()['cnt'];

        // Login statistics
        $stmt = db()->query("SELECT COUNT(*) as cnt FROM login_history WHERE action = 'LOGIN'");
        $stats['total_logins'] = (int)$stmt->fetch()['cnt'];

        $stmt = db()->query("SELECT COUNT(*) as cnt FROM login_history WHERE action = 'LOGOUT'");
        $stats['total_logouts'] = (int)$stmt->fetch()['cnt'];

        $stmt = db()->query("SELECT COUNT(*) as cnt FROM login_history WHERE action = 'SESSION_TIMEOUT'");
        $stats['total_session_timeouts'] = (int)$stmt->fetch()['cnt'];

        // SQL script statistics (from JSON files)
        $sqlStats = countSqlScripts();
        $stats['total_sql_scripts'] = $sqlStats['total'];
        $stats['total_uploads'] = $sqlStats['uploads'];
        $stats['total_reads'] = $sqlStats['reads'];
        $stats['total_failures'] = $sqlStats['failures'];

        // Recent activity (transactions)
        $stmt = db()->prepare('
            SELECT id, user_id, username, action_type, module, description, status, created_at
            FROM transaction_history
            ORDER BY created_at DESC
            LIMIT 10
        ');
        $stmt->execute();
        $stats['recent_activity'] = $stmt->fetchAll();

        // Recent logins
        $stmt = db()->prepare('
            SELECT id, user_id, username, action, status, ip_address, created_at
            FROM login_history
            ORDER BY created_at DESC
            LIMIT 10
        ');
        $stmt->execute();
        $stats['recent_logins'] = $stmt->fetchAll();

        // Recent notifications for current user
        $user = current_user();
        if ($user) {
            $stmt = db()->prepare('
                SELECT id, type, title, message, is_read, created_at
                FROM notifications
                WHERE user_id = :user_id OR user_id IS NULL
                ORDER BY created_at DESC
                LIMIT 5
            ');
            $stmt->execute([':user_id' => $user['id']]);
            $stats['recent_notifications'] = $stmt->fetchAll();
        }

    } catch (Throwable $e) {
        error_log('Dashboard stats error: ' . $e->getMessage());
    }

    echo json_encode([
        'success' => true,
        'stats' => $stats
    ]);
}
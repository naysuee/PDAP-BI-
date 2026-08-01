<?php
/**
 * API/dashboard.php
 * Dashboard statistics API
 *
 * GET ?action=stats
 */
require_once __DIR__ . '/../bridge/auth.php';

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

function handleStats(): void {
    $stats = [
        'total_users' => 0,
        'active_users' => 0,
        'inactive_users' => 0,
        'total_transactions' => 0,
        'total_logins' => 0,
        'total_logouts' => 0,
        'total_sql_scripts' => 0,
        'total_uploads' => 0,
        'total_reads' => 0,
        'total_failures' => 0,
        'recent_activity' => []
    ];
    
    try {
        // User statistics
        $stmt = db()->query('SELECT COUNT(*) as cnt FROM users');
        $stats['total_users'] = (int)$stmt->fetch()['cnt'];
        
        $stmt = db()->query('SELECT COUNT(*) as cnt FROM users WHERE status = "active"');
        $stats['active_users'] = (int)$stmt->fetch()['cnt'];
        
        $stmt = db()->query('SELECT COUNT(*) as cnt FROM users WHERE status = "inactive"');
        $stats['inactive_users'] = (int)$stmt->fetch()['cnt'];
        
        // Transaction statistics
        $stmt = db()->query('SELECT COUNT(*) as cnt FROM transaction_history');
        $stats['total_transactions'] = (int)$stmt->fetch()['cnt'];
        
        // Login statistics
        $stmt = db()->query('SELECT COUNT(*) as cnt FROM login_history WHERE action = "LOGIN"');
        $stats['total_logins'] = (int)$stmt->fetch()['cnt'];
        
        $stmt = db()->query('SELECT COUNT(*) as cnt FROM login_history WHERE action = "LOGOUT"');
        $stats['total_logouts'] = (int)$stmt->fetch()['cnt'];
        
        // SQL script statistics
        $sqlDir = __DIR__ . '/../json';
        if (is_dir($sqlDir)) {
            $scripts = glob($sqlDir . '/*.json') ?: [];
            $stats['total_sql_scripts'] = count($scripts);
            
            $uploads = 0;
            $reads = 0;
            $failures = 0;
            
            foreach ($scripts as $scriptPath) {
                try {
                    $script = json_decode(file_get_contents($scriptPath), true);
                    if (isset($script['status'])) {
                        if ($script['status'] === 'uploaded') $uploads++;
                        elseif ($script['status'] === 'read') $reads++;
                        elseif ($script['status'] === 'failed') $failures++;
                    }
                } catch (Exception $e) {
                    $failures++;
                }
            }
            
            $stats['total_uploads'] = $uploads;
            $stats['total_reads'] = $reads;
            $stats['total_failures'] = $failures;
        }
        
        // Recent activity
        $stmt = db()->prepare('
            SELECT id, username, action_type, description, status, created_at
            FROM transaction_history
            ORDER BY created_at DESC
            LIMIT 10
        ');
        $stmt->execute();
        $stats['recent_activity'] = $stmt->fetchAll();
        
    } catch (Throwable $e) {
        error_log('Dashboard stats error: ' . $e->getMessage());
    }
    
    echo json_encode([
        'success' => true,
        'stats' => $stats
    ]);
}

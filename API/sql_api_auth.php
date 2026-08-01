<?php
/** JSON API authentication and RBAC guard for SQL file operations. */
require_once __DIR__ . '/../bridge/auth.php';

function require_sql_api_access(): void {
    auth_init();
    if (!is_authenticated()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Authentication is required.']);
        exit;
    }
    $user = current_user();
    if (!$user || ($user['role'] !== 'super_admin' && !has_permission('execute_sql'))) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'You do not have permission to manage SQL scripts.']);
        exit;
    }
}

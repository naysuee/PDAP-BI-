<?php
/**
 * API/preferences.php
 * User preferences management - stored in database (user_preferences table).
 *
 * GET  ?action=get
 * POST ?action=update (JSON: { preferences: { key: value, ... } })
 */
require_once __DIR__ . '/../bridge/auth.php';

header('Content-Type: application/json');
auth_init();
if (!is_authenticated()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Authentication is required.']);
    exit;
}

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Authentication is required.']);
    exit;
}

$action = $_GET['action'] ?? ($_POST['action'] ?? '');

try {
    switch ($action) {
        case 'get':
            handleGet($user);
            break;
        case 'update':
            handleUpdate($user);
            break;
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Unknown action']);
    }
} catch (Throwable $e) {
    error_log('Preferences API error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Preferences could not be processed.']);
}

function getJsonBody(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) $data = $_POST;
    return $data;
}

function handleGet(array $user): void {
    $prefs = get_all_user_preferences((int)$user['id']);
    // Provide defaults
    $defaults = [
        'notifications_enabled' => 'true',
        'dashboard_refresh' => '30',
        'timezone' => 'Asia/Manila',
        'date_format' => 'YYYY-MM-DD',
    ];
    foreach ($defaults as $k => $v) {
        if (!isset($prefs[$k])) $prefs[$k] = $v;
    }
    echo json_encode(['success' => true, 'preferences' => $prefs]);
}

function handleUpdate(array $user): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
        return;
    }

    $data = getJsonBody();
    $preferences = $data['preferences'] ?? [];

    // Allowed preference keys
    $allowedKeys = [
        'notifications_enabled', 'dashboard_refresh',
        'timezone', 'date_format', 'system_name'
    ];

    $updated = [];
    foreach ($preferences as $key => $value) {
        if (!in_array($key, $allowedKeys, true)) continue;
        $value = (string)$value;
        // Validate notifications_enabled
        if ($key === 'notifications_enabled' && !in_array($value, ['true', 'false'], true)) continue;
        // Validate dashboard_refresh (number 5-3600)
        if ($key === 'dashboard_refresh') {
            $num = (int)$value;
            if ($num < 5 || $num > 3600) continue;
            $value = (string)$num;
        }
        set_user_preference((int)$user['id'], $key, $value);
        $updated[$key] = $value;
    }

    if (!empty($updated)) {
        log_transaction('preference_update', 'User preferences updated: ' . implode(', ', array_keys($updated)), 'success', 'preferences', $user['username'], ['updated_keys' => array_keys($updated)]);
    }

    echo json_encode(['success' => true, 'message' => 'Preferences updated successfully', 'updated' => $updated]);
}

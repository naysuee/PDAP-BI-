<?php
/**
 * API/notifications.php
 * Notification management.
 *
 * GET  ?action=list&limit=10          - List notifications for current user
 * GET  ?action=unread_count            - Get unread notification count
 * POST ?action=mark_read               - Mark notification(s) as read (JSON: id or ids[])
 * POST ?action=mark_all_read           - Mark all notifications as read
 */
require_once __DIR__ . '/../bridge/auth.php';

header('Content-Type: application/json');
auth_init();
if (!is_authenticated()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Authentication is required.']);
    exit;
}

$action = $_GET['action'] ?? ($_POST['action'] ?? '');

try {
    switch ($action) {
        case 'list':
            handleList();
            break;
        case 'unread_count':
            handleUnreadCount();
            break;
        case 'mark_read':
            handleMarkRead();
            break;
        case 'mark_all_read':
            handleMarkAllRead();
            break;
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Unknown action']);
    }
} catch (Throwable $e) {
    error_log('Notifications API error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Notifications could not be loaded.']);
}

function getJsonBody(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        $data = $_POST;
    }
    return $data;
}

function handleList(): void {
    $user = current_user();
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limit = min(max(1, (int)($_GET['limit'] ?? 10)), 50);
    $offset = ($page - 1) * $limit;
    $count = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :user_id OR user_id IS NULL');
    $count->execute([':user_id' => $user['id'] ?? 0]);
    $total = (int) $count->fetchColumn();
    $stmt = db()->prepare(
        'SELECT id, type, title, message, related_entity, related_id, is_read, created_at
         FROM notifications
         WHERE user_id = :user_id OR user_id IS NULL
         ORDER BY created_at DESC
         LIMIT :limit OFFSET :offset'
    );
    $stmt->bindValue(':user_id', $user['id'] ?? 0, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $notifications = $stmt->fetchAll();
    echo json_encode(['success' => true, 'notifications' => $notifications, 'pagination' => ['page' => $page, 'limit' => $limit, 'total' => $total, 'total_pages' => max(1, (int) ceil($total / $limit))]]);
}

function handleUnreadCount(): void {
    $user = current_user();
    $stmt = db()->prepare(
        'SELECT COUNT(*) AS cnt
         FROM notifications
         WHERE (user_id = :user_id OR user_id IS NULL) AND is_read = 0'
    );
    $stmt->execute([':user_id' => $user['id'] ?? 0]);
    $row = $stmt->fetch();
    echo json_encode(['success' => true, 'unread_count' => (int)$row['cnt']]);
}

function handleMarkRead(): void {
    $data = getJsonBody();
    $id = (int)($data['id'] ?? 0);
    $ids = $data['ids'] ?? [];

    if ($id > 0) {
        $ids = [$id];
    }
    if (empty($ids)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'No notification ID provided']);
        return;
    }

    $user = current_user();
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare(
        "UPDATE notifications SET is_read = 1
         WHERE id IN ($placeholders) AND (user_id = ? OR user_id IS NULL)"
    );
    $params = array_merge($ids, [$user['id'] ?? 0]);
    $stmt->execute($params);

    echo json_encode(['success' => true, 'message' => 'Notification(s) marked as read']);
}

function handleMarkAllRead(): void {
    $user = current_user();
    $stmt = db()->prepare(
        'UPDATE notifications SET is_read = 1
         WHERE (user_id = :user_id OR user_id IS NULL) AND is_read = 0'
    );
    $stmt->execute([':user_id' => $user['id'] ?? 0]);
    echo json_encode(['success' => true, 'message' => 'All notifications marked as read']);
}

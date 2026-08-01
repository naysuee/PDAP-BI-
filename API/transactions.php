<?php
/**
 * API/transactions.php
 * Transaction history management (Audit Logs - Transaction History).
 *
 * GET ?action=list&page=1&limit=10&search=&action_type=&status=&module=&user_id=&date_from=&date_to=&sort=created_at&order=desc
 */
require_once __DIR__ . '/../bridge/auth.php';

header('Content-Type: application/json');
auth_init();
if (!is_authenticated()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Authentication is required.']);
    exit;
}
if (!has_permission('view_transaction_history')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Access denied.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$action = $_GET['action'] ?? 'list';
if ($action !== 'list') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Unknown action']);
    exit;
}

$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = min(max(1, (int)($_GET['limit'] ?? 10)), 100);
$search = trim($_GET['search'] ?? '');
$actionType = trim($_GET['action_type'] ?? '');
$status = trim($_GET['status'] ?? '');
$module = trim($_GET['module'] ?? '');
$userId = (int)($_GET['user_id'] ?? 0);
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');
$sort  = in_array($_GET['sort'] ?? '', ['id', 'username', 'action_type', 'module', 'status', 'created_at']) ? $_GET['sort'] : 'created_at';
$order = strtolower($_GET['order'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

$offset = ($page - 1) * $limit;

$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(description LIKE :search OR username LIKE :search OR related_name LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}
if ($actionType !== '') {
    $where[] = 'action_type = :action_type';
    $params[':action_type'] = $actionType;
}
if ($status !== '') {
    $where[] = 'status = :status';
    $params[':status'] = $status;
}
if ($module !== '') {
    $where[] = 'module = :module';
    $params[':module'] = $module;
}
if ($userId > 0) {
    $where[] = 'user_id = :user_id';
    $params[':user_id'] = $userId;
}
if ($dateFrom !== '') {
    $where[] = 'DATE(created_at) >= :date_from';
    $params[':date_from'] = $dateFrom;
}
if ($dateTo !== '') {
    $where[] = 'DATE(created_at) <= :date_to';
    $params[':date_to'] = $dateTo;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Count total
$countStmt = db()->prepare("SELECT COUNT(*) AS cnt FROM transaction_history $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetch()['cnt'];

// Fetch page
$stmt = db()->prepare(
    "SELECT id, user_id, username, action_type, module, description, related_entity, related_name, status, metadata_json, ip_address, user_agent, created_at
     FROM transaction_history
     $whereSql
     ORDER BY $sort $order
     LIMIT :limit OFFSET :offset"
);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$transactions = $stmt->fetchAll();

// Decode metadata
foreach ($transactions as &$t) {
    $t['metadata'] = json_decode($t['metadata_json'] ?? '{}', true) ?: [];
    unset($t['metadata_json']);
}

// Get distinct modules for filter dropdown
$moduleStmt = db()->query("SELECT DISTINCT module FROM transaction_history WHERE module IS NOT NULL AND module != '' ORDER BY module");
$modules = array_column($moduleStmt->fetchAll(), 'module');

// Get distinct action_types for filter dropdown
$actionStmt = db()->query("SELECT DISTINCT action_type FROM transaction_history ORDER BY action_type");
$actionTypes = array_column($actionStmt->fetchAll(), 'action_type');

echo json_encode([
    'success' => true,
    'transactions' => $transactions,
    'pagination' => [
        'page'  => $page,
        'limit' => $limit,
        'total' => $total,
        'total_pages' => max(1, ceil($total / $limit)),
    ],
    'filters' => [
        'modules' => $modules,
        'action_types' => $actionTypes,
    ],
]);
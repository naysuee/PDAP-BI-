<?php
/**
 * API/users.php
 * User Management API with RBAC
 *
 * GET    ?action=list&page=1&limit=10&search=&role=&status=
 * GET    ?action=get&id=ID
 * POST   ?action=create
 * POST   ?action=update
 * POST   ?action=delete
 * POST   ?action=toggle_status
 * POST   ?action=set_roles
 * POST   ?action=set_permissions
 * GET    ?action=roles
 * GET    ?action=permissions
 * GET    ?action=login_history&user_id=ID&page=1&limit=10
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
        case 'list': handleList(); break;
        case 'get': handleGet(); break;
        case 'create': handleCreate(); break;
        case 'update': handleUpdate(); break;
        case 'delete': handleDelete(); break;
        case 'toggle_status': handleToggleStatus(); break;
        case 'set_roles': handleSetRoles(); break;
        case 'set_permissions': handleSetPermissions(); break;
        case 'roles': handleRoles(); break;
        case 'permissions': handlePermissions(); break;
        case 'login_history': handleLoginHistory(); break;
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Unknown action']);
    }
} catch (Throwable $e) {
    error_log('Users API error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'The user request could not be completed.']);
}

function getJsonBody(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) $data = $_POST;
    return $data;
}

function handleList(): void {
    require_permission('manage_users');
    
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(max(1, (int)($_GET['limit'] ?? 10)), 100);
    $search = trim($_GET['search'] ?? '');
    $status = trim($_GET['status'] ?? '');
    
    $where = [];
    $params = [];
    
    if ($search !== '') {
        $where[] = '(username LIKE :search OR email LIKE :search OR first_name LIKE :search OR last_name LIKE :search)';
        $params[':search'] = '%' . $search . '%';
    }
    if ($status !== '') {
        $where[] = 'status = :status';
        $params[':status'] = $status;
    }
    
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    
    $countStmt = db()->prepare("SELECT COUNT(*) AS cnt FROM users $whereSql");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetch()['cnt'];
    $summaryStmt = db()->query("SELECT COUNT(*) AS total_users, SUM(status = 'active') AS active_users, SUM(status = 'inactive') AS inactive_users FROM users");
    $summary = $summaryStmt->fetch() ?: [];
    
    $offset = ($page - 1) * $limit;
    $stmt = db()->prepare("
        SELECT id, first_name, last_name, username, email, profile_image, status, last_login, last_logout, created_at
        FROM users
        $whereSql
        ORDER BY created_at DESC
        LIMIT :limit OFFSET :offset
    ");
    foreach ($params as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $users = $stmt->fetchAll();
    
    // Get roles for each user
    foreach ($users as &$u) {
        $u['roles'] = get_user_roles($u['id']);
        $u['permissions'] = get_user_permissions($u['id']);
    }
    
    echo json_encode([
        'success' => true,
        'users' => $users,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => max(1, ceil($total / $limit))
        ],
        'summary' => [
            'total_users' => (int)($summary['total_users'] ?? 0),
            'active_users' => (int)($summary['active_users'] ?? 0),
            'inactive_users' => (int)($summary['inactive_users'] ?? 0),
        ]
    ]);
}

function handleGet(): void {
    require_permission('manage_users');
    
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid user ID']);
        return;
    }
    
    $stmt = db()->prepare('SELECT id, first_name, last_name, username, email, profile_image, status, last_login, last_logout FROM users WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'User not found']);
        return;
    }
    
    $user['roles'] = get_user_roles($id);
    $user['permissions'] = get_user_permissions($id);
    
    echo json_encode(['success' => true, 'user' => $user]);
}

function handleCreate(): void {
    require_permission('manage_users');
    
    $data = getJsonBody();
    $username = trim($data['username'] ?? '');
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $firstName = trim($data['first_name'] ?? '');
    $lastName = trim($data['last_name'] ?? '');
    $roles = $data['roles'] ?? ['employee'];
    $status = $data['status'] ?? 'active';
    
    if ($username === '' || $email === '' || $password === '' || $firstName === '' || $lastName === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'First name, last name, username, email, password, and role are required.']);
        return;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6 || !in_array($status, ['active', 'inactive', 'suspended'], true)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Provide a valid email, a password of at least 6 characters, and a valid account status.']);
        return;
    }
    $roles = array_values(array_unique(array_filter(array_map('intval', (array) $roles), static fn(int $id): bool => $id > 0)));
    if ($roles === []) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Select at least one valid role.']);
        return;
    }
    $roleCheck = db()->prepare('SELECT COUNT(*) AS cnt FROM roles WHERE id IN (' . implode(',', array_fill(0, count($roles), '?')) . ')');
    $roleCheck->execute($roles);
    if ((int) $roleCheck->fetch()['cnt'] !== count($roles)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'One or more selected roles are invalid.']);
        return;
    }
    
    $stmt = db()->prepare('SELECT username, email FROM users WHERE username = :username OR email = :email LIMIT 1');
    $stmt->execute([':username' => $username, ':email' => $email]);
    if ($duplicate = $stmt->fetch()) {
        http_response_code(409);
        $message = strcasecmp($duplicate['username'], $username) === 0
            ? 'That username is already in use.'
            : 'That email address is already in use.';
        echo json_encode(['success' => false, 'error' => $message]);
        return;
    }
    
    $passwordHash = hash_password($password);
    
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('
            INSERT INTO users (username, email, password_hash, first_name, last_name, status)
            VALUES (:username, :email, :password_hash, :first_name, :last_name, :status)
        ');
        $stmt->execute([
            ':username' => $username,
            ':email' => $email,
            ':password_hash' => $passwordHash,
            ':first_name' => $firstName,
            ':last_name' => $lastName,
            ':status' => $status
        ]);
        $userId = (int)$pdo->lastInsertId();
        $roleInsert = $pdo->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)');
        foreach ($roles as $roleId) {
            $roleInsert->execute([':user_id' => $userId, ':role_id' => $roleId]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    
    log_transaction('user_create', 'User created: ' . $username, 'success', 'user', $username, ['user_id' => $userId]);
    create_notification('user_create', 'User Created', 'User "' . $username . '" was created.', 'user', $userId);
    
    echo json_encode(['success' => true, 'message' => 'User created successfully', 'user_id' => $userId]);
}

function handleUpdate(): void {
    require_permission('manage_users');
    
    $data = getJsonBody();
    $id = (int)($data['id'] ?? 0);
    $username = trim($data['username'] ?? '');
    $email = trim($data['email'] ?? '');
    $firstName = trim($data['first_name'] ?? '');
    $lastName = trim($data['last_name'] ?? '');
    $status = $data['status'] ?? '';
    $password = $data['password'] ?? '';
    $roles = $data['roles'] ?? [];
    
    if ($id <= 0 || $username === '' || $email === '' || $status === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'ID, username, email, and status are required']);
        return;
    }
    
    $stmt = db()->prepare('SELECT id FROM users WHERE (username = :username OR email = :email) AND id != :id');
    $stmt->execute([':username' => $username, ':email' => $email, ':id' => $id]);
    if ($stmt->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Username or email already exists']);
        return;
    }
    
    $sql = 'UPDATE users SET username = :username, email = :email, first_name = :first_name, last_name = :last_name, status = :status';
    $params = [
        ':username' => $username,
        ':email' => $email,
        ':first_name' => $firstName,
        ':last_name' => $lastName,
        ':status' => $status,
        ':id' => $id
    ];
    
    if ($password !== '') {
        $sql .= ', password_hash = :password_hash';
        $params[':password_hash'] = hash_password($password);
    }
    
    $sql .= ' WHERE id = :id';
    
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    
    // Update roles
    if (!empty($roles)) {
        $stmt = db()->prepare('DELETE FROM user_roles WHERE user_id = :user_id');
        $stmt->execute([':user_id' => $id]);
        foreach ($roles as $roleId) {
            $stmt = db()->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)');
            $stmt->execute([':user_id' => $id, ':role_id' => (int)$roleId]);
        }
    }
    
    log_transaction('user_edit', 'User updated: ' . $username, 'success', 'user', $username, ['user_id' => $id]);
    create_notification('user_edit', 'User Updated', 'User "' . $username . '" was updated.', 'user', $id);
    
    echo json_encode(['success' => true, 'message' => 'User updated successfully']);
}

function handleDelete(): void {
    require_permission('manage_users');
    
    $data = getJsonBody();
    $id = (int)($data['id'] ?? 0);
    
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid user ID']);
        return;
    }
    
    $stmt = db()->prepare('SELECT username FROM users WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $user = $stmt->fetch();
    $username = $user['username'] ?? 'Unknown';
    
    $stmt = db()->prepare('DELETE FROM users WHERE id = :id');
    $stmt->execute([':id' => $id]);
    
    log_transaction('user_delete', 'User deleted: ' . $username, 'success', 'user', $username, ['user_id' => $id]);
    create_notification('user_delete', 'User Deleted', 'User "' . $username . '" was deleted.', 'user', $id);
    
    echo json_encode(['success' => true, 'message' => 'User deleted successfully']);
}

function handleToggleStatus(): void {
    require_permission('manage_users');
    
    $data = getJsonBody();
    $id = (int)($data['id'] ?? 0);
    
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid user ID']);
        return;
    }
    
    $stmt = db()->prepare('SELECT username, status FROM users WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'User not found']);
        return;
    }
    
    $newStatus = $user['status'] === 'active' ? 'inactive' : 'active';
    $stmt = db()->prepare('UPDATE users SET status = :status WHERE id = :id');
    $stmt->execute([':status' => $newStatus, ':id' => $id]);
    
    log_transaction('user_status_change', 'User status changed to ' . $newStatus . ': ' . $user['username'], 'success', 'user', $user['username'], ['user_id' => $id]);
    
    echo json_encode(['success' => true, 'message' => 'User status updated', 'status' => $newStatus]);
}

function handleSetRoles(): void {
    require_permission('manage_roles');
    
    $data = getJsonBody();
    $userId = (int)($data['user_id'] ?? 0);
    $roles = $data['roles'] ?? [];
    
    if ($userId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid user ID']);
        return;
    }
    
    $stmt = db()->prepare('DELETE FROM user_roles WHERE user_id = :user_id');
    $stmt->execute([':user_id' => $userId]);
    
    foreach ($roles as $roleId) {
        $stmt = db()->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)');
        $stmt->execute([':user_id' => $userId, ':role_id' => (int)$roleId]);
    }
    
    log_transaction('user_roles_change', 'User roles updated', 'success', 'user', null, ['user_id' => $userId]);
    
    echo json_encode(['success' => true, 'message' => 'Roles updated successfully']);
}

function handleSetPermissions(): void {
    require_permission('manage_roles');
    
    $data = getJsonBody();
    $userId = (int)($data['user_id'] ?? 0);
    $permissions = $data['permissions'] ?? [];
    
    if ($userId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid user ID']);
        return;
    }
    
    $stmt = db()->prepare('DELETE FROM user_permissions WHERE user_id = :user_id');
    $stmt->execute([':user_id' => $userId]);
    
    foreach ($permissions as $permId) {
        $stmt = db()->prepare('INSERT INTO user_permissions (user_id, permission_id, granted) VALUES (:user_id, :permission_id, 1)');
        $stmt->execute([':user_id' => $userId, ':permission_id' => (int)$permId]);
    }
    
    log_transaction('user_permissions_change', 'User permissions updated', 'success', 'user', null, ['user_id' => $userId]);
    
    echo json_encode(['success' => true, 'message' => 'Permissions updated successfully']);
}

function handleRoles(): void {
    require_permission('manage_roles');
    
    $stmt = db()->query('SELECT id, name, description, is_system FROM roles ORDER BY name');
    $roles = $stmt->fetchAll();
    
    echo json_encode(['success' => true, 'roles' => $roles]);
}

function handlePermissions(): void {
    require_permission('manage_roles');
    
    $stmt = db()->query('SELECT id, name, module, description FROM permissions ORDER BY module, name');
    $permissions = $stmt->fetchAll();
    
    echo json_encode(['success' => true, 'permissions' => $permissions]);
}

function handleLoginHistory(): void {
    require_permission('view_login_history');
    
    $userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(max(1, (int)($_GET['limit'] ?? 10)), 100);
    $search = trim($_GET['search'] ?? '');
    $actionType = trim($_GET['action_type'] ?? '');
    $status = trim($_GET['status'] ?? '');
    $dateFrom = trim($_GET['date_from'] ?? '');
    $dateTo = trim($_GET['date_to'] ?? '');
    
    $where = [];
    $params = [];
    
    if ($userId > 0) {
        $where[] = 'user_id = :user_id';
        $params[':user_id'] = $userId;
    }
    if ($search !== '') {
        $where[] = 'username LIKE :search';
        $params[':search'] = '%' . $search . '%';
    }
    if ($actionType !== '') {
        $where[] = 'action = :action_type';
        $params[':action_type'] = $actionType;
    }
    if ($status !== '') {
        $where[] = 'status = :status';
        $params[':status'] = $status;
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
    
    $countStmt = db()->prepare("SELECT COUNT(*) AS cnt FROM login_history $whereSql");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetch()['cnt'];
    
    $offset = ($page - 1) * $limit;
    $stmt = db()->prepare("
        SELECT id, user_id, username, action, ip_address, user_agent, status, created_at
        FROM login_history
        $whereSql
        ORDER BY created_at DESC
        LIMIT :limit OFFSET :offset
    ");
    foreach ($params as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $history = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'history' => $history,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => max(1, ceil($total / $limit))
        ]
    ]);
}

function get_user_roles(int $userId): array {
    $stmt = db()->prepare('SELECT role_id FROM user_roles WHERE user_id = :user_id');
    $stmt->execute([':user_id' => $userId]);
    return array_column($stmt->fetchAll(), 'role_id');
}

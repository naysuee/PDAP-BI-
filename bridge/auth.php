<?php
/**
 * bridge/auth.php
 * Authentication, RBAC, and session management for PDAP (BI)
 */

require_once __DIR__ . '/connection.php';

// ---- Session Configuration ----
const SESSION_COOKIE_NAME = 'pdap_bi_session';
const REMEMBER_COOKIE_NAME = 'pdap_bi_remember';
const CSRF_TOKEN_NAME = 'pdap_bi_csrf';

// ---- Initialize Session ----
function init_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_samesite', 'Strict');
        session_name(SESSION_COOKIE_NAME);
        session_start();
    }
}

// ---- CSRF Token ----
function csrf_token(): string {
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function verify_csrf(string $token): bool {
    return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

// ---- Password Helpers ----
function hash_password(string $password): string {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verify_password(string $password, string $hash): bool {
    return password_verify($password, $hash);
}

// ---- Get Current User ----
function current_user(): ?array {
    init_session();
    if (!empty($_SESSION['user_id'])) {
        // Get available columns to support both old and new schemas
        $stmt = db()->prepare('SHOW COLUMNS FROM users');
        $stmt->execute();
        $columns = array_column($stmt->fetchAll(), 'Field');
        
        // Build query based on available columns
        $select = ['id', 'username', 'email', 'status'];
        if (in_array('first_name', $columns)) $select[] = 'first_name';
        if (in_array('last_name', $columns)) $select[] = 'last_name';
        if (in_array('profile_image', $columns)) $select[] = 'profile_image';
        if (in_array('two_factor_enabled', $columns)) $select[] = 'two_factor_enabled';
        if (in_array('last_login', $columns)) $select[] = 'last_login';
        if (in_array('last_logout', $columns)) $select[] = 'last_logout';
        if (in_array('full_name', $columns)) $select[] = 'full_name';
        
        $sql = 'SELECT ' . implode(', ', $select) . ' FROM users WHERE id = :id';
        $stmt = db()->prepare($sql);
        $stmt->execute([':id' => $_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Roles are assigned through the roles + user_roles tables.
            $user['role'] = get_user_primary_role($user['id']);
        }
        return $user ?: null;
    }
    return null;
}

// ---- Get User Primary Role ----
function get_user_primary_role(int $userId): string {
    $stmt = db()->prepare("
        SELECT r.name FROM roles r
        INNER JOIN user_roles ur ON r.id = ur.role_id
        WHERE ur.user_id = :user_id
        ORDER BY FIELD(LOWER(REPLACE(r.name, ' ', '_')), 'super_admin', 'admin', 'employee'), r.id
        LIMIT 1
    ");
    $stmt->execute([':user_id' => $userId]);
    $role = $stmt->fetch();
    return $role ? strtolower(str_replace(' ', '_', $role['name'])) : 'employee';
}

// ---- Check if Authenticated ----
function is_authenticated(): bool {
    return current_user() !== null;
}

// ---- Require Authentication ----
function require_auth(): void {
    if (!is_authenticated()) {
        redirect_to_login();
    }
}

// ---- Redirect to Login ----
function redirect_to_login(): void {
    init_session();
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '/index.php';
    header('Location: /PDAP-BI/login.php');
    exit;
}

// ---- Get User Permissions ----
function get_user_permissions(int $userId): array {
    $perms = [];
    
    // Get role-based permissions
    $stmt = db()->prepare('
        SELECT DISTINCT p.name, p.module
        FROM permissions p
        INNER JOIN role_permissions rp ON p.id = rp.permission_id
        INNER JOIN user_roles ur ON ur.role_id = rp.role_id
        WHERE ur.user_id = :user_id
        UNION
        SELECT DISTINCT p.name, p.module
        FROM permissions p
        INNER JOIN user_permissions up ON p.id = up.permission_id
        WHERE up.user_id = :permission_user_id AND up.granted = 1
    ');
    $stmt->execute([
        ':user_id' => $userId,
        ':permission_user_id' => $userId,
    ]);
    foreach ($stmt->fetchAll() as $row) {
        $perms[] = $row['name'];
    }
    
    return array_unique($perms);
}

// ---- Check Permission ----
function has_permission(string $permission): bool {
    $user = current_user();
    if (!$user) return false;
    
    // Super Admin has all permissions
    if ($user['role'] === 'super_admin') return true;
    
    $perms = get_user_permissions($user['id']);
    return in_array($permission, $perms, true);
}

// ---- Require Permission ----
function require_permission(string $permission): void {
    if (!has_permission($permission)) {
        http_response_code(403);
        echo 'Access denied. Insufficient permissions.';
        exit;
    }
}

// ---- Login ----
function login(string $username, string $password, bool $remember = false): array {
    init_session();
    
    // Find user - build query based on available columns
    $stmt = db()->prepare('SHOW COLUMNS FROM users');
    $stmt->execute();
    $columns = array_column($stmt->fetchAll(), 'Field');
    
    $select = ['id', 'username', 'email', 'password_hash', 'status'];
    if (in_array('first_name', $columns)) $select[] = 'first_name';
    if (in_array('last_name', $columns)) $select[] = 'last_name';
    
    $sql = 'SELECT ' . implode(', ', $select) . ' FROM users WHERE username = :username OR email = :email';
    $stmt = db()->prepare($sql);
    $stmt->execute([
        ':username' => $username,
        ':email' => $username
    ]);
    $user = $stmt->fetch();
    
    if (!$user) {
        log_login_attempt(null, $username, 'LOGIN_FAILED', 'failed', 'User not found');
        return ['success' => false, 'error' => 'Invalid credentials. Please run setup.php first or check database.'];
    }
    
    if ($user['status'] !== 'active') {
        log_login_attempt($user['id'], $user['username'], 'LOGIN_FAILED', 'failed', 'Account inactive');
        return ['success' => false, 'error' => 'Account is inactive'];
    }
    
    // Debug: check if password hash exists
    if (empty($user['password_hash'])) {
        log_login_attempt($user['id'], $user['username'], 'LOGIN_FAILED', 'failed', 'No password hash');
        return ['success' => false, 'error' => 'Invalid credentials. User password not set.'];
    }
    
    if (!verify_password($password, $user['password_hash'])) {
        log_login_attempt($user['id'], $user['username'], 'LOGIN_FAILED', 'failed', 'Wrong password');
        return ['success' => false, 'error' => 'Invalid credentials. Password mismatch.'];
    }
    
    // Check 2FA if enabled
    $stmt2 = db()->prepare('SELECT is_enabled FROM two_factor_auth WHERE user_id = :user_id');
    $stmt2->execute([':user_id' => $user['id']]);
    $twoFa = $stmt2->fetch();
    
    if ($twoFa && $twoFa['is_enabled']) {
        $_SESSION['2fa_user_id'] = $user['id'];
        return ['success' => true, 'requires_2fa' => true];
    }
    
    // Complete login
    complete_login($user, $remember);
    
    return ['success' => true];
}

// ---- Complete Login ----
function complete_login(array $user, bool $remember = false): void {
    init_session();
    
    session_regenerate_id(true);
    
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = get_user_primary_role($user['id']);
    $_SESSION['login_time'] = time();
    $_SESSION['last_activity'] = time();
    
    // Update last login
    $stmt = db()->prepare('UPDATE users SET last_login = NOW() WHERE id = :id');
    $stmt->execute([':id' => $user['id']]);
    
    // Log login
    log_login_attempt($user['id'], $user['username'], 'LOGIN', 'success');
    
    // Remember me token
    if ($remember) {
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $expires = date('Y-m-d H:i:s', time() + 30 * 24 * 60 * 60);
        
        $stmt = db()->prepare('INSERT INTO remember_tokens (user_id, token_hash, expires_at) VALUES (:user_id, :token_hash, :expires_at)');
        $stmt->execute([
            ':user_id' => $user['id'],
            ':token_hash' => $tokenHash,
            ':expires_at' => $expires
        ]);
        
        setcookie(REMEMBER_COOKIE_NAME, $user['id'] . ':' . $token, [
            'expires' => time() + 30 * 24 * 60 * 60,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Strict'
        ]);
    }
}

// ---- Logout ----
function logout(): void {
    init_session();
    $user = current_user();
    
    if ($user) {
        $stmt = db()->prepare('UPDATE users SET last_logout = NOW() WHERE id = :id');
        $stmt->execute([':id' => $user['id']]);
        
        log_login_attempt($user['id'], $user['username'], 'LOGOUT', 'success');
        log_transaction('LOGOUT', 'User logged out', 'success', 'user', $user['username']);
    }
    
    $_SESSION = [];
    
    if (isset($_COOKIE[REMEMBER_COOKIE_NAME])) {
        setcookie(REMEMBER_COOKIE_NAME, '', time() - 3600, '/');
    }
    
    session_destroy();
}

// ---- Log Login Attempt ----
function log_login_attempt(?int $userId, ?string $username, string $action, string $status, ?string $reason = null): void {
    try {
        $stmt = db()->prepare('
            INSERT INTO login_history (user_id, username, action, ip_address, user_agent, status)
            VALUES (:user_id, :username, :action, :ip, :ua, :status)
        ');
        $stmt->execute([
            ':user_id' => $userId,
            ':username' => $username,
            ':action' => $action,
            ':ip' => client_ip(),
            ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            ':status' => $status
        ]);
    } catch (Throwable $e) {
        error_log('log_login_attempt failed: ' . $e->getMessage());
    }
}

// ---- Check Session Timeout ----
function check_session_timeout(): void {
    if (!is_authenticated()) return;
    
    $user = current_user();
    if (!$user) return;
    
    $role = $user['role'] ?? 'employee';
    $stmt = db()->prepare('SELECT timeout_minutes, warning_minutes FROM session_settings WHERE role = :role');
    $stmt->execute([':role' => $role]);
    $settings = $stmt->fetch();
    
    if (!$settings) return;
    
    $timeout = (int)($settings['timeout_minutes'] ?? 30) * 60;
    $warning = (int)($settings['warning_minutes'] ?? 5) * 60;
    $lastActivity = $_SESSION['last_activity'] ?? time();
    $elapsed = time() - $lastActivity;
    
    if ($elapsed > $timeout) {
        log_login_attempt($user['id'], $user['username'], 'SESSION_TIMEOUT', 'success');
        logout();
        redirect_to_login();
    }
    
    $_SESSION['last_activity'] = time();
    
    if ($elapsed > ($timeout - $warning)) {
        $_SESSION['session_warning'] = true;
        $_SESSION['session_timeout_at'] = $lastActivity + $timeout;
    }
}

// ---- Auto-login with Remember Me ----
function auto_login_with_remember(): void {
    if (is_authenticated()) return;
    
    if (empty($_COOKIE[REMEMBER_COOKIE_NAME])) return;
    
    list($userId, $token) = explode(':', $_COOKIE[REMEMBER_COOKIE_NAME]);
    $userId = (int)$userId;
    
    if ($userId <= 0) return;
    
    $tokenHash = hash('sha256', $token);
    
    // Build query based on available columns
    $stmt = db()->prepare('SHOW COLUMNS FROM users');
    $stmt->execute();
    $columns = array_column($stmt->fetchAll(), 'Field');
    
    $select = ['u.id', 'u.username', 'u.email', 'u.status'];
    if (in_array('first_name', $columns)) $select[] = 'u.first_name';
    if (in_array('last_name', $columns)) $select[] = 'u.last_name';
    
    $sql = '
        SELECT ' . implode(', ', $select) . '
        FROM remember_tokens rt
        INNER JOIN users u ON u.id = rt.user_id
        WHERE rt.user_id = :user_id AND rt.token_hash = :token_hash AND rt.expires_at > NOW()
    ';
    $stmt = db()->prepare($sql);
    $stmt->execute([
        ':user_id' => $userId,
        ':token_hash' => $tokenHash
    ]);
    $user = $stmt->fetch();
    
    if ($user && $user['status'] === 'active') {
        $user['role'] = get_user_primary_role($user['id']);
        complete_login($user, false);
    } else {
        $stmt = db()->prepare('DELETE FROM remember_tokens WHERE user_id = :user_id');
        $stmt->execute([':user_id' => $userId]);
        setcookie(REMEMBER_COOKIE_NAME, '', time() - 3600, '/');
    }
}

// ---- Generate Password Reset Token ----
function generate_password_reset_token(int $userId): string {
    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', time() + 3600);
    
    $stmt = db()->prepare('INSERT INTO password_reset_tokens (user_id, token, expires_at) VALUES (:user_id, :token, :expires_at)');
    $stmt->execute([
        ':user_id' => $userId,
        ':token' => $token,
        ':expires_at' => $expires
    ]);
    
    return $token;
}

// ---- Verify Password Reset Token ----
function verify_password_reset_token(string $token): ?int {
    $stmt = db()->prepare('
        SELECT user_id FROM password_reset_tokens
        WHERE token = :token AND expires_at > NOW() AND used = 0
    ');
    $stmt->execute([':token' => $token]);
    $row = $stmt->fetch();
    
    return $row ? (int)$row['user_id'] : null;
}

// ---- Mark Password Reset Token as Used ----
function mark_reset_token_used(string $token): void {
    $stmt = db()->prepare('UPDATE password_reset_tokens SET used = 1 WHERE token = :token');
    $stmt->execute([':token' => $token]);
}

// ---- Get UI Setting ----
function get_ui_setting(string $key, string $default = ''): string {
    static $cache = null;
    if ($cache === null) {
        $stmt = db()->query('SELECT setting_key, setting_value FROM system_ui_settings');
        $cache = [];
        foreach ($stmt->fetchAll() as $row) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
    }
    return $cache[$key] ?? $default;
}

// ---- Set UI Setting ----
function set_ui_setting(string $key, string $value, ?int $updatedBy = null): void {
    $stmt = db()->prepare('
        INSERT INTO system_ui_settings (setting_key, setting_value, updated_by)
        VALUES (:key, :value, :updated_by)
        ON DUPLICATE KEY UPDATE setting_value = :value, updated_by = :updated_by, updated_at = NOW()
    ');
    $stmt->execute([
        ':key' => $key,
        ':value' => $value,
        ':updated_by' => $updatedBy
    ]);
}

// ---- Get All UI Settings ----
function get_all_ui_settings(): array {
    static $cache = null;
    if ($cache === null) {
        $stmt = db()->query('SELECT setting_key, setting_value FROM system_ui_settings');
        $cache = [];
        foreach ($stmt->fetchAll() as $row) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
    }
    return $cache;
}

// ---- Get User Preference ----
function get_user_preference(int $userId, string $key, string $default = ''): string {
    static $cache = [];
    $cacheKey = $userId . ':' . $key;
    if (array_key_exists($cacheKey, $cache)) {
        return $cache[$cacheKey];
    }
    try {
        $stmt = db()->prepare('SELECT preference_value FROM user_preferences WHERE user_id = :user_id AND preference_key = :key');
        $stmt->execute([':user_id' => $userId, ':key' => $key]);
        $row = $stmt->fetch();
        $value = $row ? (string)$row['preference_value'] : $default;
        $cache[$cacheKey] = $value;
        return $value;
    } catch (Throwable $e) {
        return $default;
    }
}

// ---- Get All User Preferences ----
function get_all_user_preferences(int $userId): array {
    try {
        $stmt = db()->prepare('SELECT preference_key, preference_value FROM user_preferences WHERE user_id = :user_id');
        $stmt->execute([':user_id' => $userId]);
        $prefs = [];
        foreach ($stmt->fetchAll() as $row) {
            $prefs[$row['preference_key']] = $row['preference_value'];
        }
        return $prefs;
    } catch (Throwable $e) {
        return [];
    }
}

// ---- Set User Preference ----
function set_user_preference(int $userId, string $key, string $value): void {
    $stmt = db()->prepare('
        INSERT INTO user_preferences (user_id, preference_key, preference_value)
        VALUES (:user_id, :key, :value)
        ON DUPLICATE KEY UPDATE preference_value = :value, updated_at = NOW()
    ');
    $stmt->execute([
        ':user_id' => $userId,
        ':key' => $key,
        ':value' => $value
    ]);
}

// ---- Initialize on every request ----
function auth_init(): void {
    init_session();
    auto_login_with_remember();
    check_session_timeout();
}

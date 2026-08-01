<?php
/**
 * setup.php
 * One-time setup script to initialize the database with default admin user
 * 
 * Access this file once at: http://localhost/PDAP-BI/setup.php
 * DELETE THIS FILE AFTER SETUP for security
 */

require_once __DIR__ . '/bridge/auth.php';

// Prevent direct access after setup
if (file_exists(__DIR__ . '/setup.lock')) {
    die('Setup already completed. Delete setup.lock to run again.');
}

$errors = [];
$success = false;

// Run setup
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Create default roles
        $roles = [
            ['super_admin', 'Super Administrator with full access'],
            ['admin', 'Administrator with limited access'],
            ['employee', 'Regular employee with basic access']
        ];
        
        foreach ($roles as $role) {
            $stmt = db()->prepare('INSERT IGNORE INTO roles (name, description, is_system) VALUES (:name, :description, 1)');
            $stmt->execute([':name' => $role[0], ':description' => $role[1]]);
        }
        
        // Get role IDs
        $stmt = db()->query('SELECT id, name FROM roles');
        $roleMap = [];
        foreach ($stmt->fetchAll() as $r) {
            $roleMap[$r['name']] = $r['id'];
        }
        
        // Create default admin user
        $username = 'admin';
        $email = 'admin@example.com';
        $password = 'admin123';
        $passwordHash = hash_password($password);
        
        $stmt = db()->prepare('INSERT IGNORE INTO users (username, email, password_hash, first_name, last_name, status) VALUES (:username, :email, :password_hash, :first_name, :last_name, "active")');
        $stmt->execute([
            ':username' => $username,
            ':email' => $email,
            ':password_hash' => $passwordHash,
            ':first_name' => 'System',
            ':last_name' => 'Administrator'
        ]);
        
        $userId = (int)db()->lastInsertId();
        
        // Assign super_admin role
        if (isset($roleMap['super_admin'])) {
            $stmt = db()->prepare('INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)');
            $stmt->execute([':user_id' => $userId, ':role_id' => $roleMap['super_admin']]);
        }
        
        // Create default permissions
        $permissions = [
            ['manage_users', 'users', 'Create, edit, delete users'],
            ['manage_roles', 'users', 'Manage roles and permissions'],
            ['view_dashboard', 'dashboard', 'View dashboard'],
            ['view_login_history', 'audit', 'View login/logout history'],
            ['view_transaction_history', 'audit', 'View transaction history'],
            ['export_data', 'audit', 'Export data to PDF'],
            ['manage_ui_customization', 'settings', 'Customize UI colors'],
            ['manage_session_settings', 'settings', 'Configure session timeouts'],
            ['upload_sql', 'data', 'Upload SQL files'],
            ['execute_sql', 'data', 'Execute SQL queries'],
            ['view_profile', 'profile', 'View own profile'],
            ['edit_profile', 'profile', 'Edit own profile'],
        ];
        
        foreach ($permissions as $perm) {
            $stmt = db()->prepare('INSERT IGNORE INTO permissions (name, module, description) VALUES (:name, :module, :description)');
            $stmt->execute([':name' => $perm[0], ':module' => $perm[1], ':description' => $perm[2]]);
        }
        
        // Get permission IDs
        $stmt = db()->query('SELECT id, name FROM permissions');
        $permMap = [];
        foreach ($stmt->fetchAll() as $p) {
            $permMap[$p['name']] = $p['id'];
        }
        
        // Assign all permissions to super_admin role
        if (isset($roleMap['super_admin'])) {
            foreach ($permMap as $permId) {
                $stmt = db()->prepare('INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (:role_id, :perm_id)');
                $stmt->execute([':role_id' => $roleMap['super_admin'], ':perm_id' => $permId]);
            }
        }
        
        // Create default session settings
        $sessionSettings = [
            ['super_admin', 60, 10],
            ['admin', 30, 5],
            ['employee', 30, 5]
        ];
        
        foreach ($sessionSettings as $setting) {
            $stmt = db()->prepare('INSERT IGNORE INTO session_settings (role, timeout_minutes, warning_minutes) VALUES (:role, :timeout, :warning)');
            $stmt->execute([':role' => $setting[0], ':timeout' => $setting[1], ':warning' => $setting[2]]);
        }
        
        // Create lock file
        file_put_contents(__DIR__ . '/setup.lock', date('Y-m-d H:i:s'));
        
        $success = true;
    } catch (Exception $e) {
        $errors[] = 'Setup failed: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>System Setup - DataPrep</title>
  <?php include __DIR__ . '/components/theme-init.php'; ?>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen flex items-center justify-center bg-gray-100">
  <div class="max-w-md w-full bg-white rounded-lg shadow-lg p-8">
    <h1 class="text-2xl font-bold text-gray-900 mb-6 text-center">System Setup</h1>
    
    <?php if ($success): ?>
      <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded">
        <p class="font-semibold">Setup completed successfully!</p>
        <p class="text-sm mt-2">Default credentials:</p>
        <p class="text-sm"><strong>Username:</strong> admin</p>
        <p class="text-sm"><strong>Password:</strong> admin123</p>
        <p class="text-sm mt-2 text-red-600 font-semibold">IMPORTANT: Delete setup.php after first login!</p>
        <a href="login.php" class="inline-block mt-4 bg-blue-800 text-white px-4 py-2 rounded hover:bg-blue-700">Go to Login</a>
      </div>
    <?php else: ?>
      <?php if (!empty($errors)): ?>
        <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded">
          <?php foreach ($errors as $error): ?>
            <p><?= htmlspecialchars($error) ?></p>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      
      <div class="mb-4 p-4 bg-yellow-100 border border-yellow-400 text-yellow-700 rounded">
        <p class="font-semibold">This will create:</p>
        <ul class="list-disc list-inside text-sm mt-2">
          <li>Default roles (Super Admin, Admin, Employee)</li>
          <li>Default admin user (admin / admin123)</li>
          <li>Default permissions</li>
          <li>Default session settings</li>
        </ul>
      </div>
      
      <form method="POST" action="">
        <button type="submit" class="w-full bg-blue-800 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Run Setup</button>
      </form>
    <?php endif; ?>
  </div>
</body>
</html>

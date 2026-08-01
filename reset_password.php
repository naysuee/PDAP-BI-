<?php
/**
 * reset_password.php
 * Password reset page
 */
require_once __DIR__ . '/bridge/auth.php';

// If already authenticated, redirect to dashboard
if (is_authenticated()) {
    header('Location: /PDAP-BI/index.php');
    exit;
}

$token = $_GET['token'] ?? '';
$error = '';
$success = '';

if ($token) {
    $userId = verify_password_reset_token($token);
    
    if ($userId) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
            $password = $_POST['password'];
            $confirmPassword = $_POST['confirm_password'];
            
            if ($password !== $confirmPassword) {
                $error = 'Passwords do not match';
            } elseif (strlen($password) < 6) {
                $error = 'Password must be at least 6 characters';
            } else {
                $stmt = db()->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id');
                $stmt->execute([':password_hash' => hash_password($password), ':id' => $userId]);
                mark_reset_token_used($token);
                $success = 'Password reset successfully. You can now login.';
            }
        }
    } else {
        $error = 'Invalid or expired reset token';
    }
} else {
    $error = 'No reset token provided';
}

// Get UI settings
$loginBg = get_ui_setting('login_background', '#ffffff');
$loginPrimary = get_ui_setting('login_primary', '#1e3a8a');
$loginSecondary = get_ui_setting('login_secondary', '#3b82f6');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reset Password - DataPrep</title>
  <?php include __DIR__ . '/components/theme-init.php'; ?>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <style>
    body {
      background: linear-gradient(135deg, <?= htmlspecialchars($loginBg) ?> 0%, <?= htmlspecialchars($loginSecondary) ?> 100%);
    }
  </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
  <div class="max-w-md w-full bg-white dark:bg-gray-800 rounded-lg shadow-lg p-8">
    <div class="text-center mb-8">
      <i data-lucide="database" class="w-12 h-12 mx-auto mb-4" style="color: <?= htmlspecialchars($loginPrimary) ?>"></i>
      <h1 class="text-3xl font-bold text-gray-900 dark:text-gray-100">DataPrep</h1>
      <p class="text-gray-600 dark:text-gray-400 mt-2">Reset your password</p>
    </div>

    <?php if (!empty($error)): ?>
      <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
      <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded"><?= htmlspecialchars($success) ?></div>
      <div class="mt-6 text-center text-sm">
        <a href="/PDAP-BI/login.php" class="text-blue-600 hover:underline">Go to login</a>
      </div>
    <?php elseif ($token && $userId): ?>
      <form method="POST" action="">
        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">New Password</label>
          <div class="relative">
            <input type="password" id="resetPassword" name="password" class="w-full px-3 py-2 pr-10 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" placeholder="Enter new password" required autofocus>
            <button type="button" onclick="togglePassword('resetPassword', this)" class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
              <i data-lucide="eye" class="w-5 h-5"></i>
            </button>
          </div>
        </div>
        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Confirm Password</label>
          <div class="relative">
            <input type="password" id="resetConfirmPassword" name="confirm_password" class="w-full px-3 py-2 pr-10 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" placeholder="Confirm new password" required>
            <button type="button" onclick="togglePassword('resetConfirmPassword', this)" class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
              <i data-lucide="eye" class="w-5 h-5"></i>
            </button>
          </div>
        </div>
        <button type="submit" class="w-full bg-blue-800 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Reset Password</button>
      </form>
    <?php endif; ?>
  </div>

  <script>
    lucide.createIcons();
    
    function togglePassword(inputId, btn) {
      const input = document.getElementById(inputId);
      const icon = btn.querySelector('i');
      if (input.type === 'password') {
        input.type = 'text';
        icon.setAttribute('data-lucide', 'eye-off');
      } else {
        input.type = 'password';
        icon.setAttribute('data-lucide', 'eye');
      }
      lucide.createIcons();
    }
  </script>
</body>
</html>

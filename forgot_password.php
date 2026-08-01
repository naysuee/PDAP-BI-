<?php
/**
 * forgot_password.php
 * Password reset request page
 */
require_once __DIR__ . '/bridge/auth.php';

// If already authenticated, redirect to dashboard
if (is_authenticated()) {
    header('Location: /PDAP-BI/index.php');
    exit;
}

// Handle password reset request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    $email = trim($_POST['email']);
    
    if ($email) {
        $stmt = db()->prepare('SELECT id, username FROM users WHERE email = :email');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();
        
        if ($user) {
            $token = generate_password_reset_token($user['id']);
            
            // In a real implementation, send email with reset link
            // For now, just show the token (demo purposes)
            $resetLink = '/PDAP-BI/reset_password.php?token=' . $token;
            $success = 'Password reset link generated. In production, this would be emailed to you.';
            $demoToken = $token;
        } else {
            $error = 'No account found with that email address.';
        }
    }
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
  <title>Forgot Password - DataPrep</title>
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
      <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded">
        <?= htmlspecialchars($success) ?>
        <?php if (isset($demoToken)): ?>
          <p class="mt-2 text-xs">Demo token: <?= htmlspecialchars($demoToken) ?></p>
          <p class="mt-1 text-xs">Reset link: <a href="<?= htmlspecialchars($resetLink) ?>" class="underline"><?= htmlspecialchars($resetLink) ?></a></p>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <form method="POST" action="">
        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Email Address</label>
          <input type="email" name="email" class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" placeholder="Enter your email" required autofocus>
        </div>
        <button type="submit" class="w-full bg-blue-800 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Send Reset Link</button>
      </form>
    <?php endif; ?>

    <div class="mt-6 text-center text-sm">
      <a href="/PDAP-BI/login.php" class="text-blue-600 hover:underline">Back to login</a>
    </div>
  </div>

  <script>
    lucide.createIcons();
  </script>
</body>
</html>

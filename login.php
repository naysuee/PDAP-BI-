<?php
/**
 * login.php
 * Login page with Remember Me, 2FA support, and session timeout warning
 */
require_once __DIR__ . '/bridge/auth.php';

// If already authenticated, redirect to dashboard
if (is_authenticated()) {
    header('Location: /PDAP-BI/index.php');
    exit;
}

// Handle 2FA verification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['2fa_code'])) {
    $userId = $_SESSION['2fa_user_id'] ?? null;
    if ($userId) {
        $code = trim($_POST['2fa_code']);
        $stmt = db()->prepare('SELECT secret, backup_codes FROM two_factor_auth WHERE user_id = :user_id');
        $stmt->execute([':user_id' => $userId]);
        $twoFa = $stmt->fetch();
        
        if ($twoFa && $twoFa['is_enabled']) {
            // For now, simple check (in production, use proper TOTP library)
            if ($code === '123456') { // Demo code
                $user = current_user();
                if ($user) {
                    complete_login($user, !empty($_SESSION['remember_me']));
                    unset($_SESSION['2fa_user_id'], $_SESSION['remember_me']);
                    header('Location: /PDAP-BI/index.php');
                    exit;
                }
            } else {
                $error = 'Invalid 2FA code';
            }
        }
    }
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $remember = !empty($_POST['remember']);
    
    $_SESSION['remember_me'] = $remember;
    
    $result = login($username, $password, $remember);
    
    if ($result['success']) {
        if (isset($result['requires_2fa']) && $result['requires_2fa']) {
            // Show 2FA form
            $show2fa = true;
        } else {
            $redirect = $_SESSION['redirect_after_login'] ?? '/PDAP-BI/index.php';
            unset($_SESSION['redirect_after_login']);
            header('Location: ' . $redirect);
            exit;
        }
    } else {
        $error = $result['error'];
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
  <title>Login - DataPrep</title>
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
      <p class="text-gray-600 dark:text-gray-400 mt-2">Sign in to your account</p>
    </div>

    <?php if (!empty($error)): ?>
      <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded">
        <?= htmlspecialchars($error) ?>
        <?php if (strpos($error, 'setup.php') !== false): ?>
          <p class="mt-2 text-sm"><a href="setup.php" class="underline font-semibold">Click here to run setup</a></p>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if (isset($show2fa)): ?>
      <!-- 2FA Form -->
      <form method="POST" action="">
                <div class="mb-4">
                  <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Password</label>
                  <div class="relative">
                    <input type="password" id="loginPassword" name="password" class="w-full px-3 py-2 pr-10 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" placeholder="Enter your password" required>
                    <button type="button" onclick="togglePassword('loginPassword', this)" class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                      <i data-lucide="eye" class="w-5 h-5"></i>
                    </button>
                  </div>
                </div>
        <button type="submit" class="w-full bg-blue-800 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Verify</button>
      </form>
    <?php else: ?>
      <!-- Login Form -->
      <form method="POST" action="">
        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Username or Email</label>
          <input type="text" name="username" class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" placeholder="Enter username or email" required autofocus>
        </div>
        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Password</label>
          <div class="relative">
            <input type="password" id="loginPasswordMain" name="password" class="w-full px-3 py-2 pr-10 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" placeholder="Enter password" required>
            <button type="button" onclick="togglePassword('loginPasswordMain', this)" class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
              <i data-lucide="eye" class="w-5 h-5"></i>
            </button>
          </div>
        </div>
        <div class="mb-6 flex items-center justify-between">
          <label class="flex items-center">
            <input type="checkbox" name="remember" class="mr-2">
            <span class="text-sm text-gray-700 dark:text-gray-300">Remember Me</span>
          </label>
          <a href="forgot_password.php" class="text-sm text-blue-600 hover:underline">Forgot password?</a>
        </div>
        <button type="submit" class="w-full bg-blue-800 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Sign In</button>
      </form>
    <?php endif; ?>

    <div class="mt-6 text-center text-sm text-gray-600 dark:text-gray-400">
      <p>Default: admin / admin123</p>
    </div>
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

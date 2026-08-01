<?php
/**
 * USM/settings_profile.php
 * User Profile Management
 */
require_once __DIR__ . '/../bridge/auth.php';

// Require authentication
auth_init();
require_auth();

$currentUser = current_user();
$userId = $currentUser['id'];

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $fullName = trim($firstName . ' ' . $lastName);
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    
    if ($fullName && $email && $username && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        // Check if username/email exists for another user
        $stmt = db()->prepare('SELECT id FROM users WHERE (username = :username OR email = :email) AND id != :id');
        $stmt->execute([':username' => $username, ':email' => $email, ':id' => $userId]);
        if (!$stmt->fetch()) {
            $stmt = db()->prepare('UPDATE users SET first_name = :first_name, last_name = :last_name, full_name = :full_name, email = :email, username = :username WHERE id = :id');
            $stmt->execute([':first_name' => $firstName, ':last_name' => $lastName, ':full_name' => $fullName, ':email' => $email, ':username' => $username, ':id' => $userId]);
            log_transaction('profile_update', 'Profile updated', 'success', 'user', $username);
            $success = 'Profile updated successfully';
            // Refresh user data
            $currentUser = current_user();
        } else {
            $error = 'Username or email already exists';
        }
    } else {
        $error = 'Name, username, and a valid email address are required';
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if ($currentPassword && $newPassword && $confirmPassword) {
        if ($newPassword !== $confirmPassword) {
            $error = 'New passwords do not match';
        } elseif (strlen($newPassword) < 6) {
            $error = 'Password must be at least 6 characters';
        } else {
            $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = :id');
            $stmt->execute([':id' => $userId]);
            $user = $stmt->fetch();
            
            if (verify_password($currentPassword, $user['password_hash'])) {
                $stmt = db()->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id');
                $stmt->execute([':password_hash' => hash_password($newPassword), ':id' => $userId]);
                log_transaction('password_change', 'Password changed', 'success', 'user', $currentUser['username']);
                $success = 'Password changed successfully';
            } else {
                $error = 'Current password is incorrect';
            }
        }
    }
}

// Handle profile image upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_image') {
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === 0) {
        $file = $_FILES['profile_image'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        $maxSize = 2 * 1024 * 1024; // 2MB
        
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        if (is_uploaded_file($file['tmp_name']) && in_array($mimeType, $allowedTypes, true) && $file['size'] <= $maxSize) {
            $uploadDir = __DIR__ . '/../uploads/profile-images/';
            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0750, true) && !is_dir($uploadDir)) {
                $error = 'Profile image storage is unavailable';
            } else {
            
            $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'][$mimeType];
            $filename = 'profile_' . $userId . '_' . bin2hex(random_bytes(12)) . '.' . $extension;
            $destination = $uploadDir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $destination)) {
                $relativePath = '/PDAP-BI/uploads/profile-images/' . $filename;
                $stmt = db()->prepare('UPDATE users SET profile_image = :profile_image WHERE id = :id');
                $stmt->execute([':profile_image' => $relativePath, ':id' => $userId]);
                log_transaction('profile_image_update', 'Profile image updated', 'success', 'user', $currentUser['username']);
                $success = 'Profile image updated successfully';
                $currentUser = current_user();
            } else {
                $error = 'Failed to upload image';
            }
            }
        } else {
            $error = 'Invalid file type or size (max 2MB)';
        }
    }
}

// Get user statistics
$stats = [
    'total_logins' => 0,
    'total_logouts' => 0,
    'total_transactions' => 0
];

$stmt = db()->prepare('SELECT COUNT(*) as cnt FROM login_history WHERE user_id = :user_id AND action = "LOGIN"');
$stmt->execute([':user_id' => $userId]);
$stats['total_logins'] = (int)$stmt->fetch()['cnt'];

$stmt = db()->prepare('SELECT COUNT(*) as cnt FROM login_history WHERE user_id = :user_id AND action = "LOGOUT"');
$stmt->execute([':user_id' => $userId]);
$stats['total_logouts'] = (int)$stmt->fetch()['cnt'];

$stmt = db()->prepare('SELECT COUNT(*) as cnt FROM transaction_history WHERE user_id = :user_id');
$stmt->execute([':user_id' => $userId]);
$stats['total_transactions'] = (int)$stmt->fetch()['cnt'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Profile - DataPrep</title>
  <?php include __DIR__ . '/../components/theme-init.php'; ?>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="flex h-screen overflow-hidden bg-white dark:bg-gray-900">
  <?php include __DIR__ . '/../components/sidebar.php'; ?>
  <div class="flex-1 flex flex-col overflow-hidden">
    <?php include __DIR__ . '/../components/navbar.php'; ?>
    <main class="flex-1 overflow-y-auto p-6">
      <div class="max-w-4xl mx-auto">
        <h2 class="text-xl font-semibold text-gray-700 dark:text-gray-200 mb-6 flex items-center space-x-2">
          <i data-lucide="user-pen" class="w-6 h-6 text-blue-800"></i>
          <span>Edit Profile</span>
        </h2>

        <?php if (isset($success)): ?>
          <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if (isset($error)): ?>
          <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <!-- Profile Image -->
          <div class="md:col-span-1">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 border dark:border-gray-700">
              <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200 mb-4">Profile Image</h3>
              <div class="flex flex-col items-center">
                <div class="w-32 h-32 rounded-full bg-blue-100 dark:bg-gray-700 flex items-center justify-center mb-4 overflow-hidden">
                  <?php if ($currentUser['profile_image']): ?>
                    <img src="<?= htmlspecialchars($currentUser['profile_image']) ?>" alt="Profile" class="w-full h-full object-cover">
                  <?php else: ?>
                    <i data-lucide="user" class="w-16 h-16 text-blue-800 dark:text-blue-400"></i>
                  <?php endif; ?>
                </div>
                <form method="POST" action="" enctype="multipart/form-data" class="w-full">
                  <input type="hidden" name="action" value="upload_image">
                  <input type="file" name="profile_image" accept="image/*" class="mb-2 text-sm" required>
                  <button type="submit" class="w-full bg-blue-800 text-white px-4 py-2 rounded-lg hover:bg-blue-700 text-sm">Upload Image</button>
                </form>
              </div>
            </div>
          </div>

          <!-- Profile Information -->
          <div class="md:col-span-2 space-y-6">
            <!-- Profile Details -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 border dark:border-gray-700">
              <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200 mb-4">Profile Information</h3>
              <form method="POST" action="">
                <div class="space-y-4">
                  <div>
                    <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">Username</label>
                    <input type="text" name="username" value="<?= htmlspecialchars($currentUser['username']) ?>" class="mt-1 w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required>
                  </div>
                  <div>
                    <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($currentUser['email']) ?>" class="mt-1 w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required>
                  </div>
                  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                      <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">First Name</label>
                      <input type="text" name="first_name" value="<?= htmlspecialchars($currentUser['first_name'] ?? '') ?>" class="mt-1 w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required>
                    </div>
                    <div>
                      <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">Last Name</label>
                      <input type="text" name="last_name" value="<?= htmlspecialchars($currentUser['last_name'] ?? '') ?>" class="mt-1 w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required>
                    </div>
                  </div>
                  <div>
                    <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">Role</label>
                    <input type="text" value="<?= htmlspecialchars($currentUser['role']) ?>" class="mt-1 w-full px-3 py-2 border rounded-lg bg-gray-100 dark:bg-gray-600 dark:text-gray-300" disabled>
                  </div>
                  <div>
                    <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">Account Status</label>
                    <input type="text" value="<?= htmlspecialchars($currentUser['status']) ?>" class="mt-1 w-full px-3 py-2 border rounded-lg bg-gray-100 dark:bg-gray-600 dark:text-gray-300" disabled>
                  </div>
                </div>
                <input type="hidden" name="action" value="update_profile">
                <button type="submit" class="mt-4 bg-blue-800 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Update Profile</button>
              </form>
            </div>

            <!-- Change Password -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 border dark:border-gray-700">
              <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200 mb-4">Change Password</h3>
              <form method="POST" action="">
                <div class="space-y-4">
                  <div>
                    <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">Current Password</label>
                    <div class="relative">
                      <input type="password" id="currentPassword" name="current_password" class="mt-1 w-full px-3 py-2 pr-10 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required>
                      <button type="button" onclick="togglePassword('currentPassword', this)" class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                        <i data-lucide="eye" class="w-5 h-5"></i>
                      </button>
                    </div>
                  </div>
                  <div>
                    <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">New Password</label>
                    <div class="relative">
                      <input type="password" id="newPassword" name="new_password" class="mt-1 w-full px-3 py-2 pr-10 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required>
                      <button type="button" onclick="togglePassword('newPassword', this)" class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                        <i data-lucide="eye" class="w-5 h-5"></i>
                      </button>
                    </div>
                  </div>
                  <div>
                    <label class="block text-sm font-medium text-gray-600 dark:text-gray-400">Confirm New Password</label>
                    <div class="relative">
                      <input type="password" id="confirmPassword" name="confirm_password" class="mt-1 w-full px-3 py-2 pr-10 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required>
                      <button type="button" onclick="togglePassword('confirmPassword', this)" class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                        <i data-lucide="eye" class="w-5 h-5"></i>
                      </button>
                    </div>
                  </div>
                </div>
                <input type="hidden" name="action" value="change_password">
                <button type="submit" class="mt-4 bg-blue-800 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Change Password</button>
              </form>
            </div>

            <!-- Activity Statistics -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 border dark:border-gray-700">
              <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200 mb-4">Activity Statistics</h3>
              <div class="grid grid-cols-3 gap-4">
                <div class="bg-blue-50 dark:bg-gray-700 p-4 rounded-lg border border-blue-200 dark:border-gray-600">
                  <p class="text-sm text-gray-600 dark:text-gray-400">Total Logins</p>
                  <p class="text-2xl font-bold text-blue-800 dark:text-blue-400"><?= $stats['total_logins'] ?></p>
                </div>
                <div class="bg-green-50 dark:bg-gray-700 p-4 rounded-lg border border-green-200 dark:border-gray-600">
                  <p class="text-sm text-gray-600 dark:text-gray-400">Total Logouts</p>
                  <p class="text-2xl font-bold text-green-800 dark:text-green-400"><?= $stats['total_logouts'] ?></p>
                </div>
                <div class="bg-purple-50 dark:bg-gray-700 p-4 rounded-lg border border-purple-200 dark:border-gray-600">
                  <p class="text-sm text-gray-600 dark:text-gray-400">Transactions</p>
                  <p class="text-2xl font-bold text-purple-800 dark:text-purple-400"><?= $stats['total_transactions'] ?></p>
                </div>
              </div>
              <div class="mt-4 text-sm text-gray-600 dark:text-gray-400">
                <p><strong>Last Login:</strong> <?= $currentUser['last_login'] ? date('F j, Y g:i A', strtotime($currentUser['last_login'])) : 'Never' ?></p>
                <p><strong>Last Logout:</strong> <?= $currentUser['last_logout'] ? date('F j, Y g:i A', strtotime($currentUser['last_logout'])) : 'Never' ?></p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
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

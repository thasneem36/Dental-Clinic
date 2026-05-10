<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . BASE_URL . 'admin/users.php');
    exit;
}

// Fetch user
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    header('Location: ' . BASE_URL . 'admin/users.php');
    exit;
}

$errors  = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName   = trim($_POST['full_name'] ?? '');
    $username   = trim($_POST['username']  ?? '');
    $role       = trim($_POST['role']      ?? 'staff');
    $newPass    = $_POST['new_password']   ?? '';
    $confirmPass= $_POST['confirm_password'] ?? '';

    if ($fullName === '') $errors[] = 'Full name is required.';
    if ($username === '') $errors[] = 'Username is required.';
    if (!in_array($role, ['admin', 'staff'], true)) $errors[] = 'Invalid role.';

    // Prevent removing your own admin role
    if ($id === (int)$_SESSION['user_id'] && $role !== 'admin') {
        $errors[] = 'You cannot change your own role.';
    }

    // Password change is optional — only validate if filled
    if ($newPass !== '') {
        if (strlen($newPass) < 6)       $errors[] = 'Password must be at least 6 characters.';
        if ($newPass !== $confirmPass)  $errors[] = 'Passwords do not match.';
    }

    // Check username uniqueness (exclude self)
    if ($username !== $user['username']) {
        $chk = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $chk->bind_param('si', $username, $id);
        $chk->execute();
        $chk->store_result();
        if ($chk->num_rows > 0) $errors[] = 'Username "' . esc($username) . '" is already taken.';
        $chk->close();
    }

    if (empty($errors)) {
        if ($newPass !== '') {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET full_name=?, username=?, role=?, password=? WHERE id=?");
            $stmt->bind_param('ssssi', $fullName, $username, $role, $hash, $id);
        } else {
            $stmt = $conn->prepare("UPDATE users SET full_name=?, username=?, role=? WHERE id=?");
            $stmt->bind_param('sssi', $fullName, $username, $role, $id);
        }

        if ($stmt->execute()) {
            $success = 'Account updated successfully.';
            // Refresh user data
            $stmt2 = $conn->prepare("SELECT * FROM users WHERE id = ?");
            $stmt2->bind_param('i', $id);
            $stmt2->execute();
            $user = $stmt2->get_result()->fetch_assoc();
            $stmt2->close();

            // Update session if editing own account
            if ($id === (int)$_SESSION['user_id']) {
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['username']  = $user['username'];
                $_SESSION['role']      = $user['role'];
            }
        } else {
            $errors[] = 'Database error: ' . $stmt->error;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit User — Royal Dental Clinic</title>
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="app-wrapper">
  <?php include ROOT_PATH . '/includes/sidebar.php'; ?>

  <div class="main-content">
    <div class="topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle" id="sidebarToggle"><i class="fas fa-bars"></i></button>
        <span class="topbar-title">Edit Staff Account</span>
      </div>
      <div class="topbar-right">
        <span class="badge badge-orange" style="padding:6px 12px">
          <i class="fas fa-user-shield"></i> Admin Only
        </span>
        <div class="topbar-user"><i class="fas fa-user-circle"></i><span><?= esc($_SESSION['full_name']) ?></span></div>
      </div>
    </div>

    <div class="page-content">
      <div class="page-header">
        <h2><i class="fas fa-user-edit"></i> Edit Account: <?= esc($user['full_name']) ?></h2>
        <a href="<?= BASE_URL ?>admin/users.php" class="btn btn-outline btn-sm">
          <i class="fas fa-arrow-left"></i> Back to Users
        </a>
      </div>

      <?php if ($success): ?>
        <div class="alert alert-success">
          <i class="fas fa-check-circle"></i> <?= esc($success) ?>
          <button class="alert-close">&times;</button>
        </div>
      <?php endif; ?>
      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
          <i class="fas fa-exclamation-triangle"></i>
          <div><?php foreach ($errors as $e): ?><div><?= esc($e) ?></div><?php endforeach; ?></div>
          <button class="alert-close">&times;</button>
        </div>
      <?php endif; ?>

      <div style="max-width:560px">
        <div class="card">
          <div class="card-header">
            <h3><i class="fas fa-id-badge"></i> Account Details</h3>
          </div>
          <div class="card-body">
            <form method="POST" action="" novalidate>
              <div class="form-group" style="margin-bottom:18px">
                <label>Full Name <span class="req">*</span></label>
                <input type="text" name="full_name"
                       value="<?= esc($_POST['full_name'] ?? $user['full_name']) ?>"
                       placeholder="Full name" required>
              </div>

              <div class="form-group" style="margin-bottom:18px">
                <label>Username <span class="req">*</span></label>
                <input type="text" name="username"
                       value="<?= esc($_POST['username'] ?? $user['username']) ?>"
                       autocomplete="off" required>
              </div>

              <div class="form-group" style="margin-bottom:18px">
                <label>Role <span class="req">*</span></label>
                <select name="role" <?= $id === (int)$_SESSION['user_id'] ? 'disabled' : '' ?>>
                  <option value="staff" <?= ($user['role']==='staff') ? 'selected' : '' ?>>Staff</option>
                  <option value="admin" <?= ($user['role']==='admin') ? 'selected' : '' ?>>Admin</option>
                </select>
                <?php if ($id === (int)$_SESSION['user_id']): ?>
                  <input type="hidden" name="role" value="admin">
                  <span class="form-hint">You cannot change your own role.</span>
                <?php endif; ?>
              </div>

              <hr class="divider">
              <p style="font-size:13px;color:var(--text-muted);margin-bottom:14px">
                <i class="fas fa-info-circle"></i>
                Leave password fields blank to keep the current password.
              </p>

              <div class="form-group" style="margin-bottom:18px">
                <label>New Password</label>
                <input type="password" name="new_password"
                       placeholder="Min. 6 characters (leave blank to keep)" autocomplete="new-password">
              </div>

              <div class="form-group" style="margin-bottom:24px">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password"
                       placeholder="Repeat new password" autocomplete="new-password">
              </div>

              <div style="display:flex;gap:12px;flex-wrap:wrap">
                <button type="submit" class="btn btn-primary">
                  <i class="fas fa-save"></i> Save Changes
                </button>
                <a href="<?= BASE_URL ?>admin/users.php" class="btn btn-outline">
                  <i class="fas fa-times"></i> Cancel
                </a>
              </div>
            </form>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>

<script>const BASE_URL = '<?= BASE_URL ?>';</script>
<script src="<?= BASE_URL ?>assets/js/main.js"></script>
</body>
</html>

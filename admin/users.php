<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();   // ← Staff cannot access this page

$errors  = [];
$success = '';

// ── Handle Delete ─────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $delId = intval($_POST['user_id'] ?? 0);

    // Prevent deleting yourself
    if ($delId === (int)$_SESSION['user_id']) {
        $errors[] = 'You cannot delete your own account.';
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param('i', $delId);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $success = 'Staff account deleted successfully.';
        } else {
            $errors[] = 'Could not delete that account.';
        }
        $stmt->close();
    }
}

// ── Handle Add New User ───────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $newUsername  = trim($_POST['new_username']  ?? '');
    $newFullName  = trim($_POST['new_full_name'] ?? '');
    $newRole      = trim($_POST['new_role']      ?? 'staff');
    $newPassword  = $_POST['new_password']       ?? '';
    $confirmPass  = $_POST['confirm_password']   ?? '';

    if ($newUsername  === '') $errors[] = 'Username is required.';
    if ($newFullName  === '') $errors[] = 'Full name is required.';
    if ($newPassword  === '') $errors[] = 'Password is required.';
    if (strlen($newPassword) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($newPassword !== $confirmPass) $errors[] = 'Passwords do not match.';
    if (!in_array($newRole, ['admin', 'staff'], true)) $errors[] = 'Invalid role.';

    if (empty($errors)) {
        // Check username unique
        $chk = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $chk->bind_param('s', $newUsername);
        $chk->execute();
        $chk->store_result();
        if ($chk->num_rows > 0) {
            $errors[] = 'Username "' . esc($newUsername) . '" already exists.';
        }
        $chk->close();
    }

    if (empty($errors)) {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('ssss', $newUsername, $hash, $newFullName, $newRole);
        if ($stmt->execute()) {
            $success = 'Staff account "' . esc($newFullName) . '" created successfully.';
        } else {
            $errors[] = 'Database error: ' . $stmt->error;
        }
        $stmt->close();
    }
}

// ── Fetch All Users ───────────────────────────────────────────────────────────
$users = $conn->query("SELECT id, username, full_name, role, created_at FROM users ORDER BY role DESC, full_name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Staff — Royal Dental Clinic</title>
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
        <span class="topbar-title">Manage Staff Accounts</span>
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
        <h2><i class="fas fa-users-cog"></i> Staff User Management</h2>
      </div>

      <?php if ($success): ?>
        <div class="alert alert-success">
          <i class="fas fa-check-circle"></i> <?= $success ?>
          <button class="alert-close">&times;</button>
        </div>
      <?php endif; ?>
      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
          <i class="fas fa-exclamation-triangle"></i>
          <div><?php foreach ($errors as $e): ?><div><?= $e ?></div><?php endforeach; ?></div>
          <button class="alert-close">&times;</button>
        </div>
      <?php endif; ?>

      <div style="display:grid;grid-template-columns:1fr 380px;gap:24px;align-items:start" class="user-mgmt-layout">

        <!-- User List -->
        <div class="card">
          <div class="card-header">
            <h3><i class="fas fa-list"></i> All User Accounts</h3>
            <span class="text-muted" style="font-size:13px"><?= $users->num_rows ?> account(s)</span>
          </div>
          <div class="table-responsive">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Full Name</th>
                  <th>Username</th>
                  <th>Role</th>
                  <th>Created</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php while ($u = $users->fetch_assoc()): $isSelf = ((int)$u['id'] === (int)$_SESSION['user_id']); ?>
                <tr>
                  <td>
                    <div style="display:flex;align-items:center;gap:10px">
                      <div style="width:36px;height:36px;border-radius:50%;background:<?= $u['role']==='admin' ? 'var(--primary-lt)' : 'var(--success-lt)' ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                        <i class="fas fa-<?= $u['role']==='admin' ? 'user-shield' : 'user' ?>"
                           style="color:<?= $u['role']==='admin' ? 'var(--primary)' : 'var(--success)' ?>"></i>
                      </div>
                      <div>
                        <strong><?= esc($u['full_name']) ?></strong>
                        <?php if ($isSelf): ?>
                          <span class="badge badge-blue" style="margin-left:6px;font-size:10px">You</span>
                        <?php endif; ?>
                      </div>
                    </div>
                  </td>
                  <td><code style="background:#f5f5f5;padding:2px 7px;border-radius:4px;font-size:13px"><?= esc($u['username']) ?></code></td>
                  <td>
                    <span class="badge <?= $u['role']==='admin' ? 'badge-blue' : 'badge-green' ?>">
                      <?= ucfirst(esc($u['role'])) ?>
                    </span>
                  </td>
                  <td><?= fmtDate($u['created_at']) ?></td>
                  <td>
                    <div style="display:flex;gap:6px">
                      <a href="<?= BASE_URL ?>admin/edit_user.php?id=<?= $u['id'] ?>" class="btn btn-outline btn-sm">
                        <i class="fas fa-edit"></i> Edit
                      </a>
                      <?php if (!$isSelf): ?>
                      <form method="POST" style="display:inline"
                            onsubmit="return confirm('Delete account for <?= esc($u['full_name']) ?>? This cannot be undone.')">
                        <input type="hidden" name="action"  value="delete">
                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">
                          <i class="fas fa-trash"></i> Delete
                        </button>
                      </form>
                      <?php else: ?>
                        <span class="text-muted" style="font-size:12px;padding:6px 4px">Cannot delete self</span>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Add New User Form -->
        <div class="card">
          <div class="card-header">
            <h3><i class="fas fa-user-plus"></i> Add New Account</h3>
          </div>
          <div class="card-body">
            <form method="POST" action="" novalidate>
              <input type="hidden" name="action" value="add">

              <div class="form-group" style="margin-bottom:16px">
                <label>Full Name <span class="req">*</span></label>
                <input type="text" name="new_full_name"
                       value="<?= esc($_POST['new_full_name'] ?? '') ?>"
                       placeholder="e.g. Fathima Rizna" required>
              </div>

              <div class="form-group" style="margin-bottom:16px">
                <label>Username <span class="req">*</span></label>
                <input type="text" name="new_username"
                       value="<?= esc($_POST['new_username'] ?? '') ?>"
                       placeholder="e.g. rizna" autocomplete="off" required>
              </div>

              <div class="form-group" style="margin-bottom:16px">
                <label>Role <span class="req">*</span></label>
                <select name="new_role">
                  <option value="staff" <?= ($_POST['new_role'] ?? 'staff') === 'staff' ? 'selected' : '' ?>>Staff</option>
                  <option value="admin" <?= ($_POST['new_role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
              </div>

              <div class="form-group" style="margin-bottom:16px">
                <label>Password <span class="req">*</span></label>
                <input type="password" name="new_password"
                       placeholder="Min. 6 characters" autocomplete="new-password" required>
              </div>

              <div class="form-group" style="margin-bottom:22px">
                <label>Confirm Password <span class="req">*</span></label>
                <input type="password" name="confirm_password"
                       placeholder="Repeat password" autocomplete="new-password" required>
              </div>

              <button type="submit" class="btn btn-primary w-100" style="justify-content:center">
                <i class="fas fa-user-plus"></i> Create Account
              </button>
            </form>
          </div>
        </div>

      </div><!-- /grid -->
    </div>
  </div>
</div>

<script>const BASE_URL = '<?= BASE_URL ?>';</script>
<script src="<?= BASE_URL ?>assets/js/main.js"></script>
<style>
@media(max-width:900px){ .user-mgmt-layout{grid-template-columns:1fr !important} }
</style>
</body>
</html>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Access Denied — Royal Dental Clinic</title>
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
        <span class="topbar-title">Access Denied</span>
      </div>
      <div class="topbar-right">
        <div class="topbar-user">
          <i class="fas fa-user-circle"></i>
          <span><?= htmlspecialchars($_SESSION['full_name'] ?? '') ?></span>
        </div>
      </div>
    </div>
    <div class="page-content">
      <div style="text-align:center;padding:80px 20px">
        <div style="font-size:72px;color:var(--danger);margin-bottom:20px">
          <i class="fas fa-lock"></i>
        </div>
        <h2 style="font-size:28px;color:var(--text);margin-bottom:10px">Access Denied</h2>
        <p style="color:var(--text-muted);font-size:16px;margin-bottom:30px">
          This page is restricted to <strong>Admin</strong> accounts only.<br>
          You are logged in as <strong>Staff</strong>.
        </p>
        <a href="<?= BASE_URL ?>dashboard.php" class="btn btn-primary btn-lg">
          <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
      </div>
    </div>
  </div>
</div>
<script>const BASE_URL = '<?= BASE_URL ?>';</script>
<script src="<?= BASE_URL ?>assets/js/main.js"></script>
</body>
</html>

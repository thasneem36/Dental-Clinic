<?php
$_script  = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
$_file    = basename($_script);
$_dir     = basename(dirname($_script));

function _nav_class(bool $active): string {
    return $active ? ' class="active"' : '';
}

$_isDash        = $_file === 'dashboard.php';
$_isPatients    = $_dir  === 'patients';
$_isAppBook     = ($_dir === 'appointments' && $_file === 'book.php');
$_isReminders   = ($_dir === 'appointments' && $_file === 'reminders.php');
$_isTreatments  = $_dir === 'treatments';
$_isPayments    = $_dir === 'payments';
$_isAdminUsers  = ($_dir === 'admin' && $_file === 'users.php');
$_isAdminReport = ($_dir === 'admin' && $_file === 'reports.php');

$_user = currentUser();
?>
<nav class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <span class="brand-icon"><i class="fas fa-tooth"></i></span>
    <div class="brand-text">
      <strong>Royal Dental</strong>
      <small>Clinic</small>
    </div>
  </div>

  <ul class="sidebar-nav">
    <li<?= _nav_class($_isDash) ?>>
      <a href="<?= BASE_URL ?>dashboard.php">
        <i class="fas fa-th-large"></i><span>Dashboard</span>
      </a>
    </li>
    <li<?= _nav_class($_isPatients) ?>>
      <a href="<?= BASE_URL ?>patients/index.php">
        <i class="fas fa-users"></i><span>Patients</span>
      </a>
    </li>
    <li<?= _nav_class($_isAppBook) ?>>
      <a href="<?= BASE_URL ?>appointments/book.php">
        <i class="fas fa-calendar-plus"></i><span>Book Appointment</span>
      </a>
    </li>
    <li<?= _nav_class($_isTreatments) ?>>
      <a href="<?= BASE_URL ?>treatments/record.php">
        <i class="fas fa-notes-medical"></i><span>Record Treatment</span>
      </a>
    </li>
    <li<?= _nav_class($_isPayments) ?>>
      <a href="<?= BASE_URL ?>payments/record.php">
        <i class="fas fa-money-bill-wave"></i><span>Record Payment</span>
      </a>
    </li>
    <li<?= _nav_class($_isReminders) ?>>
      <a href="<?= BASE_URL ?>appointments/reminders.php">
        <i class="fas fa-bell"></i><span>Reminders</span>
      </a>
    </li>
  </ul>

  <?php if (isAdmin()): ?>
  <div class="sidebar-section-label">Admin</div>
  <ul class="sidebar-nav">
    <li<?= _nav_class($_isAdminUsers) ?>>
      <a href="<?= BASE_URL ?>admin/users.php">
        <i class="fas fa-user-shield"></i><span>Manage Staff</span>
      </a>
    </li>
    <li<?= _nav_class($_isAdminReport) ?>>
      <a href="<?= BASE_URL ?>admin/reports.php">
        <i class="fas fa-chart-bar"></i><span>Financial Report</span>
      </a>
    </li>
  </ul>
  <?php endif; ?>

  <div class="sidebar-footer">
    <div class="sf-user">
      <i class="fas fa-user-circle"></i>
      <div>
        <span class="sf-name"><?= esc($_user['full_name']) ?></span>
        <span class="sf-role"><?= ucfirst(esc($_user['role'])) ?></span>
      </div>
    </div>
    <a href="<?= BASE_URL ?>logout.php" class="sf-logout" title="Logout">
      <i class="fas fa-sign-out-alt"></i>
    </a>
  </div>
</nav>

<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$today = date('Y-m-d');

// Stats
$totalPatients = $conn->query("SELECT COUNT(*) AS c FROM patients")->fetch_assoc()['c'];

$todayAppts = $conn->query(
    "SELECT COUNT(*) AS c FROM appointments WHERE appointment_date = '$today' AND status = 'Scheduled'"
)->fetch_assoc()['c'];

$totalTreatmentCost = $conn->query(
    "SELECT COALESCE(SUM(cost),0) AS total FROM treatments"
)->fetch_assoc()['total'];

$totalCollected = $conn->query(
    "SELECT COALESCE(SUM(amount_paid),0) AS total FROM payments"
)->fetch_assoc()['total'];

// Today's appointment list
$apptList = $conn->query(
    "SELECT a.*, p.full_name, p.contact_number
     FROM appointments a
     JOIN patients p ON a.patient_id = p.id
     WHERE a.appointment_date = '$today'
     ORDER BY a.appointment_time ASC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard — Royal Dental Clinic</title>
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
        <span class="topbar-title">Dashboard</span>
      </div>
      <div class="topbar-right">
        <span class="topbar-date"><i class="fas fa-calendar-day"></i> <?= date('l, d F Y') ?></span>
        <div class="topbar-user">
          <i class="fas fa-user-circle"></i>
          <span><?= esc($_SESSION['full_name']) ?></span>
        </div>
      </div>
    </div>

    <div class="page-content">
      <div class="page-header">
        <h2><i class="fas fa-th-large"></i> Dashboard Overview</h2>
      </div>

      <!-- Stat Cards -->
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-icon blue"><i class="fas fa-users"></i></div>
          <div class="stat-info">
            <div class="stat-value"><?= number_format($totalPatients) ?></div>
            <div class="stat-label">Registered Patients</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon orange"><i class="fas fa-calendar-check"></i></div>
          <div class="stat-info">
            <div class="stat-value"><?= number_format($todayAppts) ?></div>
            <div class="stat-label">Today's Appointments</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon green"><i class="fas fa-money-bill-wave"></i></div>
          <div class="stat-info">
            <div class="stat-value" style="font-size:20px"><?= money((float)$totalCollected) ?></div>
            <div class="stat-label">Total Collected</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon red"><i class="fas fa-file-invoice-dollar"></i></div>
          <div class="stat-info">
            <div class="stat-value" style="font-size:20px"><?= money(max(0, (float)$totalTreatmentCost - (float)$totalCollected)) ?></div>
            <div class="stat-label">Total Outstanding</div>
          </div>
        </div>
      </div>

      <!-- Today's Appointments Table -->
      <div class="card">
        <div class="card-header">
          <h3><i class="fas fa-calendar-alt"></i> Today's Appointments</h3>
          <a href="<?= BASE_URL ?>appointments/book.php" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> Book Appointment
          </a>
        </div>
        <div class="table-responsive">
          <?php if ($apptList && $apptList->num_rows > 0): ?>
          <table class="data-table">
            <thead>
              <tr>
                <th>#</th>
                <th>Patient Name</th>
                <th>Time</th>
                <th>Treatment</th>
                <th>Dentist</th>
                <th>Contact</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php $i = 1; while ($row = $apptList->fetch_assoc()): ?>
              <tr>
                <td><?= $i++ ?></td>
                <td>
                  <a href="<?= BASE_URL ?>patients/profile.php?id=<?= $row['patient_id'] ?>">
                    <strong><?= esc($row['full_name']) ?></strong>
                  </a>
                </td>
                <td><?= fmtTime($row['appointment_time']) ?></td>
                <td><?= esc($row['treatment_type'] ?: '—') ?></td>
                <td><?= esc($row['dentist_name']) ?></td>
                <td><?= esc($row['contact_number'] ?: '—') ?></td>
                <td>
                  <?php
                  $badges = ['Scheduled'=>'badge-blue','Completed'=>'badge-green','Cancelled'=>'badge-grey'];
                  $badge  = $badges[$row['status']] ?? 'badge-grey';
                  ?>
                  <span class="badge <?= $badge ?>"><?= esc($row['status']) ?></span>
                </td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div class="empty-state">
            <i class="fas fa-calendar-times"></i>
            <p>No appointments scheduled for today.</p>
          </div>
          <?php endif; ?>
        </div>
      </div>

    </div><!-- /page-content -->
  </div><!-- /main-content -->
</div><!-- /app-wrapper -->

<script>const BASE_URL = '<?= BASE_URL ?>';</script>
<script src="<?= BASE_URL ?>assets/js/main.js"></script>
</body>
</html>

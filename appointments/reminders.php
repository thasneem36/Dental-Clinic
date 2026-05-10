<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$today     = date('Y-m-d');
$threeDays = date('Y-m-d', strtotime('+3 days'));

$reminders = $conn->query(
    "SELECT a.*, p.full_name, p.contact_number, p.email, p.patient_id AS pid
     FROM appointments a
     JOIN patients p ON a.patient_id = p.id
     WHERE a.appointment_date BETWEEN '$today' AND '$threeDays'
       AND a.status = 'Scheduled'
     ORDER BY a.appointment_date ASC, a.appointment_time ASC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reminders — Royal Dental Clinic</title>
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
        <span class="topbar-title">Appointment Reminders</span>
      </div>
      <div class="topbar-right">
        <div class="topbar-user"><i class="fas fa-user-circle"></i><span><?= esc($_SESSION['full_name']) ?></span></div>
      </div>
    </div>

    <div class="page-content">
      <div class="page-header">
        <h2><i class="fas fa-bell"></i> Upcoming Reminders</h2>
        <div class="actions">
          <span class="text-muted" style="font-size:13px">
            Showing appointments from <strong><?= fmtDate($today) ?></strong> to <strong><?= fmtDate($threeDays) ?></strong>
          </span>
        </div>
      </div>

      <div id="reminderAlerts"></div>

      <div class="card">
        <div class="card-header">
          <h3><i class="fas fa-calendar-alt"></i> Appointments — Next 3 Days</h3>
        </div>
        <div class="table-responsive">
          <?php if ($reminders && $reminders->num_rows > 0): ?>
          <table class="data-table" id="reminderTable">
            <thead>
              <tr>
                <th>Date</th>
                <th>Time</th>
                <th>Patient</th>
                <th>Contact</th>
                <th>Dentist</th>
                <th>Treatment</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($r = $reminders->fetch_assoc()):
                $isToday    = $r['appointment_date'] === $today;
                $isTomorrow = $r['appointment_date'] === date('Y-m-d', strtotime('+1 day'));
                $dayLabel   = $isToday ? 'Today' : ($isTomorrow ? 'Tomorrow' : fmtDate($r['appointment_date']));
              ?>
              <tr>
                <td>
                  <strong><?= $dayLabel ?></strong>
                  <?php if ($isToday): ?>
                    <span class="badge badge-orange" style="margin-left:4px">Today</span>
                  <?php elseif ($isTomorrow): ?>
                    <span class="badge badge-blue" style="margin-left:4px">Tomorrow</span>
                  <?php endif; ?>
                </td>
                <td><?= fmtTime($r['appointment_time']) ?></td>
                <td>
                  <a href="<?= BASE_URL ?>patients/profile.php?id=<?= $r['patient_id'] ?>">
                    <strong><?= esc($r['full_name']) ?></strong>
                  </a>
                  <div style="font-size:12px;color:var(--text-muted)"><?= esc($r['pid']) ?></div>
                </td>
                <td>
                  <?php if ($r['contact_number']): ?>
                    <i class="fas fa-phone" style="font-size:12px"></i> <?= esc($r['contact_number']) ?>
                  <?php else: ?>—<?php endif; ?>
                  <?php if ($r['email']): ?>
                    <div style="font-size:12px;color:var(--text-muted)">
                      <i class="fas fa-envelope" style="font-size:11px"></i> <?= esc($r['email']) ?>
                    </div>
                  <?php endif; ?>
                </td>
                <td><?= esc($r['dentist_name']) ?></td>
                <td><?= esc($r['treatment_type'] ?: '—') ?></td>
                <td>
                  <button class="btn btn-primary btn-sm reminder-btn"
                          data-patient="<?= esc($r['full_name']) ?>">
                    <i class="fas fa-bell"></i> Send Reminder
                  </button>
                </td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div class="empty-state">
            <i class="fas fa-calendar-check"></i>
            <p>No upcoming appointments in the next 3 days.</p>
          </div>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </div>
</div>

<script>const BASE_URL = '<?= BASE_URL ?>';</script>
<script src="<?= BASE_URL ?>assets/js/main.js"></script>
</body>
</html>

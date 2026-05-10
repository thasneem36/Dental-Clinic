<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . BASE_URL . 'patients/index.php');
    exit;
}

// Fetch patient
$stmt = $conn->prepare("SELECT * FROM patients WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$patient = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$patient) {
    header('Location: ' . BASE_URL . 'patients/index.php');
    exit;
}

// Balance
$balance = getPatientBalance($conn, $id);

// Treatment history
$treatments = $conn->query(
    "SELECT t.*, a.appointment_date
     FROM treatments t
     LEFT JOIN appointments a ON t.appointment_id = a.id
     WHERE t.patient_id = $id
     ORDER BY t.treatment_date DESC, t.id DESC"
);

// Payment history
$payments = $conn->query(
    "SELECT pay.*, t.treatment_done
     FROM payments pay
     LEFT JOIN treatments t ON pay.treatment_id = t.id
     WHERE pay.patient_id = $id
     ORDER BY pay.payment_date DESC, pay.id DESC"
);

// Upcoming appointments
$upcomingAppts = $conn->query(
    "SELECT * FROM appointments
     WHERE patient_id = $id AND appointment_date >= CURDATE() AND status = 'Scheduled'
     ORDER BY appointment_date ASC, appointment_time ASC
     LIMIT 5"
);

$flash = flashGet('success');

$age = '';
if ($patient['date_of_birth']) {
    $age = (int)(new DateTime($patient['date_of_birth']))->diff(new DateTime())->y . ' yrs';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= esc($patient['full_name']) ?> — Royal Dental Clinic</title>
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
        <span class="topbar-title">Patient Profile</span>
      </div>
      <div class="topbar-right">
        <div class="topbar-user"><i class="fas fa-user-circle"></i><span><?= esc($_SESSION['full_name']) ?></span></div>
      </div>
    </div>

    <div class="page-content">

      <!-- Back -->
      <div style="margin-bottom:16px">
        <a href="<?= BASE_URL ?>patients/index.php" class="btn btn-outline btn-sm">
          <i class="fas fa-arrow-left"></i> All Patients
        </a>
      </div>

      <?php if ($flash): ?>
        <div class="alert alert-success">
          <i class="fas fa-check-circle"></i> <?= esc($flash) ?>
          <button class="alert-close">&times;</button>
        </div>
      <?php endif; ?>

      <?php $errFlash = flashGet('error'); if ($errFlash): ?>
        <div class="alert alert-danger">
          <i class="fas fa-exclamation-circle"></i> <?= esc($errFlash) ?>
          <button class="alert-close">&times;</button>
        </div>
      <?php endif; ?>

      <!-- Profile Header -->
      <div class="profile-header">
        <div style="display:flex;align-items:flex-start;gap:18px;flex:1;flex-wrap:wrap">
          <div class="profile-avatar">
            <i class="fas fa-<?= $patient['gender'] === 'Female' ? 'female' : 'male' ?>"></i>
          </div>
          <div class="profile-info">
            <h2><?= esc($patient['full_name']) ?></h2>
            <div class="profile-id">Patient ID: <strong><?= esc($patient['patient_id']) ?></strong></div>
            <div class="profile-meta">
              <?php if ($patient['date_of_birth']): ?>
                <span><i class="fas fa-birthday-cake"></i> <?= fmtDate($patient['date_of_birth']) ?> (<?= $age ?>)</span>
              <?php endif; ?>
              <?php if ($patient['gender']): ?>
                <span><i class="fas fa-venus-mars"></i> <?= esc($patient['gender']) ?></span>
              <?php endif; ?>
              <?php if ($patient['contact_number']): ?>
                <span><i class="fas fa-phone"></i> <?= esc($patient['contact_number']) ?></span>
              <?php endif; ?>
              <?php if ($patient['email']): ?>
                <span><i class="fas fa-envelope"></i> <?= esc($patient['email']) ?></span>
              <?php endif; ?>
              <span><i class="fas fa-calendar-alt"></i> Registered <?= fmtDate($patient['registration_date']) ?></span>
            </div>
            <?php if ($patient['address']): ?>
              <div style="margin-top:8px;font-size:13px;opacity:.8">
                <i class="fas fa-map-marker-alt"></i> <?= esc($patient['address']) ?>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Balance display -->
        <div class="profile-balance">
          <div class="balance-label">Outstanding Balance</div>
          <div class="balance-value <?= $balance['outstanding'] > 0 ? 'positive' : 'clear' ?>">
            <?= money($balance['outstanding']) ?>
          </div>
        </div>
      </div>

      <!-- Action buttons -->
      <div class="profile-actions mb-3">
        <a href="<?= BASE_URL ?>appointments/book.php?patient_id=<?= $id ?>" class="btn btn-primary">
          <i class="fas fa-calendar-plus"></i> Book Appointment
        </a>
        <a href="<?= BASE_URL ?>treatments/record.php?patient_id=<?= $id ?>" class="btn btn-warning">
          <i class="fas fa-notes-medical"></i> Record Treatment
        </a>
        <a href="<?= BASE_URL ?>payments/record.php?patient_id=<?= $id ?>" class="btn btn-success">
          <i class="fas fa-money-bill-wave"></i> Record Payment
        </a>
      </div>

      <!-- Upcoming Appointments -->
      <?php if ($upcomingAppts && $upcomingAppts->num_rows > 0): ?>
      <div class="card">
        <div class="card-header">
          <h3><i class="fas fa-calendar-check"></i> Upcoming Appointments</h3>
        </div>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr><th>Date</th><th>Time</th><th>Dentist</th><th>Treatment</th><th>Status</th></tr>
            </thead>
            <tbody>
              <?php while ($a = $upcomingAppts->fetch_assoc()): ?>
              <tr>
                <td><?= fmtDate($a['appointment_date']) ?></td>
                <td><?= fmtTime($a['appointment_time']) ?></td>
                <td><?= esc($a['dentist_name']) ?></td>
                <td><?= esc($a['treatment_type'] ?: '—') ?></td>
                <td><span class="badge badge-blue"><?= esc($a['status']) ?></span></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php endif; ?>

      <!-- Treatment History -->
      <div class="card">
        <div class="card-header">
          <h3><i class="fas fa-notes-medical"></i> Treatment History</h3>
          <a href="<?= BASE_URL ?>treatments/record.php?patient_id=<?= $id ?>" class="btn btn-outline btn-sm">
            <i class="fas fa-plus"></i> Add Treatment
          </a>
        </div>
        <div class="table-responsive">
          <?php if ($treatments && $treatments->num_rows > 0): ?>
          <table class="data-table">
            <thead>
              <tr><th>#</th><th>Date</th><th>Treatment Done</th><th>Dentist</th><th>Cost (Rs.)</th><th>Notes</th><?php if(isAdmin()):?><th>Action</th><?php endif;?></tr>
            </thead>
            <tbody>
              <?php $i = 1; while ($t = $treatments->fetch_assoc()): ?>
              <tr>
                <td><?= $i++ ?></td>
                <td><?= fmtDate($t['treatment_date']) ?></td>
                <td><?= esc($t['treatment_done']) ?></td>
                <td><?= esc($t['dentist_name']) ?></td>
                <td class="fw-bold"><?= number_format((float)$t['cost'], 2) ?></td>
                <td class="text-muted"><?= esc($t['notes'] ?: '—') ?></td>
                <?php if (isAdmin()): ?>
                <td>
                  <form method="POST" action="<?= BASE_URL ?>api/delete_record.php"
                        onsubmit="return confirm('Delete this treatment record? This cannot be undone.')">
                    <input type="hidden" name="type"       value="treatment">
                    <input type="hidden" name="id"         value="<?= $t['id'] ?>">
                    <input type="hidden" name="patient_id" value="<?= $id ?>">
                    <button type="submit" class="btn btn-danger btn-sm">
                      <i class="fas fa-trash"></i>
                    </button>
                  </form>
                </td>
                <?php endif; ?>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div class="empty-state">
            <i class="fas fa-notes-medical"></i>
            <p>No treatments recorded yet.</p>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Payment History -->
      <div class="card">
        <div class="card-header">
          <h3><i class="fas fa-receipt"></i> Payment History</h3>
          <a href="<?= BASE_URL ?>payments/record.php?patient_id=<?= $id ?>" class="btn btn-outline btn-sm">
            <i class="fas fa-plus"></i> Record Payment
          </a>
        </div>

        <!-- Balance Summary -->
        <div style="padding:16px 22px;border-bottom:1px solid var(--border)">
          <div class="balance-box" style="margin-bottom:0">
            <div class="balance-row">
              <span class="label">Total Treatment Cost</span>
              <span class="value"><?= money($balance['total_cost']) ?></span>
            </div>
            <div class="balance-row">
              <span class="label">Total Amount Paid</span>
              <span class="value text-success"><?= money($balance['total_paid']) ?></span>
            </div>
            <div class="balance-row <?= $balance['outstanding'] > 0 ? 'outstanding' : 'clear-balance' ?>">
              <span class="label">Outstanding Balance</span>
              <span class="value"><?= money($balance['outstanding']) ?></span>
            </div>
          </div>
        </div>

        <div class="table-responsive">
          <?php if ($payments && $payments->num_rows > 0): ?>
          <table class="data-table">
            <thead>
              <tr><th>#</th><th>Date</th><th>Treatment</th><th>Amount Paid (Rs.)</th><th>Outstanding After (Rs.)</th><th>Notes</th><?php if(isAdmin()):?><th>Action</th><?php endif;?></tr>
            </thead>
            <tbody>
              <?php $i = 1; while ($pay = $payments->fetch_assoc()): ?>
              <tr>
                <td><?= $i++ ?></td>
                <td><?= fmtDate($pay['payment_date']) ?></td>
                <td><?= esc($pay['treatment_done'] ?: 'General') ?></td>
                <td class="fw-bold text-success"><?= number_format((float)$pay['amount_paid'], 2) ?></td>
                <td class="<?= (float)$pay['outstanding_balance'] > 0 ? 'text-danger' : 'text-success' ?>">
                  <?= number_format((float)$pay['outstanding_balance'], 2) ?>
                </td>
                <td class="text-muted"><?= esc($pay['notes'] ?: '—') ?></td>
                <?php if (isAdmin()): ?>
                <td>
                  <form method="POST" action="<?= BASE_URL ?>api/delete_record.php"
                        onsubmit="return confirm('Delete this payment record? This cannot be undone.')">
                    <input type="hidden" name="type"       value="payment">
                    <input type="hidden" name="id"         value="<?= $pay['id'] ?>">
                    <input type="hidden" name="patient_id" value="<?= $id ?>">
                    <button type="submit" class="btn btn-danger btn-sm">
                      <i class="fas fa-trash"></i>
                    </button>
                  </form>
                </td>
                <?php endif; ?>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div class="empty-state">
            <i class="fas fa-receipt"></i>
            <p>No payments recorded yet.</p>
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

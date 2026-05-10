<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

// Fetch all patients with their outstanding balance
$patients = $conn->query(
    "SELECT p.*,
        COALESCE((SELECT SUM(t.cost) FROM treatments t WHERE t.patient_id = p.id), 0) -
        COALESCE((SELECT SUM(pay.amount_paid) FROM payments pay WHERE pay.patient_id = p.id), 0)
            AS outstanding_balance
     FROM patients p
     ORDER BY p.registration_date DESC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Patients — Royal Dental Clinic</title>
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
        <span class="topbar-title">Patients</span>
      </div>
      <div class="topbar-right">
        <span class="topbar-date"><i class="fas fa-calendar-day"></i> <?= date('d F Y') ?></span>
        <div class="topbar-user">
          <i class="fas fa-user-circle"></i>
          <span><?= esc($_SESSION['full_name']) ?></span>
        </div>
      </div>
    </div>

    <div class="page-content">
      <div class="page-header">
        <h2><i class="fas fa-users"></i> Patient List</h2>
        <div class="actions">
          <a href="<?= BASE_URL ?>patients/add.php" class="btn btn-primary">
            <i class="fas fa-user-plus"></i> Add New Patient
          </a>
        </div>
      </div>

      <?php $flash = flashGet('success'); if ($flash): ?>
        <div class="alert alert-success">
          <i class="fas fa-check-circle"></i> <?= esc($flash) ?>
          <button class="alert-close">&times;</button>
        </div>
      <?php endif; ?>

      <div class="card">
        <div class="card-header">
          <h3><i class="fas fa-list"></i> All Patients</h3>
          <div class="search-input-wrap">
            <i class="fas fa-search"></i>
            <input type="search" id="patientSearch" placeholder="Search by name or patient ID…" style="max-width:280px">
          </div>
        </div>
        <div class="table-responsive">
          <?php if ($patients && $patients->num_rows > 0): ?>
          <table class="data-table" id="patientTable">
            <thead>
              <tr>
                <th>Patient ID</th>
                <th>Full Name</th>
                <th>Gender</th>
                <th>Contact Number</th>
                <th>Email</th>
                <th>Registered</th>
                <th>Outstanding (Rs.)</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($p = $patients->fetch_assoc()):
                $bal = (float)$p['outstanding_balance'];
              ?>
              <tr>
                <td><span class="badge badge-blue"><?= esc($p['patient_id']) ?></span></td>
                <td><strong><?= esc($p['full_name']) ?></strong></td>
                <td><?= esc($p['gender'] ?: '—') ?></td>
                <td><?= esc($p['contact_number'] ?: '—') ?></td>
                <td><?= esc($p['email'] ?: '—') ?></td>
                <td><?= fmtDate($p['registration_date']) ?></td>
                <td class="<?= $bal > 0 ? 'text-danger fw-bold' : 'text-success' ?>">
                  <?= number_format($bal, 2) ?>
                </td>
                <td>
                  <a href="<?= BASE_URL ?>patients/profile.php?id=<?= $p['id'] ?>" class="btn btn-outline btn-sm">
                    <i class="fas fa-eye"></i> View
                  </a>
                </td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
          <div id="tableEmpty" class="empty-state" style="display:none">
            <i class="fas fa-search"></i>
            <p>No patients match your search.</p>
          </div>
          <?php else: ?>
          <div class="empty-state">
            <i class="fas fa-user-slash"></i>
            <p>No patients registered yet. <a href="<?= BASE_URL ?>patients/add.php">Add the first patient</a>.</p>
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

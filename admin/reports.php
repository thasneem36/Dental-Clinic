<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

// ── Overall Totals ────────────────────────────────────────────────────────────
$totalRevenue    = (float)$conn->query("SELECT COALESCE(SUM(cost),0) AS t FROM treatments")->fetch_assoc()['t'];
$totalCollected  = (float)$conn->query("SELECT COALESCE(SUM(amount_paid),0) AS t FROM payments")->fetch_assoc()['t'];
$totalOutstanding = $totalRevenue - $totalCollected;
$totalPatients   = (int)$conn->query("SELECT COUNT(*) AS c FROM patients")->fetch_assoc()['c'];
$totalTreatments = (int)$conn->query("SELECT COUNT(*) AS c FROM treatments")->fetch_assoc()['c'];
$totalPayments   = (int)$conn->query("SELECT COUNT(*) AS c FROM payments")->fetch_assoc()['c'];

// ── Revenue per Dentist ───────────────────────────────────────────────────────
$byDentist = $conn->query(
    "SELECT dentist_name,
            COUNT(*) AS total_treatments,
            SUM(cost) AS total_cost
     FROM treatments
     GROUP BY dentist_name
     ORDER BY total_cost DESC"
);

// ── Monthly Revenue (last 6 months) ──────────────────────────────────────────
$monthly = $conn->query(
    "SELECT DATE_FORMAT(treatment_date,'%b %Y') AS month_label,
            DATE_FORMAT(treatment_date,'%Y-%m')  AS month_key,
            SUM(cost)        AS revenue,
            COUNT(*)         AS count
     FROM treatments
     WHERE treatment_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
     GROUP BY month_key, month_label
     ORDER BY month_key ASC"
);
$monthlyRows = [];
while ($r = $monthly->fetch_assoc()) $monthlyRows[] = $r;

// ── Patients with Outstanding Balance ────────────────────────────────────────
$debtors = $conn->query(
    "SELECT p.id, p.patient_id, p.full_name, p.contact_number,
            COALESCE((SELECT SUM(t.cost) FROM treatments t WHERE t.patient_id=p.id),0) -
            COALESCE((SELECT SUM(pay.amount_paid) FROM payments pay WHERE pay.patient_id=p.id),0)
                AS outstanding
     FROM patients p
     HAVING outstanding > 0
     ORDER BY outstanding DESC
     LIMIT 20"
);

// ── Recent Payments ───────────────────────────────────────────────────────────
$recentPayments = $conn->query(
    "SELECT pay.*, p.full_name, p.patient_id AS pid
     FROM payments pay
     JOIN patients p ON pay.patient_id = p.id
     ORDER BY pay.payment_date DESC, pay.id DESC
     LIMIT 15"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Financial Report — Royal Dental Clinic</title>
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
  .report-grid   { display:grid; grid-template-columns:1fr 1fr; gap:24px; margin-bottom:24px; }
  .month-bar-wrap{ margin-bottom:10px; }
  .month-label   { display:flex; justify-content:space-between; font-size:13px; margin-bottom:4px; }
  .month-bar     { height:12px; background:#e0e0e0; border-radius:6px; overflow:hidden; }
  .month-bar-fill{ height:100%; background:linear-gradient(90deg,var(--primary),#5e92f3); border-radius:6px; transition:width .8s ease; }
  @media(max-width:860px){ .report-grid{grid-template-columns:1fr} }
  @media print {
    .sidebar, .topbar, .sf-logout, .btn { display:none !important; }
    .main-content { margin-left:0 !important; }
    .card { box-shadow:none; border:1px solid #ddd; }
  }
</style>
</head>
<body>
<div class="app-wrapper">
  <?php include ROOT_PATH . '/includes/sidebar.php'; ?>

  <div class="main-content">
    <div class="topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle" id="sidebarToggle"><i class="fas fa-bars"></i></button>
        <span class="topbar-title">Financial Report</span>
      </div>
      <div class="topbar-right">
        <span class="badge badge-orange" style="padding:6px 12px">
          <i class="fas fa-user-shield"></i> Admin Only
        </span>
        <button onclick="window.print()" class="btn btn-outline btn-sm">
          <i class="fas fa-print"></i> Print Report
        </button>
        <div class="topbar-user"><i class="fas fa-user-circle"></i><span><?= esc($_SESSION['full_name']) ?></span></div>
      </div>
    </div>

    <div class="page-content">
      <div class="page-header">
        <h2><i class="fas fa-chart-bar"></i> Financial Summary</h2>
        <span class="text-muted" style="font-size:13px">Generated on <?= date('d F Y, h:i A') ?></span>
      </div>

      <!-- Top stat cards -->
      <div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr))">
        <div class="stat-card">
          <div class="stat-icon blue"><i class="fas fa-file-invoice-dollar"></i></div>
          <div class="stat-info">
            <div class="stat-value" style="font-size:18px"><?= money($totalRevenue) ?></div>
            <div class="stat-label">Total Treatment Value</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon green"><i class="fas fa-hand-holding-usd"></i></div>
          <div class="stat-info">
            <div class="stat-value" style="font-size:18px"><?= money($totalCollected) ?></div>
            <div class="stat-label">Total Collected</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon red"><i class="fas fa-exclamation-circle"></i></div>
          <div class="stat-info">
            <div class="stat-value" style="font-size:18px"><?= money($totalOutstanding) ?></div>
            <div class="stat-label">Total Outstanding</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon orange"><i class="fas fa-users"></i></div>
          <div class="stat-info">
            <div class="stat-value"><?= $totalPatients ?></div>
            <div class="stat-label">Total Patients</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon blue"><i class="fas fa-notes-medical"></i></div>
          <div class="stat-info">
            <div class="stat-value"><?= $totalTreatments ?></div>
            <div class="stat-label">Treatments Done</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon green"><i class="fas fa-receipt"></i></div>
          <div class="stat-info">
            <div class="stat-value"><?= $totalPayments ?></div>
            <div class="stat-label">Payments Recorded</div>
          </div>
        </div>
      </div>

      <div class="report-grid">

        <!-- Revenue by Dentist -->
        <div class="card">
          <div class="card-header">
            <h3><i class="fas fa-user-md"></i> Revenue by Dentist</h3>
          </div>
          <div class="card-body">
            <?php if ($byDentist && $byDentist->num_rows > 0):
              $maxCost = 0;
              $dentistRows = [];
              while ($r = $byDentist->fetch_assoc()) { $dentistRows[] = $r; if ($r['total_cost'] > $maxCost) $maxCost = $r['total_cost']; }
            ?>
            <?php foreach ($dentistRows as $dr):
              $pct = $maxCost > 0 ? round(($dr['total_cost'] / $maxCost) * 100) : 0;
            ?>
            <div class="month-bar-wrap">
              <div class="month-label">
                <span style="font-weight:600"><?= esc($dr['dentist_name']) ?></span>
                <span><?= money((float)$dr['total_cost']) ?> &middot; <?= $dr['total_treatments'] ?> treatments</span>
              </div>
              <div class="month-bar">
                <div class="month-bar-fill" style="width:<?= $pct ?>%"></div>
              </div>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
              <div class="empty-state"><i class="fas fa-chart-bar"></i><p>No treatment data yet.</p></div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Monthly Revenue (last 6 months) -->
        <div class="card">
          <div class="card-header">
            <h3><i class="fas fa-calendar-alt"></i> Monthly Revenue (Last 6 Months)</h3>
          </div>
          <div class="card-body">
            <?php if (!empty($monthlyRows)):
              $maxMonthly = max(array_column($monthlyRows, 'revenue'));
            ?>
            <?php foreach ($monthlyRows as $mr):
              $pct = $maxMonthly > 0 ? round(($mr['revenue'] / $maxMonthly) * 100) : 0;
            ?>
            <div class="month-bar-wrap">
              <div class="month-label">
                <span style="font-weight:600"><?= esc($mr['month_label']) ?></span>
                <span><?= money((float)$mr['revenue']) ?> &middot; <?= $mr['count'] ?> treatments</span>
              </div>
              <div class="month-bar">
                <div class="month-bar-fill" style="width:<?= $pct ?>%;background:linear-gradient(90deg,var(--success),#66bb6a)"></div>
              </div>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
              <div class="empty-state"><i class="fas fa-calendar"></i><p>No data for the last 6 months.</p></div>
            <?php endif; ?>
          </div>
        </div>

      </div><!-- /report-grid -->

      <!-- Patients with Outstanding Balance -->
      <div class="card">
        <div class="card-header">
          <h3><i class="fas fa-exclamation-triangle" style="color:var(--danger)"></i> Patients with Outstanding Balance</h3>
          <span class="badge badge-red"><?= $debtors->num_rows ?> patient(s)</span>
        </div>
        <div class="table-responsive">
          <?php if ($debtors && $debtors->num_rows > 0): ?>
          <table class="data-table">
            <thead>
              <tr><th>Patient ID</th><th>Full Name</th><th>Contact</th><th>Outstanding (Rs.)</th><th>Action</th></tr>
            </thead>
            <tbody>
              <?php while ($d = $debtors->fetch_assoc()): ?>
              <tr>
                <td><span class="badge badge-blue"><?= esc($d['patient_id']) ?></span></td>
                <td><strong><?= esc($d['full_name']) ?></strong></td>
                <td><?= esc($d['contact_number'] ?: '—') ?></td>
                <td class="fw-bold text-danger"><?= number_format((float)$d['outstanding'], 2) ?></td>
                <td>
                  <a href="<?= BASE_URL ?>patients/profile.php?id=<?= $d['id'] ?>" class="btn btn-outline btn-sm">
                    <i class="fas fa-eye"></i> View
                  </a>
                  <a href="<?= BASE_URL ?>payments/record.php?patient_id=<?= $d['id'] ?>" class="btn btn-success btn-sm">
                    <i class="fas fa-money-bill-wave"></i> Pay
                  </a>
                </td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div class="empty-state">
            <i class="fas fa-check-circle" style="color:var(--success)"></i>
            <p>All patients are fully paid. No outstanding balances.</p>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Recent Payments -->
      <div class="card">
        <div class="card-header">
          <h3><i class="fas fa-receipt"></i> Recent Payments</h3>
        </div>
        <div class="table-responsive">
          <?php if ($recentPayments && $recentPayments->num_rows > 0): ?>
          <table class="data-table">
            <thead>
              <tr><th>Date</th><th>Patient</th><th>Amount Paid (Rs.)</th><th>Outstanding After (Rs.)</th><th>Notes</th></tr>
            </thead>
            <tbody>
              <?php while ($pay = $recentPayments->fetch_assoc()): ?>
              <tr>
                <td><?= fmtDate($pay['payment_date']) ?></td>
                <td>
                  <a href="<?= BASE_URL ?>patients/profile.php?id=<?= $pay['patient_id'] ?>">
                    <?= esc($pay['full_name']) ?>
                  </a>
                  <div style="font-size:12px;color:var(--text-muted)"><?= esc($pay['pid']) ?></div>
                </td>
                <td class="fw-bold text-success"><?= number_format((float)$pay['amount_paid'], 2) ?></td>
                <td class="<?= (float)$pay['outstanding_balance'] > 0 ? 'text-danger' : 'text-success' ?>">
                  <?= number_format((float)$pay['outstanding_balance'], 2) ?>
                </td>
                <td class="text-muted"><?= esc($pay['notes'] ?: '—') ?></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div class="empty-state"><i class="fas fa-receipt"></i><p>No payments recorded yet.</p></div>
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

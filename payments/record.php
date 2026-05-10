<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$prePatientId = intval($_GET['patient_id'] ?? 0);

// All patients for dropdown
$allPatients = $conn->query("SELECT id, patient_id, full_name FROM patients ORDER BY full_name ASC");

// Treatments for pre-selected patient
$patientTreatments = [];
$preBalance = null;
if ($prePatientId) {
    $res = $conn->query(
        "SELECT id, treatment_date, treatment_done, cost FROM treatments
         WHERE patient_id = $prePatientId ORDER BY treatment_date DESC LIMIT 20"
    );
    while ($r = $res->fetch_assoc()) {
        $patientTreatments[] = $r;
    }
    $preBalance = getPatientBalance($conn, $prePatientId);
}

$errors  = [];
$success = '';
$form = [
    'patient_id'   => $prePatientId ?: '',
    'treatment_id' => '',
    'amount_paid'  => '',
    'payment_date' => date('Y-m-d'),
    'notes'        => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['patient_id']   = intval($_POST['patient_id']   ?? 0);
    $form['treatment_id'] = intval($_POST['treatment_id'] ?? 0) ?: null;
    $form['amount_paid']  = trim($_POST['amount_paid']    ?? '');
    $form['payment_date'] = trim($_POST['payment_date']   ?? date('Y-m-d'));
    $form['notes']        = trim($_POST['notes']          ?? '');

    if (!$form['patient_id'])  $errors[] = 'Please select a patient.';
    if ($form['amount_paid'] === '' || !is_numeric($form['amount_paid'])) {
        $errors[] = 'Please enter a valid payment amount.';
    }
    $amount = (float)$form['amount_paid'];
    if ($amount <= 0) $errors[] = 'Payment amount must be greater than zero.';
    if (!$form['payment_date']) $errors[] = 'Payment date is required.';

    if (empty($errors)) {
        // Calculate outstanding AFTER this payment
        $bal         = getPatientBalance($conn, $form['patient_id']);
        $newOutstanding = $bal['outstanding'] - $amount;

        $stmt = $conn->prepare(
            "INSERT INTO payments (patient_id, treatment_id, amount_paid, payment_date, outstanding_balance, notes)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            'iidsds',
            $form['patient_id'],
            $form['treatment_id'],
            $amount,
            $form['payment_date'],
            $newOutstanding,
            $form['notes']
        );

        if ($stmt->execute()) {
            $success = 'Payment of ' . money($amount) . ' recorded. Outstanding balance is now ' . money($newOutstanding) . '.';
            $keepPatient    = $form['patient_id'];
            $form = array_fill_keys(array_keys($form), '');
            $form['patient_id']   = $keepPatient;
            $form['payment_date'] = date('Y-m-d');
            // Refresh pre-balance
            $prePatientId = $keepPatient;
            $preBalance   = getPatientBalance($conn, $keepPatient);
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
<title>Record Payment — Royal Dental Clinic</title>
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
        <span class="topbar-title">Record Payment</span>
      </div>
      <div class="topbar-right">
        <div class="topbar-user"><i class="fas fa-user-circle"></i><span><?= esc($_SESSION['full_name']) ?></span></div>
      </div>
    </div>

    <div class="page-content">
      <div class="page-header">
        <h2><i class="fas fa-money-bill-wave"></i> Record Patient Payment</h2>
      </div>

      <?php if ($success): ?>
        <div class="alert alert-success">
          <i class="fas fa-check-circle"></i> <?= esc($success) ?>
          <?php if ($form['patient_id']): ?>
            <a href="<?= BASE_URL ?>patients/profile.php?id=<?= (int)$form['patient_id'] ?>" style="margin-left:10px">
              View Patient Profile →
            </a>
          <?php endif; ?>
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

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;align-items:start" class="payment-layout">

        <!-- Payment Form -->
        <div class="card">
          <div class="card-header">
            <h3><i class="fas fa-receipt"></i> Payment Details</h3>
          </div>
          <div class="card-body">
            <form method="POST" action="" novalidate>
              <div class="form-group" style="margin-bottom:18px">
                <label for="patientSelect">Patient <span class="req">*</span></label>
                <select id="patientSelect" name="patient_id" required>
                  <option value="">— Select Patient —</option>
                  <?php if ($allPatients) { $allPatients->data_seek(0); while ($p = $allPatients->fetch_assoc()): ?>
                  <option value="<?= $p['id'] ?>"
                          <?= (int)$form['patient_id'] === (int)$p['id'] ? 'selected' : '' ?>>
                    <?= esc($p['patient_id']) ?> — <?= esc($p['full_name']) ?>
                  </option>
                  <?php endwhile; } ?>
                </select>
              </div>

              <div class="form-group" style="margin-bottom:18px">
                <label for="treatment_id">Apply to Treatment <span class="text-muted">(optional)</span></label>
                <select id="treatment_id" name="treatment_id">
                  <option value="">— General Payment —</option>
                  <?php foreach ($patientTreatments as $t): ?>
                  <option value="<?= $t['id'] ?>"
                          <?= (int)$form['treatment_id'] === (int)$t['id'] ? 'selected' : '' ?>>
                    <?= fmtDate($t['treatment_date']) ?> — <?= esc(substr($t['treatment_done'], 0, 40)) ?>
                    (Rs. <?= number_format((float)$t['cost'], 2) ?>)
                  </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="form-group" style="margin-bottom:18px">
                <label for="amount_paid">Amount Paid (Rs.) <span class="req">*</span></label>
                <input type="number" id="amount_paid" name="amount_paid"
                       value="<?= esc($form['amount_paid']) ?>"
                       min="0.01" step="0.01" placeholder="0.00" required>
              </div>

              <div class="form-group" style="margin-bottom:18px">
                <label for="payment_date">Payment Date <span class="req">*</span></label>
                <input type="date" id="payment_date" name="payment_date"
                       value="<?= esc($form['payment_date']) ?>"
                       max="<?= date('Y-m-d') ?>" required>
              </div>

              <div class="form-group" style="margin-bottom:22px">
                <label for="notes">Notes</label>
                <textarea id="notes" name="notes" rows="2"
                          placeholder="e.g. Cash payment, partial payment for root canal…"><?= esc($form['notes']) ?></textarea>
              </div>

              <button type="submit" class="btn btn-success w-100" style="justify-content:center">
                <i class="fas fa-check"></i> Record Payment
              </button>
            </form>
          </div>
        </div>

        <!-- Balance Summary -->
        <div>
          <div class="card">
            <div class="card-header">
              <h3><i class="fas fa-balance-scale"></i> Balance Summary</h3>
            </div>
            <div class="card-body">
              <?php if ($preBalance !== null): ?>
              <div class="balance-box">
                <div class="balance-row">
                  <span class="label">Total Treatment Cost</span>
                  <span class="value"><?= money($preBalance['total_cost']) ?></span>
                </div>
                <div class="balance-row">
                  <span class="label">Total Amount Paid</span>
                  <span class="value text-success"><?= money($preBalance['total_paid']) ?></span>
                </div>
                <div class="balance-row <?= $preBalance['outstanding'] > 0 ? 'outstanding' : 'clear-balance' ?>">
                  <span class="label">Outstanding Balance</span>
                  <span class="value"><?= money($preBalance['outstanding']) ?></span>
                </div>
              </div>
              <?php else: ?>
              <!-- Dynamically loaded via JS -->
              <div id="balanceBox" style="display:none" class="balance-box"></div>
              <div id="balancePlaceholder" style="text-align:center;padding:30px;color:var(--text-muted)">
                <i class="fas fa-hand-point-left" style="font-size:32px;display:block;margin-bottom:10px;opacity:.4"></i>
                Select a patient to see their balance.
              </div>
              <?php endif; ?>
            </div>
          </div>

          <?php if ($prePatientId): ?>
          <a href="<?= BASE_URL ?>patients/profile.php?id=<?= $prePatientId ?>" class="btn btn-outline w-100" style="justify-content:center;margin-top:0">
            <i class="fas fa-user"></i> View Full Patient Profile
          </a>
          <?php endif; ?>
        </div>

      </div><!-- /payment-layout -->

    </div>
  </div>
</div>

<script>const BASE_URL = '<?= BASE_URL ?>';</script>
<script src="<?= BASE_URL ?>assets/js/main.js"></script>
<script>
// When patient is changed, also reload treatment options
const patSelect = document.getElementById('patientSelect');
const treatSel  = document.getElementById('treatment_id');

if (patSelect) {
  patSelect.addEventListener('change', function () {
    const pid = this.value;
    const placeholder = document.getElementById('balancePlaceholder');
    if (placeholder) placeholder.style.display = 'none';

    // Load treatments
    if (treatSel) {
      treatSel.innerHTML = '<option value="">Loading…</option>';
      fetch(BASE_URL + 'api/get_patient_treatments.php?patient_id=' + encodeURIComponent(pid))
        .then(r => r.json())
        .then(data => {
          treatSel.innerHTML = '<option value="">— General Payment —</option>';
          data.forEach(t => {
            const opt = document.createElement('option');
            opt.value = t.id;
            opt.textContent = t.label;
            treatSel.appendChild(opt);
          });
        })
        .catch(() => {
          treatSel.innerHTML = '<option value="">— General Payment —</option>';
        });
    }
  });
}
</script>
<style>
@media (max-width: 900px) {
  .payment-layout { grid-template-columns: 1fr !important; }
}
</style>
</body>
</html>

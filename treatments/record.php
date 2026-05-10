<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$prePatientId = intval($_GET['patient_id'] ?? 0);

// All patients for dropdown
$allPatients = $conn->query("SELECT id, patient_id, full_name FROM patients ORDER BY full_name ASC");

// Scheduled appointments for linking (loaded dynamically via select change)
$dentists = ['Dr. K.M. Latheef', 'Dr. M.A.C.M. Shariq'];

$errors  = [];
$success = '';
$form = [
    'patient_id'     => $prePatientId ?: '',
    'appointment_id' => '',
    'treatment_date' => date('Y-m-d'),
    'treatment_done' => '',
    'dentist_name'   => '',
    'cost'           => '',
    'notes'          => '',
];

// Get appointments for pre-selected patient
$patientAppts = [];
if ($prePatientId) {
    $res = $conn->query(
        "SELECT id, appointment_date, appointment_time, treatment_type, dentist_name
         FROM appointments
         WHERE patient_id = $prePatientId AND status = 'Scheduled'
         ORDER BY appointment_date DESC LIMIT 20"
    );
    while ($r = $res->fetch_assoc()) {
        $patientAppts[] = $r;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['patient_id']     = intval($_POST['patient_id']     ?? 0);
    $form['appointment_id'] = intval($_POST['appointment_id'] ?? 0) ?: null;
    $form['treatment_date'] = trim($_POST['treatment_date']   ?? date('Y-m-d'));
    $form['treatment_done'] = trim($_POST['treatment_done']   ?? '');
    $form['dentist_name']   = trim($_POST['dentist_name']     ?? '');
    $form['cost']           = trim($_POST['cost']             ?? '0');
    $form['notes']          = trim($_POST['notes']            ?? '');

    if (!$form['patient_id'])     $errors[] = 'Please select a patient.';
    if (!$form['treatment_done']) $errors[] = 'Treatment description is required.';
    if (!$form['dentist_name'])   $errors[] = 'Please select a dentist.';
    if (!$form['treatment_date']) $errors[] = 'Treatment date is required.';
    if (!in_array($form['dentist_name'], $dentists, true)) $errors[] = 'Invalid dentist.';

    $cost = (float)str_replace(',', '', $form['cost']);
    if ($cost < 0) $errors[] = 'Cost cannot be negative.';

    if (empty($errors)) {
        $stmt = $conn->prepare(
            "INSERT INTO treatments (patient_id, appointment_id, treatment_date, treatment_done, dentist_name, cost, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            'iisssds',
            $form['patient_id'],
            $form['appointment_id'],
            $form['treatment_date'],
            $form['treatment_done'],
            $form['dentist_name'],
            $cost,
            $form['notes']
        );

        if ($stmt->execute()) {
            // Mark linked appointment as Completed
            if ($form['appointment_id']) {
                $conn->query("UPDATE appointments SET status = 'Completed' WHERE id = " . (int)$form['appointment_id']);
            }
            $success = 'Treatment recorded successfully.';
            $keepPatient = $form['patient_id'];
            $form = array_fill_keys(array_keys($form), '');
            $form['patient_id']     = $keepPatient;
            $form['treatment_date'] = date('Y-m-d');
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
<title>Record Treatment — Royal Dental Clinic</title>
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
        <span class="topbar-title">Record Treatment</span>
      </div>
      <div class="topbar-right">
        <div class="topbar-user"><i class="fas fa-user-circle"></i><span><?= esc($_SESSION['full_name']) ?></span></div>
      </div>
    </div>

    <div class="page-content">
      <div class="page-header">
        <h2><i class="fas fa-notes-medical"></i> Record Patient Treatment</h2>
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

      <div class="card">
        <div class="card-header">
          <h3><i class="fas fa-stethoscope"></i> Treatment Details</h3>
        </div>
        <div class="card-body">
          <form method="POST" action="" novalidate>
            <div class="form-grid">

              <div class="form-group full">
                <label for="patient_id">Patient <span class="req">*</span></label>
                <select id="patient_id" name="patient_id" required
                        onchange="loadAppointments(this.value)">
                  <option value="">— Select Patient —</option>
                  <?php if ($allPatients) { $allPatients->data_seek(0); while ($p = $allPatients->fetch_assoc()): ?>
                  <option value="<?= $p['id'] ?>"
                          <?= (int)$form['patient_id'] === (int)$p['id'] ? 'selected' : '' ?>>
                    <?= esc($p['patient_id']) ?> — <?= esc($p['full_name']) ?>
                  </option>
                  <?php endwhile; } ?>
                </select>
              </div>

              <div class="form-group full">
                <label for="appointment_id">Link to Appointment <span class="text-muted">(optional)</span></label>
                <select id="appointment_id" name="appointment_id">
                  <option value="">— None / Walk-in —</option>
                  <?php foreach ($patientAppts as $a): ?>
                  <option value="<?= $a['id'] ?>"
                          <?= (int)$form['appointment_id'] === (int)$a['id'] ? 'selected' : '' ?>>
                    <?= fmtDate($a['appointment_date']) ?> <?= fmtTime($a['appointment_time']) ?>
                    — <?= esc($a['treatment_type'] ?: 'General') ?> (<?= esc($a['dentist_name']) ?>)
                  </option>
                  <?php endforeach; ?>
                </select>
                <span class="form-hint">Select the scheduled appointment this treatment belongs to (optional).</span>
              </div>

              <div class="form-group">
                <label for="treatment_date">Treatment Date <span class="req">*</span></label>
                <input type="date" id="treatment_date" name="treatment_date"
                       value="<?= esc($form['treatment_date']) ?>"
                       max="<?= date('Y-m-d') ?>" required>
              </div>

              <div class="form-group">
                <label for="dentist_name">Dentist <span class="req">*</span></label>
                <select id="dentist_name" name="dentist_name" required>
                  <option value="">— Select Dentist —</option>
                  <?php foreach ($dentists as $d): ?>
                  <option value="<?= esc($d) ?>" <?= $form['dentist_name'] === $d ? 'selected' : '' ?>>
                    <?= esc($d) ?>
                  </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="form-group full">
                <label for="treatment_done">Treatment Done <span class="req">*</span></label>
                <textarea id="treatment_done" name="treatment_done" rows="3"
                          placeholder="Describe the treatment performed (e.g. Upper left molar root canal, scaling and polishing…)"
                          required><?= esc($form['treatment_done']) ?></textarea>
              </div>

              <div class="form-group">
                <label for="cost">Treatment Cost (Rs.) <span class="req">*</span></label>
                <input type="number" id="cost" name="cost"
                       value="<?= esc($form['cost'] ?: '0') ?>"
                       min="0" step="0.01" placeholder="0.00">
              </div>

              <div class="form-group full">
                <label for="notes">Additional Notes</label>
                <textarea id="notes" name="notes" rows="2"
                          placeholder="Any follow-up instructions, medications prescribed, etc."><?= esc($form['notes']) ?></textarea>
              </div>

            </div>

            <hr class="divider">
            <div style="display:flex;gap:12px;flex-wrap:wrap">
              <button type="submit" class="btn btn-warning">
                <i class="fas fa-save"></i> Save Treatment Record
              </button>
              <a href="<?= BASE_URL ?>dashboard.php" class="btn btn-outline">
                <i class="fas fa-times"></i> Cancel
              </a>
            </div>
          </form>
        </div>
      </div>

    </div>
  </div>
</div>

<script>const BASE_URL = '<?= BASE_URL ?>';</script>
<script src="<?= BASE_URL ?>assets/js/main.js"></script>
<script>
function loadAppointments(patientId) {
  const sel = document.getElementById('appointment_id');
  sel.innerHTML = '<option value="">Loading…</option>';

  if (!patientId) {
    sel.innerHTML = '<option value="">— None / Walk-in —</option>';
    return;
  }

  fetch(BASE_URL + 'api/get_patient_appointments.php?patient_id=' + encodeURIComponent(patientId))
    .then(r => r.json())
    .then(data => {
      sel.innerHTML = '<option value="">— None / Walk-in —</option>';
      data.forEach(a => {
        const opt = document.createElement('option');
        opt.value = a.id;
        opt.textContent = a.label;
        sel.appendChild(opt);
      });
    })
    .catch(() => {
      sel.innerHTML = '<option value="">— None / Walk-in —</option>';
    });
}
</script>
</body>
</html>

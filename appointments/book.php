<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

// Pre-fill patient from profile page
$prePatientId = intval($_GET['patient_id'] ?? 0);

// Load all patients for dropdown
$allPatients = $conn->query("SELECT id, patient_id, full_name FROM patients ORDER BY full_name ASC");

$dentists = ['Dr. K.M. Latheef', 'Dr. M.A.C.M. Shariq'];

$errors  = [];
$success = '';
$form = [
    'patient_id'       => $prePatientId ?: '',
    'appointment_date' => '',
    'appointment_time' => '',
    'dentist_name'     => '',
    'treatment_type'   => '',
    'notes'            => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['patient_id']       = intval($_POST['patient_id']       ?? 0);
    $form['appointment_date'] = trim($_POST['appointment_date']   ?? '');
    $form['appointment_time'] = trim($_POST['appointment_time']   ?? '');
    $form['dentist_name']     = trim($_POST['dentist_name']       ?? '');
    $form['treatment_type']   = trim($_POST['treatment_type']     ?? '');
    $form['notes']            = trim($_POST['notes']              ?? '');

    if (!$form['patient_id'])       $errors[] = 'Please select a patient.';
    if (!$form['appointment_date']) $errors[] = 'Appointment date is required.';
    if (!$form['appointment_time']) $errors[] = 'Appointment time is required.';
    if (!$form['dentist_name'])     $errors[] = 'Please select a dentist.';
    if (!in_array($form['dentist_name'], $dentists, true)) $errors[] = 'Invalid dentist selected.';

    if (empty($errors)) {
        $stmt = $conn->prepare(
            "INSERT INTO appointments (patient_id, appointment_date, appointment_time, dentist_name, treatment_type, notes)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            'isssss',
            $form['patient_id'],
            $form['appointment_date'],
            $form['appointment_time'],
            $form['dentist_name'],
            $form['treatment_type'],
            $form['notes']
        );
        if ($stmt->execute()) {
            $success = 'Appointment booked successfully!';
            // Reset form but keep patient
            $keepPatient = $form['patient_id'];
            $form = array_fill_keys(array_keys($form), '');
            $form['patient_id'] = $keepPatient;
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
<title>Book Appointment — Royal Dental Clinic</title>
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
        <span class="topbar-title">Book Appointment</span>
      </div>
      <div class="topbar-right">
        <div class="topbar-user"><i class="fas fa-user-circle"></i><span><?= esc($_SESSION['full_name']) ?></span></div>
      </div>
    </div>

    <div class="page-content">
      <div class="page-header">
        <h2><i class="fas fa-calendar-plus"></i> Book New Appointment</h2>
        <a href="<?= BASE_URL ?>appointments/reminders.php" class="btn btn-outline btn-sm">
          <i class="fas fa-bell"></i> View Reminders
        </a>
      </div>

      <?php if ($success): ?>
        <div class="alert alert-success">
          <i class="fas fa-check-circle"></i> <?= esc($success) ?>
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
          <h3><i class="fas fa-calendar-alt"></i> Appointment Details</h3>
        </div>
        <div class="card-body">
          <form method="POST" action="" novalidate>
            <div class="form-grid">

              <div class="form-group full">
                <label for="patient_id">Patient <span class="req">*</span></label>
                <select id="patient_id" name="patient_id" required>
                  <option value="">— Select Patient —</option>
                  <?php
                  if ($allPatients) {
                      $allPatients->data_seek(0);
                      while ($p = $allPatients->fetch_assoc()):
                  ?>
                  <option value="<?= $p['id'] ?>"
                          <?= (int)$form['patient_id'] === (int)$p['id'] ? 'selected' : '' ?>>
                    <?= esc($p['patient_id']) ?> — <?= esc($p['full_name']) ?>
                  </option>
                  <?php endwhile; } ?>
                </select>
              </div>

              <div class="form-group">
                <label for="appointment_date">Appointment Date <span class="req">*</span></label>
                <input type="date" id="appointment_date" name="appointment_date"
                       value="<?= esc($form['appointment_date']) ?>"
                       min="<?= date('Y-m-d') ?>" required>
              </div>

              <div class="form-group">
                <label for="appointment_time">Appointment Time <span class="req">*</span></label>
                <input type="time" id="appointment_time" name="appointment_time"
                       value="<?= esc($form['appointment_time']) ?>" required>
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

              <div class="form-group">
                <label for="treatment_type">Treatment Type</label>
                <input type="text" id="treatment_type" name="treatment_type"
                       value="<?= esc($form['treatment_type']) ?>"
                       placeholder="e.g. Scaling, Root Canal, Filling…">
              </div>

              <div class="form-group full">
                <label for="notes">Notes</label>
                <textarea id="notes" name="notes" rows="3"
                          placeholder="Any special notes or instructions…"><?= esc($form['notes']) ?></textarea>
              </div>

            </div>

            <hr class="divider">
            <div style="display:flex;gap:12px;flex-wrap:wrap">
              <button type="submit" class="btn btn-primary">
                <i class="fas fa-calendar-check"></i> Book Appointment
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
</body>
</html>

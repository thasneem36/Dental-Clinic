<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$errors  = [];
$success = '';
$form    = [
    'full_name'      => '',
    'date_of_birth'  => '',
    'gender'         => '',
    'contact_number' => '',
    'email'          => '',
    'address'        => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['full_name']      = trim($_POST['full_name']      ?? '');
    $form['date_of_birth']  = trim($_POST['date_of_birth']  ?? '');
    $form['gender']         = trim($_POST['gender']         ?? '');
    $form['contact_number'] = trim($_POST['contact_number'] ?? '');
    $form['email']          = trim($_POST['email']          ?? '');
    $form['address']        = trim($_POST['address']        ?? '');

    if ($form['full_name'] === '') $errors[] = 'Full name is required.';
    if ($form['email'] !== '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email address.';
    }

    if (empty($errors)) {
        $patientId = generatePatientId($conn);
        $dob       = $form['date_of_birth'] !== '' ? $form['date_of_birth'] : null;

        $stmt = $conn->prepare(
            "INSERT INTO patients (patient_id, full_name, date_of_birth, gender, contact_number, email, address)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            'sssssss',
            $patientId,
            $form['full_name'],
            $dob,
            $form['gender'],
            $form['contact_number'],
            $form['email'],
            $form['address']
        );

        if ($stmt->execute()) {
            $newId = $stmt->insert_id;
            $stmt->close();
            flashSet('success', 'Patient "' . $form['full_name'] . '" registered successfully (ID: ' . $patientId . ').');
            header('Location: ' . BASE_URL . 'patients/profile.php?id=' . $newId);
            exit;
        } else {
            $errors[] = 'Database error: ' . $stmt->error;
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Patient — Royal Dental Clinic</title>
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
        <span class="topbar-title">Add New Patient</span>
      </div>
      <div class="topbar-right">
        <div class="topbar-user"><i class="fas fa-user-circle"></i><span><?= esc($_SESSION['full_name']) ?></span></div>
      </div>
    </div>

    <div class="page-content">
      <div class="page-header">
        <h2><i class="fas fa-user-plus"></i> Register New Patient</h2>
        <a href="<?= BASE_URL ?>patients/index.php" class="btn btn-outline btn-sm">
          <i class="fas fa-arrow-left"></i> Back to Patients
        </a>
      </div>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
          <i class="fas fa-exclamation-triangle"></i>
          <div>
            <?php foreach ($errors as $e): ?>
              <div><?= esc($e) ?></div>
            <?php endforeach; ?>
          </div>
          <button class="alert-close">&times;</button>
        </div>
      <?php endif; ?>

      <div class="card">
        <div class="card-header">
          <h3><i class="fas fa-id-card"></i> Patient Information</h3>
          <span class="text-muted" style="font-size:13px">
            Patient ID will be generated automatically (e.g., RDC-<?= date('Y') ?>-0001)
          </span>
        </div>
        <div class="card-body">
          <form method="POST" action="" novalidate>
            <div class="form-grid">

              <div class="form-group full">
                <label for="full_name">Full Name <span class="req">*</span></label>
                <input type="text" id="full_name" name="full_name"
                       value="<?= esc($form['full_name']) ?>"
                       placeholder="Enter patient's full name" required autofocus>
              </div>

              <div class="form-group">
                <label for="date_of_birth">Date of Birth</label>
                <input type="date" id="date_of_birth" name="date_of_birth"
                       value="<?= esc($form['date_of_birth']) ?>"
                       max="<?= date('Y-m-d') ?>">
              </div>

              <div class="form-group">
                <label for="gender">Gender</label>
                <select id="gender" name="gender">
                  <option value="">— Select —</option>
                  <?php foreach (['Male','Female','Other'] as $g): ?>
                    <option value="<?= $g ?>" <?= $form['gender'] === $g ? 'selected' : '' ?>><?= $g ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="form-group">
                <label for="contact_number">Contact Number</label>
                <input type="text" id="contact_number" name="contact_number"
                       value="<?= esc($form['contact_number']) ?>"
                       placeholder="e.g. 077 123 4567">
              </div>

              <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email"
                       value="<?= esc($form['email']) ?>"
                       placeholder="patient@email.com">
              </div>

              <div class="form-group full">
                <label for="address">Home Address</label>
                <textarea id="address" name="address" rows="3"
                          placeholder="Full home address"><?= esc($form['address']) ?></textarea>
              </div>

            </div><!-- /form-grid -->

            <hr class="divider">
            <div style="display:flex;gap:12px;flex-wrap:wrap">
              <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Register Patient
              </button>
              <a href="<?= BASE_URL ?>patients/index.php" class="btn btn-outline">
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

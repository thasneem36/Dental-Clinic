<?php
/**
 * Royal Dental Clinic — Database Setup
 * Run this file ONCE in your browser: http://localhost/dental-clinic/setup.php
 * After successful setup, this file can be deleted.
 */

$host = 'localhost';
$user = 'root';
$pass = '';   // Change if your MySQL has a password

$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die("<div style='font-family:sans-serif;color:red;padding:20px'>
        <h2>Connection Failed</h2>
        <p>" . htmlspecialchars($conn->connect_error) . "</p>
        <p>Make sure XAMPP MySQL is running. Edit \$pass in this file if you have a MySQL password.</p>
    </div>");
}

$errors = [];
$success = [];

// 1. Create database
if ($conn->query("CREATE DATABASE IF NOT EXISTS `dental_clinic` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
    $success[] = "Database 'dental_clinic' is ready.";
} else {
    $errors[] = "Create database: " . $conn->error;
}

$conn->select_db('dental_clinic');

// 2. Create tables
$tables = [];

$tables['users'] = "CREATE TABLE IF NOT EXISTS `users` (
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `username`   VARCHAR(50)  NOT NULL UNIQUE,
    `password`   VARCHAR(255) NOT NULL,
    `full_name`  VARCHAR(100) NOT NULL,
    `role`       ENUM('admin','staff') NOT NULL DEFAULT 'staff',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

$tables['patients'] = "CREATE TABLE IF NOT EXISTS `patients` (
    `id`                INT AUTO_INCREMENT PRIMARY KEY,
    `patient_id`        VARCHAR(20)  NOT NULL UNIQUE,
    `full_name`         VARCHAR(100) NOT NULL,
    `date_of_birth`     DATE         DEFAULT NULL,
    `gender`            ENUM('Male','Female','Other') DEFAULT NULL,
    `contact_number`    VARCHAR(20)  DEFAULT NULL,
    `email`             VARCHAR(100) DEFAULT NULL,
    `address`           TEXT         DEFAULT NULL,
    `registration_date` TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

$tables['appointments'] = "CREATE TABLE IF NOT EXISTS `appointments` (
    `id`               INT AUTO_INCREMENT PRIMARY KEY,
    `patient_id`       INT  NOT NULL,
    `appointment_date` DATE NOT NULL,
    `appointment_time` TIME NOT NULL,
    `dentist_name`     VARCHAR(100) NOT NULL,
    `treatment_type`   VARCHAR(150) DEFAULT NULL,
    `status`           ENUM('Scheduled','Completed','Cancelled') DEFAULT 'Scheduled',
    `notes`            TEXT         DEFAULT NULL,
    `created_at`       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

$tables['treatments'] = "CREATE TABLE IF NOT EXISTS `treatments` (
    `id`             INT AUTO_INCREMENT PRIMARY KEY,
    `patient_id`     INT    NOT NULL,
    `appointment_id` INT    DEFAULT NULL,
    `treatment_date` DATE   NOT NULL,
    `treatment_done` TEXT   NOT NULL,
    `dentist_name`   VARCHAR(100)    NOT NULL,
    `cost`           DECIMAL(10,2)   NOT NULL DEFAULT 0.00,
    `notes`          TEXT            DEFAULT NULL,
    `created_at`     TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`patient_id`)     REFERENCES `patients`(`id`)     ON DELETE CASCADE,
    FOREIGN KEY (`appointment_id`) REFERENCES `appointments`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

$tables['payments'] = "CREATE TABLE IF NOT EXISTS `payments` (
    `id`                  INT AUTO_INCREMENT PRIMARY KEY,
    `patient_id`          INT           NOT NULL,
    `treatment_id`        INT           DEFAULT NULL,
    `amount_paid`         DECIMAL(10,2) NOT NULL,
    `payment_date`        DATE          NOT NULL,
    `outstanding_balance` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `notes`               TEXT          DEFAULT NULL,
    `created_at`          TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`patient_id`)  REFERENCES `patients`(`id`)   ON DELETE CASCADE,
    FOREIGN KEY (`treatment_id`) REFERENCES `treatments`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

foreach ($tables as $name => $sql) {
    if ($conn->query($sql)) {
        $success[] = "Table '$name' is ready.";
    } else {
        $errors[] = "Table '$name': " . $conn->error;
    }
}

// 3. Create default users
$defaultUsers = [
    ['admin', 'admin123', 'Clinic In-Charge', 'admin'],
    ['staff', 'staff123', 'Clinic Staff',     'staff'],
];

foreach ($defaultUsers as [$uname, $upass, $uname_full, $urole]) {
    $res = $conn->query("SELECT id FROM users WHERE username = '" . $conn->real_escape_string($uname) . "'");
    if ($res && $res->num_rows === 0) {
        $hash = password_hash($upass, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('ssss', $uname, $hash, $uname_full, $urole);
        if ($stmt->execute()) {
            $success[] = "User '$uname' created (password: <strong>$upass</strong>).";
        } else {
            $errors[] = "User '$uname': " . $stmt->error;
        }
        $stmt->close();
    } else {
        $success[] = "User '$uname' already exists.";
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Setup — Royal Dental Clinic</title>
<style>
  body { font-family: 'Segoe UI', Arial, sans-serif; background: #f0f4f8; margin: 0; padding: 40px 20px; }
  .card { max-width: 640px; margin: auto; background: #fff; border-radius: 12px; box-shadow: 0 4px 24px rgba(0,0,0,.10); overflow: hidden; }
  .card-header { background: linear-gradient(135deg, #0d2137, #1565c0); padding: 30px 36px; color: #fff; }
  .card-header h1 { margin: 0; font-size: 24px; display: flex; align-items: center; gap: 12px; }
  .card-body { padding: 28px 36px; }
  .item { display: flex; align-items: flex-start; gap: 10px; padding: 8px 12px; border-radius: 6px; margin: 4px 0; font-size: 14px; }
  .item.ok  { background: #e8f5e9; color: #1b5e20; }
  .item.err { background: #ffebee; color: #b71c1c; }
  .item i   { margin-top: 2px; }
  .creds { background: #fff8e1; border: 1px solid #ffc107; border-radius: 8px; padding: 18px 20px; margin: 20px 0; }
  .creds h3 { margin: 0 0 12px; color: #e65100; font-size: 15px; }
  table { width: 100%; border-collapse: collapse; }
  th, td { padding: 8px 14px; border: 1px solid #e0e0e0; text-align: left; font-size: 14px; }
  th { background: #f5f5f5; }
  .btn { display: inline-block; margin-top: 22px; padding: 13px 30px; background: #1565c0; color: #fff;
         text-decoration: none; border-radius: 8px; font-size: 15px; font-weight: 600; }
  .btn:hover { background: #0d47a1; }
  .warn { font-size: 12px; color: #666; margin-top: 10px; }
</style>
</head>
<body>
<div class="card">
  <div class="card-header">
    <h1>🦷 Royal Dental Clinic — Setup</h1>
  </div>
  <div class="card-body">
    <?php foreach ($errors as $e): ?>
      <div class="item err"><i>✗</i><?= $e ?></div>
    <?php endforeach; ?>
    <?php foreach ($success as $s): ?>
      <div class="item ok"><i>✓</i><?= $s ?></div>
    <?php endforeach; ?>

    <?php if (empty($errors)): ?>
    <div class="creds">
      <h3>🔑 Default Login Credentials</h3>
      <table>
        <tr><th>Role</th><th>Username</th><th>Password</th></tr>
        <tr><td>Admin</td><td><strong>admin</strong></td><td><strong>admin123</strong></td></tr>
        <tr><td>Staff</td><td><strong>staff</strong></td><td><strong>staff123</strong></td></tr>
      </table>
    </div>
    <a href="login.php" class="btn">Go to Login Page &rarr;</a>
    <p class="warn">You may delete setup.php after first login.</p>
    <?php endif; ?>
  </div>
</div>
</body>
</html>

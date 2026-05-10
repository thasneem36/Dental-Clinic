<?php
/**
 * Admin-only delete endpoint.
 * POST params: type (treatment|payment|appointment), id, patient_id (for redirect)
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();   // Staff get 403

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . 'dashboard.php');
    exit;
}

$type      = $_POST['type']       ?? '';
$id        = intval($_POST['id']  ?? 0);
$patientId = intval($_POST['patient_id'] ?? 0);
$redirect  = BASE_URL . ($patientId ? "patients/profile.php?id=$patientId" : 'dashboard.php');

$allowed = ['treatment', 'payment', 'appointment'];
if (!in_array($type, $allowed, true) || !$id) {
    flashSet('error', 'Invalid delete request.');
    header('Location: ' . $redirect);
    exit;
}

$tableMap = [
    'treatment'   => 'treatments',
    'payment'     => 'payments',
    'appointment' => 'appointments',
];

$table = $tableMap[$type];
$stmt  = $conn->prepare("DELETE FROM `$table` WHERE id = ?");
$stmt->bind_param('i', $id);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    flashSet('success', ucfirst($type) . ' record deleted successfully.');
} else {
    flashSet('error', 'Could not delete that record. It may have already been removed.');
}
$stmt->close();

header('Location: ' . $redirect);
exit;

<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();
requireLogin();

header('Content-Type: application/json');

$pid = intval($_GET['patient_id'] ?? 0);
if (!$pid) {
    echo json_encode([]);
    exit;
}

$res  = $conn->query(
    "SELECT id, appointment_date, appointment_time, treatment_type, dentist_name
     FROM appointments
     WHERE patient_id = $pid AND status = 'Scheduled'
     ORDER BY appointment_date DESC LIMIT 20"
);
$rows = [];
while ($r = $res->fetch_assoc()) {
    $rows[] = [
        'id'    => $r['id'],
        'label' => date('d M Y', strtotime($r['appointment_date']))
                 . ' ' . date('h:i A', strtotime($r['appointment_time']))
                 . ' — ' . ($r['treatment_type'] ?: 'General')
                 . ' (' . $r['dentist_name'] . ')',
    ];
}
echo json_encode($rows);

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
    "SELECT id, treatment_date, treatment_done, cost FROM treatments
     WHERE patient_id = $pid
     ORDER BY treatment_date DESC LIMIT 30"
);
$rows = [];
while ($r = $res->fetch_assoc()) {
    $rows[] = [
        'id'    => $r['id'],
        'label' => date('d M Y', strtotime($r['treatment_date']))
                 . ' — ' . mb_substr($r['treatment_done'], 0, 40)
                 . ' (Rs. ' . number_format((float)$r['cost'], 2) . ')',
    ];
}
echo json_encode($rows);

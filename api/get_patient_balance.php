<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();
requireLogin();

header('Content-Type: application/json');

$pid = intval($_GET['patient_id'] ?? 0);
if (!$pid) {
    echo json_encode(['error' => 'Invalid patient ID']);
    exit;
}

$bal = getPatientBalance($conn, $pid);
echo json_encode([
    'total_cost'  => round($bal['total_cost'],  2),
    'total_paid'  => round($bal['total_paid'],  2),
    'outstanding' => round($bal['outstanding'], 2),
]);

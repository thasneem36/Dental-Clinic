<?php
function generatePatientId(mysqli $conn): string {
    $year   = date('Y');
    $prefix = 'RDC-' . $year . '-';
    $res    = $conn->query(
        "SELECT patient_id FROM patients
         WHERE patient_id LIKE '" . $conn->real_escape_string($prefix) . "%'
         ORDER BY id DESC LIMIT 1"
    );
    $next = 1;
    if ($res && $res->num_rows > 0) {
        $last = $res->fetch_assoc()['patient_id'];
        $next = (int) substr($last, strlen($prefix)) + 1;
    }
    return $prefix . str_pad($next, 4, '0', STR_PAD_LEFT);
}

function getPatientBalance(mysqli $conn, int $patientId): array {
    $r1 = $conn->query(
        "SELECT COALESCE(SUM(cost),0) AS total
         FROM treatments WHERE patient_id = $patientId"
    );
    $totalCost = (float) $r1->fetch_assoc()['total'];

    $r2 = $conn->query(
        "SELECT COALESCE(SUM(amount_paid),0) AS total
         FROM payments WHERE patient_id = $patientId"
    );
    $totalPaid = (float) $r2->fetch_assoc()['total'];

    return [
        'total_cost'  => $totalCost,
        'total_paid'  => $totalPaid,
        'outstanding' => $totalCost - $totalPaid,
    ];
}

function money(float $amount): string {
    return 'Rs. ' . number_format($amount, 2);
}

function fmtDate(?string $date): string {
    return $date ? date('d M Y', strtotime($date)) : '—';
}

function fmtTime(?string $time): string {
    return $time ? date('h:i A', strtotime($time)) : '—';
}

function esc(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function flashSet(string $key, string $msg): void {
    $_SESSION['flash'][$key] = $msg;
}

function flashGet(string $key): string {
    $msg = $_SESSION['flash'][$key] ?? '';
    unset($_SESSION['flash'][$key]);
    return $msg;
}

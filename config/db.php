<?php
// ─── Database credentials ─────────────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // Change if your MySQL has a password
define('DB_NAME', 'dental_clinic');

// ─── Paths ───────────────────────────────────────────────────────────────────
// ROOT_PATH  = absolute filesystem path to the project root
// BASE_URL   = URL prefix for all links
//              Works with: PHP Server extension, XAMPP htdocs, any PHP server
define('ROOT_PATH', dirname(__DIR__));

$_scheme     = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$_host       = $_SERVER['HTTP_HOST'];                          // e.g. localhost:3000
$_docRoot    = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
$_projectDir = str_replace('\\', '/', realpath(dirname(__DIR__)));
$_relPath    = str_replace($_docRoot, '', $_projectDir);       // '' when served from project root (PHP Server ext)
define('BASE_URL', $_scheme . '://' . $_host . $_relPath . '/');
unset($_scheme, $_host, $_docRoot, $_projectDir, $_relPath);

// ─── Connection ───────────────────────────────────────────────────────────────
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    http_response_code(503);
    die('<div style="font-family:sans-serif;padding:30px;color:#c62828">
        <h2>Database connection failed</h2>
        <p>' . htmlspecialchars($conn->connect_error) . '</p>
        <p>Make sure XAMPP MySQL is running and you have run <a href="setup.php">setup.php</a>.</p>
    </div>');
}
$conn->set_charset('utf8mb4');

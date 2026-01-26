<?php
// Shared session and DB bootstrap
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';

if (!isset($_SESSION['employee_code'])) {
    header('Location: login.html');
    exit();
}

$employee_code = $_SESSION['employee_code'];
$employee_name = $_SESSION['full_name'] ?? '';



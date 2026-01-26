<?php
session_start();
require_once '../db.php';

if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header("Location: login.html");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employee_code = $_POST['employee_code'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (!$employee_code || !$new_password || !$confirm_password) {
        $_SESSION['password_error'] = 'All fields are required.';
        header('Location: employees.php');
        exit();
    }

    if ($new_password !== $confirm_password) {
        $_SESSION['password_error'] = 'Passwords do not match.';
        header('Location: employees.php');
        exit();
    }

    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare('UPDATE employees SET password = ? WHERE employee_code = ?');
    $stmt->bind_param('ss', $hashed_password, $employee_code);
    if ($stmt->execute()) {
        $_SESSION['password_success'] = 'Password updated successfully.';
    } else {
        $_SESSION['password_error'] = 'Failed to update password.';
    }
    header('Location: employees.php');
    exit();
}
header('Location: employees.php');
exit(); 
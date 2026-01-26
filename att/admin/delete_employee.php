<?php
session_start();
require_once '../db.php';

// Check if user is admin
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header("Location: login.html");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['employee_id'])) {
    $employee_id = $_POST['employee_id'];
    
    // Delete employee
    $sql = "DELETE FROM employees WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $employee_id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Employee deleted successfully.";
    } else {
        $_SESSION['error'] = "Error deleting employee.";
    }
    
    header("Location: employees.php");
    exit();
} else {
    header("Location: employees.php");
    exit();
}
?> 
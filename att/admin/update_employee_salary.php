<?php
require_once '../db.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set header to return JSON
header('Content-Type: application/json');

// Check if required parameters are present
if (!isset($_POST['employee_code']) || !isset($_POST['gross_salary'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit;
}

$employee_code = $_POST['employee_code'];
$gross_salary = floatval($_POST['gross_salary']);

// Validate salary
if ($gross_salary <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid salary amount']);
    exit;
}

// Update the employee's gross salary
$sql = "UPDATE employees SET gross_salary = ? WHERE employee_code = ?";
$stmt = $conn->prepare($sql);

if ($stmt) {
    $stmt->bind_param('ds', $gross_salary, $employee_code);
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'No employee found with the provided code']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $stmt->error]);
    }
    
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
}

$conn->close();
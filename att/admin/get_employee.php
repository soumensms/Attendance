<?php
ob_clean();
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../db.php';

// Handle search request
if (isset($_POST['search'])) {
    $search = '%' . $_POST['search'] . '%';
    $stmt = $conn->prepare("SELECT employee_code, first_name, last_name, gross_salary FROM employees WHERE (employee_code LIKE ? OR first_name LIKE ? OR last_name LIKE ?) AND (deleted IS NULL OR deleted = 0) ORDER BY first_name, last_name");
    
    if (!$stmt) {
        echo json_encode(['error' => 'Database error: ' . $conn->error]);
        exit;
    }
    
    $stmt->bind_param("sss", $search, $search, $search);

    if (!$stmt->execute()) {
        echo json_encode(['error' => 'Database error: ' . $stmt->error]);
        exit;
    }

    $result = $stmt->get_result();
    $employees = [];
    while ($row = $result->fetch_assoc()) {
        $employees[] = $row;
    }
    echo json_encode($employees);
    exit;
}

// Handle single employee lookup
if (isset($_GET['code'])) {
    $code = trim(strtolower($_GET['code']));
    $stmt = $conn->prepare("SELECT * FROM employees WHERE LOWER(TRIM(employee_code)) = ? AND (deleted IS NULL OR deleted = 0) LIMIT 1");
    
    if (!$stmt) {
        echo json_encode(['error' => 'Database error: ' . $conn->error]);
        exit;
    }
    
    $stmt->bind_param("s", $code);

    if (!$stmt->execute()) {
        echo json_encode(['error' => 'Database error: ' . $stmt->error]);
        exit;
    }

    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        echo json_encode(['error' => 'Employee not found']);
        exit;
    }

    $row = $result->fetch_assoc();
    echo json_encode($row);
    exit;
}

echo json_encode(['error' => 'Invalid request']);
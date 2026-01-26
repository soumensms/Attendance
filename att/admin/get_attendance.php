<?php
session_start();
require_once '../db.php';

// Check if user is admin
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

// Role check: Only allow managers
if ($_SESSION['role'] !== 'manager') {
    header('Location: dashboard.php');
    exit();
}

if (isset($_GET['id'])) {
    $attendance_id = $_GET['id'];
    
    // Prepare SQL statement
    $sql = "SELECT * FROM attendance WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $attendance_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $attendance = $result->fetch_assoc();
        
        // Format dates and times for form inputs
        $attendance['date'] = date('Y-m-d', strtotime($attendance['punch_in_time']));
        $attendance['check_in'] = date('H:i', strtotime($attendance['punch_in_time']));
        $attendance['check_out'] = $attendance['punch_out_time'] ? date('H:i', strtotime($attendance['punch_out_time'])) : '';
        
        header('Content-Type: application/json');
        echo json_encode($attendance);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Attendance record not found']);
    }
    
    $stmt->close();
} else {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Attendance ID not provided']);
}
?>
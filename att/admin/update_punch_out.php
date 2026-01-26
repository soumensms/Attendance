<?php
session_start();
require_once '../db.php';

// Set content type to JSON
header('Content-Type: application/json');

// Check if user is logged in and is a manager
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Allow both managers and admins to perform manual punch-out
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['manager', 'admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Only managers or admins can perform this action']);
    exit();
}

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Get and validate input data
$attendance_id = isset($_POST['attendance_id']) ? (int)$_POST['attendance_id'] : 0;
$employee_code = isset($_POST['employee_code']) ? trim($_POST['employee_code']) : '';
$punch_out_time = isset($_POST['punch_out_time']) ? trim($_POST['punch_out_time']) : '';
$punch_date = isset($_POST['punch_date']) ? trim($_POST['punch_date']) : date('Y-m-d'); // Default to today if not provided

// Validate required fields
if (empty($attendance_id) || empty($employee_code) || empty($punch_out_time)) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit();
}

// Validate punch out time format (HH:MM)
if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $punch_out_time)) {
    echo json_encode(['success' => false, 'message' => 'Invalid time format']);
    exit();
}

try {
    // Use provided date for punch out
    $punch_date = date('Y-m-d', strtotime($punch_date)); // Ensure proper date format
    
    // Combine date and time for punch out timestamp
    $punch_out_datetime = $punch_date . ' ' . $punch_out_time . ':00';
    
    // Verify the attendance record exists and belongs to the employee
    $verify_sql = "SELECT id, punch_in_time, punch_out_time FROM attendance 
                   WHERE id = ? AND employee_code = ? AND DATE(punch_in_time) = ?";
    $verify_stmt = $conn->prepare($verify_sql);
    if ($verify_stmt === false) {
        error_log("DB prepare failed (verify): " . $conn->error);
        echo json_encode(["success" => false, "message" => "Database error preparing verify statement", "error_details" => $conn->error]);
        exit();
    }
    $verify_stmt->bind_param("iss", $attendance_id, $employee_code, $punch_date);
    if (!$verify_stmt->execute()) {
        error_log("DB execute failed (verify): " . $verify_stmt->error);
        echo json_encode(["success" => false, "message" => "Database error executing verify statement", "error_details" => $verify_stmt->error]);
        exit();
    }

    // Prefer get_result() when available (mysqlnd); otherwise fallback to bind_result
    $verify_result = $verify_stmt->get_result();
    if ($verify_result !== false) {
        if ($verify_result->num_rows === 0) {
            echo json_encode(["success" => false, "message" => "Attendance record not found"]);
            exit();
        }
        $attendance_record = $verify_result->fetch_assoc();
    } else {
        // Fallback: use bind_result
        $verify_stmt->store_result();
        if ($verify_stmt->num_rows === 0) {
            echo json_encode(["success" => false, "message" => "Attendance record not found"]);
            exit();
        }
        $verify_stmt->bind_result($v_id, $v_punch_in, $v_punch_out);
        $verify_stmt->fetch();
        $attendance_record = [
            'id' => $v_id,
            'punch_in_time' => $v_punch_in,
            'punch_out_time' => $v_punch_out
        ];
    }
    
    // Check if punch out already exists
    if (!empty($attendance_record['punch_out_time'])) {
        echo json_encode(["success" => false, "message" => "Punch out already exists for this record"]);
        exit();
    }
    
    // Validate punch out time is after punch in time
    $punch_in_time = $attendance_record['punch_in_time'];
    $punch_out_datetime_obj = new DateTime($punch_out_datetime);
    $punch_in_datetime_obj = new DateTime($punch_in_time);
    
    if ($punch_out_datetime_obj <= $punch_in_datetime_obj) {
        echo json_encode(["success" => false, "message" => "Punch out time must be after punch in time"]);
        exit();
    }
    
    // Update the attendance record with punch out time
    $update_sql = "UPDATE attendance SET punch_out_time = ? WHERE id = ?";
    $update_stmt = $conn->prepare($update_sql);
    if ($update_stmt === false) {
        error_log("DB prepare failed (update): " . $conn->error);
        echo json_encode(["success" => false, "message" => "Database error preparing update statement", "error_details" => $conn->error]);
        exit();
    }
    $update_stmt->bind_param("si", $punch_out_datetime, $attendance_id);
    
    if ($update_stmt->execute()) {
        // Log the action (optional) only if logs table exists
        $check = $conn->query("SHOW TABLES LIKE 'logs'");
        if ($check && $check->num_rows > 0) {
            $log_sql = "INSERT INTO logs (user_id, action, details, created_at) VALUES (?, 'MANUAL_PUNCH_OUT', ?, NOW())";
            $log_stmt = $conn->prepare($log_sql);
            if ($log_stmt !== false) {
                $log_details = "Manual punch out by user {$_SESSION['user_id']} for employee {$employee_code} at {$punch_out_time}";
                $log_stmt->bind_param("is", $_SESSION['user_id'], $log_details);
                $log_stmt->execute();
            } else {
                error_log("DB prepare failed (log): " . $conn->error);
            }
        }
        
        echo json_encode([
            "success" => true, 
            "message" => "Punch out time added successfully",
            "punch_out_time" => $punch_out_time,
            "attendance_id" => $attendance_id,
            "employee_code" => $employee_code,
            "punch_date" => $punch_date
        ]);
    } else {
        error_log("Database update failed: " . $update_stmt->error);
        echo json_encode(["success" => false, "message" => "Failed to update attendance record", "error_details" => $update_stmt->error]);
    }
    
} catch (Exception $e) {
    error_log("Error in update_punch_out.php: " . $e->getMessage());
    echo json_encode([
        "success" => false, 
        "message" => "An error occurred while processing the request", 
        "error_details" => $e->getMessage(),
        "trace" => $e->getTraceAsString()
    ]);
}

$conn->close();
?>

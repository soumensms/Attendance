<?php
require_once '../db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Invalid request']);
    exit;
}

$employee_code = $_POST['employee_code'] ?? '';
$leave_type = $_POST['leave_type'] ?? '';
$new_balance = $_POST['new_balance'] ?? '';

if (!$employee_code || !$leave_type || !is_numeric($new_balance)) {
    echo json_encode(['error' => 'Missing or invalid parameters']);
    exit;
}

// Validate leave type
$valid_leave_types = ['CL', 'SL', 'PL', 'ML', 'PAL', 'BL', 'CO', 'MRL', 'HL'];
if (!in_array($leave_type, $valid_leave_types)) {
    echo json_encode(['error' => 'Invalid leave type']);
    exit;
}

// Determine current financial year
$today = date('Y-m-d');
$month = (int)date('m');
$year = (int)date('Y');

if ($month >= 4) {
    $fy_start = date('Y-04-01');
    $fy_end = date('Y-03-31', strtotime('+1 year', strtotime($fy_start)));
} else {
    $fy_start = date('Y-04-01', strtotime('-1 year'));
    $fy_end = date('Y-03-31');
}

// Find the current balance record
$sql = "SELECT id FROM employee_leave_balances 
        WHERE employee_code = ? 
        AND financial_year_start <= ? 
        AND financial_year_end >= ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('sss', $employee_code, $today, $today);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    // Update the specific leave type column
    $update_field = "`$leave_type` = ?";
    $upd = $conn->prepare("UPDATE employee_leave_balances SET $update_field WHERE id = ?");
    $upd->bind_param('di', $new_balance, $row['id']);
    
    if ($upd->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['error' => 'Failed to update balance: ' . $conn->error]);
    }
} else {
    // No balance record found, create one with default values
    $insert_sql = "INSERT INTO employee_leave_balances 
                  (employee_code, CL, SL, PL, ML, PAL, BL, CO, MRL, HL, financial_year_start, financial_year_end) 
                  VALUES (?, 0, 0, 0, 0, 0, 0, 0, 0, 0, ?, ?)"; 
    $insert_stmt = $conn->prepare($insert_sql);
    $insert_stmt->bind_param("sss", $employee_code, $fy_start, $fy_end);
    
    if ($insert_stmt->execute()) {
        // Now update the specific leave type
        $balance_id = $conn->insert_id;
        $update_field = "`$leave_type` = ?";
        $upd = $conn->prepare("UPDATE employee_leave_balances SET $update_field WHERE id = ?");
        $upd->bind_param('di', $new_balance, $balance_id);
        
        if ($upd->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['error' => 'Failed to update new balance: ' . $conn->error]);
        }
    } else {
        echo json_encode(['error' => 'Failed to create balance record: ' . $conn->error]);
    }
}
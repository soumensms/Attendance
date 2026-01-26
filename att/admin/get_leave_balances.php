<?php
require_once '../db.php';
header('Content-Type: application/json');

$employee_code = $_GET['employee_code'] ?? '';
if (!$employee_code) {
    echo json_encode([]);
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

// Get all leave balances for the current financial year
$sql = "SELECT * FROM employee_leave_balances 
        WHERE employee_code = ? 
        AND financial_year_start <= ? 
        AND financial_year_end >= ? 
        ORDER BY financial_year_end DESC LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param('sss', $employee_code, $today, $today);
$stmt->execute();
$result = $stmt->get_result();

$balances = [];
$leave_types = ['CL', 'SL', 'PL', 'ML', 'PAL', 'BL', 'CO', 'MRL', 'HL'];

if ($row = $result->fetch_assoc()) {
    foreach ($leave_types as $type) {
        $balances[] = [
            'leave_type' => $type,
            'balance' => $row[$type],
            'period' => $row['financial_year_start'] . ' to ' . $row['financial_year_end']
        ];
    }
} else {
    // No balance record found, create one with default values
    $insert_sql = "INSERT INTO employee_leave_balances 
                  (employee_code, CL, SL, PL, ML, PAL, BL, CO, MRL, HL, financial_year_start, financial_year_end) 
                  VALUES (?, 0, 0, 0, 0, 0, 0, 0, 0, 0, ?, ?)"; 
    $insert_stmt = $conn->prepare($insert_sql);
    $insert_stmt->bind_param("sss", $employee_code, $fy_start, $fy_end);
    $insert_stmt->execute();
    
    // Return default values
    foreach ($leave_types as $type) {
        $balances[] = [
            'leave_type' => $type,
            'balance' => 0,
            'period' => $fy_start . ' to ' . $fy_end
        ];
    }
}

echo json_encode($balances);
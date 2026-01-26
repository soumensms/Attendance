<?php
session_start();
require_once '../db.php';

header('Content-Type: application/json');

if ($_SESSION['role'] !== 'manager') {
    $page_title='Salary Management';
    $active_page='salary';
    include __DIR__ . '/includes/header.php';
    echo '<div class="container-fluid"><div class="alert alert-danger text-center mt-5" style="font-size:1.5rem;">You are not authorized to access this page.</div></div>';
    include __DIR__ . '/includes/footer.php';
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $leave_id = (int) ($_POST['leave_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($leave_id && in_array($action, ['approve', 'reject'])) {
        // Fetch leave application details
        $leave_sql = "SELECT * FROM leave_applications WHERE id = ?";
        $leave_stmt = $conn->prepare($leave_sql);
        $leave_stmt->bind_param("i", $leave_id);
        $leave_stmt->execute();
        $leave_result = $leave_stmt->get_result();
        if ($leave_result->num_rows === 0) {
            http_response_code(404);
            echo json_encode(['error' => 'Leave application not found']);
            exit;
        }
        $leave = $leave_result->fetch_assoc();
        $employee_code = $leave['employee_code'];
        $leave_type = $leave['leave_type'];
        $start_date = $leave['start_date'];
        $end_date = $leave['end_date'];
        $duration = isset($leave['duration']) && $leave['duration'] > 0
            ? (int)$leave['duration']
            : (new DateTime($start_date))->diff(new DateTime($end_date))->days + 1;

        // Define leave types that require balance check/deduction
        $deduct_types = ['CL', 'SL', 'PL', 'ML', 'PAL', 'BL', 'CO', 'MRL', 'HL'];

        // Only deduct for approval
        if ($action === 'approve' && in_array($leave_type, $deduct_types)) {
            // For all types, use April–March financial year
            $month = (int)date('m', strtotime($start_date));
            $year = (int)date('Y', strtotime($start_date));
            if ($month >= 4) {
                $fy_start = date('Y-04-01', strtotime($start_date));
                $fy_end = date('Y-03-31', strtotime('+1 year', strtotime($fy_start)));
            } else {
                $fy_start = date('Y-04-01', strtotime('-1 year', strtotime($start_date)));
                $fy_end = date('Y-03-31', strtotime($start_date));
            }
            
            // Get current leave balance
            $bal_sql = "SELECT * FROM employee_leave_balances WHERE employee_code = ? AND financial_year_start <= ? AND financial_year_end >= ?";
            $bal_stmt = $conn->prepare($bal_sql);
            $bal_stmt->bind_param("sss", $employee_code, $start_date, $end_date);
            $bal_stmt->execute();
            $bal_result = $bal_stmt->get_result();
            
            if ($bal_result->num_rows === 0) {
                // No balance record found, create one with default values
                $insert_sql = "INSERT INTO employee_leave_balances 
                              (employee_code, CL, SL, PL, ML, PAL, BL, CO, MRL, HL, financial_year_start, financial_year_end) 
                              VALUES (?, 0, 0, 0, 0, 0, 0, 0, 0, 0, ?, ?)"; 
                $insert_stmt = $conn->prepare($insert_sql);
                $insert_stmt->bind_param("sss", $employee_code, $fy_start, $fy_end);
                $insert_stmt->execute();
                
                // Get the newly created balance record
                $bal_stmt->execute();
                $bal_result = $bal_stmt->get_result();
                
                if ($bal_result->num_rows === 0) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Failed to create leave balance record.']);
                    exit;
                }
            }
            
            $balance_row = $bal_result->fetch_assoc();
            $current_balance = $balance_row[$leave_type];
            
            // Check if sufficient balance is available
            if ($current_balance < $duration) {
                http_response_code(400);
                echo json_encode(['error' => "Insufficient $leave_type balance. Available: $current_balance, Required: $duration"]);
                exit;
            }
            
            // Deduct leave from balance
            $new_balance = $current_balance - $duration;
            $update_field = "`$leave_type` = ?";
            $upd_sql = "UPDATE employee_leave_balances SET $update_field WHERE id = ?";
            $upd_stmt = $conn->prepare($upd_sql);
            $upd_stmt->bind_param("di", $new_balance, $balance_row['id']);
            $upd_stmt->execute();
        }

        // Approve/reject the leave
        $status = $action === 'approve' ? 'approved' : 'rejected';
        $stmt = $conn->prepare("UPDATE leave_applications SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $leave_id);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'status' => $status]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to update status']);
        }
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid parameters']);
    }
}

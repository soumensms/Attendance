<?php
session_start();
require_once '../db.php';

// Ensure only managers can perform this
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'manager') {
    $_SESSION['error_message'] = 'Unauthorized';
    header('Location: attendance.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: attendance.php');
    exit();
}

$employee_code = trim($_POST['employee_code'] ?? '');
$date_str = trim($_POST['date'] ?? '');
$redirect_employee_code = trim($_POST['redirect_employee_code'] ?? $employee_code);
$redirect_month = trim($_POST['redirect_month'] ?? '');
$redirect_year = trim($_POST['redirect_year'] ?? '');
$chosen_leave_type = trim($_POST['leave_type'] ?? '');

if ($employee_code === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_str)) {
    $_SESSION['error_message'] = 'Invalid employee or date';
    header('Location: attendance.php');
    exit();
}

try {
    $date = new DateTime($date_str);
    $month = (int)$date->format('n');
    if ($month >= 4) {
        $fy_start = $date->format('Y') . '-04-01';
        $fy_end = date('Y-03-31', strtotime('+1 year', strtotime($fy_start)));
    } else {
        $fy_end = $date->format('Y') . '-03-31';
        $fy_start = date('Y-04-01', strtotime('-1 year', strtotime($fy_end)));
    }

    // Ensure leave balance row exists
    $ensureSql = "INSERT INTO employee_leave_balances (employee_code, CL, SL, PL, ML, PAL, BL, CO, MRL, HL, financial_year_start, financial_year_end)
                  SELECT ?, 0, 0, 0, 0, 0, 0, 0, 0, 0, ?, ? FROM DUAL
                  WHERE NOT EXISTS (
                      SELECT 1 FROM employee_leave_balances
                      WHERE employee_code = ? AND financial_year_start = ? AND financial_year_end = ?
                  )";
    $ensure = $conn->prepare($ensureSql);
    $ensure->bind_param('ssssss', $employee_code, $fy_start, $fy_end, $employee_code, $fy_start, $fy_end);
    $ensure->execute();
    $ensure->close();

    // Fetch balances
    $bal_sql = "SELECT * FROM employee_leave_balances WHERE employee_code = ? AND financial_year_start = ? AND financial_year_end = ?";
    $bal_stmt = $conn->prepare($bal_sql);
    $bal_stmt->bind_param('sss', $employee_code, $fy_start, $fy_end);
    $bal_stmt->execute();
    $balance = $bal_stmt->get_result()->fetch_assoc();
    $bal_stmt->close();

    if (!$balance) {
        throw new Exception('Could not load leave balance row');
    }

    // Determine leave type to use
    $priority = ['CL','SL','PL','CO','HL','PAL','BL','MRL','ML'];
    if ($chosen_leave_type !== '') {
        $priority = [$chosen_leave_type];
    }
    $use_type = '';
    foreach ($priority as $lt) {
        if (!array_key_exists($lt, $balance)) continue;
        if ((float)$balance[$lt] >= 1.0) { $use_type = $lt; break; }
    }

    if ($use_type === '') {
        $_SESSION['error_message'] = 'No sufficient leave balance available to cover this absence.';
        $qs = [];
        if ($redirect_employee_code !== '') $qs[] = 'employee_code=' . urlencode($redirect_employee_code);
        if ($redirect_month !== '') $qs[] = 'month=' . urlencode($redirect_month);
        if ($redirect_year !== '') $qs[] = 'year=' . urlencode($redirect_year);
        $qs = empty($qs) ? '' : ('?' . implode('&', $qs));
        header('Location: attendance.php' . $qs);
        exit();
    }

    // Resolve employee_id from employee_code
    $emp_id_sql = "SELECT employee_id FROM employees WHERE employee_code = ? LIMIT 1";
    $emp_id_stmt = $conn->prepare($emp_id_sql);
    $emp_id_stmt->bind_param('s', $employee_code);
    $emp_id_stmt->execute();
    $emp_row = $emp_id_stmt->get_result()->fetch_assoc();
    $emp_id_stmt->close();
    if (!$emp_row) {
        throw new Exception('Employee not found for code ' . $employee_code);
    }

    // Insert approved leave application for that single day (no duration column in schema)
    $insert_leave_sql = "INSERT INTO leave_applications (employee_id, employee_code, leave_type, start_date, end_date, reason, status, created_at)
                         VALUES (?, ?, ?, ?, ?, ?, 'approved', NOW())";
    $reason = 'Auto-approved leave for absence on ' . $date->format('Y-m-d');
    $ins_stmt = $conn->prepare($insert_leave_sql);
    $ins_stmt->bind_param('isssss', $emp_row['employee_id'], $employee_code, $use_type, $date_str, $date_str, $reason);
    $ins_stmt->execute();
    $ins_stmt->close();

    // Deduct 1 day from balance
    $new_balance = max(0.0, ((float)$balance[$use_type]) - 1.0);
    $upd_sql = "UPDATE employee_leave_balances SET `$use_type` = ? WHERE id = ?";
    $upd_stmt = $conn->prepare($upd_sql);
    $upd_stmt->bind_param('di', $new_balance, $balance['id']);
    $upd_stmt->execute();
    $upd_stmt->close();

    $_SESSION['success_message'] = "Applied and approved $use_type for $employee_code on " . $date->format('d M Y') . '.';
} catch (Exception $ex) {
    $_SESSION['error_message'] = 'Failed to apply leave: ' . $ex->getMessage();
}

// Redirect back preserving filters
$query = [];
if ($redirect_employee_code !== '') $query[] = 'employee_code=' . urlencode($redirect_employee_code);
if ($redirect_month !== '') $query[] = 'month=' . urlencode($redirect_month);
if ($redirect_year !== '') $query[] = 'year=' . urlencode($redirect_year);
$qs = empty($query) ? '' : ('?' . implode('&', $query));
header('Location: attendance.php' . $qs);
exit();



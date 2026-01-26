<?php
session_start();
require_once '../db.php';

// Check if user is admin
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header("Location: login.html");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $employee_code = $_POST['employee_code'];
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $designation = $_POST['designation'];
    $id_proof_type = $_POST['id_proof_type'];
    $id_proof_number = $_POST['id_proof_number'];
    $department_name = $_POST['department_name'];
    $hire_date = $_POST['hire_date'];
    $password = '';
    $status = $_POST['status'];
    $parent_name = $_POST['parent_name'];
    $dob = $_POST['dob'];
    $gender = $_POST['gender'];
    $marital_status = $_POST['marital_status'];
    $blood_group = $_POST['blood_group'];
    $alt_numbers = $_POST['alt_numbers'];
    $emergency_name = $_POST['emergency_name'];
    $emergency_relation = $_POST['emergency_relation'];
    $emergency_contact = $_POST['emergency_contact'];
    $pan = $_POST['pan'];
    $bank_account = $_POST['bank_account'];
    $ifsc = $_POST['ifsc'];
    $pf_number = $_POST['pf_number'];
    $esi_number = $_POST['esi_number'];
    $employment_type = $_POST['employment_type'];
    $work_location = $_POST['work_location'];
    $reporting_manager = $_POST['reporting_manager'];
    $official_email = $_POST['official_email'];
    $punch_in_time = !empty($_POST['punch_in_time']) ? $_POST['punch_in_time'] : null;
    $punch_out_time = !empty($_POST['punch_out_time']) ? $_POST['punch_out_time'] : null;
    $deleted = 0;
    $bank_name = '';
    $branch_name = '';
    // Handle photo upload
    $photo = null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == UPLOAD_ERR_OK) {
        $target_dir = '../uploads/';
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $photo_name = 'employee_' . uniqid() . '.' . $ext;
        $target_file = $target_dir . $photo_name;
        if (move_uploaded_file($_FILES['photo']['tmp_name'], $target_file)) {
            $photo = 'uploads/' . $photo_name;
        }
    }

    // Prepare SQL statement
    $sql = "INSERT INTO employees (
        employee_code, first_name, last_name, email, phone, address, designation, id_proof_type, id_proof_number, department_name, hire_date, password, status, parent_name, dob, gender, marital_status, blood_group, alt_numbers, emergency_name, emergency_relation, emergency_contact, pan, bank_account, ifsc, pf_number, esi_number, employment_type, work_location, reporting_manager, official_email, photo, deleted, bank_name, branch_name, punch_in_time, punch_out_time
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    if (!($stmt = $conn->prepare($sql))) {
        die("SQL error: " . $conn->error);
    }
    $stmt->bind_param(
        "sssssssssssssssssssssssssssssssssssss",
        $employee_code, $first_name, $last_name, $email, $phone, $address, $designation, $id_proof_type, $id_proof_number, $department_name, $hire_date, $password, $status, $parent_name, $dob, $gender, $marital_status, $blood_group, $alt_numbers, $emergency_name, $emergency_relation, $emergency_contact, $pan, $bank_account, $ifsc, $pf_number, $esi_number, $employment_type, $work_location, $reporting_manager, $official_email, $photo, $deleted, $bank_name, $branch_name, $punch_in_time, $punch_out_time
    );

    if ($stmt->execute()) {
        // Get the current financial year for leave balances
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
        
        // Check if employee already has a leave balance record for this financial year
        $check_sql = "SELECT id FROM employee_leave_balances 
                     WHERE employee_code = ? AND financial_year_start = ? AND financial_year_end = ?";
        $check_stmt = $conn->prepare($check_sql);
        if ($check_stmt) {
            $check_stmt->bind_param("sss", $employee_code, $fy_start, $fy_end);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows === 0) {
                // Add entry to employee_leave_balances with 0 balances
                // First, get the next available ID
                $max_id_sql = "SELECT MAX(id) as max_id FROM employee_leave_balances";
                $max_id_result = $conn->query($max_id_sql);
                $next_id = 1; // Default to 1 if no records exist
                
                if ($max_id_result && $max_id_row = $max_id_result->fetch_assoc()) {
                    $next_id = (int)$max_id_row['max_id'] + 1;
                }
                
                $leave_sql = "INSERT INTO employee_leave_balances 
                             (id, employee_code, CL, SL, PL, ML, PAL, BL, CO, MRL, HL, financial_year_start, financial_year_end) 
                             VALUES (?, ?, 0, 0, 0, 0, 0, 0, 0, 0, 0, ?, ?)"; 
                
                $leave_stmt = $conn->prepare($leave_sql);
                if ($leave_stmt) {
                    $leave_stmt->bind_param("isss", $next_id, $employee_code, $fy_start, $fy_end);
                    if (!$leave_stmt->execute()) {
                        error_log("Failed to insert leave balance record: " . $leave_stmt->error);
                    } else {
                        error_log("Successfully inserted leave balance record for employee: " . $employee_code . " with ID: " . $next_id);
                    }
                    $leave_stmt->close();
                } else {
                    error_log("Failed to prepare leave balance statement: " . $conn->error);
                }
            }
            $check_stmt->close();
        } else {
            error_log("Failed to check existing leave balance: " . $conn->error);
        }
        
        $_SESSION['success'] = "Employee added successfully.";
    } else {
        $_SESSION['error'] = "Error adding employee: " . $conn->error;
    }

    $stmt->close();
    header("Location: employees.php");
    exit();
} else {
    header("Location: employees.php");
    exit();
}
?>
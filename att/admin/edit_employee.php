<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}


?>
<?php
require_once '../db.php';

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
    $deleted = isset($_POST['deleted']) ? $_POST['deleted'] : 0;
    $bank_name = isset($_POST['bank_name']) ? $_POST['bank_name'] : '';
    $branch_name = isset($_POST['branch_name']) ? $_POST['branch_name'] : '';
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

    // Start building the SQL query
    $sql = "UPDATE employees SET 
        first_name = ?, 
        last_name = ?, 
        email = ?, 
        phone = ?, 
        address = ?,
        designation = ?,
        id_proof_type = ?, 
        id_proof_number = ?, 
        department_name = ?, 
        hire_date = ?, 
        status = ?,
        parent_name = ?,
        dob = ?,
        gender = ?,
        marital_status = ?,
        blood_group = ?,
        alt_numbers = ?,
        emergency_name = ?,
        emergency_relation = ?,
        emergency_contact = ?,
        pan = ?,
        bank_account = ?,
        ifsc = ?,
        pf_number = ?,
        esi_number = ?,
        employment_type = ?,
        work_location = ?,
        reporting_manager = ?,
        official_email = ?, 
        deleted = ?, 
        bank_name = ?, 
        branch_name = ?,
        punch_in_time = ?,
        punch_out_time = ?";
    $types = "ssssssssssssssssssssssssssssssssss"; // 34 columns
    $params = array(
        $first_name, $last_name, $email, $phone, $address,
        $designation, $id_proof_type, $id_proof_number,
        $department_name, $hire_date, $status,
        $parent_name, $dob, $gender, $marital_status, $blood_group, $alt_numbers, $emergency_name, $emergency_relation, $emergency_contact, $pan, $bank_account, $ifsc, $pf_number, $esi_number, $employment_type, $work_location, $reporting_manager, $official_email,
        $deleted, $bank_name, $branch_name, $punch_in_time, $punch_out_time
    );

    // If password is provided, update it
    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $sql .= ", password = ?";
        $types .= "s";
        $params[] = $password;
    }
    // If a new photo is uploaded, update it
    if ($photo !== null) {
        $sql .= ", photo = ?";
        $types .= "s";
        $params[] = $photo;
    }

    $sql .= " WHERE employee_code = ?";
    $types .= "s";
    $params[] = $employee_code;

    // Debug check for types/params mismatch
    if (strlen($types) !== count($params)) {
        die("Type string length (" . strlen($types) . ") does not match number of params (" . count($params) . ")");
    }

    // Prepare and execute the statement
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Employee updated successfully.";
    } else {
        $_SESSION['error'] = "Error updating employee: " . $conn->error;
    }

    $stmt->close();
    header("Location: employees.php");
    exit();
} else {
    header("Location: employees.php");
    exit();
}
?> 
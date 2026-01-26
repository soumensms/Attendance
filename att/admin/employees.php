<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}


?>
<?php
require_once '../db.php';



// Handle employee deletion
if (isset($_POST['delete_employee'])) {
    $employee_code = $_POST['employee_code'];
    $sql = "UPDATE employees SET deleted = 1 WHERE employee_code = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $employee_code);
    $stmt->execute();
}

// Get all employees
$sql = "SELECT *, CONCAT(first_name, ' ', last_name) as full_name FROM employees WHERE deleted IS NULL OR deleted = 0 ORDER BY first_name, last_name";
$result = $conn->query($sql);
$employees = [];
while ($row = $result->fetch_assoc()) {
    $employees[] = $row;
}
?>

<?php $page_title='Employee Management'; $active_page='employees'; include __DIR__ . '/includes/header.php'; ?>
    <style>
        .action-buttons .btn {
            padding: 0.25rem 0.5rem;
            border-radius: 0.5rem;
            transition: box-shadow 0.2s, transform 0.2s;
        }
        .action-buttons .btn:hover {
            box-shadow: 0 4px 16px rgba(0,0,0,0.10);
            transform: translateY(-2px) scale(1.08);
        }
        .table thead th {
            vertical-align: middle;
            font-size: 1rem;
            font-weight: 600;
            background: linear-gradient(90deg, #f8fafc 0%, #e3f0ff 100%);
            border-top: none;
        }
        .table tbody tr {
            transition: background 0.2s;
        }
        .table tbody tr:hover {
            background: #f0f6ff;
        }
        .card {
            border-radius: 1.25rem;
        }
        .modal-content {
            border-radius: 1.25rem;
        }
        .btn-primary, .btn-warning, .btn-danger {
            border-radius: 0.5rem;
        }
    </style>
<body>

    <div class="container py-4">
        <?php if (isset($_SESSION['password_success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['password_success']; unset($_SESSION['password_success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['password_error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['password_error']; unset($_SESSION['password_error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0"><i class="bi bi-people-fill text-primary me-2"></i>Employee Management</h1>
            <button type="button" class="btn btn-primary shadow rounded-3 px-4 py-2" data-bs-toggle="modal" data-bs-target="#addEmployeeModal">
                <i class="bi bi-plus-lg"></i> Add Employee
            </button>
        </div>
        <!-- Employee List -->
        <div class="card shadow-lg border-0 rounded-4 mb-4">
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="input-group">
                            <input type="text" class="form-control" id="employeeSearch" placeholder="Search by Employee Code or Name..." onkeyup="searchEmployees()">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th><i class="bi bi-person-badge"></i> Employee Code</th>
                                <th><i class="bi bi-person"></i> Name</th>
                                <th><i class="bi bi-envelope"></i> Email</th>
                                <th><i class="bi bi-telephone"></i> Phone</th>
                                <th><i class="bi bi-check-circle"></i> Status</th>
                                <th><i class="bi bi-gear"></i> Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($employees as $employee): ?>
                            <tr>
                                <td>
                                    <a href="#" class="employee-details-link fw-semibold text-primary" data-employee-code="<?php echo htmlspecialchars($employee['employee_code']); ?>" role="button" tabindex="0" aria-label="View details for <?php echo htmlspecialchars($employee['employee_code']); ?>">
                                        <?php echo htmlspecialchars($employee['employee_code']); ?>
                                    </a>
                                </td>
                                <td><?php echo htmlspecialchars($employee['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($employee['email']); ?></td>
                                <td><?php echo htmlspecialchars($employee['phone']); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $employee['status'] === 'active' ? 'success' : 'danger'; ?> px-3 py-2 fs-6">
                                        <?php echo ucfirst($employee['status']); ?>
                                    </span>
                                </td>
                                <td class="action-buttons">
                                    <button type="button" class="btn btn-sm btn-primary shadow-sm me-1" onclick="editEmployee('<?php echo $employee['employee_code']; ?>')" title="Edit"><i class="bi bi-pencil"></i></button>
                                    <button type="button" class="btn btn-sm btn-danger shadow-sm me-1" onclick="deleteEmployee('<?php echo $employee['employee_code']; ?>', '<?php echo htmlspecialchars($employee['full_name']); ?>')" title="Delete"><i class="bi bi-trash"></i></button>
                                    <button type="button" class="btn btn-sm btn-warning shadow-sm me-1" onclick="openPasswordModal('<?php echo $employee['employee_code']; ?>')" title="Set/Change Password"><i class="bi bi-key"></i></button>
                                    <a href="attendance.php?employee_code=<?php echo $employee['employee_code']; ?>" class="btn btn-sm btn-info shadow-sm" title="View Attendance"><i class="bi bi-calendar-check"></i></a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Employee Modal -->
    <div class="modal fade" id="addEmployeeModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Employee</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="add_employee.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <!-- Personal Information -->
                        <div class="mb-3">
                            <label class="form-label">Employee Code</label>
                            <input type="text" class="form-control" name="employee_code" id="new_employee_code" readonly required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">First Name</label>
                                <input type="text" class="form-control" name="first_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Last Name</label>
                                <input type="text" class="form-control" name="last_name" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Date of Birth</label>
                                <input type="date" class="form-control" name="dob">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Gender</label>
                                <select class="form-select" name="gender">
                                    <option value="">Select Gender</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Marital Status</label>
                                <select class="form-select" name="marital_status">
                                    <option value="">Select Status</option>
                                    <option value="Single">Single</option>
                                    <option value="Married">Married</option>
                                    <option value="Divorced">Divorced</option>
                                    <option value="Widowed">Widowed</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea class="form-control" name="address" rows="2" required></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone</label>
                                <input type="tel" class="form-control" name="phone" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Parent Name</label>
                            <input type="text" class="form-control" name="parent_name">
                        </div>
                        <!-- Job Details -->
                        <hr>
                        <h6>Job Details</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Designation</label>
                                <input type="text" class="form-control" name="designation" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Department</label>
                                <input type="text" class="form-control" name="department_name" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Hire Date</label>
                                <input type="date" class="form-control" name="hire_date" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status" required>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Reporting Manager</label>
                                <input type="text" class="form-control" name="reporting_manager">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Official Email</label>
                                <input type="email" class="form-control" name="official_email">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Work Location</label>
                                <input type="text" class="form-control" name="work_location">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Employment Type</label>
                                <input type="text" class="form-control" name="employment_type">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Individual Punch In Time</label>
                                <input type="time" class="form-control" name="punch_in_time">
                                <small class="text-muted">Leave empty to use global default</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Individual Punch Out Time</label>
                                <input type="time" class="form-control" name="punch_out_time">
                                <small class="text-muted">Leave empty to use global default</small>
                            </div>
                        </div>
                        <!-- Identification -->
                        <hr>
                        <h6>Identification</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">ID Proof Type</label>
                                <select class="form-select" name="id_proof_type" required>
                                    <option value="">Select ID Proof Type</option>
                                    <option value="Aadhar Card">Aadhar Card</option>
                                    <option value="PAN Card">PAN Card</option>
                                    <option value="Passport">Passport</option>
                                    <option value="Driving License">Driving License</option>
                                    <option value="Voter ID">Voter ID</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">ID Proof Number</label>
                                <input type="text" class="form-control" name="id_proof_number" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">PAN</label>
                                <input type="text" class="form-control" name="pan">
                            </div>
                        </div>
                        <!-- Emergency Contact -->
                        <hr>
                        <h6>Emergency Contact</h6>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Emergency Name</label>
                                <input type="text" class="form-control" name="emergency_name">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Emergency Relation</label>
                                <input type="text" class="form-control" name="emergency_relation">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Emergency Contact</label>
                                <input type="text" class="form-control" name="emergency_contact">
                            </div>
                        </div>
                        <!-- Bank Details -->
                        <hr>
                        <h6>Bank Details</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Savings Bank Account Number</label>
                                <input type="text" class="form-control" name="bank_account">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">IFSC</label>
                                <input type="text" class="form-control" name="ifsc">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Bank Name</label>
                                <input type="text" class="form-control" name="bank_name" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Branch Name</label>
                                <input type="text" class="form-control" name="branch_name" readonly>
                            </div>
                        </div>
                        <!-- Other Details -->
                        <hr>
                        <h6>Other Details</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Blood Group</label>
                                <select class="form-select" name="blood_group" id="blood_group">
                                   
                                    <option value="A+">A positive (A+)</option>
                                    <option value="A-">A negative (A-)</option>
                                    <option value="B+">B positive (B+)</option>
                                    <option value="B-">B negative (B-)</option>
                                    <option value="AB+">AB positive (AB+)</option>
                                    <option value="AB-">AB negative (AB-)</option>
                                    <option value="O+">O positive (O+)</option>
                                    <option value="O-">O negative (O-)</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Alternate Numbers</label>
                                <input type="text" class="form-control" name="alt_numbers">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">PF Number</label>
                                <input type="text" class="form-control" name="pf_number">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">ESI Number</label>
                                <input type="text" class="form-control" name="esi_number">
                            </div>
                        </div>
                        <!-- Photo -->
                        <hr>
                        <div class="mb-3">
                            <label class="form-label">Photo</label>
                            <input type="file" class="form-control" name="photo" accept="image/*">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Employee</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Employee Modal -->
    <div class="modal fade" id="editEmployeeModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Employee</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="edit_employee.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="employee_code" id="edit_employee_code">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">First Name</label>
                                <input type="text" class="form-control" name="first_name" id="edit_first_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Last Name</label>
                                <input type="text" class="form-control" name="last_name" id="edit_last_name" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" id="edit_email" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone</label>
                                <input type="tel" class="form-control" name="phone" id="edit_phone" required>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                                <label class="form-label">Date of Birth</label>
                                <input type="date" class="form-control" name="dob" id="edit_dob">
                            </div>
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea class="form-control" name="address" id="edit_address" rows="2" required></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Designation</label>
                                <input type="text" class="form-control" name="designation" id="edit_designation" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Department</label>
                                <input type="text" class="form-control" name="department_name" id="edit_department_name" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">ID Proof Type</label>
                                <select class="form-select" name="id_proof_type" id="edit_id_proof_type" required>
                                    <option value="">Select ID Proof Type</option>
                                    <option value="Aadhar Card">Aadhar Card</option>
                                    <option value="PAN Card">PAN Card</option>
                                    <option value="Passport">Passport</option>
                                    <option value="Driving License">Driving License</option>
                                    <option value="Voter ID">Voter ID</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">ID Proof Number</label>
                                <input type="text" class="form-control" name="id_proof_number" id="edit_id_proof_number" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Hire Date</label>
                                <input type="date" class="form-control" name="hire_date" id="edit_hire_date" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status" id="edit_status" required>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Parent Name</label>
                                <input type="text" class="form-control" name="parent_name" id="edit_parent_name">
                            </div>
                            
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Gender</label>
                                <select class="form-select" name="gender" id="edit_gender">
                                    <option value="">Select Gender</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Marital Status</label>
                                <select class="form-select" name="marital_status" id="edit_marital_status">
                                    <option value="">Select Status</option>
                                    <option value="Single">Single</option>
                                    <option value="Married">Married</option>
                                    <option value="Divorced">Divorced</option>
                                    <option value="Widowed">Widowed</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Blood Group</label>
                                <select class="form-select" name="blood_group" id="edit_blood_group">
                                     <option value="A+">A positive (A+)</option>
                                    <option value="A-">A negative (A-)</option>
                                    <option value="B+">B positive (B+)</option>
                                    <option value="B-">B negative (B-)</option>
                                    <option value="AB+">AB positive (AB+)</option>
                                    <option value="AB-">AB negative (AB-)</option>
                                    <option value="O+">O positive (O+)</option>
                                    <option value="O-">O negative (O-)</option>
                                </select>   
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Alternate Numbers</label>
                                <input type="text" class="form-control" name="alt_numbers" id="edit_alt_numbers">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Emergency Name</label>
                                <input type="text" class="form-control" name="emergency_name" id="edit_emergency_name">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Emergency Relation</label>
                                <input type="text" class="form-control" name="emergency_relation" id="edit_emergency_relation">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Emergency Contact</label>
                                <input type="text" class="form-control" name="emergency_contact" id="edit_emergency_contact">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">PAN</label>
                                <input type="text" class="form-control" name="pan" id="edit_pan">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Savings Bank Account Number</label>
                                <input type="text" class="form-control" name="bank_account" id="edit_bank_account">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">IFSC</label>
                                <input type="text" class="form-control" name="ifsc" id="edit_ifsc">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Bank Name</label>
                                <input type="text" class="form-control" name="bank_name" id="edit_bank_name" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Branch Name</label>
                                <input type="text" class="form-control" name="branch_name" id="edit_branch_name" readonly>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">PF Number</label>
                                <input type="text" class="form-control" name="pf_number" id="edit_pf_number">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">ESI Number</label>
                                <input type="text" class="form-control" name="esi_number" id="edit_esi_number">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Employment Type</label>
                                <input type="text" class="form-control" name="employment_type" id="edit_employment_type">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Work Location</label>
                                <input type="text" class="form-control" name="work_location" id="edit_work_location">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Individual Punch In Time</label>
                                <input type="time" class="form-control" name="punch_in_time" id="edit_punch_in_time">
                                <small class="text-muted">Leave empty to use global default</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Individual Punch Out Time</label>
                                <input type="time" class="form-control" name="punch_out_time" id="edit_punch_out_time">
                                <small class="text-muted">Leave empty to use global default</small>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Reporting Manager</label>
                                <input type="text" class="form-control" name="reporting_manager" id="edit_reporting_manager">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Official Email</label>
                                <input type="email" class="form-control" name="official_email" id="edit_official_email">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Photo</label>
                            <input type="file" class="form-control" name="photo" id="edit_photo" accept="image/*">
                            <div id="edit_photo_preview" class="mt-2"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Employee Modal -->
    <div class="modal fade" id="deleteEmployeeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Employee</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete employee <span id="delete_employee_name"></span>?</p>
                    <p class="text-danger">This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <form action="employees.php" method="POST">
                        <input type="hidden" name="employee_code" id="delete_employee_code">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="delete_employee" class="btn btn-danger">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- View Employee Details Modal -->
    <div class="modal fade" id="viewEmployeeModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Details of <span id="view_first_name"></span> <span id="view_last_name"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="employeeDetailsError" class="alert alert-danger d-none"></div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><strong>Employee Code:</strong> <span id="view_employee_code"></span></div>
                        <div class="col-md-6 mb-3"><strong>Email:</strong> <span id="view_email"></span></div>
                        <div class="col-md-6 mb-3"><strong>Phone:</strong> <span id="view_phone"></span></div>
                        <div class="col-md-6 mb-3"><strong>Address:</strong> <span id="view_address"></span></div>
                        <div class="col-md-6 mb-3"><strong>Designation:</strong> <span id="view_designation"></span></div>
                        <div class="col-md-6 mb-3"><strong>Department:</strong> <span id="view_department_name"></span></div>
                        <div class="col-md-6 mb-3"><strong>ID Proof Type:</strong> <span id="view_id_proof_type"></span></div>
                        <div class="col-md-6 mb-3"><strong>ID Proof Number:</strong> <span id="view_id_proof_number"></span></div>
                        <div class="col-md-6 mb-3"><strong>Hire Date:</strong> <span id="view_hire_date"></span></div>
                        <div class="col-md-6 mb-3"><strong>Status:</strong> <span id="view_status"></span></div>
                        <div class="col-md-6 mb-3"><strong>Parent Name:</strong> <span id="view_parent_name"></span></div>
                        <div class="col-md-6 mb-3"><strong>Date of Birth:</strong> <span id="view_dob"></span></div>
                        <div class="col-md-6 mb-3"><strong>Gender:</strong> <span id="view_gender"></span></div>
                        <div class="col-md-6 mb-3"><strong>Marital Status:</strong> <span id="view_marital_status"></span></div>
                        <div class="col-md-6 mb-3"><strong>Blood Group:</strong> <span id="view_blood_group"></span></div>
                        <div class="col-md-6 mb-3"><strong>Alternate Numbers:</strong> <span id="view_alt_numbers"></span></div>
                        <div class="col-md-6 mb-3"><strong>Emergency Name:</strong> <span id="view_emergency_name"></span></div>
                        <div class="col-md-6 mb-3"><strong>Emergency Relation:</strong> <span id="view_emergency_relation"></span></div>
                        <div class="col-md-6 mb-3"><strong>Emergency Contact:</strong> <span id="view_emergency_contact"></span></div>
                        <div class="col-md-6 mb-3"><strong>PAN:</strong> <span id="view_pan"></span></div>
                        <div class="col-md-6 mb-3"><strong>Savings Bank Account Number:</strong> <span id="view_bank_account"></span></div>
                        <div class="col-md-6 mb-3"><strong>IFSC:</strong> <span id="view_ifsc"></span></div>
                        <div class="col-md-6 mb-3"><strong>PF Number:</strong> <span id="view_pf_number"></span></div>
                        <div class="col-md-6 mb-3"><strong>ESI Number:</strong> <span id="view_esi_number"></span></div>
                        <div class="col-md-6 mb-3"><strong>Employment Type:</strong> <span id="view_employment_type"></span></div>
                        <div class="col-md-6 mb-3"><strong>Work Location:</strong> <span id="view_work_location"></span></div>
                        <div class="col-md-6 mb-3"><strong>Reporting Manager:</strong> <span id="view_reporting_manager"></span></div>
                        <div class="col-md-6 mb-3"><strong>Official Email:</strong> <span id="view_official_email"></span></div>
                        <div class="col-md-6 mb-3"><strong>Punch In Time:</strong> <span id="view_punch_in_time"></span></div>
                        <div class="col-md-6 mb-3"><strong>Punch Out Time:</strong> <span id="view_punch_out_time"></span></div>
                        <div class="col-md-6 mb-3"><strong>Photo:</strong> <span id="view_photo"></span></div>
                    </div>
                    
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Set/Change Password Modal -->
    <div class="modal fade" id="passwordModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Set/Change Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="passwordForm" action="set_employee_password.php" method="POST">
                    <input type="hidden" name="employee_code" id="password_employee_code">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">New Password</label>
                            <div class="input-group">
                                <input type="password" class="form-control" name="new_password" id="new_password" required>
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('new_password')"><i class="bi bi-eye"></i></button>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirm Password</label>
                            <div class="input-group">
                                <input type="password" class="form-control" name="confirm_password" id="confirm_password" required>
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('confirm_password')"><i class="bi bi-eye"></i></button>
                            </div>
                        </div>
                        <div id="passwordError" class="text-danger mb-2" style="display:none;">Passwords do not match.</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">Set Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Function to get next employee code
        function getNextEmployeeCode() {
            fetch('get_next_employee_code.php')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('new_employee_code').value = data.code;
                });
        }

        // Get next employee code when add modal is shown
        document.getElementById('addEmployeeModal').addEventListener('show.bs.modal', function () {
            getNextEmployeeCode();
        });

        function editEmployee(employeeCode) {
            // Fetch employee data and populate the edit modal
            fetch(`get_employee.php?code=${employeeCode}`)
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        alert(data.error);
                        return;
                    }
                    
                    // Populate all form fields from employee data
                    document.getElementById('edit_employee_code').value = data.employee_code;
                    document.getElementById('edit_first_name').value = data.first_name || '';
                    document.getElementById('edit_last_name').value = data.last_name || '';
                    document.getElementById('edit_email').value = data.email || '';
                    document.getElementById('edit_phone').value = data.phone || '';
                    document.getElementById('edit_address').value = data.address || '';
                    document.getElementById('edit_designation').value = data.designation || '';
                    document.getElementById('edit_id_proof_type').value = data.id_proof_type || '';
                    document.getElementById('edit_id_proof_number').value = data.id_proof_number || '';
                    document.getElementById('edit_department_name').value = data.department_name || '';
                    document.getElementById('edit_hire_date').value = data.hire_date || '';
                    document.getElementById('edit_status').value = data.status || 'active';
                    
                    // Personal Details
                    document.getElementById('edit_parent_name').value = data.parent_name || '';
                    document.getElementById('edit_dob').value = data.dob || '';
                    document.getElementById('edit_gender').value = data.gender || '';
                    document.getElementById('edit_marital_status').value = data.marital_status || '';
                    document.getElementById('edit_blood_group').value = data.blood_group || '';
                    document.getElementById('edit_alt_numbers').value = data.alt_numbers || '';
                    
                    // Emergency Contact
                    document.getElementById('edit_emergency_name').value = data.emergency_name || '';
                    document.getElementById('edit_emergency_relation').value = data.emergency_relation || '';
                    document.getElementById('edit_emergency_contact').value = data.emergency_contact || '';
                    
                    // Financial Details
                    document.getElementById('edit_pan').value = data.pan || '';
                    document.getElementById('edit_bank_account').value = data.bank_account || '';
                    document.getElementById('edit_ifsc').value = data.ifsc || '';
                    document.getElementById('edit_bank_name').value = data.bank_name || '';
                    document.getElementById('edit_branch_name').value = data.branch_name || '';
                    document.getElementById('edit_pf_number').value = data.pf_number || '';
                    document.getElementById('edit_esi_number').value = data.esi_number || '';
                    
                    // Employment Details
                    document.getElementById('edit_employment_type').value = data.employment_type || '';
                    document.getElementById('edit_work_location').value = data.work_location || '';
                    document.getElementById('edit_reporting_manager').value = data.reporting_manager || '';
                    document.getElementById('edit_official_email').value = data.official_email || '';
                    document.getElementById('edit_punch_in_time').value = data.punch_in_time || '';
                    document.getElementById('edit_punch_out_time').value = data.punch_out_time || '';
                    
                    new bootstrap.Modal(document.getElementById('editEmployeeModal')).show();
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error fetching employee data');
                });
        }

        function deleteEmployee(employeeCode, employeeName) {
            document.getElementById('delete_employee_code').value = employeeCode;
            document.getElementById('delete_employee_name').textContent = employeeName;
            new bootstrap.Modal(document.getElementById('deleteEmployeeModal')).show();
        }
    </script>
    <script>
// Auto-fill Bank Name and Branch Name from IFSC for Add Employee
function fetchBankDetailsByIFSC(ifsc, bankNameField, branchNameField) {
    if (!ifsc || ifsc.length < 5) return;
    fetch('https://ifsc.razorpay.com/' + ifsc)
        .then(response => response.json())
        .then(data => {
            if (data.BANK && data.BRANCH) {
                document.querySelector(bankNameField).value = data.BANK;
                document.querySelector(branchNameField).value = data.BRANCH;
            }
        })
        .catch(() => {});
}

document.addEventListener('DOMContentLoaded', function() {
    // Add Employee Modal
    const ifscInput = document.querySelector('input[name="ifsc"]');
    const bankNameInput = document.querySelector('input[name="bank_name"]');
    const branchNameInput = document.querySelector('input[name="branch_name"]');
    if (ifscInput && bankNameInput && branchNameInput) {
        ifscInput.addEventListener('blur', function() {
            fetchBankDetailsByIFSC(this.value, 'input[name="bank_name"]', 'input[name="branch_name"]');
        });
    }
    // Edit Employee Modal
    const editIfscInput = document.getElementById('edit_ifsc');
    const editBankNameInput = document.getElementById('edit_bank_name');
    const editBranchNameInput = document.getElementById('edit_branch_name');
    if (editIfscInput && editBankNameInput && editBranchNameInput) {
        editIfscInput.addEventListener('blur', function() {
            fetchBankDetailsByIFSC(this.value, '#edit_bank_name', '#edit_branch_name');
        });
    }
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Employee details link click handler
    document.querySelectorAll('.employee-details-link').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const code = this.getAttribute('data-employee-code');
            new bootstrap.Modal(document.getElementById('viewEmployeeModal')).show();
            if (!code) {
                showEmployeeDetailsError('No employee code found.');
                return;
            }
            fetch(`get_employee.php?code=${encodeURIComponent(code)}`)
                .then(response => {
                    if (!response.ok) throw new Error('Network error');
                    return response.json();
                })
                .then(data => {
                    if (data.error) {
                        showEmployeeDetailsError(data.error);
                        return;
                    }
                    showEmployeeDetailsError('');
                    // Fill modal fields
                    Object.keys(data).forEach(key => {
                        const element = document.getElementById(`view_${key}`);
                        if (element) {
                            if (key === 'photo' && data[key]) {
                                element.innerHTML = `<img src="../${data[key]}" alt="Employee Photo" class="img-thumbnail" style="max-width:120px;">`;
                            } else {
                                element.textContent = data[key] || '';
                            }
                        }
                    });
                });
        });
    });

    // Keyboard accessibility
    document.body.addEventListener('keydown', function(e) {
        if ((e.key === 'Enter' || e.key === ' ') && e.target.classList.contains('employee-details-link')) {
            e.preventDefault();
            e.target.click();
        }
    });
});

// Error handling in modal
function showEmployeeDetailsError(message) {
    const errorDiv = document.getElementById('employeeDetailsError');
    const detailsRows = document.querySelectorAll('#viewEmployeeModal .modal-body .row, #viewEmployeeModal .modal-body [class^="col-"]');
    if (!errorDiv) return;
    if (message) {
        errorDiv.textContent = message;
        errorDiv.classList.remove('d-none');
        detailsRows.forEach(row => row.style.display = 'none');
    } else {
        errorDiv.textContent = '';
        errorDiv.classList.add('d-none');
        detailsRows.forEach(row => row.style.display = '');
    }
}

// Password modal functions
function openPasswordModal(employeeCode) {
    document.getElementById('password_employee_code').value = employeeCode;
    document.getElementById('new_password').value = '';
    document.getElementById('confirm_password').value = '';
    document.getElementById('passwordError').style.display = 'none';
    new bootstrap.Modal(document.getElementById('passwordModal')).show();
}

function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    field.type = field.type === 'password' ? 'text' : 'password';
}

// Leave balances functions
function loadLeaveBalances(employeeCode) {
    fetch('get_leave_balances.php?employee_code=' + encodeURIComponent(employeeCode))
        .then(response => response.json())
        .then(data => {
            const rows = document.getElementById('leaveBalancesRows');
            rows.innerHTML = '';
            if (data && Array.isArray(data)) {
                data.forEach(balance => {
                    const row = document.createElement('div');
                    row.className = 'col-md-4 mb-2';
                    row.innerHTML = `
                        <div class="card p-2">
                            <div class="fw-bold">${balance.leave_type}</div>
                            <div>Balance: <span id="bal_${balance.leave_type}">${balance.balance}</span></div>
                            <form class="update-leave-form mt-2" data-leave-type="${balance.leave_type}">
                                <div class="input-group input-group-sm">
                                    <input type="number" step="0.01" class="form-control" name="new_balance" value="${balance.balance}" required>
                                    <button type="submit" class="btn btn-outline-primary btn-sm">Update</button>
                                </div>
                            </form>
                        </div>
                    `;
                    rows.appendChild(row);
                });
                // Add event listeners for update forms
                document.querySelectorAll('.update-leave-form').forEach(form => {
                    form.onsubmit = function(e) {
                        e.preventDefault();
                        const leaveType = form.getAttribute('data-leave-type');
                        const newBalance = form.new_balance.value;
                        fetch('update_leave_balance.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: `employee_code=${encodeURIComponent(employeeCode)}&leave_type=${encodeURIComponent(leaveType)}&new_balance=${encodeURIComponent(newBalance)}`
                        })
                        .then(r => r.json())
                        .then(resp => {
                            if (resp.success) {
                                document.getElementById('bal_' + leaveType).textContent = newBalance;
                                alert('Balance updated!');
                            } else {
                                alert(resp.error || 'Failed to update balance.');
                            }
                        });
                    };
                });
            } else {
                rows.innerHTML = '<div class="text-danger">No leave balances found.</div>';
            }
        });
}

// Employee search function
function searchEmployees() {
    const input = document.getElementById("employeeSearch");
    const filter = input.value.toLowerCase();
    const table = document.querySelector("table");
    const tr = table.getElementsByTagName("tr");

    for (let i = 1; i < tr.length; i++) {
        const tdCode = tr[i].getElementsByTagName("td")[0];
        const tdName = tr[i].getElementsByTagName("td")[1];
        if (tdCode && tdName) {
            const codeText = tdCode.textContent || tdCode.innerText;
            const nameText = tdName.textContent || tdName.innerText;
            if (codeText.toLowerCase().includes(filter) || nameText.toLowerCase().includes(filter)) {
                tr[i].style.display = "";
            } else {
                tr[i].style.display = "none";
            }
        }
    }
}

// Password form validation
document.getElementById('passwordForm').addEventListener('submit', function(e) {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    if (newPassword !== confirmPassword) {
        document.getElementById('passwordError').style.display = 'block';
        e.preventDefault();
    } else {
        document.getElementById('passwordError').style.display = 'none';
    }
});

// Modal event listener for leave balances
const viewEmployeeModal = document.getElementById('viewEmployeeModal');
viewEmployeeModal.addEventListener('show.bs.modal', function (event) {
    const code = document.getElementById('view_employee_code').textContent;
    if (code) loadLeaveBalances(code);
});
</script>
</body>
</html>

<script>
function searchEmployees() {
    var input = document.getElementById("employeeSearch");
    var filter = input.value.toLowerCase();
    var table = document.querySelector("table");
    var tr = table.getElementsByTagName("tr");

    for (var i = 1; i < tr.length; i++) {
        var tdCode = tr[i].getElementsByTagName("td")[0];
        var tdName = tr[i].getElementsByTagName("td")[1];
        if (tdCode && tdName) {
            var codeText = tdCode.textContent || tdCode.innerText;
            var nameText = tdName.textContent || tdName.innerText;
            if (codeText.toLowerCase().indexOf(filter) > -1 || nameText.toLowerCase().indexOf(filter) > -1) {
                tr[i].style.display = "";
            } else {
                tr[i].style.display = "none";
            }
        }
    }
}
</script>
</body>
</html>
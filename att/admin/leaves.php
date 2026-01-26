<?php

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Role check: Only allow managers
if ($_SESSION['role'] !== 'manager') {
    $page_title='Leaves Management';
    $active_page='leaves';
    include __DIR__ . '/includes/header.php';
    echo '<div class="container-fluid"><div class="alert alert-danger text-center mt-5" style="font-size:1.5rem;">You are not authorized to access this page.</div></div>';
    include __DIR__ . '/includes/footer.php';
    exit();
}
?>
<?php
require_once '../db.php';



// Define leave types based on your table structure
$leaveTypes = [
    'CL' => 'Casual Leave',
    'SL' => 'Sick Leave',
    'PL' => 'Privilege Leave',
    'ML' => 'Maternity Leave',
    'PAL' => 'Paternity Leave',
    'BL' => 'Bereavement Leave',
    'CO' => 'Compensatory Off',
    'MRL' => 'Marriage Leave',
    'HL' => 'Half Leave'
];

// Get all employees for the filter dropdown
$employees = [];
$empSql = "SELECT employee_code, CONCAT(first_name, ' ', last_name) as employee_name FROM employees ORDER BY first_name";
$empResult = $conn->query($empSql);
while ($row = $empResult->fetch_assoc()) {
    $employees[$row['employee_code']] = $row['employee_name'];
}

// Get current financial year (assuming April-March)
$currentMonth = date('n');
$currentYear = date('Y');
if ($currentMonth >= 4) { // April or later
    $financialYearStart = date('Y-04-01');
    $financialYearEnd = date('Y-03-31', strtotime('+1 year'));
} else { // January-March
    $financialYearStart = date('Y-04-01', strtotime('-1 year'));
    $financialYearEnd = date('Y-03-31');
}

// Handle add leave balance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_leave_balance'])) {
    $leaveType = $_POST['leave_type'];
    $daysToAdd = (float)$_POST['days_to_add'];
    $financialYearStart = $_POST['financial_year_start'];
    $financialYearEnd = $_POST['financial_year_end'];
    $employeeCode = $_POST['employee_code'] ?? null; // Null means apply to all

    // Validate input
    if ($daysToAdd <= 0) {
        $_SESSION['error'] = "Please enter a positive number of days";
    } elseif (!array_key_exists($leaveType, $leaveTypes)) {
        $_SESSION['error'] = "Invalid leave type selected";
    } else {
        // Prepare condition for specific employee or all
        $whereCondition = "financial_year_start = ? AND financial_year_end = ?";
        $params = [$daysToAdd, $financialYearStart, $financialYearEnd];
        $paramTypes = "dss";

        if ($employeeCode) {
            $whereCondition .= " AND employee_code = ?";
            $params[] = $employeeCode;
            $paramTypes .= "s";
        }

        // First ensure the employee(s) have a record for this financial year
        $checkSql = "INSERT INTO employee_leave_balances (employee_code, CL, SL, PL, ML, PAL, BL, CO, MRL, HL, financial_year_start, financial_year_end)
                     SELECT e.employee_code, 0, 0, 0, 0, 0, 0, 0, 0, 0, ?, ?
                     FROM employees e
                     WHERE " . ($employeeCode ? "e.employee_code = ?" : "1=1") . "
                     AND NOT EXISTS (
                         SELECT 1 FROM employee_leave_balances elb 
                         WHERE elb.employee_code = e.employee_code 
                         AND elb.financial_year_start = ? 
                         AND elb.financial_year_end = ?
                     )";

        $checkParams = [$financialYearStart, $financialYearEnd];
        $checkTypes = "ss";
        if ($employeeCode) {
            $checkParams[] = $employeeCode;
            $checkTypes .= "s";
        }
        $checkParams[] = $financialYearStart;
        $checkParams[] = $financialYearEnd;
        $checkTypes .= "ss";

        $stmt = $conn->prepare($checkSql);
        $stmt->bind_param($checkTypes, ...$checkParams);
        $stmt->execute();
        $stmt->close();

        // Now update the balances
        $updateSql = "UPDATE employee_leave_balances 
                      SET $leaveType = $leaveType + ? 
                      WHERE $whereCondition";
        $stmt = $conn->prepare($updateSql);
        $stmt->bind_param($paramTypes, ...$params);

        if ($stmt->execute()) {
            $target = $employeeCode ? "employee {$employees[$employeeCode]}" : "all employees";
            $_SESSION['success'] = "Successfully added $daysToAdd days of {$leaveTypes[$leaveType]} to $target for FY " .
                date('Y', strtotime($financialYearStart)) . '-' . date('y', strtotime($financialYearEnd));
        } else {
            $_SESSION['error'] = "Failed to update leave balances: " . $conn->error;
        }
        $stmt->close();
    }

    // Redirect to prevent form resubmission
    header("Location: leaves.php");
    exit();
}

// Build the SQL query with filters
$sql = "SELECT l.*, CONCAT(e.first_name, ' ', e.last_name) as employee_name, e.employee_code
        FROM leave_applications l
        JOIN employees e ON l.employee_code = e.employee_code
        WHERE 1=1";

$params = [];
$paramTypes = "";

// Apply filters
if (!empty($_GET['employee_filter'])) {
    $sql .= " AND l.employee_code = ?";
    $params[] = $_GET['employee_filter'];
    $paramTypes .= "s";
}

if (!empty($_GET['status_filter'])) {
    $sql .= " AND l.status = ?";
    $params[] = $_GET['status_filter'];
    $paramTypes .= "s";
}

if (!empty($_GET['leave_type_filter'])) {
    $sql .= " AND l.leave_type = ?";
    $params[] = $_GET['leave_type_filter'];
    $paramTypes .= "s";
}

if (!empty($_GET['date_from'])) {
    $sql .= " AND l.start_date >= ?";
    $params[] = $_GET['date_from'];
    $paramTypes .= "s";
}

if (!empty($_GET['date_to'])) {
    $sql .= " AND l.end_date <= ?";
    $params[] = $_GET['date_to'];
    $paramTypes .= "s";
}

$sql .= " ORDER BY l.start_date DESC";

// Execute the query
if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($paramTypes, ...$params);
    $stmt->execute();
    $leave_applications = $stmt->get_result();
} else {
    $leave_applications = $conn->query($sql);
}

function normalizeStatus($status)
{
    return strtolower($status);
}
?>

<?php $page_title='Leave Requests'; $active_page='leaves'; include __DIR__ . '/includes/header.php'; ?>
    <style>
        .leave-table {
            width: 100%;
            border-collapse: collapse;
        }

        .leave-table th,
        .leave-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #dee2e6;
            vertical-align: middle;
        }

        .leave-table th {
            background-color: #f8f9fa;
            font-weight: 600;
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 14px;
        }

        .action-buttons {
            white-space: nowrap;
        }

        .financial-year-inputs {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        #addLeaveSection {
            transition: all 0.3s ease;
        }

        .toggle-section-btn {
            margin-bottom: 15px;
        }

        .filter-section {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-left: 4px solid #007bff;
        }

        .filter-section .card-header {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            border: none;
        }

        .filter-section .form-label {
            font-weight: 600;
            color: #495057;
        }

        .filter-btn {
            min-width: 45px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .filter-results-info {
            background: #e3f2fd;
            border: 1px solid #bbdefb;
            border-radius: 5px;
            padding: 10px 15px;
            margin-bottom: 15px;
            color: #1565c0;
        }
    </style>
<body>

    <div class="container mt-4">
       

        <!-- Toggle Button for Add Leave Section -->
        <button id="toggleLeaveSection" class="btn btn-primary toggle-section-btn">
            <i class="bi bi-plus-circle"></i> Show Add Leave Balance Section
        </button>

        <!-- Add Leave Balance Form (Initially hidden) -->
        <div id="addLeaveSection" class="card mb-4" style="display: none;">
            <div class="card-header bg-info text-white">
                <i class="bi bi-plus-circle"></i> Add Leave Balance
            </div>
            <div class="card-body">
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?php echo $_SESSION['error'];
                                                    unset($_SESSION['error']); ?></div>
                <?php endif; ?>
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success'];
                                                        unset($_SESSION['success']); ?></div>
                <?php endif; ?>

                <form method="POST" class="row g-3">
                    <div class="col-md-2">
                        <label for="leave_type" class="form-label">Leave Type</label>
                        <select class="form-select" id="leave_type" name="leave_type" required>
                            <?php foreach ($leaveTypes as $code => $name): ?>
                                <option value="<?php echo $code; ?>"><?php echo $name; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="days_to_add" class="form-label">Days to Add</label>
                        <input type="number" step="0.5" class="form-control" id="days_to_add" name="days_to_add" min="0.5" required>
                    </div>
                    <div class="col-md-3">
                        <label for="employee_code" class="form-label">Employee (Leave blank for all)</label>
                        <select class="form-select" id="employee_code" name="employee_code">
                            <option value="">All Employees</option>
                            <?php foreach ($employees as $code => $name): ?>
                                <option value="<?php echo $code; ?>"><?php echo $code . ' - ' . $name; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="financial_year_start" class="form-label">Financial Year Start</label>
                        <input type="date" class="form-control" id="financial_year_start" name="financial_year_start"
                            value="<?php echo $financialYearStart; ?>" required>
                    </div>
                    <div class="col-md-2">
                        <label for="financial_year_end" class="form-label">Financial Year End</label>
                        <input type="date" class="form-control" id="financial_year_end" name="financial_year_end"
                            value="<?php echo $financialYearEnd; ?>" required>
                    </div>
                    <div class="col-md-12">
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> Financial year is automatically set to April 1 - March 31. Adjust if your organization uses different dates.
                        </div>
                    </div>
                    <div class="col-md-12">
                        <button type="submit" name="add_leave_balance" class="btn btn-primary">
                            <i class="bi bi-person-plus"></i> Add Leave Balance
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <h2 class="mb-4">Leave Requests</h2>
        
        <!-- Filter Section -->
        <div class="card mb-4 filter-section">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-funnel"></i> Filter Leave Requests
                </h5>
            </div>
            <div class="card-body">
                <?php
                // Count total results for info display
                $totalResults = $leave_applications->num_rows;
                $activeFilters = [];
                if (!empty($_GET['employee_filter'])) $activeFilters[] = 'Employee';
                if (!empty($_GET['status_filter'])) $activeFilters[] = 'Status';
                if (!empty($_GET['leave_type_filter'])) $activeFilters[] = 'Leave Type';
                if (!empty($_GET['date_from']) || !empty($_GET['date_to'])) $activeFilters[] = 'Date Range';
                
                if (!empty($activeFilters)): ?>
                    <div class="filter-results-info">
                        <i class="bi bi-info-circle"></i> 
                        Showing <?php echo $totalResults; ?> result(s) filtered by: <?php echo implode(', ', $activeFilters); ?>
                    </div>
                <?php endif; ?>
                
                <form method="GET" id="filterForm" class="row g-3">
                    <div class="col-md-3">
                        <label for="employee_filter" class="form-label">Employee</label>
                        <select class="form-select" id="employee_filter" name="employee_filter">
                            <option value="">All Employees</option>
                            <?php foreach ($employees as $code => $name): ?>
                                <option value="<?php echo $code; ?>" <?php echo (isset($_GET['employee_filter']) && $_GET['employee_filter'] === $code) ? 'selected' : ''; ?>>
                                    <?php echo $code . ' - ' . $name; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="status_filter" class="form-label">Status</label>
                        <select class="form-select" id="status_filter" name="status_filter">
                            <option value="">All Status</option>
                            <option value="pending" <?php echo (isset($_GET['status_filter']) && $_GET['status_filter'] === 'pending') ? 'selected' : ''; ?>>Pending</option>
                            <option value="approved" <?php echo (isset($_GET['status_filter']) && $_GET['status_filter'] === 'approved') ? 'selected' : ''; ?>>Approved</option>
                            <option value="rejected" <?php echo (isset($_GET['status_filter']) && $_GET['status_filter'] === 'rejected') ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="leave_type_filter" class="form-label">Leave Type</label>
                        <select class="form-select" id="leave_type_filter" name="leave_type_filter">
                            <option value="">All Types</option>
                            <?php foreach ($leaveTypes as $code => $name): ?>
                                <option value="<?php echo $code; ?>" <?php echo (isset($_GET['leave_type_filter']) && $_GET['leave_type_filter'] === $code) ? 'selected' : ''; ?>>
                                    <?php echo $name; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="date_from" class="form-label">From Date</label>
                        <input type="date" class="form-control" id="date_from" name="date_from" 
                               value="<?php echo isset($_GET['date_from']) ? htmlspecialchars($_GET['date_from']) : ''; ?>">
                    </div>
                    <div class="col-md-2">
                        <label for="date_to" class="form-label">To Date</label>
                        <input type="date" class="form-control" id="date_to" name="date_to" 
                               value="<?php echo isset($_GET['date_to']) ? htmlspecialchars($_GET['date_to']) : ''; ?>">
                    </div>
                    <div class="col-md-1">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary filter-btn" title="Apply Filters">
                                <i class="bi bi-search"></i>
                            </button>
                            <button type="button" class="btn btn-secondary filter-btn" onclick="clearFilters()" title="Clear All Filters">
                                <i class="bi bi-x"></i>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Leave Requests Table -->
        <div class="table-responsive">
            <table class="leave-table table table-striped table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Name</th>
                        <th>EMP Code</th>
                        <th>Leave Type</th>
                        <th>From</th>
                        <th>To</th>
                        <th>Duration</th>
                        <th>Reason</th>
                        <th>Requested on</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($leave = $leave_applications->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($leave['employee_name']); ?></td>
                            <td><?php echo htmlspecialchars($leave['employee_code']); ?></td>
                            <td><?php echo htmlspecialchars($leave['leave_type']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($leave['start_date'])); ?></td>
                            <td><?php echo date('M d, Y', strtotime($leave['end_date'])); ?></td>
                            <td>
                                <?php
                                if (empty($leave['duration']) && !empty($leave['start_date']) && !empty($leave['end_date'])) {
                                    $start = new DateTime($leave['start_date']);
                                    $end = new DateTime($leave['end_date']);
                                    $duration = $start->diff($end)->days + 1;
                                } else {
                                    $duration = (int) $leave['duration'];
                                }
                                echo $duration . ' days';
                                ?>
                            </td>
                            <td><?php echo nl2br(htmlspecialchars($leave['reason'])); ?></td>
                            <td><?php echo date('M d, Y H:i', strtotime($leave['created_at'])); ?></td>
                            <td>
                                <span class="status-badge bg-<?php
                                                                echo normalizeStatus($leave['status']) === 'pending' ? 'warning' : (normalizeStatus($leave['status']) === 'approved' ? 'success' : 'danger');
                                                                ?>">
                                    <?php echo ucfirst(normalizeStatus($leave['status'])); ?>
                                </span>
                            </td>
                            <td class="action-buttons">
                                <?php if (normalizeStatus($leave['status']) === 'pending'): ?>
                                    <button class="btn btn-success btn-sm action-btn" data-leave-id="<?php echo $leave['id']; ?>" data-action="approve">
                                        <i class="bi bi-check"></i> Approve
                                    </button>
                                    <button class="btn btn-danger btn-sm action-btn" data-leave-id="<?php echo $leave['id']; ?>" data-action="reject">
                                        <i class="bi bi-x"></i> Reject
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php include __DIR__ . '/includes/footer.php'; ?>
    <script>
        // Toggle the Add Leave Section
        document.getElementById('toggleLeaveSection').addEventListener('click', function() {
            const section = document.getElementById('addLeaveSection');
            if (section.style.display === 'none') {
                section.style.display = 'block';
                this.innerHTML = '<i class="bi bi-dash-circle"></i> Hide Add Leave Balance Section';
            } else {
                section.style.display = 'none';
                this.innerHTML = '<i class="bi bi-plus-circle"></i> Show Add Leave Balance Section';
            }
        });

        // Clear filters function
        function clearFilters() {
            document.getElementById('employee_filter').value = '';
            document.getElementById('status_filter').value = '';
            document.getElementById('leave_type_filter').value = '';
            document.getElementById('date_from').value = '';
            document.getElementById('date_to').value = '';
            document.getElementById('filterForm').submit();
        }

        // Date validation - ensure from date is not after to date
        document.getElementById('date_from').addEventListener('change', function() {
            const dateFrom = this.value;
            const dateTo = document.getElementById('date_to').value;
            
            if (dateFrom && dateTo && dateFrom > dateTo) {
                alert('From date cannot be after To date');
                this.value = '';
            }
        });

        document.getElementById('date_to').addEventListener('change', function() {
            const dateTo = this.value;
            const dateFrom = document.getElementById('date_from').value;
            
            if (dateFrom && dateTo && dateFrom > dateTo) {
                alert('To date cannot be before From date');
                this.value = '';
            }
        });

        // Auto-submit form when filters change (optional - you can remove this if you prefer manual submit)
        document.getElementById('filterForm').addEventListener('change', function(e) {
            // Only auto-submit for select elements, not date inputs
            if (e.target.tagName === 'SELECT') {
                setTimeout(() => {
                    this.submit();
                }, 100);
            }
        });

        // Leave action handling
        document.querySelectorAll('.action-btn').forEach(button => {
            button.addEventListener('click', () => {
                const leaveId = button.dataset.leaveId;
                const action = button.dataset.action;
                fetch('leave_action.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: `leave_id=${leaveId}&action=${action}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            const row = button.closest('tr');
                            const statusBadge = row.querySelector('.status-badge');
                            statusBadge.className = 'status-badge bg-' + (data.status.toLowerCase() === 'approved' ? 'success' : 'danger');
                            statusBadge.textContent = data.status.charAt(0).toUpperCase() + data.status.toLowerCase().slice(1);
                            row.querySelector('.action-buttons').innerHTML = '';
                        } else {
                            alert(data.error || 'Failed to update status.');
                        }
                    })
                    .catch(err => {
                        alert('Request failed. Check console.');
                        console.error(err);
                    });
            });
        });
    </script>
</body>

</html>
<?php
session_start();
require_once '../db.php';

// Handle bulk salary generation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_salary'])) {
    $selected_employees = isset($_POST['selected_employees']) ? $_POST['selected_employees'] : [];
    // Normalize month inputs
    $salary_month_input = isset($_POST['salary_month']) ? $_POST['salary_month'] : date('Y-m');
    $month_start = date('Y-m-01', strtotime($salary_month_input));
    $month_end = date('Y-m-t', strtotime($month_start));
    $total_days = (int) date('t', strtotime($month_start));
    // First day of the month saved to DB
    $salary_month_db = $month_start;
    $success_count = 0;
    $error_count = 0;
    
    // Begin transaction
    $conn->begin_transaction();
    
    foreach ($selected_employees as $employee_id) {
        try {
            // Get employee details
            $stmt = $conn->prepare("SELECT e.* FROM employees e WHERE e.employee_id = ? AND e.deleted = 0");
            $stmt->bind_param('i', $employee_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $employee = $result->fetch_assoc();
            
            if (!$employee) continue;
            
            // Get present days
            $stmt = $conn->prepare("SELECT COUNT(DISTINCT DATE(punch_in_time)) as present_days 
                FROM attendance WHERE employee_code = ? AND DATE(punch_in_time) BETWEEN ? AND ?");
            $stmt->bind_param('sss', $employee['employee_code'], $month_start, $month_end);
            $stmt->execute();
            $attendance_data = $stmt->get_result()->fetch_assoc();
            $present_days = $attendance_data['present_days'];

            // Get all present days
            $stmt = $conn->prepare("SELECT DISTINCT DATE(punch_in_time) as day 
                FROM attendance WHERE employee_code = ? AND DATE(punch_in_time) BETWEEN ? AND ?");
            $stmt->bind_param('sss', $employee['employee_code'], $month_start, $month_end);
            $stmt->execute();
            $present_result = $stmt->get_result();
            $present_days = [];
            while ($row = $present_result->fetch_assoc()) {
                $present_days[$row['day']] = true;
            }

            // Get approved leaves
            $stmt = $conn->prepare("SELECT COUNT(*) as approved_leaves FROM leave_applications 
                WHERE employee_id = ? AND status = 'approved' AND 
                ((start_date BETWEEN ? AND ?) OR (end_date BETWEEN ? AND ?))");
            $stmt->bind_param('issss', $employee_id, $month_start, $month_end, $month_start, $month_end);
            $stmt->execute();
            $leaves_data = $stmt->get_result()->fetch_assoc();
            $approved_leaves = $leaves_data['approved_leaves'];

            // Get all approved leave days
            $leave_days = [];
            $stmt = $conn->prepare("SELECT start_date, end_date FROM leave_applications 
                WHERE employee_id = ? AND status = 'approved' AND 
                ((start_date BETWEEN ? AND ?) OR (end_date BETWEEN ? AND ?))");
            $stmt->bind_param('issss', $employee_id, $month_start, $month_end, $month_start, $month_end);
            $stmt->execute();
            $leave_result = $stmt->get_result();
            while ($row = $leave_result->fetch_assoc()) {
                $start = strtotime(max($row['start_date'], $month_start));
                $end = strtotime(min($row['end_date'], $month_end));
                for ($d = $start; $d <= $end; $d = strtotime('+1 day', $d)) {
                    $leave_days[date('Y-m-d', $d)] = true;
                }
            }

            // Wage days calculation
            $wage_days = 0;
            for ($d = strtotime($month_start); $d <= strtotime($month_end); $d = strtotime('+1 day', $d)) {
                $date = date('Y-m-d', $d);
                $is_sunday = (date('w', $d) == 0);

                if ($is_sunday) {
                    $wage_days++; // Sunday wage
                    if (isset($present_days[$date])) {
                        $wage_days++; // Present on Sunday, extra wage
                    }
                } elseif (isset($present_days[$date]) || isset($leave_days[$date])) {
                    $wage_days++; // Present or on leave (not Sunday)
                }
            }
            $wage_days = min($wage_days, $total_days);
            
            // Calculate salary components
            $gross_salary = $employee['gross_salary'];
            $paid_wages = ($gross_salary / $total_days) * $wage_days;
            $basic_salary = 0.30 * $paid_wages; // Updated percentage
            $hra = 0.30 * $paid_wages; // Updated percentage
            $compensatory_allowance = 0.20 * $paid_wages;
            $conveyance = 0.20 * $paid_wages; // Updated percentage
            
            // Calculate deductions
            $pf_deduction = 0.12 * $basic_salary;
            $esi_deduction = 0.0075 * $paid_wages;
            $employer_pf = 0.12 * $basic_salary;
            $employer_esi = 0.0325 * $paid_wages;
            
            // Calculate Professional Tax based on paid wages
            if ($paid_wages <= 10000) {
                $professional_tax = 0;
            } elseif ($paid_wages <= 15000) {
                $professional_tax = 110;
            } elseif ($paid_wages <= 25000) {
                $professional_tax = 130;
            } elseif ($paid_wages <= 40000) {
                $professional_tax = 150;
            } else {
                $professional_tax = 200;
            }
            
            $tds = 0.00 * $paid_wages; // Added TDS calculation
            $loan_deduction = 0; // Can be fetched from loan table if implemented
            
            // Calculate totals
            $gross_earnings = $basic_salary + $hra + $compensatory_allowance + $conveyance;
            $total_deduction = $pf_deduction + $esi_deduction + $professional_tax + $tds + $loan_deduction;
            $net_salary = $gross_earnings - $total_deduction;
            $ctc = $gross_earnings + $employer_pf + $employer_esi;
            
            // Check if salary already exists for this month and employee
            $check_stmt = $conn->prepare("SELECT id FROM salary_history WHERE employee_code = ? AND salary_month = ?");
            $check_stmt->bind_param('ss', $employee['employee_code'], $salary_month_db);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows > 0) {
                throw new Exception('Salary for ' . $employee['employee_code'] . ' has already been generated for this month.');
            }

            // Insert salary record
            $stmt = $conn->prepare("INSERT INTO salary_history (
                employee_code, gross_salary, wage_days, total_days, paid_wages,
                basic_salary, hra, compensatory_allowance, conveyance,
                pf_deduction, esi_deduction, employer_pf, employer_esi,
                tds, professional_tax, loan_deduction,
                gross_earnings, total_deduction, net_salary, ctc, salary_month
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->bind_param(
                'sddidddddddddddddddds',
                $employee['employee_code'], $gross_salary, $wage_days, $total_days, $paid_wages,
                $basic_salary, $hra, $compensatory_allowance, $conveyance,
                $pf_deduction, $esi_deduction, $employer_pf, $employer_esi,
                $tds, $professional_tax, $loan_deduction,
                $gross_earnings, $total_deduction, $net_salary, $ctc, $salary_month_db
            );
            
            if ($stmt->execute()) {
                $success_count++;
            } else {
                throw new Exception($stmt->error);
            }
            
        } catch (Exception $e) {
            $error_count++;
            error_log('Error generating salary for employee ' . $employee_id . ': ' . $e->getMessage());
        }
    }
    
    if ($error_count === 0) {
        $conn->commit();
        $_SESSION['success'] = "Successfully generated salary for $success_count employee(s)";
    } else {
        $conn->rollback();
        $_SESSION['error'] = "Failed to generate salary for all employees. Please try again.";
    }
    
    header('Location: salary.php');
    exit;
}

// --- Wage Days Calculation Function ---
function calculate_wage_days($employee_code, $month_start, $month_end, $conn) {
    // Get all present days
    $present_days = [];
    $stmt = $conn->prepare("SELECT DISTINCT DATE(punch_in_time) as day 
        FROM attendance WHERE employee_code = ? AND DATE(punch_in_time) BETWEEN ? AND ?");
    $stmt->bind_param('sss', $employee_code, $month_start, $month_end);
    $stmt->execute();
    $present_result = $stmt->get_result();
    while ($row = $present_result->fetch_assoc()) {
        $present_days[$row['day']] = true;
    }

    // Get all approved leave days
    $leave_days = [];
    $stmt = $conn->prepare("SELECT start_date, end_date FROM leave_applications 
        WHERE employee_code = ? AND status = 'approved' AND 
        ((start_date BETWEEN ? AND ?) OR (end_date BETWEEN ? AND ?))");
    $stmt->bind_param('sssss', $employee_code, $month_start, $month_end, $month_start, $month_end);
    $stmt->execute();
    $leave_result = $stmt->get_result();
    while ($row = $leave_result->fetch_assoc()) {
        $start = strtotime(max($row['start_date'], $month_start));
        $end = strtotime(min($row['end_date'], $month_end));
        for ($d = $start; $d <= $end; $d = strtotime('+1 day', $d)) {
            $leave_days[date('Y-m-d', $d)] = true;
        }
    }

    // Calculate wage days
    $wage_days = 0;
    for ($d = strtotime($month_start); $d <= strtotime($month_end); $d = strtotime('+1 day', $d)) {
        $date = date('Y-m-d', $d);
        $is_sunday = (date('w', $d) == 0);

        if ($is_sunday) {
            $wage_days++; // Sunday wage
            if (isset($present_days[$date])) {
                $wage_days++; // Present on Sunday, extra wage
            }
            // If on approved leave on Sunday, do NOT add extra (already counted as Sunday)
        } elseif (isset($present_days[$date]) || isset($leave_days[$date])) {
            $wage_days++; // Present or on leave (not Sunday)
        }
    }
    // Cap by total days in range
    $total_days_range = (int) (((strtotime($month_end) - strtotime($month_start)) / (60 * 60 * 24)) + 1);
    $wage_days = min($wage_days, $total_days_range);
    return $wage_days;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'get_wage_days') {
    $employee_id = intval($_POST['employee_id']);
    $salary_month = $_POST['salary_month'];
    $month_start = $salary_month . '-01';
    $month_end = date('Y-m-t', strtotime($month_start));
    $stmt = $conn->prepare("SELECT employee_code FROM employees WHERE employee_id = ?");
    $stmt->bind_param('i', $employee_id);
    $stmt->execute();
    $emp = $stmt->get_result()->fetch_assoc();
    $wage_days = calculate_wage_days($emp['employee_code'], $month_start, $month_end, $conn);
    echo $wage_days;
    exit;
}
?>
<?php $page_title='Generate Bulk Salary'; $active_page='salary'; $head_extras = '<link href="https://cdn.datatables.net/1.10.24/css/dataTables.bootstrap5.min.css" rel="stylesheet"><link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">'; include __DIR__ . '/includes/header.php'; ?>
    <style>
        .table-responsive { max-height: calc(100vh - 250px); overflow-y: auto; }
        .form-check-input { cursor: pointer; }
        .select-all-container { margin-bottom: 1rem; }
        .table thead th { position: sticky; top: 0; background: white; z-index: 1; }
    </style>
    <div class="container-fluid py-4">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="mb-0">Generate Bulk Salary</h3>
                        <a href="salary.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_SESSION['success'])): ?>
                            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                        <?php endif; ?>
                        <?php if (isset($_SESSION['error'])): ?>
                            <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                        <?php endif; ?>

                        <form method="POST" id="bulk-salary-form">
                            <div class="row mb-4">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label">Salary Month</label>
                                        <input type="month" class="form-control" name="salary_month" id="salary_month" required
                                               value="<?php echo date('Y-m'); ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="select-all-container">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="select-all">
                                    <label class="form-check-label" for="select-all">Select All Employees</label>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-bordered table-hover" id="employees-table">
                                    <thead class="table-light">
                                        <tr>
                                            <th width="50px">Select</th>
                                            <th>Employee Code</th>
                                            <th>Name</th>
                                            <th>Department</th>
                                            <th>Designation</th>
                                            <th>Gross Salary</th>
                                            <th>Wage Days</th> <!-- Added Wage Days column -->
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $query = "SELECT * FROM employees WHERE deleted = 0 ORDER BY first_name, last_name";
                                        $result = $conn->query($query);
                                        $salary_month = isset($_POST['salary_month']) ? $_POST['salary_month'] : date('Y-m');
                                        $month_start = $salary_month . '-01';
                                        $month_end = date('Y-m-t', strtotime($month_start));
                                        $total_days = date('t', strtotime($month_start));
                                        while ($row = $result->fetch_assoc()) {
                                            // Calculate wage days for each employee
                                            $employee_code = $row['employee_code'];
                                            $employee_id = $row['employee_id'];

                                            // Wage days calculation (Sunday present = 2)
            $wage_days = calculate_wage_days($employee_code, $month_start, $month_end, $conn);

                                            echo "<tr>";
                                            echo "<td>
                                                    <div class='form-check'>
                                                        <input type='checkbox' class='form-check-input employee-checkbox'
                                                               name='selected_employees[]' value='{$row['employee_id']}'>
                                                    </div>
                                                  </td>";
                                            echo "<td>{$row['employee_code']}</td>";
                                            echo "<td>{$row['first_name']} {$row['last_name']}</td>";
                                            echo "<td>{$row['department_name']}</td>";
                                            echo "<td>{$row['designation']}</td>";
                                            echo "<td>₹" . number_format($row['gross_salary'], 2) . "</td>";
                                            echo "<td class='wage-days-cell' data-emp='{$row['employee_id']}'>{$wage_days}</td>";
                                            echo "</tr>";
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="mt-4">
                                <button type="submit" name="generate_salary" class="btn btn-primary" id="generate-btn">
                                    <i class="fas fa-money-check-alt"></i> Generate Salary
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.24/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.24/js/dataTables.bootstrap5.min.js"></script>
    <script>
$(document).ready(function() {
    var table = $('#employees-table').DataTable({
        pageLength: 25,
        scrollY: 'calc(100vh - 400px)',
        scrollCollapse: true,
        order: [[2, 'asc']],
        columns: [
            { orderable: false }, // Select checkbox
            { orderable: true }, // Employee Code
            { orderable: true }, // Name
            { orderable: true }, // Department
            { orderable: true }, // Designation
            { orderable: true }, // Gross Salary
            { orderable: true }  // Wage Days
        ],
        language: {
            search: "Search:",
            lengthMenu: "Show _MENU_ entries",
            info: "Showing _START_ to _END_ of _TOTAL_ entries",
            infoEmpty: "Showing 0 to 0 of 0 entries",
            infoFiltered: "(filtered from _MAX_ total entries)"
        }
    });

    // Handle select all checkbox
    $('#select-all').change(function() {
        $('.employee-checkbox').prop('checked', $(this).prop('checked'));
        updateGenerateButton();
    });

    // Handle individual checkboxes
    $(document).on('change', '.employee-checkbox', function() {
        var allChecked = $('.employee-checkbox:checked').length === $('.employee-checkbox').length;
        $('#select-all').prop('checked', allChecked);
        updateGenerateButton();
    });

    // Update generate button state
    function updateGenerateButton() {
        var checkedCount = $('.employee-checkbox:checked').length;
        $('#generate-btn').prop('disabled', checkedCount === 0);
    }

    // Form submission validation
    $('#bulk-salary-form').submit(function(e) {
        var checkedCount = $('.employee-checkbox:checked').length;
        if (checkedCount === 0) {
            e.preventDefault();
            alert('Please select at least one employee.');
            return false;
        }
        
        if (!confirm('Are you sure you want to generate salary for ' + checkedCount + ' employee(s)?')) {
            e.preventDefault();
            return false;
        }
        
        return true;
    });

    // Update button state on page load (in case of pre-checked checkboxes)
    updateGenerateButton();

    $('#salary_month').change(function() {
        var month = $(this).val();
        if (!month) return;
        
        // Show loading indicator
        $('.wage-days-cell').html('<small>Loading...</small>');
        
        $('.wage-days-cell').each(function() {
            var cell = $(this);
            var emp_id = cell.data('emp');
            $.post('', {
                ajax: 'get_wage_days',
                employee_id: emp_id,
                salary_month: month
            }, function(data) {
                cell.text(data);
            }).fail(function() {
                cell.html('<small class="text-danger">Error</small>');
            });
        });
    });
});
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
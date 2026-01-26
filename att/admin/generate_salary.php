<?php
session_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Test database connection
try {
    require_once '../db.php';
    
    if (!isset($conn)) {
        throw new Exception('Database connection variable ($conn) not found');
    }
    
    if ($conn->connect_error) {
        throw new Exception('Database connection failed: ' . $conn->connect_error);
    }
    
    // Test query to verify database access
    $test_query = "SHOW TABLES LIKE 'employees'";
    $result = $conn->query($test_query);
    if ($result === false) {
        throw new Exception('Query failed: ' . $conn->error);
    }
    
    if ($result->num_rows === 0) {
        throw new Exception('employees table not found');
    }
    
    error_log('Database connection successful');
    
} catch (Exception $e) {
    error_log('Database Error: ' . $e->getMessage());
    die('Database Error: ' . $e->getMessage());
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
    // Calculate total days from date range
    $total_days = (strtotime($month_end) - strtotime($month_start)) / (60 * 60 * 24) + 1;
    $wage_days = min($wage_days, $total_days);
    return $wage_days;
}

// --- AJAX Handler for Employee Data ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'get_employee_data') {
    $employee_id = isset($_POST['employee_id']) ? intval($_POST['employee_id']) : 0;
    $salary_month = isset($_POST['salary_month']) ? date('Y-m', strtotime($_POST['salary_month'])) : '';

    if (!$employee_id || !$salary_month) {
        echo json_encode(['error' => 'Invalid employee or month']);
        exit;
    }

    // Get employee gross salary and code
    $gross_salary_query = "SELECT e.gross_salary, e.employee_code FROM employees e WHERE e.employee_id = ?";
    $stmt = $conn->prepare($gross_salary_query);
    if(!$stmt) {
        echo json_encode(['error' => 'Database preparation error: ' . $conn->error]);
        exit;
    }
    $stmt->bind_param('i', $employee_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $employee_data = $result->fetch_assoc();
    if (!$employee_data) {
        echo json_encode(['error' => 'Employee not found']);
        exit;
    }
    $gross_salary = $employee_data['gross_salary'];
    $employee_code = $employee_data['employee_code'];

    // Calculate total days in month
    $month_start = $salary_month . '-01';
    $month_end = date('Y-m-t', strtotime($month_start));
    $total_days = date('t', strtotime($month_start));

    // Calculate wage days using the unified logic
    $wage_days = calculate_wage_days($employee_code, $month_start, $month_end, $conn);

    $response = [
        'gross_salary' => $gross_salary,
        'wage_days' => $wage_days,
        'total_days' => $total_days
    ];

    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Handle form submission to generate salary
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    $employee_id = intval($_POST['employee_id']);
    // Format salary_month to first day of the month (YYYY-MM-DD)
    $salary_month = date('Y-m-d', strtotime($_POST['salary_month'] . '-01'));
    $gross_salary = floatval($_POST['gross_salary']);
    $wage_days = intval($_POST['wage_days']);
    $total_days = intval($_POST['total_days']);
    $tds = floatval($_POST['tds']);
    $professional_tax = floatval($_POST['professional_tax']);
    $loan_deduction = floatval($_POST['loan_deduction']);
    
    // Calculate salary components (matching your salary_history structure)
    $paid_wages = ($gross_salary / $total_days) * $wage_days;
    $basic_salary = 0.30 * $paid_wages; // 30% of paid wages
    $hra = 0.30 * $paid_wages; // 30% of paid wages
    $compensatory_allowance = 0.20 * $paid_wages; // 20% of paid wages
    $conveyance = 0.20 * $paid_wages; // 20% of paid wages
    
    // Deductions
    $pf_deduction = 0.12 * $basic_salary; // 12% of basic
    $esi_deduction = 0.0075 * $paid_wages; // 0.75% of paid wages
    $employer_pf = 0.12 * $basic_salary; // 12% of basic
    $employer_esi = 0.0325 * $paid_wages; // 3.25% of paid wages
    
    // Totals
    $gross_earnings = $basic_salary + $hra + $compensatory_allowance + $conveyance;
    $total_deduction = $pf_deduction + $esi_deduction + $professional_tax + $tds + $loan_deduction;
    $net_salary = $gross_earnings - $total_deduction;
    $ctc = $net_salary + $professional_tax + $employer_esi + $employer_pf + $esi_deduction + $pf_deduction;
    
    // Get employee code
    $employee_query = "SELECT employee_code FROM employees WHERE employee_id = ?";
    $stmt = $conn->prepare($employee_query);
    $stmt->bind_param('i', $employee_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $employee = $result->fetch_assoc();
    $employee_code = $employee['employee_code'];
    
    // Check if salary already exists for this month and employee
    $check_query = "SELECT id FROM salary_history WHERE employee_code = ? AND salary_month = ?";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param('ss', $employee_code, $salary_month);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $_SESSION['error'] = 'Salary for this month has already been generated for this employee.';
        header('Location: salary.php');
        exit;
    }

    // Insert into salary_history
    $insert_query = "INSERT INTO salary_history (
        employee_code, gross_salary, wage_days, total_days, paid_wages,
        basic_salary, hra, compensatory_allowance, conveyance,
        pf_deduction, esi_deduction, employer_pf, employer_esi,
        tds, professional_tax, loan_deduction,
        gross_earnings, total_deduction, net_salary, ctc, salary_month
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($insert_query);
    $stmt->bind_param(
        'sddidddddddddddddddds',
        $employee_code, $gross_salary, $wage_days, $total_days, $paid_wages,
        $basic_salary, $hra, $compensatory_allowance, $conveyance,
        $pf_deduction, $esi_deduction, $employer_pf, $employer_esi,
        $tds, $professional_tax, $loan_deduction,
        $gross_earnings, $total_deduction, $net_salary, $ctc, $salary_month
    );
    
    if ($stmt->execute()) {
        $_SESSION['success'] = 'Salary generated successfully!';
    } else {
        $_SESSION['error'] = 'Failed to generate salary: ' . $conn->error;
    }
    
    header('Location: salary.php');
    exit;
}
?>

<?php $page_title='Generate Salary'; $active_page='salary'; $head_extras = '<link href="https://cdn.datatables.net/1.10.24/css/dataTables.bootstrap5.min.css" rel="stylesheet"><link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">'; include __DIR__ . '/includes/header.php'; ?>
    <style>
        .calculation-preview {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 15px;
            margin-top: 20px;
            display: none;
        }
    </style>
    
    <div class="container">
        <h2 class="page-header">Generate Salary</h2>
        
        <!-- Error/Success Messages -->
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-12">
                <div class="box">
                    <form class="form-horizontal" method="POST" action="">
                        <div class="box-body">
                            <!-- Employee Selection -->
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Employee</label>
                                <div class="col-sm-9">
                                    <select class="form-control" name="employee_id" id="employee_id" required>
                                        <option value="">- Select -</option>
                                        <?php
                                        $sql = "SELECT employee_id, employee_code, first_name, last_name FROM employees WHERE deleted = 0";
                                        $query = $conn->query($sql);
                                        while($row = $query->fetch_assoc()):
                                        ?>
                                            <option value="<?= htmlspecialchars($row['employee_id']) ?>">
                                                <?= htmlspecialchars($row['first_name']) ?> <?= htmlspecialchars($row['last_name']) ?> (<?= htmlspecialchars($row['employee_code']) ?>)
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Salary Month -->
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Salary Month</label>
                                <div class="col-sm-9">
                                    <input type="month" class="form-control" name="salary_month" id="salary_month" required>
                                </div>
                            </div>
                            
                            <!-- Auto-filled Fields -->
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Gross Salary</label>
                                <div class="col-sm-9">
                                    <input type="number" class="form-control" name="gross_salary" id="gross_salary" readonly required>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Wage Days</label>
                                <div class="col-sm-9">
                                    <input type="number" class="form-control" name="wage_days" id="wage_days" readonly required>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Total Days</label>
                                <div class="col-sm-9">
                                    <input type="number" class="form-control" name="total_days" id="total_days" readonly required>
                                </div>
                            </div>
                            
                            <!-- Deductions -->
                            <div class="form-group">
                                <label class="col-sm-3 control-label">TDS</label>
                                <div class="col-sm-9">
                                    <input type="number" class="form-control" name="tds" id="tds" value="0" required>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Professional Tax</label>
                                <div class="col-sm-9">
                                    <input type="number" class="form-control" name="professional_tax" id="professional_tax" value="0" readonly required>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Loan Deduction</label>
                                <div class="col-sm-9">
                                    <input type="number" class="form-control" name="loan_deduction" id="loan_deduction" value="0" required>
                                </div>
                            </div>
                            
                            <!-- Calculation Preview -->
                            <div id="calculation_preview" class="calculation-preview">
                                <h4>Salary Calculation Preview</h4>
                                <div class="row">
                                    <div class="col-md-6">
                                        <h5>Earnings</h5>
                                        <table class="table table-bordered">
                                            <tr>
                                                <td>Basic Salary</td>
                                                <td>₹<span id="preview_basic">0.00</span></td>
                                            </tr>
                                            <tr>
                                                <td>HRA</td>
                                                <td>₹<span id="preview_hra">0.00</span></td>
                                            </tr>
                                            <tr>
                                                <td>Compensatory Allowance</td>
                                                <td>₹<span id="preview_special">0.00</span></td>
                                            </tr>
                                            <tr>
                                                <td>Conveyance</td>
                                                <td>₹<span id="preview_conveyance">0.00</span></td>
                                            </tr>
                                            <tr class="table-success">
                                                <td><strong>Gross Earnings</strong></td>
                                                <td>₹<span id="preview_gross_earnings">0.00</span></td>
                                            </tr>
                                        </table>
                                    </div>
                                    <div class="col-md-6">
                                        <h5>Deductions</h5>
                                        <table class="table table-bordered">
                                            <tr>
                                                <td>PF </td>
                                                <td>₹<span id="preview_pf">0.00</span></td>
                                            </tr>
                                            <tr>
                                                <td>ESI</td>
                                                <td>₹<span id="preview_esi">0.00</span></td>
                                            </tr>
                                            <tr>
                                                <td>Professional Tax</td>
                                                <td>₹<span id="preview_ptax">0.00</span></td>
                                            </tr>
                                            <tr>
                                                <td>TDS</td>
                                                <td>₹<span id="preview_tds">0.00</span></td>
                                            </tr>
                                            <tr>
                                                <td>Loan Deduction</td>
                                                <td>₹<span id="preview_loan">0.00</span></td>
                                            </tr>
                                            <tr class="table-danger">
                                                <td><strong>Total Deductions</strong></td>
                                                <td>₹<span id="preview_total_deduction">0.00</span></td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                                <div class="row mt-3">
                                    <div class="col-md-12">
                                        <table class="table table-bordered">
                                            <tr class="table-info">
                                                <td><strong>Net Salary</strong></td>
                                                <td>₹<span id="preview_net_salary">0.00</span></td>
                                            </tr>
                                            <tr>
                                                <td><strong>CTC</strong></td>
                                                <td>₹<span id="preview_ctc">0.00</span></td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="box-footer">
                            <button type="submit" class="btn btn-primary pull-right" name="submit">Generate</button>
                            <a href="salary.php" class="btn btn-default">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script>
    $(document).ready(function() {
        // Format number with 2 decimal places and commas
        function formatNumber(num) {
            return parseFloat(num).toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
        }

        // Calculate and display salary components
        function calculateSalary() {
            const grossSalary = parseFloat($('#gross_salary').val()) || 0;
            const wageDays = parseFloat($('#wage_days').val()) || 0;
            const totalDays = parseFloat($('#total_days').val()) || 0;
            const tds = parseFloat($('#tds').val()) || 0;
            const professionalTax = parseFloat($('#professional_tax').val()) || 0;
            const loanDeduction = parseFloat($('#loan_deduction').val()) || 0;
            
            if (grossSalary > 0 && wageDays > 0 && totalDays > 0) {
                // Calculate paid wages
                const paidWages = (grossSalary / totalDays) * wageDays;
                
                // Calculate earnings (matching your salary_history structure)
                const basicSalary = 0.30 * paidWages;
                const hra = 0.30 * paidWages;
                const compensatoryAllowance = 0.20 * paidWages;
                const conveyance = 0.20 * paidWages;
                const grossEarnings = basicSalary + hra + compensatoryAllowance + conveyance;
                
                // Calculate Professional Tax based on paid wages
                let autoProTax = 0;
                if (paidWages > 40000) {
                    autoProTax = 200;
                } else if (paidWages > 25000) {
                    autoProTax = 150;
                } else if (paidWages > 15000) {
                    autoProTax = 130;
                } else if (paidWages > 10000) {
                    autoProTax = 110;
                }
                
                // Update Professional Tax field
                $('#professional_tax').val(autoProTax);
                
                // Calculate deductions
                const pfDeduction = 0.12 * basicSalary;
                const esiDeduction = 0.0075 * paidWages;
                const totalDeduction = pfDeduction + esiDeduction + autoProTax + tds + loanDeduction;
                
                // Calculate net salary and CTC
                const netSalary = grossEarnings - totalDeduction;
                const employerPf = 0.12 * basicSalary;
                const employerEsi = 0.0325 * paidWages;
                const ctc = netSalary + professionalTax + employerEsi + employerPf + esiDeduction + pfDeduction;
                
                // Update preview values
                $('#preview_basic').text(formatNumber(basicSalary));
                $('#preview_hra').text(formatNumber(hra));
                $('#preview_special').text(formatNumber(compensatoryAllowance));
                $('#preview_conveyance').text(formatNumber(conveyance));
                $('#preview_gross_earnings').text(formatNumber(grossEarnings));
                
                $('#preview_pf').text(formatNumber(pfDeduction));
                $('#preview_esi').text(formatNumber(esiDeduction));
                $('#preview_ptax').text(formatNumber(professionalTax));
                $('#preview_tds').text(formatNumber(tds));
                $('#preview_loan').text(formatNumber(loanDeduction));
                $('#preview_total_deduction').text(formatNumber(totalDeduction));
                
                $('#preview_net_salary').text(formatNumber(netSalary));
                $('#preview_ctc').text(formatNumber(ctc));
                
                $('#calculation_preview').show();
            } else {
                $('#calculation_preview').hide();
            }
        }

        // Function to fetch employee data
        function fetchEmployeeData() {
            const employeeId = $('#employee_id').val();
            const salaryMonth = $('#salary_month').val();
            
            if (!employeeId || !salaryMonth) return;

            $.ajax({
                url: window.location.href,
                type: 'POST',
                data: {
                    action: 'get_employee_data',
                    employee_id: employeeId,
                    salary_month: salaryMonth
                },
                dataType: 'json',
                success: function(response) {
                    if (response.error) {
                        alert(response.error);
                        return;
                    }

                    // Update form fields
                    $('#gross_salary').val(response.gross_salary);
                    $('#wage_days').val(response.wage_days);
                    $('#total_days').val(response.total_days);
                    
                    // Trigger calculation
                    calculateSalary();
                },
                error: function(xhr, status, error) {
                    alert('Error fetching employee data');
                }
            });
        }

        // Attach event listeners
        $('#employee_id, #salary_month').on('change', fetchEmployeeData);
        $('#tds, #professional_tax, #loan_deduction').on('input', calculateSalary);

        // Check if form is pre-filled
        if ($('#employee_id').val() && $('#salary_month').val()) {
            fetchEmployeeData();
        }
    });
    </script>
<?php include __DIR__ . '/includes/footer.php'; ?>
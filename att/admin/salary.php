<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Role check: Only allow managers
if ($_SESSION['role'] !== 'manager') {
    $page_title='Salary Management';
    $active_page='salary';
    include __DIR__ . '/includes/header.php';
    echo '<div class="container-fluid"><div class="alert alert-danger text-center mt-5" style="font-size:1.5rem;">You are not authorized to access this page.</div></div>';
    include __DIR__ . '/includes/footer.php';
    exit();
}
?>
<?php
require_once '../db.php';




// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// First, alter the salary_history table's collation
$alter_sql = "ALTER TABLE salary_history CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci";
$conn->query($alter_sql);

// Then perform the main query
$sql = "SELECT s.*, e.first_name, e.last_name
        FROM salary_history s 
        LEFT JOIN employees e ON e.employee_code = s.employee_code";
$query = $conn->query($sql);

if ($query === false) {
    die('Query Error: ' . $conn->error);
}

?>
<?php $page_title='Salary Management'; $active_page='salary'; $head_extras = '<link href="https://cdn.datatables.net/1.10.24/css/dataTables.bootstrap5.min.css" rel="stylesheet"><link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">'; include __DIR__ . '/includes/header.php'; ?>
    <style>
        /* Make the table container take full available height */
        .table-responsive { max-height: calc(100vh - 200px); overflow: auto; }
        /* Make the table header sticky */
        .table thead th { position: sticky; top: 0; background: white; z-index: 10; box-shadow: 0 2px 2px -1px rgba(0,0,0,0.1); }
        /* Add some spacing */
        .card-body { padding: 1rem; }
        /* Remove extra margin from container */
        .container-fluid { padding: 15px; }
        /* Style for action buttons */
        .btn-sm { margin: 2px; }
        /* Ensure proper table layout */
        table { width: 100% !important; }
    </style>
    <div class="container-fluid">
        <h2 class="page-header">Salary Management</h2>
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <a href="generate_salary.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Generate Salary</a>
                        <a href="generate_bulk_salary.php" class="btn btn-success btn-sm"><i class="fas fa-users"></i> Generate Bulk Salary</a>
                        <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editGrossSalaryModal">
                            <i class="fas fa-edit"></i> Edit Gross Salary
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="salaryTable" class="table table-bordered table-striped" style="font-size: 12px;">
                                <thead>
                                    <tr>
                                        <th>Month</th>
                                        <th>Employee Code</th>
                                        <th>Name</th>
                                        <th>Gross Salary</th>
                                        <th>Wage Days</th>
                                        <th>Working Days</th>
                                        <th>Paid Wages</th>
                                        <th>Basic</th>
                                        <th>HRA</th>
                                        <th>Special Allow.</th>
                                        <th>Conveyance</th>
                                        <th>Gross Earnings</th>
                                        <th>PF</th>
                                        <th>ESI</th>
                                        <th>Employer PF</th>
                                        <th>Employer ESI</th>
                                        <th>P.Tax</th>
                                        <th>TDS</th>
                                        <th>Loan</th>
                                        <th>Total Ded.</th>
                                        <th>Net Salary</th>
                                        <th>CTC</th>
                                        
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    while($row = $query->fetch_assoc()){
                                        echo "<tr>
                                        <td>".date('M Y', strtotime($row['salary_month']))."</td>
                                            <td>".$row['employee_code']."</td>
                                            <td>".$row['first_name'].' '.$row['last_name']."</td>
                                            <td>₹".number_format($row['gross_salary'], 2)."</td>
                                            <td>".$row['wage_days']."</td>
                                            <td>".$row['total_days']."</td>
                                            <td>₹".number_format($row['paid_wages'], 2)."</td>
                                            <td>₹".number_format($row['basic_salary'], 2)."</td>
                                            <td>₹".number_format($row['hra'], 2)."</td>
                                            <td>₹".number_format($row['compensatory_allowance'], 2)."</td>
                                            <td>₹".number_format($row['conveyance'], 2)."</td>
                                            <td>₹".number_format($row['gross_earnings'], 2)."</td>
                                            <td>₹".number_format($row['pf_deduction'], 2)."</td>
                                            <td>₹".number_format($row['esi_deduction'], 2)."</td>
                                            <td>₹".number_format($row['employer_pf'], 2)."</td>
                                            <td>₹".number_format($row['employer_esi'], 2)."</td>
                                            <td>₹".number_format($row['professional_tax'], 2)."</td>
                                            <td>₹".number_format($row['tds'], 2)."</td>
                                            <td>₹".number_format($row['loan_deduction'], 2)."</td>
                                            <td>₹".number_format($row['total_deduction'], 2)."</td>
                                            <td>₹".number_format($row['net_salary'], 2)."</td>
                                            <td>₹".number_format($row['ctc'], 2)."</td>
                                            
                                            <td>
                                                <div class='d-flex'>
                                                    <a href='view_salary.php?id=".$row['id']."' class='btn btn-info btn-sm'><i class='fas fa-eye'></i></a>
                                                    <!--<a href='send_salary_slip.php?id=".$row['id']."' class='btn btn-primary btn-sm'><i class='fas fa-envelope'></i></a>-->
                                                </div>
                                            </td>
                                        </tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.24/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.24/js/dataTables.bootstrap5.min.js"></script>
    <script>
    $(document).ready(function(){
        $('#salaryTable').DataTable({
            scrollX: true,
            scrollY: "calc(100vh - 250px)",
            scrollCollapse: true,
            paging: false,
            fixedHeader: true,
            responsive: false,
            autoWidth: true,
            dom: '<"top"f>rt<"bottom"ilp><"clear">',
            initComplete: function() {
                // Adjust column widths after initialization
                this.api().columns.adjust();
            }
        });
    });
    </script>
<?php include __DIR__ . '/includes/footer.php'; ?>
<!-- Add Modal for Editing Gross Salary -->
<div class="modal fade" id="editGrossSalaryModal" tabindex="-1" aria-labelledby="editGrossSalaryModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editGrossSalaryModalLabel">Edit Employee Gross Salary</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="editGrossSalaryForm">
                    <div class="mb-3">
                        <label for="employeeSearch" class="form-label">Search Employee</label>
                        <input type="text" class="form-control" id="employeeSearch" placeholder="Search by name or code">
                    </div>
                    <div class="mb-3">
                        <label for="employeeSelect" class="form-label">Select Employee</label>
                        <select class="form-select" id="employeeSelect" required>
                            <option value="">Choose employee...</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="currentGrossSalary" class="form-label">Current Gross Salary</label>
                        <input type="text" class="form-control" id="currentGrossSalary" readonly>
                    </div>
                    <div class="mb-3">
                        <label for="newGrossSalary" class="form-label">New Gross Salary</label>
                        <input type="number" class="form-control" id="newGrossSalary" required min="0" step="0.01">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="saveGrossSalary">Save changes</button>
            </div>
        </div>
    </div>
</div>
<script>
$(document).ready(function(){
    // Handle employee search
    $('#employeeSearch').on('input', function() {
        const searchTerm = $(this).val();
        if(searchTerm.length >= 2) {
            $.ajax({
                url: 'get_employee.php',
                method: 'POST',
                data: { search: searchTerm },
                dataType: 'json',
                success: function(response) {
                    if (response.error) {
                        console.error('Error:', response.error);
                        return;
                    }
                    $('#employeeSelect').empty().append('<option value="">Choose employee...</option>');
                    response.forEach(function(employee) {
                        $('#employeeSelect').append(`<option value="${employee.employee_code}" data-salary="${employee.gross_salary}">${employee.first_name} ${employee.last_name} (${employee.employee_code})</option>`);
                    });
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', error);
                }
            });
        }
    });

    // Handle employee selection
    $('#employeeSelect').on('change', function() {
        const selectedOption = $(this).find('option:selected');
        const currentSalary = selectedOption.data('salary');
        $('#currentGrossSalary').val(currentSalary ? '₹' + parseFloat(currentSalary).toFixed(2) : '');
        $('#newGrossSalary').val(currentSalary || '');
    });

    // Handle save changes
    $('#saveGrossSalary').on('click', function() {
        const employeeCode = $('#employeeSelect').val();
        const newSalary = $('#newGrossSalary').val();

        if(!employeeCode || !newSalary) {
            alert('Please select an employee and enter new salary');
            return;
        }

        $.ajax({
            url: 'update_employee_salary.php',
            method: 'POST',
            data: {
                employee_code: employeeCode,
                gross_salary: newSalary
            },
            dataType: 'json',
            success: function(response) {
                if(response.success) {
                    alert('Salary updated successfully');
                    // Update current salary field instantly
                    const newSalaryNum = parseFloat(newSalary);
                    if (!isNaN(newSalaryNum)) {
                        $('#currentGrossSalary').val('₹' + newSalaryNum.toFixed(2));
                        // Keep input in sync for next edits
                        $('#newGrossSalary').val(newSalaryNum.toFixed(2));
                        // Update the selected option's cached salary
                        const selectedOption = $('#employeeSelect').find('option:selected');
                        selectedOption.data('salary', newSalaryNum);
                        selectedOption.attr('data-salary', newSalaryNum); // for HTML attribute as well
                    }
                    // Refresh the table content without closing modal
                    $.get(window.location.href, function(data) {
                        let newDoc = new DOMParser().parseFromString(data, 'text/html');
                        $('#salaryTable tbody').html($(newDoc).find('#salaryTable tbody').html());
                    });
                } else {
                    alert('Error updating salary: ' + (response.message || 'Unknown error'));
                }
            },
            error: function(xhr, status, error) {
                alert('Error updating salary: ' + error);
                console.error('AJAX Error:', error);
            }
        });
    });
});
</script>
</html>
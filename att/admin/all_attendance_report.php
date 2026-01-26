<?php
session_start();
require_once '../db.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get month/year from GET or default to current
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

// Fetch all employees
$employees = [];
$emp_result = $conn->query("SELECT employee_code, CONCAT(first_name, ' ', last_name) AS name FROM employees ORDER BY name");
if ($emp_result === false) {
    die("Error fetching employees: " . $conn->error);
}
while ($row = $emp_result->fetch_assoc()) {
    $employees[$row['employee_code']] = $row['name'];
}

// Prepare attendance data for all employees
$attendance_data = [];
$sql = "SELECT employee_code, DATE(punch_in_time) as date
        FROM attendance
        WHERE MONTH(punch_in_time) = ? AND YEAR(punch_in_time) = ?";
$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die("Error preparing statement: " . $conn->error);
}
$stmt->bind_param("ii", $month, $year);
if (!$stmt->execute()) {
    die("Error executing query: " . $stmt->error);
}
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $attendance_data[$row['employee_code']][$row['date']] = true;
}
$stmt->close();

// Fetch leave status for all employees for the month
$leave_status = [];
$leave_sql = "SELECT employee_code, start_date, end_date, status 
              FROM leave_applications 
              WHERE LOWER(status) = 'approved' 
              AND (
                  (MONTH(start_date) = ? AND YEAR(start_date) = ?) 
                  OR 
                  (MONTH(end_date) = ? AND YEAR(end_date) = ?)
              )";
$leave_stmt = $conn->prepare($leave_sql);
if ($leave_stmt === false) {
    die("Error preparing leave statement: " . $conn->error);
}
$leave_stmt->bind_param("iiii", $month, $year, $month, $year);
if (!$leave_stmt->execute()) {
    die("Error executing leave query: " . $leave_stmt->error);
}
$leave_result = $leave_stmt->get_result();
while ($row = $leave_result->fetch_assoc()) {
    $emp = $row['employee_code'];
    $start = strtotime($row['start_date']);
    $end = strtotime($row['end_date']);
    for ($d = $start; $d <= $end; $d = strtotime('+1 day', $d)) {
        $date = date('Y-m-d', $d);
        if (date('m', $d) == $month && date('Y', $d) == $year) {
            $leave_status[$emp][$date] = true;
        }
    }
}
$leave_stmt->close();

// Fetch holidays for the month
$holidays = [];
$holiday_sql = "SELECT holiday_date FROM holidays WHERE MONTH(holiday_date) = ? AND YEAR(holiday_date) = ?";
$holiday_stmt = $conn->prepare($holiday_sql);
if ($holiday_stmt === false) {
    die("Error preparing holiday statement: " . $conn->error);
}
$holiday_stmt->bind_param("ii", $month, $year);
if (!$holiday_stmt->execute()) {
    die("Error executing holiday query: " . $holiday_stmt->error);
}
$holiday_result = $holiday_stmt->get_result();
while ($row = $holiday_result->fetch_assoc()) {
    $holidays[$row['holiday_date']] = true;
}
$holiday_stmt->close();

// Get total days in month
$total_days = date('t', mktime(0, 0, 0, $month, 1, $year));

// Determine report type
$report_type = isset($_GET['report_type']) && $_GET['report_type'] === 'yearly' ? 'yearly' : 'monthly';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Employees Attendance Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            th, td { font-size: 0.6rem !important; }
        }
        th, td { font-size: 0.7rem; text-align: center; padding: 1px 2px; }
        .holiday-cell { background: #e9ecef !important; color:#6f42c1 !important;  font-weight: bold; }
        .sunday-cell { background: #e9ecef !important; color: #888 !important; font-weight: bold; }
        .absent-cell { color: #d00 !important; font-weight: bold; }
        .present-cell { color: #28a745 !important; font-weight: bold; }
        .leave-cell { color: #007bff !important; font-weight: bold; }
        .bg-white { background: #fff !important; }
        table { table-layout: fixed; white-space: nowrap; border-radius: 1.25rem; overflow: hidden; }
        .table-responsive { width: 100%; overflow-x: auto; }
        .table thead th { vertical-align: middle; font-size: 0.8rem; font-weight: 600; background: linear-gradient(90deg, #f8fafc 0%, #e3f0ff 100%); border-top: none; }
        .table tbody tr { transition: background 0.2s; }
        .table tbody tr:hover { background: #f0f6ff; }
        .card, .modal-content { border-radius: 1.25rem; }
        .btn-primary, .btn-warning, .btn-danger, .btn-outline-primary { border-radius: 0.5rem; }
        @media (max-width: 991.98px) { th, td { font-size: 0.6rem; padding: 1px 1px; } }
        @media (max-width: 575.98px) { th, td { font-size: 0.5rem; padding: 0 1px; } }
    </style>
</head>
<body>
<div class="container-fluid mt-0">
    <div class="text-center mb-0">
        <h6 class="fw-bold text-dark" style="letter-spacing:1px;">Bengalnet Broadband Services Pvt. Ltd.</h6>
        <h6 class="fw-semibold text-secondary mb-0">Attendance Report <?php echo ($report_type === 'yearly') ? 'for Financial Year ' . $year . '-' . ($year + 1) : 'for ' . date('F', mktime(0, 0, 0, $month, 10)) . ' ' . $year; ?></h6>
    </div>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <button class="btn btn-outline-primary shadow rounded-3 no-print px-4 py-2" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
        <button class="btn btn-outline-primary shadow rounded-3 no-print px-4 py-2" onclick="downloadAttendanceTxt()">
        <i class="bi bi-file-earmark-excel"></i>Download as Excel
        </button>
    </div>
    <form method="GET" class="row g-3 align-items-end mb-4 no-print bg-white rounded-4 shadow-sm p-3 mx-0">
        <div class="col-auto">
            <label class="form-label fw-semibold">Report Type</label>
            <div>
                <input type="radio" id="report_monthly" name="report_type" value="monthly" <?php if (!isset($_GET['report_type']) || $_GET['report_type'] !== 'yearly') echo 'checked'; ?> onchange="this.form.submit()">
                <label for="report_monthly" class="me-3">Monthly</label>
                <input type="radio" id="report_yearly" name="report_type" value="yearly" <?php if (isset($_GET['report_type']) && $_GET['report_type'] === 'yearly') echo 'checked'; ?> onchange="this.form.submit()">
                <label for="report_yearly">Yearly</label>
            </div>

        </div>
        <div class="col-auto month-select" style="display:<?php echo (!isset($_GET['report_type']) || $_GET['report_type'] !== 'yearly') ? 'block' : 'none'; ?>;">
            <label for="month" class="form-label fw-semibold">Month</label>
            <select id="month" name="month" class="form-select rounded-3" onchange="this.form.submit()">
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?php echo $m; ?>" <?php if ($m == $month) echo 'selected'; ?>><?php echo date('F', mktime(0,0,0,$m,1)); ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-auto">
            <label for="year" class="form-label fw-semibold"><?php echo ($report_type === 'yearly') ? 'Financial Year Start' : 'Year'; ?></label>
            <select id="year" name="year" class="form-select rounded-3" onchange="this.form.submit()">
                <?php 
                $current_year = date('Y');
                if (date('m') < 4) {
                    $current_year--; // Adjust for financial year
                }
                for ($y = $current_year; $y >= $current_year - 2; $y--): ?>
                    <option value="<?php echo $y; ?>" <?php if ($y == $year) echo 'selected'; ?>>
                        <?php echo ($report_type === 'yearly') ? $y . '-' . ($y + 1) : $y; ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>
        <?php if ($report_type === 'yearly') { ?>
        <div class="col-auto">
            <label for="employee_code" class="form-label fw-semibold">Employee</label>
            <select id="employee_code" name="employee_code" class="form-select rounded-3" onchange="this.form.submit()">
                <option value="">All Employees</option>
                <?php foreach ($employees as $code => $name): ?>
                    <option value="<?php echo $code; ?>" <?php echo (isset($_GET['employee_code']) && $_GET['employee_code'] === $code) ? 'selected' : ''; ?>><?php echo htmlspecialchars($name) . " ($code)"; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php } ?>

    </form>
    <script>
    // Toggle month dropdown based on report type
    const reportTypeRadios = document.querySelectorAll('input[name="report_type"]');
    reportTypeRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            document.querySelector('.month-select').style.display = this.value === 'yearly' ? 'none' : 'block';
            // Update year label based on report type
            const yearLabel = document.querySelector('label[for="year"]');
            yearLabel.textContent = this.value === 'yearly' ? 'Financial Year Start' : 'Year';
        });
    });
    </script>
    <?php
    if ($report_type === 'yearly') {
        // Financial year months (Apr-Mar)
        $financial_months = [
            4 => 'Apr', 5 => 'May', 6 => 'Jun', 
            7 => 'Jul', 8 => 'Aug', 9 => 'Sep',
            10 => 'Oct', 11 => 'Nov', 12 => 'Dec',
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar'
        ];
        
        // Prepare attendance summary: [employee_code][month] = present_days
        $attendance_summary = [];
        $sql = "SELECT employee_code, MONTH(punch_in_time) as month, 
                COUNT(DISTINCT DATE(punch_in_time)) as present_days 
                FROM attendance 
                WHERE (YEAR(punch_in_time) = ? AND MONTH(punch_in_time) >= 4)
                   OR (YEAR(punch_in_time) = ? + 1 AND MONTH(punch_in_time) <= 3)";
        
        if (isset($_GET['employee_code']) && $_GET['employee_code'] !== '') {
            $sql .= " AND employee_code = ?";
        }
        $sql .= " GROUP BY employee_code, MONTH(punch_in_time)";
        
        $stmt = $conn->prepare($sql);
        if (isset($_GET['employee_code']) && $_GET['employee_code'] !== '') {
            $stmt->bind_param("iis", $year, $year, $_GET['employee_code']);
        } else {
            $stmt->bind_param("ii", $year, $year);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $attendance_summary[$row['employee_code']][(int)$row['month']] = (int)$row['present_days'];
        }

        // Table output
        echo '<div class="table-responsive mt-4">';
        echo '<table class="table table-bordered table-hover align-middle rounded-4 overflow-hidden">';
        echo '<thead class="table-light" style="background: linear-gradient(90deg, #f8fafc 0%, #e3f0ff 100%);">';
        echo '<tr>';
        echo '<th style="min-width:90px;">Employee <br> Code</th>';
        echo '<th style="min-width:120px;">Employee <br> Name</th>';
        
        foreach ($financial_months as $m => $month_name) {
            echo '<th style="min-width:40px;">' . $month_name . '</th>';
        }
        
        echo '<th style="min-width:60px;">Total Present</th>';
        echo '</tr></thead><tbody>';
        
        foreach ($employees as $code => $name) {
            if (isset($_GET['employee_code']) && $_GET['employee_code'] !== '' && $code !== $_GET['employee_code']) continue;
            echo '<tr>';
            echo '<td class="bg-white">' . htmlspecialchars($code) . '</td>';
            echo '<td class="bg-white">' . htmlspecialchars($name) . '</td>';
            $yearly_total = 0;
            
            foreach ($financial_months as $m => $month_name) {
                $present = isset($attendance_summary[$code][$m]) ? $attendance_summary[$code][$m] : 0;
                $yearly_total += $present;
                echo '<td>' . $present . '</td>';
            }
            
            echo '<td class="fw-bold">' . $yearly_total . '</td>';
            echo '</tr>';
        }
        echo '</tbody></table></div>';
        
        // Graphical view (Chart.js)

    } else {
        // Monthly report view remains the same
        ?>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle rounded-4 overflow-hidden">
                <thead class="table-light" style="background: linear-gradient(90deg, #f8fafc 0%, #e3f0ff 100%);">
                    <tr>
                        <th style="min-width:90px;max-width:80px;width:65px;">Employee <br>Code</th>
                        <th style="min-width:120px;max-width:120px;width:120px;">Employee<br> Name</th>
                        <th style="min-width:70px;max-width:70px;width:40px;">Total<br>Day</th>
                        <th style="min-width:75px;max-width:75px;width:75px;">Total<br>Working<br>Day</th>
                        <th style="min-width:65px;max-width:65px;width:65px;">Total<Br>Present</th>
                        <?php for ($day = 1; $day <= $total_days; $day++):
                            $date = date('Y-m-d', mktime(0,0,0,$month,$day,$year));
                            $day_short = date('D', strtotime($date));
                            $date_label = date('d', strtotime($date));
                            echo "<th style=\"min-width:30px;max-width:30px;width:30px;\">{$date_label}<br>{$day_short}</th>";
                        endfor; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($employees as $code => $name): ?>
                    <tr>
                        <td class="bg-white" style="min-width:90px;max-width:90px;width:90px;"><?php echo htmlspecialchars($code); ?></td>
                        <td class="bg-white" style="min-width:120px;max-width:120px;width:120px;"><?php echo htmlspecialchars($name); ?></td>
                        <?php
                        // Calculate totals for this employee
                        $total_days = date('t', mktime(0,0,0,$month,1,$year));
                        $total_working_days = 0;
                        $total_present = 0;
                        for ($day = 1; $day <= $total_days; $day++) {
                            $date = date('Y-m-d', mktime(0,0,0,$month,$day,$year));
                            $day_name = date('l', strtotime($date));
                            if ($day_name !== 'Sunday' && !isset($holidays[$date])) {
                                $total_working_days++;
                            }
                            if (!empty($leave_status[$code][$date]) || !empty($attendance_data[$code][$date])) {
                                $total_present++;
                            }
                        }
                        ?>
                        <td class="bg-white" style="min-width:55px;max-width:55px;width:55px;"><?php echo $total_days; ?></td>
                        <td class="bg-white" style="min-width:75px;max-width:75px;width:75px;"><?php echo $total_working_days; ?></td>
                        <td class="bg-white" style="min-width:65px;max-width:65px;width:65px;"><?php echo $total_present; ?></td>
                        <?php for ($day = 1; $day <= $total_days; $day++):
                            $date = date('Y-m-d', mktime(0,0,0,$month,$day,$year));
                            $day_name = date('l', strtotime($date));
                            if (isset($holidays[$date])) {
                                if (!empty($attendance_data[$code][$date])) {
                                    echo '<td class="holiday-cell">P/H</td>';
                                } else {
                                    echo '<td class="holiday-cell">H</td>';
                                }
                            } else if ($day_name === 'Sunday') {
                                if (!empty($attendance_data[$code][$date])) {
                                    echo '<td class="present-cell">P</td>';
                                } else {
                                    echo '<td class="sunday-cell">S</td>';
                                }
                            } else if (!empty($leave_status[$code][$date])) {
                                echo '<td class="leave-cell">L</td>';
                            } else if (!empty($attendance_data[$code][$date])) {
                                echo '<td class="present-cell">P</td>';
                            } else {
                                echo '<td class="absent-cell">A</td>';
                            }
                        endfor; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php
    }
    ?>
</div>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function downloadAttendanceTxt() {
    var reportType = document.querySelector('input[name="report_type"]:checked').value;
    var year = document.getElementById('year').value;
    var employeeSelect = document.getElementById('employee_code');
    var employeeName = '';
    if (employeeSelect && employeeSelect.value) {
        employeeName = employeeSelect.options[employeeSelect.selectedIndex].text;
    }
    var heading = '';
    var filename = '';
    if (reportType === 'yearly') {
        heading = 'BengalNet - Financial Year Attendance Report for ' + year + '-' + (parseInt(year)+1) + (employeeName ? (' - ' + employeeName) : '') + '\n\n';
        filename = 'attendance_report_FY_' + year + '-' + (parseInt(year)+1) + (employeeName ? ('_' + employeeSelect.value) : '') + '.xls';
    } else {
        var month = document.getElementById('month').value;
        var monthName = document.getElementById('month').options[document.getElementById('month').selectedIndex].text;
        heading = 'BengalNet - Monthly Attendance Report for ' + monthName + ' ' + year + '\n\n';
        filename = 'attendance_report_' + monthName + '_' + year + '.xls';
    }
    var table = document.querySelector('.table');
    if (!table) return;
    let txt = heading;
    var headers = table.querySelectorAll('thead th');
    let headerRow = [];
    headers.forEach(function(th) {
        headerRow.push(th.innerText.replace(/\n/g, ' ').replace(/\s+/g, ' ').trim());
    });
    txt += headerRow.join('\t') + '\n';
    var rows = table.querySelectorAll('tbody tr');
    rows.forEach(function(row) {
        let rowData = [];
        row.querySelectorAll('td').forEach(function(td) {
            rowData.push(td.innerText.replace(/\n/g, ' ').replace(/\s+/g, ' ').trim());
        });
        txt += rowData.join('\t') + '\n';
    });
    var blob = new Blob([txt], {type: 'text/plain'});
    var link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
</script>
</body>
</html>
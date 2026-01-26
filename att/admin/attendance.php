<?php

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Role check: Only allow managers
if ($_SESSION['role'] !== 'manager') {
    $page_title='Attendance Management';
    $active_page='attendance';
    include __DIR__ . '/includes/header.php';
    echo '<div class="container-fluid"><div class="alert alert-danger text-center mt-5" style="font-size:1.5rem;">You are not authorized to access this page.</div></div>';
    include __DIR__ . '/includes/footer.php';
    exit();
}
?>
<?php
require_once '../db.php';


// Get filters
$month = isset($_GET['month']) ? $_GET['month'] : date('m');
$year = isset($_GET['year']) ? $_GET['year'] : date('Y');
$employee_code = isset($_GET['employee_code']) ? $_GET['employee_code'] : '';

// Get all employees for filter
$sql = "SELECT employee_code, CONCAT(first_name, ' ', last_name) as full_name 
        FROM employees 
        WHERE status = 'active' 
        ORDER BY first_name, last_name";
$employees = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

// Initialize variables
$attendance_records = [];
$summary = [
    'present' => 0,
    'late' => 0,
    'absent' => 0,
    'weekoff' => 0,
    'leave' => 0
];

// Get all dates in the month
$start_date = date('Y-m-01', strtotime("$year-$month-01"));
$end_date = date('Y-m-t', strtotime("$year-$month-01"));

// Calculate number of Sundays in the month
$sundays = 0;
$current_date = strtotime($start_date);
while ($current_date <= strtotime($end_date)) {
    if (date('N', $current_date) == 7) { // 7 = Sunday
        $sundays++;
    }
    $current_date = strtotime('+1 day', $current_date);
}

// Require employee selection
if (empty($employee_code)) {
    $error_message = "Please select an employee";
} else {
    // Get attendance records for the month
    $sql = "SELECT a.*, CONCAT(e.first_name, ' ', e.last_name) as employee_name, 
                   e.employee_code, DATE(a.punch_in_time) as date, l.location_name
            FROM attendance a
            JOIN employees e ON a.employee_code = e.employee_code 
            LEFT JOIN locations l ON a.location_id = l.location_id
            WHERE MONTH(a.punch_in_time) = ? 
            AND YEAR(a.punch_in_time) = ? 
            AND a.employee_code = ?
            ORDER BY a.punch_in_time ASC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iis", $month, $year, $employee_code);
    $stmt->execute();
    $result = $stmt->get_result();
    $employee_name = '';

    // Initialize attendance records array with all dates
    $attendance_records = [];
    $current_date = strtotime($start_date);
    while ($current_date <= strtotime($end_date)) {
        $date_str = date('Y-m-d', $current_date);
        $day_of_week = date('N', $current_date);
        $attendance_records[$date_str] = [
            'date' => $date_str,
            'employee_code' => $employee_code,
            'employee_name' => '',
            'punch_in_time' => null,
            'punch_out_time' => null,
            'status' => 'absent',
            'notes' => '',
            'is_weekoff' => ($day_of_week == 7) // Sunday
        ];
        $current_date = strtotime('+1 day', $current_date);
    }

    // Process actual attendance records
    while ($record = $result->fetch_assoc()) {
        $date_str = $record['date'];
        $record['status'] = $record['status'] ?? 'present';
        $record['is_weekoff'] = (date('N', strtotime($date_str)) == 7); // Sunday
        $attendance_records[$date_str] = $record;
        $employee_name = $record['employee_name'];
    }

    // Fallback: Get employee name if attendance data was empty
    if (empty($employee_name)) {
        $emp_stmt = $conn->prepare("SELECT CONCAT(first_name, ' ', last_name) as full_name FROM employees WHERE employee_code = ?");
        $emp_stmt->bind_param("s", $employee_code);
        $emp_stmt->execute();
        $emp_result = $emp_stmt->get_result();
        if ($emp_row = $emp_result->fetch_assoc()) {
            $employee_name = $emp_row['full_name'];
        }
    }

    // Get holidays for this month
    $holiday_days = [];
    $hol_sql = "SELECT holiday_date, name FROM holidays WHERE MONTH(holiday_date) = ? AND YEAR(holiday_date) = ?";
    $hol_stmt = $conn->prepare($hol_sql);
    $hol_stmt->bind_param("ii", $month, $year);
    $hol_stmt->execute();
    $hol_res = $hol_stmt->get_result();
    while ($h = $hol_res->fetch_assoc()) {
        $holiday_days[$h['holiday_date']] = $h['name'];
    }

    // Get leave status for the selected employee
    $leave_status_sql = "SELECT start_date, end_date, status, leave_type 
                        FROM leave_applications 
                        WHERE employee_code = ? 
                        AND (
                            (YEAR(start_date) = ? AND MONTH(start_date) = ?) 
                            OR (YEAR(end_date) = ? AND MONTH(end_date) = ?)
                        )";
    $leave_status_stmt = $conn->prepare($leave_status_sql);
    $leave_status_stmt->bind_param("siiii", $employee_code, $year, $month, $year, $month);
    $leave_status_stmt->execute();
    $leave_status_result = $leave_status_stmt->get_result();

    $leave_status = [];
    $leave_days = [];
    while ($leave = $leave_status_result->fetch_assoc()) {
        $start = strtotime($leave['start_date']);
        $end = strtotime($leave['end_date']);
        
        // Add leave status for each day in the leave period
        for ($day = $start; $day <= $end; $day = strtotime('+1 day', $day)) {
            $date_str = date('Y-m-d', $day);
            $leave_status[$date_str] = $leave['status'];
            $leave_days[$date_str] = $leave['leave_type'];
        }
    }

    $leave_summary = [
        'approved' => 0,
        'pending' => 0,
        'rejected' => 0
    ];

    foreach ($leave_status as $status) {
        $status = strtolower($status);
        if (isset($leave_summary[$status])) {
            $leave_summary[$status]++;
        }
    }

    // Recalculate summary properly
    $summary = [
        'present' => 0,
        'absent' => 0,
        'weekoff' => $sundays, // Total Sundays in month
        'leave' => 0
    ];

    foreach ($attendance_records as $record) {
        $date = strtotime($record['date']);
        $date_str = date('Y-m-d', $date);
        $is_weekoff = (date('N', $date) == 7); // Sunday
        $is_holiday = isset($holiday_days[$date_str]);
        $has_punch_in = !empty($record['punch_in_time']);
        
        // Check if this was a leave day (regardless of attendance)
        if (isset($leave_status[$record['date']])) {
            if (strtolower($leave_status[$record['date']]) === 'approved') {
                $summary['leave']++;
                continue; // Count as leave day, skip present/absent counting
            }
        }
        
        // For Sundays (weekoff)
        if ($is_weekoff) {
            if ($has_punch_in) {
                $summary['present']++; // Count as present if punched in
            }
            continue;
        }
        
        // For holidays and regular days (holidays are now treated as working days)
        $status = strtolower($record['status'] ?? 'absent');
        if ($status === 'present' && $has_punch_in) {
            $summary['present']++;
        } else {
            $summary['absent']++;
        }
    }

    // Calculate total duration for the month
    $total_seconds = 0;
    foreach ($attendance_records as $record) {
        if (!empty($record['punch_in_time']) && !empty($record['punch_out_time'])) {
            $in = strtotime($record['punch_in_time']);
            $out = strtotime($record['punch_out_time']);
            if ($in && $out && $out > $in) {
                $total_seconds += ($out - $in);
            }
        }
    }
    $total_hours = floor($total_seconds / 3600);
    $total_minutes = floor(($total_seconds % 3600) / 60);
    $total_duration = sprintf('%02d:%02d', $total_hours, $total_minutes);

    $total_days = count($attendance_records);
}

// Initialize leave balances with default values
$leave_balances = [
    'CL' => 0, 
    'SL' => 0, 
    'PL' => 0, 
    'ML' => 0, 
    'PAL' => 0, 
    'BL' => 0, 
    'CO' => 0, 
    'MRL' => 0, 
    'HL' => 0
];

// Fetch leave balances for the selected employee
if (!empty($employee_code)) {
    // Get current financial year
    $today = date('Y-m-d');
    $current_month = (int)date('m');
    $current_year = (int)date('Y');
    
    if ($current_month >= 4) {
        $fy_start = date('Y-04-01');
        $fy_end = date('Y-03-31', strtotime('+1 year', strtotime($fy_start)));
    } else {
        $fy_start = date('Y-04-01', strtotime('-1 year'));
        $fy_end = date('Y-03-31');
    }
    
    // Get leave balances for current financial year
    $sql = "SELECT * FROM employee_leave_balances 
           WHERE employee_code = ? 
           AND financial_year_start <= ? 
           AND financial_year_end >= ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('sss', $employee_code, $today, $today);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        // Update the leave balances with actual values
        $leave_balances['CL'] = $row['CL'] ?? 0;
        $leave_balances['SL'] = $row['SL'] ?? 0;
        $leave_balances['PL'] = $row['PL'] ?? 0;
        $leave_balances['ML'] = $row['ML'] ?? 0;
        $leave_balances['PAL'] = $row['PAL'] ?? 0;
        $leave_balances['BL'] = $row['BL'] ?? 0;
        $leave_balances['CO'] = $row['CO'] ?? 0;
        $leave_balances['MRL'] = $row['MRL'] ?? 0;
        $leave_balances['HL'] = $row['HL'] ?? 0;
    } else {
        // Create a new balance record if none exists
        $insert_sql = "INSERT INTO employee_leave_balances 
                      (employee_code, CL, SL, PL, ML, PAL, BL, CO, MRL, HL, financial_year_start, financial_year_end) 
                      VALUES (?, 0, 0, 0, 0, 0, 0, 0, 0, 0, ?, ?)"; 
        $insert_stmt = $conn->prepare($insert_sql);
        $insert_stmt->bind_param("sss", $employee_code, $fy_start, $fy_end);
        $insert_stmt->execute();
    }
}
?>

<?php $page_title='Attendance Management'; $active_page='attendance'; include __DIR__ . '/includes/header.php'; ?>
    <style>
        /* page-specific styles can go here */
    </style>
            <script>
                // If the user picks from search input, set the select and submit
                const empSearch = document.getElementById('employeeSearchInput');
                const empSelect = document.querySelector('select[name="employee_code"]');
                if (empSearch && empSelect) {
                    empSearch.addEventListener('change', function() {
                        const code = this.value.trim();
                        if (!code) return;
                        for (const opt of empSelect.options) {
                            if (opt.value === code) {
                                empSelect.value = code;
                                empSelect.form.submit();
                                break;
                            }
                        }
                    });
                }
            </script>
        </div>
    </nav>

    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0">Attendance Management</h1>
            <div>
                
                <a href="all_attendance_report.php" class="btn btn-success" target="_blank">
                    <i class="bi bi-file-earmark-excel"></i> Attendance (All Employees)
                </a>
            </div>
        </div>
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php 
                echo $_SESSION['success_message'];
                unset($_SESSION['success_message']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php 
                echo $_SESSION['error_message'];
                unset($_SESSION['error_message']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Filters -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <form id="filterForm" method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Search Employee</label>
                        <input class="form-control" id="employeeSearchInput" list="employeeDatalist" placeholder="Type name or code...">
                        <datalist id="employeeDatalist">
                            <?php foreach ($employees as $employee): ?>
                                <option value="<?php echo htmlspecialchars($employee['employee_code']); ?>" label="<?php echo htmlspecialchars($employee['full_name']); ?> (<?php echo htmlspecialchars($employee['employee_code']); ?>)"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Employee</label>
                        <select class="form-select" name="employee_code">
                            <option value="">Select Employee</option>
                            <?php foreach ($employees as $employee): ?>
                            <option value="<?php echo $employee['employee_code']; ?>" 
                                    <?php echo $employee_code === $employee['employee_code'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($employee['full_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label">Month</label>
                        <select class="form-select" name="month" onchange="this.form.submit()">
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?php echo $m; ?>" <?php echo $month == $m ? 'selected' : ''; ?>>
                                <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                            </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                        <div class="col-md-3">
                        <label class="form-label">Year</label>
                        <select class="form-select" name="year" onchange="this.form.submit()">
                            <?php for ($y = date('Y'); $y >= date('Y') - 2; $y--): ?>
                            <option value="<?php echo $y; ?>" <?php echo $year == $y ? 'selected' : ''; ?>>
                                <?php echo $y; ?>
                            </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </form>
            </div>
        </div>

        <!-- Attendance Summary -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h5 class="card-title">Summary for <?php echo date('F Y', strtotime("$year-$month-01")); ?></h5>
                <div class="row text-center align-items-center">
                    <div class="col">
                        <div class="fw-bold">Total Days</div>
                        <div><?php echo $total_days; ?></div>
                    </div>
                    <div class="col">
                        <div class="fw-bold text-success">Present</div>
                        <div><?php echo $summary['present']; ?></div>
                    </div>
                    
                    <div class="col">
                        <div class="fw-bold text-danger">Absent</div>
                        <div><?php echo $summary['absent']; ?></div>
                    </div>
                    <div class="col">
                        <div class="fw-bold text-primary">Week Off (Sundays)</div>
                        <div><?php echo $summary['weekoff']; ?></div>
                    </div>
                    <div class="col">
                        <div class="fw-bold text-success">Leave (Approved)</div>
                        <div><?php echo $leave_summary['approved']; ?></div>
                    </div>
                    <div class="col">
                        <div class="fw-bold text-info">Total Duration</div>
                        <div><?php echo $total_duration; ?></div>
                    </div>
                    <div class="col">
                        <div class="fw-bold text-warning">Leave (Pending)</div>
                        <div><?php echo $leave_summary['pending']; ?></div>
                    </div>
                    <div class="col">
                        <div class="fw-bold text-danger">Leave (Rejected)</div>
                        <div><?php echo $leave_summary['rejected']; ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Show leave balances if employee is selected -->
        <?php if (!empty($employee_code)): ?>
        <div class="card p-1 my-4">
            <h5 class="mb-3">Leave Balances for <?php echo htmlspecialchars($employee_name); ?> (<?php echo htmlspecialchars($employee_code); ?>)</h5>
            <div class="row">
                <div class="col-md-4 col-12 mb-2">
                    <div class="border rounded-3 p-1 bg-light">
                        <div class="fw-bold">Casual Leave (CL) :  <?php echo $leave_balances['CL']; ?></div>
                    </div>
                </div>
                <div class="col-md-4 col-12 mb-2">
                    <div class="border rounded-3 p-1 bg-light">
                        <div class="fw-bold">Sick Leave (SL) : <?php echo $leave_balances['SL']; ?></div>
                    </div>
                </div>
                <div class="col-md-4 col-12 mb-2">
                    <div class="border rounded-3 p-1 bg-light">
                        <div class="fw-bold">Privilege Leave (PL) : <?php echo $leave_balances['PL']; ?></div>
                   </div>
                </div>
                <div class="col-md-4 col-12 mb-2">
                    <div class="border rounded-3 p-1 bg-light">
                        <div class="fw-bold">Maternity Leave (ML) : <?php echo $leave_balances['ML']; ?></div>
                    </div>
                </div>
                <div class="col-md-4 col-12 mb-2">
                    <div class="border rounded-3 p-1 bg-light">
                        <div class="fw-bold">Paternity Leave (PAL) : <?php echo $leave_balances['PAL']; ?></div>
                    </div>
                </div>
                <div class="col-md-4 col-12 mb-2">
                    <div class="border rounded-3 p-1 bg-light">
                        <div class="fw-bold">Bereavement Leave (BL) : <?php echo $leave_balances['BL']; ?></div>
                    </div>
                </div>
                <div class="col-md-4 col-12 mb-2">
                    <div class="border rounded-3 p-1 bg-light">
                        <div class="fw-bold">Compensatory Off (CO) : <?php echo $leave_balances['CO']; ?></div>
                    </div>
                </div>
                <div class="col-md-4 col-12 mb-2">
                    <div class="border rounded-3 p-1 bg-light">
                        <div class="fw-bold">Marriage Leave (MRL) : <?php echo $leave_balances['MRL']; ?></div>
                    </div>
                </div>
                <div class="col-md-4 col-12 mb-2">
                    <div class="border rounded-3 p-1 bg-light">
                        <div class="fw-bold">Half Leave (HL) : <?php echo $leave_balances['HL']; ?></div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Attendance Records with Employee Details as Heading -->
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th colspan="10">
                                    <h5>Employee: (<?php echo htmlspecialchars($employee_name); ?>) (<?php echo htmlspecialchars($employee_code); ?>)</h5>
                                </th>
                            </tr>
                            <tr>
                                <th>Date</th>
                                <th>Punch In</th>
                                <th>Punch In Image</th>
                                <th>Punch Out</th>
                                <th>Punch Out Image</th>
                                <th>Location</th>
                                <th>Status</th>
                                <th>Leave Status</th>
                                <th>Duration</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($attendance_records)): ?>
                                <?php foreach ($attendance_records as $record): ?>
                                <?php
                                    $date = strtotime($record['date']);
                                    $date_str = date('Y-m-d', $date);
                                    $is_weekoff = (date('N', $date) == 7);
                                    $is_holiday = isset($holiday_days[$date_str]);
                                    $is_leave = isset($leave_status[$record['date']]);
                                    $leave_type = $is_leave ? $leave_days[$record['date']] : '';
                                    $has_punch_in = !empty($record['punch_in_time']);
                                ?>
                                <tr>
                                    <td><?php echo date('d-m-Y l', strtotime($record['date'])); ?></td>
                                    <td>
                                        <?php if (!empty($record['punch_in_time'])): ?>
                                            <?php echo date('h:i A', strtotime($record['punch_in_time'])); ?>
                                            <?php if (isset($record['is_late']) && $record['is_late'] == 1): ?>
                                                <span class="badge bg-danger">Late</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <a href="#" onclick="openAttendanceModal('<?php echo htmlspecialchars($record['employee_code']); ?>','<?php echo htmlspecialchars($record['date']); ?>','<?php echo htmlspecialchars($employee_name); ?>','punch_in_time','<?php echo $record['punch_in_time'] ? date('H:i', strtotime($record['punch_in_time'])) : '';?>','<?php echo $record['punch_out_time'] ? date('H:i', strtotime($record['punch_out_time'])) : '';?>'); return false;">Add</a>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($record['punch_in_time']): ?>
                                            <!-- View Punch In Image -->
                                            <a href="#" data-bs-toggle="modal" data-bs-target="#imageModal" onclick="showImage('<?php echo '../' . $record['punch_in_photo']; ?>')">
                                                <i class="bi bi-eye"></i>Image
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                 
                                    <td>
                                        <?php if (!empty($record['punch_out_time'])): ?>
                                            <?php echo date('h:i A', strtotime($record['punch_out_time'])); ?>
                                        <?php else: ?>
                                            <a href="#" onclick="openAttendanceModal('<?php echo htmlspecialchars($record['employee_code']); ?>','<?php echo htmlspecialchars($record['date']); ?>','<?php echo htmlspecialchars($employee_name); ?>','punch_out_time','<?php echo $record['punch_in_time'] ? date('H:i', strtotime($record['punch_in_time'])) : '';?>','<?php echo $record['punch_out_time'] ? date('H:i', strtotime($record['punch_out_time'])) : '';?>'); return false;">Add</a>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($record['punch_out_time']): ?>
                                            <a href="#" data-bs-toggle="modal" data-bs-target="#imageModal" onclick="showImage('<?php echo '../' . $record['punch_out_photo']; ?>')">
                                                <i class="bi bi-eye"></i>Image
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                            $locName = $record['location_name'] ?? '';
                                            echo $locName ? htmlspecialchars($locName) : '-';
                                        ?>
                                    </td>
                                    <td>
                                        <?php
                                        if ($is_leave) {
                                            $status = 'Leave (' . $leave_type . ')';
                                            $statusColor = 'text-warning';
                                        } elseif ($is_holiday) {
                                            if ($has_punch_in) {
                                                $status = 'Present/Holiday (' . htmlspecialchars($holiday_days[$date_str]) . ')';
                                                $statusColor = 'text-success';
                                            } else {
                                                $status = 'Holiday (' . htmlspecialchars($holiday_days[$date_str]) . ')';
                                                $statusColor = 'text-info';
                                            }
                                        } elseif ($is_weekoff) {
                                            if ($has_punch_in) {
                                                $status = 'Present (Weekoff)';
                                                $statusColor = 'text-success';
                                            } else {
                                                $status = 'Weekoff';
                                                $statusColor = 'text-primary';
                                            }
                                        } else {
                                            $status = strtolower($record['status'] ?? 'absent');
                                            if ($status === 'present' && isset($record['is_late']) && $record['is_late'] == 1) {
                                                $status = 'late';
                                            }
                                            $statusColor = match($status) {
                                                'present' => 'text-success',
                                                'absent' => 'text-danger',
                                                'late' => 'text-warning',
                                                default => 'text-secondary',
                                            };
                                            $status = ucfirst($status);
                                        }
                                        ?>
                                        <span class="<?php echo $statusColor; ?>">
                                            <?php echo $status; ?>
                                        </span>
                                        <?php
                                            // If absent on a regular day (not holiday, not leave, not weekoff), allow applying available leave immediately
                                            if (!$is_leave && !$is_weekoff && !$is_holiday) {
                                                $rawStatus = strtolower($record['status'] ?? 'absent');
                                                if ($rawStatus === 'absent') {
                                                    ?>
                                                    <form method="POST" action="apply_absent_leave.php" class="d-inline ms-2">
                                                        <input type="hidden" name="employee_code" value="<?php echo htmlspecialchars($record['employee_code']); ?>">
                                                        <input type="hidden" name="date" value="<?php echo htmlspecialchars($record['date']); ?>">
                                                        <input type="hidden" name="redirect_employee_code" value="<?php echo htmlspecialchars($employee_code); ?>">
                                                        <input type="hidden" name="redirect_month" value="<?php echo htmlspecialchars($month); ?>">
                                                        <input type="hidden" name="redirect_year" value="<?php echo htmlspecialchars($year); ?>">
                                                        <button type="submit" class="btn btn-link p-0 align-baseline" title="Apply available leave and approve">
                                                            Apply Leave
                                                        </button>
                                                    </form>
                                                    <?php
                                                }
                                            }
                                        ?>
                                    </td>
                                    <td>
                                        <?php
                                        if ($is_leave) {
                                            $leave = strtolower($leave_status[$record['date']]);
                                            $leaveColor = match($leave) {
                                                'approved' => 'text-success',
                                                'rejected' => 'text-danger',
                                                'pending' => 'text-primary',
                                                default => 'text-secondary',
                                            };
                                            echo "<span class='{$leaveColor}'>" . ucfirst($leave) . "</span>";
                                        } else {
                                            echo '-';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <?php
                                        // Calculate duration for the day
                                        $duration = '-';
                                        if (!empty($record['punch_in_time']) && !empty($record['punch_out_time'])) {
                                            $in = strtotime($record['punch_in_time']);
                                            $out = strtotime($record['punch_out_time']);
                                            if ($in && $out && $out > $in) {
                                                $seconds = $out - $in;
                                                $hours = floor($seconds / 3600);
                                                $minutes = floor(($seconds % 3600) / 60);
                                                $duration = sprintf('%02d:%02d', $hours, $minutes);
                                            }
                                        }
                                        echo $duration;
                                        ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10" class="text-center">No attendance records found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    <!-- Total Duration for the Month -->
                    <div class="mt-3">
                        <strong>Total Duration This Month:</strong> <?php echo $total_duration; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add/Edit Attendance Modal -->
        <div class="modal fade" id="addAttendanceModal" tabindex="-1" aria-labelledby="addAttendanceModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="addAttendanceModalLabel"><?php echo htmlspecialchars($employee_name); ?> (<?php echo htmlspecialchars($employee_code); ?>)</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                    <div class="modal-body">
                        <form id="attendanceForm" method="POST" action="update_attendance.php">
                            <input type="hidden" id="employee" name="employee_code" value="">
                            <!-- Preserve current filters for redirect after save -->
                            <input type="hidden" name="redirect_employee_code" value="<?php echo htmlspecialchars($employee_code); ?>">
                            <input type="hidden" name="redirect_month" value="<?php echo htmlspecialchars($month); ?>">
                            <input type="hidden" name="redirect_year" value="<?php echo htmlspecialchars($year); ?>">
                            <div class="mb-3">
                                <div id="attendance_date_label" class="form-control-plaintext"></div>
                                <input type="hidden" id="attendance_date" name="attendance_date">
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-12 col-md-6">
                                    <div class="d-flex align-items-center">
                                        <label for="punch_in_time" class="form-label me-2 mb-0">Punch In Time</label>
                                        <input type="time" class="form-control" id="punch_in_time" name="punch_in_time" style="max-width: 180px;">
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="d-flex align-items-center">
                                        <label for="punch_out_time" class="form-label me-2 mb-0">Punch Out Time</label>
                                        <input type="time" class="form-control" id="punch_out_time" name="punch_out_time" style="max-width: 180px;">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-primary">Save Attendance</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Image Modal -->
        <div class="modal fade" id="imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="imageModalLabel">Attendance Photo</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <img id="modalImage" src="" class="img-fluid" alt="Attendance Photo">
                    </div>
                </div>
            </div>
        </div>

        <script>
            function showImage(imageSrc) {
                // Set the image source for the modal dynamically
                document.getElementById('modalImage').src = imageSrc;
            }

            function openAttendanceModal(empCode, dateStr, empName, focusField, inPrefill = '', outPrefill = '') {
                const empSelect = document.getElementById('employee');
                empSelect.value = empCode;
                const dateHiddenInput = document.getElementById('attendance_date');
                const dateLabel = document.getElementById('attendance_date_label');
                dateHiddenInput.value = dateStr;
                // Show a human readable date in the label
                try {
                    const d = new Date(dateStr);
                    const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
                    dateLabel.textContent = d.toLocaleDateString(undefined, options);
                } catch(_) {
                    dateLabel.textContent = dateStr;
                }
                // Clear times so user can set only the one needed
                const inInput = document.getElementById('punch_in_time');
                const outInput = document.getElementById('punch_out_time');
                inInput.value = inPrefill;
                outInput.value = outPrefill;
                // Lock punch in if it already exists
                inInput.readOnly = !!inPrefill;
                // Optionally lock punch out as well if it exists
                outInput.readOnly = !!outPrefill;
                if (focusField === 'punch_in_time') {
                    document.getElementById('punch_in_time').focus();
                } else if (focusField === 'punch_out_time') {
                    document.getElementById('punch_out_time').focus();
                }
                const modal = new bootstrap.Modal(document.getElementById('addAttendanceModal'));
                modal.show();
            }

            // Attendance form validation: allow one of the times
            document.getElementById('attendanceForm').addEventListener('submit', function(e) {
                const punchInTime = document.getElementById('punch_in_time').value;
                const punchOutTime = document.getElementById('punch_out_time').value;
                const attendanceDate = document.getElementById('attendance_date').value;

                if (!punchInTime && !punchOutTime) {
                    e.preventDefault();
                    alert('Provide at least one time (Check In or Check Out)');
                    return false;
                }

                if (punchInTime && punchOutTime) {
                    const punchIn = new Date(attendanceDate + 'T' + punchInTime);
                    const punchOut = new Date(attendanceDate + 'T' + punchOutTime);
                    if (punchOut <= punchIn) {
                        e.preventDefault();
                        alert('Punch-out time must be after punch-in time');
                        return false;
                    }
                }

                // Prevent future dates
                const today = new Date();
                const selectedDate = new Date(attendanceDate);
                if (selectedDate > today) {
                    e.preventDefault();
                    alert('Cannot add attendance for future dates');
                    return false;
                }
            });

            // Set max date for attendance date input to today
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('attendance_date').setAttribute('max', today);

            // Filter submit helper: allow either datalist search or dropdown to trigger
            (function() {
                const empSearch = document.getElementById('employeeSearchInput');
                const empSelect = document.querySelector('select[name="employee_code"]');
                const filterForm = document.getElementById('filterForm');
                function submitIfEmployeeChosen() {
                    const searchCode = (empSearch?.value || '').trim();
                    const selectCode = (empSelect?.value || '').trim();
                    const chosen = searchCode || selectCode;
                    if (!chosen) return;
                    if (searchCode && empSelect) {
                        for (const opt of empSelect.options) {
                            if (opt.value === searchCode) {
                                empSelect.value = searchCode;
                                break;
                            }
                        }
                    }
                    filterForm?.submit();
                }
                if (empSearch) empSearch.addEventListener('change', submitIfEmployeeChosen);
                if (empSelect) empSelect.addEventListener('change', submitIfEmployeeChosen);
            })();
        </script>

        <?php include __DIR__ . '/includes/footer.php'; ?>
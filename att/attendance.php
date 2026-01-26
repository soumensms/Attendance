<?php
require_once 'includes/auth.php';

$employee_code = $_SESSION['employee_code'];
$employee_name = $_SESSION['full_name'];

// Get current month and year if not specified
$month = isset($_GET['month']) ? $_GET['month'] : date('m');
$year = isset($_GET['year']) ? $_GET['year'] : date('Y');

// Get employee settings for individual timing
$emp_settings_sql = "SELECT punch_in_time FROM employees WHERE employee_code = ?";
$emp_settings_stmt = $conn->prepare($emp_settings_sql);
$emp_settings_stmt->bind_param("s", $employee_code);
$emp_settings_stmt->execute();
$emp_settings = $emp_settings_stmt->get_result()->fetch_assoc();

// Get global settings
$settings_res = $conn->query("SELECT * FROM attendance_settings WHERE setting_key = 'default_in_time'");
$default_in_time = '09:30:00';
if ($settings_res && $row = $settings_res->fetch_assoc()) {
    $default_in_time = $row['setting_value'];
}
$required_punch_in = !empty($emp_settings['punch_in_time']) ? $emp_settings['punch_in_time'] : $default_in_time;

// Get attendance data for the selected month
$sql = "SELECT 
            DATE(punch_in_time) as date,
            TIME(punch_in_time) as punch_in_time,
            TIME(punch_out_time) as punch_out_time,
            TIMESTAMPDIFF(MINUTE, punch_in_time, punch_out_time) as duration_minutes,
            punch_in_lat,
            punch_in_lng,
            punch_out_lat,
            punch_out_lng,
            l.location_name as punch_in_location,
            l.location_name as punch_out_location
        FROM attendance a
        LEFT JOIN locations l ON a.location_id = l.location_id
        WHERE employee_code = ? 
        AND MONTH(punch_in_time) = ?
        AND YEAR(punch_in_time) = ?
        ORDER BY punch_in_time DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("sii", $employee_code, $month, $year);
$stmt->execute();
$result = $stmt->get_result();

// Get approved leave days for this month
$leave_sql = "SELECT start_date, end_date, leave_type, reason 
              FROM leave_applications 
              WHERE employee_code = ? 
              AND status = 'approved'
              AND (
                  (MONTH(start_date) = ? AND YEAR(start_date) = ?) OR
                  (MONTH(end_date) = ? AND YEAR(end_date) = ?)
              )";
$leave_stmt = $conn->prepare($leave_sql);
$leave_stmt->bind_param("siiii", $employee_code, $month, $year, $month, $year);
$leave_stmt->execute();
$leave_result = $leave_stmt->get_result();

// Process leave days
$leave_days = [];
while ($leave = $leave_result->fetch_assoc()) {
    $start = new DateTime($leave['start_date']);
    $end = new DateTime($leave['end_date']);
    
    // Include the end date in the period
    $end = $end->modify('+1 day');
    
    $period = new DatePeriod($start, new DateInterval('P1D'), $end);
    
    foreach ($period as $date) {
        if ($date->format('m') == $month && $date->format('Y') == $year) {
            $leave_days[$date->format('Y-m-d')] = [
                'leave_type' => $leave['leave_type'],
                'reason' => $leave['reason']
            ];
        }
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

// Calculate total hours for the month
$total_minutes = 0;
$attendance_data = [];
$present_days = [];

while ($row = $result->fetch_assoc()) {
    $attendance_data[] = $row;
    $present_days[date('Y-m-d', strtotime($row['date']))] = $row;
   if ($row['duration_minutes']) {
    $total_minutes += $row['duration_minutes'];
}
}

// Get total days in month
$total_days = date('t', mktime(0, 0, 0, $month, 1, $year));

// Calculate absent days (excluding Sundays and leave days, but including holidays as working days)
$absent_days = [];
for ($day = 1; $day <= $total_days; $day++) {
    $date = date('Y-m-d', mktime(0, 0, 0, $month, $day, $year));
    $day_of_week = date('N', mktime(0, 0, 0, $month, $day, $year));

    // Skip Sundays (7) and leave days only
    if (
        $day_of_week != 7 &&
        !isset($present_days[$date]) &&
        !isset($leave_days[$date])
    ) {
        $absent_days[] = $date;
    }
}

$total_absent = count($absent_days);
$total_present = count($present_days);
$total_leave = count($leave_days);
$total_holiday = count($holiday_days);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <?php include 'includes/common_head.php'; ?>
    <title>Attendance Report - <?= htmlspecialchars($employee_name) ?></title>
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2c3e50;
            --success-color: #2ecc71;
            --danger-color: #e74c3c;
            --warning-color: #f39c12;
            --info-color: #1abc9c;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
            padding-bottom: 60px;
            color: #333;
        }

        .compact-card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 15px;
            overflow: hidden;
        }

        .compact-card .card-header {
            background: white;
            border-bottom: 1px solid #ecf0f1;
            font-weight: 600;
            color: var(--secondary-color);
            padding: 12px 15px;
        }

        .compact-card .card-body {
            padding: 15px;
        }

        .status-badge {
            font-size: 0.7rem;
            padding: 3px 8px;
            border-radius: 10px;
            font-weight: 500;
        }

        .status-present {
            background-color: #d4edda;
            color: #155724;
        }

        .status-absent {
            background-color: #f8d7da;
            color: #721c24;
        }

        .status-leave {
            background-color: #d1ecf1;
            color: #0c5460;
        }

        .status-weekend {
            background-color: #e9ecef;
            color: #495057;
        }

        .status-holiday {
            background-color: #efe3ff;
            color: #6f42c1;
        }

        .form-select {
            border-radius: 8px;
            padding: 8px 12px;
        }

        .attendance-row {
            transition: all 0.2s ease;
        }

        .attendance-row:hover {
            background-color: #f8f9fa;
        }

        .hours-worked {
            font-weight: 600;
            color: var(--secondary-color);
        }

        .mobile-card {
            margin-bottom: 1rem;
            border: 1px solid #dee2e6;
            border-radius: 0.25rem;
        }

        .mobile-card .card-body {
            padding: 1rem;
        }

        .mobile-label {
            font-weight: bold;
            color: #6c757d;
        }

        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: white;
            box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            padding: 5px 0;
        }

        .nav-item {
            padding: 8px 16px;
            text-align: center;
            color: var(--ios-text-secondary);
            text-decoration: none;
            border-radius: 20px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .nav-item.active {
            color: var(--ios-primary);
            background: rgba(0, 122, 255, 0.1);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .nav-icon {
            font-size: 1.4rem;
            display: block;
            margin-bottom: 4px;
            transition: transform 0.2s ease;
        }

       
        .nav-item.active {
            color:#007AFF;
            background: rgba(0, 122, 255, 0.1);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .nav-label {
            font-size: 0.75rem;
            font-weight: 500;
            letter-spacing: -0.01em;
        }


        .summary-card {
            border-radius: 8px;
            transition: all 0.3s ease;
            border: none;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        .summary-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>

<body>
    <div class="container py-3">

        <!-- Month/Year Selector -->
        <div class="card compact-card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-2 align-items-center">
                    <div class="col-6 col-md-3">
                        <label for="month" class="form-label visually-hidden">Month</label>
                        <select class="form-select" id="month" name="month">
                            <?php
                            for ($m = 1; $m <= 12; $m++) {
                                $selected = ($m == $month) ? 'selected' : '';
                                echo "<option value='$m' $selected>" . date('F', mktime(0, 0, 0, $m, 1)) . "</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <label for="year" class="form-label visually-hidden">Year</label>
                        <select class="form-select" id="year" name="year">
                            <?php
                            $current_year = date('Y');
                            for ($y = $current_year; $y >= $current_year - 2; $y--) {
                                $selected = ($y == $year) ? 'selected' : '';
                                echo "<option value='$y' $selected>$y</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-filter"></i> View Report
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Summary Card -->
        <div class="card summary-card mb-4">
            <div class="card-body">
                <div class="row">
                   
                    <div class="col-6 col-md-3 mb-2 mb-md-0">
                        <div class="fw-bold">Total Hours</div>
<div><?= sprintf("%02dh %02dm", floor($total_minutes / 60), $total_minutes % 60) ?></div>                    </div>
                    <div class="col-6 col-md-2">
                        <div class="fw-bold">Present Days</div>
                        <div class="text-success"><?= $total_present ?> days</div>
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="fw-bold">Absent Days</div>
                        <div class="text-danger"><?= $total_absent ?> days</div>
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="fw-bold">Leave Days</div>
                        <div class="text-primary"><?= $total_leave ?> days</div>
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="fw-bold">Holidays</div>
                        <div class="text-purple" style="color:#6f42c1;"><?= $total_holiday ?> days</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Attendance Records -->
        <div class="card compact-card">
            <div class="card-body p-0">
               
                <!-- Desktop View (hidden on mobile) -->
                <div class="d-none d-md-block">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Day</th>
                                    <th>Status</th>
                                    <th>Punch In</th>
                                    <th>Location</th>
                                    <th>Punch Out</th>
                                    <th>Location</th>
                                    <th>Duration</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                for ($day = 1; $day <= $total_days; $day++) {
                                    $date = date('Y-m-d', mktime(0, 0, 0, $month, $day, $year));
                                    $day_of_week = date('N', mktime(0, 0, 0, $month, $day, $year));

                                    $record = $present_days[$date] ?? null;
                                    $is_leave = isset($leave_days[$date]);
                                    $late_info = "";

                                    if ($record) {
                                        $actual_in = date('H:i:s', strtotime($record['punch_in_time']));
                                        if ($actual_in > $required_punch_in) {
                                            $t1 = strtotime($actual_in);
                                            $t2 = strtotime($required_punch_in);
                                            $diff = $t1 - $t2;
                                            $hours = floor($diff / 3600);
                                            $minutes = floor(($diff % 3600) / 60);
                                            $late_info = " (" . ($hours > 0 ? $hours . "H " : "") . $minutes . "M Late)";
                                        }
                                    }

                                    // Determine status
                                    if (isset($holiday_days[$date])) {
                                        if ($record) {
                                            $status = 'Present/Holiday (' . htmlspecialchars($holiday_days[$date]) . ')';
                                            $status_class = 'status-present';
                                        } else {
                                            $status = 'Holiday (' . htmlspecialchars($holiday_days[$date]) . ')';
                                            $status_class = 'status-holiday';
                                        }
                                    } elseif ($day_of_week == 7) {
                                        $status = 'Weekend';
                                        $status_class = 'status-weekend';
                                    } elseif ($is_leave) {
                                        $leave_info = $leave_days[$date];
                                        $status = 'Leave (' . $leave_info['leave_type'] . ')';
                                        if (!empty($leave_info['reason'])) {
                                            $status .= ': ' . htmlspecialchars($leave_info['reason']);
                                        }
                                        $status_class = 'status-leave';
                                    } else {
                                        $status = $record ? 'Present' : 'Absent';
                                        if ($record && !empty($late_info)) {
                                            $status .= $late_info;
                                        }
                                        $status_class = $record ? 'status-present' : 'status-absent';
                                    }
                                ?>
                                    <tr class="attendance-row">
                                        <td><?= date('d M', strtotime($date)) ?></td>
                                        <td><?= date('D', strtotime($date)) ?></td>
                                        <td><span class="status-badge <?= $status_class ?>"><?= $status ?></span></td>
                                        <td><?= $record ? $record['punch_in_time'] : '-' ?></td>
                                        <td><?= $record ? htmlspecialchars($record['punch_in_location'] ?? '-') : '-' ?></td>
                                        <td><?= $record ? ($record['punch_out_time'] ?? '-') : '-' ?></td>
                                        <td><?= $record ? htmlspecialchars($record['punch_out_location'] ?? '-') : '-' ?></td>
                                        <td class="hours-worked">
                                            <?php
                                            if ($record && $record['duration_minutes']) {
                                                $hours = floor($record['duration_minutes'] / 60);
                                                $minutes = $record['duration_minutes'] % 60;
                                                echo sprintf("%dh %02dm", $hours, $minutes);
                                            } else {
                                                echo '-';
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Mobile View (hidden on desktop) -->
                <div class="d-md-none">
                    <?php
                    for ($day = 1; $day <= $total_days; $day++) {
                        $date = date('Y-m-d', mktime(0, 0, 0, $month, $day, $year));
                        $day_of_week = date('N', mktime(0, 0, 0, $month, $day, $year));

                        $record = $present_days[$date] ?? null;
                        $is_leave = isset($leave_days[$date]);
                        $late_info = "";

                        if ($record) {
                            $actual_in = date('H:i:s', strtotime($record['punch_in_time']));
                            if ($actual_in > $required_punch_in) {
                                $t1 = strtotime($actual_in);
                                $t2 = strtotime($required_punch_in);
                                $diff = $t1 - $t2;
                                $hours = floor($diff / 3600);
                                $minutes = floor(($diff % 3600) / 60);
                                $late_info = " (" . ($hours > 0 ? $hours . "H " : "") . $minutes . "M Late)";
                            }
                        }

                        if (isset($holiday_days[$date])) {
                            if ($record) {
                                $status = 'Present/Holiday (' . htmlspecialchars($holiday_days[$date]) . ')';
                                $status_class = 'status-present';
                            } else {
                                $status = 'Holiday (' . htmlspecialchars($holiday_days[$date]) . ')';
                                $status_class = 'status-holiday';
                            }
                        } elseif ($day_of_week == 7) {
                            $status = 'Weekend';
                            $status_class = 'status-weekend';
                        } elseif ($is_leave) {
                            $leave_info = $leave_days[$date];
                            $status = 'Leave (' . $leave_info['leave_type'] . ')';
                            if (!empty($leave_info['reason'])) {
                                $status .= ': ' . htmlspecialchars($leave_info['reason']);
                            }
                            $status_class = 'status-leave';
                        } else {
                            $status = $record ? 'Present' : 'Absent';
                            if ($record && !empty($late_info)) {
                                $status .= $late_info;
                            }
                            $status_class = $record ? 'status-present' : 'status-absent';
                        }
                    ?>
                        <div class="mobile-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between mb-2">
                                    <div>
                                        <span class="fw-bold"><?= date('D, d M', strtotime($date)) ?></span>
                                    </div>
                                    <div>
                                        <span class="status-badge <?= $status_class ?>"><?= $status ?></span>
                                    </div>
                                </div>

                                <?php if ($record): ?>
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="mobile-label">Punch In</div>
                                            <div><?= $record['punch_in_time'] ?></div>
                                            <small class="text-muted"><?= htmlspecialchars($record['punch_in_location'] ?? 'No location') ?></small>
                                        </div>
                                        <div class="col-6">
                                            <div class="mobile-label">Punch Out</div>
                                            <div><?= $record['punch_out_time'] ?? '-' ?></div>
                                            <small class="text-muted"><?= htmlspecialchars($record['punch_out_location'] ?? 'No location') ?></small>
                                        </div>
                                    </div>
                                    <div class="mt-2">
                                        <div class="mobile-label">Duration</div>
                                        <div class="hours-worked">
                                            <?php
                                            if ($record['duration_minutes']) {
                                                $hours = floor($record['duration_minutes'] / 60);
                                                $minutes = $record['duration_minutes'] % 60;
                                                echo sprintf("%dh %02dm", $hours, $minutes);
                                            } else {
                                                echo '-';
                                            }
                                            ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <?php $active = 'attendance'; include 'includes/bottom_nav.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
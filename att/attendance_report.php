<?php
session_start();
require_once 'db.php';

// Check login
if (!isset($_SESSION['employee_code'])) {
    header("Location: login.html");
    exit();
}

$employee_code = $_SESSION['employee_code'];
$employee_name = $_SESSION['full_name'];

// Get current month and year if not specified
$month = isset($_GET['month']) ? $_GET['month'] : date('m');
$year = isset($_GET['year']) ? $_GET['year'] : date('Y');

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
            is_late,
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

// Calculate total hours for the month
$total_hours = 0;
$attendance_data = [];
$present_days = [];

while ($row = $result->fetch_assoc()) {
    $attendance_data[] = $row;
    $present_days[date('Y-m-d', strtotime($row['date']))] = $row;
    if ($row['duration_minutes']) {
        $total_hours += $row['duration_minutes'] / 60;
    }
}

// Get total days in month
$total_days = date('t', mktime(0, 0, 0, $month, 1, $year));

// Calculate absent days (excluding Sundays)
$absent_days = [];
for ($day = 1; $day <= $total_days; $day++) {
    $date = date('Y-m-d', mktime(0, 0, 0, $month, $day, $year));
    $day_of_week = date('N', mktime(0, 0, 0, $month, $day, $year));
    
    // Skip Sundays (7)
    if ($day_of_week != 7 && !isset($present_days[$date])) {
        $absent_days[] = $date;
    }
}

$total_absent = count($absent_days);
$total_present = count($present_days);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Report - <?php echo htmlspecialchars($employee_name); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .status-badge {
            padding: 5px 10px;
            border-radius: 4px;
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
        .status-weekend {
            background-color: #e9ecef;
            color: #495057;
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
        @media (max-width: 768px) {
            .table-responsive {
                border: 0;
            }
            .summary-card .col-md-3 {
                margin-bottom: 1rem;
            }
        }
    </style>
</head>
<body class="bg-light">
    <div class="container py-4">
        <!-- Header -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h4 mb-1">Attendance Report</h1>
                <h2 class="h5 text-muted"><?php echo htmlspecialchars($employee_name); ?></h2>
            </div>
            <a href="dashboard.php" class="btn btn-outline-primary mt-3 mt-md-0">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <!-- Month/Year Selector -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-12 col-md-4">
                        <label for="month" class="form-label">Month</label>
                        <select class="form-select" id="month" name="month">
                            <?php
                            for ($m = 1; $m <= 12; $m++) {
                                $selected = ($m == $month) ? 'selected' : '';
                                echo "<option value='$m' $selected>" . date('F', mktime(0, 0, 0, $m, 1)) . "</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="year" class="form-label">Year</label>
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
                    <div class="col-12 col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-filter"></i> View Report
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Summary Card -->
        <div class="card shadow-sm mb-4">
            <div class="card-body summary-card">
                <h5 class="card-title">Monthly Summary</h5>
                <div class="row">
                    <div class="col-6 col-md-3 mb-2 mb-md-0">
                        <div class="fw-bold">Employee</div>
                        <div><?php echo htmlspecialchars($employee_name); ?></div>
                    </div>
                    <div class="col-6 col-md-3 mb-2 mb-md-0">
                        <div class="fw-bold">Total Hours</div>
                        <div><?php echo number_format($total_hours, 2); ?> hours</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="fw-bold">Present Days</div>
                        <div class="text-success"><?php echo $total_present; ?> days</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="fw-bold">Absent Days</div>
                        <div class="text-danger"><?php echo $total_absent; ?> days</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Attendance Records -->
        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="card-title mb-3">Daily Records</h5>
                
                <!-- Desktop View (hidden on mobile) -->
                <div class="d-none d-md-block">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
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
                                    
                                    // Determine status
                                    if ($day_of_week == 7) {
                                        $status = 'Weekend';
                                        $status_class = 'status-weekend';
                                    } else {
                                        $status = $record ? 'Present' : 'Absent';
                                        $status_class = $record ? 'status-present' : 'status-absent';
                                    }
                                ?>
                                <tr>
                                    <td><?php echo date('d M', strtotime($date)); ?></td>
                                    <td><?php echo date('D', strtotime($date)); ?></td>
                                    <td><span class="status-badge <?php echo $status_class; ?>"><?php echo $status; ?></span></td>
                                    <td>
                                        <?php echo $record ? $record['punch_in_time'] : '-'; ?>
                                        <?php if ($record && isset($record['is_late']) && $record['is_late'] == 1): ?>
                                            <span class="badge bg-danger">Late</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $record ? htmlspecialchars($record['punch_in_location'] ?? '-') : '-'; ?></td>
                                    <td><?php echo $record ? ($record['punch_out_time'] ?? '-') : '-'; ?></td>
                                    <td><?php echo $record ? htmlspecialchars($record['punch_out_location'] ?? '-') : '-'; ?></td>
                                    <td>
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
                        
                        if ($day_of_week == 7) {
                            $status = 'Weekend';
                            $status_class = 'status-weekend';
                        } else {
                            $status = $record ? 'Present' : 'Absent';
                            $status_class = $record ? 'status-present' : 'status-absent';
                        }
                    ?>
                    <div class="mobile-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2">
                                <div>
                                    <span class="fw-bold"><?php echo date('D, d M', strtotime($date)); ?></span>
                                </div>
                                <div>
                                    <span class="status-badge <?php echo $status_class; ?>"><?php echo $status; ?></span>
                                </div>
                            </div>
                            
                            <?php if ($record): ?>
                            <div class="row">
                                <div class="col-6">
                                    <div class="mobile-label">Punch In</div>
                                    <div>
                                        <?php echo $record['punch_in_time']; ?>
                                        <?php if (isset($record['is_late']) && $record['is_late'] == 1): ?>
                                            <span class="badge bg-danger">Late</span>
                                        <?php endif; ?>
                                    </div>
                                    <small class="text-muted"><?php echo htmlspecialchars($record['punch_in_location'] ?? 'No location'); ?></small>
                                </div>
                                <div class="col-6">
                                    <div class="mobile-label">Punch Out</div>
                                    <div><?php echo $record['punch_out_time'] ?? '-'; ?></div>
                                    <small class="text-muted"><?php echo htmlspecialchars($record['punch_out_location'] ?? 'No location'); ?></small>
                                </div>
                            </div>
                            <div class="mt-2">
                                <div class="mobile-label">Duration</div>
                                <div>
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

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
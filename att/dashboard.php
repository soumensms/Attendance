<?php
require_once 'includes/auth.php';

$employee_code = $_SESSION['employee_code'];
$employee_name = $_SESSION['full_name'];

// Get employee photo and punch times from database
$photo_sql = "SELECT photo, phone, punch_in_time as emp_punch_in, punch_out_time as emp_punch_out FROM employees WHERE employee_code = ?";
$photo_stmt = $conn->prepare($photo_sql);
$photo_stmt->bind_param("s", $employee_code);
$photo_stmt->execute();
$photo_result = $photo_stmt->get_result();
$employee_photo = 'profile.jpg'; // default
$phone = '';
$emp_punch_in = null;
$emp_punch_out = null;

if ($photo_result->num_rows > 0) {
    $photo_row = $photo_result->fetch_assoc();
    $phone = $photo_row['phone'];
    $emp_punch_in = $photo_row['emp_punch_in'];
    $emp_punch_out = $photo_row['emp_punch_out'];
    if (!empty($photo_row['photo'])) {
        $employee_photo = $photo_row['photo'];
    } else {
        $employee_photo = 'profile.jpg';
    }
}
$photo_stmt->close();

// Get global settings
$settings_res = $conn->query("SELECT * FROM attendance_settings WHERE setting_key IN ('default_in_time', 'default_out_time')");
$default_in_time = '09:30:00';
$default_out_time = '18:00:00';
while ($settings_res && $row = $settings_res->fetch_assoc()) {
    if ($row['setting_key'] == 'default_in_time') $default_in_time = $row['setting_value'];
    if ($row['setting_key'] == 'default_out_time') $default_out_time = $row['setting_value'];
}
$required_punch_in = !empty($emp_punch_in) ? $emp_punch_in : $default_in_time;
$required_punch_out = !empty($emp_punch_out) ? $emp_punch_out : $default_out_time;

// Check today's punch in and punch out status
$status_sql = "SELECT punch_in_time, punch_out_time 
               FROM attendance 
               WHERE employee_code = ? 
               AND DATE(punch_in_time) = CURDATE()
               ORDER BY punch_in_time DESC 
               LIMIT 1";
$status_stmt = $conn->prepare($status_sql);
$status_stmt->bind_param("s", $employee_code);
$status_stmt->execute();
$status_result = $status_stmt->get_result();

$has_punched_today = false;
$has_punched_out_today = false;
$is_punched_in = false;
$late_message = "";

if ($status_result->num_rows > 0) {
    $row = $status_result->fetch_assoc();
    $has_punched_today = true;
    $has_punched_out_today = !is_null($row['punch_out_time']);
    $is_punched_in = is_null($row['punch_out_time']);
    
    // Calculate late time if applicable
    $actual_punch_in = date('H:i:s', strtotime($row['punch_in_time']));
    if ($actual_punch_in > $required_punch_in) {
        $t1 = strtotime($actual_punch_in);
        $t2 = strtotime($required_punch_in);
        $diff = $t1 - $t2;
        $hours = floor($diff / 3600);
        $minutes = floor(($diff % 3600) / 60);
        $late_message = "Late " . ($hours > 0 ? $hours . "H " : "") . $minutes . "M";
    }
}

// Fetch locations
$locations = [];
$query = "SELECT * FROM locations";
$result = $conn->query($query);
while ($row = $result->fetch_assoc()) {
    $locations[] = $row;
}

// Fetch upcoming holidays (next few)
$upcoming_holidays = [];
$hol_sql = "SELECT holiday_date, name, description FROM holidays WHERE holiday_date >= CURDATE() ORDER BY holiday_date ASC LIMIT 5";
$hol_res = $conn->query($hol_sql);
if ($hol_res && $hol_res->num_rows > 0) {
	while ($row = $hol_res->fetch_assoc()) {
		$upcoming_holidays[] = $row;
	}
}

// Get attendance data for calendar
function getAttendanceCalendar($conn, $employee_code) {
    $current_month = date('m');
    $current_year = date('Y');

    $sql = "SELECT 
            DATE(punch_in_time) as date,
            TIME(punch_in_time) as punch_in_time,
            TIME(punch_out_time) as punch_out_time
            FROM attendance 
            WHERE employee_code = ? 
            AND MONTH(punch_in_time) = ? 
            AND YEAR(punch_in_time) = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sii", $employee_code, $current_month, $current_year);
    $stmt->execute();
    $result = $stmt->get_result();

    $attendance = [];
    while ($row = $result->fetch_assoc()) {
        $attendance[$row['date']] = $row;
    }
    return $attendance;
}

$attendance_data = getAttendanceCalendar($conn, $employee_code);

// Get approved leaves for calendar
function getApprovedLeaves($conn, $employee_code) {
    $current_month = date('m');
    $current_year = date('Y');

    $sql = "SELECT 
            DATE(start_date) as from_date,
            DATE(end_date) as to_date,
            leave_type,
            reason
            FROM leave_applications 
            WHERE employee_code = ? 
            AND status = 'approved'
            AND ((MONTH(start_date) = ? AND YEAR(start_date) = ?) 
            OR (MONTH(end_date) = ? AND YEAR(end_date) = ?))";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("siiii", $employee_code, $current_month, $current_year, $current_month, $current_year);
    $stmt->execute();
    $result = $stmt->get_result();

    $leaves = [];
    while ($row = $result->fetch_assoc()) {
        $start = new DateTime($row['from_date']);
        $end = new DateTime($row['to_date']);
        $interval = new DateInterval('P1D');
        $date_range = new DatePeriod($start, $interval, $end->modify('+1 day'));

        foreach ($date_range as $date) {
            $date_str = $date->format('Y-m-d');
            $leaves[$date_str] = [
                'type' => $row['leave_type'],
                'reason' => $row['reason']
            ];
        }
    }
    return $leaves;
}

$leave_days = getApprovedLeaves($conn, $employee_code);

// Get holidays for current month
function getHolidaysForMonth($conn) {
    $current_month = date('m');
    $current_year = date('Y');

    $sql = "SELECT holiday_date, name FROM holidays WHERE MONTH(holiday_date) = ? AND YEAR(holiday_date) = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $current_month, $current_year);
    $stmt->execute();
    $result = $stmt->get_result();

    $holidays = [];
    while ($row = $result->fetch_assoc()) {
        $holidays[$row['holiday_date']] = $row['name'];
    }
    return $holidays;
}

$holiday_days = getHolidaysForMonth($conn);

// Get current month info
$month = date('m');
$year = date('Y');
$total_days = date('t', mktime(0, 0, 0, $month, 1, $year));
$first_day = date('N', strtotime("$year-$month-01"));
$first_day = $first_day == 7 ? 0 : $first_day; // Adjust Sunday to 0
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <?php include 'includes/common_head.php'; ?>
    <title>Employee Dashboard - <?= htmlspecialchars($employee_name) ?></title>
    <style>
         :root {
            --ios-background: #f5f5f7;
            --ios-card: rgba(255, 255, 255, 0.7);
            --ios-primary: #007AFF;
            --ios-success: #34C759;
            --ios-danger: #FF3B30;
            --ios-warning: #FF9500;
            --ios-text: #1d1d1f;
            --ios-text-secondary: #86868b;
            --ios-border: rgba(255, 255, 255, 0.4);
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'SF Pro Text', 'SF Pro Icons', 'Helvetica Neue', Helvetica, Arial, sans-serif;
            background: linear-gradient(135deg, var(--ios-background), #ffffff);
            color: var(--ios-text);
            min-height: 100vh;
            padding-bottom: 100px;
        }

        .profile-pic {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--ios-border);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
            transition: transform 0.3s ease;
            background: var(--ios-card);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
        }

        .punch-btn {
            font-size: 1.1rem;
            padding: 16px 0;
            font-weight: 600;
            border-radius: 16px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: none;
            letter-spacing: -0.01em;
            box-shadow: 0 12px 22px rgba(0, 0, 0, 0.15), 0 6px 10px rgba(0, 0, 0, 0.08);
            margin: 10px 0;
        }

        .punch-btn:hover {
            transform: translateY(-2px);
        }

        .punch-btn:active {
            transform: translateY(0) scale(0.98);
            box-shadow: 0 8px 14px rgba(0, 0, 0, 0.12), 0 4px 6px rgba(0, 0, 0, 0.08);
        }

        .leave-card {
            border-radius: 20px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            height: 100%;
            border: 1px solid var(--ios-border);
            background: var(--ios-card);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            box-shadow: 0 20px 34px rgba(0, 0, 0, 0.15), 0 10px 14px rgba(0, 0, 0, 0.08);
        }

        .leave-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .leave-count {
            font-size: 1.2rem;
            font-weight: bold;
            color: var(--secondary-color);
        }

        .leave-label {
            font-size: 0.75rem;
            color: #7f8c8d;
        }

        #camera-container {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            z-index: 1050;
            padding: 20px;
        }

        #camera-preview {
            width: 280px;
            height: 280px;
            margin: 0 auto;
            display: block;
            border-radius: 50%;
            object-fit: cover;
            background: #000;
            border: 6px solid var(--ios-border);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
        }

        #capture-btn {
            margin: 20px auto;
            width: 72px;
            height: 72px;
            padding: 0;
            font-size: 1.4rem;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--ios-primary);
            border: none;
            box-shadow: 0 4px 12px rgba(0, 122, 255, 0.3);
            font-weight: 600;
            letter-spacing: -0.01em;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .calendar {
            width: 100%;
            border-collapse: separate;
            border-spacing: 3px;
        }

        .calendar th {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            padding: 12px 3px;
            color: var(--ios-text-secondary);
            text-align: center;
            font-weight: 600;
            font-size: 0.7rem;
            color: var(--secondary-color);
            border-radius: 5px;
        }

        .calendar td {
            padding: 0;
            text-align: center;
            position: relative;
            cursor: pointer;
            font-weight: 500;
            height: 40px;
            border-radius: 12px;
            background: var(--ios-card);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid var(--ios-border);
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 12px 18px rgba(0, 0, 0, 0.08);
        }

        .calendar td:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .calendar-day {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
            border-radius: 5px;
            font-size: 0.8rem;
            transition: all 0.2s ease;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.5), inset 0 -1px 0 rgba(0, 0, 0, 0.05);
        }

        .day-present {
            background: linear-gradient(135deg, var(--ios-success), #2ecc71);
            color: white;
            border: none;
            box-shadow: 0 14px 22px rgba(52, 199, 89, 0.25), inset 0 1px 0 rgba(255, 255, 255, 0.25);
        }

        .day-absent {
            background: linear-gradient(135deg, var(--ios-danger), #fc4f5b);
            color: white;
            border: none;
            box-shadow: 0 14px 22px rgba(255, 59, 48, 0.25), inset 0 1px 0 rgba(255, 255, 255, 0.2);
        }

        .day-leave {
            background: linear-gradient(135deg, var(--ios-primary), #409cff);
            color: white;
            border: none;
            box-shadow: 0 14px 22px rgba(0, 122, 255, 0.25), inset 0 1px 0 rgba(255, 255, 255, 0.25);
        }

        .day-holiday {
            background: linear-gradient(135deg, #6f42c1, #9b59b6);
            color: white;
            border: none;
            box-shadow: 0 14px 22px rgba(111, 66, 193, 0.25), inset 0 1px 0 rgba(255, 255, 255, 0.25);
        }

        .day-present-holiday {
            background: linear-gradient(135deg, var(--ios-success), #6f42c1);
            color: white;
            border: none;
            box-shadow: 0 14px 22px rgba(52, 199, 89, 0.25), inset 0 1px 0 rgba(255, 255, 255, 0.25);
        }

        .day-weekend {
            background: linear-gradient(135deg, var(--ios-warning), #ffb340);
            color: white;
            border: none;
            box-shadow: 0 14px 22px rgba(255, 149, 0, 0.25), inset 0 1px 0 rgba(255, 255, 255, 0.25);
        }

        .day-future {
            background-color: #f8f9fa;
            color: #95a5a6;
        }

        .calendar-today {
            box-shadow: 0 0 0 3px var(--ios-primary);
            font-weight: bold;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(0, 122, 255, 0.4); }
            70% { box-shadow: 0 0 0 6px rgba(0, 122, 255, 0); }
            100% { box-shadow: 0 0 0 0 rgba(0, 122, 255, 0); }
        }

        .calendar-month-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .calendar-title {
            font-size: 1rem;
            font-weight: 600;
            color: var(--secondary-color);
        }

        .badge-indicator {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 4px;
            box-shadow: 0 6px 10px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.4);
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
            color:#007AFF;
            background: rgba(0, 122, 255, 0.1);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            box-shadow: 0 10px 18px rgba(0, 0, 0, 0.12), inset 0 1px 0 rgba(255, 255, 255, 0.4);
        }

        .nav-icon {
            font-size: 1.4rem;
            display: block;
            margin-bottom: 4px;
            transition: transform 0.2s ease;
        }

        .nav-item:active .nav-icon {
            transform: scale(0.9);
        }

        .nav-label {
            font-size: 0.75rem;
            font-weight: 500;
            letter-spacing: -0.01em;
        }

        .compact-card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 24px 36px rgba(0, 0, 0, 0.14), 0 10px 12px rgba(0, 0, 0, 0.08);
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

        .action-btn {
            border-radius: 8px;
            padding: 10px;
            text-align: center;
            font-weight: 500;
            transition: all 0.3s ease;
            box-shadow: 0 12px 20px rgba(0, 0, 0, 0.12);
        }

        .action-btn:hover {
            transform: translateY(-2px);
        }

        .action-btn:active {
            transform: translateY(0) scale(0.98);
            box-shadow: 0 8px 12px rgba(0, 0, 0, 0.12);
        }

        .action-btn i {
            font-size: 1.2rem;
            margin-bottom: 5px;
            display: block;
        }

        .status-badge {
            font-size: 0.8rem;
            padding: 4px 12px;
            border-radius: 12px;
            font-weight: 600;
            background: var(--ios-card);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid var(--ios-border);
            color: var(--ios-text);
        }

        .form-select {
            border-radius: 8px;
            padding: 8px 12px;
        }

        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1100;
        }
    </style>
</head>

<body>
    <div class="container py-3">
        <!-- Profile Section -->
        <div class="text-center mb-4">
            <img src="<?= htmlspecialchars($employee_photo) ?>" alt="Profile" class="profile-pic mb-2" id="profilePic">
            <h5 class="mb-0"><?= htmlspecialchars($employee_name) ?></h5>
            <small class="text-muted"><?= htmlspecialchars($employee_code) ?></small>
        </div>

        <!-- Punch In/Out Section -->
        <div class="card compact-card mb-4">
            <div class="card-body">
                <?php if (!empty($late_message)): ?>
                    <div class="alert alert-warning py-2 mb-3 text-center" style="border-radius: 12px; font-weight: 600;">
                        <i class="bi bi-clock-history me-2"></i><?= $late_message ?>
                    </div>
                <?php endif; ?>
                <div id="camera-container">
                    <video id="camera-preview" autoplay playsinline></video>
                    <button id="capture-btn" class="btn btn-primary">
                        <i class="bi bi-camera"></i>
                    </button>
                    <canvas id="photo-canvas" style="display: none;"></canvas>
                </div>

                <div class="d-grid gap-2">
                    <?php if ($has_punched_today && $has_punched_out_today): ?>
                        <button class="btn btn-secondary punch-btn" disabled>
                            <i class="bi bi-lock"></i> Completed Today
                        </button>
                    <?php else: ?>
                        <?php if ($is_punched_in): ?>
                            <div class="text-center mb-2">
                                <small class="text-muted">Required Punch Out after: </small>
                                <span class="badge bg-info text-dark"><?= date('h:i A', strtotime($required_punch_out)) ?></span>
                            </div>
                        <?php endif; ?>
                        <button class="btn punch-btn <?= $is_punched_in ? 'btn-danger' : 'btn-success' ?>"
                            id="punchButton">
                            <i class="bi bi-<?= $is_punched_in ? 'box-arrow-right' : 'box-arrow-in-down' ?>"></i>
                            <?= $is_punched_in ? 'Punch Out' : 'Punch In' ?>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        

        <!-- Attendance Calendar -->
        <div class="card compact-card mb-4">
            <div class="card-header">
                        <div class="calendar-month-header">
                    <span class="calendar-title"><?= date('F Y') ?></span>
                    <div class="d-flex gap-1">
                        <span class="badge bg-success">P</span>
                        <span class="badge bg-primary">L</span>
                        <span class="badge bg-danger">A</span>
                                <span class="badge bg-warning text-dark">W</span>
                                <span class="badge" style="background-color:#6f42c1;color:#fff;">H</span>
                    </div>
                </div>
            </div>
            <div class="card-body p-2">
                <table class="calendar w-100">
                    <thead>
                        <tr>
                            <th>S</th>
                            <th>M</th>
                            <th>T</th>
                            <th>W</th>
                            <th>T</th>
                            <th>F</th>
                            <th>S</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $today = date('Y-m-d');
                        $calendar = array_fill(0, 42, '');

                        for ($i = 1; $i <= $total_days; $i++) {
                            $calendar[$first_day + $i - 1] = $i;
                        }

                        for ($i = 0; $i < 42; $i += 7): ?>
                            <tr>
                                <?php for ($j = 0; $j < 7; $j++):
                                    $day_num = $calendar[$i + $j];
                                    if ($day_num !== ''):
                                        $date = date('Y-m-d', strtotime("$year-$month-$day_num"));
                                        $day_of_week = $j;

                                        $is_today = $date === $today;
                                        $is_weekend = $day_of_week === 0;
                                        $is_future = strtotime($date) > strtotime($today);
                                        $is_present = isset($attendance_data[$date]);
                                        $is_holiday = isset($holiday_days[$date]);
                                        $is_leave = isset($leave_days[$date]);

                                        $day_class = '';
                                        if ($is_leave) {
                                            $day_class = 'day-leave';
                                        } elseif ($is_present && $is_holiday) {
                                            $day_class = 'day-present-holiday';
                                        } elseif ($is_holiday) {
                                            $day_class = 'day-holiday';
                                        } elseif ($is_future) {
                                            $day_class = 'day-future';
                                        } elseif ($is_present && $is_weekend) {
                                            $day_class = 'day-present';
                                        } elseif ($is_weekend) {
                                            $day_class = 'day-weekend';
                                        } elseif ($is_present) {
                                            $day_class = 'day-present';
                                        } else {
                                            $day_class = 'day-absent';
                                        }

                                        $day_class .= $is_today ? ' calendar-today' : '';
                                ?>
                                        <td>
                                            <div class="calendar-day <?= $day_class ?>"
                                                <?php if ($is_leave || $is_present || $is_holiday): ?>
                                                data-bs-toggle="tooltip"
                                                title="<?= $is_leave ?
                                                            'Leave: ' . htmlspecialchars($leave_days[$date]['type']) :
                                                            ($is_holiday ? ('Holiday: ' . htmlspecialchars($holiday_days[$date])) :
                                                            ('Present: ' . $attendance_data[$date]['punch_in_time'] . ' - ' . ($attendance_data[$date]['punch_out_time'] ?? 'Not punched out'))) ?>"
                                                <?php endif; ?>>
                                                <?= $day_num ?>
                                            </div>
                                        </td>
                                    <?php else: ?>
                                        <td></td>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </tr>
                            <?php if ($i >= 28 && empty(array_filter(array_slice($calendar, $i + 7, 7)))) break; ?>
                        <?php endfor; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Upcoming Holidays -->
        <div class="card compact-card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Upcoming Holidays</span>
                <i class="bi bi-calendar-event"></i>
            </div>
            <div class="card-body py-2">
                <?php if (!empty($upcoming_holidays)): ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($upcoming_holidays as $h): ?>
                            <li class="list-group-item px-0 d-flex justify-content-between align-items-start">
                                
                                <div>
                                    <div class="fw-semibold"><?= htmlspecialchars($h['name']) ?></div>
                                    <?php if (!empty($h['description'])): ?>
                                        <!-- <small class="text-muted"><?= htmlspecialchars($h['description']) ?></small> -->
                                    <?php endif; ?>
                                </div>

                                <span class="badge bg-light text-dark border">
                                    <?= date('D, d M', strtotime($h['holiday_date'])) ?>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <div class="text-muted">No upcoming holidays</div>
                <?php endif; ?>
            </div>
        </div>

    <!-- Bottom Navigation -->
    <?php $active = 'home'; include 'includes/bottom_nav.php'; ?>

    <!-- Toast Notification -->
    <div class="toast-container">
        <div class="toast align-items-center text-white bg-success border-0" id="successToast" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <span id="toastMessage">Operation successful</span>
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const locations = <?php echo json_encode($locations); ?>;
        const requiredPunchOut = <?= json_encode($required_punch_out) ?>;
        const formattedPunchOutTime = <?= json_encode(date('h:i A', strtotime($required_punch_out))) ?>;
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize components
            const toastEl = document.getElementById('successToast');
            const toast = new bootstrap.Toast(toastEl, {
                autohide: true,
                delay: 3000
            });
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            const tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });

            // Punch functionality
            let capturedImage = null;
            let isPunchIn = <?= json_encode(!$is_punched_in) ?>;
            let selectedLocation = null;
            let userLat = null;
            let userLng = null;
            const punchButton = document.getElementById('punchButton');
            const profilePic = document.getElementById('profilePic');
            const cameraContainer = document.getElementById('camera-container');
            const cameraPreview = document.getElementById('camera-preview');
            const captureBtn = document.getElementById('capture-btn');
            const photoCanvas = document.getElementById('photo-canvas');
            const locationSelect = document.getElementById('location');

            // Bottom nav click handlers
            document.querySelectorAll('.nav-item').forEach(item => {
                if (!item.classList.contains('active')) {
                    item.addEventListener('click', function() {
                        document.querySelectorAll('.nav-item').forEach(i => i.classList.remove('active'));
                        this.classList.add('active');
                    });
                }
            });

            // Punch button handler
            if (punchButton) {
                punchButton.addEventListener('click', handlePunch);
            }

            // Capture button handler
            captureBtn.addEventListener('click', capturePhoto);

            async function setupCamera() {
                try {
                    const stream = await navigator.mediaDevices.getUserMedia({
                        video: {
                            facingMode: "user",
                            width: {
                                ideal: 640
                            },
                            height: {
                                ideal: 480
                            }
                        },
                        audio: false
                    });
                    cameraPreview.srcObject = stream;
                    cameraContainer.style.display = 'block';
                } catch (err) {
                    showToast('Camera error: ' + err.message, 'danger');
                    console.error('Camera error:', err);
                }
            }

            function capturePhoto() {
                const context = photoCanvas.getContext('2d');
                photoCanvas.width = cameraPreview.videoWidth;
                photoCanvas.height = cameraPreview.videoHeight;
                context.drawImage(cameraPreview, 0, 0, photoCanvas.width, photoCanvas.height);

                capturedImage = photoCanvas.toDataURL('image/jpeg');

                // Stop camera stream
                const stream = cameraPreview.srcObject;
                stream.getTracks().forEach(track => track.stop());

                cameraContainer.style.display = 'none';
                submitPunch();
            }

            function getDistanceFromLatLonInMeters(lat1, lon1, lat2, lon2) {
                const R = 6371e3;
                const φ1 = lat1 * Math.PI / 180;
                const φ2 = lat2 * Math.PI / 180;
                const Δφ = (lat2 - lat1) * Math.PI / 180;
                const Δλ = (lon2 - lon1) * Math.PI / 180;
                const a = Math.sin(Δφ/2) ** 2 + Math.cos(φ1) * Math.cos(φ2) * Math.sin(Δλ/2) ** 2;
                const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
                return R * c;
            }

            function submitPunch() {
                if (!capturedImage) {
                    showToast('Please capture your photo first', 'warning');
                    return;
                }

                const form = document.createElement('form');
                form.method = 'POST';
                form.action = isPunchIn ? 'punch_in.php' : 'punch_out.php';

                const locInput = document.createElement('input');
                locInput.type = 'hidden';
                locInput.name = 'location_id';
                locInput.value = selectedLocation.location_id;

                const latInput = document.createElement('input');
                latInput.type = 'hidden';
                latInput.name = 'lat';
                latInput.value = userLat;

                const lngInput = document.createElement('input');
                lngInput.type = 'hidden';
                lngInput.name = 'lng';
                lngInput.value = userLng;

                const imageInput = document.createElement('input');
                imageInput.type = 'hidden';
                imageInput.name = 'photo';
                imageInput.value = capturedImage;

                form.appendChild(locInput);
                form.appendChild(latInput);
                form.appendChild(lngInput);
                form.appendChild(imageInput);
                document.body.appendChild(form);
                form.submit();
            }

            function handlePunch() {
                if (punchButton.disabled) return;

                // Check for early punch out
                if (!isPunchIn) {
                    const now = new Date();
                    const currentTime = now.getHours().toString().padStart(2, '0') + ':' + 
                                      now.getMinutes().toString().padStart(2, '0') + ':' + 
                                      now.getSeconds().toString().padStart(2, '0');
                    
                    if (currentTime < requiredPunchOut) {
                        showToast("Your punch out time is after " + formattedPunchOutTime, 'danger');
                        return;
                    }
                }

                if (!navigator.geolocation) {
                    showToast('Geolocation not supported by your browser', 'danger');
                    return;
                }

                navigator.geolocation.getCurrentPosition(
                    position => {
                        userLat = position.coords.latitude;
                        userLng = position.coords.longitude;

                        // Find closest location
                        let closestLocation = null;
                        let minDistance = Infinity;
                        locations.forEach(loc => {
                            const distance = getDistanceFromLatLonInMeters(userLat, userLng, parseFloat(loc.latitude), parseFloat(loc.longitude));
                            if (distance < minDistance) {
                                minDistance = distance;
                                closestLocation = loc;
                            }
                        });

                        if (!closestLocation) {
                            showToast('No location found nearby', 'danger');
                            return;
                        }

                        selectedLocation = closestLocation;

                        if (minDistance <= 40) {
                            setupCamera();
                        } else {
                            showToast(`You are ${Math.round(minDistance)}m away from the nearest location (${closestLocation.location_name}). Please move closer.`, 'warning');
                        }
                    },
                    error => {
                        console.error("Geolocation error:", error);
                        showToast('Could not get your location. Please enable location services.', 'danger');
                    }, {
                        enableHighAccuracy: true,
                        timeout: 5000
                    }
                );
            }

            function showToast(message, type = 'success') {
                const toastMessage = document.getElementById('toastMessage');
                const toast = new bootstrap.Toast(document.getElementById('successToast'));

                toastMessage.textContent = message;
                const toastEl = document.getElementById('successToast');

                // Remove all color classes
                toastEl.classList.remove('bg-success', 'bg-danger', 'bg-warning', 'bg-info');

                // Add the appropriate class
                switch (type) {
                    case 'danger':
                        toastEl.classList.add('bg-danger');
                        break;
                    case 'warning':
                        toastEl.classList.add('bg-warning');
                        break;
                    case 'info':
                        toastEl.classList.add('bg-info');
                        break;
                    default:
                        toastEl.classList.add('bg-success');
                }

                toast.show();
            }
        });
    </script>
</body>

</html>
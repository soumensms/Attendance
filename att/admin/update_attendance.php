<?php
session_start();
require_once 'db.php';

// Ensure admin session

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employee_code = trim($_POST['employee_code'] ?? '');
    $attendance_date = trim($_POST['attendance_date'] ?? '');
    $punch_in_time = trim($_POST['punch_in_time'] ?? '');
    $punch_out_time = trim($_POST['punch_out_time'] ?? '');
    $reason = trim($_POST['reason'] ?? '');

    // Basic validations
    if ($employee_code === '' || $attendance_date === '') {
        $_SESSION['error_message'] = 'Employee and date are required.';
        header('Location: attendance.php');
        exit();
    }

    if ($punch_in_time === '' && $punch_out_time === '') {
        $_SESSION['error_message'] = 'Provide at least one time (Check In or Check Out).';
        header('Location: attendance.php');
        exit();
    }

    // Prevent future dates
    $today = new DateTime('today');
    $selDate = DateTime::createFromFormat('Y-m-d', $attendance_date);
    if (!$selDate) {
        $_SESSION['error_message'] = 'Invalid date format.';
        header('Location: attendance.php');
        exit();
    }
    if ($selDate > $today) {
        $_SESSION['error_message'] = 'Cannot add attendance for future dates.';
        header('Location: attendance.php');
        exit();
    }

    // Compose datetimes if provided
    $checkInDateTime = null;
    $checkOutDateTime = null;
    if ($punch_in_time !== '') {
        $checkInDateTime = $attendance_date . ' ' . $punch_in_time . ':00';
    }
    if ($punch_out_time !== '') {
        $checkOutDateTime = $attendance_date . ' ' . $punch_out_time . ':00';
    }

    // If both are provided, ensure out > in
    if ($checkInDateTime && $checkOutDateTime) {
        if (strtotime($checkOutDateTime) <= strtotime($checkInDateTime)) {
            $_SESSION['error_message'] = 'Punch-out time must be after punch-in time.';
            header('Location: attendance.php');
            exit();
        }
    }

    // Start transaction
    $conn->begin_transaction();
    try {
        // Try find existing record by employee and date (based on punch_in_time date)
        $findSql = "SELECT id FROM attendance WHERE employee_code = ? AND DATE(punch_in_time) = ? ORDER BY punch_in_time DESC LIMIT 1";
        $findStmt = $conn->prepare($findSql);
        $findStmt->bind_param('ss', $employee_code, $attendance_date);
        $findStmt->execute();
        $result = $findStmt->get_result();

        if ($result && $result->num_rows > 0) {
            // Update existing row
            $row = $result->fetch_assoc();
            $attendanceId = (int)$row['id'];

            $fields = [];
            $params = [];
            $types = '';

            if ($checkInDateTime) {
                $fields[] = 'punch_in_time = ?';
                $params[] = $checkInDateTime;
                $types .= 's';
            }
            if ($checkOutDateTime) {
                $fields[] = 'punch_out_time = ?';
                $params[] = $checkOutDateTime;
                $types .= 's';
            }

            if (!empty($fields)) {
                $sql = 'UPDATE attendance SET ' . implode(', ', $fields) . ' WHERE id = ?';
                $types .= 'i';
                $params[] = $attendanceId;

                $stmt = $conn->prepare($sql);
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
            }
        } else {
            // Insert new row: require at least check-in time to create a record
            if (!$checkInDateTime) {
                throw new Exception('To create a new record, Check In time is required.');
            }

            // Use default location_id = 1 for manual entries
            $defaultLocationId = 3;

            $insertSql = "INSERT INTO attendance (employee_code, punch_in_time, punch_out_time, location_id) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($insertSql);
            $nullOut = $checkOutDateTime ?: null;
            $stmt->bind_param('sssi', $employee_code, $checkInDateTime, $nullOut, $defaultLocationId);
            $stmt->execute();
        }

        $conn->commit();
        $_SESSION['success_message'] = 'Attendance record saved successfully.';
    } catch (Exception $ex) {
        $conn->rollback();
        $_SESSION['error_message'] = 'Error saving attendance: ' . $ex->getMessage();
    }
    // Build redirect URL preserving filters
    $redirEmployee = urlencode($_POST['redirect_employee_code'] ?? $employee_code);
    $redirMonth = urlencode($_POST['redirect_month'] ?? '');
    $redirYear = urlencode($_POST['redirect_year'] ?? '');
    $query = [];
    if ($redirEmployee !== '') $query[] = 'employee_code=' . $redirEmployee;
    if ($redirMonth !== '') $query[] = 'month=' . $redirMonth;
    if ($redirYear !== '') $query[] = 'year=' . $redirYear;
    $qs = empty($query) ? '' : ('?' . implode('&', $query));
    header('Location: attendance.php' . $qs);
    exit();
}

header('Location: attendance.php');
exit();
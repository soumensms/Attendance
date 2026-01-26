<?php
session_start();
require_once 'db.php';

// Check login
if (!isset($_SESSION['employee_code'])) {
    header("Location: login.html");
    exit();
}

$employee_code = $_SESSION['employee_code'];

// Get coordinates and photo
$punch_out_lat = $_POST['lat'] ?? null;
$punch_out_lng = $_POST['lng'] ?? null;
$photo_data = $_POST['photo'] ?? null;

if (!$punch_out_lat || !$punch_out_lng || !$photo_data) {
    $_SESSION['error'] = "Required data not provided.";
    header("Location: dashboard.php");
    exit();
}

// Find closest location based on coordinates
$sql = "SELECT location_id, location_name, 
        (6371 * acos(cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude)))) AS distance 
        FROM locations 
        ORDER BY distance 
        LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ddd", $punch_out_lat, $punch_out_lng, $punch_out_lat);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error'] = "No location found nearby.";
    header("Location: dashboard.php");
    exit();
}

$location = $result->fetch_assoc();
$location_id = $location['location_id'];
$distance = $location['distance'];

if ($distance > 0.04) { // 40 meters approx
    $_SESSION['error'] = "You are too far from any registered location.";
    header("Location: dashboard.php");
    exit();
}

// Decode and save the photo
$photo_data = preg_replace('#^data:image/\w+;base64,#i', '', $photo_data);
$photo_data = str_replace(' ', '+', $photo_data);
$decoded_photo = base64_decode($photo_data);

// Ensure uploads folder exists
$upload_dir = 'uploads/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Save photo to file
$photo_filename = $upload_dir . uniqid('punch_out_', true) . '.jpg';
if (!file_put_contents($photo_filename, $decoded_photo)) {
    $_SESSION['error'] = "Failed to save photo.";
    header("Location: dashboard.php");
    exit();
}

// Find today's active punch-in
$find_sql = "SELECT id FROM attendance 
             WHERE employee_code = ? 
             AND punch_out_time IS NULL
             ORDER BY punch_in_time DESC 
             LIMIT 1";
$find_stmt = $conn->prepare($find_sql);
$find_stmt->bind_param("s", $employee_code);
$find_stmt->execute();
$result = $find_stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error'] = "No active punch-in found to punch out from.";
    header("Location: dashboard.php");
    exit();
}

// Get employee's individual settings
$emp_settings_res = $conn->prepare("SELECT punch_out_time FROM employees WHERE employee_code = ?");
$emp_settings_res->bind_param("s", $employee_code);
$emp_settings_res->execute();
$emp_settings = $emp_settings_res->get_result()->fetch_assoc();

// Get attendance settings (global default)
$settings_res = $conn->query("SELECT * FROM attendance_settings WHERE setting_key = 'default_out_time'");
$default_out_time = '18:00:00';
if ($settings_res && $row = $settings_res->fetch_assoc()) {
    $default_out_time = $row['setting_value'];
}

// Prioritize individual punch-out time
$effective_out_time = (!empty($emp_settings['punch_out_time'])) ? $emp_settings['punch_out_time'] : $default_out_time;

$current_time = date('H:i:s');
if ($current_time < $effective_out_time) {
    $_SESSION['error'] = "your punch out time is after " . date('h:i A', strtotime($effective_out_time));
    header("Location: dashboard.php");
    exit();
}

// Update the punch-in with punch-out details
$row = $result->fetch_assoc();
$attendance_id = $row['id'];

$update_sql = "UPDATE attendance 
               SET punch_out_time = NOW(), 
                   punch_out_lat = ?, 
                   punch_out_lng = ?, 
                   location_id = ?, 
                   punch_out_photo = ?
               WHERE id = ?";

$update_stmt = $conn->prepare($update_sql);
$update_stmt->bind_param("ddssi", $punch_out_lat, $punch_out_lng, $location_id, $photo_filename, $attendance_id);

if ($update_stmt->execute()) {
    $_SESSION['success'] = "Punched out successfully.";
} else {
    $_SESSION['error'] = "Error: " . $update_stmt->error;
}

header("Location: dashboard.php");
exit();
?>
